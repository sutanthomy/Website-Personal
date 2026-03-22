# 💰 My Money - Aplikasi Manajemen Keuangan

[![PHP Version](https://img.shields.io/badge/PHP-%3E%3D7.4-blue)](https://php.net)
[![MySQL](https://img.shields.io/badge/MySQL-%3E%3D5.7-orange)](https://mysql.com)
[![License](https://img.shields.io/badge/License-MIT-green)](LICENSE)

Aplikasi web untuk mengelola keuangan pribadi dan bisnis dengan sistem pencatatan akuntansi standar (debit-kredit).

![My Money Dashboard](screenshot.png)

## ✨ Fitur Utama

- 📊 **Dashboard Interaktif** - Kelola transaksi dengan mudah
- 💵 **Sistem Debit-Kredit** - Pencatatan akuntansi standar
- 📝 **6 Jenis Transaksi** - Kas, Piutang, Hutang, Pembayaran, Pembelian, Beban
- 💰 **Auto-Calculate Saldo** - Perhitungan otomatis real-time
- 👤 **Profil Lengkap** - Upload foto dan data pribadi
- 🔒 **Keamanan Berlapis** - Password encryption & validasi
- 📱 **Responsive Design** - Desktop, tablet, dan mobile friendly
- 🎨 **Modern UI/UX** - Interface yang intuitif dan menarik

## 🚀 Demo

**Live Demo:** [https://demo.mymoney.com](https://demo.mymoney.com)

**Demo Account:**
- Email: demo@mymoney.com
- Password: demo123

## 📸 Screenshots

### Dashboard
![Dashboard](screenshots/dashboard.png)

### Pengaturan Profil
![Profile Settings](screenshots/profile.png)

### Transaksi
![Transactions](screenshots/transactions.png)

## 🛠️ Teknologi

- **Backend:** PHP 7.4+
- **Database:** MySQL 5.7+
- **Frontend:** HTML5, CSS3, JavaScript
- **Server:** Apache/Nginx

## 📋 Persyaratan Sistem

- PHP 7.4 atau lebih tinggi
- MySQL 5.7 atau lebih tinggi
- Apache/Nginx Web Server
- Extension PHP: mysqli, session, gd (untuk upload foto)

## 💻 Instalasi

### 1. Clone Repository

```bash
git clone https://github.com/yourusername/mymoney.git
cd mymoney
```

### 2. Setup Database

```bash
# Buat database
mysql -u root -p
CREATE DATABASE my_money;
exit;
```

### 3. Konfigurasi

Edit file `config.php`:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'my_money');
```

### 4. Setup Otomatis

Buka browser dan akses:
```
http://localhost/mymoney/setup.php
```

Atau import manual:
```bash
mysql -u root -p my_money < database.sql
```

### 5. Buat Folder Upload

```bash
mkdir uploads
chmod 755 uploads
cp .htaccess uploads/
```

### 6. Akses Aplikasi

```
http://localhost/mymoney/
```

**PENTING:** Hapus file `setup.php` setelah instalasi!

## 📖 Dokumentasi

### Struktur Folder

```
mymoney/
├── config.php              # Konfigurasi database
├── style.css               # Stylesheet utama
├── logo.svg                # Logo aplikasi
├── uploads/                # Folder foto profil
│   └── .htaccess           # Keamanan upload
├── index.php               # Splash screen
├── register.php            # Registrasi
├── login.php               # Login
├── dashboard.php           # Dashboard utama
├── edit_profile.php        # Pengaturan
├── bantuan.php             # Bantuan
├── tentang.php             # Tentang
└── README.md               # Dokumentasi
```

### Jenis Transaksi

| Jenis | Keterangan | Contoh |
|-------|------------|--------|
| **Kas** | Transaksi tunai | Terima uang tunai |
| **Piutang** | Tagihan yang akan diterima | Penjualan kredit |
| **Hutang** | Kewajiban yang harus dibayar | Pembelian kredit |
| **Pembayaran** | Pembayaran hutang/tagihan | Bayar listrik |
| **Pembelian** | Pembelian barang/jasa | Beli peralatan |
| **Beban** | Biaya operasional | Transportasi, makan |

### API (Coming Soon)

RESTful API untuk integrasi dengan aplikasi lain.

## 🔒 Keamanan

- ✅ Password encryption dengan bcrypt
- ✅ Prepared statements (SQL injection prevention)
- ✅ XSS protection
- ✅ CSRF protection
- ✅ File upload validation
- ✅ Session management

## 🤝 Kontribusi

Kontribusi sangat diterima! Ikuti langkah berikut:

1. Fork repository ini
2. Buat branch baru (`git checkout -b feature/AmazingFeature`)
3. Commit perubahan (`git commit -m 'Add some AmazingFeature'`)
4. Push ke branch (`git push origin feature/AmazingFeature`)
5. Buat Pull Request

### Guidelines

- Ikuti standar coding PHP PSR-12
- Tambahkan komentar pada kode yang kompleks
- Update dokumentasi jika diperlukan
- Test semua fitur sebelum submit PR

## 🐛 Laporkan Bug

Temukan bug? [Buat issue baru](https://github.com/yourusername/mymoney/issues)

**Template:**
```
**Deskripsi Bug**
Penjelasan singkat tentang bug

**Langkah Reproduksi**
1. Buka halaman...
2. Klik tombol...
3. Lihat error

**Expected Behavior**
Yang seharusnya terjadi

**Screenshots**
Lampirkan screenshot jika ada

**Environment:**
- OS: [e.g. Windows 10]
- Browser: [e.g. Chrome 96]
- PHP Version: [e.g. 7.4]
```

## 📝 TODO List

- [ ] Export data ke Excel/PDF
- [ ] Grafik dan statistik keuangan
- [ ] Multi-currency support
- [ ] Mobile app (React Native)
- [ ] RESTful API
- [ ] Email notifications
- [ ] Backup otomatis
- [ ] Dark mode
- [ ] Multi-language support

## 📜 Lisensi

Distributed under the MIT License. See `LICENSE` for more information.

## 👥 Author

**Your Name**
- GitHub: [@yourusername](https://github.com/yourusername)
- Email: support@mymoney.com
- Website: [www.mymoney.com](https://www.mymoney.com)

## 🙏 Acknowledgments

- [Font Awesome](https://fontawesome.com) for icons
- [PHP](https://php.net) for backend
- [MySQL](https://mysql.com) for database
- Komunitas open source Indonesia

## ⭐ Show Your Support

Give a ⭐️ if this project helped you!

## 📞 Support

Butuh bantuan? Hubungi kami:
- Email: support@mymoney.com
- GitHub Issues: [Create Issue](https://github.com/yourusername/mymoney/issues)
- Documentation: [Wiki](https://github.com/yourusername/mymoney/wiki)

---

Made with ❤️ in Indonesia

© 2025 My Money. All rights reserved.