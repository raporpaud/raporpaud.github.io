# RaporDigi PAUD (Publik + Live Demo GitHub Pages)

Aplikasi Rapor Digital Kurikulum Merdeka TK/PAUD berbasis Web (HTML, Tailwind CSS, PHP, MySQL).

## 📁 Struktur Folder
```text
rapordigi-paud/
├── .gitignore            # Melindungi config.php asli agar tidak ter-push ke GitHub
├── config.example.php    # Template konfigurasi database MySQL
├── database.sql          # Skema database lengkap + akun admin default
├── api.php               # Backend API (PHP & MySQL)
├── restore.php           # Utilitas restore backup JSON ke MySQL
├── index.html            # Aplikasi utama (produksi PHP/MySQL)
├── print.html            # Halaman cetak dokumen A4
├── logo.png              # Logo aplikasi
└── demo/                 # Khusus GitHub Pages (tanpa PHP/MySQL, pakai localStorage)
    ├── index.html
    ├── print.html
    └── logo.png
```

## 🚀 Instalasi Produksi (PHP & MySQL)
1. Buat database MySQL (misal: `rapordigi_paud`).
2. Import `database.sql` via phpMyAdmin.
3. Salin `config.example.php` menjadi `config.php`, sesuaikan kredensial MySQL Anda.
4. Upload semua file ke hosting (`public_html` atau `htdocs`).
5. Login awal: username `admin`, password `password` (segera ganti setelah login di menu **Pengaturan**).

## 🌐 Live Demo (GitHub Pages)
1. Push seluruh isi folder ini ke repositori GitHub.
2. Buka **Settings → Pages → Deploy from a branch** → pilih branch `main` folder `/ (root)`.
3. Akses live demo di: `https://<username>.github.io/<nama-repo>/demo/`
4. Login demo: `admin` (Admin/Kepsek) atau `guru_a` (Wali Kelompok A), password bebas.
