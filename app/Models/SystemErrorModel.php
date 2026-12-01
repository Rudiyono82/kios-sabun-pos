<?php

namespace App\Models;

use CodeIgniter\Database\Query;
use CodeIgniter\Model;
use Throwable;

class SystemErrorModel extends Model
{
    protected $table            = 'system_errors';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'level',
        'source',
        'modul',
        'error_code',
        'error_message',
        'file_path',
        'line_number',
        'request_method',
        'request_url',
        'request_payload',
        'sql_query',
        'stack_trace',
        'id_cabang',
        'nama_cabang',
        'kode_user',
        'nama_user',
        'role',
        'ip_address',
        'user_agent',
        'status_penanganan',
        'catatan_admin',
        'resolved_by',
        'resolved_at',
        'created_at',
    ];
    protected $useTimestamps    = false;

    /** @var array<int, array<string, mixed>> */
    private static array $pendingQueue = [];
    private static bool $isFlushing = false;
    private static bool $shutdownRegistered = false;
    private static bool $tableEnsured = false;

    /**
     * Hitung jumlah error baru (belum ditangani) untuk badge notifikasi Admin
     */
    public function countBaru(): int
    {
        try {
            self::ensureTableExists(\Config\Database::connect());
            return $this->where('status_penanganan', 'BARU')->countAllResults();
        } catch (Throwable $e) {
            return 0;
        }
    }

    /**
     * Pastikan tabel system_errors tersedia di SQLite maupun MySQL
     */
    public static function ensureTableExists($db): void
    {
        if (self::$tableEnsured) {
            return;
        }

        try {
            $isMysql = (strpos(strtolower($db->DBDriver ?? ''), 'mysql') !== false);
            if ($isMysql) {
                $db->query("CREATE TABLE IF NOT EXISTS `system_errors` (
                    `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
                    `level` VARCHAR(20) DEFAULT 'ERROR',
                    `source` VARCHAR(50) DEFAULT 'BACKEND',
                    `modul` VARCHAR(60) DEFAULT 'SYSTEM',
                    `error_code` VARCHAR(50) NULL,
                    `error_message` TEXT NOT NULL,
                    `file_path` VARCHAR(255) NULL,
                    `line_number` INT DEFAULT 0,
                    `request_method` VARCHAR(10) NULL,
                    `request_url` VARCHAR(500) NULL,
                    `request_payload` TEXT NULL,
                    `sql_query` TEXT NULL,
                    `stack_trace` TEXT NULL,
                    `id_cabang` INT DEFAULT 1,
                    `nama_cabang` VARCHAR(100) NULL,
                    `kode_user` VARCHAR(50) NULL,
                    `nama_user` VARCHAR(100) NULL,
                    `role` VARCHAR(30) NULL,
                    `ip_address` VARCHAR(45) NULL,
                    `user_agent` VARCHAR(255) NULL,
                    `status_penanganan` VARCHAR(20) DEFAULT 'BARU',
                    `catatan_admin` TEXT NULL,
                    `resolved_by` VARCHAR(100) NULL,
                    `resolved_at` DATETIME NULL,
                    `created_at` DATETIME NOT NULL,
                    INDEX `idx_syserr_status` (`status_penanganan`),
                    INDEX `idx_syserr_created` (`created_at`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
            } else {
                $db->query("CREATE TABLE IF NOT EXISTS `system_errors` (
                    `id` INTEGER PRIMARY KEY AUTOINCREMENT,
                    `level` VARCHAR(20) DEFAULT 'ERROR',
                    `source` VARCHAR(50) DEFAULT 'BACKEND',
                    `modul` VARCHAR(60) DEFAULT 'SYSTEM',
                    `error_code` VARCHAR(50) NULL,
                    `error_message` TEXT NOT NULL,
                    `file_path` VARCHAR(255) NULL,
                    `line_number` INTEGER DEFAULT 0,
                    `request_method` VARCHAR(10) NULL,
                    `request_url` VARCHAR(500) NULL,
                    `request_payload` TEXT NULL,
                    `sql_query` TEXT NULL,
                    `stack_trace` TEXT NULL,
                    `id_cabang` INTEGER DEFAULT 1,
                    `nama_cabang` VARCHAR(100) NULL,
                    `kode_user` VARCHAR(50) NULL,
                    `nama_user` VARCHAR(100) NULL,
                    `role` VARCHAR(30) NULL,
                    `ip_address` VARCHAR(45) NULL,
                    `user_agent` VARCHAR(255) NULL,
                    `status_penanganan` VARCHAR(20) DEFAULT 'BARU',
                    `catatan_admin` TEXT NULL,
                    `resolved_by` VARCHAR(100) NULL,
                    `resolved_at` DATETIME NULL,
                    `created_at` DATETIME NOT NULL
                )");
            }
            self::$tableEnsured = true;
        } catch (Throwable $e) {
            // Jangan gagalkan request utama jika DDL helper gagal
        }
    }

    /**
     * Tangkap kegagalan query SQL dari CodeIgniter DBQuery event (termasuk yang terjadi di dalam transaksi)
     */
    public static function captureDbQueryError(Query $query): void
    {
        if (self::$isFlushing || !$query->hasError()) {
            return;
        }

        $sql = (string)$query->getQuery();
        // Cegah rekursi jika error terjadi pada tabel system_errors sendiri
        if (stripos($sql, 'system_errors') !== false) {
            return;
        }

        $traceFrames = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 15);
        $callerFile = null;
        $callerLine = 0;
        foreach ($traceFrames as $frame) {
            $f = $frame['file'] ?? '';
            if ($f && str_contains($f, DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR) && !str_contains($f, 'SystemErrorModel.php')) {
                $callerFile = self::normalizeFilePath($f);
                $callerLine = (int)($frame['line'] ?? 0);
                break;
            }
        }

        self::enqueue([
            'level'         => 'DB_ERROR',
            'source'        => 'DB_QUERY',
            'error_code'    => (string)$query->getErrorCode(),
            'error_message' => (string)$query->getErrorMessage() ?: 'Database query failed',
            'file_path'     => $callerFile,
            'line_number'   => $callerLine,
            'sql_query'     => mb_substr($sql, 0, 4000),
            'stack_trace'   => self::formatBacktrace($traceFrames),
        ]);
    }

    /**
     * Tangkap Throwable / Exception (dari global handler atau blok try/catch)
     */
    public static function captureException(Throwable $e, int $statusCode = 500, ?string $modul = null, ?array $extra = null): void
    {
        if (self::$isFlushing) {
            return;
        }

        self::enqueue([
            'level'           => $statusCode >= 500 ? 'CRITICAL' : 'ERROR',
            'source'          => 'EXCEPTION',
            'modul'           => $modul,
            'error_code'      => (string)($e->getCode() ?: $statusCode),
            'error_message'   => $e->getMessage() ?: get_class($e),
            'file_path'       => self::normalizeFilePath($e->getFile()),
            'line_number'     => (int)$e->getLine(),
            'stack_trace'     => mb_substr($e->getTraceAsString(), 0, 4000),
            'request_payload' => $extra ? self::sanitizePayload($extra) : null,
        ]);
    }

    /**
     * Tangkap error logis / rollback transaksi secara eksplisit dari Controller
     */
    public static function capture(string $level, string $source, string $modul, string $message, array $context = []): void
    {
        if (self::$isFlushing) {
            return;
        }

        $traceFrames = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 6);
        $caller = $traceFrames[0] ?? [];

        self::enqueue([
            'level'           => strtoupper($level),
            'source'          => strtoupper($source),
            'modul'           => strtoupper($modul),
            'error_code'      => (string)($context['error_code'] ?? '500'),
            'error_message'   => $message,
            'file_path'       => isset($caller['file']) ? self::normalizeFilePath($caller['file']) : null,
            'line_number'     => (int)($caller['line'] ?? 0),
            'sql_query'       => isset($context['sql_query']) ? mb_substr((string)$context['sql_query'], 0, 4000) : null,
            'request_payload' => isset($context['payload']) ? self::sanitizePayload($context['payload']) : null,
            'stack_trace'     => self::formatBacktrace($traceFrames),
        ]);
    }

    /**
     * Masukkan error ke antrean request saat ini agar tidak ter-rollback oleh transaksi DB yang gagal
     */
    private static function enqueue(array $entry): void
    {
        if (!self::$shutdownRegistered) {
            self::$shutdownRegistered = true;
            register_shutdown_function([self::class, 'flush']);
        }

        $ctx = self::collectRequestContext();

        // Jika error_message identik sudah masuk di request ini (mis. DB_QUERY + rollback controller), perkaya/hindari duplikasi persis
        foreach (self::$pendingQueue as $queued) {
            if ($queued['error_message'] === ($entry['error_message'] ?? '') && $queued['source'] === ($entry['source'] ?? '')) {
                return;
            }
        }

        self::$pendingQueue[] = [
            'level'             => $entry['level'] ?? 'ERROR',
            'source'            => $entry['source'] ?? 'BACKEND',
            'modul'             => strtoupper($entry['modul'] ?? $ctx['modul']),
            'error_code'        => mb_substr((string)($entry['error_code'] ?? ''), 0, 50),
            'error_message'     => mb_substr((string)($entry['error_message'] ?? 'Unknown error'), 0, 4000),
            'file_path'         => $entry['file_path'] ? mb_substr((string)$entry['file_path'], 0, 255) : null,
            'line_number'       => (int)($entry['line_number'] ?? 0),
            'request_method'    => $ctx['request_method'],
            'request_url'       => $ctx['request_url'],
            'request_payload'   => $entry['request_payload'] ?? $ctx['request_payload'],
            'sql_query'         => $entry['sql_query'] ?? null,
            'stack_trace'       => $entry['stack_trace'] ?? null,
            'id_cabang'         => $ctx['id_cabang'],
            'nama_cabang'       => $ctx['nama_cabang'],
            'kode_user'         => $ctx['kode_user'],
            'nama_user'         => $ctx['nama_user'],
            'role'              => $ctx['role'],
            'ip_address'        => $ctx['ip_address'],
            'user_agent'        => $ctx['user_agent'],
            'status_penanganan' => 'BARU',
            'created_at'        => date('Y-m-d H:i:s'),
        ];
    }

    /**
     * Tulis seluruh antrean error ke database menggunakan koneksi independen (di luar transaksi yang gagal)
     */
    public static function flush(): void
    {
        if (self::$isFlushing || empty(self::$pendingQueue)) {
            return;
        }

        self::$isFlushing = true;
        $items = self::$pendingQueue;
        self::$pendingQueue = [];

        try {
            // Pada MySQL gunakan koneksi baru (getShared = false) agar aman di luar transaksi yang gagal;
            // pada SQLite gunakan koneksi aktif jika tidak ada transaksi terbuka untuk mencegah SQLITE_BUSY.
            $sharedDb = \Config\Database::connect();
            $isMysql = (strpos(strtolower($sharedDb->DBDriver ?? ''), 'mysql') !== false);
            $db = ($isMysql || (int)($sharedDb->transDepth ?? 0) > 0)
                ? \Config\Database::connect(null, false)
                : $sharedDb;
            self::ensureTableExists($db);

            foreach ($items as $row) {
                $db->table('system_errors')->insert($row);
            }
        } catch (Throwable $e) {
            log_message('error', '[SystemErrorModel::flush] Failed persisting system error: ' . $e->getMessage());
        } finally {
            self::$isFlushing = false;
        }
    }

    private static function collectRequestContext(): array
    {
        $method = 'CLI';
        $url = 'cli';
        $payloadStr = null;
        $ip = '127.0.0.1';
        $ua = 'CLI';
        $modul = 'SYSTEM';

        if (!is_cli()) {
            try {
                $request = \Config\Services::request();
                $method = strtoupper($request->getMethod());
                $uriPath = ltrim((string)$request->getUri()->getPath(), '/');
                $queryStr = (string)$request->getUri()->getQuery();
                $url = mb_substr('/' . $uriPath . ($queryStr ? '?' . $queryStr : ''), 0, 500);
                $ip = (string)$request->getIPAddress();
                $ua = mb_substr((string)$request->getUserAgent(), 0, 255);
                $modul = self::detectModulFromPath($uriPath);

                $rawPayload = null;
                $jsonBody = $request->getJSON(true);
                if (!empty($jsonBody) && is_array($jsonBody)) {
                    $rawPayload = $jsonBody;
                } else {
                    $postBody = $request->getPost();
                    if (!empty($postBody) && is_array($postBody)) {
                        $rawPayload = $postBody;
                    }
                }
                if ($rawPayload !== null) {
                    $payloadStr = self::sanitizePayload($rawPayload);
                }
            } catch (Throwable $t) {}
        }

        $idCabang = 1;
        $namaCabang = 'KSP Metland Cileungsi (Pusat)';
        $kodeUser = 'GUEST';
        $namaUser = 'Tamu / Sistem';
        $role = 'guest';

        try {
            $session = session();
            $idCabang = (int)($session->get('id_cabang') ?: 1);
            $namaCabang = (string)($session->get('nama_cabang') ?: 'KSP Metland Cileungsi (Pusat)');
            $kodeUser = (string)($session->get('kode_user') ?: ($session->get('username') ?: 'GUEST'));
            $namaUser = (string)($session->get('nama_user') ?: 'Tamu / Sistem');
            $role = (string)($session->get('role') ?: 'guest');
        } catch (Throwable $t) {}

        return [
            'request_method'  => mb_substr($method, 0, 10),
            'request_url'     => $url,
            'request_payload' => $payloadStr,
            'ip_address'      => mb_substr($ip, 0, 45),
            'user_agent'      => $ua,
            'modul'           => $modul,
            'id_cabang'       => $idCabang,
            'nama_cabang'     => mb_substr($namaCabang, 0, 100),
            'kode_user'       => mb_substr($kodeUser, 0, 50),
            'nama_user'       => mb_substr($namaUser, 0, 100),
            'role'            => mb_substr($role, 0, 30),
        ];
    }

    private static function detectModulFromPath(string $path): string
    {
        $first = strtolower(explode('/', trim($path, '/'))[0] ?? '');
        return match ($first) {
            'pos'           => 'POS',
            'penjualan'     => 'PENJUALAN',
            'pembelian'     => 'PEMBELIAN',
            'pending-stok'  => 'PENDING_STOK',
            'barang'        => 'BARANG',
            'keuangan'      => 'KEUANGAN',
            'stok-opname'   => 'STOK_OPNAME',
            'transfer-stok' => 'TRANSFER_STOK',
            'retur'         => 'RETUR',
            'produksi'      => 'PRODUKSI',
            'laporan', 'laporan-owner' => 'LAPORAN',
            'auth', 'login', 'profile' => 'AUTH',
            'cabang', 'karyawan', 'member', 'supplier', 'kategori', 'satuan' => strtoupper($first),
            default         => 'SYSTEM',
        };
    }

    private static function sanitizePayload($data): ?string
    {
        if (!is_array($data)) {
            return mb_substr((string)$data, 0, 4000);
        }

        $sensitiveKeys = ['password', 'password_admin', 'pass', 'csrf_token_name', 'token', 'secret'];
        $clean = [];
        foreach ($data as $k => $v) {
            $kLower = strtolower((string)$k);
            $isSensitive = false;
            foreach ($sensitiveKeys as $sk) {
                if (str_contains($kLower, $sk)) {
                    $isSensitive = true;
                    break;
                }
            }
            if ($isSensitive) {
                $clean[$k] = '***';
            } elseif (is_array($v)) {
                $clean[$k] = json_decode((string)self::sanitizePayload($v), true) ?? $v;
            } else {
                $clean[$k] = $v;
            }
        }

        $encoded = json_encode($clean, JSON_UNESCAPED_UNICODE);
        return $encoded ? mb_substr($encoded, 0, 4000) : null;
    }

    private static function normalizeFilePath(string $path): string
    {
        $root = rtrim(str_replace('\\', '/', ROOTPATH), '/') . '/';
        $norm = str_replace('\\', '/', $path);
        return str_starts_with($norm, $root) ? substr($norm, strlen($root)) : $norm;
    }

    private static function formatBacktrace(array $frames): string
    {
        $lines = [];
        foreach ($frames as $idx => $f) {
            $file = isset($f['file']) ? self::normalizeFilePath($f['file']) : '[internal]';
            $line = $f['line'] ?? 0;
            $fn = ($f['class'] ?? '') . ($f['type'] ?? '') . ($f['function'] ?? '');
            $lines[] = "#{$idx} {$file}:{$line} {$fn}()";
        }
        return mb_substr(implode("\n", $lines), 0, 4000);
    }
}
