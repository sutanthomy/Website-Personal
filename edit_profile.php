<?php
require_once 'config.php';
startSession();

// Harus login untuk mengakses halaman ini
if (!isLoggedIn()) {
    redirect('login.php');
}

$error = '';
$success = '';
$conn = getConnection();

// Ambil data user saat ini
$stmt = $conn->prepare("SELECT nomor_seri, nama_lengkap, email_phone, tanggal_lahir, foto_profil, alamat, kota, provinsi, kode_pos FROM users WHERE id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['update_profile'])) {
        // Update profil
        $nama_lengkap = trim($_POST['nama_lengkap']);
        $tanggal_lahir = $_POST['tanggal_lahir'];
        $alamat = trim($_POST['alamat']);
        $kota = trim($_POST['kota']);
        $provinsi = trim($_POST['provinsi']);
        $kode_pos = trim($_POST['kode_pos']);

        // Handle upload foto
        $foto_profil = $user['foto_profil'];
        if (isset($_FILES['foto_profil']) && $_FILES['foto_profil']['error'] == 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            $filename = $_FILES['foto_profil']['name'];
            $filetype = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

            if (in_array($filetype, $allowed)) {
                $upload_dir = 'uploads/';
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }

                $new_filename = 'user_' . $_SESSION['user_id'] . '_' . time() . '.' . $filetype;
                $upload_path = $upload_dir . $new_filename;

                if (move_uploaded_file($_FILES['foto_profil']['tmp_name'], $upload_path)) {
                    // Hapus foto lama jika ada
                    if ($user['foto_profil'] && file_exists($user['foto_profil'])) {
                        unlink($user['foto_profil']);
                    }
                    $foto_profil = $upload_path;
                } else {
                    $error = "Gagal mengupload foto!";
                }
            } else {
                $error = "Format foto tidak valid! Gunakan JPG, PNG, atau GIF.";
            }
        }

        if (empty($error)) {
            $stmt = $conn->prepare("UPDATE users SET nama_lengkap = ?, tanggal_lahir = ?, foto_profil = ?, alamat = ?, kota = ?, provinsi = ?, kode_pos = ? WHERE id = ?");
            $stmt->bind_param("sssssssi", $nama_lengkap, $tanggal_lahir, $foto_profil, $alamat, $kota, $provinsi, $kode_pos, $_SESSION['user_id']);

            if ($stmt->execute()) {
                $success = "Profil berhasil diperbarui!";
                $user['nama_lengkap'] = $nama_lengkap;
                $user['tanggal_lahir'] = $tanggal_lahir;
                $user['foto_profil'] = $foto_profil;
                $user['alamat'] = $alamat;
                $user['kota'] = $kota;
                $user['provinsi'] = $provinsi;
                $user['kode_pos'] = $kode_pos;
            } else {
                $error = "Gagal memperbarui profil!";
            }
            $stmt->close();
        }
    } elseif (isset($_POST['update_security'])) {
        // Update keamanan (email/phone dan password)
        $new_email_phone = trim($_POST['email_phone']);
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];

        if (empty($current_password)) {
            $error = "Password saat ini harus diisi!";
        } else {
            // Verifikasi password saat ini
            $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
            $stmt->bind_param("i", $_SESSION['user_id']);
            $stmt->execute();
            $result = $stmt->get_result();
            $user_data = $result->fetch_assoc();
            $stmt->close();

            if (!password_verify($current_password, $user_data['password'])) {
                $error = "Password saat ini salah!";
            } else {
                // Cek apakah email/phone baru sudah digunakan
                if ($new_email_phone != $user['email_phone']) {
                    $stmt = $conn->prepare("SELECT id FROM users WHERE email_phone = ? AND id != ?");
                    $stmt->bind_param("si", $new_email_phone, $_SESSION['user_id']);
                    $stmt->execute();
                    $result = $stmt->get_result();

                    if ($result->num_rows > 0) {
                        $error = "Email/Nomor telepon sudah digunakan!";
                    }
                    $stmt->close();
                }

                // Update password jika diisi
                if (empty($error)) {
                    if (!empty($new_password)) {
                        if ($new_password !== $confirm_password) {
                            $error = "Password baru tidak sama!";
                        } elseif (strlen($new_password) < 6) {
                            $error = "Password minimal 6 karakter!";
                        } else {
                            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                            $stmt = $conn->prepare("UPDATE users SET email_phone = ?, password = ? WHERE id = ?");
                            $stmt->bind_param("ssi", $new_email_phone, $hashed_password, $_SESSION['user_id']);
                        }
                    } else {
                        $stmt = $conn->prepare("UPDATE users SET email_phone = ? WHERE id = ?");
                        $stmt->bind_param("si", $new_email_phone, $_SESSION['user_id']);
                    }

                    if (empty($error) && $stmt->execute()) {
                        $success = "Keamanan akun berhasil diperbarui!";
                        $_SESSION['email_phone'] = $new_email_phone;
                        $user['email_phone'] = $new_email_phone;
                    } elseif (empty($error)) {
                        $error = "Gagal memperbarui keamanan akun!";
                    }

                    if (isset($stmt)) $stmt->close();
                }
            }
        }
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan - My Money</title>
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
            <a href="edit_profile.php" class="menu-item active">
                <i class="bi bi-gear-fill menu-icon"></i>
                <span>Pengaturan</span>
            </a>
            <a href="bantuan.php" class="menu-item">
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
            <h1>Pengaturan Akun</h1>
            <p>Kelola profil dan keamanan akun Anda</p>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <!-- Tabs Navigation -->
        <div class="tabs-container">
            <div class="tabs-nav">
                <button class="tab-btn active" onclick="switchTab('profile')">
                    <i class="bi bi-person-fill tab-icon"></i>
                    <span>Profil</span>
                </button>
                <button class="tab-btn" onclick="switchTab('security')">
                    <i class="bi bi-shield-lock-fill tab-icon"></i>
                    <span>Keamanan</span>
                </button>
            </div>
        </div>

        <!-- Foto Profil Preview -->
        <div class="profile-preview">
            <div class="profile-photo-wrapper">
                <div class="profile-photo">
                    <?php if ($user['foto_profil'] && file_exists($user['foto_profil'])): ?>
                        <img src="<?php echo htmlspecialchars($user['foto_profil']); ?>" alt="Foto Profil" id="preview-img">
                    <?php else: ?>
                        <div class="no-photo" id="preview-initial"><?php echo strtoupper(substr($user['nama_lengkap'], 0, 2)); ?></div>
                    <?php endif; ?>
                    <div class="photo-overlay">
                        <i class="bi bi-camera-fill"></i>
                    </div>
                </div>
                <div class="photo-badge">
                    <span class="badge-verified">
                        <i class="bi bi-check-circle-fill"></i> Verified
                    </span>
                </div>
            </div>
            <div class="profile-info">
                <h2><?php echo htmlspecialchars($user['nama_lengkap']); ?></h2>
                <p class="user-email"><?php echo htmlspecialchars($user['email_phone']); ?></p>
                <div class="user-meta">
                    <span class="meta-item">
                        <i class="bi bi-calendar-check"></i>
                        Bergabung <?php echo date('d M Y', strtotime($user['created_at'] ?? 'now')); ?>
                    </span>
                    <span class="meta-item">
                        <i class="bi bi-fingerprint"></i>
                        ID: <?php echo $user['nomor_seri']; ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- Tab Content: Profil -->
        <div id="profile-tab" class="tab-content active">
            <div class="settings-card">
                <div class="card-header">
                    <h3><i class="bi bi-person-lines-fill"></i> Informasi Pribadi</h3>
                    <p>Kelola informasi profil Anda</p>
                </div>
                <form method="POST" action="" enctype="multipart/form-data" class="modern-form">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="nama_lengkap">
                                <i class="bi bi-person-fill label-icon"></i>
                                Nama Lengkap
                            </label>
                            <input type="text" id="nama_lengkap" name="nama_lengkap" value="<?php echo htmlspecialchars($user['nama_lengkap']); ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="tanggal_lahir">
                                <i class="bi bi-cake2-fill label-icon"></i>
                                Tanggal Lahir
                            </label>
                            <input type="date" id="tanggal_lahir" name="tanggal_lahir" value="<?php echo $user['tanggal_lahir']; ?>" required>
                        </div>
                    </div>

                    <div class="form-group upload-section">
                        <label for="foto_profil">
                            <i class="bi bi-camera-fill label-icon"></i>
                            Foto Profil
                        </label>
                        <div class="upload-area">
                            <input type="file" id="foto_profil" name="foto_profil" accept="image/*" onchange="previewImage(event)" hidden>
                            <label for="foto_profil" class="upload-btn">
                                <i class="bi bi-cloud-upload-fill"></i>
                                <span>Pilih Foto</span>
                            </label>
                            <small>JPG, PNG, atau GIF. Maksimal 2MB</small>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="alamat">
                            <i class="bi bi-geo-alt-fill label-icon"></i>
                            Alamat Lengkap
                        </label>
                        <textarea id="alamat" name="alamat" rows="3" placeholder="Jl. Contoh No. 123"><?php echo htmlspecialchars($user['alamat'] ?? ''); ?></textarea>
                    </div>

                    <div class="form-grid">
                        <div class="form-group">
                            <label for="kota">
                                <i class="bi bi-building-fill label-icon"></i>
                                Kota/Kabupaten
                            </label>
                            <input type="text" id="kota" name="kota" value="<?php echo htmlspecialchars($user['kota'] ?? ''); ?>" placeholder="Kendari">
                        </div>

                        <div class="form-group">
                            <label for="provinsi">
                                <i class="bi bi-map-fill label-icon"></i>
                                Provinsi
                            </label>
                            <input type="text" id="provinsi" name="provinsi" value="<?php echo htmlspecialchars($user['provinsi'] ?? ''); ?>" placeholder="Sulawesi Tenggara">
                        </div>
                    </div>

                    <div class="form-group" style="max-width: 300px;">
                        <label for="kode_pos">
                            <i class="bi bi-mailbox label-icon"></i>
                            Kode Pos
                        </label>
                        <input type="text" id="kode_pos" name="kode_pos" value="<?php echo htmlspecialchars($user['kode_pos'] ?? ''); ?>" placeholder="93111" maxlength="10">
                    </div>

                    <div class="form-actions">
                        <button type="submit" name="update_profile" class="btn-save">
                            <i class="bi bi-save-fill"></i>
                            Simpan Perubahan
                        </button>
                        <a href="dashboard.php" class="btn-cancel">
                            <i class="bi bi-x-circle"></i>
                            Batal
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Tab Content: Keamanan -->
        <div id="security-tab" class="tab-content">
            <div class="settings-card">
                <div class="card-header">
                    <h3><i class="bi bi-shield-lock-fill"></i> Keamanan Akun</h3>
                    <p>Kelola kredensial dan keamanan akun Anda</p>
                </div>

                <div class="security-info">
                    <div class="info-card">
                        <i class="bi bi-envelope-fill info-icon"></i>
                        <div>
                            <strong>Email/Nomor Telepon</strong>
                            <p><?php echo htmlspecialchars($user['email_phone']); ?></p>
                        </div>
                    </div>
                    <div class="info-card">
                        <i class="bi bi-key-fill info-icon"></i>
                        <div>
                            <strong>Password</strong>
                            <p>••••••••••</p>
                        </div>
                    </div>
                </div>

                <form method="POST" action="" class="modern-form">
                    <div class="form-section">
                        <h4><i class="bi bi-telephone-fill"></i> Update Email/Nomor Telepon</h4>
                        <div class="form-group">
                            <label for="email_phone">
                                <i class="bi bi-at label-icon"></i>
                                Email atau Nomor Telepon Baru
                            </label>
                            <input type="text" id="email_phone" name="email_phone" value="<?php echo htmlspecialchars($user['email_phone']); ?>" required>
                        </div>
                    </div>

                    <div class="form-section">
                        <h4><i class="bi bi-lock-fill"></i> Ganti Password</h4>
                        <div class="alert-info">
                            <i class="bi bi-info-circle-fill"></i> Kosongkan jika tidak ingin mengubah password
                        </div>

                        <div class="form-group">
                            <label for="new_password">
                                <i class="bi bi-key-fill label-icon"></i>
                                Password Baru
                            </label>
                            <input type="password" id="new_password" name="new_password" placeholder="Minimal 6 karakter">
                        </div>

                        <div class="form-group">
                            <label for="confirm_password">
                                <i class="bi bi-check2-circle label-icon"></i>
                                Konfirmasi Password Baru
                            </label>
                            <input type="password" id="confirm_password" name="confirm_password" placeholder="Ulangi password baru">
                        </div>
                    </div>

                    <div class="form-section verification-section">
                        <h4><i class="bi bi-shield-check"></i> Verifikasi Identitas</h4>
                        <div class="alert-warning">
                            <i class="bi bi-exclamation-triangle-fill"></i> Masukkan password saat ini untuk melanjutkan
                        </div>
                        <div class="form-group">
                            <label for="current_password">
                                <i class="bi bi-unlock-fill label-icon"></i>
                                Password Saat Ini
                            </label>
                            <input type="password" id="current_password" name="current_password" required placeholder="Masukkan password untuk konfirmasi">
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" name="update_security" class="btn-save">
                            <i class="bi bi-shield-check"></i>
                            Perbarui Keamanan
                        </button>
                        <a href="dashboard.php" class="btn-cancel">
                            <i class="bi bi-x-circle"></i>
                            Batal
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Switch Tabs
        function switchTab(tabName) {
            // Hide all tabs
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });

            // Remove active from all buttons
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.classList.remove('active');
            });

            // Show selected tab
            document.getElementById(tabName + '-tab').classList.add('active');

            // Add active to clicked button
            event.target.closest('.tab-btn').classList.add('active');
        }

        // Preview Image
        function previewImage(event) {
            const file = event.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const previewImg = document.getElementById('preview-img');
                    const previewInitial = document.getElementById('preview-initial');

                    if (previewImg) {
                        previewImg.src = e.target.result;
                    } else if (previewInitial) {
                        previewInitial.outerHTML = '<img src="' + e.target.result + '" alt="Foto Profil" id="preview-img">';
                    }
                }
                reader.readAsDataURL(file);
            }
        }
    </script>
</body>

</html>