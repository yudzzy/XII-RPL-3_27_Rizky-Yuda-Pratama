<?php
session_start();

// Aktifkan error reporting untuk debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Jika user sudah login, hapus session lama untuk mencegah konflik
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    // Simpan session name sebelum destroy
    $sessionName = session_name();
    
    // Hapus semua data session
    $_SESSION = array();
    
    // Hapus cookie session dengan berbagai cara untuk memastikan terhapus
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        // Hapus cookie dengan path yang berbeda-beda untuk memastikan
        setcookie($sessionName, '', time() - 3600, $params["path"], $params["domain"], $params["secure"], $params["httponly"]);
        setcookie($sessionName, '', time() - 3600, $params["path"]);
        setcookie($sessionName, '', time() - 3600);
    }
    
    // Hancurkan session
    session_destroy();
    
    // Mulai session baru dengan session ID yang baru
    session_start();
    
    // Regenerate session ID untuk session baru (setelah session_start)
    session_regenerate_id(true);
}

// ================== KONFIGURASI DATABASE ==================

$servername = "localhost";
$username = "root"; // Ganti dengan username database Anda jika berbeda
$password = ""; // Ganti dengan password database Anda jika ada
$dbname = "achievement";

// Buat koneksi
$conn = new mysqli($servername, $username, $password, $dbname);

// Cek koneksi
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

// Proses login jika form disubmit
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Pastikan 'nama' dan 'password' disetel sebelum mengaksesnya
    if (isset($_POST['nama']) && isset($_POST['password'])) {
        $nama = $_POST['nama']; // Mengambil 'nama' dari form
        $password = $_POST['password'];

        // Gunakan prepared statement untuk mencegah SQL injection
        $stmt = $conn->prepare("SELECT id_user, nik, nama, password, role FROM user WHERE nama = ?"); // Mencari berdasarkan 'nama'
        $stmt->bind_param("s", $nama); // Bind parameter 'nama'
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows == 1) {
            $user = $result->fetch_assoc();
            // Verifikasi password (gunakan password_verify jika password di-hash)
            if ($password === $user['password']) { // Ganti dengan password_verify($password, $user['password']) jika Anda menggunakan hashing
                // Pastikan session benar-benar bersih - hapus SEMUA data lama
                $_SESSION = array();
                
                // Regenerate session ID untuk mencegah session fixation
                // Panggil ini SEBELUM set session data baru
                session_regenerate_id(true);
                
                // Login berhasil - set session baru dengan data user yang benar
                // Pastikan semua data di-set dengan benar
                $_SESSION['logged_in'] = true;
                $_SESSION['id_user'] = (int)$user['id_user'];
                $_SESSION['nik'] = (int)$user['nik'];
                $_SESSION['nama'] = trim($user['nama']);
                $_SESSION['role'] = trim($user['role']);
                
                // Pastikan tidak ada output sebelum redirect
                if (ob_get_length()) {
                    ob_end_clean();
                }
                
                // Redirect berdasarkan role dengan exit untuk memastikan tidak ada eksekusi lebih lanjut
                if ($user['role'] == 'admin' || $user['role'] == 'adr') {
                    header("Location: dashboard_admin.php");
                    exit();
                } else if ($user['role'] == 'operator' || $user['role'] == 'ope') {
                    header("Location: dashboard_operator.php");
                    exit();
                } else {
                    // Default redirect atau pesan error jika role tidak dikenal
                    $error_message = "Role pengguna tidak valid.";
                }
            } else {
                $error_message = "Password salah.";
            }
        } else {
            $error_message = "Nama tidak ditemukan."; // Mengubah pesan error
        }
        $stmt->close();
    } else {
        $error_message = "Form tidak lengkap.";
    }
}

$conn->close();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
        }
        .login-container {
            background-color: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            width: 300px;
        }
        .login-container h2 {
            text-align: center;
            margin-bottom: 20px;
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
        }
        .form-group input[type="text"],
        .form-group input[type="password"] {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-sizing: border-box;
        }
        .form-group input[type="submit"] {
            width: 100%;
            padding: 10px;
            background-color: #007bff;
            color: #fff;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
        }
        .form-group input[type="submit"]:hover {
            background-color: #0056b3;
        }
        .error-message {
            color: red;
            text-align: center;
            margin-bottom: 10px;
        }
        .logo {
            display: block;
            margin: 0 auto 16px auto;
            max-width: 150px;
            height: auto;
            
        }
    </style>
</head>
<body>
    <div class="login-container">
        <img src="assets/logo_banshu1.png" alt="Logo PT" class="logo">
        <h2>Login</h2>
        <?php if (isset($error_message)) { ?>
            <p class="error-message"><?php echo $error_message; ?></p>
        <?php } ?>
        <form action="" method="POST">
            <div class="form-group">
                <label for="nik">Nama:</label>
                <input type="text" id="nama" name="nama" required>
            </div>
            <div class="form-group">
                <label for="password">Password:</label>
                <input type="password" id="password" name="password" required>
            </div>
            <div class="form-group">
                <input type="submit" value="Login">
            </div>
        </form>
    </div>
</body>
</html>
