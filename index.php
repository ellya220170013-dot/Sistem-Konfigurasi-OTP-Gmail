<?php
session_start();
include 'config.php';

// Jika user belum login → arahkan ke login.php
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

// Ambil data pengguna dari database
$user = $_SESSION['user'];
$query = $conn->prepare("SELECT username, email, otp_expire FROM users WHERE username = ?");
$query->bind_param("s", $user);
$query->execute();
$result = $query->get_result();
$data = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - Sistem Login OTP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #4a90e2, #9013fe);
            font-family: 'Poppins', sans-serif;
            color: #333;
            min-height: 100vh;
        }
        .dashboard-container {
            max-width: 700px;
            margin: 80px auto;
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
            padding: 30px;
        }
        .header {
            text-align: center;
            margin-bottom: 25px;
        }
        .header h2 {
            font-weight: 600;
            color: #4a4a4a;
        }
        .logout-btn {
            background: #ff5a5f;
            color: white;
            border: none;
            padding: 10px 25px;
            border-radius: 8px;
            text-decoration: none;
        }
        .logout-btn:hover {
            background: #e0484c;
        }
    </style>
</head>
<body>

<div class="dashboard-container">
    <div class="header">
        <h2>Selamat Datang, <?= htmlspecialchars($data['username']) ?> 🎉</h2>
        <p class="text-muted">Email terdaftar: <?= htmlspecialchars($data['email']) ?></p>
    </div>

    <div class="content text-center">
        <p>Anda berhasil login dengan sistem <b>verifikasi OTP</b>.</p>
        <a href="logout.php" class="logout-btn">Logout</a>
    </div>
</div>

</body>
</html>
