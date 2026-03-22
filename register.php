<?php
require_once 'config.php';
startSession();

// Jika sudah login, redirect ke dashboard
if (isLoggedIn()) {
    redirect('dashboard.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama_lengkap = trim($_POST['nama_lengkap']);
    $email_phone = trim($_POST['email_phone']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $tanggal_lahir = $_POST['tanggal_lahir'];
    $persetujuan = isset($_POST['persetujuan']) ? 1 : 0;

    // Validasi
    if (empty($nama_lengkap) || empty($email_phone) || empty($password) || empty($tanggal_lahir)) {
        $error = "Semua field harus diisi!";
    } elseif ($password !== $confirm_password) {
        $error = "Password tidak sama!";
    } elseif (strlen($password) < 6) {
        $error = "Password minimal 6 karakter!";
    } elseif (!$persetujuan) {
        $error = "Anda harus menyetujui kebijakan website!";
    } else {
        $conn = getConnection();

        // Cek apakah email/phone sudah terdaftar
        $stmt = $conn->prepare("SELECT id FROM users WHERE email_phone = ?");
        $stmt->bind_param("s", $email_phone);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $error = "Email/Nomor telepon sudah terdaftar!";
        } else {
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            // Generate nomor seri unik 12 digit dengan akhiran 001, 002, dst
            $stmt_count = $conn->prepare("SELECT COUNT(*) as total FROM users");
            $stmt_count->execute();
            $count_result = $stmt_count->get_result();
            $total_users = $count_result->fetch_assoc()['total'];
            $stmt_count->close();

            // Format: YYYYMMDD + nomor urut 3 digit (001, 002, dst) + 1 digit acak
            $nomor_urut = str_pad(($total_users + 1), 3, '0', STR_PAD_LEFT);
            $nomor_seri = date('Ymd') . $nomor_urut . rand(0, 9);

            // Insert user baru
            $stmt = $conn->prepare("INSERT INTO users (nomor_seri, nama_lengkap, email_phone, password, tanggal_lahir, persetujuan) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssi", $nomor_seri, $nama_lengkap, $email_phone, $hashed_password, $tanggal_lahir, $persetujuan);

            if ($stmt->execute()) {
                $success = "Registrasi berhasil! Silakan login.";
                // Redirect ke halaman login dengan parameter success
                header("Location: login.php?registered=success");
                exit();
            } else {
                $error = "Terjadi kesalahan. Silakan coba lagi.";
            }
        }

        $stmt->close();
        $conn->close();
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar - My Money</title>
    <link rel="stylesheet" href="style.css">
</head>

<body class="auth-page">
    <div class="container">
        <div class="logo">
            <img src="logo.svg" alt="My Money Logo" class="header-logo">
            <p>Kelola Keuangan Anda dengan Mudah</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label for="nama_lengkap">Nama Lengkap</label>
                <input type="text" id="nama_lengkap" name="nama_lengkap" required placeholder="Masukkan nama lengkap Anda">
            </div>

            <div class="form-group">
                <label for="email_phone">Email atau Nomor Telepon</label>
                <input type="text" id="email_phone" name="email_phone" required placeholder="Masukkan email atau nomor telepon">
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required placeholder="Minimal 6 karakter">
            </div>

            <div class="form-group">
                <label for="confirm_password">Konfirmasi Password</label>
                <input type="password" id="confirm_password" name="confirm_password" required placeholder="Ulangi password">
            </div>

            <div class="form-group">
                <label for="tanggal_lahir">Tanggal Lahir</label>
                <input type="date" id="tanggal_lahir" name="tanggal_lahir" required>
            </div>

            <div class="checkbox-group">
                <input type="checkbox" id="persetujuan" name="persetujuan" required>
                <label for="persetujuan">
                    Saya menyetujui semua kebijakan dan syarat & ketentuan My Money
                </label>
            </div>

            <button type="submit" class="btn full-width">Daftar Sekarang</button>
        </form>

        <div class="login-link">
            Sudah punya akun? <a href="login.php">Login di sini</a>
        </div>
    </div>
</body>

</html>