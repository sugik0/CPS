<?php
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

date_default_timezone_set('Asia/Makassar');

function loadCpsConfig(): array
{
    $config = [];
    $candidates = [];
    $envPath = getenv('CPS_CONFIG_PATH');
    if (is_string($envPath) && $envPath !== '') {
        $candidates[] = $envPath;
    }
    $candidates[] = dirname(__DIR__) . '/config.cps.php';
    $candidates[] = __DIR__ . '/config.cps.php';

    foreach ($candidates as $path) {
        if (is_file($path) && is_readable($path)) {
            $loaded = require $path;
            if (is_array($loaded)) {
                $config = $loaded;
                break;
            }
        }
    }

    $getEnvOrCfg = static function (string $key, $default = '') use ($config) {
        $envVal = getenv($key);
        if ($envVal !== false && $envVal !== '') {
            return $envVal;
        }
        return $config[$key] ?? $default;
    };

    $originsRaw = $getEnvOrCfg('ALLOWED_ORIGINS', []);
    if (is_string($originsRaw)) {
        $origins = array_values(array_filter(array_map('trim', explode(',', $originsRaw))));
    } elseif (is_array($originsRaw)) {
        $origins = array_values(array_filter(array_map(static fn($o) => trim((string)$o), $originsRaw)));
    } else {
        $origins = [];
    }

    return [
        'DB_HOST'         => (string)$getEnvOrCfg('DB_HOST', 'localhost'),
        'DB_NAME'         => (string)$getEnvOrCfg('DB_NAME', ''),
        'DB_USER'         => (string)$getEnvOrCfg('DB_USER', ''),
        'DB_PASS'         => (string)$getEnvOrCfg('DB_PASS', ''),
        'DB_CHARSET'      => (string)$getEnvOrCfg('DB_CHARSET', 'utf8mb4'),
        'ADMIN_PIN_HASH'  => (string)$getEnvOrCfg('ADMIN_PIN_HASH', ''),
        'TOKEN_SECRET'    => (string)$getEnvOrCfg('TOKEN_SECRET', ''),
        'TOKEN_TTL_SEC'   => max(300, (int)$getEnvOrCfg('TOKEN_TTL_SEC', 43200)),
        'BOT_SECRET'      => (string)$getEnvOrCfg('BOT_SECRET', ''),
        'ALLOWED_ORIGINS' => $origins,
    ];
}

function isValidDateYmd(string $date): bool
{
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m)) {
        return false;
    }
    return checkdate((int)$m[2], (int)$m[3], (int)$m[1]);
}

function isValidDateTimeYmdHis(string $dateTime): bool
{
    if (!preg_match('/^(\d{4}-\d{2}-\d{2})\s+(\d{2}):(\d{2}):(\d{2})$/', $dateTime, $m)) {
        return false;
    }
    if (!isValidDateYmd($m[1])) {
        return false;
    }
    $hour = (int)$m[2];
    $min  = (int)$m[3];
    $sec  = (int)$m[4];
    return ($hour >= 0 && $hour <= 23 && $min >= 0 && $min <= 59 && $sec >= 0 && $sec <= 59);
}

function requirePost(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        http_response_code(405);
        echo json_encode(["status" => "error", "message" => "Metode harus POST."]);
        exit();
    }
}

function base64UrlEncode(string $data): string
{
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function base64UrlDecode(string $data): ?string
{
    $pad = strlen($data) % 4;
    if ($pad > 0) {
        $data .= str_repeat('=', 4 - $pad);
    }
    $decoded = base64_decode(strtr($data, '-_', '+/'), true);
    return ($decoded === false) ? null : $decoded;
}

function getBearerToken(): string
{
    $header = '';
    if (!empty($_SERVER['HTTP_AUTHORIZATION'])) {
        $header = (string)$_SERVER['HTTP_AUTHORIZATION'];
    } elseif (!empty($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
        $header = (string)$_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
    } elseif (function_exists('getallheaders')) {
        $headers = getallheaders();
        if (is_array($headers)) {
            foreach ($headers as $k => $v) {
                if (strtolower((string)$k) === 'authorization') {
                    $header = (string)$v;
                    break;
                }
            }
        }
    }

    if (preg_match('/^\s*Bearer\s+(.+)\s*$/i', $header, $m)) {
        return trim($m[1]);
    }
    return '';
}

function createAdminToken(string $secret, int $ttl): string
{
    $now = time();
    $payload = json_encode([
        'role' => 'admin',
        'iat'  => $now,
        'exp'  => $now + $ttl,
    ]);
    $payloadB64 = base64UrlEncode((string)$payload);
    $sigRaw = hash_hmac('sha256', $payloadB64, $secret, true);
    return $payloadB64 . '.' . base64UrlEncode($sigRaw);
}

function verifyAdminToken(string $token, string $secret): bool
{
    if ($token === '' || $secret === '') {
        return false;
    }
    $parts = explode('.', $token);
    if (count($parts) !== 2) {
        return false;
    }
    [$payloadB64, $sigB64] = $parts;
    if ($payloadB64 === '' || $sigB64 === '') {
        return false;
    }

    $expectedSig = base64UrlEncode(hash_hmac('sha256', $payloadB64, $secret, true));
    if (!hash_equals($expectedSig, $sigB64)) {
        return false;
    }

    $payloadJson = base64UrlDecode($payloadB64);
    if ($payloadJson === null) {
        return false;
    }
    $payload = json_decode($payloadJson, true);
    if (!is_array($payload)) {
        return false;
    }

    $exp = (int)($payload['exp'] ?? 0);
    return ($payload['role'] ?? '') === 'admin' && $exp > time();
}

function requireAdminAuth(array $cpsConfig): void
{
    if ($cpsConfig['TOKEN_SECRET'] === '') {
        error_log('CPS auth error: TOKEN_SECRET is not configured.');
        http_response_code(500);
        echo json_encode(["status" => "error", "message" => "Konfigurasi autentikasi server belum lengkap."]);
        exit();
    }

    $token = getBearerToken();
    if (!verifyAdminToken($token, $cpsConfig['TOKEN_SECRET'])) {
        http_response_code(401);
        echo json_encode(["status" => "error", "message" => "Sesi admin tidak valid atau telah berakhir."]);
        exit();
    }
}

function handleActionException(\Throwable $e, string $context, bool $allowDomainMessage = true): string
{
    error_log("[CPS:{$context}] " . $e->getMessage());
    if ($allowDomainMessage && !($e instanceof \PDOException) && $e instanceof \Exception) {
        return $e->getMessage();
    }
    return 'Terjadi kesalahan pada server.';
}

$cpsConfig = loadCpsConfig();

$origin = trim((string)($_SERVER['HTTP_ORIGIN'] ?? ''));
$allowedOrigins = $cpsConfig['ALLOWED_ORIGINS'];
$isAllowedOrigin = ($origin !== '' && in_array($origin, $allowedOrigins, true));

if ($isAllowedOrigin) {
    header("Access-Control-Allow-Origin: " . $origin);
    header("Vary: Origin");
}
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header("Content-Type: application/json; charset=UTF-8");

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    if ($origin !== '' && !$isAllowedOrigin) {
        http_response_code(403);
        echo json_encode(["status" => "error", "message" => "Origin tidak diizinkan."]);
        exit();
    }
    http_response_code(200);
    exit();
}

if ($origin !== '' && !$isAllowedOrigin) {
    http_response_code(403);
    echo json_encode(["status" => "error", "message" => "Origin tidak diizinkan."]);
    exit();
}

$host    = $cpsConfig['DB_HOST'];
$db      = $cpsConfig['DB_NAME'];
$user    = $cpsConfig['DB_USER'];
$pass    = $cpsConfig['DB_PASS'];
$charset = $cpsConfig['DB_CHARSET'];

if ($db === '' || $user === '') {
    error_log('CPS config error: DB_NAME or DB_USER is not configured.');
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Konfigurasi database server belum lengkap."]);
    exit();
}

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
    $pdo->exec("SET time_zone = '+08:00'");
} catch (\PDOException $e) {
    error_log('Database connection failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Koneksi database gagal."]);
    exit();
}

$action = trim((string)($_GET['action'] ?? ''));
$rawBody = file_get_contents('php://input');
$decodedInput = ($rawBody !== false && $rawBody !== '') ? json_decode($rawBody, true) : [];
$input = is_array($decodedInput) ? $decodedInput : [];

$publicActions = ['get_init_data', 'verify_admin_pin', 'bot_cek_tagihan', 'bot_cek_tempek'];
if ($action !== '' && !in_array($action, $publicActions, true)) {
    requireAdminAuth($cpsConfig);
}

$postOnlyActions = [
    'verify_admin_pin',
    'create_acara',
    'update_status_pembayaran',
    'add_tempek',
    'edit_tempek',
    'delete_tempek',
    'add_anggota',
    'edit_anggota',
    'delete_anggota',
    'update_status_anggota',
    'bayar_rapel',
    'selesaikan_acara',
    'wa_logout',
    'bot_cek_tagihan',
    'bot_cek_tempek',
    'set_nominal_tagihan',
    'tambah_kas_transaksi',
    'hapus_kas_transaksi',
    'delete_acara',
];
if (in_array($action, $postOnlyActions, true)) {
    requirePost();
}

function catatPembayaranLog(
    PDO $pdo,
    int $pembayaranId,
    int $acaraId,
    int $anggotaId,
    int $nominal,
    string $metode = 'tunai',
    ?string $tglBayar = null,
    string $keterangan = '',
    string $jenis = 'masuk'
): void {
    if ($pembayaranId <= 0 || $acaraId <= 0 || $anggotaId <= 0 || $nominal <= 0) {
        return;
    }

    $jenisValid  = ($jenis === 'keluar') ? 'keluar' : 'masuk';
    $metodeValid = ($metode === 'transfer') ? 'transfer' : 'tunai';

    $tglRaw = trim((string)($tglBayar ?? ''));
    if (isValidDateTimeYmdHis($tglRaw)) {
        $tglFinal = $tglRaw;
    } elseif (isValidDateYmd($tglRaw)) {
        $tglFinal = $tglRaw . ' ' . date('H:i:s');
    } else {
        $tglFinal = date('Y-m-d H:i:s');
    }

    $ketFinal = '';
    if ($keterangan !== '') {
        $ketFinal = function_exists('mb_substr')
            ? mb_substr($keterangan, 0, 255)
            : substr($keterangan, 0, 255);
    }

    $stmtLog = $pdo->prepare("
        INSERT INTO pembayaran_log (pembayaran_id, acara_id, anggota_id, nominal, jenis, metode, tgl_bayar, keterangan)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmtLog->execute([
        $pembayaranId,
        $acaraId,
        $anggotaId,
        $nominal,
        $jenisValid,
        $metodeValid,
        $tglFinal,
        $ketFinal !== '' ? $ketFinal : null
    ]);
}

switch ($action) {

    // === VERIFIKASI PIN ADMIN (KEMBALIKAN BEARER TOKEN) ===
    case 'verify_admin_pin':
        $pin = trim((string)($input['pin'] ?? ''));
        if ($cpsConfig['ADMIN_PIN_HASH'] === '' || $cpsConfig['TOKEN_SECRET'] === '') {
            error_log('CPS auth error: ADMIN_PIN_HASH or TOKEN_SECRET is not configured.');
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => "Konfigurasi autentikasi admin belum lengkap."]);
            break;
        }
        if ($pin === '' || !password_verify($pin, $cpsConfig['ADMIN_PIN_HASH'])) {
            http_response_code(401);
            echo json_encode(["status" => "error", "message" => "PIN salah."]);
            break;
        }

        $token = createAdminToken($cpsConfig['TOKEN_SECRET'], (int)$cpsConfig['TOKEN_TTL_SEC']);
        echo json_encode([
            "status"     => "success",
            "token"      => $token,
            "expires_in" => (int)$cpsConfig['TOKEN_TTL_SEC']
        ]);
        break;

    // === GET INIT DATA (PUBLIK - TANPA NO HP) ===
    case 'get_init_data':
        try {
            $tempek = $pdo->query("SELECT * FROM tempek ORDER BY id ASC")->fetchAll();
            $anggota = $pdo->query("
                SELECT a.id,
                       a.tempek_id,
                       a.nama,
                       a.status,
                       COALESCE(t.nama_tempek, '-') AS nama_tempek
                FROM anggota a
                LEFT JOIN tempek t ON a.tempek_id = t.id
                ORDER BY a.tempek_id ASC, a.status ASC, a.nama ASC
            ")->fetchAll();
            $acara = $pdo->query("SELECT * FROM acara ORDER BY id DESC")->fetchAll();
            $pembayaran = $pdo->query("SELECT * FROM pembayaran")->fetchAll();

            echo json_encode([
                "status" => "success",
                "data" => [
                    "tempekList" => $tempek,
                    "anggotaList" => $anggota,
                    "acaraList" => $acara,
                    "pembayaranList" => $pembayaran
                ]
            ]);
        } catch (Exception $e) {
            echo json_encode(["status" => "error", "message" => handleActionException($e, 'get_init_data', false)]);
        }
        break;

    // === GET INIT DATA ADMIN (TERAUTENTIKASI - DENGAN NO HP & RIWAYAT) ===
    case 'get_admin_init_data':
        try {
            $tempek = $pdo->query("SELECT * FROM tempek ORDER BY id ASC")->fetchAll();
            $anggota = $pdo->query("
                SELECT a.*,
                       COALESCE(t.nama_tempek, '-') AS nama_tempek,
                       (SELECT COUNT(*) FROM pembayaran p WHERE p.anggota_id = a.id) AS total_tagihan_row,
                       (SELECT COUNT(*) FROM pembayaran_log pl WHERE pl.anggota_id = a.id) AS total_log_kas
                FROM anggota a
                LEFT JOIN tempek t ON a.tempek_id = t.id
                ORDER BY a.tempek_id ASC, a.status ASC, a.nama ASC
            ")->fetchAll();
            $acara = $pdo->query("SELECT * FROM acara ORDER BY id DESC")->fetchAll();
            $pembayaran = $pdo->query("SELECT * FROM pembayaran")->fetchAll();

            echo json_encode([
                "status" => "success",
                "data" => [
                    "tempekList" => $tempek,
                    "anggotaList" => $anggota,
                    "acaraList" => $acara,
                    "pembayaranList" => $pembayaran
                ]
            ]);
        } catch (Exception $e) {
            echo json_encode(["status" => "error", "message" => handleActionException($e, 'get_admin_init_data', false)]);
        }
        break;

    // === GET ANGGOTA (DENGAN STATUS & HITUNGAN RIWAYAT) ===
    case 'get_anggota':
        try {
            $anggota = $pdo->query("
                SELECT a.*,
                       COALESCE(t.nama_tempek, '-') AS nama_tempek,
                       (SELECT COUNT(*) FROM pembayaran p WHERE p.anggota_id = a.id) AS total_tagihan_row,
                       (SELECT COUNT(*) FROM pembayaran_log pl WHERE pl.anggota_id = a.id) AS total_log_kas
                FROM anggota a
                LEFT JOIN tempek t ON a.tempek_id = t.id
                ORDER BY a.status ASC, a.nama ASC
            ")->fetchAll();

            echo json_encode([
                "status" => "success",
                "data"   => $anggota
            ]);
        } catch (Exception $e) {
            echo json_encode(["status" => "error", "message" => handleActionException($e, 'get_anggota', false)]);
        }
        break;

    // === CREATE ACARA (HANYA ANGGOTA AKTIF, OPSI BEBAS IURAN & NOMINAL 0) ===
    case 'create_acara':
        $namaAcara  = trim((string)($input['nama_acara'] ?? ''));
        $kategori   = trim((string)($input['kategori'] ?? 'Suka'));
        $rawNominal = $input['nominal_iuran'] ?? null;
        $tanggal    = trim((string)($input['tanggal'] ?? ''));
        if ($tanggal === '' || !isValidDateYmd($tanggal)) {
            $tanggal = date('Y-m-d');
        }

        $bebasRaw = is_array($input['anggota_bebas_ids'] ?? null) ? $input['anggota_bebas_ids'] : [];
        $bebasIds = [];
        foreach ($bebasRaw as $rawId) {
            if (is_scalar($rawId)) {
                $bid = (int)$rawId;
                if ($bid > 0) {
                    $bebasIds[$bid] = true;
                }
            }
        }

        $kategoriValid = ['Suka', 'Duka', 'Iuran Wajib'];
        if ($namaAcara === '' || !in_array($kategori, $kategoriValid, true)) {
            echo json_encode(["status" => "error", "message" => "Nama acara atau kategori tidak valid."]);
            break;
        }
        if ($rawNominal === null || !is_scalar($rawNominal) || !is_numeric($rawNominal)) {
            echo json_encode(["status" => "error", "message" => "Nominal iuran wajib berupa angka yang valid."]);
            break;
        }
        $nominal = (float)$rawNominal;
        if ($nominal < 0) {
            echo json_encode(["status" => "error", "message" => "Nominal iuran tidak boleh negatif."]);
            break;
        }

        $pdo->beginTransaction();
        try {
            $stmtAcara = $pdo->prepare("
                INSERT INTO acara (nama_acara, kategori, nominal_iuran, tanggal, status)
                VALUES (?, ?, ?, ?, 'aktif')
            ");
            $stmtAcara->execute([$namaAcara, $kategori, $nominal, $tanggal]);
            $acaraId = $pdo->lastInsertId();

            // Hanya buat tagihan untuk anggota berstatus 'aktif'
            $anggotaList = $pdo->query("SELECT id FROM anggota WHERE status = 'aktif'")->fetchAll();
            $stmtPay = $pdo->prepare("
                INSERT INTO pembayaran (acara_id, anggota_id, status, nominal_tagihan, nominal_terbayar)
                VALUES (?, ?, ?, NULL, 0)
            ");

            foreach ($anggotaList as $row) {
                $aid = (int)$row['id'];
                if ($nominal <= 0) {
                    // Nominal 0 (misal Iuran Wajib Lama) -> semua 'bebas' dulu
                    $statusAwal = 'bebas';
                } else {
                    $statusAwal = isset($bebasIds[$aid]) ? 'bebas' : 'belum_bayar';
                }
                $stmtPay->execute([$acaraId, $aid, $statusAwal]);
            }

            $pdo->commit();
            echo json_encode([
                "status"   => "success",
                "message"  => "Acara '{$namaAcara}' berhasil dibuat.",
                "acara_id" => $acaraId
            ]);
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            echo json_encode(["status" => "error", "message" => handleActionException($e, 'create_acara')]);
        }
        break;

    // === UPDATE STATUS PEMBAYARAN (CATAT LOG MASUK & AUTO-BALIK SAAT BATAL) ===
    case 'update_status_pembayaran':
        $payId      = (int)($input['pembayaran_id'] ?? $input['id'] ?? 0);
        $acaraId    = (int)($input['acara_id'] ?? 0);
        $anggotaId  = (int)($input['anggota_id'] ?? 0);
        $statusBaru = trim((string)($input['status'] ?? ''));
        $metodeRaw  = strtolower(trim((string)($input['metode'] ?? 'tunai')));
        $metode     = in_array($metodeRaw, ['transfer', 'transfer bank'], true) ? 'transfer' : 'tunai';
        $ketInput   = trim((string)($input['keterangan'] ?? ''));

        if (!in_array($statusBaru, ['lunas', 'belum_bayar', 'bebas'], true)) {
            echo json_encode(['status' => 'error', 'message' => 'Status pembayaran tidak valid.']);
            break;
        }
        if ($payId <= 0 && ($acaraId <= 0 || $anggotaId <= 0)) {
            echo json_encode(['status' => 'error', 'message' => 'ID pembayaran atau pasangan acara & anggota wajib diisi.']);
            break;
        }

        $tglRaw = trim((string)($input['tgl_bayar'] ?? ''));
        if (isValidDateTimeYmdHis($tglRaw)) {
            $tglFinal = $tglRaw;
        } elseif (isValidDateYmd($tglRaw)) {
            $tglFinal = $tglRaw . ' ' . date('H:i:s');
        } else {
            $tglFinal = date('Y-m-d H:i:s');
        }

        $pdo->beginTransaction();
        try {
            $row = null;

            if ($payId > 0) {
                $stmtRow = $pdo->prepare("
                    SELECT p.*, ac.nominal_iuran
                    FROM pembayaran p
                    JOIN acara ac ON ac.id = p.acara_id
                    WHERE p.id = ?
                    LIMIT 1
                    FOR UPDATE
                ");
                $stmtRow->execute([$payId]);
                $row = $stmtRow->fetch(PDO::FETCH_ASSOC);

                if (!$row) {
                    $pdo->rollBack();
                    echo json_encode(['status' => 'error', 'message' => 'Data pembayaran tidak ditemukan.']);
                    break;
                }
            } else {
                $stmtRow = $pdo->prepare("
                    SELECT p.*, ac.nominal_iuran
                    FROM pembayaran p
                    JOIN acara ac ON ac.id = p.acara_id
                    WHERE p.acara_id = ? AND p.anggota_id = ?
                    LIMIT 1
                    FOR UPDATE
                ");
                $stmtRow->execute([$acaraId, $anggotaId]);
                $row = $stmtRow->fetch(PDO::FETCH_ASSOC);

                if (!$row) {
                    // Validasi acara & anggota ada sebelum membuat baris tagihan baru
                    $stmtAc = $pdo->prepare("SELECT id, nominal_iuran FROM acara WHERE id = ? LIMIT 1");
                    $stmtAc->execute([$acaraId]);
                    $ac = $stmtAc->fetch(PDO::FETCH_ASSOC);

                    $stmtAg = $pdo->prepare("SELECT id FROM anggota WHERE id = ? LIMIT 1");
                    $stmtAg->execute([$anggotaId]);
                    $ag = $stmtAg->fetch(PDO::FETCH_ASSOC);

                    if (!$ac || !$ag) {
                        $pdo->rollBack();
                        echo json_encode(['status' => 'error', 'message' => 'Data acara atau anggota tidak ditemukan.']);
                        break;
                    }

                    $nomDefault = (float)$ac['nominal_iuran'];
                    $stmtIns = $pdo->prepare("
                        INSERT INTO pembayaran (acara_id, anggota_id, status, tgl_bayar, nominal_tagihan, nominal_terbayar)
                        VALUES (?, ?, 'belum_bayar', NULL, NULL, 0)
                    ");
                    $stmtIns->execute([$acaraId, $anggotaId]);

                    $row = [
                        'id'               => (int)$pdo->lastInsertId(),
                        'acara_id'         => $acaraId,
                        'anggota_id'       => $anggotaId,
                        'status'           => 'belum_bayar',
                        'tgl_bayar'        => null,
                        'nominal_tagihan'  => null,
                        'nominal_terbayar' => 0,
                        'nominal_iuran'    => $nomDefault
                    ];
                }
            }

            $targetPayId     = (int)$row['id'];
            $targetAcaraId   = (int)$row['acara_id'];
            $targetAnggotaId = (int)$row['anggota_id'];
            $statusLama      = (string)$row['status'];
            $hasOverride     = $row['nominal_tagihan'] !== null && $row['nominal_tagihan'] !== '';
            $tagihan         = $hasOverride
                ? (int)round((float)$row['nominal_tagihan'])
                : (int)round((float)($row['nominal_iuran'] ?? 0));
            $terbayarLama    = (int)round((float)($row['nominal_terbayar'] ?? 0));

            $selisihMasuk         = 0;
            $totalDibalik         = 0;
            $logTerkait           = 0;
            $nominalTerbayarAkhir = $terbayarLama;
            $pesan                = '';

            if ($statusBaru === 'lunas') {
                $nominalTarget = ($tagihan > 0) ? $tagihan : $terbayarLama;
                $selisihMasuk  = max(0, $nominalTarget - $terbayarLama);

                if ($statusLama === 'lunas' && $selisihMasuk === 0) {
                    $pesan = 'Status pembayaran sudah Lunas, tidak ada perubahan log kas.';
                } else {
                    $stmtUpd = $pdo->prepare("
                        UPDATE pembayaran
                        SET status = 'lunas', nominal_terbayar = ?, tgl_bayar = ?
                        WHERE id = ?
                    ");
                    $stmtUpd->execute([$nominalTarget, $tglFinal, $targetPayId]);
                    $nominalTerbayarAkhir = $nominalTarget;

                    if ($selisihMasuk > 0) {
                        $ketMasuk = ($ketInput !== '')
                            ? $ketInput
                            : (($terbayarLama > 0) ? 'Pelunasan sisa pembayaran' : 'Pembayaran lunas');

                        catatPembayaranLog(
                            $pdo,
                            $targetPayId,
                            $targetAcaraId,
                            $targetAnggotaId,
                            $selisihMasuk,
                            $metode,
                            $tglFinal,
                            $ketMasuk,
                            'masuk'
                        );
                        $logTerkait++;
                        $pesan = 'Pembayaran ditandai Lunas. Kas masuk Rp '
                               . number_format($selisihMasuk, 0, ',', '.')
                               . ' tercatat (' . ($metode === 'transfer' ? 'Transfer Bank' : 'Tunai') . ').';
                    } else {
                        $pesan = 'Status pembayaran diperbarui menjadi Lunas (tidak ada selisih kas masuk baru).';
                    }
                }
            } else {
                // Perubahan ke 'belum_bayar' atau 'bebas' — reset saldo terbayar & tanggal bayar
                $stmtUpd = $pdo->prepare("
                    UPDATE pembayaran
                    SET status = ?, nominal_terbayar = 0, tgl_bayar = NULL
                    WHERE id = ?
                ");
                $stmtUpd->execute([$statusBaru, $targetPayId]);
                $nominalTerbayarAkhir = 0;

                // Hitung sisa bersih pembayaran_log per metode (anti-dobel balik)
                $stmtNetLog = $pdo->prepare("
                    SELECT metode,
                           COALESCE(SUM(CASE WHEN jenis = 'masuk' THEN CAST(nominal AS SIGNED) ELSE -CAST(nominal AS SIGNED) END), 0) AS net
                    FROM pembayaran_log
                    WHERE pembayaran_id = ?
                    GROUP BY metode
                    HAVING net > 0
                ");
                $stmtNetLog->execute([$targetPayId]);
                $netRows = $stmtNetLog->fetchAll(PDO::FETCH_ASSOC);

                $tglBatal    = date('Y-m-d H:i:s');
                $alasanBatal = ($ketInput !== '')
                    ? $ketInput
                    : (($statusBaru === 'bebas')
                        ? 'Pembatalan otomatis (status diubah ke Bebas)'
                        : 'Pembatalan otomatis (status dikembalikan ke Belum Bayar)');

                foreach ($netRows as $nr) {
                    $nomBalik    = (int)$nr['net'];
                    $metodeBalik = ($nr['metode'] === 'transfer') ? 'transfer' : 'tunai';

                    if ($nomBalik > 0) {
                        catatPembayaranLog(
                            $pdo,
                            $targetPayId,
                            $targetAcaraId,
                            $targetAnggotaId,
                            $nomBalik,
                            $metodeBalik,
                            $tglBatal,
                            $alasanBatal,
                            'keluar'
                        );
                        $totalDibalik += $nomBalik;
                        $logTerkait++;
                    }
                }

                $labelStatus = ($statusBaru === 'bebas') ? 'Bebas' : 'Belum Bayar';
                $pesan       = "Status pembayaran diperbarui menjadi {$labelStatus}.";

                if ($totalDibalik > 0) {
                    $pesan .= ' Log kas sebesar Rp ' . number_format($totalDibalik, 0, ',', '.') . ' otomatis dibalik.';
                } elseif ($terbayarLama > 0) {
                    $pesan .= ' Catatan: tidak ada log kas yang dibalik (kemungkinan pembayaran pra-migrasi).';
                }
            }

            $pdo->commit();

            // Jika ingin menambah kirim struk WA saat lunas, letakkan DI SINI (setelah commit)
            // agar kegagalan service WA tidak pernah membatalkan penyimpanan kas.

            echo json_encode([
                'status'           => 'success',
                'message'          => $pesan,
                'pembayaran_id'    => $targetPayId,
                'acara_id'         => $targetAcaraId,
                'anggota_id'       => $targetAnggotaId,
                'status_baru'      => $statusBaru,
                'nominal_terbayar' => $nominalTerbayarAkhir,
                'nominal_masuk'    => $selisihMasuk,
                'nominal_dibalik'  => $totalDibalik,
                'log_terkait'      => $logTerkait
            ]);
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            echo json_encode(['status' => 'error', 'message' => handleActionException($e, 'update_status_pembayaran')]);
        }
        break;

    // === CRUD TEMPEK ===
    case 'add_tempek':
        try {
            $nama = trim((string)($input['nama_tempek'] ?? ''));
            if ($nama === '') throw new Exception("Nama Tempek tidak boleh kosong.");
            $stmtCek = $pdo->prepare("SELECT id FROM tempek WHERE LOWER(TRIM(nama_tempek)) = LOWER(?) LIMIT 1");
            $stmtCek->execute([$nama]);
            if ($stmtCek->fetch()) {
                throw new Exception("Nama Tempek \"{$nama}\" sudah terdaftar.");
            }
            $stmt = $pdo->prepare("INSERT INTO tempek (nama_tempek) VALUES (?)");
            $stmt->execute([$nama]);
            echo json_encode(["status" => "success", "message" => "Tempek berhasil ditambahkan"]);
        } catch (Exception $e) {
            echo json_encode(["status" => "error", "message" => handleActionException($e, 'add_tempek')]);
        }
        break;

    case 'edit_tempek':
        try {
            $id = (int)($input['id'] ?? 0);
            $nama = trim((string)($input['nama_tempek'] ?? ''));
            if ($id <= 0 || $nama === '') throw new Exception("ID atau Nama Tempek tidak valid.");
            $stmtAda = $pdo->prepare("SELECT id FROM tempek WHERE id = ? LIMIT 1");
            $stmtAda->execute([$id]);
            if (!$stmtAda->fetch()) {
                throw new Exception("Data Tempek tidak ditemukan.");
            }
            $stmtDup = $pdo->prepare("SELECT id FROM tempek WHERE LOWER(TRIM(nama_tempek)) = LOWER(?) AND id != ? LIMIT 1");
            $stmtDup->execute([$nama, $id]);
            if ($stmtDup->fetch()) {
                throw new Exception("Nama Tempek \"{$nama}\" sudah digunakan.");
            }
            $stmt = $pdo->prepare("UPDATE tempek SET nama_tempek = ? WHERE id = ?");
            $stmt->execute([$nama, $id]);
            echo json_encode(["status" => "success", "message" => "Tempek berhasil diperbarui"]);
        } catch (Exception $e) {
            echo json_encode(["status" => "error", "message" => handleActionException($e, 'edit_tempek')]);
        }
        break;

    case 'delete_tempek':
        $id = (int)($input['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(["status" => "error", "message" => "ID Tempek tidak valid."]);
            break;
        }

        $pdo->beginTransaction();
        try {
            $stmtCek = $pdo->prepare("SELECT id, nama_tempek FROM tempek WHERE id = ? LIMIT 1 FOR UPDATE");
            $stmtCek->execute([$id]);
            $tempek = $stmtCek->fetch(PDO::FETCH_ASSOC);

            if (!$tempek) {
                $pdo->rollBack();
                echo json_encode(["status" => "error", "message" => "Data Tempek tidak ditemukan."]);
                break;
            }

            $stmtCnt = $pdo->prepare("SELECT COUNT(*) FROM anggota WHERE tempek_id = ?");
            $stmtCnt->execute([$id]);
            $jmlAnggota = (int)$stmtCnt->fetchColumn();

            if ($jmlAnggota > 0) {
                $pdo->rollBack();
                echo json_encode([
                    "status"  => "error",
                    "message" => "Tempek \"{$tempek['nama_tempek']}\" tidak bisa dihapus karena masih memiliki {$jmlAnggota} anggota. Pindahkan anggota tersebut terlebih dahulu."
                ]);
                break;
            }

            $stmtDel = $pdo->prepare("DELETE FROM tempek WHERE id = ?");
            $stmtDel->execute([$id]);

            $pdo->commit();
            echo json_encode(["status" => "success", "message" => "Tempek \"{$tempek['nama_tempek']}\" berhasil dihapus."]);
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            echo json_encode(["status" => "error", "message" => handleActionException($e, 'delete_tempek')]);
        }
        break;

    // ==========================================
    // 1. LAPORAN PENERIMAAN UANG PER PERIODE
    // ==========================================
    case 'get_laporan_penerimaan':
        try {
            $tglMulai   = trim((string)($input['tgl_mulai'] ?? ''));
            $tglSelesai = trim((string)($input['tgl_selesai'] ?? ''));
            if (!isValidDateYmd($tglMulai)) {
                $tglMulai = date('Y-m-01');
            }
            if (!isValidDateYmd($tglSelesai)) {
                $tglSelesai = date('Y-m-t');
            }
            if ($tglMulai > $tglSelesai) {
                [$tglMulai, $tglSelesai] = [$tglSelesai, $tglMulai];
            }

            $stmt = $pdo->prepare("
                SELECT
                    pl.id,
                    pl.pembayaran_id,
                    pl.tgl_bayar,
                    COALESCE(a.nama, CONCAT('Anggota #', pl.anggota_id, ' (terhapus)')) AS nama_anggota,
                    a.status AS status_anggota,
                    COALESCE(t.nama_tempek, '-') AS nama_tempek,
                    COALESCE(ac.nama_acara, CONCAT('Acara #', pl.acara_id)) AS nama_acara,
                    COALESCE(ac.kategori, '') AS kategori,
                    pl.jenis,
                    pl.metode,
                    pl.keterangan,
                    COALESCE(p.status, 'lunas') AS status,
                    COALESCE(ac.nominal_iuran, 0) AS nominal_iuran,
                    p.nominal_tagihan,
                    COALESCE(p.nominal_terbayar, 0) AS nominal_terbayar,
                    CASE
                        WHEN pl.jenis = 'keluar' THEN -CAST(pl.nominal AS SIGNED)
                        ELSE CAST(pl.nominal AS SIGNED)
                    END AS nominal_bayar
                FROM pembayaran_log pl
                LEFT JOIN pembayaran p ON p.id = pl.pembayaran_id
                LEFT JOIN anggota a ON pl.anggota_id = a.id
                LEFT JOIN tempek t ON a.tempek_id = t.id
                LEFT JOIN acara ac ON pl.acara_id = ac.id
                WHERE pl.tgl_bayar >= ? AND pl.tgl_bayar <= ?
                ORDER BY pl.tgl_bayar DESC, pl.id DESC
            ");
            $stmt->execute([$tglMulai . ' 00:00:00', $tglSelesai . ' 23:59:59']);
            $list = $stmt->fetchAll();

            $totalPenerimaan = 0;
            foreach ($list as $row) {
                $totalPenerimaan += (int)$row['nominal_bayar'];
            }

            echo json_encode([
                "status" => "success",
                "data" => [
                    "list" => $list,
                    "total_penerimaan" => $totalPenerimaan,
                    "tgl_mulai" => $tglMulai,
                    "tgl_selesai" => $tglSelesai
                ]
            ]);
        } catch (Exception $e) {
            echo json_encode(["status" => "error", "message" => handleActionException($e, 'get_laporan_penerimaan', false)]);
        }
        break;

    // ==========================================
    // 2. REKAP ANGGOTA & TUNGGAKAN ACARA AKTIF
    // ==========================================
    case 'get_rekap_tunggakan':
        try {
            $stmt = $pdo->query("
                SELECT
                    a.id AS anggota_id,
                    a.nama AS nama_anggota,
                    a.status AS status_anggota,
                    COALESCE(t.nama_tempek, '-') AS nama_tempek,
                    ac.id AS acara_id,
                    ac.nama_acara,
                    ac.kategori,
                    COALESCE(p.nominal_tagihan, ac.nominal_iuran, 0) AS total_awal,
                    COALESCE(p.nominal_terbayar, 0) AS sudah_dibayar,
                    GREATEST(0, COALESCE(p.nominal_tagihan, ac.nominal_iuran, 0) - COALESCE(p.nominal_terbayar, 0)) AS sisa_tagihan,
                    ac.tanggal AS tgl_acara
                FROM pembayaran p
                JOIN anggota a ON p.anggota_id = a.id
                LEFT JOIN tempek t ON a.tempek_id = t.id
                JOIN acara ac ON p.acara_id = ac.id
                WHERE p.status = 'belum_bayar' AND ac.status = 'aktif'
                ORDER BY
                    t.nama_tempek ASC,
                    a.nama ASC,
                    CASE
                        WHEN ac.nominal_iuran = 0 THEN 1
                        WHEN ac.kategori = 'Iuran Wajib' THEN 2
                        ELSE 3
                    END ASC,
                    ac.tanggal ASC
            ");
            $rawList = $stmt->fetchAll();

            $rekap = [];
            foreach ($rawList as $row) {
                $sisa = (float)$row['sisa_tagihan'];
                if ($sisa <= 0) continue;

                $aid = $row['anggota_id'];
                if (!isset($rekap[$aid])) {
                    $rekap[$aid] = [
                        'anggota_id' => $aid,
                        'nama_anggota' => $row['nama_anggota'],
                        'status_anggota' => $row['status_anggota'],
                        'nama_tempek' => $row['nama_tempek'],
                        'qty' => 0,
                        'total_tunggakan' => 0,
                        'detail_acara' => []
                    ];
                }
                $rekap[$aid]['qty']++;
                $rekap[$aid]['total_tunggakan'] += $sisa;
                $rekap[$aid]['detail_acara'][] = [
                    'acara_id' => (int)$row['acara_id'],
                    'nama_acara' => $row['nama_acara'],
                    'kategori' => $row['kategori'],
                    'nominal_tagihan' => (float)$row['total_awal'],
                    'nominal_terbayar' => (float)$row['sudah_dibayar'],
                    'nominal' => $sisa,
                    'tanggal' => $row['tgl_acara']
                ];
            }

            $list = array_values($rekap);
            $totalTunggakanKeseluruhan = array_sum(array_column($list, 'total_tunggakan'));

            echo json_encode([
                "status" => "success",
                "data" => [
                    "list" => $list,
                    "total_tunggakan_keseluruhan" => $totalTunggakanKeseluruhan
                ]
            ]);
        } catch (Exception $e) {
            echo json_encode(["status" => "error", "message" => handleActionException($e, 'get_rekap_tunggakan', false)]);
        }
        break;

    // === CRUD ANGGOTA ===
    case 'add_anggota':
        try {
            $rawTempekId = $input['tempek_id'] ?? null;
            $tempekId    = is_scalar($rawTempekId) ? (int)$rawTempekId : 0;
            $nama        = trim((string)($input['nama'] ?? ''));
            $noHp        = trim((string)($input['no_hp'] ?? ''));
            if ($nama === '' || $tempekId <= 0) throw new Exception("Nama dan Tempek wajib diisi.");

            $stmtTempek = $pdo->prepare("SELECT id FROM tempek WHERE id = ? LIMIT 1");
            $stmtTempek->execute([$tempekId]);
            if (!$stmtTempek->fetch()) {
                throw new Exception("Data Tempek tidak ditemukan.");
            }

            $pdo->beginTransaction();
            $stmt = $pdo->prepare("INSERT INTO anggota (tempek_id, nama, no_hp, status) VALUES (?, ?, ?, 'aktif')");
            $stmt->execute([$tempekId, $nama, $noHp]);
            $newAnggotaId = $pdo->lastInsertId();

            // Otomatis generate baris pembayaran untuk acara-acara yang masih 'aktif'
            // Acara nominal_iuran = 0 otomatis berstatus 'bebas' bagi anggota baru
            $stmtAcara = $pdo->query("SELECT id, nominal_iuran FROM acara WHERE status = 'aktif'")->fetchAll();
            $stmtPay = $pdo->prepare("
                INSERT INTO pembayaran (acara_id, anggota_id, status, nominal_tagihan, nominal_terbayar)
                VALUES (?, ?, ?, NULL, 0)
            ");
            foreach ($stmtAcara as $ac) {
                $statusAwal = ((float)$ac['nominal_iuran'] <= 0) ? 'bebas' : 'belum_bayar';
                $stmtPay->execute([$ac['id'], $newAnggotaId, $statusAwal]);
            }

            $pdo->commit();
            echo json_encode(["status" => "success", "message" => "Anggota berhasil ditambahkan"]);
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            echo json_encode(["status" => "error", "message" => handleActionException($e, 'add_anggota')]);
        }
        break;

    case 'edit_anggota':
        try {
            $id          = is_scalar($input['id'] ?? null) ? (int)$input['id'] : 0;
            $rawTempekId = $input['tempek_id'] ?? null;
            $tempekId    = is_scalar($rawTempekId) ? (int)$rawTempekId : 0;
            $nama        = trim((string)($input['nama'] ?? ''));
            $noHp        = trim((string)($input['no_hp'] ?? ''));
            if ($id <= 0 || $nama === '' || $tempekId <= 0) throw new Exception("Data anggota tidak lengkap.");

            $stmtAnggota = $pdo->prepare("SELECT id FROM anggota WHERE id = ? LIMIT 1");
            $stmtAnggota->execute([$id]);
            if (!$stmtAnggota->fetch()) {
                throw new Exception("Data anggota tidak ditemukan.");
            }

            $stmtTempek = $pdo->prepare("SELECT id FROM tempek WHERE id = ? LIMIT 1");
            $stmtTempek->execute([$tempekId]);
            if (!$stmtTempek->fetch()) {
                throw new Exception("Data Tempek tidak ditemukan.");
            }

            $stmt = $pdo->prepare("UPDATE anggota SET tempek_id = ?, nama = ?, no_hp = ? WHERE id = ?");
            $stmt->execute([$tempekId, $nama, $noHp, $id]);
            echo json_encode(["status" => "success", "message" => "Data anggota berhasil diperbarui"]);
        } catch (Exception $e) {
            echo json_encode(["status" => "error", "message" => handleActionException($e, 'edit_anggota')]);
        }
        break;

    // === HAPUS ANGGOTA (DIBLOKIR JIKA SUDAH PUNYA RIWAYAT TAGIHAN / LOG KAS) ===
    case 'delete_anggota':
        $id = (int)($input['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'ID anggota tidak valid.']);
            break;
        }

        $pdo->beginTransaction();
        try {
            $stmtAnggota = $pdo->prepare("SELECT id, nama FROM anggota WHERE id = ? LIMIT 1 FOR UPDATE");
            $stmtAnggota->execute([$id]);
            $anggota = $stmtAnggota->fetch(PDO::FETCH_ASSOC);

            if (!$anggota) {
                $pdo->rollBack();
                echo json_encode(['status' => 'error', 'message' => 'Data anggota tidak ditemukan.']);
                break;
            }

            $stmtCntPay = $pdo->prepare("SELECT COUNT(*) FROM pembayaran WHERE anggota_id = ?");
            $stmtCntPay->execute([$id]);
            $jmlPay = (int)$stmtCntPay->fetchColumn();

            $stmtCntLog = $pdo->prepare("SELECT COUNT(*) FROM pembayaran_log WHERE anggota_id = ?");
            $stmtCntLog->execute([$id]);
            $jmlLog = (int)$stmtCntLog->fetchColumn();

            if ($jmlPay > 0 || $jmlLog > 0) {
                $pdo->rollBack();
                echo json_encode([
                    'status'      => 'error',
                    'has_history' => true,
                    'message'     => "Anggota \"{$anggota['nama']}\" tidak bisa dihapus karena sudah memiliki riwayat ({$jmlPay} data tagihan, {$jmlLog} log kas). Ubah statusnya menjadi Nonaktif atau Meninggal agar laporan kas tetap utuh."
                ]);
                break;
            }

            $stmtDel = $pdo->prepare("DELETE FROM anggota WHERE id = ?");
            $stmtDel->execute([$id]);

            $pdo->commit();
            echo json_encode([
                'status'  => 'success',
                'message' => "Anggota \"{$anggota['nama']}\" berhasil dihapus."
            ]);
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            echo json_encode(['status' => 'error', 'message' => handleActionException($e, 'delete_anggota')]);
        }
        break;

    // === UBAH STATUS ANGGOTA (AKTIF / NONAKTIF / MENINGGAL) ===
    case 'update_status_anggota':
        $id      = (int)($input['id'] ?? $input['anggota_id'] ?? 0);
        $status  = trim((string)($input['status'] ?? ''));
        $tglRaw  = trim((string)($input['tgl_nonaktif'] ?? ''));
        $catatan = trim((string)($input['catatan_status'] ?? ''));

        if ($id <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'ID anggota tidak valid.']);
            break;
        }
        if (!in_array($status, ['aktif', 'nonaktif', 'meninggal'], true)) {
            echo json_encode(['status' => 'error', 'message' => 'Status anggota tidak valid.']);
            break;
        }

        if ($status === 'aktif') {
            $tglNonaktif  = null;
            $catatanFinal = null;
        } else {
            $tglNonaktif = isValidDateYmd($tglRaw) ? $tglRaw : date('Y-m-d');
            $catatanFinal = ($catatan !== '')
                ? (function_exists('mb_substr') ? mb_substr($catatan, 0, 255) : substr($catatan, 0, 255))
                : null;
        }

        try {
            $stmtCek = $pdo->prepare("SELECT id, nama FROM anggota WHERE id = ? LIMIT 1");
            $stmtCek->execute([$id]);
            $anggota = $stmtCek->fetch(PDO::FETCH_ASSOC);

            if (!$anggota) {
                echo json_encode(['status' => 'error', 'message' => 'Data anggota tidak ditemukan.']);
                break;
            }

            $stmtUpd = $pdo->prepare("
                UPDATE anggota
                SET status = ?, tgl_nonaktif = ?, catatan_status = ?
                WHERE id = ?
            ");
            $stmtUpd->execute([$status, $tglNonaktif, $catatanFinal, $id]);

            $label = ($status === 'meninggal') ? 'Meninggal' : (($status === 'nonaktif') ? 'Nonaktif' : 'Aktif');
            echo json_encode([
                'status'  => 'success',
                'message' => "Status \"{$anggota['nama']}\" diperbarui menjadi {$label}."
            ]);
        } catch (Exception $e) {
            echo json_encode(['status' => 'error', 'message' => handleActionException($e, 'update_status_anggota')]);
        }
        break;

    // === BAYAR RAPEL & SELESAIKAN ===
    case 'bayar_rapel':
        $anggotaId   = (int)($input['anggota_id'] ?? 0);
        $acaraIdsRaw = $input['acara_ids'] ?? [];
        $cicilanRaw  = $input['cicilan'] ?? [];
        $metodeRaw   = strtolower(trim((string)($input['metode'] ?? 'tunai')));
        $metodeBayar = in_array($metodeRaw, ['transfer', 'transfer bank'], true) ? 'transfer' : 'tunai';

        // Normalisasi tanggal bayar (opsional dari frontend, default waktu sekarang WITA)
        $tglInput = trim((string)($input['tgl_bayar'] ?? ''));
        if (isValidDateTimeYmdHis($tglInput)) {
            $tglBayar = $tglInput;
        } elseif (isValidDateYmd($tglInput)) {
            $tglBayar = $tglInput . ' ' . date('H:i:s');
        } else {
            $tglBayar = date('Y-m-d H:i:s');
        }

        if ($anggotaId <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'anggota_id tidak valid.']);
            break;
        }

        // Normalisasi daftar acara_ids (pelunasan penuh)
        $acaraIds = [];
        if (is_array($acaraIdsRaw)) {
            foreach ($acaraIdsRaw as $rawId) {
                if (is_scalar($rawId)) {
                    $aid = (int)$rawId;
                    if ($aid > 0) {
                        $acaraIds[] = $aid;
                    }
                }
            }
            $acaraIds = array_values(array_unique($acaraIds));
        }

        // Normalisasi cicilan — sinkron dengan payload frontend: [{"acara_id": 5, "nominal": 50000}]
        // (juga kompatibel dengan key nominal_bayar dan format map {"5": 50000}); duplikat acara_id dijumlahkan
        $cicilanMap = [];
        if (is_array($cicilanRaw)) {
            foreach ($cicilanRaw as $k => $v) {
                if (is_array($v)) {
                    $aid = isset($v['acara_id']) && is_scalar($v['acara_id']) ? (int)$v['acara_id'] : 0;
                    $rawNom = array_key_exists('nominal', $v) ? $v['nominal'] : ($v['nominal_bayar'] ?? 0);
                    $nom = (is_scalar($rawNom) && is_numeric($rawNom)) ? (int)round((float)$rawNom) : 0;
                } else {
                    $aid = is_scalar($k) ? (int)$k : 0;
                    $nom = (is_scalar($v) && is_numeric($v)) ? (int)round((float)$v) : 0;
                }
                if ($aid > 0 && $nom > 0) {
                    $cicilanMap[$aid] = ($cicilanMap[$aid] ?? 0) + $nom;
                }
            }
        }

        $allAcaraIds = array_values(array_unique(array_merge($acaraIds, array_keys($cicilanMap))));
        if (empty($allAcaraIds)) {
            echo json_encode(['status' => 'error', 'message' => 'Pilih minimal satu tagihan atau isi nominal cicilan.']);
            break;
        }

        $pdo->beginTransaction();
        try {
            $stmtAnggota = $pdo->prepare("SELECT id, nama FROM anggota WHERE id = ? LIMIT 1");
            $stmtAnggota->execute([$anggotaId]);
            $anggota = $stmtAnggota->fetch(PDO::FETCH_ASSOC);
            if (!$anggota) {
                throw new Exception('Data anggota tidak ditemukan.');
            }

            $stmtAcara = $pdo->prepare("
                SELECT id, nama_acara, kategori, nominal_iuran
                FROM acara
                WHERE id = ?
                LIMIT 1
            ");
            $stmtCekPay = $pdo->prepare("
                SELECT id, status, nominal_tagihan, COALESCE(nominal_terbayar, 0) AS nominal_terbayar
                FROM pembayaran
                WHERE acara_id = ? AND anggota_id = ?
                LIMIT 1
                FOR UPDATE
            ");
            $stmtUpdatePay = $pdo->prepare("
                UPDATE pembayaran
                SET status = ?, nominal_terbayar = ?, tgl_bayar = ?
                WHERE id = ?
            ");
            $stmtInsertPay = $pdo->prepare("
                INSERT INTO pembayaran (acara_id, anggota_id, status, nominal_tagihan, nominal_terbayar, tgl_bayar)
                VALUES (?, ?, ?, NULL, ?, ?)
            ");

            $totalMasuk = 0;
            $detail = [];

            foreach ($allAcaraIds as $acaraId) {
                $stmtAcara->execute([$acaraId]);
                $acara = $stmtAcara->fetch(PDO::FETCH_ASSOC);
                if (!$acara) {
                    continue;
                }

                $stmtCekPay->execute([$acaraId, $anggotaId]);
                $existing = $stmtCekPay->fetch(PDO::FETCH_ASSOC);

                $statusLama       = $existing['status'] ?? '';
                $pembayaranIdLama = $existing ? (int)$existing['id'] : 0;
                $terbayarLama     = $existing ? (int)$existing['nominal_terbayar'] : 0;

                // Lewati yang sudah lunas atau bebas (cegah dobel bayar / dobel log)
                if ($statusLama === 'lunas' || $statusLama === 'bebas') {
                    continue;
                }

                // Override nominal_tagihan anggota bila ada, selain itu pakai nominal_iuran acara
                $hasOverride = $existing && $existing['nominal_tagihan'] !== null && $existing['nominal_tagihan'] !== '';
                $tagihan = $hasOverride ? (int)$existing['nominal_tagihan'] : (int)$acara['nominal_iuran'];

                $hasCicilan = isset($cicilanMap[$acaraId]);

                // Edge case: acara nominal_iuran = 0 tanpa nominal_tagihan anggota tidak boleh diproses Rp 0 / tanpa dasar tagihan
                if ($tagihan <= 0) {
                    throw new Exception("Nominal tagihan untuk acara '{$acara['nama_acara']}' belum diatur. Atur nominal tagihan anggota terlebih dahulu.");
                }

                $nominalMasuk = 0;
                $terbayarBaru = $terbayarLama;
                $statusBaru   = 'belum_bayar';
                $ketLog       = '';

                if ($hasCicilan) {
                    $nomCicil     = $cicilanMap[$acaraId];
                    $sisa         = max(0, $tagihan - $terbayarLama);
                    $nominalMasuk = min($nomCicil, $sisa);
                    $terbayarBaru = $terbayarLama + $nominalMasuk;
                    if ($terbayarBaru >= $tagihan) {
                        $statusBaru = 'lunas';
                        $ketLog     = ($terbayarLama > 0) ? 'Pelunasan Cicilan' : 'Lunas (Rapel)';
                    } else {
                        $statusBaru = 'belum_bayar';
                        $ketLog     = 'Cicilan';
                    }
                } else {
                    $nominalMasuk = max(0, $tagihan - $terbayarLama);
                    $terbayarBaru = max($tagihan, $terbayarLama);
                    $statusBaru   = 'lunas';
                    $ketLog       = ($terbayarLama > 0) ? 'Pelunasan Rapel' : 'Lunas (Rapel)';
                }

                if ($pembayaranIdLama > 0) {
                    $stmtUpdatePay->execute([$statusBaru, $terbayarBaru, $tglBayar, $pembayaranIdLama]);
                    $pembayaranId = $pembayaranIdLama;
                } else {
                    $stmtInsertPay->execute([$acaraId, $anggotaId, $statusBaru, $terbayarBaru, $tglBayar]);
                    $pembayaranId = (int)$pdo->lastInsertId();
                }

                if ($nominalMasuk > 0) {
                    catatPembayaranLog(
                        $pdo,
                        $pembayaranId,
                        $acaraId,
                        $anggotaId,
                        $nominalMasuk,
                        $metodeBayar,
                        $tglBayar,
                        $ketLog,
                        'masuk'
                    );
                }

                $totalMasuk += $nominalMasuk;
                $detail[] = [
                    'acara_id'         => $acaraId,
                    'nama_acara'       => $acara['nama_acara'],
                    'pembayaran_id'    => $pembayaranId,
                    'nominal_masuk'    => $nominalMasuk,
                    'nominal_terbayar' => $terbayarBaru,
                    'status'           => $statusBaru
                ];
            }

            if (empty($detail)) {
                throw new Exception('Tidak ada tagihan yang diproses (kemungkinan sudah lunas atau berstatus bebas).');
            }

            $pdo->commit();
            echo json_encode([
                'status'          => 'success',
                'message'         => 'Pembayaran berhasil dicatat untuk ' . $anggota['nama'] .
                                     ' (Total masuk: Rp ' . number_format($totalMasuk, 0, ',', '.') . ').',
                'total_dibayar'   => $totalMasuk,
                'metode'          => $metodeBayar,
                'tgl_bayar'       => $tglBayar,
                'processed_count' => count($detail),
                'detail'          => $detail
            ]);
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            echo json_encode(['status' => 'error', 'message' => handleActionException($e, 'bayar_rapel')]);
        }
        break;

    case 'selesaikan_acara':
        try {
            $acaraId = (int)($input['id'] ?? 0);
            if ($acaraId <= 0) throw new Exception("ID acara tidak valid.");
            $stmt = $pdo->prepare("UPDATE acara SET status = 'selesai', tgl_diserahkan = NOW() WHERE id = ? AND status = 'aktif'");
            $stmt->execute([$acaraId]);
            if ($stmt->rowCount() === 0) {
                throw new Exception("Acara tidak ditemukan atau sudah berstatus selesai.");
            }
            echo json_encode(["status" => "success", "message" => "Acara telah diselesaikan"]);
        } catch (Exception $e) {
            echo json_encode(["status" => "error", "message" => handleActionException($e, 'selesaikan_acara')]);
        }
        break;

    case 'wa_status':
        try {
            $ch = curl_init('http://127.0.0.1:3000/status');
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 3);
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            unset($ch);

            if ($response !== false && $httpCode === 200) {
                echo $response;
            } else {
                echo json_encode(["status" => "error", "isConnected" => false, "qrCode" => ""]);
            }
        } catch (Exception $e) {
            error_log('[CPS:wa_status] ' . $e->getMessage());
            echo json_encode(["status" => "error", "isConnected" => false, "qrCode" => ""]);
        }
        break;

    // Logout WA
    case 'wa_logout':
        try {
            $ch = curl_init('http://127.0.0.1:3000/logout');
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 5);
            $response = curl_exec($ch);
            unset($ch);

            echo $response ?: json_encode(["status" => "error", "message" => "Gagal terhubung ke service WA"]);
        } catch (Exception $e) {
            echo json_encode(["status" => "error", "message" => handleActionException($e, 'wa_logout', false)]);
        }
        break;

    // ==========================================
    // CEK PATUS / TAGIHAN OTOMATIS DARI WA BOT (BY NO HP)
    // ==========================================
    case 'bot_cek_tagihan':
        $botSecret = $cpsConfig['BOT_SECRET'];
        $reqSecret = (string)($input['secret'] ?? '');

        if ($botSecret === '') {
            error_log('CPS config error: BOT_SECRET is not configured.');
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => "Konfigurasi bot belum lengkap."]);
            break;
        }

        if (!hash_equals($botSecret, $reqSecret)) {
            http_response_code(403);
            echo json_encode(["status" => "error", "message" => "Akses ditolak"]);
            break;
        }

        try {
            $rawHp = (string)($input['no_hp'] ?? '');
            $normalizeHp = function ($hp) {
                $digits = preg_replace('/[^0-9]/', '', (string)$hp);
                if (strpos($digits, '0') === 0) {
                    $digits = '62' . substr($digits, 1);
                } elseif (strpos($digits, '8') === 0) {
                    $digits = '62' . $digits;
                }
                if (strpos($digits, '620') === 0) {
                    $digits = '62' . ltrim(substr($digits, 2), '0');
                }
                return $digits;
            };

            $senderHp = $normalizeHp($rawHp);
            if ($senderHp === '') {
                echo json_encode(["status" => "success", "found" => false]);
                break;
            }

            $stmtA = $pdo->query("
                SELECT a.id, a.nama, a.no_hp, COALESCE(t.nama_tempek, '-') AS nama_tempek
                FROM anggota a
                LEFT JOIN tempek t ON a.tempek_id = t.id
                WHERE a.status = 'aktif' AND a.no_hp IS NOT NULL AND a.no_hp != ''
                ORDER BY t.nama_tempek ASC, a.nama ASC
            ");

            $matched = [];
            foreach ($stmtA->fetchAll() as $row) {
                if ($normalizeHp($row['no_hp']) === $senderHp) {
                    $matched[] = $row;
                }
            }

            if (empty($matched)) {
                $reply  = "ℹ️ Nomor WA Anda belum terdaftar di sistem Suka Duka.\n";
                $reply .= "Silakan hubungi pengurus agar nomor HP ini didaftarkan pada data anggota Anda.";
                echo json_encode(["status" => "success", "found" => false, "reply" => $reply]);
                break;
            }

            $stmtSisa = $pdo->prepare("
                SELECT ac.nama_acara, ac.kategori, ac.nominal_iuran, ac.tanggal,
                       COALESCE(p.nominal_tagihan, ac.nominal_iuran, 0) AS total_awal,
                       COALESCE(p.nominal_terbayar, 0) AS sudah_dibayar,
                       GREATEST(0, COALESCE(p.nominal_tagihan, ac.nominal_iuran, 0) - COALESCE(p.nominal_terbayar, 0)) AS sisa_tagihan
                FROM pembayaran p
                JOIN acara ac ON p.acara_id = ac.id
                WHERE p.anggota_id = ? AND ac.status = 'aktif' AND p.status = 'belum_bayar'
                ORDER BY
                    CASE
                        WHEN ac.nominal_iuran = 0 THEN 1
                        WHEN ac.kategori = 'Iuran Wajib' THEN 2
                        ELSE 3
                    END ASC,
                    ac.tanggal ASC
            ");

            $jumlahAnggota = count($matched);
            $totalGabungan = 0;
            $tglCek = date('d/m/Y H:i');

            $reply  = "📋 *INFO PATUS SUKA DUKA*\n";
            $reply .= "Per: {$tglCek} WITA\n";
            if ($jumlahAnggota > 1) {
                $reply .= "Terdaftar *{$jumlahAnggota} anggota* pada nomor ini.\n";
            }

            foreach ($matched as $idx => $anggota) {
                $stmtSisa->execute([$anggota['id']]);
                $sisaTunggakan = $stmtSisa->fetchAll();

                $rincianLines = '';
                $subtotal = 0;
                $qty = 0;
                foreach ($sisaTunggakan as $sisa) {
                    $nom = (float)$sisa['sisa_tagihan'];
                    if ($nom <= 0) continue;
                    $subtotal += $nom;
                    $qty++;
                    $infoCicil = ((float)$sisa['nominal_iuran'] == 0 && (float)$sisa['sudah_dibayar'] > 0)
                        ? " _(sisa dari Rp " . number_format((float)$sisa['total_awal'], 0, ',', '.') . ")_"
                        : "";
                    $tglAcara = ((float)$sisa['nominal_iuran'] > 0 && $sisa['kategori'] !== 'Iuran Wajib' && !empty($sisa['tanggal']) && $sisa['tanggal'] !== '0000-00-00')
                        ? " (" . date('d/m/Y', strtotime($sisa['tanggal'])) . ")"
                        : "";
                    $rincianLines .= "• {$sisa['nama_acara']}{$tglAcara} : Rp " . number_format($nom, 0, ',', '.') . "{$infoCicil}\n";
                }

                $reply .= "----------------------------------------\n";
                $nomorUrut = $jumlahAnggota > 1 ? ($idx + 1) . ". " : "";
                $reply .= "*{$nomorUrut}{$anggota['nama']}*\n";
                $reply .= "Tempek : {$anggota['nama_tempek']}\n";

                if ($subtotal <= 0) {
                    $reply .= "Status : *LUNAS (Bebas Tunggakan)*\n";
                } else {
                    $reply .= "Status : *BELUM LUNAS ({$qty} tagihan)*\n\n";
                    $reply .= "Rincian Tagihan:\n{$rincianLines}";
                    $totalGabungan += $subtotal;
                    $labelTotal = $jumlahAnggota > 1 ? "Subtotal {$anggota['nama']}" : "Total Tagihan";
                    $reply .= "\n*{$labelTotal}:* *Rp " . number_format($subtotal, 0, ',', '.') . "*\n";
                }
            }

            $reply .= "----------------------------------------\n";
            if ($jumlahAnggota > 1) {
                if ($totalGabungan > 0) {
                    $reply .= "*TOTAL GABUNGAN ({$jumlahAnggota} anggota): Rp " . number_format($totalGabungan, 0, ',', '.') . "*\n";
                } else {
                    $reply .= "*Semua anggota pada nomor ini berstatus LUNAS.*\n";
                }
            }
            $reply .= "_Ketik *PATUS* kapan saja untuk cek ulang._";

            echo json_encode(["status" => "success", "found" => true, "reply" => $reply]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => handleActionException($e, 'bot_cek_tagihan', false)]);
        }
        break;

    // ==========================================
    // CEK TAGIHAN PER TEMPEK DARI WA BOT
    // ==========================================
    case 'bot_cek_tempek':
        $botSecret = $cpsConfig['BOT_SECRET'];
        $reqSecret = (string)($input['secret'] ?? '');

        if ($botSecret === '') {
            error_log('CPS config error: BOT_SECRET is not configured.');
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => "Konfigurasi bot belum lengkap."]);
            break;
        }

        if (!hash_equals($botSecret, $reqSecret)) {
            http_response_code(403);
            echo json_encode(["status" => "error", "message" => "Akses ditolak"]);
            break;
        }

        try {
            $rawQuery = trim((string)($input['nama_tempek'] ?? $input['tempek'] ?? $input['pesan'] ?? ''));
            $normQuery = strtolower(preg_replace('/\s+/', ' ', $rawQuery));
            $normQueryStripped = preg_replace('/^tempek\s+/i', '', $normQuery);
            $normQueryStripped = trim((string)$normQueryStripped);

            $queryLen = function_exists('mb_strlen') ? mb_strlen($normQueryStripped) : strlen($normQueryStripped);
            if ($queryLen < 2) {
                echo json_encode(["status" => "success", "found" => false]);
                break;
            }

            $stmtT = $pdo->query("SELECT id, nama_tempek FROM tempek ORDER BY nama_tempek ASC");
            $allTempek = $stmtT->fetchAll();

            $exactMatches = [];
            $partialMatches = [];

            foreach ($allTempek as $t) {
                $namaAsli = trim((string)$t['nama_tempek']);
                $normNama = strtolower(preg_replace('/\s+/', ' ', $namaAsli));
                $normNamaStripped = trim((string)preg_replace('/^tempek\s+/i', '', $normNama));

                if (
                    $normNama === $normQuery
                    || $normNama === $normQueryStripped
                    || $normNamaStripped === $normQueryStripped
                ) {
                    $exactMatches[] = $t;
                } elseif (
                    stripos($normNama, $normQueryStripped) !== false
                    || stripos($normNamaStripped, $normQueryStripped) !== false
                ) {
                    $partialMatches[] = $t;
                }
            }

            $matches = !empty($exactMatches) ? $exactMatches : $partialMatches;

            if (empty($matches)) {
                echo json_encode([
                    "status" => "success",
                    "found"  => false,
                    "reply"  => "ℹ️ Tempek \"{$rawQuery}\" tidak ditemukan."
                ]);
                break;
            }

            if (count($matches) > 1) {
                $daftarNama = '';
                foreach ($matches as $idx => $m) {
                    $daftarNama .= ($idx + 1) . ". *{$m['nama_tempek']}*\n";
                }
                $reply  = "ℹ️ Ditemukan beberapa tempek yang cocok dengan *{$rawQuery}*:\n\n";
                $reply .= $daftarNama . "\n";
                $reply .= "_Silakan kirim nama tempek yang lebih spesifik._";

                echo json_encode([
                    "status"    => "success",
                    "found"     => true,
                    "ambiguous" => true,
                    "reply"     => $reply
                ]);
                break;
            }

            $tempek = $matches[0];
            $tempekId = (int)$tempek['id'];
            $namaTempek = (string)$tempek['nama_tempek'];

            $stmtAnggota = $pdo->prepare("
                SELECT a.id, a.nama,
                       COALESCE(SUM(
                           CASE
                               WHEN ac.id IS NOT NULL AND p.status = 'belum_bayar' AND ac.status = 'aktif'
                               THEN GREATEST(0, COALESCE(p.nominal_tagihan, ac.nominal_iuran, 0) - COALESCE(p.nominal_terbayar, 0))
                               ELSE 0
                           END
                       ), 0) AS total_tagihan,
                       SUM(
                           CASE
                               WHEN ac.id IS NOT NULL AND p.status = 'belum_bayar' AND ac.status = 'aktif'
                                    AND GREATEST(0, COALESCE(p.nominal_tagihan, ac.nominal_iuran, 0) - COALESCE(p.nominal_terbayar, 0)) > 0
                               THEN 1
                               ELSE 0
                           END
                       ) AS qty_tagihan
                FROM anggota a
                LEFT JOIN pembayaran p ON p.anggota_id = a.id
                LEFT JOIN acara ac ON p.acara_id = ac.id
                WHERE a.tempek_id = ? AND a.status = 'aktif'
                GROUP BY a.id, a.nama
                ORDER BY a.nama ASC
            ");
            $stmtAnggota->execute([$tempekId]);
            $anggotaList = $stmtAnggota->fetchAll();

            $tglCek = date('d/m/Y H:i');
            $jumlahAnggota = count($anggotaList);

            if ($jumlahAnggota === 0) {
                $reply  = "📋 *DAFTAR TAGIHAN TEMPEK " . strtoupper($namaTempek) . "*\n";
                $reply .= "Per: {$tglCek} WITA\n";
                $reply .= "----------------------------------------\n";
                $reply .= "Belum ada anggota aktif pada tempek ini.";
                echo json_encode([
                    "status" => "success",
                    "found"  => true,
                    "tempek" => $namaTempek,
                    "reply"  => $reply
                ]);
                break;
            }

            $lines = '';
            $totalTempek = 0;
            $jumlahBelumLunas = 0;
            $jumlahLunas = 0;

            foreach ($anggotaList as $idx => $row) {
                $no = $idx + 1;
                $nom = (float)$row['total_tagihan'];
                $qty = (int)$row['qty_tagihan'];

                if ($nom > 0) {
                    $totalTempek += $nom;
                    $jumlahBelumLunas++;
                    $lines .= "{$no}. {$row['nama']} — *Rp " . number_format($nom, 0, ',', '.') . "* ({$qty} tagihan)\n";
                } else {
                    $jumlahLunas++;
                    $lines .= "{$no}. {$row['nama']} — *LUNAS* (Rp 0)\n";
                }
            }

            $reply  = "📋 *DAFTAR TAGIHAN TEMPEK " . strtoupper($namaTempek) . "*\n";
            $reply .= "Per: {$tglCek} WITA\n";
            $reply .= "Jumlah Anggota Aktif: {$jumlahAnggota}\n";
            $reply .= "----------------------------------------\n";
            $reply .= $lines;
            $reply .= "----------------------------------------\n";
            $reply .= "Belum Lunas: {$jumlahBelumLunas} anggota\n";
            $reply .= "Sudah Lunas: {$jumlahLunas} anggota\n";
            $reply .= "*TOTAL TAGIHAN TEMPEK: Rp " . number_format($totalTempek, 0, ',', '.') . "*\n\n";
            $reply .= "_Ketik nama tempek lain atau *PATUS* untuk cek tagihan pribadi._";

            echo json_encode([
                "status"         => "success",
                "found"          => true,
                "tempek"         => $namaTempek,
                "jumlah_anggota" => $jumlahAnggota,
                "total_tagihan"  => $totalTempek,
                "reply"          => $reply
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => handleActionException($e, 'bot_cek_tempek', false)]);
        }
        break;

    // === SET NOMINAL TAGIHAN PER ANGGOTA (KHUSUS ACARA NOMINAL 0) ===
    case 'set_nominal_tagihan':
        $acaraId   = isset($input['acara_id']) ? (int)$input['acara_id'] : 0;
        $anggotaId = isset($input['anggota_id']) ? (int)$input['anggota_id'] : 0;
        $rawNom    = $input['nominal_tagihan'] ?? 0;

        if ($acaraId <= 0 || $anggotaId <= 0) {
            echo json_encode(["status" => "error", "message" => "Data acara atau anggota tidak valid."]);
            break;
        }
        if (!is_numeric($rawNom) || (float)$rawNom < 0) {
            echo json_encode(["status" => "error", "message" => "Nominal tagihan tidak boleh negatif."]);
            break;
        }

        $nominal = (int)round((float)$rawNom);

        $pdo->beginTransaction();
        try {
            $stmtAcara = $pdo->prepare("SELECT id, nominal_iuran FROM acara WHERE id = ? LIMIT 1");
            $stmtAcara->execute([$acaraId]);
            $acara = $stmtAcara->fetch();

            if (!$acara) {
                throw new Exception("Data acara tidak ditemukan.");
            }
            if ((float)$acara['nominal_iuran'] > 0) {
                throw new Exception("Input nominal per anggota hanya untuk acara bernominal Rp 0.");
            }

            $stmtAnggota = $pdo->prepare("SELECT id FROM anggota WHERE id = ? LIMIT 1");
            $stmtAnggota->execute([$anggotaId]);
            if (!$stmtAnggota->fetch()) {
                throw new Exception("Data anggota tidak ditemukan.");
            }

            $stmtPay = $pdo->prepare("
                SELECT id, status, COALESCE(nominal_terbayar, 0) AS nominal_terbayar, tgl_bayar
                FROM pembayaran
                WHERE acara_id = ? AND anggota_id = ?
                LIMIT 1
                FOR UPDATE
            ");
            $stmtPay->execute([$acaraId, $anggotaId]);
            $row = $stmtPay->fetch();

            $terbayar = $row ? (int)round((float)$row['nominal_terbayar']) : 0;
            $newTglBayar = $row ? $row['tgl_bayar'] : null;

            if ($nominal === 0) {
                if ($terbayar > 0) {
                    throw new Exception(
                        "Tidak bisa diubah ke Bebas karena sudah ada cicilan masuk (Rp " .
                        number_format($terbayar, 0, ',', '.') . ")."
                    );
                }
                $newStatus         = 'bebas';
                $newNominalTagihan = null;
                $newTerbayar       = 0;
                $newTglBayar       = null;
            } else {
                if ($nominal < $terbayar) {
                    throw new Exception(
                        "Nominal tagihan tidak boleh lebih kecil dari cicilan yang sudah masuk (Rp " .
                        number_format($terbayar, 0, ',', '.') . ")."
                    );
                }
                $newNominalTagihan = $nominal;
                $newTerbayar       = $terbayar;
                if ($nominal === $terbayar) {
                    $newStatus   = 'lunas';
                    $newTglBayar = $newTglBayar ?: date('Y-m-d H:i:s');
                } else {
                    $newStatus = 'belum_bayar';
                }
            }

            if ($row) {
                $stmtUpd = $pdo->prepare("
                    UPDATE pembayaran
                    SET status = ?, nominal_tagihan = ?, nominal_terbayar = ?, tgl_bayar = ?
                    WHERE id = ?
                ");
                $stmtUpd->execute([$newStatus, $newNominalTagihan, $newTerbayar, $newTglBayar, $row['id']]);
            } else {
                $stmtIns = $pdo->prepare("
                    INSERT INTO pembayaran (acara_id, anggota_id, status, nominal_tagihan, nominal_terbayar, tgl_bayar)
                    VALUES (?, ?, ?, ?, 0, NULL)
                ");
                $stmtIns->execute([$acaraId, $anggotaId, $newStatus, $newNominalTagihan]);
            }

            $pdo->commit();

            $sisa = ($newStatus === 'bebas') ? 0 : max(0, (int)$newNominalTagihan - $newTerbayar);
            $msg = ($newStatus === 'bebas')
                ? "Diatur ke Bebas (tidak ada tagihan)."
                : "Nominal tagihan disimpan: Rp " . number_format((int)$newNominalTagihan, 0, ',', '.');

            echo json_encode([
                "status"  => "success",
                "message" => $msg,
                "data"    => [
                    "acara_id"         => $acaraId,
                    "anggota_id"       => $anggotaId,
                    "status"           => $newStatus,
                    "nominal_tagihan"  => $newNominalTagihan,
                    "nominal_terbayar" => $newTerbayar,
                    "sisa"             => $sisa
                ]
            ]);
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            echo json_encode(["status" => "error", "message" => handleActionException($e, 'set_nominal_tagihan')]);
        }
        break;

    // === DASHBOARD & BUKU KAS UMUM CPS ===
    case 'get_kas_dashboard':
        try {
            $mulai   = trim((string)($_GET['mulai'] ?? date('Y-m-01')));
            $selesai = trim((string)($_GET['selesai'] ?? date('Y-m-t')));

            if (!isValidDateYmd($mulai)) {
                $mulai = date('Y-m-01');
            }
            if (!isValidDateYmd($selesai)) {
                $selesai = date('Y-m-t');
            }
            if ($mulai > $selesai) {
                [$mulai, $selesai] = [$selesai, $mulai];
            }

            $metodeRaw = strtolower(trim((string)($_GET['metode'] ?? 'semua')));
            $metode    = in_array($metodeRaw, ['tunai', 'transfer'], true) ? $metodeRaw : 'semua';

            // 1. Cek apakah sudah pernah input Saldo Awal migrasi
            $hasSaldoAwal = ((int)$pdo->query("
                SELECT COUNT(*) FROM kas_transaksi WHERE kategori = 'saldo_awal'
            ")->fetchColumn()) > 0;

            // 2. Total saldo kas fisik sepanjang masa (Tunai vs Transfer Bank)
            $saldoMap = ['tunai' => 0, 'transfer' => 0];

            $stmtAllKas = $pdo->query("
                SELECT metode,
                       COALESCE(SUM(CASE WHEN jenis = 'masuk' THEN CAST(nominal AS SIGNED) ELSE -CAST(nominal AS SIGNED) END), 0) AS total
                FROM kas_transaksi
                GROUP BY metode
            ");
            foreach ($stmtAllKas->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $mKey = ($r['metode'] === 'transfer') ? 'transfer' : 'tunai';
                $saldoMap[$mKey] += (int)$r['total'];
            }

            $stmtAllPay = $pdo->query("
                SELECT metode,
                       COALESCE(SUM(CASE WHEN jenis = 'masuk' THEN CAST(nominal AS SIGNED) ELSE -CAST(nominal AS SIGNED) END), 0) AS total
                FROM pembayaran_log
                GROUP BY metode
            ");
            foreach ($stmtAllPay->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $mKey = ($r['metode'] === 'transfer') ? 'transfer' : 'tunai';
                $saldoMap[$mKey] += (int)$r['total'];
            }

            $saldoTunai    = $saldoMap['tunai'];
            $saldoTransfer = $saldoMap['transfer'];
            $saldoKasTotal = $saldoTunai + $saldoTransfer;

            // 3. Total piutang aktif belum lunas (Patus vs Iuran Wajib)
            $piutangPatus      = 0;
            $piutangIuranWajib = 0;

            $stmtPiutang = $pdo->query("
                SELECT ac.kategori,
                       COALESCE(SUM(GREATEST(0, COALESCE(p.nominal_tagihan, ac.nominal_iuran, 0) - COALESCE(p.nominal_terbayar, 0))), 0) AS total_sisa
                FROM pembayaran p
                JOIN acara ac ON ac.id = p.acara_id
                WHERE p.status = 'belum_bayar'
                  AND ac.status = 'aktif'
                GROUP BY ac.kategori
            ");
            foreach ($stmtPiutang->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $sisa = (int)round((float)$r['total_sisa']);
                if (($r['kategori'] ?? '') === 'Iuran Wajib') {
                    $piutangIuranWajib += $sisa;
                } else {
                    $piutangPatus += $sisa;
                }
            }

            $kekayaanBersih = $saldoKasTotal + $piutangPatus + $piutangIuranWajib;

            // 4. Saldo bawaan sebelum tanggal 'mulai'
            if ($metode === 'semua') {
                $stmtAwalKas = $pdo->prepare("
                    SELECT COALESCE(SUM(CASE WHEN jenis = 'masuk' THEN CAST(nominal AS SIGNED) ELSE -CAST(nominal AS SIGNED) END), 0)
                    FROM kas_transaksi
                    WHERE tanggal < ?
                ");
                $stmtAwalKas->execute([$mulai]);

                $stmtAwalPay = $pdo->prepare("
                    SELECT COALESCE(SUM(CASE WHEN jenis = 'masuk' THEN CAST(nominal AS SIGNED) ELSE -CAST(nominal AS SIGNED) END), 0)
                    FROM pembayaran_log
                    WHERE tgl_bayar < ?
                ");
                $stmtAwalPay->execute([$mulai . ' 00:00:00']);
            } else {
                $stmtAwalKas = $pdo->prepare("
                    SELECT COALESCE(SUM(CASE WHEN jenis = 'masuk' THEN CAST(nominal AS SIGNED) ELSE -CAST(nominal AS SIGNED) END), 0)
                    FROM kas_transaksi
                    WHERE tanggal < ? AND metode = ?
                ");
                $stmtAwalKas->execute([$mulai, $metode]);

                $stmtAwalPay = $pdo->prepare("
                    SELECT COALESCE(SUM(CASE WHEN jenis = 'masuk' THEN CAST(nominal AS SIGNED) ELSE -CAST(nominal AS SIGNED) END), 0)
                    FROM pembayaran_log
                    WHERE tgl_bayar < ? AND metode = ?
                ");
                $stmtAwalPay->execute([$mulai . ' 00:00:00', $metode]);
            }

            $saldoAwalPeriode = (int)$stmtAwalKas->fetchColumn() + (int)$stmtAwalPay->fetchColumn();

            // 5. Mutasi dalam periode: kas_transaksi
            $labelKategoriMap = [
                'saldo_awal'         => 'Saldo Awal Migrasi',
                'penyerahan_patus'   => 'Penyerahan Dana Patus',
                'masuk_lain'         => 'Pemasukan Lain-Lain',
                'keluar_operasional' => 'Beban Operasional',
                'subsidi_kas'        => 'Subsidi / Selisih Kas',
                'koreksi'            => 'Koreksi Kas',
            ];

            $mutasi = [];

            if ($metode === 'semua') {
                $stmtKas = $pdo->prepare("
                    SELECT * FROM kas_transaksi
                    WHERE tanggal >= ? AND tanggal <= ?
                    ORDER BY tanggal ASC, id ASC
                ");
                $stmtKas->execute([$mulai, $selesai]);
            } else {
                $stmtKas = $pdo->prepare("
                    SELECT * FROM kas_transaksi
                    WHERE tanggal >= ? AND tanggal <= ? AND metode = ?
                    ORDER BY tanggal ASC, id ASC
                ");
                $stmtKas->execute([$mulai, $selesai, $metode]);
            }

            foreach ($stmtKas->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $kat            = (string)($r['kategori'] ?? 'koreksi');
                $isMasuk        = (($r['jenis'] ?? 'masuk') === 'masuk');
                $nom            = (int)$r['nominal'];
                $isSaldoAwalRow = ($kat === 'saldo_awal' && $isMasuk);
                $ketDefault     = $labelKategoriMap[$kat] ?? ucwords(str_replace('_', ' ', $kat));

                $mutasi[] = [
                    'uid'            => 'kas_' . $r['id'],
                    'id'             => (int)$r['id'],
                    'sumber'         => 'kas',
                    'tanggal'        => $r['tanggal'],
                    'sort_order'     => $isSaldoAwalRow ? 0 : 2,
                    'sort_time'      => $isSaldoAwalRow ? ($r['tanggal'] . ' 00:00:00') : ($r['tanggal'] . ' 23:59:59'),
                    'kategori'       => $kat,
                    'label_kategori' => $labelKategoriMap[$kat] ?? $ketDefault,
                    'metode'         => ($r['metode'] === 'transfer') ? 'transfer' : 'tunai',
                    'no_ref'         => (string)($r['no_ref'] ?? ''),
                    'keterangan'     => !empty($r['keterangan']) ? (string)$r['keterangan'] : $ketDefault,
                    'debit'          => $isMasuk ? $nom : 0,
                    'kredit'         => $isMasuk ? 0 : $nom,
                    'can_delete'     => ($kat !== 'saldo_awal')
                ];
            }

            // 6. Mutasi dalam periode: pembayaran_log (LEFT JOIN agar data tetap klop)
            if ($metode === 'semua') {
                $stmtPay = $pdo->prepare("
                    SELECT pl.*, ag.nama AS nama_anggota, ag.status AS status_anggota,
                           t.nama_tempek, ac.nama_acara, ac.kategori AS kat_acara
                    FROM pembayaran_log pl
                    LEFT JOIN anggota ag ON ag.id = pl.anggota_id
                    LEFT JOIN tempek t ON t.id = ag.tempek_id
                    LEFT JOIN acara ac ON ac.id = pl.acara_id
                    WHERE pl.tgl_bayar >= ? AND pl.tgl_bayar <= ?
                    ORDER BY pl.tgl_bayar ASC, pl.id ASC
                ");
                $stmtPay->execute([$mulai . ' 00:00:00', $selesai . ' 23:59:59']);
            } else {
                $stmtPay = $pdo->prepare("
                    SELECT pl.*, ag.nama AS nama_anggota, ag.status AS status_anggota,
                           t.nama_tempek, ac.nama_acara, ac.kategori AS kat_acara
                    FROM pembayaran_log pl
                    LEFT JOIN anggota ag ON ag.id = pl.anggota_id
                    LEFT JOIN tempek t ON t.id = ag.tempek_id
                    LEFT JOIN acara ac ON ac.id = pl.acara_id
                    WHERE pl.tgl_bayar >= ? AND pl.tgl_bayar <= ? AND pl.metode = ?
                    ORDER BY pl.tgl_bayar ASC, pl.id ASC
                ");
                $stmtPay->execute([$mulai . ' 00:00:00', $selesai . ' 23:59:59', $metode]);
            }

            foreach ($stmtPay->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $isKeluar = (($r['jenis'] ?? 'masuk') === 'keluar');
                $nomPay   = (int)$r['nominal'];
                $katDasar = (($r['kat_acara'] ?? '') === 'Iuran Wajib') ? 'Iuran Wajib' : 'Dana Patus';
                $lblKat   = $isKeluar
                    ? ('Batal ' . $katDasar)
                    : (($katDasar === 'Iuran Wajib') ? 'Iuran Wajib' : 'Dana Patus Masuk');
                $katCode  = $isKeluar
                    ? 'batal_pembayaran'
                    : (($katDasar === 'Iuran Wajib') ? 'iuran_wajib' : 'patus_masuk');

                $namaAnggota = !empty($r['nama_anggota'])
                    ? $r['nama_anggota']
                    : ('Anggota #' . $r['anggota_id'] . ' (terhapus)');

                if (($r['status_anggota'] ?? '') === 'meninggal') {
                    $namaAnggota .= ' [Meninggal]';
                } elseif (($r['status_anggota'] ?? '') === 'nonaktif') {
                    $namaAnggota .= ' [Nonaktif]';
                }

                $namaAcara = !empty($r['nama_acara']) ? $r['nama_acara'] : ('Acara #' . $r['acara_id']);

                $ket = $namaAnggota
                     . (!empty($r['nama_tempek']) ? ' (' . $r['nama_tempek'] . ')' : '')
                     . ' — ' . $namaAcara;
                if (!empty($r['keterangan'])) {
                    $ket .= ' [' . $r['keterangan'] . ']';
                }

                $mutasi[] = [
                    'uid'            => 'pay_' . $r['id'],
                    'id'             => (int)$r['id'],
                    'sumber'         => 'pembayaran',
                    'tanggal'        => $r['tgl_bayar'],
                    'sort_order'     => 1,
                    'sort_time'      => $r['tgl_bayar'],
                    'kategori'       => $katCode,
                    'label_kategori' => $lblKat,
                    'metode'         => ($r['metode'] === 'transfer') ? 'transfer' : 'tunai',
                    'no_ref'         => '',
                    'keterangan'     => $ket,
                    'debit'          => $isKeluar ? 0 : $nomPay,
                    'kredit'         => $isKeluar ? $nomPay : 0,
                    'can_delete'     => false
                ];
            }

            // 7. Urutkan kronologis (saldo_awal selalu paling atas pada tanggal yang sama)
            usort($mutasi, function ($a, $b) {
                $tglA = substr((string)$a['tanggal'], 0, 10);
                $tglB = substr((string)$b['tanggal'], 0, 10);
                if ($tglA !== $tglB) {
                    return strcmp($tglA, $tglB);
                }
                if ($a['sort_order'] !== $b['sort_order']) {
                    return $a['sort_order'] <=> $b['sort_order'];
                }
                $timeCmp = strcmp((string)$a['sort_time'], (string)$b['sort_time']);
                if ($timeCmp !== 0) {
                    return $timeCmp;
                }
                return $a['id'] <=> $b['id'];
            });

            // 8. Hitung saldo berjalan & rekap periode
            $saldoAwalDalam     = 0;
            $totalMasukPeriode  = 0;
            $totalKeluarPeriode = 0;
            $running            = $saldoAwalPeriode;

            foreach ($mutasi as &$m) {
                if ($m['sumber'] === 'kas' && $m['kategori'] === 'saldo_awal' && $m['debit'] > 0) {
                    $saldoAwalDalam += $m['debit'];
                } else {
                    $totalMasukPeriode  += $m['debit'];
                    $totalKeluarPeriode += $m['kredit'];
                }
                $running += ($m['debit'] - $m['kredit']);
                $m['saldo_berjalan'] = $running;
                unset($m['sort_order'], $m['sort_time']);
            }
            unset($m);

            $saldoAkhirPeriode = $running;

            // 9. Monitoring Dana Patus (hanya menghitung anggota aktif untuk target baru)
            $totalAnggota = (int)$pdo->query("
                SELECT COUNT(*) FROM anggota WHERE status = 'aktif'
            ")->fetchColumn();

            $payStats = [];
            $stmtPayStats = $pdo->query("
                SELECT p.acara_id,
                       SUM(CASE WHEN p.status != 'bebas' THEN 1 ELSE 0 END) AS tracked_wajib,
                       SUM(CASE WHEN p.status = 'lunas' THEN 1 ELSE 0 END) AS lunas_count,
                       SUM(CASE WHEN p.status = 'bebas' THEN 1 ELSE 0 END) AS bebas_count,
                       COALESCE(SUM(CASE WHEN p.status != 'bebas' THEN p.nominal_terbayar ELSE 0 END), 0) AS total_terkumpul,
                       COALESCE(SUM(CASE WHEN p.status = 'belum_bayar' THEN GREATEST(0, COALESCE(p.nominal_tagihan, ac.nominal_iuran, 0) - COALESCE(p.nominal_terbayar, 0)) ELSE 0 END), 0) AS total_sisa
                FROM pembayaran p
                JOIN acara ac ON ac.id = p.acara_id
                GROUP BY p.acara_id
            ");
            foreach ($stmtPayStats->fetchAll(PDO::FETCH_ASSOC) as $ps) {
                $payStats[(int)$ps['acara_id']] = $ps;
            }

            $kasPatusMap = [];
            $stmtKasPatus = $pdo->query("
                SELECT acara_id, nominal, tanggal, metode
                FROM kas_transaksi
                WHERE kategori = 'penyerahan_patus'
                  AND jenis = 'keluar'
                  AND acara_id IS NOT NULL
                ORDER BY tanggal ASC, id ASC
            ");
            foreach ($stmtKasPatus->fetchAll(PDO::FETCH_ASSOC) as $kp) {
                $aid = (int)$kp['acara_id'];
                if (!isset($kasPatusMap[$aid])) {
                    $kasPatusMap[$aid] = [
                        'kas_keluar'  => 0,
                        'kas_tanggal' => null,
                        'kas_metode'  => null
                    ];
                }
                $kasPatusMap[$aid]['kas_keluar'] += (int)$kp['nominal'];
                $kasPatusMap[$aid]['kas_tanggal'] = $kp['tanggal'];
                $kasPatusMap[$aid]['kas_metode']  = $kp['metode'];
            }

            $acaraRows = $pdo->query("
                SELECT id, nama_acara, kategori, tanggal, nominal_iuran, status
                FROM acara
                WHERE COALESCE(kategori, '') != 'Iuran Wajib'
                ORDER BY tanggal DESC, id DESC
            ")->fetchAll(PDO::FETCH_ASSOC);

            $monitoringPatus = [];
            foreach ($acaraRows as $ac) {
                $aid = (int)$ac['id'];
                $st  = $payStats[$aid] ?? [
                    'tracked_wajib'   => 0,
                    'lunas_count'     => 0,
                    'bebas_count'     => 0,
                    'total_terkumpul' => 0,
                    'total_sisa'      => 0
                ];
                $kp = $kasPatusMap[$aid] ?? null;

                $trackedWajib   = (int)$st['tracked_wajib'];
                $wajibCount     = (($ac['status'] ?? '') === 'selesai')
                    ? $trackedWajib
                    : max($trackedWajib, max(0, $totalAnggota - (int)$st['bebas_count']));
                $sudahDikredit  = ($kp !== null && (int)$kp['kas_keluar'] > 0);
                $kasKeluar      = $sudahDikredit ? (int)$kp['kas_keluar'] : 0;
                $totalTerkumpul = (int)round((float)$st['total_terkumpul']);
                $totalSisa      = (int)round((float)$st['total_sisa']);
                $selisih        = $sudahDikredit ? ($totalTerkumpul - $kasKeluar) : 0;

                $monitoringPatus[] = [
                    'acara_id'        => $aid,
                    'nama_acara'      => $ac['nama_acara'],
                    'kategori'        => $ac['kategori'],
                    'tanggal'         => $ac['tanggal'],
                    'nominal_iuran'   => (int)round((float)$ac['nominal_iuran']),
                    'wajib_count'     => $wajibCount,
                    'lunas_count'     => (int)$st['lunas_count'],
                    'bebas_count'     => (int)$st['bebas_count'],
                    'sudah_dikredit'  => $sudahDikredit,
                    'kas_tanggal'     => $sudahDikredit ? $kp['kas_tanggal'] : null,
                    'kas_metode'      => $sudahDikredit ? $kp['kas_metode'] : null,
                    'kas_keluar'      => $kasKeluar,
                    'total_terkumpul' => $totalTerkumpul,
                    'total_sisa'      => $totalSisa,
                    'selisih'         => $selisih
                ];
            }

            echo json_encode([
                'status' => 'success',
                'data'   => [
                    'ringkasan' => [
                        'has_saldo_awal'       => $hasSaldoAwal,
                        'saldo_kas_total'      => $saldoKasTotal,
                        'saldo_tunai'          => $saldoTunai,
                        'saldo_transfer'       => $saldoTransfer,
                        'piutang_patus'        => $piutangPatus,
                        'piutang_iuran_wajib'  => $piutangIuranWajib,
                        'kekayaan_bersih'      => $kekayaanBersih,
                        'saldo_awal_periode'   => $saldoAwalPeriode,
                        'saldo_awal_dalam'     => $saldoAwalDalam,
                        'total_masuk_periode'  => $totalMasukPeriode,
                        'total_keluar_periode' => $totalKeluarPeriode,
                        'saldo_akhir_periode'  => $saldoAkhirPeriode
                    ],
                    'mutasi'           => $mutasi,
                    'monitoring_patus' => $monitoringPatus
                ]
            ]);
        } catch (Exception $e) {
            echo json_encode(['status' => 'error', 'message' => handleActionException($e, 'get_kas_dashboard', false)]);
        }
        break;

    // === CEK STATUS KREDIT KAS UNTUK 1 ACARA ===
    case 'cek_kredit_patus':
        $acaraId = (int)($_GET['acara_id'] ?? $input['acara_id'] ?? 0);
        if ($acaraId <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'acara_id tidak valid.']);
            break;
        }
        try {
            $stmt = $pdo->prepare("
                SELECT id, tanggal, metode, no_ref, nominal, keterangan
                FROM kas_transaksi
                WHERE acara_id = ? AND kategori = 'penyerahan_patus' AND jenis = 'keluar'
                LIMIT 1
            ");
            $stmt->execute([$acaraId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            echo json_encode([
                'status'         => 'success',
                'sudah_dikredit' => (bool)$row,
                'data'           => $row ?: null
            ]);
        } catch (Exception $e) {
            echo json_encode(['status' => 'error', 'message' => handleActionException($e, 'cek_kredit_patus', false)]);
        }
        break;

    // === TAMBAH TRANSAKSI KAS MANUAL / KREDIT PENYERAHAN PATUS ===
    case 'tambah_kas_transaksi':
        $tanggal    = trim((string)($input['tanggal'] ?? date('Y-m-d')));
        $jenis      = trim((string)($input['jenis'] ?? ''));
        $kategori   = trim((string)($input['kategori'] ?? ''));
        $metodeRaw  = strtolower(trim((string)($input['metode'] ?? 'tunai')));
        $metode     = in_array($metodeRaw, ['transfer', 'transfer bank'], true) ? 'transfer' : 'tunai';
        $rawAcaraId = $input['acara_id'] ?? null;
        if ($rawAcaraId !== null && $rawAcaraId !== '' && !is_scalar($rawAcaraId)) {
            echo json_encode(['status' => 'error', 'message' => 'acara_id tidak valid.']);
            break;
        }
        $acaraId    = ($rawAcaraId !== null && $rawAcaraId !== '') ? (int)$rawAcaraId : null;
        $noRef      = trim((string)($input['no_ref'] ?? ''));
        $rawNominal = $input['nominal'] ?? 0;
        $keterangan = trim((string)($input['keterangan'] ?? ''));

        $allowedKategori = [
            'saldo_awal',
            'penyerahan_patus',
            'masuk_lain',
            'keluar_operasional',
            'subsidi_kas',
            'koreksi'
        ];

        if (!isValidDateYmd($tanggal)) {
            echo json_encode(['status' => 'error', 'message' => 'Format tanggal tidak valid (YYYY-MM-DD).']);
            break;
        }
        if (!in_array($kategori, $allowedKategori, true)) {
            echo json_encode(['status' => 'error', 'message' => 'Kategori kas tidak valid.']);
            break;
        }
        if (!is_numeric($rawNominal) || (float)$rawNominal <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Nominal harus lebih besar dari 0.']);
            break;
        }
        $nominal = (int)round((float)$rawNominal);

        $noRefLen = function_exists('mb_strlen') ? mb_strlen($noRef) : strlen($noRef);
        $ketLen   = function_exists('mb_strlen') ? mb_strlen($keterangan) : strlen($keterangan);
        if ($noRefLen > 100) {
            echo json_encode(['status' => 'error', 'message' => 'Nomor referensi maksimal 100 karakter.']);
            break;
        }
        if ($ketLen > 255) {
            echo json_encode(['status' => 'error', 'message' => 'Keterangan maksimal 255 karakter.']);
            break;
        }

        if (in_array($kategori, ['saldo_awal', 'masuk_lain'], true)) {
            $jenis = 'masuk';
        } elseif (in_array($kategori, ['penyerahan_patus', 'keluar_operasional', 'subsidi_kas'], true)) {
            $jenis = 'keluar';
        } elseif (!in_array($jenis, ['masuk', 'keluar'], true)) {
            echo json_encode(['status' => 'error', 'message' => 'Jenis koreksi harus masuk atau keluar.']);
            break;
        }

        $pdo->beginTransaction();
        try {
            if ($kategori === 'saldo_awal') {
                // Cegah input dobel saldo_awal untuk metode yang sama (tetap boleh 1 Tunai + 1 Transfer Bank)
                $stmtCekAwal = $pdo->prepare("
                    SELECT id, tanggal, nominal
                    FROM kas_transaksi
                    WHERE kategori = 'saldo_awal' AND metode = ?
                    LIMIT 1
                    FOR UPDATE
                ");
                $stmtCekAwal->execute([$metode]);
                $existingAwal = $stmtCekAwal->fetch(PDO::FETCH_ASSOC);
                if ($existingAwal) {
                    $labelMetode = ($metode === 'transfer') ? 'Transfer Bank' : 'Tunai';
                    throw new Exception(
                        "Saldo Awal Migrasi untuk metode {$labelMetode} sudah tercatat pada {$existingAwal['tanggal']} "
                        . "(Rp " . number_format((int)$existingAwal['nominal'], 0, ',', '.') . "). "
                        . "Gunakan kategori Koreksi Kas jika perlu penyesuaian."
                    );
                }
                $acaraId = null;
            } elseif ($kategori === 'penyerahan_patus') {
                if (!$acaraId || $acaraId <= 0) {
                    throw new Exception('Pilih acara untuk kategori Penyerahan Dana Patus.');
                }
                $stmtAc = $pdo->prepare("SELECT id, nama_acara, kategori FROM acara WHERE id = ? LIMIT 1");
                $stmtAc->execute([$acaraId]);
                $ac = $stmtAc->fetch(PDO::FETCH_ASSOC);
                if (!$ac || !in_array($ac['kategori'], ['Suka', 'Duka'], true)) {
                    throw new Exception('Acara tidak ditemukan atau bukan kategori Suka/Duka.');
                }

                // Kunci anti-dobel kredit kas per acara
                $stmtCek = $pdo->prepare("
                    SELECT id, tanggal, nominal
                    FROM kas_transaksi
                    WHERE acara_id = ? AND kategori = 'penyerahan_patus'
                    LIMIT 1
                    FOR UPDATE
                ");
                $stmtCek->execute([$acaraId]);
                $existing = $stmtCek->fetch(PDO::FETCH_ASSOC);
                if ($existing) {
                    throw new Exception(
                        'Dana Patus acara ini sudah dikredit ke kas pada ' . $existing['tanggal'] .
                        ' (Rp ' . number_format((int)$existing['nominal'], 0, ',', '.') . ').'
                    );
                }

                if ($keterangan === '') {
                    $keterangan = 'Penyerahan Dana Patus - ' . $ac['nama_acara'];
                }
            } else {
                if ($kategori !== 'subsidi_kas') {
                    $acaraId = null;
                } elseif ($acaraId !== null) {
                    if ($acaraId <= 0) {
                        throw new Exception('Acara terkait untuk subsidi kas tidak valid.');
                    }
                    $stmtAcSubsidi = $pdo->prepare("SELECT id FROM acara WHERE id = ? LIMIT 1");
                    $stmtAcSubsidi->execute([$acaraId]);
                    if (!$stmtAcSubsidi->fetch(PDO::FETCH_ASSOC)) {
                        throw new Exception('Acara terkait untuk subsidi kas tidak ditemukan.');
                    }
                }
            }

            $stmtIns = $pdo->prepare("
                INSERT INTO kas_transaksi (tanggal, jenis, kategori, metode, acara_id, no_ref, nominal, keterangan)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmtIns->execute([
                $tanggal,
                $jenis,
                $kategori,
                $metode,
                $acaraId,
                $noRef !== '' ? $noRef : null,
                $nominal,
                $keterangan !== '' ? $keterangan : null
            ]);
            $newId = (int)$pdo->lastInsertId();

            $pdo->commit();
            echo json_encode([
                'status'  => 'success',
                'message' => 'Transaksi kas berhasil dicatat.',
                'id'      => $newId
            ]);
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            echo json_encode(['status' => 'error', 'message' => handleActionException($e, 'tambah_kas_transaksi')]);
        }
        break;

    // === HAPUS TRANSAKSI KAS MANUAL (DIBLOKIR UNTUK SALDO AWAL MIGRASI) ===
    case 'hapus_kas_transaksi':
        $id = (int)($input['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'ID transaksi kas tidak valid.']);
            break;
        }

        $pdo->beginTransaction();
        try {
            $stmtCek = $pdo->prepare("
                SELECT id, kategori, metode, nominal
                FROM kas_transaksi
                WHERE id = ?
                LIMIT 1
                FOR UPDATE
            ");
            $stmtCek->execute([$id]);
            $row = $stmtCek->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                $pdo->rollBack();
                echo json_encode(['status' => 'error', 'message' => 'Data transaksi kas tidak ditemukan.']);
                break;
            }

            if (($row['kategori'] ?? '') === 'saldo_awal') {
                $pdo->rollBack();
                echo json_encode([
                    'status'  => 'error',
                    'message' => 'Saldo Awal Migrasi tidak boleh dihapus agar titik awal Buku Kas tetap utuh. Jika ada selisih, catat transaksi Koreksi Kas.'
                ]);
                break;
            }

            $stmtDel = $pdo->prepare("DELETE FROM kas_transaksi WHERE id = ?");
            $stmtDel->execute([$id]);

            $pdo->commit();
            echo json_encode(['status' => 'success', 'message' => 'Transaksi kas dihapus.']);
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            echo json_encode(['status' => 'error', 'message' => handleActionException($e, 'hapus_kas_transaksi')]);
        }
        break;

    // === HAPUS ACARA (DIBLOKIR JIKA SUDAH ADA PEMBAYARAN / LOG KAS / DANA PATUS) ===
    case 'delete_acara':
        $id = (int)($input['id'] ?? $input['acara_id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'ID acara tidak valid.']);
            break;
        }

        $pdo->beginTransaction();
        try {
            $stmtAc = $pdo->prepare("SELECT id, nama_acara, status FROM acara WHERE id = ? LIMIT 1 FOR UPDATE");
            $stmtAc->execute([$id]);
            $acara = $stmtAc->fetch(PDO::FETCH_ASSOC);

            if (!$acara) {
                $pdo->rollBack();
                echo json_encode(['status' => 'error', 'message' => 'Data acara tidak ditemukan.']);
                break;
            }
            if (($acara['status'] ?? '') !== 'aktif') {
                $pdo->rollBack();
                echo json_encode([
                    'status'  => 'error',
                    'message' => 'Hanya acara berstatus aktif yang dapat dihapus. Acara yang sudah selesai tidak boleh dihapus.'
                ]);
                break;
            }

            // 1. Cek pembayaran yang sudah lunas atau ada cicilan masuk
            $stmtPayAktif = $pdo->prepare("
                SELECT COUNT(*)
                FROM pembayaran
                WHERE acara_id = ?
                  AND (status = 'lunas' OR COALESCE(nominal_terbayar, 0) > 0)
            ");
            $stmtPayAktif->execute([$id]);
            $jmlLunasCicil = (int)$stmtPayAktif->fetchColumn();

            // 2. Cek riwayat di pembayaran_log (termasuk transaksi yang sudah dibalik)
            $stmtLog = $pdo->prepare("SELECT COUNT(*) FROM pembayaran_log WHERE acara_id = ?");
            $stmtLog->execute([$id]);
            $jmlLog = (int)$stmtLog->fetchColumn();

            // 3. Cek transaksi di kas_transaksi (penyerahan_patus / subsidi_kas)
            $stmtKas = $pdo->prepare("SELECT COUNT(*) FROM kas_transaksi WHERE acara_id = ?");
            $stmtKas->execute([$id]);
            $jmlKas = (int)$stmtKas->fetchColumn();

            if ($jmlLunasCicil > 0 || $jmlLog > 0 || $jmlKas > 0) {
                $pdo->rollBack();
                echo json_encode([
                    'status'      => 'error',
                    'has_history' => true,
                    'message'     => "Acara \"{$acara['nama_acara']}\" tidak bisa dihapus karena sudah memiliki riwayat keuangan "
                                   . "({$jmlLunasCicil} lunas/cicilan, {$jmlLog} log kas pembayaran, {$jmlKas} mutasi kas). "
                                   . "Gunakan tombol \"Selesaikan\" agar arsip dan Buku Kas tetap utuh."
                ]);
                break;
            }

            // Aman dihapus: hapus baris anak dulu agar lolos aturan ON DELETE RESTRICT
            $stmtDelPay = $pdo->prepare("DELETE FROM pembayaran WHERE acara_id = ?");
            $stmtDelPay->execute([$id]);

            $stmtDelAc = $pdo->prepare("DELETE FROM acara WHERE id = ?");
            $stmtDelAc->execute([$id]);

            $pdo->commit();
            echo json_encode([
                'status'  => 'success',
                'message' => "Acara \"{$acara['nama_acara']}\" berhasil dihapus."
            ]);
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            echo json_encode(['status' => 'error', 'message' => handleActionException($e, 'delete_acara')]);
        }
        break;

    default:
        http_response_code(400);
        echo json_encode(["status" => "error", "message" => "Aksi tidak dikenal"]);
        break;
}