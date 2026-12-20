/**
 * KspPosOffline - Engine Mode Offline Kasir POS (IndexedDB + Antrean Sync Otomatis + Struk Lokal)
 * Dirancang agar kasir tetap dapat melayani transaksi saat internet terputus
 * dan otomatis menyinkronkan ke server menggunakan idempotency client_token saat kembali online.
 */
(function (window) {
    'use strict';

    const DB_NAME = 'ksp_pos_offline_db';
    const DB_VERSION = 1;

    const state = {
        db: null,
        config: {
            cabangId: 1,
            snapshotUrl: '/pos/offline-snapshot',
            simpanUrl: '/pos/simpan-transaksi',
            swUrl: '/sw-pos.js',
            kasirNama: 'Kasir',
            cabangInfo: {},
            onStatusChange: null,
            onQueueChange: null,
            onSyncItemDone: null,
            onSyncBlocked: null
        },
        serverUnreachable: false,
        isSyncing: false,
        syncTimer: null,
        snapshotTimer: null
    };

    function pad2(n) {
        return String(n).padStart(2, '0');
    }

    function formatDateTimeLocal(dateObj) {
        const d = dateObj || new Date();
        return d.getFullYear() + '-' + pad2(d.getMonth() + 1) + '-' + pad2(d.getDate()) + ' ' +
            pad2(d.getHours()) + ':' + pad2(d.getMinutes()) + ':' + pad2(d.getSeconds());
    }

    function formatDisplayDateTime(str) {
        if (!str) return '-';
        const s = String(str).replace(' ', 'T');
        const d = new Date(s);
        if (isNaN(d.getTime())) return str;
        return pad2(d.getDate()) + '/' + pad2(d.getMonth() + 1) + '/' + d.getFullYear() + ' ' +
            pad2(d.getHours()) + ':' + pad2(d.getMinutes()) + ':' + pad2(d.getSeconds());
    }

    function escapeHtml(val) {
        return String(val === null || val === undefined ? '' : val)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function formatRupiah(num) {
        return new Intl.NumberFormat('id-ID').format(Math.round(parseFloat(num) || 0));
    }

    function openDb() {
        return new Promise((resolve, reject) => {
            if (state.db) {
                resolve(state.db);
                return;
            }
            if (!window.indexedDB) {
                reject(new Error('Browser tidak mendukung IndexedDB'));
                return;
            }
            const req = window.indexedDB.open(DB_NAME, DB_VERSION);
            req.onupgradeneeded = function (ev) {
                const db = ev.target.result;
                if (!db.objectStoreNames.contains('catalog')) {
                    db.createObjectStore('catalog', { keyPath: 'id_barang' });
                }
                if (!db.objectStoreNames.contains('members')) {
                    db.createObjectStore('members', { keyPath: 'kode_member' });
                }
                if (!db.objectStoreNames.contains('queue')) {
                    db.createObjectStore('queue', { keyPath: 'client_token' });
                }
                if (!db.objectStoreNames.contains('meta')) {
                    db.createObjectStore('meta', { keyPath: 'key' });
                }
            };
            req.onsuccess = function (ev) {
                state.db = ev.target.result;
                resolve(state.db);
            };
            req.onerror = function () {
                reject(req.error || new Error('Gagal membuka IndexedDB'));
            };
        });
    }

    function txDone(tx) {
        return new Promise((resolve, reject) => {
            tx.oncomplete = () => resolve(true);
            tx.onerror = () => reject(tx.error || new Error('Transaksi IndexedDB gagal'));
            tx.onabort = () => reject(tx.error || new Error('Transaksi IndexedDB dibatalkan'));
        });
    }

    function getAll(storeName) {
        return openDb().then((db) => new Promise((resolve, reject) => {
            const tx = db.transaction(storeName, 'readonly');
            const req = tx.objectStore(storeName).getAll();
            req.onsuccess = () => resolve(req.result || []);
            req.onerror = () => reject(req.error);
        }));
    }

    function getOne(storeName, key) {
        return openDb().then((db) => new Promise((resolve, reject) => {
            const tx = db.transaction(storeName, 'readonly');
            const req = tx.objectStore(storeName).get(key);
            req.onsuccess = () => resolve(req.result || null);
            req.onerror = () => reject(req.error);
        }));
    }

    function putOne(storeName, value) {
        return openDb().then((db) => {
            const tx = db.transaction(storeName, 'readwrite');
            tx.objectStore(storeName).put(value);
            return txDone(tx);
        });
    }

    function deleteOne(storeName, key) {
        return openDb().then((db) => {
            const tx = db.transaction(storeName, 'readwrite');
            tx.objectStore(storeName).delete(key);
            return txDone(tx);
        });
    }

    function emitStatus() {
        if (typeof state.config.onStatusChange === 'function') {
            state.config.onStatusChange({
                online: isOnline(),
                browserOnline: navigator.onLine,
                serverUnreachable: state.serverUnreachable,
                isSyncing: state.isSyncing
            });
        }
    }

    async function emitQueueChange() {
        const all = await getQueueAll();
        const pending = all.filter(r => r.status === 'pending' || r.status === 'syncing').length;
        const errors = all.filter(r => r.status === 'error').length;
        const synced = all.filter(r => r.status === 'synced').length;
        if (typeof state.config.onQueueChange === 'function') {
            state.config.onQueueChange({
                all: all,
                pendingCount: pending,
                errorCount: errors,
                syncedCount: synced,
                unsyncedCount: pending + errors,
                isSyncing: state.isSyncing
            });
        }
    }

    function isOnline() {
        return navigator.onLine && !state.serverUnreachable;
    }

    function markServerReachable(reachable) {
        const changed = (state.serverUnreachable === reachable);
        state.serverUnreachable = !reachable;
        if (changed) {
            emitStatus();
        }
    }

    function generateOfflineRef() {
        const now = new Date();
        const ymd = String(now.getFullYear()).slice(-2) + pad2(now.getMonth() + 1) + pad2(now.getDate());
        const key = 'ksp_offline_seq_c' + (state.config.cabangId || 1) + '_' + ymd;
        let seq = 1;
        try {
            seq = (parseInt(localStorage.getItem(key) || '0', 10) || 0) + 1;
            localStorage.setItem(key, String(seq));
        } catch (e) {
            seq = Math.floor(Math.random() * 900) + 100;
        }
        return 'OFF-' + ymd + '-' + String(seq).padStart(3, '0');
    }

    async function registerServiceWorker() {
        if (!('serviceWorker' in navigator)) return;
        try {
            await navigator.serviceWorker.register(state.config.swUrl);
        } catch (err) {
            console.warn('[POS Offline] Service Worker gagal terdaftar:', err);
        }
    }

    async function getMeta(key) {
        const rec = await getOne('meta', key);
        return rec ? rec.value : null;
    }

    async function setMeta(key, value) {
        await putOne('meta', { key: key, value: value });
    }

    async function getSnapshotInfo() {
        const cId = state.config.cabangId || 1;
        return {
            syncedAt: await getMeta('last_snapshot_at_c' + cId),
            catalogCount: (await getMeta('catalog_count_c' + cId)) || 0,
            memberCount: (await getMeta('member_count_c' + cId)) || 0,
            hasKasAwal: await getMeta('has_kas_awal_c' + cId)
        };
    }

    async function refreshSnapshot(force) {
        if (!navigator.onLine) {
            return { ok: false, reason: 'offline' };
        }
        const cId = state.config.cabangId || 1;
        if (!force) {
            const last = await getMeta('last_snapshot_at_c' + cId);
            if (last && (Date.now() - new Date(String(last).replace(' ', 'T')).getTime() < 10 * 60 * 1000)) {
                return { ok: true, skipped: true };
            }
        }

        try {
            const resp = await fetch(state.config.snapshotUrl, {
                method: 'GET',
                credentials: 'same-origin',
                cache: 'no-store'
            });
            if (!resp.ok) {
                if (resp.status >= 500) markServerReachable(false);
                return { ok: false, status: resp.status };
            }
            const data = await resp.json();
            if (!data || data.status !== 'success' || !Array.isArray(data.barangs)) {
                return { ok: false, reason: 'invalid_payload' };
            }

            markServerReachable(true);

            const db = await openDb();
            // Simpan katalog barang cabang aktif
            const txCat = db.transaction('catalog', 'readwrite');
            const catStore = txCat.objectStore('catalog');
            catStore.clear();
            data.barangs.forEach((b) => {
                b._cabang = Number(data.id_cabang || cId);
                catStore.put(b);
            });
            await txDone(txCat);

            // Simpan daftar member
            if (Array.isArray(data.members)) {
                const txMem = db.transaction('members', 'readwrite');
                const memStore = txMem.objectStore('members');
                memStore.clear();
                data.members.forEach((m) => memStore.put(m));
                await txDone(txMem);
            }

            await setMeta('last_snapshot_at_c' + cId, data.synced_at || formatDateTimeLocal());
            await setMeta('catalog_count_c' + cId, data.barangs.length);
            await setMeta('member_count_c' + cId, Array.isArray(data.members) ? data.members.length : 0);
            await setMeta('has_kas_awal_c' + cId, !!data.has_kas_awal);

            return {
                ok: true,
                syncedAt: data.synced_at,
                catalogCount: data.barangs.length,
                memberCount: Array.isArray(data.members) ? data.members.length : 0
            };
        } catch (err) {
            markServerReachable(false);
            return { ok: false, reason: 'network_error' };
        }
    }

    async function searchCatalog(term, limit) {
        const q = String(term || '').trim().toLowerCase();
        const max = limit || 15;
        if (!q) return [];
        const all = await getAll('catalog');
        const exact = [];
        const partial = [];
        for (let i = 0; i < all.length; i++) {
            const b = all[i];
            const idStr = String(b.id_barang || '').toLowerCase();
            const bcStr = String(b.barcode || '').toLowerCase();
            const nmStr = String(b.nama_barang || '').toLowerCase();
            if (bcStr === q || idStr === q) {
                exact.push(b);
            } else if (idStr.indexOf(q) !== -1 || bcStr.indexOf(q) !== -1 || nmStr.indexOf(q) !== -1) {
                partial.push(b);
            }
            if (exact.length + partial.length >= max * 3) break;
        }
        return exact.concat(partial).slice(0, max);
    }

    async function searchMembers(term, limit) {
        const q = String(term || '').trim().toLowerCase();
        const max = limit || 10;
        if (!q) return [];
        const all = await getAll('members');
        const out = [];
        for (let i = 0; i < all.length; i++) {
            const m = all[i];
            const nm = String(m.nama || '').toLowerCase();
            const tel = String(m.telepon || '').toLowerCase();
            const kd = String(m.kode_member || '').toLowerCase();
            if (nm.indexOf(q) !== -1 || tel.indexOf(q) !== -1 || kd.indexOf(q) !== -1) {
                out.push(m);
                if (out.length >= max) break;
            }
        }
        return out;
    }

    async function getQueueAll() {
        const rows = await getAll('queue');
        rows.sort((a, b) => (a.created_at || 0) - (b.created_at || 0));
        return rows;
    }

    async function getUnsyncedCount() {
        const rows = await getQueueAll();
        return rows.filter(r => r.status === 'pending' || r.status === 'syncing' || r.status === 'error').length;
    }

    async function enqueueTransaction(payload, displayMeta) {
        const offlineRef = generateOfflineRef();
        const now = new Date();
        const offlineTs = formatDateTimeLocal(now);

        const syncPayload = Object.assign({}, payload, {
            is_offline_sync: true,
            offline_ref: offlineRef,
            offline_timestamp: offlineTs
        });

        const record = {
            client_token: syncPayload.client_token,
            offline_ref: offlineRef,
            id_cabang: state.config.cabangId || 1,
            offline_timestamp: offlineTs,
            payload: syncPayload,
            display_meta: displayMeta || {},
            status: 'pending',
            no_faktur: null,
            is_draft: false,
            last_error: null,
            retries: 0,
            created_at: now.getTime(),
            synced_at: null
        };

        await putOne('queue', record);
        await emitQueueChange();
        return record;
    }

    async function removeQueueItem(clientToken) {
        await deleteOne('queue', clientToken);
        await emitQueueChange();
    }

    async function clearSyncedItems() {
        const all = await getQueueAll();
        const db = await openDb();
        const tx = db.transaction('queue', 'readwrite');
        const store = tx.objectStore('queue');
        all.forEach((r) => {
            if (r.status === 'synced') {
                store.delete(r.client_token);
            }
        });
        await txDone(tx);
        await emitQueueChange();
    }

    async function retryItem(clientToken) {
        const rec = await getOne('queue', clientToken);
        if (!rec) return;
        rec.status = 'pending';
        rec.last_error = null;
        await putOne('queue', rec);
        await emitQueueChange();
        return syncQueue(true);
    }

    async function syncQueue(manual) {
        if (state.isSyncing) return { ok: false, reason: 'busy' };
        if (!navigator.onLine) {
            emitStatus();
            return { ok: false, reason: 'offline' };
        }

        const all = await getQueueAll();
        const targets = all.filter(r => r.status === 'pending' || (manual && r.status === 'syncing'));
        if (targets.length === 0) {
            return { ok: true, syncedCount: 0, failedCount: 0 };
        }

        state.isSyncing = true;
        emitStatus();
        await emitQueueChange();

        let syncedCount = 0;
        let failedCount = 0;
        let blockedReason = null;

        try {
            for (let i = 0; i < targets.length; i++) {
                const rec = targets[i];
                rec.status = 'syncing';
                await putOne('queue', rec);
                await emitQueueChange();

                let resp;
                try {
                    const controller = new AbortController();
                    const timeoutId = setTimeout(() => controller.abort(), 20000);
                    resp = await fetch(state.config.simpanUrl, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: JSON.stringify(rec.payload),
                        signal: controller.signal
                    });
                    clearTimeout(timeoutId);
                } catch (netErr) {
                    rec.status = 'pending';
                    rec.retries = (rec.retries || 0) + 1;
                    rec.last_error = 'Koneksi ke server masih terputus.';
                    await putOne('queue', rec);
                    markServerReachable(false);
                    blockedReason = 'network';
                    break;
                }

                // Server reachable!
                markServerReachable(true);

                let data = null;
                try {
                    data = await resp.json();
                } catch (e) {
                    data = null;
                }

                if (resp.status === 401 || resp.status === 403 || (resp.redirected && String(resp.url || '').indexOf('/login') !== -1)) {
                    rec.status = 'pending';
                    rec.last_error = 'Sesi login habis. Silakan login kembali lalu sinkronkan ulang.';
                    await putOne('queue', rec);
                    blockedReason = 'auth';
                    break;
                }

                if (resp.status >= 500) {
                    rec.status = 'pending';
                    rec.retries = (rec.retries || 0) + 1;
                    rec.last_error = (data && data.message) ? data.message : ('Server error HTTP ' + resp.status);
                    await putOne('queue', rec);
                    blockedReason = 'server_error';
                    break;
                }

                if (resp.ok && data && data.status === 'success') {
                    rec.status = 'synced';
                    rec.no_faktur = data.no_faktur;
                    rec.is_draft = !!data.is_draft;
                    rec.synced_at = formatDateTimeLocal();
                    rec.last_error = null;
                    await putOne('queue', rec);
                    syncedCount++;
                    if (typeof state.config.onSyncItemDone === 'function') {
                        state.config.onSyncItemDone(rec, data);
                    }
                    await emitQueueChange();
                    continue;
                }

                if (data && data.require_kas_awal) {
                    rec.status = 'pending';
                    rec.last_error = data.message || 'Kas Awal hari ini belum diinput.';
                    await putOne('queue', rec);
                    blockedReason = 'kas_awal';
                    break;
                }

                // Kesalahan validasi permanen (misal barang nonaktif / voucher terpakai)
                rec.status = 'error';
                rec.last_error = (data && data.message) ? data.message : ('Gagal validasi server (HTTP ' + resp.status + ')');
                rec.retries = (rec.retries || 0) + 1;
                await putOne('queue', rec);
                failedCount++;
                await emitQueueChange();
            }
        } finally {
            state.isSyncing = false;
            emitStatus();
            await emitQueueChange();
        }

        if (blockedReason && typeof state.config.onSyncBlocked === 'function') {
            state.config.onSyncBlocked(blockedReason);
        }

        if (syncedCount > 0) {
            refreshSnapshot(true).catch(() => {});
        }

        return { ok: !blockedReason, syncedCount: syncedCount, failedCount: failedCount, blockedReason: blockedReason };
    }

    function buildOfflineReceiptHtml(record, cabangInfo) {
        const info = cabangInfo || state.config.cabangInfo || {};
        const meta = record.display_meta || {};
        const items = Array.isArray(meta.items) ? meta.items : [];
        const namaToko = escapeHtml(info.nama_toko || 'KSP Metland Cileungsi (Pusat)');
        const alamat = escapeHtml(info.alamat || '');
        const kota = escapeHtml(info.kota || '');
        const telp = escapeHtml(info.telepon || '');
        const footer = escapeHtml(info.footer_struk || 'Terima Kasih Atas Kunjungan Anda!');
        const kasir = escapeHtml(meta.kasir_nama || state.config.kasirNama || 'Kasir');

        let itemsHtml = '';
        items.forEach((it) => {
            const qty = parseFloat(it.qty) || 0;
            const hrg = parseFloat(it.harga_jual) || 0;
            const sub = qty * hrg;
            itemsHtml +=
                '<div style="margin-bottom:4px;">' +
                '<div>' + escapeHtml(it.nama_barang || it.id_barang) + '</div>' +
                '<div style="display:flex;justify-content:space-between;">' +
                '<span>' + qty + ' ' + escapeHtml(it.satuan || '') + ' x ' + formatRupiah(hrg) + '</span>' +
                '<span>' + formatRupiah(sub) + '</span>' +
                '</div></div>';
        });

        const totalRows = [];
        totalRows.push('<div style="display:flex;justify-content:space-between;"><span>Subtotal</span><span>Rp ' + formatRupiah(meta.subtotal) + '</span></div>');
        if ((parseFloat(meta.diskon) || 0) > 0) {
            totalRows.push('<div style="display:flex;justify-content:space-between;"><span>Diskon</span><span>-Rp ' + formatRupiah(meta.diskon) + '</span></div>');
        }
        if ((parseFloat(meta.potongan_tukar_jerigen) || 0) > 0) {
            totalRows.push('<div style="display:flex;justify-content:space-between;"><span>Tukar Jerigen</span><span>-Rp ' + formatRupiah(meta.potongan_tukar_jerigen) + '</span></div>');
        }
        if ((parseFloat(meta.potongan_voucher) || 0) > 0) {
            totalRows.push('<div style="display:flex;justify-content:space-between;"><span>Voucher</span><span>-Rp ' + formatRupiah(meta.potongan_voucher) + '</span></div>');
        }
        totalRows.push('<div style="display:flex;justify-content:space-between;font-weight:bold;font-size:13px;border-top:1px dashed #000;padding-top:4px;margin-top:4px;"><span>TOTAL</span><span>Rp ' + formatRupiah(meta.grand_total) + '</span></div>');
        totalRows.push('<div style="display:flex;justify-content:space-between;"><span>Bayar (' + escapeHtml(meta.metode_bayar || 'Cash') + ')</span><span>Rp ' + formatRupiah(meta.bayar) + '</span></div>');
        totalRows.push('<div style="display:flex;justify-content:space-between;"><span>Kembalian</span><span>Rp ' + formatRupiah(meta.kembalian) + '</span></div>');

        return '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title>Struk Offline ' + escapeHtml(record.offline_ref) + '</title>' +
            '<style>' +
            '@page { margin: 2mm; size: 58mm auto; }' +
            'body { font-family: "Courier New", monospace; font-size: 11px; color: #000; width: 220px; margin: 0 auto; padding: 6px; }' +
            '.center { text-align: center; }' +
            '.sep { border-top: 1px dashed #000; margin: 6px 0; }' +
            '.badge-off { border: 1px solid #000; padding: 2px 4px; font-weight: bold; font-size: 10px; display: inline-block; margin: 4px 0; }' +
            '</style></head><body>' +
            '<div class="center">' +
            '<div style="font-weight:bold;font-size:13px;">' + namaToko + '</div>' +
            (alamat ? '<div>' + alamat + '</div>' : '') +
            (kota ? '<div>' + kota + '</div>' : '') +
            (telp ? '<div>Telp: ' + telp + '</div>' : '') +
            '<div class="badge-off">*** STRUK OFFLINE ***</div>' +
            '</div>' +
            '<div class="sep"></div>' +
            '<div>No Temp: <strong>' + escapeHtml(record.offline_ref) + '</strong></div>' +
            '<div>Tgl: ' + escapeHtml(formatDisplayDateTime(record.offline_timestamp)) + '</div>' +
            '<div>Kasir: ' + kasir + '</div>' +
            (meta.member_nama ? '<div>Member: ' + escapeHtml(meta.member_nama) + '</div>' : '') +
            '<div class="sep"></div>' +
            itemsHtml +
            '<div class="sep"></div>' +
            totalRows.join('') +
            '<div class="sep"></div>' +
            '<div class="center" style="font-size:10px;">' +
            '<div>Menunggu sinkronisasi ke server</div>' +
            '<div>(No faktur resmi terbit saat online)</div>' +
            '<div style="margin-top:4px;">' + footer + '</div>' +
            '</div>' +
            '<script>window.kspCetakStruk = function(){ window.focus(); window.print(); };<\/script>' +
            '</body></html>';
    }

    async function init(config) {
        state.config = Object.assign({}, state.config, config || {});
        await registerServiceWorker();
        await openDb().catch((err) => console.warn('[POS Offline] Init DB warning:', err));

        // Reset item yang sempat tertahan 'syncing' akibat reload tab
        try {
            const all = await getQueueAll();
            for (const r of all) {
                if (r.status === 'syncing') {
                    r.status = 'pending';
                    await putOne('queue', r);
                }
            }
        } catch (e) {}

        emitStatus();
        await emitQueueChange();

        window.addEventListener('online', function () {
            markServerReachable(true);
            emitStatus();
            syncQueue(false).catch(() => {});
            refreshSnapshot(false).catch(() => {});
        });

        window.addEventListener('offline', function () {
            emitStatus();
        });

        // Sinkronisasi awal katalog saat online + antrean tersisa jika ada
        if (navigator.onLine) {
            syncQueue(false).catch(() => {});
            refreshSnapshot(false).catch(() => {});
        }

        // Periodic auto-sync setiap 20 detik saat online
        if (state.syncTimer) clearInterval(state.syncTimer);
        state.syncTimer = setInterval(async function () {
            if (!navigator.onLine || state.isSyncing) return;
            try {
                const all = await getQueueAll();
                if (all.some(r => r.status === 'pending')) {
                    await syncQueue(false);
                }
            } catch (e) {}
        }, 20000);

        // Periodic refresh katalog tiap 15 menit saat online
        if (state.snapshotTimer) clearInterval(state.snapshotTimer);
        state.snapshotTimer = setInterval(function () {
            if (navigator.onLine) {
                refreshSnapshot(false).catch(() => {});
            }
        }, 15 * 60 * 1000);
    }

    window.KspPosOffline = {
        init: init,
        isOnline: isOnline,
        markServerReachable: markServerReachable,
        refreshSnapshot: refreshSnapshot,
        getSnapshotInfo: getSnapshotInfo,
        searchCatalog: searchCatalog,
        searchMembers: searchMembers,
        enqueueTransaction: enqueueTransaction,
        getQueueAll: getQueueAll,
        getUnsyncedCount: getUnsyncedCount,
        removeQueueItem: removeQueueItem,
        clearSyncedItems: clearSyncedItems,
        retryItem: retryItem,
        syncQueue: syncQueue,
        buildOfflineReceiptHtml: buildOfflineReceiptHtml,
        formatDisplayDateTime: formatDisplayDateTime
    };
})(window);
