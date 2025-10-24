<?php
require_once 'config.php';
session_start();

$page = $_GET['page'] ?? 'login';

if (isset($_SESSION['user'])) {
    header("Location: dashboard.php");
    exit;
}

// ===========================
// LOGIN PROSES
// ===========================
if ($page === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($conn->real_escape_string($_POST['username']));
    $password = $_POST['password'];

    $result = $conn->query("SELECT * FROM users WHERE username='$username' LIMIT 1");
    $user = $result->fetch_assoc();

    if ($user && password_verify($password, $user['password'])) {
        $otp = rand(100000, 999999);
        $expire = date("Y-m-d H:i:s", strtotime("+5 minutes"));
        $conn->query("UPDATE users SET otp='$otp', otp_expire='$expire' WHERE id={$user['id']}");

        // Kirim OTP
        $send = sendOTP($user['email'], $otp);

        if ($send === true) {
            $_SESSION['pending_email'] = $user['email'];
            header("Location: ?page=verify");
            exit;
        } else {
            // Tampilkan error asli dari fungsi sendOTP
            $error = "Gagal mengirim OTP. Coba lagi.<br><small style='color:#555;'>$send</small>";
        }
    } else {
        $error = "Username atau password salah.";
    }
}

// ===========================
// REGISTER PROSES
// ===========================
if ($page === 'register' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($conn->real_escape_string($_POST['username']));
    $email    = trim($conn->real_escape_string($_POST['email']));
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    $check = $conn->query("SELECT id FROM users WHERE email='$email' LIMIT 1");
    if ($check->num_rows > 0) {
        $error = "Email sudah digunakan.";
    } else {
        $insert = $conn->query("INSERT INTO users (username, email, password) VALUES ('$username', '$email', '$password')");
        if ($insert) {
            echo "<script>alert('Pendaftaran berhasil! Silakan login.');window.location='index.php';</script>";
            exit;
        } else {
            $error = "Terjadi kesalahan saat pendaftaran.";
        }
    }
}

// ===========================
// OTP VERIFIKASI
// ===========================
if ($page === 'verify' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_SESSION['pending_email'])) {
        header("Location: index.php");
        exit;
    }

    $email = $_SESSION['pending_email'];
    $otp   = trim($_POST['otp']);

    $result = $conn->query("SELECT * FROM users WHERE email='$email' AND otp='$otp' LIMIT 1");
    $user = $result->fetch_assoc();

    if ($user) {
        if (strtotime($user['otp_expire']) > time()) {
            $_SESSION['user'] = $user['username'];
            $conn->query("UPDATE users SET otp=NULL, otp_expire=NULL WHERE id={$user['id']}");
            unset($_SESSION['pending_email']);
            echo "<script>alert('Verifikasi berhasil!');window.location='index.php';</script>";
            exit;
        } else {
            $error = "OTP sudah kadaluarsa.";
        }
    } else {
        $error = "Kode OTP salah.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Login & OTP</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <?php if (isset($error)) echo "<p class='error'>$error</p>"; ?>

    <?php if ($page === 'login'): ?>
        <h2>Login</h2>
        <form method="POST">
            <input type="text" name="username" placeholder="Username" required>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit">Login</button>
        </form>
        <p style="text-align:center;">Belum punya akun? <a href="?page=register">Daftar</a></p>

    <?php elseif ($page === 'register'): ?>
        <h2>Daftar Akun Baru</h2>
        <form method="POST" action="?page=register">
            <input type="text" name="username" placeholder="Username" required>
            <input type="email" name="email" placeholder="Email" required>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit">Daftar</button>
        </form>
        <p style="text-align:center;">Sudah punya akun? <a href="index.php">Login</a></p>

    <?php elseif ($page === 'verify'): ?>
        <h2>Verifikasi OTP</h2>
        <form method="POST" action="?page=verify">
            <p style="font-size:14px;text-align:center;">
                Masukkan kode OTP yang dikirim ke email
                <b><?= htmlspecialchars($_SESSION['pending_email']) ?></b>
            </p>
            <input type="text" name="otp" placeholder="Masukkan Kode OTP" required>
            <button type="submit">Verifikasi</button>
        </form>
    <?php endif; ?>
</div>
</body>
</html>
