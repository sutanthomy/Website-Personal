<?php
// TAMBAHAN: Handler untuk AJAX request detail jurnal
if (isset($_GET['get_detail']) && session_id() == '') {
    // Mulai session dan config HANYA untuk request AJAX ini
    require_once 'config.php';
    startSession();

    if (isLoggedIn()) {
        $conn = getConnection();
        $jurnal_id = intval($_GET['get_detail']);
        $user_id = $_SESSION['user_id'];
        $data = ['jurnal' => null, 'details' => []];

        // Ambil data master jurnal
        $stmt_jurnal = $conn->prepare("SELECT id, tanggal, keterangan FROM jurnal WHERE id = ? AND user_id = ?");
        $stmt_jurnal->bind_param("ii", $jurnal_id, $user_id);
        $stmt_jurnal->execute();
        $jurnal_result = $stmt_jurnal->get_result();

        if ($jurnal_result->num_rows > 0) {
            $data['jurnal'] = $jurnal_result->fetch_assoc();

            // Ambil data detail jurnal
            $stmt_detail = $conn->prepare("SELECT akun_id, debit, kredit FROM detail_jurnal WHERE jurnal_id = ?");
            $stmt_detail->bind_param("i", $jurnal_id);
            $stmt_detail->execute();
            $data['details'] = $stmt_detail->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt_detail->close();
        }
        $stmt_jurnal->close();
        $conn->close();

        header('Content-Type: application/json');
        echo json_encode($data);
        exit; // Hentikan eksekusi sisa halaman
    } else {
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Unauthorized']);
        exit;
    }
}

// ... KODE LAMA ANDA DIMULAI DARI SINI ...
require_once 'config.php';
startSession();

// Harus login untuk mengakses dashboard
if (!isLoggedIn()) {
    redirect('login.php');
}

$conn = getConnection();
$success = '';
$error = '';

// Ambil data user
$stmt = $conn->prepare("SELECT nomor_seri, nama_lengkap, email_phone, foto_profil FROM users WHERE id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Ambil daftar akun
$akun_list = $conn->query("SELECT * FROM akun WHERE is_active = 1 ORDER BY kode_akun");

// Handle tambah jurnal
// PHP akan mencari 'tanggal' dari input tersembunyi (yyyy-mm-dd)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_jurnal'])) {
    $tanggal = $_POST['tanggal']; // Ini dari input hidden 'tanggal'
    $keterangan = trim($_POST['keterangan']);
    $akun_debit = $_POST['akun_debit'];
    $jumlah_debit = $_POST['jumlah_debit'];
    $akun_kredit = $_POST['akun_kredit'];
    $jumlah_kredit = $_POST['jumlah_kredit'];

    // Validasi: Debit harus sama dengan Kredit
    $total_debit = array_sum($jumlah_debit);
    $total_kredit = array_sum($jumlah_kredit);

    if ($total_debit != $total_kredit) {
        $error = "Total Debit (Rp " . number_format($total_debit, 0, ',', '.') . ") harus sama dengan Total Kredit (Rp " . number_format($total_kredit, 0, ',', '.') . ")!";
    } elseif ($total_debit == 0) {
        $error = "Jumlah transaksi tidak boleh nol!";
    } else {
        // Generate nomor jurnal
        $tahun_bulan = date('Ym', strtotime($tanggal));
        $stmt = $conn->prepare("SELECT COUNT(*) as jumlah FROM jurnal WHERE user_id = ? AND DATE_FORMAT(tanggal, '%Y%m') = ?");
        $stmt->bind_param("is", $_SESSION['user_id'], $tahun_bulan);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        $nomor_urut = $result['jumlah'] + 1;
        $nomor_jurnal = 'JRN-' . $tahun_bulan . '-' . str_pad($nomor_urut, 4, '0', STR_PAD_LEFT);
        $stmt->close();

        // Insert jurnal
        $stmt = $conn->prepare("INSERT INTO jurnal (user_id, nomor_jurnal, tanggal, keterangan, total_debit, total_kredit) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("isssdd", $_SESSION['user_id'], $nomor_jurnal, $tanggal, $keterangan, $total_debit, $total_kredit);

        if ($stmt->execute()) {
            $jurnal_id = $stmt->insert_id;
            $stmt->close();

            // Insert detail debit
            foreach ($akun_debit as $key => $akun_id) {
                if ($jumlah_debit[$key] > 0) {
                    $stmt = $conn->prepare("INSERT INTO detail_jurnal (jurnal_id, akun_id, debit, kredit) VALUES (?, ?, ?, 0)");
                    $stmt->bind_param("iid", $jurnal_id, $akun_id, $jumlah_debit[$key]);
                    $stmt->execute();
                    $stmt->close();
                }
            }

            // Insert detail kredit
            foreach ($akun_kredit as $key => $akun_id) {
                if ($jumlah_kredit[$key] > 0) {
                    $stmt = $conn->prepare("INSERT INTO detail_jurnal (jurnal_id, akun_id, debit, kredit) VALUES (?, ?, 0, ?)");
                    $stmt->bind_param("iid", $jurnal_id, $akun_id, $jumlah_kredit[$key]);
                    $stmt->execute();
                    $stmt->close();
                }
            }

            $success = "Jurnal berhasil ditambahkan dengan nomor: " . $nomor_jurnal;
        } else {
            $error = "Gagal menambahkan jurnal!";
        }
    }
}

// TAMBAHAN: Handle update jurnal
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_jurnal'])) {
    $jurnal_id = intval($_POST['jurnal_id_edit']);
    $tanggal = $_POST['tanggal']; // Ini dari input hidden 'tanggal'
    $keterangan = trim($_POST['keterangan']);
    $akun_debit = $_POST['akun_debit'];
    $jumlah_debit = $_POST['jumlah_debit'];
    $akun_kredit = $_POST['akun_kredit'];
    $jumlah_kredit = $_POST['jumlah_kredit'];

    // Validasi
    $total_debit = array_sum($jumlah_debit);
    $total_kredit = array_sum($jumlah_kredit);

    if ($total_debit != $total_kredit) {
        $error = "Update Gagal: Total Debit (Rp " . number_format($total_debit, 0, ',', '.') . ") harus sama dengan Total Kredit (Rp " . number_format($total_kredit, 0, ',', '.') . ")!";
    } elseif ($total_debit == 0) {
        $error = "Update Gagal: Jumlah transaksi tidak boleh nol!";
    } elseif ($jurnal_id == 0) {
        $error = "Update Gagal: ID Jurnal tidak valid.";
    } else {
        // Gunakan transaksi untuk memastikan integritas data
        $conn->begin_transaction();
        try {
            // 1. Update master jurnal
            $stmt = $conn->prepare("UPDATE jurnal SET tanggal = ?, keterangan = ?, total_debit = ?, total_kredit = ? WHERE id = ? AND user_id = ?");
            $stmt->bind_param("ssddii", $tanggal, $keterangan, $total_debit, $total_kredit, $jurnal_id, $_SESSION['user_id']);
            $stmt->execute();
            $stmt->close();

            // 2. Hapus detail jurnal lama
            $stmt = $conn->prepare("DELETE FROM detail_jurnal WHERE jurnal_id = ?");
            $stmt->bind_param("i", $jurnal_id);
            $stmt->execute();
            $stmt->close();

            // 3. Insert detail debit baru
            foreach ($akun_debit as $key => $akun_id) {
                if ($jumlah_debit[$key] > 0) {
                    $stmt = $conn->prepare("INSERT INTO detail_jurnal (jurnal_id, akun_id, debit, kredit) VALUES (?, ?, ?, 0)");
                    $stmt->bind_param("iid", $jurnal_id, $akun_id, $jumlah_debit[$key]);
                    $stmt->execute();
                    $stmt->close();
                }
            }

            // 4. Insert detail kredit baru
            foreach ($akun_kredit as $key => $akun_id) {
                if ($jumlah_kredit[$key] > 0) {
                    $stmt = $conn->prepare("INSERT INTO detail_jurnal (jurnal_id, akun_id, debit, kredit) VALUES (?, ?, 0, ?)");
                    $stmt->bind_param("iid", $jurnal_id, $akun_id, $jumlah_kredit[$key]);
                    $stmt->execute();
                    $stmt->close();
                }
            }

            $conn->commit();
            $success = "Jurnal berhasil diupdate!";
        } catch (Exception $e) {
            $conn->rollback();
            $error = "Gagal mengupdate jurnal! Terjadi kesalahan: " . $e->getMessage();
        }
    }
}


// Handle hapus jurnal
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_jurnal'])) {
    $jurnal_id = intval($_POST['jurnal_id']);

    $stmt = $conn->prepare("DELETE FROM jurnal WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $jurnal_id, $_SESSION['user_id']);

    if ($stmt->execute()) {
        $success = "Jurnal berhasil dihapus!";
    } else {
        $error = "Gagal menghapus jurnal!";
    }
    $stmt->close();
}

// Ambil semua jurnal user dengan detail
$query = "SELECT j.*, 
        GROUP_CONCAT(DISTINCT CASE WHEN dj.debit > 0 THEN CONCAT(a.kode_akun, ' - ', a.nama_akun) END SEPARATOR ', ') as akun_debit,
        GROUP_CONCAT(DISTINCT CASE WHEN dj.kredit > 0 THEN CONCAT(a.kode_akun, ' - ', a.nama_akun) END SEPARATOR ', ') as akun_kredit
        FROM jurnal j
        LEFT JOIN detail_jurnal dj ON j.id = dj.jurnal_id
        LEFT JOIN akun a ON dj.akun_id = a.id
        WHERE j.user_id = ?
        GROUP BY j.id
        ORDER BY j.tanggal DESC, j.id DESC";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$jurnal_list = $stmt->get_result();
$stmt->close();

$conn->close();
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - My Money</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/vanillajs-datepicker@1.3.4/dist/css/datepicker.min.css">
    <script src="https://cdn.jsdelivr.net/npm/vanillajs-datepicker@1.3.4/dist/js/datepicker-full.min.js" defer></script>

    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        .btn-edit {
            background-color: #ffc107;
            color: white;
            border: none;
            padding: 5px 8px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            line-height: 1;
        }

        .btn-edit:hover {
            background-color: #e0a800;
        }
    </style>
</head>

<body class="dashboard-page">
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
            <a href="dashboard.php" class="menu-item active">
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

    <div class="main-content">
        <div class="content-header">
            <h1>Dashboard Keuangan</h1>
            <p>Kelola jurnal akuntansi dengan sistem berpasangan</p>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success"><i class="bi bi-check-circle-fill"></i> <?php echo $success; ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-error"><i class="bi bi-exclamation-triangle-fill"></i> <?php echo $error; ?></div>
        <?php endif; ?>

        <div class="action-buttons">
            <button onclick="toggleForm()" class="btn-add-journal" id="btnToggle">
                <i class="bi bi-plus-circle-fill"></i>
                Tambah Jurnal Baru
            </button>
        </div>

        <div id="formJurnal" class="transaction-form-container" style="display:none;">

            <h3 id="formJurnalTitle"><i class="bi bi-journal-text"></i> Form Jurnal Berpasangan</h3>

            <div class="info-box-jurnal">
                <i class="bi bi-info-circle-fill"></i>
                <strong>Sistem Double Entry:</strong> Total Debit harus sama dengan Total Kredit. Minimal 1 akun debit dan 1 akun kredit.
            </div>

            <form method="POST" action="" class="journal-form" id="journalForm" onsubmit="return konfirmasiSubmit()">
                <input type="hidden" name="jurnal_id_edit" id="jurnalIdEdit" value="">

                <input type="hidden" id="tanggal_hidden" name="tanggal" value="<?php echo date('Y-m-d'); ?>">

                <div class="form-header-section">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="tanggal_display">
                                Tanggal
                            </label>
                            <input type="text" id="tanggal_display" name="tanggal_display" required value="<?php echo date('d/m/Y'); ?>" placeholder="DD/MM/YYYY">

                            <button type="button" id="tanggalIkonBtn" class="tanggal-ikon-btn" title="Buka Kalender">
                                <i class="bi bi-calendar-event"></i>
                            </button>
                        </div>

                        <div class="form-group form-group-full">
                            <label for="keterangan">
                                <i class="bi bi-chat-left-text"></i> Keterangan Jurnal
                            </label>
                            <textarea id="keterangan" name="keterangan" rows="2" required placeholder="Contoh: Terima pembayaran dari pelanggan atas penjualan barang"></textarea>
                        </div>
                    </div>
                </div>

                <div class="journal-entries">
                    <div class="debit-section">
                        <h4><i class="bi bi-arrow-up-circle-fill text-success"></i> DEBIT</h4>
                        <div id="debitEntries">
                            <div class="entry-row">
                                <select name="akun_debit[]" class="akun-select" required>
                                    <option value="">-- Pilih Akun Debit --</option>
                                    <?php
                                    $akun_list->data_seek(0);
                                    while ($akun = $akun_list->fetch_assoc()):
                                    ?>
                                        <option value="<?php echo $akun['id']; ?>">
                                            <?php echo $akun['kode_akun']; ?> - <?php echo $akun['nama_akun']; ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                                <input type="number" name="jumlah_debit[]" class="jumlah-input debit-input"
                                    placeholder="0" step="0.01" min="0" required oninput="hitungTotal()">
                                <button type="button" class="btn-remove" onclick="removeEntry(this)" style="visibility:hidden;">
                                    <i class="bi bi-trash-fill"></i>
                                </button>
                            </div>
                        </div>
                        <button type="button" class="btn-add-entry" onclick="addDebitEntry()">
                            <i class="bi bi-plus-lg"></i> Tambah Akun Debit
                        </button>
                        <div class="total-section">
                            <strong>Total Debit:</strong>
                            <span id="totalDebit">Rp 0</span>
                        </div>
                    </div>

                    <div class="kredit-section">
                        <h4><i class="bi bi-arrow-down-circle-fill text-danger"></i> KREDIT</h4>
                        <div id="kreditEntries">
                            <div class="entry-row">
                                <select name="akun_kredit[]" class="akun-select" required>
                                    <option value="">-- Pilih Akun Kredit --</option>
                                    <?php
                                    $akun_list->data_seek(0);
                                    while ($akun = $akun_list->fetch_assoc()):
                                    ?>
                                        <option value="<?php echo $akun['id']; ?>">
                                            <?php echo $akun['kode_akun']; ?> - <?php echo $akun['nama_akun']; ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                                <input type="number" name="jumlah_kredit[]" class="jumlah-input kredit-input"
                                    placeholder="0" step="0.01" min="0" required oninput="hitungTotal()">
                                <button type="button" class="btn-remove" onclick="removeEntry(this)" style="visibility:hidden;">
                                    <i class="bi bi-trash-fill"></i>
                                </button>
                            </div>
                        </div>
                        <button type="button" class="btn-add-entry" onclick="addKreditEntry()">
                            <i class="bi bi-plus-lg"></i> Tambah Akun Kredit
                        </button>
                        <div class="total-section">
                            <strong>Total Kredit:</strong>
                            <span id="totalKredit">Rp 0</span>
                        </div>
                    </div>
                </div>

                <div class="balance-check" id="balanceCheck">
                    <i class="bi bi-exclamation-circle-fill"></i>
                    <span id="balanceText">Silakan isi jumlah debit dan kredit</span>
                </div>

                <div class="form-actions">
                    <button type="submit" name="add_jurnal" class="btn-save" id="btnSubmit">
                        <i class="bi bi-save-fill"></i>
                        <span id="btnSubmitText">Simpan Jurnal</span>
                    </button>
                    <button type="button" class="btn-cancel" onclick="toggleForm()">
                        <i class="bi bi-x-circle"></i>
                        Batal
                    </button>
                </div>
            </form>
        </div>

        <div class="table-container">
            <h3><i class="bi bi-table"></i> Daftar Jurnal</h3>
            <div class="table-responsive">
                <table class="transaction-table">
                    <thead>
                        <tr>
                            <th>No. Jurnal</th>
                            <th>Tanggal</th>
                            <th>Keterangan</th>
                            <th>Akun</th>
                            <th>Total Debit</th>
                            <th>Total Kredit</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($jurnal_list->num_rows > 0): ?>
                            <?php while ($row = $jurnal_list->fetch_assoc()): ?>
                                <tr>
                                    <td><strong><?php echo $row['nomor_jurnal']; ?></strong></td>
                                    <td><?php echo date('d/m/Y', strtotime($row['tanggal'])); ?></td>
                                    <td><?php echo htmlspecialchars($row['keterangan']); ?></td>
                                    <td>
                                        <div class="akun-list">
                                            <?php if ($row['akun_debit']): ?>
                                                <div class="akun-debit">
                                                    <i class="bi bi-arrow-up-circle-fill text-success"></i>
                                                    <small><?php echo $row['akun_debit']; ?></small>
                                                </div>
                                            <?php endif; ?>
                                            <?php if ($row['akun_kredit']): ?>
                                                <div class="akun-kredit">
                                                    <i class="bi bi-arrow-down-circle-fill text-danger"></i>
                                                    <small><?php echo $row['akun_kredit']; ?></small>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="text-right text-success">
                                        <strong>Rp <?php echo number_format($row['total_debit'], 0, ',', '.'); ?></strong>
                                    </td>
                                    <td class="text-right text-danger">
                                        <strong>Rp <?php echo number_format($row['total_kredit'], 0, ',', '.'); ?></strong>
                                    </td>
                                    <td>
                                        <button onclick="viewDetail(<?php echo $row['id']; ?>)" class="btn-view" title="Lihat Detail">
                                            <i class="bi bi-eye-fill"></i>
                                        </button>

                                        <button type="button" onclick="openEditForm(<?php echo $row['id']; ?>)" class="btn-edit" title="Edit Jurnal">
                                            <i class="bi bi-pencil-fill"></i>
                                        </button>

                                        <form method="POST" action="" style="display:inline;" onsubmit="return confirm('Apakah Anda yakin ingin menghapus jurnal ini? Tindakan ini tidak dapat dibatalkan.');">
                                            <input type="hidden" name="jurnal_id" value="<?php echo $row['id']; ?>">
                                            <button type="submit" name="delete_jurnal" class="btn-delete" title="Hapus">
                                                <i class="bi bi-trash-fill"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center">
                                    <i class="bi bi-inbox"></i> Belum ada jurnal. Klik tombol "Tambah Jurnal Baru" untuk membuat jurnal pertama Anda!
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <style>
            /* CSS Tambahan agar kalender posisinya tepat di tengah */
            #datepicker-container {
                display: flex;
                justify-content: center;
                align-items: center;
                width: 100%;
            }

            #datepicker-container .datepicker {
                margin: 0 auto;
                display: flex;
                justify-content: center;
            }

            #datepicker-container .datepicker-picker {
                width: 100%;
                max-width: 320px;
                /* Lebar ideal kalender */
            }


            /* CSS Tambahan agar kalender posisinya tepat di tengah */
            #datepicker-container {
                display: flex;
                justify-content: center;
                align-items: center;
                width: 100%;
            }

            #datepicker-container .datepicker {
                margin: 0 auto;
                display: flex;
                justify-content: center;
            }

            #datepicker-container .datepicker-picker {
                width: 100%;
                max-width: 320px;
                /* Lebar ideal kalender */
            }
        </style>

        <style>
            .modal-calendar-box {
                background-color: #ffffff;
                padding: 20px;
                border-radius: 12px;
                box-shadow: 0 5px 20px rgba(0, 0, 0, 0.3);
                width: 340px;
                /* Ukuran proporsional */
                max-width: 90vw;
                margin: 0 auto;
            }

            #datepicker-container {
                width: 100%;
                margin-bottom: 15px;
            }

            /* Pastikan pembungkus kalender memakai lebar penuh */
            #datepicker-container .datepicker,
            #datepicker-container .datepicker-picker,
            #datepicker-container .datepicker-main,
            #datepicker-container .datepicker-view {
                width: 100% !important;
                display: block !important;
            }

            /* KUNCI PERBAIKAN: Menggunakan CSS Grid agar angka pas 7 kolom dan sejajar header */
            #datepicker-container .datepicker-grid {
                display: grid !important;
                grid-template-columns: repeat(7, 1fr) !important;
                /* Pasti 7 kolom berukuran sama */
                width: 100% !important;
            }

            /* Memastikan sel angka mengisi penuh kolom Grid-nya */
            #datepicker-container .datepicker-cell {
                width: 100% !important;
                height: 38px !important;
                display: flex !important;
                justify-content: center !important;
                align-items: center !important;
                margin: 0 !important;
                /* Menghapus margin bawaan yang bikin berantakan */
                padding: 0 !important;
                box-sizing: border-box !important;
            }
        </style>

        <div id="calendarModalOverlay" style="display: none; position: fixed; z-index: 9999; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); justify-content: center; align-items: center;">
            <div class="modal-calendar-box">
                <h4 style="margin-top: 0; margin-bottom: 15px; font-size: 16px; text-align: center; color: #333;">
                    <i class="bi bi-calendar-check"></i> Pilih Tanggal
                </h4>

                <div id="datepicker-container"></div>

                <button type="button" onclick="document.getElementById('calendarModalOverlay').style.display='none'" style="width: 100%; padding: 10px; background-color: #6c757d; color: white; border: none; border-radius: 6px; cursor: pointer; font-weight: bold;">
                    Tutup Kalender
                </button>
            </div>
        </div>
    </div>

    <script>
        // === Logika Inisialisasi ===
        document.addEventListener('DOMContentLoaded', function() {
            // 1. Panggil hitungTotal() saat halaman dimuat
            hitungTotal();

            // 2. Panggil fungsi auto-update tanggal
            scheduleNextDateUpdate();

            // 3. Inisialisasi Kalender Kustom
            const calendarModal = document.getElementById('calendarModalOverlay');
            const datepickerContainer = document.getElementById('datepicker-container');
            const tanggalInput = document.getElementById('tanggal_display'); // Input terlihat
            const hiddenTanggalInput = document.getElementById('tanggal_hidden'); // Input tersembunyi
            const tanggalIkonBtn = document.getElementById('tanggalIkonBtn');

            if (calendarModal && datepickerContainer && tanggalInput && typeof Datepicker !== 'undefined' && tanggalIkonBtn && hiddenTanggalInput) {

                const datepicker = new Datepicker(datepickerContainer, {
                    // Format kalender dd/mm/yyyy
                    format: 'dd/mm/yyyy',
                    autohide: false,
                    language: 'id',
                    todayHighlight: true,
                });

                // Tampilkan modal saat TOMBOL IKON di-klik
                tanggalIkonBtn.addEventListener('click', () => {
                    // PERUBAHAN: Gunakan format dari tanggalInput agar sesuai dengan konfigurasi kalender
                    datepicker.setDate(tanggalInput.value || getTodayStringDisplay());
                    calendarModal.style.display = 'flex';
                });

                // Tutup modal saat area luar (overlay) di-klik
                calendarModal.addEventListener('click', (e) => {
                    if (e.target === calendarModal) {
                        calendarModal.style.display = 'none';
                    }
                });

                // Saat tanggal di kalender dipilih...
                datepickerContainer.addEventListener('changeDate', (e) => {
                    // Ambil KEDUA format
                    const selectedDateDisplay = datepicker.getDate('dd/mm/yyyy'); // Format dd/mm/yyyy
                    const selectedDateDB = datepicker.getDate('yyyy-mm-dd'); // Format yyyy-mm-dd

                    // Set nilai KEDUA input
                    tanggalInput.value = selectedDateDisplay;
                    hiddenTanggalInput.value = selectedDateDB;

                    // Otomatis hilang/tutup modal
                    calendarModal.style.display = 'none';
                });

                // PERUBAHAN: Tambahkan event untuk mendeteksi ketikan manual
                tanggalInput.addEventListener('blur', function() {
                    const val = this.value.trim();
                    // Cek format DD/MM/YYYY
                    const regex = /^(\d{2})\/(\d{2})\/(\d{4})$/;
                    const match = val.match(regex);

                    if (match) {
                        const day = match[1];
                        const month = match[2];
                        const year = match[3];

                        // Update input tersembunyi
                        hiddenTanggalInput.value = `${year}-${month}-${day}`;

                        // Sinkronkan kalender
                        datepicker.setDate(val);
                    } else {
                        alert("Format tanggal tidak valid! Harap gunakan format DD/MM/YYYY.");
                        this.value = getTodayStringDisplay();
                        hiddenTanggalInput.value = getTodayStringDB();
                        datepicker.setDate(this.value);
                    }
                });

            } else {
                console.error("Gagal inisialisasi kalender. Elemen tidak ditemukan atau script Datepicker gagal dimuat.");
            }
        });

        // === Logika Konfirmasi (Versi Sederhana) ===
        function konfirmasiSubmit() {
            const jurnalId = document.getElementById('jurnalIdEdit').value;
            if (jurnalId && parseInt(jurnalId) > 0) {
                return confirm('Apakah Anda yakin ingin menyimpan perubahan pada jurnal ini?');
            }
            return true;
        }

        // === Logika Auto-Update Tanggal ===
        function padTo2Digits(num) {
            return num.toString().padStart(2, '0');
        }

        function getTodayStringDB() {
            const today = new Date();
            return [
                today.getFullYear(),
                padTo2Digits(today.getMonth() + 1),
                padTo2Digits(today.getDate())
            ].join('-');
        }

        function getTodayStringDisplay() {
            const today = new Date();
            return [
                padTo2Digits(today.getDate()),
                padTo2Digits(today.getMonth() + 1),
                today.getFullYear()
            ].join('/');
        }

        function formatDateForDisplay(dbDate) {
            if (!dbDate || dbDate.split('-').length !== 3) {
                return getTodayStringDisplay(); // fallback
            }
            const [year, month, day] = dbDate.split('-');
            return `${day}/${month}/${year}`;
        }

        function scheduleNextDateUpdate() {
            const now = new Date();
            const tomorrow = new Date(now.getFullYear(), now.getMonth(), now.getDate() + 1);
            const msUntilMidnight = tomorrow.getTime() - now.getTime() + 1000;

            console.log(`Pengecekan tanggal berikutnya dalam ${msUntilMidnight} ms`);

            setTimeout(() => {
                const todayStrDisplay = getTodayStringDisplay();
                const todayStrDB = getTodayStringDB();

                console.log(`TENGAH MALAM: Mengupdate tanggal ke ${todayStrDisplay}`);

                const tanggalInput = document.getElementById('tanggal_display');
                const hiddenTanggalInput = document.getElementById('tanggal_hidden');

                if (tanggalInput) {
                    tanggalInput.value = todayStrDisplay;
                }
                if (hiddenTanggalInput) {
                    hiddenTanggalInput.value = todayStrDB;
                }

                scheduleNextDateUpdate();
            }, msUntilMidnight);
        }

        // === Kode Inti Aplikasi (Form, Total, AJAX) ===
        function toggleForm() {
            const form = document.getElementById('formJurnal');
            const btn = document.getElementById('btnToggle');

            if (form.style.display === 'none') {
                resetForm();
                form.style.display = 'block';
                btn.innerHTML = '<i class="bi bi-x-circle-fill"></i> Tutup Form';
                form.scrollIntoView({
                    behavior: 'smooth'
                });
            } else {
                form.style.display = 'none';
                btn.innerHTML = '<i class="bi bi-plus-circle-fill"></i> Tambah Jurnal Baru';
                resetForm();
            }
        }

        function addDebitEntry() {
            const container = document.getElementById('debitEntries');
            const newEntry = container.children[0].cloneNode(true);
            newEntry.querySelector('select').value = '';
            newEntry.querySelector('input').value = '';
            newEntry.querySelector('.btn-remove').style.visibility = 'visible';
            container.appendChild(newEntry);
            hitungTotal();
        }

        function addKreditEntry() {
            const container = document.getElementById('kreditEntries');
            const newEntry = container.children[0].cloneNode(true);
            newEntry.querySelector('select').value = '';
            newEntry.querySelector('input').value = '';
            newEntry.querySelector('.btn-remove').style.visibility = 'visible';
            container.appendChild(newEntry);
            hitungTotal();
        }

        function removeEntry(btn) {
            btn.closest('.entry-row').remove();
            hitungTotal();
        }

        function hitungTotal() {
            let totalDebit = 0;
            let totalKredit = 0;

            document.querySelectorAll('.debit-input').forEach(input => {
                const val = parseFloat(input.value);
                if (!isNaN(val)) totalDebit += val;
            });

            document.querySelectorAll('.kredit-input').forEach(input => {
                const val = parseFloat(input.value);
                if (!isNaN(val)) totalKredit += val;
            });

            document.getElementById('totalDebit').textContent = 'Rp ' + totalDebit.toLocaleString('id-ID');
            document.getElementById('totalKredit').textContent = 'Rp ' + totalKredit.toLocaleString('id-ID');

            const balanceCheck = document.getElementById('balanceCheck');
            const btnSubmit = document.getElementById('btnSubmit');

            if (totalDebit === 0 && totalKredit === 0) {
                balanceCheck.innerHTML = '<i class="bi bi-exclamation-circle-fill text-warning"></i> <span>Silakan isi jumlah debit dan kredit</span>';
                btnSubmit.disabled = true;
            } else if (totalDebit === totalKredit) {
                balanceCheck.innerHTML = '<i class="bi bi-check-circle-fill text-success"></i> <span class="text-success">Balance (Seimbang)</span>';
                btnSubmit.disabled = false;
            } else {
                const selisih = Math.abs(totalDebit - totalKredit);
                balanceCheck.innerHTML = `<i class="bi bi-x-circle-fill text-danger"></i> <span class="text-danger">Tidak Balance! Selisih: Rp ${selisih.toLocaleString('id-ID')}</span>`;
                btnSubmit.disabled = true;
            }
        }

        function resetForm() {
            document.getElementById('journalForm').reset();
            document.getElementById('jurnalIdEdit').value = '';
            document.getElementById('formJurnalTitle').innerHTML = '<i class="bi bi-journal-text"></i> Form Jurnal Berpasangan';
            document.getElementById('btnSubmitText').textContent = 'Simpan Jurnal';
            document.getElementById('btnSubmit').name = 'add_jurnal';

            document.getElementById('tanggal_display').value = getTodayStringDisplay();
            document.getElementById('tanggal_hidden').value = getTodayStringDB();

            const debitContainer = document.getElementById('debitEntries');
            while (debitContainer.children.length > 1) {
                debitContainer.removeChild(debitContainer.lastChild);
            }
            debitContainer.children[0].querySelector('.btn-remove').style.visibility = 'hidden';

            const kreditContainer = document.getElementById('kreditEntries');
            while (kreditContainer.children.length > 1) {
                kreditContainer.removeChild(kreditContainer.lastChild);
            }
            kreditContainer.children[0].querySelector('.btn-remove').style.visibility = 'hidden';

            hitungTotal();
        }

        function viewDetail(id) {
            fetch('?get_detail=' + id)
                .then(response => response.json())
                .then(data => {
                    if (data.error) {
                        alert('Error: ' + data.error);
                        return;
                    }

                    let info = `Keterangan: ${data.jurnal.keterangan}\nTanggal: ${data.jurnal.tanggal}\n\nRincian Akun:\n`;
                    data.details.forEach(d => {
                        let nominal = d.debit > 0 ? `Debit: Rp ${parseFloat(d.debit).toLocaleString('id-ID')}` : `Kredit: Rp ${parseFloat(d.kredit).toLocaleString('id-ID')}`;
                        info += `- Akun ID [${d.akun_id}] | ${nominal}\n`;
                    });
                    alert(info);
                })
                .catch(err => console.error('Error fetching detail:', err));
        }

        function openEditForm(id) {
            fetch('?get_detail=' + id)
                .then(response => response.json())
                .then(data => {
                    if (data.error) {
                        alert('Error: ' + data.error);
                        return;
                    }

                    const form = document.getElementById('formJurnal');
                    if (form.style.display === 'none') {
                        form.style.display = 'block';
                        document.getElementById('btnToggle').innerHTML = '<i class="bi bi-x-circle-fill"></i> Tutup Form';
                    }
                    form.scrollIntoView({
                        behavior: 'smooth'
                    });

                    document.getElementById('jurnalIdEdit').value = id;
                    document.getElementById('formJurnalTitle').innerHTML = '<i class="bi bi-pencil-square"></i> Edit Jurnal JRN-' + id;
                    document.getElementById('btnSubmitText').textContent = 'Update Jurnal';
                    document.getElementById('btnSubmit').name = 'update_jurnal';

                    document.getElementById('keterangan').value = data.jurnal.keterangan;
                    document.getElementById('tanggal_hidden').value = data.jurnal.tanggal;
                    document.getElementById('tanggal_display').value = formatDateForDisplay(data.jurnal.tanggal);

                    const debitContainer = document.getElementById('debitEntries');
                    const kreditContainer = document.getElementById('kreditEntries');

                    debitContainer.innerHTML = '';
                    kreditContainer.innerHTML = '';

                    const selectOptions = document.querySelector('.akun-select').innerHTML;

                    data.details.forEach(d => {
                        const row = document.createElement('div');
                        row.className = 'entry-row';

                        if (parseFloat(d.debit) > 0) {
                            row.innerHTML = `
                                <select name="akun_debit[]" class="akun-select" required>${selectOptions}</select>
                                <input type="number" name="jumlah_debit[]" class="jumlah-input debit-input" value="${parseFloat(d.debit)}" step="0.01" min="0" required oninput="hitungTotal()">
                                <button type="button" class="btn-remove" onclick="removeEntry(this)"><i class="bi bi-trash-fill"></i></button>
                            `;
                            row.querySelector('select').value = d.akun_id;
                            debitContainer.appendChild(row);
                        } else if (parseFloat(d.kredit) > 0) {
                            row.innerHTML = `
                                <select name="akun_kredit[]" class="akun-select" required>${selectOptions}</select>
                                <input type="number" name="jumlah_kredit[]" class="jumlah-input kredit-input" value="${parseFloat(d.kredit)}" step="0.01" min="0" required oninput="hitungTotal()">
                                <button type="button" class="btn-remove" onclick="removeEntry(this)"><i class="bi bi-trash-fill"></i></button>
                            `;
                            row.querySelector('select').value = d.akun_id;
                            kreditContainer.appendChild(row);
                        }
                    });

                    if (debitContainer.children.length === 1) debitContainer.children[0].querySelector('.btn-remove').style.visibility = 'hidden';
                    if (kreditContainer.children.length === 1) kreditContainer.children[0].querySelector('.btn-remove').style.visibility = 'hidden';

                    hitungTotal();
                })
                .catch(err => console.error('Error fetching data for edit:', err));
        }

        // FUNGSI UNTUK MENAMBAH BARIS DEBIT
        function addDebitEntry() {
            const container = document.getElementById('debitEntries');
            const newEntry = container.children[0].cloneNode(true);
            newEntry.querySelector('select').value = '';
            newEntry.querySelector('input').value = '';
            newEntry.querySelector('.btn-remove').style.visibility = 'visible'; // Tampilkan tombol hapus
            container.appendChild(newEntry);
            hitungTotal();
        }

        // FUNGSI UNTUK MENAMBAH BARIS KREDIT
        function addKreditEntry() {
            const container = document.getElementById('kreditEntries');
            const newEntry = container.children[0].cloneNode(true);
            newEntry.querySelector('select').value = '';
            newEntry.querySelector('input').value = '';
            newEntry.querySelector('.btn-remove').style.visibility = 'visible'; // Tampilkan tombol hapus
            container.appendChild(newEntry);
            hitungTotal();
        }

        // FUNGSI UNTUK MENGHAPUS BARIS
        function removeEntry(button) {
            button.closest('.entry-row').remove();
            hitungTotal();
        }

        // FUNGSI UTAMA UNTUK MENGISI FORM SAAT TOMBOL EDIT DIKLIK
        async function openEditForm(id) {
            // 1. Tampilkan dan scroll ke form
            const form = document.getElementById('formJurnal');
            form.style.display = 'block';
            document.getElementById('btnToggle').innerHTML = '<i class="bi bi-x-circle-fill"></i> Tutup Form';
            form.scrollIntoView({
                behavior: 'smooth'
            });

            // 2. Ubah Tampilan Form menjadi Mode Edit
            document.getElementById('formJurnalTitle').innerHTML = '<i class="bi bi-pencil-square"></i> Edit Jurnal Berpasangan';
            document.getElementById('btnSubmitText').innerText = 'Update Jurnal';
            document.getElementById('btnSubmit').name = 'update_jurnal';
            document.getElementById('jurnalIdEdit').value = id;

            try {
                // 3. Panggil data dari backend (PHP AJAX yang sudah Anda buat)
                const response = await fetch(`dashboard.php?get_detail=${id}`);
                const data = await response.json();

                if (data.jurnal) {
                    // Isi Keterangan dan Tanggal
                    document.getElementById('keterangan').value = data.jurnal.keterangan;
                    document.getElementById('tanggal_hidden').value = data.jurnal.tanggal;
                    document.getElementById('tanggal_display').value = formatDateForDisplay(data.jurnal.tanggal);

                    // 4. KUNCI PERBAIKAN: Looping untuk mengisi detail DEBIT dan KREDIT
                    const debitContainer = document.getElementById('debitEntries');
                    const kreditContainer = document.getElementById('kreditEntries');

                    // Ambil cetakan baris pertama
                    const templateDebit = debitContainer.children[0].cloneNode(true);
                    const templateKredit = kreditContainer.children[0].cloneNode(true);

                    // Kosongkan kontainer
                    debitContainer.innerHTML = '';
                    kreditContainer.innerHTML = '';

                    let debitCount = 0;
                    let kreditCount = 0;

                    // Masukkan data detail satu per satu ke dalam kotak
                    data.details.forEach(detail => {
                        if (parseFloat(detail.debit) > 0) {
                            const newRow = templateDebit.cloneNode(true);
                            newRow.querySelector('select').value = detail.akun_id;
                            newRow.querySelector('input').value = parseFloat(detail.debit);
                            newRow.querySelector('.btn-remove').style.visibility = (debitCount === 0) ? 'hidden' : 'visible';
                            debitContainer.appendChild(newRow);
                            debitCount++;
                        } else if (parseFloat(detail.kredit) > 0) {
                            const newRow = templateKredit.cloneNode(true);
                            newRow.querySelector('select').value = detail.akun_id;
                            newRow.querySelector('input').value = parseFloat(detail.kredit);
                            newRow.querySelector('.btn-remove').style.visibility = (kreditCount === 0) ? 'hidden' : 'visible';
                            kreditContainer.appendChild(newRow);
                            kreditCount++;
                        }
                    });

                    // 5. Hitung ulang total di bawah kotak
                    hitungTotal();
                }
            } catch (error) {
                console.error('Error:', error);
                alert('Gagal mengambil data rincian jurnal. Periksa koneksi atau console inspect.');
            }
        }
    </script>
</body>

</html>