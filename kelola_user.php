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

// ================== PROSES CRUD ==================
$message = '';
$messageType = '';

// Tambah User
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $nik = trim($_POST['nik']);
    $nama = trim($_POST['nama']);
    $password = trim($_POST['password']);
    $role = trim($_POST['role']);
    
    if ($nik && $nama && $password && $role) {
        // Cek apakah NIK sudah ada
        $checkStmt = $mysqli->prepare('SELECT id_user FROM user WHERE nik = ?');
        $checkStmt->bind_param('i', $nik);
        $checkStmt->execute();
        $result = $checkStmt->get_result();
        
        if ($result->num_rows > 0) {
            $message = 'NIK sudah digunakan!';
            $messageType = 'error';
        } else {
            $stmt = $mysqli->prepare('INSERT INTO user (nik, nama, password, role) VALUES (?, ?, ?, ?)');
            $stmt->bind_param('isss', $nik, $nama, $password, $role);
            
            if ($stmt->execute()) {
                $message = 'User berhasil ditambahkan!';
                $messageType = 'success';
            } else {
                $message = 'Gagal menambahkan user!';
                $messageType = 'error';
            }
            $stmt->close();
        }
        $checkStmt->close();
    } else {
        $message = 'Semua field harus diisi!';
        $messageType = 'error';
    }
}

// Edit User
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
    $id = (int)$_POST['id'];
    
    // Pastikan user yang diedit adalah operator
    $stmtCheckRole = $mysqli->prepare('SELECT role FROM user WHERE id_user = ?');
    $stmtCheckRole->bind_param('i', $id);
    $stmtCheckRole->execute();
    $resultCheckRole = $stmtCheckRole->get_result();
    $userRole = $resultCheckRole->fetch_assoc()['role'];
    $stmtCheckRole->close();

    if ($id && $userRole === 'ope') { // Only allow editing if the user is an operator
        $nik = trim($_POST['nik']);
        $nama = trim($_POST['nama']);
        $password = trim($_POST['password']);
        $role = trim($_POST['role']);
        
        if ($nik && $nama && $role) {
            // Cek apakah NIK sudah ada (kecuali untuk user yang sedang diedit)
            $checkStmt = $mysqli->prepare('SELECT id_user FROM user WHERE nik = ? AND id_user != ?');
            $checkStmt->bind_param('ii', $nik, $id);
            $checkStmt->execute();
            $result = $checkStmt->get_result();
            
            if ($result->num_rows > 0) {
                $message = 'NIK sudah digunakan!';
                $messageType = 'error';
            } else {
                if ($password) {
                    // Update dengan password baru
                    $stmt = $mysqli->prepare('UPDATE user SET nik = ?, nama = ?, password = ?, role = ? WHERE id_user = ?');
                    $stmt->bind_param('isssi', $nik, $nama, $password, $role, $id);
                } else {
                    // Update tanpa mengubah password
                    $stmt = $mysqli->prepare('UPDATE user SET nik = ?, nama = ?, role = ? WHERE id_user = ?');
                    $stmt->bind_param('issi', $nik, $nama, $role, $id);
                }
                
                if ($stmt->execute()) {
                    $message = 'User berhasil diupdate!';
                    $messageType = 'success';
                } else {
                    $message = 'Gagal mengupdate user!';
                    $messageType = 'error';
                }
                $stmt->close();
            }
            $checkStmt->close();
        } else {
            $message = 'Semua field harus diisi!';
            $messageType = 'error';
        }
    } else {
        $message = 'Anda tidak memiliki izin untuk mengedit user ini.';
        $messageType = 'error';
    }
}

// Hapus User
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $id = (int)$_POST['id'];
    
    // Pastikan user yang dihapus adalah operator
    $stmtCheckRole = $mysqli->prepare('SELECT role FROM user WHERE id_user = ?');
    $stmtCheckRole->bind_param('i', $id);
    $stmtCheckRole->execute();
    $resultCheckRole = $stmtCheckRole->get_result();
    $userRole = $resultCheckRole->fetch_assoc()['role'];
    $stmtCheckRole->close();

    if ($id && $userRole === 'ope') {
        $stmt = $mysqli->prepare('DELETE FROM user WHERE id_user = ?');
        $stmt->bind_param('i', $id);
        
        if ($stmt->execute()) {
            $message = 'User berhasil dihapus!';
            $messageType = 'success';
        } else {
            $message = 'Gagal menghapus user!';
            $messageType = 'error';
        }
        $stmt->close();
    } else {
        $message = 'Anda tidak memiliki izin untuk menghapus user ini.';
        $messageType = 'error';
    }
}

// Ambil data semua user (hanya operator)
$users = [];
// Mengambil user dengan role 'operator' atau 'ope'
$stmt = $mysqli->prepare("SELECT id_user, nik, nama, role FROM user WHERE role = 'operator' OR role = 'ope' ORDER BY id_user");
// Tidak perlu bind_param karena tidak ada parameter dinamis
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $users[] = $row;
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola User - Achievement System</title>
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
        
        .role-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        .role-admin {
            background: var(--green);
            color: var(--white);
        }
        
        .role-operator {
            background: var(--blue);
            color: var(--white);
        }
        
        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }
        
        .btn-sm {
            padding: 0.5rem 1rem;
            font-size: 0.875rem;
        }
        
        .modal {
            display: none;
            position: fixed;
            z-index: 2000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            backdrop-filter: blur(5px);
        }
        
        .modal-content {
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(10px);
            margin: 5% auto;
            padding: 2rem;
            border-radius: 12px;
            width: 90%;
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
            <h2 style="margin: 0; color: white;">Kelola User</h2>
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
                <h1 class="page-title">Kelola User</h1>
                <button class="btn" onclick="openModal('add')">Tambah User</button>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-<?php echo $messageType; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>NIK</th>
                            <th>Nama</th>
                            <th>Role</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?php echo $user['id_user']; ?></td>
                            <td><?php echo $user['nik']; ?></td>
                            <td><?php echo htmlspecialchars($user['nama']); ?></td>
                            <td>
                                <span class="role-badge role-<?php echo ($user['role'] === 'admin' || $user['role'] === 'adr') ? 'admin' : (($user['role'] === 'operator' || $user['role'] === 'ope') ? 'operator' : ''); ?>">
                                    <?php echo ($user['role'] === 'admin' || $user['role'] === 'adr') ? 'Admin' : (($user['role'] === 'operator' || $user['role'] === 'ope') ? 'Operator' : 'Unknown'); ?>
                                </span>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <button class="btn btn-secondary btn-sm" onclick="editUser(<?php echo $user['id_user']; ?>, '<?php echo $user['nik']; ?>', '<?php echo htmlspecialchars($user['nama']); ?>', '<?php echo $user['role']; ?>')">
                                        Edit
                                    </button>
                                    <button class="btn btn-danger btn-sm" onclick="deleteUser(<?php echo $user['id_user']; ?>, '<?php echo htmlspecialchars($user['nama']); ?>')">
                                        Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal Add/Edit User -->
    <div id="userModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title" id="modalTitle">Tambah User</h2>
                <span class="close" onclick="closeModal()">&times;</span>
            </div>
            <form id="userForm" method="POST">
                <input type="hidden" name="action" id="formAction" value="add">
                <input type="hidden" name="id" id="userId" value="">
                
                <div class="form-group">
                    <label class="form-label" for="nik">NIK</label>
                    <input type="number" class="form-control" id="nik" name="nik" placeholder="Masukkan NIK" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="nama">Nama</label>
                    <input type="text" class="form-control" id="nama" name="nama" placeholder="Masukkan Nama" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="password">Password</label>
                    <input type="password" class="form-control" id="password" name="password" placeholder="Masukkan Password" required>
                    <small style="color: rgba(255,255,255,0.7);">Kosongkan jika tidak ingin mengubah password (untuk edit)</small>
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="role">Role</label>
                    <select class="form-control" id="role" name="role" required>
                        <option value="">Pilih Role</option>
                        <option value="ope">Operator</option>
                    </select>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal()">Batal</button>
                    <button type="submit" class="btn">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Delete Confirmation -->
    <div id="deleteModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title">Konfirmasi Hapus</h2>
                <span class="close" onclick="closeDeleteModal()">&times;</span>
            </div>
            <div style="margin-bottom: 1.5rem;">
                <p style="color: rgba(255,255,255,0.8);">Apakah Anda yakin ingin menghapus user <strong id="deleteUserName"></strong>?</p>
            </div>
            <form id="deleteForm" method="POST">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" id="deleteUserId" value="">
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeDeleteModal()">Batal</button>
                    <button type="submit" class="btn btn-danger">Hapus</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openModal(action) {
            const modal = document.getElementById('userModal');
            const modalTitle = document.getElementById('modalTitle');
            const formAction = document.getElementById('formAction');
            const form = document.getElementById('userForm');
            
            if (action === 'add') {
                modalTitle.textContent = 'Tambah User';
                formAction.value = 'add';
                form.reset();
                document.getElementById('userId').value = '';
            }
            
            modal.style.display = 'block';
        }
        
        function editUser(id, nik, nama, role) {
            const modal = document.getElementById('userModal');
            const modalTitle = document.getElementById('modalTitle');
            const formAction = document.getElementById('formAction');
            const userId = document.getElementById('userId');
            const nikField = document.getElementById('nik');
            const namaField = document.getElementById('nama');
            const roleField = document.getElementById('role');
            const passwordField = document.getElementById('password');
            
            modalTitle.textContent = 'Edit User';
            formAction.value = 'edit';
            userId.value = id;
            nikField.value = nik;
            namaField.value = nama;
            roleField.value = role;
            passwordField.value = '';
            passwordField.placeholder = 'Kosongkan jika tidak ingin mengubah password';
            passwordField.required = false;
            
            modal.style.display = 'block';
        }
        
        function closeModal() {
            document.getElementById('userModal').style.display = 'none';
        }
        
        function deleteUser(id, nama) {
            document.getElementById('deleteUserId').value = id;
            document.getElementById('deleteUserName').textContent = nama;
            document.getElementById('deleteModal').style.display = 'block';
        }
        
        function closeDeleteModal() {
            document.getElementById('deleteModal').style.display = 'none';
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const userModal = document.getElementById('userModal');
            const deleteModal = document.getElementById('deleteModal');
            
            if (event.target === userModal) {
                closeModal();
            }
            if (event.target === deleteModal) {
                closeDeleteModal();
            }
        }
    </script>
</body>
</html>
