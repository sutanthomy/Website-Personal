<?php
require_once 'config.php';
startSession();

// Jika sudah login, redirect ke dashboard
if (isLoggedIn()) {
    redirect('dashboard.php');
}

$error = '';
$info = '';

// Cek jika ada parameter dari registrasi
if (isset($_GET['registered']) && $_GET['registered'] == 'success') {
    $info = "Registrasi berhasil! Silakan login dengan akun Anda.";
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email_phone = trim($_POST['email_phone']);
    $password = $_POST['password'];

    if (empty($email_phone) || empty($password)) {
        $error = "Email/Nomor telepon dan password harus diisi!";
    } else {
        $conn = getConnection();

        // Cek apakah user terdaftar
        $stmt = $conn->prepare("SELECT id FROM users WHERE email_phone = ?");
        $stmt->bind_param("s", $email_phone);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            // User belum terdaftar
            $error = "Email/Nomor telepon belum terdaftar! Silakan <a href='register.php' style='color: #667eea; font-weight: bold;'>daftar terlebih dahulu</a>.";
            $stmt->close();
            $conn->close();
        } else {
            // User terdaftar, cek password
            $stmt->close();

            $stmt = $conn->prepare("SELECT id, password FROM users WHERE email_phone = ?");
            $stmt->bind_param("s", $email_phone);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result->fetch_assoc();

            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['email_phone'] = $email_phone;
                $stmt->close();
                $conn->close();
                redirect('dashboard.php');
            } else {
                $error = "Password salah!";
            }

            $stmt->close();
            $conn->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - My Money</title>
    <link rel="stylesheet" href="style.css">
</head>

<body class="auth-page">
    <div class="container">
        <div class="logo">
            <img src="My Money.svg" alt="My Money Logo" class="header-logo">
            <p>Selamat Datang Kembali!</p>
        </div>

        <?php if ($info): ?>
            <div class="alert alert-info"><?php echo $info; ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label for="email_phone">Email atau Nomor Telepon</label>
                <input type="text" id="email_phone" name="email_phone" required placeholder="Masukkan email atau nomor telepon">
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required placeholder="Masukkan password">
            </div>

            <div class="register-notice">
                Belum punya akun? <a href="register.php">Daftar di sini</a>
            </div>

            <button type="submit" class="btn full-width">Login</button>

            <div class="links">
                <a href="forgot_password.php">Lupa Password?</a>
            </div>
        </form>
    </div>
</body>

</html>