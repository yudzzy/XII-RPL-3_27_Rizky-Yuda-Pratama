<?php
session_start();

// Cek apakah user sudah login dan role admin
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || !isset($_SESSION['role']) || ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'adr')) {
    header('Location: login.php');
    exit;
}

// ================== KONFIGURASI DATABASE ==================
$dbHost = 'localhost';
$dbUser = 'root';
$dbPass = '';
$dbName = 'achievement';

$mysqli = @new mysqli($dbHost, $dbUser, $dbPass, $dbName);
if ($mysqli->connect_errno) {
    http_response_code(500);
    die('Gagal terhubung ke database: ' . htmlspecialchars($mysqli->connect_error));
}

$userName = $_SESSION['nama'] ?? '';
$userNik = $_SESSION['nik'] ?? '';

// Ambil parameter bulan dan tahun dari GET
$month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('n');
$year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');

// Validasi bulan dan tahun
if ($month < 1 || $month > 12) {
    $month = (int)date('n');
}
if ($year < 2000 || $year > 2100) {
    $year = (int)date('Y');
}

// Nama bulan
$namaBulan = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];

// Query untuk mengambil data achievement
$achievements = [];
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

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $achievements[] = $row;
    }
    $result->close();
}
$stmt->close();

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

// Hitung statistik
$total_achievement = count($achievements);
$total_part_sempurna = 0;
$total_ng = 0;
foreach ($achievements as $ach) {
    $total_part_sempurna += (int)$ach['part_sempurna'];
    $total_ng += (int)$ach['ng'];
}

// Get logo base64
$logoPath = __DIR__ . '/assets/logo_banshu1.png';
$logoBase64 = '';
if (file_exists($logoPath)) {
    $logoBase64 = 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath));
}

// Generate HTML untuk PDF
$html = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: "Arial", sans-serif;
            color: #333;
            line-height: 1.5;
            background: white;
            margin: 0;
            padding: 0;
        }
        .page {
            width: 210mm;
            height: 297mm;
            margin: 0 auto;
            padding: 15mm;
            background: white;
            overflow: auto;
        }
        .header {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 3px solid #003366;
        }
        .logo-box {
            width: 90px;
            height: 90px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            background: white;
        }
        .logo-box img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }
        .header-text {
            flex: 1;
        }
        .header-text h1 {
            font-size: 16px;
            color: #003366;
            margin: 0 0 8px 0;
            font-weight: bold;
        }
        .header-text p {
            font-size: 11px;
            margin: 3px 0;
            color: #666;
        }
        .title-section {
            text-align: center;
            margin: 30px 0;
        }
        .title-section h2 {
            font-size: 16px;
            color: #003366;
            margin: 0 0 8px 0;
            font-weight: bold;
        }
        .subtitle {
            font-size: 12px;
            color: #666;
            margin: 0;
        }
        .info-section {
            margin-bottom: 20px;
            font-size: 11px;
        }
        .info-row {
            display: flex;
            margin-bottom: 5px;
        }
        .info-label {
            width: 140px;
            font-weight: bold;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            font-size: 9px;
        }
        .data-table th {
            background-color: #003366;
            color: white;
            padding: 5px 4px;
            text-align: left;
            font-weight: bold;
            border: 1px solid #333;
        }
        .data-table td {
            padding: 5px 4px;
            border: 1px solid #ddd;
            font-size: 8px;
        }
        .data-table tbody tr:nth-child(even) {
            background-color: #f5f5f5;
        }
        .signature-section {
            display: flex;
            justify-content: flex-end;
            margin-top: 60px;
            gap: 20px;
            padding-right: 20px;
        }
        .signature-box {
            flex: 0 0 auto;
            width: 200px;
            text-align: center;
            font-size: 11px;
        }
        .signature-box p {
            margin: 5px 0;
        }
        .signature-line {
            border-top: 1px solid #333;
            margin-top: 60px;
            padding-top: 5px;
            min-height: 50px;
            font-weight: bold;
        }
        .empty-state {
            text-align: center;
            padding: 40px;
            color: #999;
            font-size: 14px;
        }
        @media print {
            body {
                margin: 0;
                padding: 0;
                background: white;
                size: A4 portrait;
            }
            .page {
                width: 210mm;
                height: 297mm;
                margin: 0;
                padding: 15mm;
                page-break-after: always;
            }
        }
    </style>
</head>
<body>
    <div class="page">
        <!-- Header -->
        <div class="header">
            <div class="logo-box">
                ' . ($logoBase64 ? '<img src="' . $logoBase64 . '" alt="Logo">' : '') . '
            </div>
            <div class="header-text">
                <h1>PT. BANSHU PLASTIC</h1>
                <p>Cikarang Industrial Estate Jababeka XIV, Block J-12 B/C Bekasi, West Java, Indonesia</p>
                <p>Email: BanshuPlasticIndonesia@gmail.com</p>
            </div>
        </div>

        <!-- Title -->
        <div class="title-section">
            <h2>LAPORAN ACHIEVEMENT BULANAN</h2>
            <p class="subtitle">Periode: ' . $namaBulan[$month] . ' ' . $year . '</p>
        </div>

        <!-- Info Section -->
        <div class="info-section">
            <div class="info-row">
                <div class="info-label">Tanggal Laporan</div>
                <div>: ' . date('d/m/Y') . '</div>
            </div>
            <div class="info-row">
                <div class="info-label">Administrator</div>
                <div>: ' . htmlspecialchars($userName) . ' (NIK: ' . htmlspecialchars($userNik) . ')</div>
            </div>
            <div class="info-row">
                <div class="info-label">Periode Laporan</div>
                <div>: ' . $namaBulan[$month] . ' ' . $year . '</div>
            </div>
        </div>
';

if (count($achievements) > 0) {
    $html .= '
        <!-- Data Table -->
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 5%;">No</th>
                    <th style="width: 13%;">Tanggal</th>
                    <th style="width: 12%;">Operator</th>
                    <th style="width: 8%;">Mesin</th>
                    <th style="width: 14%;">Nama Part</th>
                    <th style="width: 10%;">Sempurna</th>
                    <th style="width: 8%;">NG</th>
                    <th style="width: 9%;">Maks NG</th>
                    <th style="width: 11%;">Kinerja</th>
                </tr>
            </thead>
            <tbody>
    ';

    $no = 1;
    foreach ($achievements as $ach) {
        $nilai_kinerja = hitungNilaiKinerja($ach['ng'], $ach['maksimal_ng']);
        $html .= '
                <tr>
                    <td>' . $no++ . '</td>
                    <td>' . date('d/m/Y H:i', strtotime($ach['wo_selesai'])) . '</td>
                    <td>' . htmlspecialchars($ach['nama_operator']) . '</td>
                    <td>' . htmlspecialchars($ach['no_mesin']) . '</td>
                    <td>' . htmlspecialchars($ach['nama_part']) . '</td>
                    <td style="text-align:center;">' . number_format($ach['part_sempurna'], 0, ',', '.') . '</td>
                    <td style="text-align:center;">' . number_format($ach['ng'], 0, ',', '.') . '</td>
                    <td style="text-align:center;">' . htmlspecialchars($ach['maksimal_ng']) . '</td>
                    <td style="text-align:center;">' . $nilai_kinerja . '</td>
                </tr>
        ';
    }

    $html .= '
            </tbody>
        </table>
    ';
} else {
    $html .= '
        <div class="empty-state">
            <p>Tidak ada data achievement untuk bulan ' . $namaBulan[$month] . ' ' . $year . '</p>
        </div>
    ';
}

$html .= '
        <!-- Signature Section -->
        <div class="signature-section">
            <div class="signature-box">
                <p style="margin-bottom: 10px;"><strong>Mengetahui,</strong></p>
                <div class="signature-line">
                    <p style="margin: 0;">Leader Produksi</p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
';

// Set header untuk browser
header('Content-Type: text/html; charset=utf-8');
header('Content-Disposition: inline; filename="Laporan_Achievement_' . $namaBulan[$month] . '_' . $year . '.html"');

echo $html;

$mysqli->close();
?>
