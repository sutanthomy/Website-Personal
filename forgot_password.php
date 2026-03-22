<?php
require_once 'config.php';
startSession();

$error = '';
$success = '';
$step = 1;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['verify'])) {
        // Step 1: Verifikasi email/phone dan tanggal lahir
        $email_phone = trim($_POST['email_phone']);
        $tanggal_lahir = $_POST['tanggal_lahir'];

        if (empty($email_phone) || empty($tanggal_lahir)) {
            $error = "Semua field harus diisi!";
        } else {
            $conn = getConnection();

            $stmt = $conn->prepare("SELECT id FROM users WHERE email_phone = ? AND tanggal_lahir = ?");
            $stmt->bind_param("ss", $email_phone, $tanggal_lahir);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                $_SESSION['reset_user_id'] = $result->fetch_assoc()['id'];
                $step = 2;
            } else {
                $error = "Data tidak cocok!";
            }

            $stmt->close();
            $conn->close();
        }
    } elseif (isset($_POST['reset'])) {
        // Step 2: Reset password
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];

        if (empty($new_password) || empty($confirm_password)) {
            $error = "Semua field harus diisi!";
            $step = 2;
        } elseif ($new_password !== $confirm_password) {
            $error = "Password tidak sama!";
            $step = 2;
        } elseif (strlen($new_password) < 6) {
            $error = "Password minimal 6 karakter!";
            $step = 2;
        } else {
            if (isset($_SESSION['reset_user_id'])) {
                $conn = getConnection();
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

                $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->bind_param("si", $hashed_password, $_SESSION['reset_user_id']);

                if ($stmt->execute()) {
                    $success = "Password berhasil diubah! Silakan login dengan password baru.";
                    unset($_SESSION['reset_user_id']);
                    $step = 1;
                } else {
                    $error = "Terjadi kesalahan. Silakan coba lagi.";
                    $step = 2;
                }

                $stmt->close();
                $conn->close();
            } else {
                $error = "Sesi tidak valid. Silakan ulangi proses.";
                $step = 1;
            }
        }
    }
} elseif (isset($_SESSION['reset_user_id'])) {
    $step = 2;
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Password - My Money</title>
    <link rel="stylesheet" href="style.css">
</head>

<body class="auth-page">
    <div class="container">
        <div class="logo">
            <img src="My Money.svg" alt="My Money Logo" class="header-logo">
            <p>Reset Password</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <?php if ($step == 1): ?>
            <div class="step-info">
                Langkah 1: Masukkan email/nomor telepon dan tanggal lahir Anda untuk verifikasi
            </div>

            <form method="POST" action="">
                <div class="form-group">
                    <label for="email_phone">Email atau Nomor Telepon</label>
                    <input type="text" id="email_phone" name="email_phone" required placeholder="Masukkan email atau nomor telepon">
                </div>

                <div class="form-group">
                    <label for="tanggal_lahir">Tanggal Lahir</label>
                    <input type="date" id="tanggal_lahir" name="tanggal_lahir" required>
                </div>

                <button type="submit" name="verify" class="btn full-width">Verifikasi</button>
            </form>
        <?php else: ?>
            <div class="step-info">
                Langkah 2: Masukkan password baru Anda
            </div>

            <form method="POST" action="">
                <div class="form-group">
                    <label for="new_password">Password Baru</label>
                    <input type="password" id="new_password" name="new_password" required placeholder="Minimal 6 karakter">
                </div>

                <div class="form-group">
                    <label for="confirm_password">Konfirmasi Password Baru</label>
                    <input type="password" id="confirm_password" name="confirm_password" required placeholder="Ulangi password baru">
                </div>

                <button type="submit" name="reset" class="btn full-width">Reset Password</button>
            </form>
        <?php endif; ?>

        <div class="back-link">
            <a href="login.php">← Kembali ke Login</a>
        </div>
    </div>
</body>

</html>