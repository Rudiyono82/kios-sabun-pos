/**
 * KSP Raw Print Bridge Client
 * Mengirim teks struk mode RAW (persis VB6 OpenPrinter/WritePrinter) ke http://127.0.0.1:9199
 * dan otomatis fallback ke window.print() bila bridge belum aktif di PC kasir.
 */
(function (win) {
    var BRIDGE_URL = 'http://127.0.0.1:9199';

    function fetchWithTimeout(url, options, timeoutMs) {
        if (typeof AbortController !== 'undefined') {
            var ctrl = new AbortController();
            var timer = setTimeout(function () { ctrl.abort(); }, timeoutMs);
            options = options || {};
            options.signal = ctrl.signal;
            return fetch(url, options).finally(function () { clearTimeout(timer); });
        }
        return Promise.race([
            fetch(url, options),
            new Promise(function (_, reject) {
                setTimeout(function () { reject(new Error('timeout')); }, timeoutMs);
            })
        ]);
    }

    function updateStatusUi(info) {
        var badge = document.getElementById('raw-bridge-status');
        var tip = document.getElementById('raw-bridge-tip');
        var browserBtn = document.getElementById('btn-browser-print');
        var mainBtn = document.getElementById('btn-raw-print');

        if (info && info.ok) {
            if (badge) {
                badge.innerHTML = '&#9679; Mode RAW Aktif (' + (info.printer || 'POS PRINT') + ')';
                badge.style.background = '#dcfce7';
                badge.style.color = '#166534';
                badge.style.borderColor = '#86efac';
            }
            if (tip) {
                tip.innerHTML = '&#9989; <b>Cetak RAW Langsung Aktif</b> &rarr; Printer: <b>' + (info.printer || 'POS PRINT') + '</b> (otomatis berhenti pas di gerigi sobek).';
            }
            if (browserBtn) browserBtn.style.display = 'inline-flex';
            if (mainBtn) mainBtn.innerHTML = '&#128438; CETAK STRUK (RAW)';
        } else {
            if (badge) {
                badge.innerHTML = '&#9675; Mode Browser (Bridge Belum Aktif)';
                badge.style.background = '#fef3c7';
                badge.style.color = '#92400e';
                badge.style.borderColor = '#fcd34d';
            }
            if (browserBtn) browserBtn.style.display = 'none';
        }
    }

    function checkStatus() {
        return fetchWithTimeout(BRIDGE_URL + '/status', {
            method: 'GET',
            mode: 'cors',
            cache: 'no-store'
        }, 900)
            .then(function (res) {
                if (!res.ok) throw new Error('HTTP ' + res.status);
                return res.json();
            })
            .then(function (data) {
                updateStatusUi(data);
                return data;
            })
            .catch(function () {
                updateStatusUi(null);
                return null;
            });
    }

    function getRawReceiptText() {
        var pre = document.querySelector('.receipt-pre');
        if (!pre) return '';
        return (pre.textContent || pre.innerText || '').replace(/\u00a0/g, ' ').replace(/\r\n/g, '\n');
    }

    function cetakStruk() {
        var mainBtn = document.getElementById('btn-raw-print');
        var text = getRawReceiptText();
        if (!text) {
            win.print();
            return Promise.resolve(false);
        }

        var origHtml = mainBtn ? mainBtn.innerHTML : '';
        if (mainBtn) {
            mainBtn.disabled = true;
            mainBtn.innerHTML = 'Mencetak RAW...';
        }

        return fetchWithTimeout(BRIDGE_URL + '/print', {
            method: 'POST',
            mode: 'cors',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ text: text, trailingLines: 3 })
        }, 3000)
            .then(function (res) {
                return res.json().then(function (data) {
                    if (!res.ok || !data.ok) {
                        throw new Error((data && data.error) ? data.error : 'Gagal cetak RAW');
                    }
                    if (mainBtn) {
                        mainBtn.innerHTML = '&#10004; TERCETAK (' + (data.printer || 'POS') + ')';
                        setTimeout(function () {
                            mainBtn.disabled = false;
                            mainBtn.innerHTML = origHtml || '&#128438; CETAK STRUK (RAW)';
                        }, 1500);
                    }
                    updateStatusUi(data);
                    return true;
                });
            })
            .catch(function (err) {
                if (mainBtn) {
                    mainBtn.disabled = false;
                    mainBtn.innerHTML = origHtml;
                }
                // Jika error berasal dari spooler printer (bridge hidup tapi printer gagal), beritahu user
                if (err && err.message && err.message.indexOf('Gagal membuka printer') === 0) {
                    alert(err.message + '\nSilakan cek koneksi printer atau klik "Dialog Browser" untuk cetak manual.');
                    return false;
                }
                // Bridge tidak aktif di PC ini -> fallback ke dialog print browser normal
                win.print();
                return false;
            });
    }

    win.KspRawPrint = {
        checkStatus: checkStatus,
        print: cetakStruk
    };
    win.kspCetakStruk = cetakStruk;

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', checkStatus);
    } else {
        checkStatus();
    }
})(window);
