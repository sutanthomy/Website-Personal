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
    <title>Bantuan - My Money</title>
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
            <a href="bantuan.php" class="menu-item active">
                <i class="bi bi-question-circle-fill menu-icon"></i>
                <span>Bantuan</span>
            </a>
            <a href="tentang.php" class="menu-item">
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
            <h1>Bantuan & Panduan</h1>
            <p>Pelajari cara menggunakan My Money dengan efektif</p>
        </div>

        <div class="help-container">
            <div class="help-section">
                <h2><i class="bi bi-book-fill"></i> Panduan Penggunaan</h2>

                <div class="faq-item">
                    <h3>1. Bagaimana cara menambah transaksi?</h3>
                    <p>Untuk menambah transaksi baru:</p>
                    <ul>
                        <li>Masuk ke halaman Dashboard</li>
                        <li>Isi form "Tambah Transaksi Baru" di bagian atas</li>
                        <li>Pilih tanggal, jenis transaksi, dan masukkan keterangan</li>
                        <li>Isi kolom Debit atau Kredit sesuai jenis transaksi</li>
                        <li>Klik tombol "Tambah Transaksi"</li>
                    </ul>
                </div>

                <div class="faq-item">
                    <h3>2. Apa perbedaan Debit dan Kredit?</h3>
                    <p>Dalam akuntansi standar:</p>
                    <ul>
                        <li><strong>Debit:</strong> Menambah aset/kas, mengurangi kewajiban (uang masuk/pemasukan)</li>
                        <li><strong>Kredit:</strong> Mengurangi aset/kas, menambah kewajiban (uang keluar/pengeluaran)</li>
                    </ul>
                </div>

                <div class="faq-item">
                    <h3>3. Jenis Transaksi yang Tersedia</h3>
                    <ul>
                        <li><strong>Kas:</strong> Transaksi tunai masuk/keluar</li>
                        <li><strong>Piutang:</strong> Tagihan yang akan diterima</li>
                        <li><strong>Hutang:</strong> Kewajiban yang harus dibayar</li>
                        <li><strong>Pembayaran:</strong> Pembayaran hutang atau tagihan</li>
                        <li><strong>Pembelian:</strong> Pembelian barang atau jasa</li>
                        <li><strong>Beban:</strong> Biaya operasional (listrik, transportasi, dll)</li>
                    </ul>
                </div>

                <div class="faq-item">
                    <h3>4. Bagaimana cara menghapus transaksi?</h3>
                    <p>Untuk menghapus transaksi:</p>
                    <ul>
                        <li>Cari transaksi yang ingin dihapus di tabel</li>
                        <li>Klik tombol 🗑️ (ikon tempat sampah) di kolom "Aksi"</li>
                        <li>Konfirmasi penghapusan</li>
                        <li>Saldo akan otomatis diperbarui</li>
                    </ul>
                </div>

                <div class="faq-item">
                    <h3>5. Bagaimana cara mengubah profil atau password?</h3>
                    <p>Untuk mengubah data akun:</p>
                    <ul>
                        <li>Klik menu "Pengaturan" di sidebar</li>
                        <li><strong>Untuk Edit Profil:</strong> Ubah nama, foto, tanggal lahir, atau alamat, lalu klik "Simpan Perubahan Profil"</li>
                        <li><strong>Untuk Keamanan:</strong> Masukkan password lama, ubah email/nomor telepon atau password baru, lalu klik "Perbarui Keamanan"</li>
                    </ul>
                </div>

                <div class="faq-item">
                    <h3>6. Bagaimana cara upload foto profil?</h3>
                    <p>Untuk menambahkan atau mengubah foto profil:</p>
                    <ul>
                        <li>Masuk ke menu "Pengaturan"</li>
                        <li>Di bagian "Informasi Profil", klik "Choose File" pada kolom Foto Profil</li>
                        <li>Pilih foto dari komputer Anda (Format: JPG, PNG, atau GIF)</li>
                        <li>Preview foto akan muncul otomatis</li>
                        <li>Klik "Simpan Perubahan Profil"</li>
                        <li>Foto akan muncul di sidebar dan semua halaman</li>
                    </ul>
                </div>

                <div class="faq-item">
                    <h3>7. Apa yang dimaksud dengan Nomor Seri?</h3>
                    <p>Nomor Seri adalah identitas unik 12 digit untuk setiap pengguna:</p>
                    <ul>
                        <li>Format: YYYYMMDD (tanggal registrasi) + 3 digit nomor urut + 1 digit acak</li>
                        <li>Contoh: 202501250011 (terdaftar 25 Januari 2025, user ke-1)</li>
                        <li>Nomor ini bersifat permanen dan tidak bisa diubah</li>
                        <li>Simpan nomor seri untuk keperluan recovery akun</li>
                    </ul>
                </div>
            </div>

            <div class="help-section">
                <h2><i class="bi bi-lightbulb-fill"></i> Tips & Trik</h2>

                <div class="tip-card">
                    <h4>✅ Lengkapi Profil Anda</h4>
                    <p>Upload foto profil dan isi data lengkap untuk pengalaman yang lebih personal.</p>
                </div>

                <div class="tip-card">
                    <h4>✅ Gunakan Foto Profil yang Jelas</h4>
                    <p>Pastikan foto profil memiliki pencahayaan yang baik dan ukuran file tidak terlalu besar (maksimal 2MB).</p>
                </div>

                <div class="tip-card">
                    <h4>✅ Catat Transaksi Secara Rutin</h4>
                    <p>Selalu catat setiap transaksi sesegera mungkin agar laporan keuangan Anda akurat.</p>
                </div>

                <div class="tip-card">
                    <h4>✅ Gunakan Keterangan yang Jelas</h4>
                    <p>Berikan keterangan detail untuk setiap transaksi agar mudah ditelusuri di kemudian hari.</p>
                </div>

                <div class="tip-card">
                    <h4>✅ Cek Saldo Secara Berkala</h4>
                    <p>Pastikan saldo di sistem sesuai dengan kondisi keuangan sebenarnya.</p>
                </div>

                <div class="tip-card">
                    <h4>✅ Backup Data Penting</h4>
                    <p>Simpan nomor seri akun Anda di tempat yang aman untuk kemudahan recovery.</p>
                </div>

                <div class="tip-card">
                    <h4>✅ Amankan Akun Anda</h4>
                    <p>Jangan bagikan password atau nomor seri kepada orang lain. Ganti password secara berkala.</p>
                </div>
            </div>

            <div class="help-section">
                <h2><i class="bi bi-telephone-fill"></i> Butuh Bantuan Lebih Lanjut?</h2>
                <p>Jika Anda mengalami kendala atau memiliki pertanyaan lebih lanjut, silakan hubungi tim support kami atau kunjungi halaman <a href="tentang.php">Tentang</a> untuk informasi kontak.</p>
            </div>
        </div>
    </div>
</body>

</html>