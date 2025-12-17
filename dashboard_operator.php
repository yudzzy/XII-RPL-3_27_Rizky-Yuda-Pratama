<?php
session_start();

function isActive($fileName) {
    return (basename($_SERVER['PHP_SELF']) == $fileName) ? ' active' : '';
}

// Hitung nilai kinerja operator berdasarkan jumlah NG dan batas maksimal NG pada WO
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

// Cek apakah user sudah login dan role operator
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || !isset($_SESSION['role']) || ($_SESSION['role'] !== 'ope' && $_SESSION['role'] !== 'operator')) {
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
$userId = (int)($_SESSION['id_user'] ?? 0);

$operatorAchievements = [];
$stmt = $mysqli->prepare(
    'SELECT 
        a.id_achievement, 
        a.part_sempurna, 
        a.ng, 
        a.wo_selesai,
        m.no_mesin, 
        w.nama_barang, 
        w.banyak_barang, 
        w.waktu_produksi AS wo_waktu_produksi, 
        w.maksimal_ng
     FROM achievement a
     JOIN mesin m ON a.id_mesin = m.id_mesin
     JOIN w_o w ON a.id_wo = w.id_wo
     WHERE a.id_user = ?
     ORDER BY a.id_achievement DESC'
);
$stmt->bind_param('i', $userId);
$stmt->execute();
$result = $stmt->get_result();

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $operatorAchievements[] = $row;
    }
    $result->close();
}
$stmt->close();

// Ambil daftar W.O. hari ini yang belum diinput achievement (untuk reminder)
$pendingWOs = [];
$stmtPending = $mysqli->prepare("SELECT w.id_wo, w.nama_barang, w.banyak_barang, w.waktu_produksi, w.maksimal_ng, m.no_mesin, w.tanggal_wo FROM w_o w JOIN mesin m ON w.id_mesin = m.id_mesin WHERE w.tanggal_wo = CURDATE() AND NOT EXISTS (SELECT 1 FROM achievement a WHERE a.id_wo = w.id_wo) ORDER BY m.no_mesin ASC, w.id_wo ASC");
if ($stmtPending) {
    $stmtPending->execute();
    $resPending = $stmtPending->get_result();
    if ($resPending) {
        while ($r = $resPending->fetch_assoc()) {
            $pendingWOs[] = $r;
        }
        $resPending->close();
    }
    $stmtPending->close();
}

$mysqli->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Operator - Achievement System</title>
    <style>
        :root {
            --blue: #0d6efd;
            --blue-light: #3b82f6;
            --blue-dark: #0b5ed7;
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
            --green: #198754;
            --orange: #fd7e14;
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
        
        .operator-badge {
            background: var(--blue);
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
            border-left-color: var(--blue);
        }
        
        .nav-item.active {
            background: rgba(255,255,255,0.15);
            color: var(--white);
            border-left-color: var(--blue);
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

        /* Topbar layout sections */
        .topbar-left {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .topbar-center {
            flex: 1 1 auto;
            text-align: center;
        }

        .topbar-title {
            margin: 0;
            color: var(--white);
            font-size: 1.25rem;
            font-weight: 700;
        }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        /* Mobile action buttons in topbar (hidden on desktop) */
        .mobile-btn {
            display: none;
            background: transparent;
            border: 1px solid rgba(255,255,255,0.12);
            color: var(--white);
            padding: 0.35rem 0.6rem;
            border-radius: 6px;
            margin-right: 0.5rem;
            cursor: pointer;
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
        
        .welcome-card {
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(10px);
            border-radius: 12px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow);
            border: 1px solid rgba(255,255,255,0.2);
        }
        
            .reminder-card {
                background: rgba(255,255,255,0.06);
                border-radius: 12px;
                padding: 1rem 1.25rem;
                margin-bottom: 1.25rem;
                border: 1px solid rgba(255,255,255,0.08);
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 1rem;
            }
        
            .reminder-left { flex: 1 1 auto; }
            .reminder-title { font-size: 1.05rem; font-weight: 700; margin: 0 0 0.25rem 0; }
            .reminder-desc { margin: 0; color: rgba(255,255,255,0.8); }
        
            .reminder-meta { text-align: right; }
            .reminder-count { display: inline-block; background: var(--yellow); color: #000; padding: 0.25rem 0.6rem; border-radius: 999px; font-weight: 700; }
        
        .welcome-title {
            font-size: 1.5rem;
            font-weight: 600;
            margin: 0 0 0.5rem 0;
            color: var(--white);
        }
        
        .welcome-text {
            color: rgba(255,255,255,0.8);
            margin: 0;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(10px);
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: var(--shadow);
            border: 1px solid rgba(255,255,255,0.2);
            transition: transform 0.2s;
        }
        
        .stat-card:hover {
            transform: translateY(-2px);
        }
        
        .stat-card.success { border-left: 4px solid var(--green); }
        .stat-card.warning { border-left: 4px solid var(--yellow); }
        .stat-card.info { border-left: 4px solid var(--blue-light); }
        
        .stat-title {
            font-size: 0.9rem;
            color: rgba(255,255,255,0.8);
            margin: 0 0 0.5rem 0;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--white);
            margin: 0;
        }
        
        .actions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
        }
        
        .action-card {
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(10px);
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: var(--shadow);
            transition: transform 0.2s, box-shadow 0.2s;
            border: 1px solid rgba(255,255,255,0.2);
        }
        
        .action-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }
        
        .action-card.success { border-left: 4px solid var(--green); }
        .action-card.warning { border-left: 4px solid var(--yellow); }
        .action-card.info { border-left: 4px solid var(--blue-light); }
        
        .action-title {
            font-size: 1.1rem;
            font-weight: 600;
            margin: 0 0 0.5rem 0;
            color: var(--white);
        }
        
        .action-description {
            color: rgba(255,255,255,0.8);
            margin: 0 0 1rem 0;
            font-size: 0.9rem;
        }
        
        .action-btn {
            background: var(--blue);
            color: var(--white);
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 500;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: background 0.2s;
        }
        
        .action-btn:hover {
            background: var(--blue-dark);
        }
        
        .action-btn.success {
            background: var(--green);
        }
        
        .action-btn.success:hover {
            background: #157347;
        }
        
        .action-btn.warning {
            background: var(--yellow);
            color: var(--gray-800);
        }
        
        .action-btn.warning:hover {
            background: #e0a800;
        }
        
        .action-btn.info {
            background: var(--blue-light);
        }
        
        .action-btn.info:hover {
            background: #2563eb;
        }
        
        .operator-panel {
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(10px);
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow);
            border: 1px solid rgba(255,255,255,0.2);
        }
        
        .operator-panel h3 {
            color: var(--white);
            margin: 0 0 1rem 0;
            font-size: 1.2rem;
        }
        
        .quick-actions {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }
        
        .recent-activity {
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(10px);
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow);
            border: 1px solid rgba(255,255,255,0.2);
        }
        
        .recent-activity h3 {
            color: var(--white);
            margin: 0 0 1rem 0;
            font-size: 1.2rem;
        }
        
        .activity-item {
            padding: 0.75rem 0;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .activity-item:last-child {
            border-bottom: none;
        }
        
        .activity-text {
            color: rgba(255,255,255,0.8);
            font-size: 0.9rem;
        }
        
        .activity-time {
            color: rgba(255,255,255,0.6);
            font-size: 0.8rem;
        }
        
        .table-container {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: var(--shadow);
        }

        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        th {
            background-color: rgba(255,255,255,0.1);
            color: rgba(255,255,255,0.8);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        tr:last-child td {
            border-bottom: none;
        }

        tr:hover {
            background-color: rgba(255,255,255,0.05);
        }

        .badge {
            display: inline-block;
            padding: 0.35rem 0.6rem;
            border-radius: 999px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        .badge.success { background: rgba(25, 135, 84, 0.2); color: #86efac; border: 1px solid rgba(25, 135, 84, 0.3); }
        .badge.warning { background: rgba(255, 193, 7, 0.2); color: #fde68a; border: 1px solid rgba(255, 193, 7, 0.3); }
        .badge.danger { background: rgba(220, 53, 69, 0.2); color: #fca5a5; border: 1px solid rgba(220, 53, 69, 0.3); }
        
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                transition: transform 0.3s ease;
            }
            
            .sidebar.open {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .topbar {
                padding: 1rem;
            }
            
            .content {
                padding: 1rem;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .actions-grid {
                grid-template-columns: 1fr;
            }
            
            .quick-actions {
                flex-direction: column;
            }
            
            .user-info {
                flex-direction: column;
                gap: 0.5rem;
            }

            .table-container {
                overflow-x: auto;
            }

            /* Keep table layout but allow horizontal scroll on small screens */
            table {
                width: 100%;
                min-width: 760px; /* allow horizontal scroll when needed */
            }

            th, td {
                padding: 8px 10px;
                font-size: 0.95rem;
                text-align: left;
            }

            /* Slightly reduce header styles on small screens */
            th {
                font-size: 0.85rem;
            }

            /* Show mobile topbar buttons */
            .mobile-btn {
                display: inline-block;
            }

            /* stacked view when user enables it (adds accessibility for very narrow screens) */
            .table-container.mobile-stacked table {
                display: block;
                width: 100%;
                min-width: 0;
            }

            .table-container.mobile-stacked thead,
            .table-container.mobile-stacked tbody,
            .table-container.mobile-stacked tr {
                display: block;
            }

            .table-container.mobile-stacked th,
            .table-container.mobile-stacked td {
                display: block;
                width: 100%;
                text-align: right;
                padding-left: 50%;
                position: relative;
            }

            .table-container.mobile-stacked th:before,
            .table-container.mobile-stacked td:before {
                content: attr(data-label);
                position: absolute;
                left: 0;
                width: 50%;
                padding-left: 15px;
                font-weight: bold;
                text-align: left;
                color: rgba(255,255,255,0.8);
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
                <span class="operator-badge">OPERATOR</span>
            </div>
        </div>
        <nav class="sidebar-nav">
            <a href="dashboard_operator.php" class="nav-item<?php echo isActive('dashboard_operator.php'); ?>">
                <span class="nav-icon">🏠</span>
                Dashboard
            </a>
            <a href="input_achievement.php" class="nav-item<?php echo isActive('input_achievement.php'); ?>">
                <span class="nav-icon">⭐</span>
                Input Achievement
            </a>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="topbar">
            <div class="topbar-left">
                <button id="mobileSidebarToggle" class="mobile-btn" aria-label="Toggle sidebar">☰</button>
            </div>

            <div class="topbar-center">
                <h2 class="topbar-title">Dashboard Operator</h2>
            </div>

            <div class="topbar-right user-info">
                <div class="user-details">
                    <p class="user-name"><?php echo htmlspecialchars($userName); ?></p>
                    <p class="user-role">Operator (NIK: <?php echo htmlspecialchars($userNik); ?>)</p>
                </div>
                <a href="logout.php" class="logout-btn">Keluar</a>
            </div>
        </div>

        <div class="content">
            <div class="welcome-card">
                <h2 class="welcome-title">Selamat Datang, <?php echo htmlspecialchars($userName); ?>!</h2>
                <p class="welcome-text">
                    Anda login sebagai <strong>Operator</strong>. 
                    Gunakan menu di bawah untuk mengelola data Achievement.
                </p>
            </div>

            <!-- Reminder: pending WO today -->
            <div class="reminder-card">
                <div class="reminder-left">
                    <p class="reminder-title">Ingat: Input Achievement</p>
                    <?php if (empty($pendingWOs)): ?>
                        <p class="reminder-desc">Tidak ada W.O. yang menunggu input hari ini.</p>
                    <?php else: ?>
                        <p class="reminder-desc">Anda memiliki beberapa W.O. hari ini yang belum diinput. Mohon pastikan untuk memasukkan hasil produksi.</p>
                    <?php endif; ?>
                </div>
                <div class="reminder-meta">
                    <?php $cnt = count($pendingWOs); ?>
                    <div style="margin-bottom:0.5rem;"><span class="reminder-count"><?php echo $cnt; ?></span></div>
                </div>
            </div>

            <div class="recent-activity">
                <h3>Achievement Anda</h3>
                <?php if (empty($operatorAchievements)): ?>
                    <p style="color: rgba(255,255,255,0.8);">Belum ada achievement yang diinput.</p>
                <?php else: ?>
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>No. Mesin</th>
                                    <th>Nama Barang (WO)</th>
                                    <th>Banyak Barang (WO)</th>
                                    <th>Waktu Produksi (WO)</th>
                                    <th>Maksimal NG (WO)</th>
                                    <th>Nilai Kinerja</th>
                                    <th>Part Sempurna</th>
                                    <th>NG</th>
                                    <th>WO Selesai</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($operatorAchievements as $achievement): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($achievement['no_mesin']); ?></td>
                                    <td><?php echo htmlspecialchars($achievement['nama_barang']); ?></td>
                                    <td><?php echo htmlspecialchars($achievement['banyak_barang']); ?></td>
                                    <td><?php echo htmlspecialchars($achievement['wo_waktu_produksi']); ?></td>
                                    <td><?php echo htmlspecialchars($achievement['maksimal_ng']); ?></td>
                                    <td>
                                        <?php 
                                            $nilai = hitungNilaiKinerja($achievement['ng'], $achievement['maksimal_ng']);
                                            $cls = $nilai === 'Sangat Baik' ? 'success' : ($nilai === 'Baik' ? 'warning' : 'danger');
                                        ?>
                                        <span class="badge <?php echo $cls; ?>"><?php echo $nilai; ?></span>
                                    </td>
                                    <td><?php echo htmlspecialchars($achievement['part_sempurna']); ?></td>
                                    <td><?php echo htmlspecialchars($achievement['ng']); ?></td>
                                    <td><?php echo htmlspecialchars($achievement['wo_selesai']); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>


    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Animasi untuk stat cards
            const statCards = document.querySelectorAll('.stat-card');
            statCards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                setTimeout(() => {
                    card.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 100);
            });

            // Mobile sidebar toggle
            const sidebar = document.querySelector('.sidebar');
            const mainContent = document.querySelector('.main-content');
            
            // Add mobile responsiveness
            if (window.innerWidth <= 768) {
                sidebar.style.transform = 'translateX(-100%)';
                mainContent.style.marginLeft = '0';
            }

            // Sidebar toggle button (mobile)
            const mobileSidebarToggle = document.getElementById('mobileSidebarToggle');
            if (mobileSidebarToggle) {
                mobileSidebarToggle.addEventListener('click', function() {
                    sidebar.classList.toggle('open');
                    if (sidebar.classList.contains('open')) {
                        sidebar.style.transform = 'translateX(0)';
                    } else {
                        sidebar.style.transform = 'translateX(-100%)';
                    }
                });
            }

            // (Removed table stacked toggle and related handlers)
        });
    </script>
</body>
</html>