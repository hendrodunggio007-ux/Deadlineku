# Ringkasan Sesi Chat: Pengembangan dan Pengujian DeadlineKu

- **Mahasiswa:** Hendro Aditya Nugraha Dunggio (NIM 531424009, Kelas A-Sistem Informasi)
- **Aplikasi:** DeadlineKu, pengingat tugas kuliah (PHP)
- **LLM yang dipakai:** Claude (Anthropic), lewat antarmuka chat claude.ai
- **Tanggal sesi:** 17 Desember 2026
- **Keperluan:** lampiran penggunaan LLM untuk Tugas dan UTS Pemrograman Web

> **Catatan:** Berkas ini adalah **ringkasan** isi sesi, bukan transkrip kata demi kata. Isi percakapan tidak memuat kata sandi atau token akses, sehingga tidak ada bagian yang perlu diganti dengan `[disembunyikan]`.

---

## 1. Tahap 1: Analisis aplikasi dari Tugas sebelumnya

**Permintaan mahasiswa:** menganalisis berkas `deadlineku.zip` untuk tugas pertama, yaitu memilih satu masalah nyata, menjelaskan siapa yang mengalaminya, membuat aplikasi web PHP dengan satu fitur utama yang bisa dicoba tanpa login (dengan data contoh), lalu mengumpulkan tautan GitHub, cara menjalankan, dan bukti fitur berjalan.

**Yang dilakukan Claude:**

1. Mengekstrak zip: isinya `index.php`, `README.md`, dan dua tangkapan layar (desktop dan mobile).
2. Membaca seluruh kode `index.php` (272 baris) dan README, serta memeriksa tangkapan layar.
3. Memasang PHP 8.3 di lingkungan Claude, menjalankan pengecekan sintaks (`php -l`), lalu menjalankan server bawaan PHP dan menguji dengan `curl`.

**Hasil pengujian awal:**

| Pengujian | Hasil |
|---|---|
| Sintaks PHP | Valid |
| Halaman utama | HTTP 200, 5 data contoh tampil |
| Tambah tugas valid | Berhasil |
| Tambah tugas tidak valid | Ditolak dengan pesan yang jelas |
| Token CSRF salah | Ditolak |
| Input `<script>` (XSS) | Tidak dieksekusi |
| Pencarian "basis" | 1 tugas ditampilkan |

Edit, ubah status, hapus, dan filter tidak diuji lewat `curl` (hanya dibaca dari kode).

**Temuan dan saran Claude:** aplikasi sudah memenuhi syarat tugas; yang masih perlu disiapkan mahasiswa adalah repositori GitHub, tautan atau bukti aplikasi berjalan, salinan sesi chat, dan cara menjalankan untuk Linux/macOS (README hanya menjelaskan Windows).

---

## 2. Tahap 2: Tugas UTS (tiga fitur dan Analisis Nilai Batas)

**Permintaan mahasiswa:** melanjutkan aplikasi hingga sekitar tiga fitur berfungsi, menguji satu fitur dengan Analisis Nilai Batas (*Boundary Value Analysis*), dan mengumpulkan laporan PDF dengan struktur: identitas aplikasi, fitur dan aturan batas, tabel kasus uji, serta bukti dan kesimpulan.

### 2.1 Keputusan desain

- Fitur 1 dan 2 sudah ada: **dashboard dan countdown deadline**, serta **kelola tugas** (tambah, edit, hapus, status, cari, filter).
- Fitur 3 yang ditambahkan: **subtugas (checklist) dengan bilah progres**.
- Aturan yang diuji: **satu tugas maksimal 5 subtugas** (aturan dengan batas jelas, diuji penuh lewat antarmuka).
- Aturan panjang teks tidak dipilih karena atribut `maxlength` di browser memotong teks sehingga nilai di atas batas tidak bisa dimasukkan lewat antarmuka.

### 2.2 Perubahan kode di `index.php`

- Konstanta `MAKS_SUBTUGAS = 5` dan `MAKS_TEKS_SUBTUGAS = 60`.
- Aksi baru: `subtambah`, `subcentang`, `subhapus`, lengkap dengan validasi teks (1-60 karakter), pemeriksaan batas jumlah di sisi server, dan token CSRF.
- Data contoh diberi subtugas (tugas uji "Laporan Praktikum Basis Data" memiliki 3 subtugas).
- Tampilan: daftar subtugas dengan kotak centang, bilah progres, lencana kuota (misalnya `kuota 3/5`), dan kotak pesan yang menempel di atas layar agar terlihat setelah halaman berpindah ke kartu tugas.
- **Bug yang ditemukan dan diperbaiki:** mengedit tugas sebelumnya menimpa seluruh data tugas sehingga subtugas hilang. Sekarang subtugas dipertahankan saat tugas disimpan.
- Lencana kuota diganti dari "batas 0 dari 5" (membingungkan) menjadi "kuota 0/5".

### 2.3 Rancangan uji nilai batas

Hasil yang diharapkan ditulis lebih dulu di `tests/kasus_uji.json` sebelum uji dijalankan. Kondisi awal: tugas uji punya 3 subtugas. Setiap percobaan memasukkan teks yang sama dan valid ("Subtugas uji").

| Kode | Nilai uji (jumlah subtugas setelah penambahan) | Hasil yang diharapkan |
|---|---|---|
| TC-01 | 4 (batas - 1) | Diterima, pesan "Subtugas ditambahkan (4 dari 5)." |
| TC-02 | 5 (tepat batas) | Diterima, pesan "Subtugas ditambahkan (5 dari 5)." |
| TC-03 | 6 (batas + 1) | Ditolak, pesan "Subtugas ditolak: satu tugas maksimal 5 subtugas.", jumlah tetap 5 |

### 2.4 Pelaksanaan uji

- Skrip `tests/jalankan_uji.cjs` memakai browser Chromium headless (`puppeteer-core`) untuk mengetik dan menekan tombol lewat antarmuka, membandingkan hasil dengan harapan, dan menyimpan tangkapan layar serta `hasil.json` di `tests/bukti/`.
- Hasil: **TC-01, TC-02, dan TC-03 semuanya LULUS** (3 dari 3).
- Uji dijalankan beberapa kali. Dua masalah pada **bukti** (bukan pada aplikasi) ditemukan dan diperbaiki di skrip:
  1. Tangkapan layar kondisi awal terambil saat halaman masih bergulir halus (*smooth scroll*). Diperbaiki dengan mematikan smooth scroll sebelum mengambil gambar.
  2. Kotak pesan menutupi judul kartu tugas pada tangkapan layar. Diperbaiki dengan menggeser posisi gulir 90 px.
- Setelah perbaikan, tangkapan layar diperiksa langsung dan menampilkan pesan serta judul kartu dengan jelas.

### 2.5 Berkas yang dihasilkan

- `index.php` versi baru (tiga fitur).
- `README.md` diperbarui: tiga fitur, cara menjalankan lintas OS, bagian Pengujian, dan struktur proyek.
- `tests/kasus_uji.json`, `tests/jalankan_uji.cjs`, `tests/bukti/` (empat tangkapan layar dan `hasil.json`).
- Tangkapan layar README (`desktop.png`, `mobile.png`) dibuat ulang dari versi terbaru.
- `Laporan-UTS-DeadlineKu.pdf` (4 halaman), berisi tabel kasus uji dan bukti. Kolom nama, NIM, kelas, tautan repositori, dan tautan sesi chat sengaja dikosongkan dengan penanda `[ISI: ...]`.
- Semuanya dikemas dalam `deadlineku.zip`.

**Batasan yang dinyatakan Claude:** pengujian hanya mencakup batas atas jumlah subtugas (bukan seluruh aturan aplikasi); tangkapan layar README dibuat ulang tetapi tidak diperiksa satu per satu.

---

## 3. Tahap 3: Penyesuaian laporan yang sudah diedit mahasiswa

**Permintaan mahasiswa:** mengunggah `Laporan-UTS-DeadlineKu.docx` yang sudah diubah, lalu meminta Claude menyesuaikan bagian yang masih belum ada.

**Yang dilakukan Claude:**

1. Membaca isi dokumen. Nama, NIM, kelas, dan tautan repositori sudah diisi mahasiswa; yang tersisa hanya placeholder tautan sesi chat di Lampiran.
2. Memeriksa repositori GitHub yang disebut di dokumen: repo publik dan bisa dibuka, tetapi isinya masih versi lama (hanya `README.md`, `index.php`, `desktop.png`, `mobile.png`; belum ada subtugas, `tests/`, maupun PDF). Berkas `docs/sesi-chat.md` belum ada (HTTP 404).
3. Mengganti placeholder dengan tautan `https://github.com/hendrodunggio007-ux/Deadlineku/blob/main/docs/sesi-chat.md`, serta menghapus sorotan kuning pada nama, NIM, dan kelas yang sudah terisi.
4. Memvalidasi struktur docx (lulus), merender ulang (tetap 4 halaman), dan menyimpan `Laporan-UTS-DeadlineKu-final.docx`.

**Peringatan dari Claude:** repositori harus diperbarui dengan isi `deadlineku.zip` dan berkas ini harus diunggah sebagai `docs/sesi-chat.md` agar tautan di laporan tidak 404.

---

## 4. Tahap 4: Ringkasan sesi

Mahasiswa meminta ringkasan sesi chat dalam format Markdown untuk diunggah ke GitHub. Berkas inilah hasilnya.

---

## 5. Ringkasan peran LLM dan pekerjaan mahasiswa

| Dikerjakan LLM (Claude) | Dikerjakan mahasiswa |
|---|---|
| Menganalisis dan menguji kode awal | Menentukan masalah, tugas, dan arah pengerjaan |
| Menambah fitur subtugas dan memperbaiki bug | Mengisi identitas (nama, NIM, kelas) di laporan |
| Merancang kasus uji, menjalankan uji lewat browser, dan mengumpulkan bukti | Membuat dan mengelola repositori GitHub |
| Menyusun README dan laporan PDF | Mengedit laporan dalam format Word |
| Memeriksa repositori dan menyesuaikan laporan Word | Mengunggah kode, laporan, dan berkas sesi chat ke GitHub |

Seluruh hasil uji di atas dijalankan Claude di lingkungannya sendiri (PHP 8.3.6, server bawaan `php -S`). Mahasiswa disarankan menjalankan ulang aplikasi dan skrip uji di komputer sendiri sebelum mengumpulkan.
