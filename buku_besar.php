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

// Ambil daftar akun yang memiliki transaksi
$selected_akun = isset($_GET['akun_id']) ? intval($_GET['akun_id']) : 0;
$selected_bulan = isset($_GET['bulan']) ? $_GET['bulan'] : date('Y-m');

// Query untuk mendapatkan akun dengan transaksi
$query_akun = "SELECT DISTINCT a.* 
               FROM akun a
               INNER JOIN detail_jurnal dj ON a.id = dj.akun_id
               INNER JOIN jurnal j ON dj.jurnal_id = j.id
               WHERE j.user_id = ?
               ORDER BY a.kode_akun";
$stmt = $conn->prepare($query_akun);
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$akun_list = $stmt->get_result();
$stmt->close();

// Ambil daftar bulan yang memiliki transaksi
$query_bulan = "SELECT DISTINCT DATE_FORMAT(j.tanggal, '%Y-%m') as bulan
                FROM jurnal j
                WHERE j.user_id = ?
                ORDER BY bulan DESC";
$stmt = $conn->prepare($query_bulan);
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$bulan_list = $stmt->get_result();
$stmt->close();

// Jika ada akun yang dipilih, ambil detail transaksinya
$transaksi_list = null;
$akun_info = null;
$saldo_awal = 0;
$saldo_berjalan = 0;

if ($selected_akun > 0) {
    // Ambil info akun
    $stmt = $conn->prepare("SELECT * FROM akun WHERE id = ?");
    $stmt->bind_param("i", $selected_akun);
    $stmt->execute();
    $akun_info = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    // Hitung saldo awal (saldo dari bulan-bulan sebelumnya)
    $query_saldo_awal = "SELECT 
                            COALESCE(SUM(dj.debit), 0) as total_debit,
                            COALESCE(SUM(dj.kredit), 0) as total_kredit
                        FROM detail_jurnal dj
                        INNER JOIN jurnal j ON dj.jurnal_id = j.id
                        WHERE dj.akun_id = ? 
                        AND j.user_id = ?
                        AND DATE_FORMAT(j.tanggal, '%Y-%m') < ?";
    $stmt = $conn->prepare($query_saldo_awal);
    $stmt->bind_param("iis", $selected_akun, $_SESSION['user_id'], $selected_bulan);
    $stmt->execute();
    $result_saldo = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    // Hitung saldo awal berdasarkan saldo normal akun
    if ($akun_info['saldo_normal'] == 'debit') {
        $saldo_awal = $result_saldo['total_debit'] - $result_saldo['total_kredit'];
    } else {
        $saldo_awal = $result_saldo['total_kredit'] - $result_saldo['total_debit'];
    }

    $saldo_berjalan = $saldo_awal;

    // Ambil transaksi untuk akun ini pada bulan yang dipilih
    $query_transaksi = "SELECT j.nomor_jurnal, j.tanggal, j.keterangan, dj.debit, dj.kredit, dj.id as detail_id
                        FROM detail_jurnal dj
                        INNER JOIN jurnal j ON dj.jurnal_id = j.id
                        WHERE dj.akun_id = ? 
                        AND j.user_id = ?
                        AND DATE_FORMAT(j.tanggal, '%Y-%m') = ?
                        ORDER BY j.tanggal ASC, j.id ASC";
    $stmt = $conn->prepare($query_transaksi);
    $stmt->bind_param("iis", $selected_akun, $_SESSION['user_id'], $selected_bulan);
    $stmt->execute();
    $transaksi_list = $stmt->get_result();
    $stmt->close();
}

$conn->close();

// Format nama bulan dalam bahasa Indonesia
$bulan_indo = [
    '01' => 'Januari',
    '02' => 'Februari',
    '03' => 'Maret',
    '04' => 'April',
    '05' => 'Mei',
    '06' => 'Juni',
    '07' => 'Juli',
    '08' => 'Agustus',
    '09' => 'September',
    '10' => 'Oktober',
    '11' => 'November',
    '12' => 'Desember'
];

function formatBulan($bulan_str)
{
    global $bulan_indo;
    $parts = explode('-', $bulan_str);
    return $bulan_indo[$parts[1]] . ' ' . $parts[0];
}

function getBulanSebelumnya($bulan_str)
{
    global $bulan_indo;
    $date = new DateTime($bulan_str . '-01');
    $date->modify('-1 month');
    $parts = explode('-', $date->format('Y-m'));
    return $bulan_indo[$parts[1]] . ' ' . $parts[0];
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buku Besar - My Money</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>

<body class="dashboard-page">
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <img src="My Money.svg" alt="My Money" class="sidebar-logo">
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
            <a href="buku_besar.php" class="menu-item active">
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
            <h1>Buku Besar (General Ledger)</h1>
            <p>Lihat detail transaksi per akun per bulan</p>
        </div>

        <!-- Filter Akun dan Bulan -->
        <div class="filter-container">
            <div class="filter-box">
                <label for="filterAkun">
                    <i class="bi bi-funnel-fill"></i> Pilih Akun:
                </label>
                <select id="filterAkun" class="akun-filter">
                    <option value="">-- Pilih Akun untuk Melihat Buku Besar --</option>
                    <?php
                    $akun_list->data_seek(0);
                    while ($akun = $akun_list->fetch_assoc()):
                    ?>
                        <option value="<?php echo $akun['id']; ?>" <?php echo ($selected_akun == $akun['id']) ? 'selected' : ''; ?>>
                            <?php echo $akun['kode_akun']; ?> - <?php echo $akun['nama_akun']; ?> (<?php echo ucfirst($akun['kategori']); ?>)
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="filter-box">
                <label for="filterBulan">
                    <i class="bi bi-calendar-fill"></i> Pilih Bulan:
                </label>
                <select id="filterBulan" class="akun-filter">
                    <option value="">-- Pilih Bulan --</option>
                    <?php
                    $bulan_list->data_seek(0);
                    while ($bulan = $bulan_list->fetch_assoc()):
                    ?>
                        <option value="<?php echo $bulan['bulan']; ?>" <?php echo ($selected_bulan == $bulan['bulan']) ? 'selected' : ''; ?>>
                            <?php echo formatBulan($bulan['bulan']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
        </div>

        <?php if ($akun_info): ?>
            <!-- Info Akun -->
            <div class="akun-info-card">
                <div class="akun-header">
                    <div>
                        <h2><?php echo $akun_info['kode_akun']; ?> - <?php echo $akun_info['nama_akun']; ?></h2>
                        <p>
                            <span class="badge badge-<?php echo $akun_info['kategori']; ?>">
                                <?php echo strtoupper($akun_info['kategori']); ?>
                            </span>
                            <?php
                            // Tentukan saldo masuk dan keluar berdasarkan kategori akun
                            if ($akun_info['saldo_normal'] == 'debit') {
                                echo '<span class="badge badge-saldo-masuk">Saldo Masuk: DEBIT</span>';
                                echo '<span class="badge badge-saldo-keluar">Saldo Keluar: KREDIT</span>';
                            } else {
                                echo '<span class="badge badge-saldo-masuk">Saldo Masuk: KREDIT</span>';
                                echo '<span class="badge badge-saldo-keluar">Saldo Keluar: DEBIT</span>';
                            }
                            ?>
                            <span class="badge badge-bulan">
                                <i class="bi bi-calendar-check"></i> <?php echo formatBulan($selected_bulan); ?>
                            </span>
                        </p>
                    </div>
                </div>
            </div>

            <!-- Tabel Buku Besar -->
            <div class="table-container">
                <h3><i class="bi bi-list-check"></i> Transaksi Akun - <?php echo formatBulan($selected_bulan); ?></h3>
                <div class="table-responsive">
                    <table class="ledger-table">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>No. Jurnal</th>
                                <th>Keterangan</th>
                                <th>Debit</th>
                                <th>Kredit</th>
                                <th>Saldo</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($saldo_awal != 0): ?>
                                <!-- Baris Saldo Awal -->
                                <tr class="saldo-awal-row">
                                    <td colspan="3" class="text-left">
                                        <strong><i class="bi bi-arrow-down-circle"></i> Saldo Awal (Dari <?php echo getBulanSebelumnya($selected_bulan); ?>)</strong>
                                    </td>
                                    <td class="text-right"></td>
                                    <td class="text-right"></td>
                                    <td class="text-right saldo-cell <?php echo ($saldo_awal < 0) ? 'saldo-negatif' : ''; ?>">
                                        <strong>
                                            <?php if ($saldo_awal < 0): ?>
                                                - Rp <?php echo number_format(abs($saldo_awal), 0, ',', '.'); ?>
                                            <?php else: ?>
                                                Rp <?php echo number_format($saldo_awal, 0, ',', '.'); ?>
                                            <?php endif; ?>
                                        </strong>
                                    </td>
                                </tr>
                            <?php endif; ?>

                            <?php if ($transaksi_list && $transaksi_list->num_rows > 0): ?>
                                <?php while ($row = $transaksi_list->fetch_assoc()): ?>
                                    <?php
                                    // Hitung saldo berjalan berdasarkan saldo normal
                                    if ($akun_info['saldo_normal'] == 'debit') {
                                        $saldo_berjalan = $saldo_berjalan + $row['debit'] - $row['kredit'];
                                    } else {
                                        $saldo_berjalan = $saldo_berjalan + $row['kredit'] - $row['debit'];
                                    }
                                    ?>
                                    <tr>
                                        <td><?php echo date('d/m/Y', strtotime($row['tanggal'])); ?></td>
                                        <td><strong><?php echo $row['nomor_jurnal']; ?></strong></td>
                                        <td><?php echo htmlspecialchars($row['keterangan']); ?></td>
                                        <td class="text-right text-success">
                                            <?php if ($row['debit'] > 0): ?>
                                                <strong>Rp <?php echo number_format($row['debit'], 0, ',', '.'); ?></strong>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-right text-danger">
                                            <?php if ($row['kredit'] > 0): ?>
                                                <strong>Rp <?php echo number_format($row['kredit'], 0, ',', '.'); ?></strong>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-right saldo-cell <?php echo ($saldo_berjalan < 0) ? 'saldo-negatif' : ''; ?>">
                                            <strong>
                                                <?php if ($saldo_berjalan < 0): ?>
                                                    - Rp <?php echo number_format(abs($saldo_berjalan), 0, ',', '.'); ?>
                                                <?php else: ?>
                                                    Rp <?php echo number_format($saldo_berjalan, 0, ',', '.'); ?>
                                                <?php endif; ?>
                                            </strong>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                                <tr class="total-row">
                                    <td colspan="3" class="text-right"><strong>SALDO AKHIR <?php echo strtoupper(formatBulan($selected_bulan)); ?>:</strong></td>
                                    <td></td>
                                    <td></td>
                                    <td class="text-right">
                                        <strong class="saldo-akhir <?php echo ($saldo_berjalan < 0) ? 'saldo-negatif' : ''; ?>">
                                            <?php if ($saldo_berjalan < 0): ?>
                                                - Rp <?php echo number_format(abs($saldo_berjalan), 0, ',', '.'); ?>
                                            <?php else: ?>
                                                Rp <?php echo number_format($saldo_berjalan, 0, ',', '.'); ?>
                                            <?php endif; ?>
                                        </strong>
                                    </td>
                                </tr>
                            <?php elseif ($saldo_awal != 0): ?>
                                <tr>
                                    <td colspan="6" class="text-center" style="padding: 20px;">
                                        <i class="bi bi-info-circle"></i> Tidak ada transaksi baru pada bulan ini
                                    </td>
                                </tr>
                                <tr class="total-row">
                                    <td colspan="3" class="text-right"><strong>SALDO AKHIR <?php echo strtoupper(formatBulan($selected_bulan)); ?>:</strong></td>
                                    <td></td>
                                    <td></td>
                                    <td class="text-right">
                                        <strong class="saldo-akhir <?php echo ($saldo_berjalan < 0) ? 'saldo-negatif' : ''; ?>">
                                            <?php if ($saldo_berjalan < 0): ?>
                                                - Rp <?php echo number_format(abs($saldo_berjalan), 0, ',', '.'); ?>
                                            <?php else: ?>
                                                Rp <?php echo number_format($saldo_berjalan, 0, ',', '.'); ?>
                                            <?php endif; ?>
                                        </strong>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center">
                                        <i class="bi bi-inbox"></i> Tidak ada transaksi untuk akun ini pada bulan yang dipilih
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php else: ?>
            <!-- Empty State -->
            <div class="empty-state">
                <i class="bi bi-book"></i>
                <h3>Pilih Akun dan Bulan untuk Melihat Buku Besar</h3>
                <p>Pilih akun dan bulan dari dropdown di atas untuk melihat detail transaksi per akun</p>
            </div>
        <?php endif; ?>
    </div>

    <script>
        // JavaScript untuk menangani perubahan filter
        const filterAkun = document.getElementById('filterAkun');
        const filterBulan = document.getElementById('filterBulan');

        function updateURL() {
            const akunId = filterAkun.value;
            const bulan = filterBulan.value;

            if (akunId && bulan) {
                window.location.href = `buku_besar.php?akun_id=${akunId}&bulan=${bulan}`;
            }
        }

        filterAkun.addEventListener('change', updateURL);
        filterBulan.addEventListener('change', updateURL);
    </script>
</body>

</html>