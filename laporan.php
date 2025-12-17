<?php
session_start();

function isActive($fileName) {
    return (basename($_SERVER['PHP_SELF']) == $fileName) ? ' active' : '';
}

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

// Ambil filter bulan dan tahun dari GET, default bulan dan tahun saat ini
$selectedMonth = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('n');
$selectedYear = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');

// Validasi bulan dan tahun
if ($selectedMonth < 1 || $selectedMonth > 12) {
    $selectedMonth = (int)date('n');
}
if ($selectedYear < 2000 || $selectedYear > 2100) {
    $selectedYear = (int)date('Y');
}

// Query untuk mengambil data achievement berdasarkan bulan dan tahun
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
$stmt->bind_param('ii', $selectedMonth, $selectedYear);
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

// Nama bulan dalam bahasa Indonesia
$namaBulan = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];

$mysqli->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Bulanan - Achievement System</title>
    <style>
        :root {
            --green: #198754;
            --green-light: #20c997;
            --green-dark: #157347;
            --white: #ffffff;
            --gray-100: #f8f9fa;
            --gray-200: #e9ecef;
            --gray-300: #dee2e6;
            --gray-500: #6c757d;
            --gray-600: #495057;
            --gray-700: #343a40;
            --gray-800: #212529;
            --red: #dc3545;
            --yellow: #ffc107;
            --blue: #0d6efd;
            --shadow: 0 4px 6px rgba(0,0,0,0.1);
            --shadow-lg: 0 10px 25px rgba(0,0,0,0.15);
        }
        
        * { box-sizing: border-box; }
        
        body {
            margin: 0;
            font-family: system-ui, -apple-system, Segoe UI, Roboto, Ubuntu, Cantarell, Noto Sans, Helvetica, Arial, "Apple Color Emoji", "Segoe UI Emoji";
            background: linear-gradient(135deg, #1e40af 0%, #1e3a8a 50%, #1e3a8a 100%);
            color: #ffffff;
            min-height: 100vh;
        }
        
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            width: 280px;
            height: 100vh;
            background: rgba(0,0,0,0.2);
            backdrop-filter: blur(10px);
            border-right: 1px solid rgba(255,255,255,0.1);
            z-index: 1000;
            overflow-y: auto;
        }
        
        .sidebar-header {
            padding: 1.5rem 1.5rem;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            display: flex;
            align-items: center;
            gap: 1.2rem;
        }

        .logo-image {
            width: 50px;
            height: 50px;
            border-radius: 6px;
            background: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            padding: 0px;
        }

        .logo-image img {
            width: 200%;
            height: 200%;
            object-fit: contain;
            border-radius: 4px;
        }

        .logo-text {
            display: flex;
            flex-direction: column;
            gap: 0.4rem;
        }
        
        .logo {
            font-size: 1rem;
            font-weight: 700;
            margin: 0;
            color: var(--white);
            line-height: 1.2;
        }
        
        .admin-badge {
            background: var(--green);
            color: var(--white);
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-block;
        }
        
        .sidebar-nav {
            padding: 1rem 0;
        }
        
        .nav-item {
            display: block;
            padding: 1rem 1.5rem;
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            transition: all 0.3s;
            border-left: 3px solid transparent;
        }
        
        .nav-item:hover {
            background: rgba(255,255,255,0.1);
            color: var(--white);
            border-left-color: var(--green);
        }
        
        .nav-item.active {
            background: rgba(255,255,255,0.15);
            color: var(--white);
            border-left-color: var(--green);
        }
        
        .nav-icon {
            margin-right: 0.75rem;
            width: 20px;
            display: inline-block;
        }
        
        .main-content {
            margin-left: 280px;
            min-height: 100vh;
            background: rgba(255,255,255,0.05);
            backdrop-filter: blur(10px);
        }
        
        .topbar {
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(10px);
            padding: 1rem 2rem;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .user-details {
            text-align: right;
        }
        
        .user-name {
            font-weight: 600;
            margin: 0;
            color: var(--white);
        }
        
        .user-role {
            font-size: 0.9rem;
            opacity: 0.8;
            margin: 0;
            color: rgba(255,255,255,0.8);
        }
        
        .logout-btn {
            background: var(--red);
            color: var(--white);
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 500;
            transition: background 0.2s;
            cursor: pointer;
        }
        
        .logout-btn:hover {
            background: #b02a37;
        }
        
        .content {
            padding: 2rem;
        }
        
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            flex-wrap: wrap;
            gap: 1rem;
        }
        
        .page-title {
            font-size: 2rem;
            font-weight: 700;
            margin: 0;
            color: var(--white);
        }
        
        .filter-card {
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(10px);
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow);
            border: 1px solid rgba(255,255,255,0.2);
        }
        
        .filter-form {
            display: flex;
            gap: 1rem;
            align-items: flex-end;
            flex-wrap: wrap;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        
        .form-label {
            font-weight: 500;
            color: var(--white);
        }
        
        .form-control {
            padding: 0.75rem;
            border: 1px solid rgba(255,255,255,0.3);
            border-radius: 8px;
            background: rgba(255,255,255,0.1);
            color: var(--white);
            font-size: 1rem;
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--green);
            box-shadow: 0 0 0 3px rgba(25, 135, 84, 0.1);
        }
        
        select.form-control option {
            background-color: #1e3a8a;
            color: #ffffff;
        }
        
        .btn {
            background: var(--green);
            color: var(--white);
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 500;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: background 0.2s;
            font-size: 1rem;
        }
        
        .btn:hover {
            background: var(--green-dark);
        }
        
        .btn-secondary {
            background: var(--blue);
        }
        
        .btn-secondary:hover {
            background: #0b5ed7;
        }
        
        .data-card {
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(10px);
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: var(--shadow);
            border: 1px solid rgba(255,255,255,0.2);
        }
        
        .table-container {
            overflow-x: auto;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            background: rgba(255,255,255,0.05);
            border-radius: 8px;
            overflow: hidden;
        }
        
        thead {
            background: rgba(25, 135, 84, 0.3);
        }
        
        th {
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            color: var(--white);
            border-bottom: 2px solid rgba(255,255,255,0.2);
        }
        
        td {
            padding: 0.75rem 1rem;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            color: rgba(255,255,255,0.9);
        }
        
        tbody tr:hover {
            background: rgba(255,255,255,0.05);
        }
        
        .badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-block;
        }
        
        .badge-success {
            background: rgba(25, 135, 84, 0.3);
            color: #86efac;
            border: 1px solid rgba(25, 135, 84, 0.5);
        }
        
        .badge-warning {
            background: rgba(255, 193, 7, 0.3);
            color: #fef08a;
            border: 1px solid rgba(255, 193, 7, 0.5);
        }
        
        .badge-danger {
            background: rgba(220, 53, 69, 0.3);
            color: #fca5a5;
            border: 1px solid rgba(220, 53, 69, 0.5);
        }
        
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: rgba(255,255,255,0.7);
        }
        
        .empty-state-icon {
            font-size: 4rem;
            margin-bottom: 1rem;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                transition: transform 0.3s ease;
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .content {
                padding: 1rem;
            }
            
            .page-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .filter-form {
                flex-direction: column;
            }
            
            .table-container {
                overflow-x: scroll;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <div class="logo-image">
                <img src="assets/logo_banshu1.png" alt="Logo PT Banshu" />
            </div>
            <div class="logo-text">
                <h1 class="logo">Aplikasi<br>Achievement</h1>
                <span class="admin-badge">ADMIN</span>
            </div>
        </div>
        <nav class="sidebar-nav">
            <a href="dashboard_admin.php" class="nav-item<?php echo isActive('dashboard_admin.php'); ?>">
                <span class="nav-icon">🏠</span>
                Dashboard
            </a>
            <a href="kelola_user.php" class="nav-item<?php echo isActive('kelola_user.php'); ?>">
                <span class="nav-icon">👥</span>
                Kelola User
            </a>
            <a href="kelola_wo.php" class="nav-item<?php echo isActive('kelola_wo.php'); ?>">
                <span class="nav-icon">📋</span>
                Kelola Work Order
            </a>
            <a href="kelola_mesin.php" class="nav-item<?php echo isActive('kelola_mesin.php'); ?>">
                <span class="nav-icon">⚙️</span>
                Kelola Mesin
            </a>
            <a href="laporan.php" class="nav-item<?php echo isActive('laporan.php'); ?>">
                <span class="nav-icon">📊</span>
                Laporan Bulanan
            </a>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="topbar">
            <h2 style="margin: 0; color: white;">Laporan Bulanan</h2>
            <div class="user-info">
                <div class="user-details">
                    <p class="user-name"><?php echo htmlspecialchars($userName); ?></p>
                    <p class="user-role">Administrator (NIK: <?php echo htmlspecialchars($userNik); ?>)</p>
                </div>
                <a href="logout.php" class="logout-btn">Keluar</a>
            </div>
        </div>

        <div class="content">
            <div class="page-header">
                <h1 class="page-title">Laporan Achievement Bulanan</h1>
            </div>

            <!-- Filter Card -->
            <div class="filter-card">
                <form method="GET" action="" class="filter-form">
                    <div class="form-group">
                        <label class="form-label" for="month">Bulan</label>
                        <select class="form-control" id="month" name="month" required>
                            <?php for ($i = 1; $i <= 12; $i++): ?>
                                <option value="<?php echo $i; ?>" <?php echo $selectedMonth == $i ? 'selected' : ''; ?>>
                                    <?php echo $namaBulan[$i]; ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="year">Tahun</label>
                        <select class="form-control" id="year" name="year" required>
                            <?php 
                            $currentYear = (int)date('Y');
                            for ($i = $currentYear; $i >= $currentYear - 5; $i--): 
                            ?>
                                <option value="<?php echo $i; ?>" <?php echo $selectedYear == $i ? 'selected' : ''; ?>>
                                    <?php echo $i; ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <button type="submit" class="btn">Filter</button>
                    </div>
                    <div class="form-group">
                        <a href="export_laporan_bulanan.php?month=<?php echo $selectedMonth; ?>&year=<?php echo $selectedYear; ?>" class="btn btn-secondary" target="_blank">
                            📥 Export Excel
                        </a>
                    </div>
                    <div class="form-group">
                        <a href="export_laporan_pdf.php?month=<?php echo $selectedMonth; ?>&year=<?php echo $selectedYear; ?>" class="btn btn-secondary" target="_blank" style="background: #dc3545;">
                            📄 Export PDF
                        </a>
                    </div>
                </form>
            </div>

            <!-- Data Table -->
            <div class="data-card">
                <h3 style="margin-top: 0; color: var(--white); margin-bottom: 1rem;">
                    Data Achievement <?php echo $namaBulan[$selectedMonth] . ' ' . $selectedYear; ?>
                </h3>
                <?php if (count($achievements) > 0): ?>
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Tanggal</th>
                                    <th>Operator</th>
                                    <th>NIK</th>
                                    <th>No. Mesin</th>
                                    <th>Nama Part</th>
                                    <th>Banyak Barang (WO)</th>
                                    <th>Part Sempurna</th>
                                    <th>NG</th>
                                    <th>Maksimal NG (WO)</th>
                                    <th>WO Selesai</th>
                                    <th>Nilai Kinerja</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $no = 1;
                                foreach ($achievements as $achievement): 
                                    $nilaiKinerja = hitungNilaiKinerja($achievement['ng'], $achievement['maksimal_ng']);
                                    $badgeClass = $nilaiKinerja === 'Sangat Baik' ? 'success' : ($nilaiKinerja === 'Baik' ? 'warning' : 'danger');
                                ?>
                                <tr>
                                    <td><?php echo $no++; ?></td>
                                    <td><?php echo date('d/m/Y', strtotime($achievement['wo_selesai'])); ?></td>
                                    <td><?php echo htmlspecialchars($achievement['nama_operator']); ?></td>
                                    <td><?php echo htmlspecialchars($achievement['nik_operator']); ?></td>
                                    <td><?php echo htmlspecialchars($achievement['no_mesin']); ?></td>
                                    <td><?php echo htmlspecialchars($achievement['nama_part']); ?></td>
                                    <td><?php echo htmlspecialchars($achievement['banyak_barang']); ?></td>
                                    <td><?php echo number_format($achievement['part_sempurna'], 0, ',', '.'); ?></td>
                                    <td><?php echo number_format($achievement['ng'], 0, ',', '.'); ?></td>
                                    <td><?php echo htmlspecialchars($achievement['maksimal_ng']); ?></td>
                                    <td><?php 
                                        if ($achievement['wo_selesai']) {
                                            // Format waktu: HH:MM:SS dari kolom wo_selesai
                                            echo htmlspecialchars($achievement['wo_selesai']);
                                        } else {
                                            echo '-';
                                        }
                                    ?></td>
                                    <td>
                                        <span class="badge badge-<?php echo $badgeClass; ?>">
                                            <?php echo $nilaiKinerja; ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">📭</div>
                        <h3>Tidak Ada Data</h3>
                        <p>Tidak ada data achievement untuk bulan <?php echo $namaBulan[$selectedMonth] . ' ' . $selectedYear; ?></p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>

