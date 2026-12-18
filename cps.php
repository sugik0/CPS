<?php
// Header CORS agar Vue dari laptop (localhost) bisa akses API di server
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");
header("Content-Type: application/json; charset=UTF-8");

// Handle preflight request browser
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Konfigurasi Database
$host = 'localhost';
$db   = 'cps';
$user = 'gecko';
$pass = 'rahasia123';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Koneksi database gagal: " . $e->getMessage()]);
    exit();
}

$action = $_GET['action'] ?? '';
$input  = json_decode(file_get_contents('php://input'), true);

switch ($action) {

    // === GET: Ambil Data Awal ===
    case 'get_init_data':
        try {
            // Fetch Tempek
            $tempek = $pdo->query("SELECT * FROM tempek ORDER BY id ASC")->fetchAll();
            
            // Fetch Anggota
            $anggota = $pdo->query("SELECT * FROM anggota ORDER BY id ASC")->fetchAll();
            
            // Fetch Acara
            $acara = $pdo->query("SELECT * FROM acara ORDER BY id DESC")->fetchAll();
            
            // Fetch Pembayaran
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
            echo json_encode(["status" => "error", "message" => $e->getMessage()]);
        }
        break;

    // === POST: Buat Acara Baru ===
    case 'create_acara':
        try {
            $nama = $input['nama_acara'] ?? '';
            $kategori = $input['kategori'] ?? 'Suka';
            $nominal = $input['nominal_iuran'] ?? 30000;
            $tanggal = date('Y-m-d');

            if (empty($nama)) {
                throw new Exception("Nama acara wajib diisi.");
            }

            $pdo->beginTransaction();

            // 1. Insert Acara
            $stmt = $pdo->prepare("INSERT INTO acara (nama_acara, kategori, nominal_iuran, tanggal, status) VALUES (?, ?, ?, ?, 'aktif')");
            $stmt->execute([$nama, $kategori, $nominal, $tanggal]);
            $acaraId = $pdo->lastInsertId();

            // 2. Generate Tagihan 'belum_bayar' untuk seluruh anggota
            $stmtPay = $pdo->prepare("INSERT INTO pembayaran (acara_id, anggota_id, status) SELECT ?, id, 'belum_bayar' FROM anggota");
            $stmtPay->execute([$acaraId]);

            $pdo->commit();

            echo json_encode(["status" => "success", "message" => "Acara baru berhasil dibuat", "acara_id" => $acaraId]);
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            echo json_encode(["status" => "error", "message" => $e->getMessage()]);
        }
        break;

    // === POST: Bayar Rapel ===
    case 'bayar_rapel':
        try {
            $anggotaId = $input['anggota_id'] ?? null;
            $acaraIds  = $input['acara_ids'] ?? []; // Array ID acara

            if (!$anggotaId || empty($acaraIds)) {
                throw new Exception("Data anggota atau acara tidak valid.");
            }

            // Update status pembayaran ke 'lunas'
            $inClause = implode(',', array_fill(0, count($acaraIds), '?'));
            $params = array_merge([$anggotaId], $acaraIds);

            $stmt = $pdo->prepare("UPDATE pembayaran SET status = 'lunas', tgl_bayar = NOW() WHERE anggota_id = ? AND acara_id IN ($inClause)");
            $stmt->execute($params);

            echo json_encode(["status" => "success", "message" => "Pembayaran berhasil dicatat"]);
        } catch (Exception $e) {
            echo json_encode(["status" => "error", "message" => $e->getMessage()]);
        }
        break;

    // === POST: Selesaikan Acara (Serahkan Dana) ===
    case 'selesaikan_acara':
        try {
            $acaraId = $input['id'] ?? null;

            if (!$acaraId) {
                throw new Exception("ID Acara tidak valid.");
            }

            $stmt = $pdo->prepare("UPDATE acara SET status = 'selesai', tgl_diserahkan = NOW() WHERE id = ?");
            $stmt->execute([$acaraId]);

            echo json_encode(["status" => "success", "message" => "Acara telah diselesaikan"]);
        } catch (Exception $e) {
            echo json_encode(["status" => "error", "message" => $e->getMessage()]);
        }
        break;

    default:
        http_response_code(400);
        echo json_encode(["status" => "error", "message" => "Aksi tidak dikenal"]);
        break;
}