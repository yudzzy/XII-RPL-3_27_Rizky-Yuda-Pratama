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

$mesinMessage = '';
$mesinMessageType = '';

// Proses Tambah/Edit Mesin
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    $no_mesin = trim($_POST['no_mesin'] ?? '');
    $id_mesin = (int)($_POST['id_mesin'] ?? 0); // Tambahkan ini

    if ($action === 'add_mesin') {
        if ($id_mesin > 0 && $no_mesin) { // Perbarui kondisi validasi
            $stmt = $mysqli->prepare('INSERT INTO mesin (id_mesin, no_mesin) VALUES (?, ?)'); // Tambahkan id_mesin
            $stmt->bind_param('is', $id_mesin, $no_mesin); // Tambahkan 'i' untuk id_mesin

            if ($stmt->execute()) {
                $mesinMessage = 'No. Mesin berhasil ditambahkan!';
                $mesinMessageType = 'success';
            } else {
                $mesinMessage = 'Gagal menambahkan No. Mesin: ' . htmlspecialchars($stmt->error);
                $mesinMessageType = 'error';
            }
            $stmt->close();
        } else {
            $mesinMessage = 'No. Mesin harus diisi!';
            $mesinMessageType = 'error';
        }
    } elseif ($action === 'edit_mesin') {
        $id_mesin = (int)($_POST['id_mesin'] ?? 0);
        if ($id_mesin > 0 && $no_mesin) {
            $stmt = $mysqli->prepare('UPDATE mesin SET no_mesin = ? WHERE id_mesin = ?');
            $stmt->bind_param('si', $no_mesin, $id_mesin);

            if ($stmt->execute()) {
                $mesinMessage = 'No. Mesin berhasil diupdate!';
                $mesinMessageType = 'success';
            } else {
                $mesinMessage = 'Gagal mengupdate No. Mesin: ' . htmlspecialchars($stmt->error);
                $mesinMessageType = 'error';
            }
            $stmt->close();
        } else {
            $mesinMessage = 'Data No. Mesin tidak lengkap atau tidak valid untuk diupdate!';
            $mesinMessageType = 'error';
        }
    } elseif ($action === 'delete_mesin') {
        $id_mesin = (int)($_POST['id_mesin'] ?? 0);
        if ($id_mesin > 0) {
            $stmt = $mysqli->prepare('DELETE FROM mesin WHERE id_mesin = ?');
            $stmt->bind_param('i', $id_mesin);

            if ($stmt->execute()) {
                $mesinMessage = 'No. Mesin berhasil dihapus!';
                $mesinMessageType = 'success';
            } else {
                $mesinMessage = 'Gagal menghapus No. Mesin: ' . htmlspecialchars($stmt->error);
                $mesinMessageType = 'error';
            }
            $stmt->close();
        } else {
            $mesinMessage = 'ID No. Mesin tidak valid untuk dihapus!';
            $mesinMessageType = 'error';
        }
    }
}

// Ambil semua data Mesin untuk ditampilkan
$mesinList = [];
$result = $mysqli->query("SELECT id_mesin, no_mesin FROM mesin ORDER BY no_mesin ASC");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $mesinList[] = $row;
    }
    $result->close();
}

$mysqli->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Mesin - Achievement System</title>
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
            <h2 style="margin: 0; color: white;">Kelola Mesin</h2>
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
                <h1 class="page-title">Kelola Data Mesin</h1>
                <button class="btn" onclick="openMesinModal('add')">Tambah Mesin</button>
            </div>

            <?php if ($mesinMessage): ?>
                <div class="alert alert-<?php echo $mesinMessageType; ?>">
                    <?php echo htmlspecialchars($mesinMessage); ?>
                </div>
            <?php endif; ?>

            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>ID Mesin</th>
                            <th>No. Mesin</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($mesinList)): ?>
                            <tr>
                                <td colspan="3" style="text-align: center;">Tidak ada data mesin yang tersedia.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($mesinList as $mesin): ?>
                            <tr>
                                <td><?php echo $mesin['id_mesin']; ?></td>
                                <td><?php echo htmlspecialchars($mesin['no_mesin']); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn btn-secondary btn-sm" onclick="editMesin(<?php echo $mesin['id_mesin']; ?>, '<?php echo htmlspecialchars($mesin['no_mesin']); ?>')">
                                            Edit
                                        </button>
                                        <button class="btn btn-danger btn-sm" onclick="deleteMesin(<?php echo $mesin['id_mesin']; ?>, '<?php echo htmlspecialchars($mesin['no_mesin']); ?>')">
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

    <!-- Modal Add/Edit Mesin -->
    <div id="mesinModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title" id="mesinModalTitle">Tambah Mesin</h2>
                <span class="close" onclick="closeMesinModal()">&times;</span>
            </div>
            <form id="mesinForm" method="POST" action="">
                <input type="hidden" name="action" id="mesinFormAction" value="add_mesin">
                <input type="hidden" name="id_mesin" id="mesinId" value="">
                
                <div class="form-group">
                    <label class="form-label" for="id_mesin_input">ID Mesin</label>
                    <input type="number" class="form-control" id="id_mesin_input" name="id_mesin" placeholder="Masukkan ID Mesin" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="no_mesin">No. Mesin</label>
                    <input type="text" class="form-control" id="no_mesin" name="no_mesin" placeholder="Masukkan No. Mesin" required>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeMesinModal()">Batal</button>
                    <button type="submit" class="btn">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Delete Confirmation -->
    <div id="deleteMesinModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title">Konfirmasi Hapus</h2>
                <span class="close" onclick="closeDeleteMesinModal()">&times;</span>
            </div>
            <div style="margin-bottom: 1.5rem;">
                <p style="color: rgba(255,255,255,0.8);">Apakah Anda yakin ingin menghapus No. Mesin <strong id="deleteMesinNoMesin"></strong>?</p>
            </div>
            <form id="deleteMesinForm" method="POST" action="">
                <input type="hidden" name="action" value="delete_mesin">
                <input type="hidden" name="id_mesin" id="deleteMesinId" value="">
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeDeleteMesinModal()">Batal</button>
                    <button type="submit" class="btn btn-danger">Hapus</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openMesinModal(action) {
            const modal = document.getElementById('mesinModal');
            const modalTitle = document.getElementById('mesinModalTitle');
            const formAction = document.getElementById('mesinFormAction');
            const form = document.getElementById('mesinForm');
            
            if (action === 'add') {
                modalTitle.textContent = 'Tambah Mesin';
                formAction.value = 'add_mesin';
                form.reset();
                document.getElementById('mesinId').value = '';
                document.getElementById('id_mesin_input').required = true; // Tambahkan ini
                document.getElementById('no_mesin').required = true;
            }
            
            modal.style.display = 'block';
        }
        
        function editMesin(id_mesin, no_mesin) {
            const modal = document.getElementById('mesinModal');
            const modalTitle = document.getElementById('mesinModalTitle');
            const formAction = document.getElementById('mesinFormAction');
            const mesinId = document.getElementById('mesinId');
            const noMesinField = document.getElementById('no_mesin');
            const idMesinInputField = document.getElementById('id_mesin_input'); // Tambahkan ini
            
            modalTitle.textContent = 'Edit Mesin';
            formAction.value = 'edit_mesin';
            mesinId.value = id_mesin;
            noMesinField.value = no_mesin;
            idMesinInputField.value = id_mesin; // Set nilai id_mesin untuk edit
            
            noMesinField.required = true;
            idMesinInputField.required = true; // Tambahkan ini

            modal.style.display = 'block';
        }
        
        function closeMesinModal() {
            document.getElementById('mesinModal').style.display = 'none';
        }
        
        function deleteMesin(id_mesin, no_mesin) {
            document.getElementById('deleteMesinId').value = id_mesin;
            document.getElementById('deleteMesinNoMesin').textContent = no_mesin;
            document.getElementById('deleteMesinModal').style.display = 'block';
        }
        
        function closeDeleteMesinModal() {
            document.getElementById('deleteMesinModal').style.display = 'none';
        }
        
        window.onclick = function(event) {
            const mesinModal = document.getElementById('mesinModal');
            const deleteMesinModal = document.getElementById('deleteMesinModal');
            
            if (event.target === mesinModal) {
                closeMesinModal();
            }
            if (event.target === deleteMesinModal) {
                closeDeleteMesinModal();
            }
        }
    </script>
</body>
</html>

