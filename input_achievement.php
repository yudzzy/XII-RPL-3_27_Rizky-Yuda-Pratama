<?php
session_start();

function isActive($fileName) {
    return (basename($_SERVER['PHP_SELF']) == $fileName) ? ' active' : '';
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

$achievementMessage = '';
$achievementMessageType = '';

// Handle achievement submission (waktu_produksi dan tanggal_achievement di-generate otomatis server-side)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_achievement') {
    $id_mesin = (int)($_POST['id_mesin'] ?? 0);
    $id_wo = (int)($_POST['id_wo'] ?? 0);
    $part_sempurna = (int)($_POST['part_sempurna'] ?? 0);
    $ng = (int)($_POST['ng'] ?? 0);
    $id_user = $userId;

    if ($id_mesin > 0 && $id_wo > 0 && $part_sempurna >= 0 && $ng >= 0) {
        // Validasi: WO harus untuk HARI INI dan belum ada achievement sebelumnya
        $valid = false;
        $err = '';
        $stmtCheckWo = $mysqli->prepare('SELECT COUNT(*) AS c FROM w_o WHERE id_wo = ? AND tanggal_wo = CURDATE()');
        $stmtCheckWo->bind_param('i', $id_wo);
        $stmtCheckWo->execute();
        $resCheckWo = $stmtCheckWo->get_result();
        $woOk = ($resCheckWo && ($row = $resCheckWo->fetch_assoc()) && (int)$row['c'] > 0);
        $stmtCheckWo->close();

        if (!$woOk) {
            $err = 'WO tidak berlaku untuk hari ini.';
        } else {
            $stmtCheckAch = $mysqli->prepare('SELECT COUNT(*) AS c FROM achievement WHERE id_wo = ?');
            $stmtCheckAch->bind_param('i', $id_wo);
            $stmtCheckAch->execute();
            $resCheckAch = $stmtCheckAch->get_result();
            $achOk = ($resCheckAch && ($row2 = $resCheckAch->fetch_assoc()) && (int)$row2['c'] === 0);
            $stmtCheckAch->close();
            if (!$achOk) {
                $err = 'Achievement untuk WO ini sudah pernah diinput.';
            } else {
                $valid = true;
            }
        }

        if (!$valid) {
            $achievementMessage = $err ?: 'Validasi gagal.';
            $achievementMessageType = 'error';
        } else {
            // Ambil nama_part dari tabel w_o berdasarkan id_wo
            $nama_part = '';
            $stmtWo = $mysqli->prepare('SELECT nama_barang FROM w_o WHERE id_wo = ? LIMIT 1');
            $stmtWo->bind_param('i', $id_wo);
            $stmtWo->execute();
            $resultWo = $stmtWo->get_result();
            if ($rowWo = $resultWo->fetch_assoc()) {
                $nama_part = $rowWo['nama_barang'] ?? '';
            }
            $stmtWo->close();

            if ($nama_part === '') {
                $achievementMessage = 'Gagal menambahkan Achievement: nama part tidak ditemukan untuk WO terpilih.';
                $achievementMessageType = 'error';
            } else {
                // INSERT dengan NOW() untuk wo_selesai (otomatis mengisi waktu saat ini)
                $stmt = $mysqli->prepare('INSERT INTO achievement (id_wo, id_user, nama_part, part_sempurna, ng, wo_selesai, id_mesin) VALUES (?, ?, ?, ?, ?, NOW(), ?)');
                $stmt->bind_param('iisiii', $id_wo, $id_user, $nama_part, $part_sempurna, $ng, $id_mesin);

                if ($stmt->execute()) {
                    $achievementMessage = 'Achievement berhasil ditambahkan!';
                    $achievementMessageType = 'success';
                } else {
                    $achievementMessage = 'Gagal menambahkan Achievement: ' . htmlspecialchars($stmt->error);
                    $achievementMessageType = 'error';
                }
                $stmt->close();
            }
        }
    } else {
        $achievementMessage = 'Semua kolom Achievement harus diisi dengan benar!';
        $achievementMessageType = 'error';
    }
}

// Fetch mesin data for the dropdown - hanya mesin yang punya WO hari ini
$mesinList = [];
$resultMesin = $mysqli->query("SELECT DISTINCT m.id_mesin, m.no_mesin FROM mesin m JOIN w_o w ON m.id_mesin = w.id_mesin WHERE w.tanggal_wo = CURDATE() ORDER BY m.no_mesin ASC");
if ($resultMesin) {
    while ($row = $resultMesin->fetch_assoc()) {
        $mesinList[] = $row;
    }
    $resultMesin->close();
}

// Ambil daftar W.O. aktif untuk hari ini
$activeWOs = [];
$stmtW = $mysqli->prepare('SELECT w.id_wo, w.nama_barang, w.banyak_barang, w.waktu_produksi, w.maksimal_ng, m.no_mesin, w.tanggal_wo FROM w_o w JOIN mesin m ON w.id_mesin = m.id_mesin WHERE w.tanggal_wo = CURDATE() ORDER BY m.no_mesin ASC, w.id_wo ASC');
if ($stmtW) {
    $stmtW->execute();
    $resW = $stmtW->get_result();
    if ($resW) {
        while ($r = $resW->fetch_assoc()) {
            $activeWOs[] = $r;
        }
        $resW->close();
    }
    $stmtW->close();
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Input Achievement - Achievement System</title>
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
        
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }
        
        .page-title {
            font-size: 2rem;
            font-weight: 700;
            margin: 0;
            color: var(--white);
        }
        
        .form-container {
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(10px);
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: var(--shadow);
            border: 1px solid rgba(255,255,255,0.2);
            max-width: 700px;
            margin: 0 auto;
        }

        /* WO list (active today) */
        .wo-list-container {
            background: rgba(255,255,255,0.06);
            border-radius: 12px;
            padding: 1rem;
            margin-bottom: 1rem;
            border: 1px solid rgba(255,255,255,0.08);
            max-width: 980px;
            margin-left: auto;
            margin-right: auto;
        }

        .wo-table {
            width: 100%;
            border-collapse: collapse;
            color: var(--white);
            font-size: 0.95rem;
        }

        .wo-table th, .wo-table td {
            padding: 0.5rem 0.75rem;
            border-bottom: 1px solid rgba(255,255,255,0.05);
            text-align: left;
        }

        .wo-table th {
            color: rgba(255,255,255,0.9);
            font-weight: 600;
            font-size: 0.9rem;
        }

        /* Modal styles for input form */
        .modal {
            display: none;
            position: fixed;
            z-index: 2000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            backdrop-filter: blur(4px);
        }

        .modal-content {
            background: rgba(255,255,255,0.08);
            backdrop-filter: blur(8px);
            margin: 5% auto;
            padding: 1.5rem;
            border-radius: 12px;
            width: 95%;
            max-width: 720px;
            border: 1px solid rgba(255,255,255,0.12);
        }

        .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; }
        .modal-title { font-size: 1.25rem; margin: 0; color: var(--white); }
        .modal-close { cursor: pointer; background: transparent; border: none; color: rgba(255,255,255,0.9); font-size: 1.4rem; }

        .form-group {
            margin-bottom: 1rem;
        }
        
        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--white);
        }
        
        .form-control {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid rgba(255,255,255,0.3);
            border-radius: 8px;
            background: rgba(255,255,255,0.1);
            color: var(--white);
            font-size: 1rem;
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--blue);
            box-shadow: 0 0 0 3px rgba(13, 110, 253, 0.1);
        }
        
        .form-control::placeholder {
            color: rgba(255,255,255,0.6);
        }

        /* Perbaiki dropdown select yang masih putih di beberapa browser */
        select.form-control {
            background: rgba(255,255,255,0.1);
            color: var(--white);
        }
        select.form-control:focus {
            background: rgba(255,255,255,0.12);
            color: var(--white);
        }
        select.form-control option {
            background-color: #1e3a8a; /* biru gelap sesuai tema */
            color: #ffffff;
        }

        .btn {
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
        
        .btn:hover {
            background: var(--blue-dark);
        }

        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            font-weight: 500;
        }
        
        .alert-success {
            background: rgba(25, 135, 84, 0.2);
            color: #86efac;
            border: 1px solid rgba(25, 135, 84, 0.3);
        }
        
        .alert-error {
            background: rgba(220, 53, 69, 0.2);
            color: #fca5a5;
            border: 1px solid rgba(220, 53, 69, 0.3);
        }

        .wo-details {
            background: rgba(255,255,255,0.05);
            border-radius: 8px;
            padding: 1rem;
            margin-top: 1rem;
            border: 1px solid rgba(255,255,255,0.1);
        }

        .wo-details p {
            margin: 0.5rem 0;
            color: rgba(255,255,255,0.8);
        }

        .wo-details strong {
            color: var(--white);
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
                gap: 1rem;
                align-items: flex-start;
            }

            /* show mobile buttons */
            .mobile-btn { display: inline-block; }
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
            <a href="input_achievement.php" class="nav-item<?php echo isActive('input_achievement.php'); ?> active">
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
                <h2 class="topbar-title">Input Achievement</h2>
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
            <div class="page-header">
                <h1 class="page-title">Input Achievement Operator</h1>
            </div>

            <?php if ($achievementMessage): ?>
                <div class="alert alert-<?php echo $achievementMessageType; ?>">
                    <?php echo htmlspecialchars($achievementMessage); ?>
                </div>
            <?php endif; ?>

            <!-- Button to open modal form -->
            <div style="max-width:980px; margin: 0 auto 1rem; text-align:left;">
                <button id="openAchievementBtn" class="btn">Input Achievement</button>
            </div>

            <!-- Active W.O. list -->
            <div class="wo-list-container">
                <h3 style="margin:0 0 0.75rem 0;">W.O. Aktif Hari Ini</h3>
                <?php if (empty($activeWOs)): ?>
                    <p style="color: rgba(255,255,255,0.8); margin:0;">Tidak ada Work Order untuk hari ini.</p>
                <?php else: ?>
                    <table class="wo-table">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Tanggal</th>
                                <th>No. Mesin</th>
                                <th>Nama Barang</th>
                                <th>Banyak</th>
                                <th>Waktu Produksi</th>
                                <th>Maks NG</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $i = 1; foreach ($activeWOs as $wo): ?>
                                <tr class="wo-row" data-id_wo="<?php echo (int)$wo['id_wo']; ?>" data-no_mesin="<?php echo htmlspecialchars($wo['no_mesin']); ?>" data-nama_barang="<?php echo htmlspecialchars($wo['nama_barang']); ?>" data-banyak="<?php echo (int)$wo['banyak_barang']; ?>" data-waktu_produksi="<?php echo htmlspecialchars($wo['waktu_produksi']); ?>" data-maksimal_ng="<?php echo (int)$wo['maksimal_ng']; ?>">
                                    <td><?php echo $i++; ?></td>
                                    <td><?php echo htmlspecialchars($wo['tanggal_wo']); ?></td>
                                    <td><?php echo htmlspecialchars($wo['no_mesin']); ?></td>
                                    <td><?php echo htmlspecialchars($wo['nama_barang']); ?></td>
                                    <td><?php echo (int)$wo['banyak_barang']; ?></td>
                                    <td><?php echo htmlspecialchars($wo['waktu_produksi']); ?></td>
                                    <td><?php echo (int)$wo['maksimal_ng']; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <p style="margin-top:0.75rem; color: rgba(255,255,255,0.8);">Klik baris W.O. untuk memilih dan membuka form input.</p>
                <?php endif; ?>
            </div>

            <!-- Modal: Input Achievement -->
            <div id="achievementModal" class="modal" aria-hidden="true">
                <div class="modal-content">
                    <div class="modal-header">
                        <h3 class="modal-title">Input Achievement</h3>
                        <button id="closeAchievementModal" class="modal-close" aria-label="Tutup">&times;</button>
                    </div>
                    <form id="achievementForm" method="POST" action="">
                        <input type="hidden" name="action" value="add_achievement">
                        <input type="hidden" name="id_wo" id="id_wo_hidden">

                        <div class="form-group">
                            <label class="form-label" for="no_mesin_select">No. Mesin</label>
                            <select class="form-control" id="no_mesin_select" name="id_mesin" required>
                                <option value="">Pilih No. Mesin</option>
                                <?php foreach ($mesinList as $mesin): ?>
                                    <option value="<?php echo $mesin['id_mesin']; ?>"><?php echo htmlspecialchars($mesin['no_mesin']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div id="wo_details_container" class="wo-details" style="display: none;">
                            <p>Work Order yang Terpilih:</p>
                            <p>Nama Barang: <strong id="wo_nama_barang"></strong></p>
                            <p>Banyak Barang: <strong id="wo_banyak_barang"></strong></p>
                            <p>Waktu Produksi: <strong id="wo_waktu_produksi"></strong></p>
                            <p>Maksimal NG: <strong id="wo_maksimal_ng"></strong></p>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="part_sempurna">Part Sempurna</label>
                            <input type="number" class="form-control" id="part_sempurna" name="part_sempurna" placeholder="Jumlah Part Sempurna" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="ng">NG (Not Good)</label>
                            <input type="number" class="form-control" id="ng" name="ng" placeholder="Jumlah NG" required>
                        </div>

                        <!-- waktu_produksi dan tanggal_achievement di-generate otomatis server-side -->

                        <div style="display:flex; gap:0.5rem; justify-content:flex-end; margin-top:1rem;">
                            <button type="button" id="cancelAchievementBtn" class="btn" style="background:transparent; border:1px solid rgba(255,255,255,0.12);">Batal</button>
                            <button type="submit" class="btn">Simpan Achievement</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const noMesinSelect = document.getElementById('no_mesin_select');
            const woDetailsContainer = document.getElementById('wo_details_container');
            const woNamaBarang = document.getElementById('wo_nama_barang');
            const woBanyakBarang = document.getElementById('wo_banyak_barang');
            const woWaktuProduksi = document.getElementById('wo_waktu_produksi');
            const woMaksimalNg = document.getElementById('wo_maksimal_ng');
            const idWoHidden = document.getElementById('id_wo_hidden');

            function fetchWoByMesin(id_mesin) {
                if (!id_mesin) {
                    woDetailsContainer.style.display = 'none';
                    idWoHidden.value = '';
                    return;
                }
                fetch('fetch_wo_by_mesin.php?id_mesin=' + id_mesin)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success && data.wo) {
                            woNamaBarang.textContent = data.wo.nama_barang;
                            woBanyakBarang.textContent = data.wo.banyak_barang;
                            woWaktuProduksi.textContent = data.wo.waktu_produksi;
                            woMaksimalNg.textContent = data.wo.maksimal_ng;
                            idWoHidden.value = data.wo.id_wo;
                            woDetailsContainer.style.display = 'block';
                        } else {
                            woDetailsContainer.style.display = 'none';
                            idWoHidden.value = '';
                            // no alert here to avoid popup when user opens modal
                        }
                    })
                    .catch(error => {
                        console.error('Kesalahan mengambil detail WO:', error);
                        woDetailsContainer.style.display = 'none';
                        idWoHidden.value = '';
                    });
            }

            if (noMesinSelect) {
                noMesinSelect.addEventListener('change', function() {
                    fetchWoByMesin(this.value);
                });
            }

            // Modal controls
            const openBtn = document.getElementById('openAchievementBtn');
            const modal = document.getElementById('achievementModal');
            const closeBtn = document.getElementById('closeAchievementModal');
            const cancelBtn = document.getElementById('cancelAchievementBtn');

            function openModal() {
                if (!modal) return;
                modal.style.display = 'block';
                modal.setAttribute('aria-hidden', 'false');
            }

            function closeModal() {
                if (!modal) return;
                modal.style.display = 'none';
                modal.setAttribute('aria-hidden', 'true');
            }

            if (openBtn) openBtn.addEventListener('click', openModal);
            if (closeBtn) closeBtn.addEventListener('click', closeModal);
            if (cancelBtn) cancelBtn.addEventListener('click', closeModal);
            window.addEventListener('click', function(e) {
                if (e.target === modal) closeModal();
            });

            // Click row on WO table to open modal and prefill fields
            document.querySelectorAll('.wo-row').forEach(row => {
                row.addEventListener('click', function() {
                    const id_wo = this.dataset.id_wo || '';
                    const no_mesin_text = this.dataset.no_mesin || '';
                    const nama = this.dataset.nama_barang || '';
                    const banyak = this.dataset.banyak || '';
                    const waktu = this.dataset.waktu_produksi || '';
                    const maks = this.dataset.maksimal_ng || '';

                    // Try to select mesin option by comparing displayed text
                    if (noMesinSelect) {
                        for (let i = 0; i < noMesinSelect.options.length; i++) {
                            const opt = noMesinSelect.options[i];
                            if (opt.text.trim() === no_mesin_text.trim()) {
                                noMesinSelect.selectedIndex = i;
                                break;
                            }
                        }
                        // trigger fetch to populate WO details if needed
                        fetchWoByMesin(noMesinSelect.value);
                    }

                    idWoHidden.value = id_wo;
                    woNamaBarang.textContent = nama;
                    woBanyakBarang.textContent = banyak;
                    woWaktuProduksi.textContent = waktu;
                    woMaksimalNg.textContent = maks;
                    woDetailsContainer.style.display = 'block';

                    openModal();
                });
            });

            // Mobile sidebar toggle
            const sidebar = document.querySelector('.sidebar');
            const mobileSidebarToggle = document.getElementById('mobileSidebarToggle');
            if (mobileSidebarToggle && sidebar) {
                mobileSidebarToggle.addEventListener('click', function() {
                    sidebar.classList.toggle('open');
                    if (sidebar.classList.contains('open')) {
                        sidebar.style.transform = 'translateX(0)';
                    } else {
                        sidebar.style.transform = 'translateX(-100%)';
                    }
                });
            }
        });
    </script>
</body>
</html>

