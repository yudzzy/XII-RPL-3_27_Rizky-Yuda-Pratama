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

// Placeholder untuk logika PHP terkait W.O.
$woMessage = '';
$woMessageType = '';

// Fetch mesin data for the dropdown
$mesinList = [];
$resultMesin = $mysqli->query("SELECT id_mesin, no_mesin FROM mesin ORDER BY no_mesin ASC");
if ($resultMesin) {
    while ($row = $resultMesin->fetch_assoc()) {
        $mesinList[] = $row;
    }
    $resultMesin->close();
}

// Proses Tambah/Edit W.O.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    $nama_barang = trim($_POST['nama_barang'] ?? '');
    $banyak_barang = (int)($_POST['banyak_barang'] ?? 0);
    $waktu_produksi = trim($_POST['waktu_produksi'] ?? '');
    $maksimal_ng = (int)($_POST['maksimal_ng'] ?? 0);
    $id_mesin = (int)($_POST['id_mesin'] ?? 0);
    $tanggal_wo = trim($_POST['tanggal_wo'] ?? ''); // Tambahkan ini

    if ($action === 'add_wo') {
        if ($nama_barang && $banyak_barang > 0 && $waktu_produksi && $maksimal_ng >= 0 && $id_mesin > 0 && $tanggal_wo) { // Tambahkan $tanggal_wo
            $stmt = $mysqli->prepare('INSERT INTO w_o (nama_barang, banyak_barang, waktu_produksi, maksimal_ng, id_mesin, tanggal_wo) VALUES (?, ?, ?, ?, ?, ?)'); // Tambahkan tanggal_wo
            $stmt->bind_param('sisiis', $nama_barang, $banyak_barang, $waktu_produksi, $maksimal_ng, $id_mesin, $tanggal_wo); // Tambahkan 's' untuk string tanggal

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
    } elseif ($action === 'edit_wo') {
        $id_wo = (int)($_POST['id_wo'] ?? 0);
        if ($id_wo > 0 && $nama_barang && $banyak_barang > 0 && $waktu_produksi && $maksimal_ng >= 0 && $id_mesin > 0 && $tanggal_wo) { // Tambahkan $tanggal_wo
            $stmt = $mysqli->prepare('UPDATE w_o SET nama_barang = ?, banyak_barang = ?, waktu_produksi = ?, maksimal_ng = ?, id_mesin = ?, tanggal_wo = ? WHERE id_wo = ?'); // Tambahkan tanggal_wo = ?
            $stmt->bind_param('sisiisi', $nama_barang, $banyak_barang, $waktu_produksi, $maksimal_ng, $id_mesin, $tanggal_wo, $id_wo); // Tambahkan 's' untuk string tanggal

            if ($stmt->execute()) {
                $woMessage = 'Work Order berhasil diupdate!';
                $woMessageType = 'success';
            } else {
                $woMessage = 'Gagal mengupdate Work Order: ' . htmlspecialchars($stmt->error);
                $woMessageType = 'error';
            }
            $stmt->close();
        } else {
            $woMessage = 'Data Work Order tidak lengkap atau tidak valid untuk diupdate!';
            $woMessageType = 'error';
        }
    } elseif ($action === 'delete_wo') {
        $id_wo = (int)($_POST['id_wo'] ?? 0);
        if ($id_wo > 0) {
            $stmt = $mysqli->prepare('DELETE FROM w_o WHERE id_wo = ?');
            $stmt->bind_param('i', $id_wo);

            if ($stmt->execute()) {
                $woMessage = 'Work Order berhasil dihapus!';
                $woMessageType = 'success';
            } else {
                $woMessage = 'Gagal menghapus Work Order: ' . htmlspecialchars($stmt->error);
                $woMessageType = 'error';
            }
            $stmt->close();
        } else {
            $woMessage = 'ID Work Order tidak valid untuk dihapus!';
            $woMessageType = 'error';
        }
    }
}

// Ambil semua data W.O. untuk ditampilkan
$workOrders = [];
$result = $mysqli->query("SELECT wo.id_wo, wo.nama_barang, wo.banyak_barang, wo.waktu_produksi, wo.maksimal_ng, wo.id_mesin, wo.tanggal_wo, m.no_mesin FROM w_o wo JOIN mesin m ON wo.id_mesin = m.id_mesin ORDER BY wo.id_wo DESC");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $workOrders[] = $row;
    }
    $result->close();
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Work Order - Achievement System</title>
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
        }
        
        .page-title {
            font-size: 2rem;
            font-weight: 700;
            margin: 0;
            color: var(--white);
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
        
        .btn-danger {
            background: var(--red);
        }
        
        .btn-danger:hover {
            background: #b02a37;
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
        
        .table-container {
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(10px);
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: var(--shadow);
            border: 1px solid rgba(255,255,255,0.2);
            overflow-x: auto;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            color: var(--white);
        }
        
        th, td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        th {
            background: rgba(255,255,255,0.1);
            font-weight: 600;
            color: var(--white);
        }
        
        tr:hover {
            background: rgba(255,255,255,0.05);
        }
        
        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }
   
        .btn-sm {
            padding: 0.5rem 1rem;
            font-size: 0.875rem;
        }
        
        /* Style untuk modal */
        .modal {
            display: none; /* Hidden by default */
            position: fixed; /* Stay in place */
            z-index: 2000; /* Sit on top */
            left: 0;
            top: 0;
            width: 100%; /* Full width */
            height: 100%; /* Full height */
            overflow: auto; /* Enable scroll if needed */
            background-color: rgba(0,0,0,0.5); /* Black w/ opacity */
            backdrop-filter: blur(5px);
        }
        
        .modal-content {
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(10px);
            margin: 5% auto; /* 15% from the top and centered */
            padding: 2rem;
            border-radius: 12px;
            width: 90%; /* Could be more or less, depending on screen size */
            max-width: 500px;
            border: 1px solid rgba(255,255,255,0.2);
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }
        
        .modal-title {
            font-size: 1.5rem;
            font-weight: 600;
            margin: 0;
            color: var(--white);
        }
        
        .close {
            color: rgba(255,255,255,0.8);
            font-size: 2rem;
            font-weight: bold;
            cursor: pointer;
        }
        
        .close:hover {
            color: var(--white);
        }
        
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
            border-color: var(--green);
            box-shadow: 0 0 0 3px rgba(25, 135, 84, 0.1);
        }
        
        .form-control::placeholder {
            color: rgba(255,255,255,0.6);
        }

        /* Perbaiki dropdown putih pada modal */
        select.form-control {
            background: rgba(255,255,255,0.1);
            color: var(--white);
        }
        select.form-control:focus {
            background: rgba(255,255,255,0.12);
            color: var(--white);
        }
        select.form-control option {
            background-color: #1e3a8a;
            color: #ffffff;
        }
        
        .modal-footer {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
            margin-top: 1.5rem;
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
            
            .action-buttons {
                flex-direction: column;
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
            <a href="kelola_wo.php" class="nav-item<?php echo isActive('kelola_wo.php'); ?> active">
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
            <h2 style="margin: 0; color: white;">Kelola Work Order</h2>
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
                <h1 class="page-title">Kelola Work Order</h1>
                <button class="btn" onclick="openWoModal('add')">Tambah Work Order</button>
            </div>

            <?php if ($woMessage): ?>
                <div class="alert alert-<?php echo $woMessageType; ?>">
                    <?php echo htmlspecialchars($woMessage); ?>
                </div>
            <?php endif; ?>

            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>ID WO</th>
                            <th>No. Mesin</th>
                            <th>Nama Barang</th>
                            <th>Banyak Barang</th>
                            <th>Waktu Produksi</th>
                            <th>Tanggal WO</th> <!-- Tambahkan baris ini -->
                            <th>Maksimal NG</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($workOrders)): ?>
                            <tr>
                                <td colspan="7" style="text-align: center;">Tidak ada Work Order yang tersedia.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($workOrders as $wo): ?>
                            <tr>
                                <td><?php echo $wo['id_wo']; ?></td>
                                <td><?php echo htmlspecialchars($wo['no_mesin']); ?></td>
                                <td><?php echo htmlspecialchars($wo['nama_barang']); ?></td>
                                <td><?php echo $wo['banyak_barang']; ?></td>
                                <td><?php echo $wo['waktu_produksi']; ?></td>
                                <td><?php echo htmlspecialchars($wo['tanggal_wo']); ?></td> <!-- Tambahkan baris ini -->
                                <td><?php echo $wo['maksimal_ng']; ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn btn-secondary btn-sm" onclick="editWo(<?php echo $wo['id_wo']; ?>, '<?php echo htmlspecialchars($wo['nama_barang']); ?>', '<?php echo $wo['banyak_barang']; ?>', '<?php echo $wo['waktu_produksi']; ?>', '<?php echo htmlspecialchars($wo['tanggal_wo']); ?>', '<?php echo $wo['maksimal_ng']; ?>', '<?php echo $wo['id_mesin']; ?>')">
                                            Edit
                                        </button>
                                        <button class="btn btn-danger btn-sm" onclick="deleteWo(<?php echo $wo['id_wo']; ?>, '<?php echo htmlspecialchars($wo['nama_barang']); ?>')">
                                            Hapus
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal Add/Edit Work Order -->
    <div id="woModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title" id="woModalTitle">Tambah Work Order</h2>
                <span class="close" onclick="closeWoModal()">&times;</span>
            </div>
            <form id="woForm" method="POST" action="">
                <input type="hidden" name="action" id="woFormAction" value="add_wo">
                <input type="hidden" name="id_wo" id="woId" value="">
                
                <div class="form-group">
                    <label class="form-label" for="wo_id_mesin">No. Mesin</label>
                    <select class="form-control" id="wo_id_mesin" name="id_mesin" required>
                        <option value="">Pilih No. Mesin</option>
                        <?php foreach ($mesinList as $mesin): ?>
                            <option value="<?php echo $mesin['id_mesin']; ?>"><?php echo htmlspecialchars($mesin['no_mesin']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="nama_barang">Nama Barang</label>
                    <input type="text" class="form-control" id="wo_nama_barang" name="nama_barang" placeholder="Masukkan Nama Barang" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="banyak_barang">Banyak Barang</label>
                    <input type="number" class="form-control" id="wo_banyak_barang" name="banyak_barang" placeholder="Masukkan Jumlah Barang" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="wo_tanggal_wo">Tanggal WO</label>
                    <input type="date" class="form-control" id="wo_tanggal_wo" name="tanggal_wo" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="waktu_produksi">Waktu Produksi (HH:MM:SS)</label>
                    <input type="text" class="form-control" id="wo_waktu_produksi" name="waktu_produksi" placeholder="HH:MM:SS" pattern="^([0-1]?[0-9]|2[0-3]):[0-5][0-9]:[0-5][0-9]$" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="maksimal_ng">Maksimal NG</label>
                    <input type="number" class="form-control" id="wo_maksimal_ng" name="maksimal_ng" placeholder="Masukkan Maksimal NG" required>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeWoModal()">Batal</button>
                    <button type="submit" class="btn">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Delete Confirmation -->
    <div id="deleteWoModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title">Konfirmasi Hapus</h2>
                <span class="close" onclick="closeDeleteWoModal()">&times;</span>
            </div>
            <div style="margin-bottom: 1.5rem;">
                <p style="color: rgba(255,255,255,0.8);">Apakah Anda yakin ingin menghapus Work Order <strong id="deleteWoNamaBarang"></strong>?</p>
            </div>
            <form id="deleteWoForm" method="POST" action="">
                <input type="hidden" name="action" value="delete_wo">
                <input type="hidden" name="id_wo" id="deleteWoId" value="">
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeDeleteWoModal()">Batal</button>
                    <button type="submit" class="btn btn-danger">Hapus</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openWoModal(action) {
            const modal = document.getElementById('woModal');
            const modalTitle = document.getElementById('woModalTitle');
            const formAction = document.getElementById('woFormAction');
            const form = document.getElementById('woForm');
            
            if (action === 'add') {
                modalTitle.textContent = 'Tambah Work Order';
                formAction.value = 'add_wo';
                form.reset();
                document.getElementById('woId').value = '';
                document.getElementById('wo_id_mesin').value = ''; // Reset No. Mesin
                document.getElementById('wo_nama_barang').required = true;
                document.getElementById('wo_banyak_barang').required = true;
                document.getElementById('wo_tanggal_wo').required = true; // Tambahkan ini
                document.getElementById('wo_waktu_produksi').required = true;
                document.getElementById('wo_maksimal_ng').required = true;
            }
            
            modal.style.display = 'block';
        }
        
        function editWo(id_wo, nama_barang, banyak_barang, waktu_produksi, tanggal_wo, maksimal_ng, id_mesin) { // Perbarui tanda tangan fungsi
            const modal = document.getElementById('woModal');
            const modalTitle = document.getElementById('woModalTitle');
            const formAction = document.getElementById('woFormAction');
            const woId = document.getElementById('woId');
            const namaBarangField = document.getElementById('wo_nama_barang');
            const banyakBarangField = document.getElementById('wo_banyak_barang');
            const waktuProduksiField = document.getElementById('wo_waktu_produksi');
            const maksimalNgField = document.getElementById('wo_maksimal_ng');
            const idMesinField = document.getElementById('wo_id_mesin'); // Get the No. Mesin field
            const tanggalWoField = document.getElementById('wo_tanggal_wo'); // Tambahkan ini
            
            modalTitle.textContent = 'Edit Work Order';
            formAction.value = 'edit_wo';
            woId.value = id_wo;
            namaBarangField.value = nama_barang;
            banyakBarangField.value = banyak_barang;
            waktuProduksiField.value = waktu_produksi;
            tanggalWoField.value = tanggal_wo; // Tambahkan ini
            maksimalNgField.value = maksimal_ng;
            idMesinField.value = id_mesin; // Set the No. Mesin value
            
            namaBarangField.required = true;
            banyakBarangField.required = true;
            waktuProduksiField.required = true;
            maksimalNgField.required = true;
            idMesinField.required = true; // Make No. Mesin required for edit
            tanggalWoField.required = true; // Tambahkan ini

            modal.style.display = 'block';
        }
        
        function closeWoModal() {
            document.getElementById('woModal').style.display = 'none';
        }
        
        function deleteWo(id_wo, nama_barang) {
            document.getElementById('deleteWoId').value = id_wo;
            document.getElementById('deleteWoNamaBarang').textContent = nama_barang;
            document.getElementById('deleteWoModal').style.display = 'block';
        }
        
        function closeDeleteWoModal() {
            document.getElementById('deleteWoModal').style.display = 'none';
        }
        
        window.onclick = function(event) {
            const woModal = document.getElementById('woModal');
            const deleteWoModal = document.getElementById('deleteWoModal');
            
            if (event.target === woModal) {
                closeWoModal();
            }
            if (event.target === deleteWoModal) {
                closeDeleteWoModal();
            }
        }
    </script>
</body>
</html>
