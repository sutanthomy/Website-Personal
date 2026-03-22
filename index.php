<?php
require_once 'config.php';
startSession();

// Jika sudah login, langsung ke dashboard
if (isLoggedIn()) {
    redirect('dashboard.php');
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Money - Kelola Keuangan Anda</title>
    <link rel="stylesheet" href="style.css">
</head>

<body class="splash-screen">
    <div class="splash-container">
        <div class="logo-animation">
            <!-- Letakkan gambar logo Anda di folder yang sama dengan nama: logo.svg -->
            <img src="My Money.svg" alt="My Money Logo" class="logo-image">
            <div class="loading-dots">
                <span></span>
                <span></span>
                <span></span>
            </div>
        </div>
        <h1 class="app-title">My Money</h1>
        <p class="app-tagline">Kelola Keuangan Anda dengan Mudah</p>
    </div>

    <script>
        // Auto redirect ke halaman login setelah 3 detik
        setTimeout(function() {
            window.location.href = 'login.php';
        }, 3000);
    </script>
</body>

</html>