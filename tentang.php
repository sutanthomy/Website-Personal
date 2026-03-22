<?php
require_once 'config.php';
startSession();

// Harus login untuk mengakses halaman ini
if (!isLoggedIn()) {
    redirect('login.php');
}

$conn = getConnection();

// Ambil data user
$stmt = $conn->prepare("SELECT nomor_seri, nama_lengkap, email_phone, foto_profil FROM users WHERE id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tentang - My Money</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>

<body class="dashboard-page">
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <img src="logo.svg" alt="My Money" class="sidebar-logo">
            <h2>My Money</h2>
        </div>

        <div class="user-info">
            <div class="user-avatar">
                <?php if ($user['foto_profil'] && file_exists($user['foto_profil'])): ?>
                    <img src="<?php echo htmlspecialchars($user['foto_profil']); ?>" alt="Foto Profil">
                <?php else: ?>
                    <?php echo strtoupper(substr($user['nama_lengkap'], 0, 2)); ?>
                <?php endif; ?>
            </div>
            <div class="user-details">
                <p class="user-name"><?php echo htmlspecialchars($user['nama_lengkap']); ?></p>
                <p class="user-serial">No. Seri: <?php echo $user['nomor_seri']; ?></p>
            </div>
        </div>

        <nav class="sidebar-menu">
            <a href="dashboard.php" class="menu-item">
                <i class="bi bi-speedometer2 menu-icon"></i>
                <span>Dashboard</span>
            </a>
            <a href="buku_besar.php" class="menu-item">
                <i class="bi bi-book-fill menu-icon"></i>
                <span>Buku Besar</span>
            </a>
            <a href="edit_profile.php" class="menu-item">
                <i class="bi bi-gear-fill menu-icon"></i>
                <span>Pengaturan</span>
            </a>
            <a href="bantuan.php" class="menu-item">
                <i class="bi bi-question-circle-fill menu-icon"></i>
                <span>Bantuan</span>
            </a>
            <a href="tentang.php" class="menu-item active">
                <i class="bi bi-info-circle-fill menu-icon"></i>
                <span>Tentang</span>
            </a>
            <a href="logout.php" class="menu-item logout">
                <i class="bi bi-box-arrow-right menu-icon"></i>
                <span>Keluar</span>
            </a>
        </nav>

        <div class="sidebar-footer">
            <a href="https://github.com/yourusername/mymoney" target="_blank" class="github-link">
                <svg viewBox="0 0 24 24" width="16" height="16">
                    <path fill="currentColor" d="M12 0c-6.626 0-12 5.373-12 12 0 5.302 3.438 9.8 8.207 11.387.599.111.793-.261.793-.577v-2.234c-3.338.726-4.033-1.416-4.033-1.416-.546-1.387-1.333-1.756-1.333-1.756-1.089-.745.083-.729.083-.729 1.205.084 1.839 1.237 1.839 1.237 1.07 1.834 2.807 1.304 3.492.997.107-.775.418-1.305.762-1.604-2.665-.305-5.467-1.334-5.467-5.931 0-1.311.469-2.381 1.236-3.221-.124-.303-.535-1.524.117-3.176 0 0 1.008-.322 3.301 1.23.957-.266 1.983-.399 3.003-.404 1.02.005 2.047.138 3.006.404 2.291-1.552 3.297-1.23 3.297-1.23.653 1.653.242 2.874.118 3.176.77.84 1.235 1.911 1.235 3.221 0 4.609-2.807 5.624-5.479 5.921.43.372.823 1.102.823 2.222v3.293c0 .319.192.694.801.576 4.765-1.589 8.199-6.086 8.199-11.386 0-6.627-5.373-12-12-12z" />
                </svg>
                <span>View on GitHub</span>
            </a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="content-header">
            <h1>Tentang My Money</h1>
            <p>Aplikasi Manajemen Keuangan Pribadi dan Bisnis</p>
        </div>

        <div class="about-container">
            <div class="about-section">
                <div class="about-logo">
                    <img src="logo.svg" alt="My Money Logo" style="width: 150px; height: 150px;">
                </div>

                <h2>Apa itu My Money?</h2>
                <p>My Money adalah aplikasi manajemen keuangan berbasis web yang dirancang untuk membantu individu dan bisnis kecil dalam mengelola transaksi keuangan mereka dengan mudah dan efisien. Aplikasi ini menggunakan sistem pencatatan akuntansi standar dengan metode debit-kredit.</p>
            </div>

            <div class="about-section">
                <h2><i class="bi bi-award-fill"></i> Fitur Utama</h2>
                <div class="feature-grid">
                    <div class="feature-item">
                        <div class="feature-icon"><i class="bi bi-graph-up-arrow"></i></div>
                        <h3>Pencatatan Transaksi</h3>
                        <p>Catat semua transaksi keuangan dengan sistem debit-kredit standar akuntansi</p>
                    </div>

                    <div class="feature-item">
                        <div class="feature-icon"><i class="bi bi-wallet2"></i></div>
                        <h3>Tracking Saldo</h3>
                        <p>Pantau saldo secara real-time dengan perhitungan otomatis</p>
                    </div>

                    <div class="feature-item">
                        <div class="feature-icon"><i class="bi bi-tags-fill"></i></div>
                        <h3>Kategori Lengkap</h3>
                        <p>Berbagai jenis transaksi: Kas, Piutang, Hutang, Pembayaran, Pembelian, dan Beban</p>
                    </div>

                    <div class="feature-item">
                        <div class="feature-icon"><i class="bi bi-shield-lock-fill"></i></div>
                        <h3>Keamanan Data</h3>
                        <p>Sistem keamanan dengan enkripsi password dan nomor seri unik</p>
                    </div>

                    <div class="feature-item">
                        <div class="feature-icon"><i class="bi bi-phone-fill"></i></div>
                        <h3>Responsive Design</h3>
                        <p>Dapat diakses dari berbagai perangkat: desktop, tablet, dan smartphone</p>
                    </div>

                    <div class="feature-item">
                        <div class="feature-icon"><i class="bi bi-lightning-fill"></i></div>
                        <h3>Mudah Digunakan</h3>
                        <p>Interface yang intuitif dan mudah dipahami untuk semua kalangan</p>
                    </div>
                </div>
            </div>

            <div class="about-section">
                <h2><i class="bi bi-file-text-fill"></i> Informasi Versi</h2>
                <div class="version-info">
                    <p><strong>Versi:</strong> 1.0.0</p>
                    <p><strong>Tanggal Rilis:</strong> <?php echo date('d F Y'); ?></p>
                    <p><strong>Teknologi:</strong> PHP, MySQL, HTML5, CSS3, JavaScript</p>
                    <p><strong>Lisensi:</strong> Proprietary</p>
                </div>
            </div>

            <div class="about-section">
                <h2><i class="bi bi-people-fill"></i> Tim Pengembang</h2>
                <p>My Money dikembangkan oleh tim developer yang berdedikasi untuk menyediakan solusi manajemen keuangan yang mudah dan efektif.</p>
            </div>

            <div class="about-section">
                <h2><i class="bi bi-telephone-fill"></i> Hubungi Kami</h2>
                <div class="contact-info">
                    <p><strong>Email:</strong> support@mymoney.com</p>
                    <p><strong>Website:</strong> www.mymoney.com</p>
                    <p><strong>Alamat:</strong> Kendari, Southeast Sulawesi, Indonesia</p>
                </div>

                <div class="social-links">
                    <a href="https://github.com/yourusername/mymoney" target="_blank" class="social-link github">
                        <svg class="github-icon" viewBox="0 0 24 24" width="24" height="24">
                            <path fill="currentColor" d="M12 0c-6.626 0-12 5.373-12 12 0 5.302 3.438 9.8 8.207 11.387.599.111.793-.261.793-.577v-2.234c-3.338.726-4.033-1.416-4.033-1.416-.546-1.387-1.333-1.756-1.333-1.756-1.089-.745.083-.729.083-.729 1.205.084 1.839 1.237 1.839 1.237 1.07 1.834 2.807 1.304 3.492.997.107-.775.418-1.305.762-1.604-2.665-.305-5.467-1.334-5.467-5.931 0-1.311.469-2.381 1.236-3.221-.124-.303-.535-1.524.117-3.176 0 0 1.008-.322 3.301 1.23.957-.266 1.983-.399 3.003-.404 1.02.005 2.047.138 3.006.404 2.291-1.552 3.297-1.23 3.297-1.23.653 1.653.242 2.874.118 3.176.77.84 1.235 1.911 1.235 3.221 0 4.609-2.807 5.624-5.479 5.921.43.372.823 1.102.823 2.222v3.293c0 .319.192.694.801.576 4.765-1.589 8.199-6.086 8.199-11.386 0-6.627-5.373-12-12-12z" />
                        </svg>
                        <span>GitHub Repository</span>
                    </a>
                </div>
            </div>

            <div class="about-section">
                <h2><i class="bi bi-file-earmark-lock-fill"></i> Kebijakan Privasi</h2>
                <p>Kami sangat menjaga privasi dan keamanan data pengguna. Semua informasi yang Anda berikan akan dienkripsi dan disimpan dengan aman. Kami tidak akan membagikan data pribadi Anda kepada pihak ketiga tanpa persetujuan Anda.</p>
            </div>

            <div class="about-footer">
                <p>© <?php echo date('Y'); ?> My Money. All rights reserved.</p>
                <p>Made with ❤️ in Indonesia</p>
                <div class="footer-links">
                    <a href="https://github.com/yourusername/mymoney" target="_blank" class="footer-github">
                        <svg class="github-icon-small" viewBox="0 0 24 24" width="20" height="20">
                            <path fill="currentColor" d="M12 0c-6.626 0-12 5.373-12 12 0 5.302 3.438 9.8 8.207 11.387.599.111.793-.261.793-.577v-2.234c-3.338.726-4.033-1.416-4.033-1.416-.546-1.387-1.333-1.756-1.333-1.756-1.089-.745.083-.729.083-.729 1.205.084 1.839 1.237 1.839 1.237 1.07 1.834 2.807 1.304 3.492.997.107-.775.418-1.305.762-1.604-2.665-.305-5.467-1.334-5.467-5.931 0-1.311.469-2.381 1.236-3.221-.124-.303-.535-1.524.117-3.176 0 0 1.008-.322 3.301 1.23.957-.266 1.983-.399 3.003-.404 1.02.005 2.047.138 3.006.404 2.291-1.552 3.297-1.23 3.297-1.23.653 1.653.242 2.874.118 3.176.77.84 1.235 1.911 1.235 3.221 0 4.609-2.807 5.624-5.479 5.921.43.372.823 1.102.823 2.222v3.293c0 .319.192.694.801.576 4.765-1.589 8.199-6.086 8.199-11.386 0-6.627-5.373-12-12-12z" />
                        </svg>
                        View on GitHub
                    </a>
                </div>
            </div>
        </div>
    </div>
</body>

</html>