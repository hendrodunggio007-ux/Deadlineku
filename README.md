# DeadlineKu - Pengingat Tugas Kuliah

Aplikasi web PHP satu file (`index.php`) untuk mencatat dan memantau deadline tugas kuliah. Tanpa database, tanpa login, cukup buka di browser.

## Tangkapan layar

**Desktop**

<img width="1280" height="1905" alt="desktop" src="https://github.com/user-attachments/assets/fcf0bf5f-5e99-4371-8365-3b96e7bf6682" />


**Mobile**

<img width="375" height="3957" alt="mobile" src="https://github.com/user-attachments/assets/781638fa-11fc-430b-822b-591799db3255" />


## Masalah & pengguna

Mahasiswa sering kesulitan mengatur tugas dari banyak mata kuliah dengan tenggat yang berbeda-beda:

- Lupa deadline sehingga terlambat mengumpulkan.
- Sulit menentukan tugas yang harus didahulukan.
- Tidak ada satu tempat untuk memantau tugas yang sudah dan belum selesai.

**Target pengguna:** mahasiswa perguruan tinggi. Tujuan aplikasi ini adalah menyatukan semua tugas dalam satu dashboard dan menampilkan yang paling mendesak.

## Fitur utama

- **Dashboard**: total tugas, belum dikerjakan, sedang dikerjakan, selesai, terlambat, dan 3 deadline terdekat.
- **Kelola tugas**: tambah, edit, dan hapus (dengan konfirmasi).
- **Status pengerjaan**: Belum dikerjakan, Sedang dikerjakan, Selesai.
- **Countdown otomatis** zona waktu **Asia/Makassar**: "6 hari lagi", "Besok", "Hari ini", "Terlambat 2 hari".
- **Status berwarna**: Merah (terlewat), Kuning (hari ini sampai 3 hari), Hijau (> 3 hari), Biru (selesai).
- **Pencarian** nama tugas atau mata kuliah, serta **filter** status.
- **Daftar terurut** dari deadline paling awal.
- **Data contoh** 5 tugas dengan tanggal relatif terhadap hari ini, dibuat sekali per sesi.
- **Keamanan dasar**: `htmlspecialchars`, validasi input, token CSRF, dan redirect setelah POST.

## Cara menjalankan

Butuh **PHP 8 ke atas** (diuji pada PHP 8.3).

### Laravel Herd (Windows)

1. Salin folder `deadlineku` ke `%USERPROFILE%\Herd`.
2. Jalankan Herd, lalu buka <http://deadlineku.test>.

Jika alamat `.test` tidak bisa dibuka, jalankan server bawaan PHP di PowerShell:

```powershell
cd $env:USERPROFILE\Herd\deadlineku
php -S localhost:8000
```

Lalu buka <http://localhost:8000>.

### XAMPP

Salin folder `deadlineku` ke `C:\xampp\htdocs\`, nyalakan Apache, lalu buka <http://localhost/deadlineku/>.

## Isian tugas

| Isian | Aturan |
|---|---|
| Nama tugas | Wajib, maksimal 100 karakter |
| Mata kuliah | Wajib, maksimal 80 karakter |
| Deskripsi | Opsional, maksimal 500 karakter |
| Tanggal dan jam | Wajib, waktu WITA |
| Prioritas | Rendah, Sedang, atau Tinggi |

> **Catatan:** data disimpan di PHP Session sehingga bersifat sementara. Data bisa hilang jika cookie dihapus, memakai browser lain, atau session server dibersihkan.

## Struktur proyek

    deadlineku/
    ├── index.php      (PHP, HTML, CSS, JavaScript)
    ├── README.md
    └── screenshots/

## Penggunaan AI

Kode dan dokumentasi awal dibuat dengan bantuan Claude (Anthropic) berdasarkan prompt berisi kebutuhan aplikasi, lalu diuji otomatis di browser.
