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

// Ambil data statistik aktual
$totalUsers = 0;
$totalAdmins = 0;
$totalOperators = 0;

// Total User
$result = $mysqli->query("SELECT COUNT(*) as count FROM user");
if ($result) {
    $totalUsers = $result->fetch_assoc()['count'];
    $result->close();
}

// Admin Aktif (role 'admin' atau 'adr')
$result = $mysqli->query("SELECT COUNT(*) as count FROM user WHERE role = 'admin' OR role = 'adr'");
if ($result) {
    $totalAdmins = $result->fetch_assoc()['count'];
    $result->close();
}

// Operator Aktif (role 'operator' atau 'ope')
$result = $mysqli->query("SELECT COUNT(*) as count FROM user WHERE role = 'operator' OR role = 'ope'");
if ($result) {
    $totalOperators = $result->fetch_assoc()['count'];
    $result->close();
}

// Proses input W.O. jika form disubmit
$woMessage = '';
$woMessageType = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_wo') {
    $nama_barang = trim($_POST['nama_barang']);
    $banyak_barang = (int)$_POST['banyak_barang'];
    $waktu_produksi = trim($_POST['waktu_produksi']);
    $maksimal_ng = (int)$_POST['maksimal_ng'];

    if ($nama_barang && $banyak_barang > 0 && $waktu_produksi && $maksimal_ng >= 0) {
        $stmt = $mysqli->prepare('INSERT INTO w_o (nama_barang, banyak_barang, waktu_produksi, maksimal_ng) VALUES (?, ?, ?, ?)');
        $stmt->bind_param('sisi', $nama_barang, $banyak_barang, $waktu_produksi, $maksimal_ng);

        if ($stmt->execute()) {
            $woMessage = 'Work Order berhasil ditambahkan!';
            $woMessageType = 'success';
        } else {
            $woMessage = 'Gagal menambahkan Work Order: ' . htmlspecialchars($stmt->error);
            $woMessageType = 'error';
        }
        $stmt->close();
    } else {
        $woMessage = 'Semua field Work Order harus diisi dengan benar!';
        $woMessageType = 'error';
    }
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Achievement System</title>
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
        
        .welcome-card {
            background: var(--white);
            border-radius: 12px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow);
            border-left: 4px solid var(--green);
        }
        
        .welcome-title {
            font-size: 1.5rem;
            font-weight: 600;
            margin: 0 0 0.5rem 0;
            color: var(--green);
        }
        
        .welcome-text {
            color: var(--gray-600);
            margin: 0;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: var(--white);
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: var(--shadow);
            border-top: 4px solid var(--green);
            transition: transform 0.2s;
        }
        
        .stat-card:hover {
            transform: translateY(-2px);
        }
        
        .stat-title {
            font-size: 0.9rem;
            color: var(--gray-600);
            margin: 0 0 0.5rem 0;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--green);
            margin: 0;
        }
        
        .actions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
        }
        
        .action-card {
            background: var(--white);
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: var(--shadow);
            transition: transform 0.2s, box-shadow 0.2s;
            border-left: 4px solid var(--green);
        }
        
        .action-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }
        
        .action-title {
            font-size: 1.1rem;
            font-weight: 600;
            margin: 0 0 0.5rem 0;
            color: var(--green);
        }
        
        .action-description {
            color: var(--gray-600);
            margin: 0 0 1rem 0;
            font-size: 0.9rem;
        }
        
        .action-btn {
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
        }
        
        .action-btn:hover {
            background: var(--green-dark);
        }
        
        .action-btn.secondary {
            background: var(--blue);
        }
        
        .action-btn.secondary:hover {
            background: #0b5ed7;
        }
        
        .action-btn.danger {
            background: var(--red);
        }
        
        .action-btn.danger:hover {
            background: #b02a37;
        }
        
        .admin-panel {
            background: var(--white);
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow);
            border-left: 4px solid var(--green);
        }
        
        .admin-panel h3 {
            color: var(--green);
            margin: 0 0 1rem 0;
            font-size: 1.2rem;
        }
        
        .quick-actions {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }
        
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
            <h2 style="margin: 0; color: white;">Dashboard Admin</h2>
            <div class="user-info">
                <div class="user-details">
                    <p class="user-name"><?php echo htmlspecialchars($userName); ?></p>
                    <p class="user-role">Administrator (NIK: <?php echo htmlspecialchars($userNik); ?>)</p>
                </div>
                <a href="logout.php" class="logout-btn">Keluar</a>
            </div>
        </div>

        <div class="content">
        <div class="welcome-card">
            <h2 class="welcome-title">Selamat Datang, <?php echo htmlspecialchars($userName); ?>!</h2>
            <p class="welcome-text">
                Anda login sebagai <strong>Administrator</strong>. 
                Gunakan panel admin di bawah untuk mengelola sistem Achievement.
            </p>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <h3 class="stat-title">Total User</h3>
                <p class="stat-value"><?php echo htmlspecialchars($totalUsers); ?></p>
            </div>
            
            <div class="stat-card">
                <h3 class="stat-title">Admin Aktif</h3>
                <p class="stat-value"><?php echo htmlspecialchars($totalAdmins); ?></p>
            </div>
            
            <div class="stat-card">
                <h3 class="stat-title">Operator Aktif</h3>
                <p class="stat-value"><?php echo htmlspecialchars($totalOperators); ?></p>
            </div>
        </div>

        </div>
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
        });
    </script>
</body>
</html>
