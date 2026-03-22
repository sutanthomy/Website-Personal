# Panduan Kontribusi

Terima kasih atas minat Anda untuk berkontribusi pada My Money! 🎉

## 📋 Code of Conduct

Proyek ini mengikuti [Contributor Covenant Code of Conduct](CODE_OF_CONDUCT.md). Dengan berpartisipasi, Anda diharapkan mematuhi kode etik ini.

## 🚀 Cara Berkontribusi

### 1. Fork Repository

Klik tombol "Fork" di kanan atas halaman repository.

### 2. Clone Fork Anda

```bash
git clone https://github.com/username-anda/mymoney.git
cd mymoney
```

### 3. Buat Branch Baru

```bash
git checkout -b feature/nama-fitur
# atau
git checkout -b fix/nama-bug
```

**Naming Convention:**
- `feature/` - untuk fitur baru
- `fix/` - untuk bug fix
- `docs/` - untuk dokumentasi
- `style/` - untuk styling/UI
- `refactor/` - untuk refactoring code
- `test/` - untuk testing

### 4. Buat Perubahan

- Ikuti coding standards
- Tambahkan komentar untuk kode kompleks
- Test semua perubahan
- Update dokumentasi jika diperlukan

### 5. Commit Perubahan

```bash
git add .
git commit -m "feat: tambah fitur export PDF"
```

**Commit Message Format:**
```
<type>: <description>

[optional body]

[optional footer]
```

**Types:**
- `feat` - Fitur baru
- `fix` - Bug fix
- `docs` - Dokumentasi
- `style` - Formatting, missing semicolons, etc
- `refactor` - Refactoring code
- `test` - Testing
- `chore` - Maintenance

### 6. Push ke Fork

```bash
git push origin feature/nama-fitur
```

### 7. Buat Pull Request

- Buka repository fork Anda di GitHub
- Klik "New Pull Request"
- Isi deskripsi lengkap tentang perubahan
- Submit PR

## 📝 Coding Standards

### PHP

- Ikuti [PSR-12 Coding Standard](https://www.php-fig.org/psr/psr-12/)
- Gunakan camelCase untuk variabel dan functions
- Gunakan PascalCase untuk class names
- Indentasi 4 spaces

```php
// ✅ Good
function calculateTotal($items) {
    $total = 0;
    foreach ($items as $item) {
        $total += $item['price'];
    }
    return $total;
}

// ❌ Bad
function calculate_total($items)
{
  $total=0;
  foreach($items as $item){
    $total+=$item['price'];
  }
  return $total;
}
```

### CSS

- Gunakan kebab-case untuk class names
- Organize by component
- Use meaningful names

```css
/* ✅ Good */
.user-profile {
    display: flex;
    align-items: center;
}

/* ❌ Bad */
.up {
    display: flex;
    align-items: center;
}
```

### JavaScript

- Use ES6+ features
- Camel case for variables and functions
- Meaningful variable names

```javascript
// ✅ Good
const userName = 'John Doe';
function getUserData() {
    return userData;
}

// ❌ Bad
const un = 'John Doe';
function gud() {
    return ud;
}
```

## 🧪 Testing

Sebelum submit PR, pastikan:

- [ ] Kode berjalan tanpa error
- [ ] Fitur baru berfungsi dengan baik
- [ ] Bug fix sudah resolve issue
- [ ] Tidak break fitur yang sudah ada
- [ ] UI responsive di berbagai devices
- [ ] Browser compatibility (Chrome, Firefox, Safari, Edge)

## 📚 Dokumentasi

Jika menambah fitur baru:

- Update README.md
- Tambahkan di CHANGELOG.md
- Update halaman bantuan (bantuan.php)
- Tambahkan komentar di code

## 🐛 Melaporkan Bug

Gunakan [GitHub Issues](https://github.com/yourusername/mymoney/issues) dengan label `bug`.

**Template:**

```markdown
**Deskripsi Bug**
Penjelasan singkat dan jelas tentang bug

**Langkah Reproduksi**
1. Buka halaman '...'
2. Klik pada '....'
3. Scroll ke '....'
4. Lihat error

**Expected Behavior**
Penjelasan tentang yang seharusnya terjadi

**Screenshots**
Jika ada, tambahkan screenshot

**Environment:**
 - OS: [e.g. Windows 10]
 - Browser [e.g. Chrome 96]
 - PHP Version [e.g. 7.4]
 - MySQL Version [e.g. 5.7]
```

## 💡 Request Fitur

Gunakan [GitHub Issues](https://github.com/yourusername/mymoney/issues) dengan label `enhancement`.

**Template:**

```markdown
**Fitur yang Diinginkan**
Deskripsi fitur yang jelas dan singkat

**Use Case**
Mengapa fitur ini berguna? Siapa yang akan menggunakan?

**Solusi yang Diusulkan**
Bagaimana fitur ini seharusnya bekerja?

**Alternatif**
Alternatif lain yang sudah dipertimbangkan

**Additional Context**
Tambahkan context lain seperti screenshot, mockup, dll
```

## ❓ Pertanyaan

Jika ada pertanyaan, silakan:

- Buka [GitHub Discussions](https://github.com/yourusername/mymoney/discussions)
- Email: support@mymoney.com
- Baca [Documentation](https://github.com/yourusername/mymoney/wiki)

## 🎯 Priority Areas

Area yang membutuhkan kontribusi:

1. **Testing** - Unit tests dan integration tests
2. **Documentation** - Improve docs, tutorials, examples
3. **UI/UX** - Design improvements, accessibility
4. **Performance** - Optimization, caching
5. **Security** - Security audits, improvements
6. **Features** - Lihat TODO list di README

## 🏆 Contributors

Terima kasih untuk semua kontributor! 🎉

Nama Anda akan ditambahkan di sini setelah PR pertama Anda di-merge.

## 📄 License

Dengan berkontribusi, Anda setuju bahwa kontribusi Anda akan dilisensikan di bawah [MIT License](LICENSE).

---

Terima kasih telah berkontribusi pada My Money! 🙏