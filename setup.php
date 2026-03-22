<?php
// File untuk setup atau update database otomatis
// Jalankan file ini sekali untuk membuat/update struktur database

require_once 'config.php';

$messages = [];

try {
    $conn = getConnection();

    // 1. Cek dan tambahkan kolom nomor_seri jika belum ada
    $result = $conn->query("SHOW COLUMNS FROM users LIKE 'nomor_seri'");
    if ($result->num_rows == 0) {
        $conn->query("ALTER TABLE users ADD COLUMN nomor_seri VARCHAR(12) UNIQUE AFTER id");
        $messages[] = "✅ Kolom 'nomor_seri' berhasil ditambahkan ke tabel users";

        // Update nomor_seri untuk user yang sudah ada
        $result_users = $conn->query("SELECT id, created_at FROM users WHERE nomor_seri IS NULL OR nomor_seri = ''");
        if ($result_users->num_rows > 0) {
            while ($user = $result_users->fetch_assoc()) {
                $nomor_urut = str_pad($user['id'], 3, '0', STR_PAD_LEFT);
                $nomor_seri = date('Ymd', strtotime($user['created_at'])) . $nomor_urut . rand(0, 9);

                $stmt = $conn->prepare("UPDATE users SET nomor_seri = ? WHERE id = ?");
                $stmt->bind_param("si", $nomor_seri, $user['id']);
                $stmt->execute();
                $stmt->close();
            }
            $messages[] = "✅ Nomor seri berhasil digenerate untuk " . $result_users->num_rows . " user";
        }
    } else {
        $messages[] = "ℹ️ Kolom 'nomor_seri' sudah ada";
    }

    // 2. Tambahkan kolom nama_lengkap jika belum ada
    $result = $conn->query("SHOW COLUMNS FROM users LIKE 'nama_lengkap'");
    if ($result->num_rows == 0) {
        $conn->query("ALTER TABLE users ADD COLUMN nama_lengkap VARCHAR(100) DEFAULT 'User' AFTER nomor_seri");
        $messages[] = "✅ Kolom 'nama_lengkap' berhasil ditambahkan";

        // Update nama untuk user yang sudah ada
        $conn->query("UPDATE users SET nama_lengkap = CONCAT('User ', id) WHERE nama_lengkap IS NULL OR nama_lengkap = ''");
    } else {
        $messages[] = "ℹ️ Kolom 'nama_lengkap' sudah ada";
    }

    // 3. Tambahkan kolom foto_profil jika belum ada
    $result = $conn->query("SHOW COLUMNS FROM users LIKE 'foto_profil'");
    if ($result->num_rows == 0) {
        $conn->query("ALTER TABLE users ADD COLUMN foto_profil VARCHAR(255) DEFAULT NULL AFTER tanggal_lahir");
        $messages[] = "✅ Kolom 'foto_profil' berhasil ditambahkan";
    } else {
        $messages[] = "ℹ️ Kolom 'foto_profil' sudah ada";
    }

    // 4. Tambahkan kolom alamat jika belum ada
    $result = $conn->query("SHOW COLUMNS FROM users LIKE 'alamat'");
    if ($result->num_rows == 0) {
        $conn->query("ALTER TABLE users ADD COLUMN alamat TEXT DEFAULT NULL AFTER foto_profil");
        $messages[] = "✅ Kolom 'alamat' berhasil ditambahkan";
    } else {
        $messages[] = "ℹ️ Kolom 'alamat' sudah ada";
    }

    // 5. Tambahkan kolom kota jika belum ada
    $result = $conn->query("SHOW COLUMNS FROM users LIKE 'kota'");
    if ($result->num_rows == 0) {
        $conn->query("ALTER TABLE users ADD COLUMN kota VARCHAR(100) DEFAULT NULL AFTER alamat");
        $messages[] = "✅ Kolom 'kota' berhasil ditambahkan";
    } else {
        $messages[] = "ℹ️ Kolom 'kota' sudah ada";
    }

    // 6. Tambahkan kolom provinsi jika belum ada
    $result = $conn->query("SHOW COLUMNS FROM users LIKE 'provinsi'");
    if ($result->num_rows == 0) {
        $conn->query("ALTER TABLE users ADD COLUMN provinsi VARCHAR(100) DEFAULT NULL AFTER kota");
        $messages[] = "✅ Kolom 'provinsi' berhasil ditambahkan";
    } else {
        $messages[] = "ℹ️ Kolom 'provinsi' sudah ada";
    }

    // 7. Tambahkan kolom kode_pos jika belum ada
    $result = $conn->query("SHOW COLUMNS FROM users LIKE 'kode_pos'");
    if ($result->num_rows == 0) {
        $conn->query("ALTER TABLE users ADD COLUMN kode_pos VARCHAR(10) DEFAULT NULL AFTER provinsi");
        $messages[] = "✅ Kolom 'kode_pos' berhasil ditambahkan";
    } else {
        $messages[] = "ℹ️ Kolom 'kode_pos' sudah ada";
    }

    // 8. Cek dan buat tabel transaksi jika belum ada
    $result = $conn->query("SHOW TABLES LIKE 'transaksi'");
    if ($result->num_rows == 0) {
        $sql = "CREATE TABLE transaksi (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            tanggal DATE NOT NULL,
            keterangan TEXT NOT NULL,
            jenis_transaksi ENUM('kas', 'piutang', 'hutang', 'pembayaran', 'pembelian', 'beban') NOT NULL,
            detail_beban VARCHAR(255) DEFAULT NULL,
            debit DECIMAL(15, 2) DEFAULT 0.00,
            kredit DECIMAL(15, 2) DEFAULT 0.00,
            saldo DECIMAL(15, 2) DEFAULT 0.00,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

        if ($conn->query($sql)) {
            $messages[] = "✅ Tabel 'transaksi' berhasil dibuat";

            // Tambahkan index
            $conn->query("CREATE INDEX idx_user_id ON transaksi(user_id)");
            $conn->query("CREATE INDEX idx_tanggal ON transaksi(tanggal)");
            $conn->query("CREATE INDEX idx_jenis_transaksi ON transaksi(jenis_transaksi)");
            $messages[] = "✅ Index berhasil ditambahkan ke tabel transaksi";
        }
    } else {
        $messages[] = "ℹ️ Tabel 'transaksi' sudah ada";
    }

    // 9. Hapus tabel lama jika ada
    $result = $conn->query("SHOW TABLES LIKE 'transaksi_keuangan'");
    if ($result->num_rows > 0) {
        $conn->query("DROP TABLE transaksi_keuangan");
        $messages[] = "✅ Tabel lama 'transaksi_keuangan' berhasil dihapus";
    }

    $conn->close();
    $success = true;
} catch (Exception $e) {
    $messages[] = "❌ Error: " . $e->getMessage();
    $success = false;
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup Database - My Money</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .container {
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            max-width: 600px;
            width: 100%;
        }

        h1 {
            color: #667eea;
            margin-bottom: 10px;
            text-align: center;
        }

        .subtitle {
            text-align: center;
            color: #666;
            margin-bottom: 30px;
            font-size: 14px;
        }

        .message-box {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .message-box p {
            padding: 10px;
            margin-bottom: 10px;
            border-radius: 5px;
            font-size: 14px;
            line-height: 1.6;
        }

        .message-box p:last-child {
            margin-bottom: 0;
        }

        .success-msg {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }

        .info-msg {
            background: #d1ecf1;
            color: #0c5460;
            border-left: 4px solid #17a2b8;
        }

        .error-msg {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid #dc3545;
        }

        .status {
            text-align: center;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 18px;
            font-weight: 600;
        }

        .status.success {
            background: #d4edda;
            color: #155724;
        }

        .status.error {
            background: #f8d7da;
            color: #721c24;
        }

        .btn-container {
            text-align: center;
            margin-top: 30px;
        }

        .btn {
            display: inline-block;
            padding: 12px 30px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            transition: transform 0.2s;
        }

        .btn:hover {
            transform: translateY(-2px);
        }

        .warning {
            background: #fff3cd;
            border: 1px solid #ffc107;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            color: #856404;
            font-size: 14px;
        }
    </style>
</head>

<body>
    <div class="container">
        <h1>🛠️ Setup Database</h1>
        <p class="subtitle">My Money - Aplikasi Manajemen Keuangan</p>

        <?php if ($success): ?>
            <div class="status success">
                ✅ Setup Database Berhasil!
            </div>
        <?php else: ?>
            <div class="status error">
                ❌ Setup Database Gagal!
            </div>
        <?php endif; ?>

        <div class="message-box">
            <?php foreach ($messages as $message): ?>
                <?php
                $class = 'info-msg';
                if (strpos($message, '✅') !== false) {
                    $class = 'success-msg';
                } elseif (strpos($message, '❌') !== false) {
                    $class = 'error-msg';
                }
                ?>
                <p class="<?php echo $class; ?>"><?php echo $message; ?></p>
            <?php endforeach; ?>
        </div>

        <?php if ($success): ?>
            <div class="warning">
                <strong>⚠️ Penting:</strong> Untuk keamanan, sebaiknya hapus atau rename file <strong>setup.php</strong> ini setelah setup selesai!
            </div>

            <div class="btn-container">
                <a href="index.php" class="btn">Mulai Menggunakan My Money</a>
            </div>
        <?php else: ?>
            <div class="btn-container">
                <a href="setup.php" class="btn">Coba Lagi</a>
            </div>
        <?php endif; ?>
    </div>
</body>

</html>