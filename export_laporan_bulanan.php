<?php
session_start();

// Hanya admin
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || !isset($_SESSION['role']) || ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'adr')) {
	header('HTTP/1.1 403 Forbidden');
	echo 'Forbidden';
	exit;
}

// DB config
$dbHost = 'localhost';
$dbUser = 'root';
$dbPass = '';
$dbName = 'achievement';

$mysqli = @new mysqli($dbHost, $dbUser, $dbPass, $dbName);
if ($mysqli->connect_errno) {
	header('HTTP/1.1 500 Internal Server Error');
	echo 'DB error';
	exit;
}

$month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('n');
$year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
if ($month < 1 || $month > 12) { $month = (int)date('n'); }
if ($year < 2000 || $year > 2100) { $year = (int)date('Y'); }

// Nama bulan dalam bahasa Indonesia
$namaBulan = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];

// Query untuk mengambil data achievement detail
$stmt = $mysqli->prepare(
    'SELECT 
        a.id_achievement,
        a.wo_selesai,
        a.part_sempurna,
        a.ng,
        a.nama_part,
        u.nama AS nama_operator,
        u.nik AS nik_operator,
        m.no_mesin,
        w.nama_barang,
        w.banyak_barang,
        w.waktu_produksi AS wo_waktu_produksi,
        w.maksimal_ng
     FROM achievement a
     JOIN user u ON a.id_user = u.id_user
     JOIN mesin m ON a.id_mesin = m.id_mesin
     JOIN w_o w ON a.id_wo = w.id_wo
     WHERE MONTH(a.wo_selesai) = ? AND YEAR(a.wo_selesai) = ?
     ORDER BY a.wo_selesai DESC, a.id_achievement DESC'
);
$stmt->bind_param('ii', $month, $year);
$stmt->execute();
$result = $stmt->get_result();

// Fungsi untuk menghitung nilai kinerja
function hitungNilaiKinerja($ng, $maksimal_ng) {
    $ng = (int)$ng;
    $maksimal_ng = (int)$maksimal_ng;
    if ($ng === 0) {
        return 'Sangat Baik';
    }
    if ($ng > 0 && $ng <= $maksimal_ng) {
        return 'Baik';
    }
    return 'Buruk';
}

// Header CSV/Excel
$filename = 'Laporan_Achievement_' . $namaBulan[$month] . '_' . $year . '.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$output = fopen('php://output', 'w');

// Tulis BOM UTF-8 agar Excel Windows mengenali encoding
fprintf($output, "%s", "\xEF\xBB\xBF");

// Header judul laporan
fputcsv($output, ['LAPORAN ACHIEVEMENT BULANAN']);
fputcsv($output, ['Periode: ' . $namaBulan[$month] . ' ' . $year]);
fputcsv($output, []); // Baris kosong

// Header kolom
fputcsv($output, [
    'No',
    'Tanggal',
    'Nama Operator',
    'NIK Operator',
    'No. Mesin',
    'Nama Part',
    'Banyak Barang (WO)',
    'Part Sempurna',
    'NG',
    'Maksimal NG (WO)',
    'WO Selesai',
    'Nilai Kinerja'
]);

// Data achievement
$no = 1;
if ($result) {
	while ($row = $result->fetch_assoc()) {
		$nilaiKinerja = hitungNilaiKinerja($row['ng'], $row['maksimal_ng']);
		fputcsv($output, [
			$no++,
			date('d/m/Y', strtotime($row['wo_selesai'])),
			$row['nama_operator'],
			$row['nik_operator'],
			$row['no_mesin'],
			$row['nama_part'],
			$row['banyak_barang'],
			$row['part_sempurna'],
			$row['ng'],
			$row['maksimal_ng'],
			$row['wo_selesai'] ? $row['wo_selesai'] : '-',
			$nilaiKinerja,
		]);
	}
	$result->close();
}

$stmt->close();
$mysqli->close();
fclose($output);
exit;







