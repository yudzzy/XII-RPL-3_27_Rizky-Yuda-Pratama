<?php
session_start();

// Pastikan hanya operator yang bisa mengakses ini
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || !isset($_SESSION['role']) || ($_SESSION['role'] !== 'ope' && $_SESSION['role'] !== 'operator')) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

header('Content-Type: application/json');

// ================== KONFIGURASI DATABASE ==================
$dbHost = 'localhost';
$dbUser = 'root';
$dbPass = '';
$dbName = 'achievement';

$mysqli = @new mysqli($dbHost, $dbUser, $dbPass, $dbName);
if ($mysqli->connect_errno) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed: ' . htmlspecialchars($mysqli->connect_error)]);
    exit;
}

$id_mesin = (int)($_GET['id_mesin'] ?? 0);

if ($id_mesin > 0) {
    // Join w_o dan mesin untuk mengambil data WO yang terkait dengan no_mesin
    $stmt = $mysqli->prepare(
                'SELECT w.id_wo, w.nama_barang, w.banyak_barang, w.waktu_produksi, w.maksimal_ng 
                 FROM w_o w
                 WHERE w.id_mesin = ?
                     AND w.tanggal_wo = CURDATE() -- Hanya WO untuk hari ini
                     AND NOT EXISTS (SELECT 1 FROM achievement a WHERE a.id_wo = w.id_wo) -- Sembunyikan jika sudah ada achievement
                 ORDER BY w.tanggal_wo ASC, w.id_wo ASC
                 LIMIT 1'
    );
    $stmt->bind_param('i', $id_mesin);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $wo = $result->fetch_assoc();
        echo json_encode(['success' => true, 'wo' => $wo]);
    } else {
        echo json_encode(['success' => false, 'message' => 'No Work Order found for this machine']);
    }
    $stmt->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid machine ID']);
}

$mysqli->close();
?>

