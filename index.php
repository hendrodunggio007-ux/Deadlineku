<?php
/* DeadlineKu - pengingat tugas kuliah (satu file, data di PHP Session) */

// ===== 1. KONFIGURASI =====
date_default_timezone_set('Asia/Makassar');
ini_set('session.gc_maxlifetime', '604800');
session_set_cookie_params(['lifetime' => 604800, 'httponly' => true, 'samesite' => 'Lax']);
session_start();

const PRIORITAS = ['rendah' => 'Rendah', 'sedang' => 'Sedang', 'tinggi' => 'Tinggi'];
const STATUS = ['belum' => 'Belum dikerjakan', 'proses' => 'Sedang dikerjakan', 'selesai' => 'Selesai'];

// ===== 2. FUNGSI BANTU =====
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function teks($sumber, $k) { return is_string($sumber[$k] ?? null) ? trim($sumber[$k]) : ''; }
function idBaru() { return bin2hex(random_bytes(8)); }
function pindah($pesan, $tipe = 'ok', $ke = '') {
    $_SESSION['flash'] = [$tipe, $pesan];
    header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?') . $ke, true, 303);
    exit;
}

function dataContoh() {
    // [nama, matkul, deskripsi, selisih hari, jam, prioritas, status]
    $contoh = [
        ['Makalah Pemrograman Web', 'Pemrograman Web', 'Makalah tentang keamanan aplikasi web, minimal 10 halaman.', 1, '23:59', 'tinggi', 'proses'],
        ['Laporan Praktikum Basis Data', 'Basis Data', 'Laporan normalisasi tabel sampai bentuk 3NF.', 2, '17:00', 'sedang', 'belum'],
        ['Presentasi Sistem Informasi', 'Sistem Informasi', 'Slide analisis sistem informasi akademik.', 6, '10:00', 'sedang', 'belum'],
        ['Tugas Algoritma dan Pemrograman', 'Algoritma dan Pemrograman', 'Latihan rekursi dan algoritma pengurutan.', -2, '23:59', 'tinggi', 'belum'],
        ['Review Jurnal Metodologi Penelitian', 'Metodologi Penelitian', 'Ringkas dan kritisi satu jurnal terakreditasi.', -1, '12:00', 'rendah', 'selesai'],
    ];
    $hasil = [];
    foreach ($contoh as [$nama, $matkul, $desk, $hari, $jam, $prio, $status]) {
        $hasil[idBaru()] = ['nama' => $nama, 'matkul' => $matkul, 'deskripsi' => $desk,
            'tanggal' => date('Y-m-d', strtotime("$hari days")), 'jam' => $jam,
            'prioritas' => $prio, 'status' => $status];
    }
    return $hasil;
}

// Mengembalikan [warna, label countdown, apakah terlambat]
function pengingat($t) {
    $kini = new DateTime();
    $batas = new DateTime($t['tanggal'] . ' ' . $t['jam']);
    $hari = (int)(new DateTime('today'))->diff(new DateTime($t['tanggal']))->format('%r%a');
    if ($t['status'] === 'selesai') return ['biru', 'Selesai', false];
    if ($batas < $kini) return ['merah', $hari < 0 ? 'Terlambat ' . abs($hari) . ' hari' : 'Terlambat hari ini', true];
    if ($hari === 0) return ['kuning', 'Hari ini', false];
    if ($hari === 1) return ['kuning', 'Besok', false];
    return [$hari <= 3 ? 'kuning' : 'hijau', "$hari hari lagi", false];
}

// Validasi form; mengembalikan [data, daftar error]
function validasi($in) {
    $d = [];
    foreach (['nama', 'matkul', 'deskripsi', 'tanggal', 'jam', 'prioritas'] as $k) $d[$k] = teks($in, $k);
    $err = [];
    if (!preg_match('/^.{1,100}$/u', $d['nama'])) $err[] = 'Nama tugas wajib diisi (maksimal 100 karakter).';
    if (!preg_match('/^.{1,80}$/u', $d['matkul'])) $err[] = 'Mata kuliah wajib diisi (maksimal 80 karakter).';
    if (!preg_match('/^.{0,500}$/su', str_replace("\r\n", "\n", $d['deskripsi']))) $err[] = 'Deskripsi maksimal 500 karakter.';
    $tgl = DateTime::createFromFormat('!Y-m-d', $d['tanggal']);
    if (!$tgl || $tgl->format('Y-m-d') !== $d['tanggal']) $err[] = 'Tanggal pengumpulan tidak valid.';
    if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/D', $d['jam'])) $err[] = 'Jam pengumpulan tidak valid.';
    if (!isset(PRIORITAS[$d['prioritas']])) $err[] = 'Pilih prioritas yang tersedia.';
    return [$d, $err];
}

// ===== 3. DATA AWAL (hanya sekali per sesi) =====
if (!isset($_SESSION['tugas'])) $_SESSION['tugas'] = dataContoh();
if (!isset($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));

// ===== 4. PROSES POST (pola Post/Redirect/Get) =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], teks($_POST, 'csrf'))) pindah('Sesi formulir tidak valid. Silakan coba lagi.', 'gagal');
    $aksi = teks($_POST, 'aksi');
    $id = teks($_POST, 'id');
    if ($id !== '' && !isset($_SESSION['tugas'][$id])) pindah('Tugas tidak ditemukan.', 'gagal');

    if ($aksi === 'simpan') {
        [$d, $err] = validasi($_POST);
        if ($err) {
            $_SESSION['lama'] = $d;
            pindah(implode(' ', $err), 'gagal', ($id ? "?edit=$id" : '') . '#form');
        }
        $baru = $id === '';
        if ($baru) $id = idBaru();
        $d['status'] = $_SESSION['tugas'][$id]['status'] ?? 'belum';
        $_SESSION['tugas'][$id] = $d;
        pindah($baru ? 'Tugas berhasil ditambahkan.' : 'Perubahan tugas disimpan.', 'ok', '#daftar');
    }
    if ($aksi === 'status' && $id !== '' && isset(STATUS[teks($_POST, 'status')])) {
        $_SESSION['tugas'][$id]['status'] = teks($_POST, 'status');
        pindah('Status tugas diperbarui.', 'ok', '#daftar');
    }
    if ($aksi === 'hapus' && $id !== '') {
        unset($_SESSION['tugas'][$id]);
        pindah('Tugas dihapus.', 'ok', '#daftar');
    }
    pindah('Permintaan tidak dikenali.', 'gagal');
}

// ===== 5. SIAPKAN DATA TAMPILAN =====
$semua = $_SESSION['tugas'];
uasort($semua, fn($a, $b) => strcmp($a['tanggal'] . $a['jam'], $b['tanggal'] . $b['jam']));

$stat = ['total' => count($semua), 'belum' => 0, 'proses' => 0, 'selesai' => 0, 'terlambat' => 0];
foreach ($semua as $t) {
    $stat[$t['status']]++;
    if (pengingat($t)[2]) $stat['terlambat']++;
}
$terdekat = array_slice(array_filter($semua, fn($t) => $t['status'] !== 'selesai' && !pengingat($t)[2]), 0, 3, true);

$cari = teks($_GET, 'cari');
$filter = teks($_GET, 'filter') ?: 'semua';
$daftar = array_filter($semua, function ($t) use ($cari, $filter) {
    if ($cari !== '' && stripos($t['nama'], $cari) === false && stripos($t['matkul'], $cari) === false) return false;
    if ($filter === 'terlambat') return pengingat($t)[2];
    return $filter === 'semua' || $t['status'] === $filter;
});

$editId = teks($_GET, 'edit');
if (!isset($semua[$editId])) $editId = '';
$form = $_SESSION['lama'] ?? ($semua[$editId] ?? ['nama' => '', 'matkul' => '', 'deskripsi' => '', 'tanggal' => date('Y-m-d', strtotime('+1 day')), 'jam' => '23:59', 'prioritas' => 'sedang']);
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash'], $_SESSION['lama']);
$csrf = '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>DeadlineKu - Pengingat Tugas Kuliah</title>
<style>
:root{--navy:#14285a;--biru:#dceafe;--latar:#f5f8fe;--garis:#dbe3f2;--abu:#586684}
*{box-sizing:border-box}
html{scroll-behavior:smooth}
body{margin:0;background:var(--latar);color:var(--navy);font:15px/1.5 "Segoe UI",system-ui,sans-serif;overflow-wrap:anywhere}
.wadah{max-width:1100px;margin:auto;padding:0 16px}
header{background:var(--navy);color:#fff;padding:14px 0}
header .wadah{display:flex;flex-wrap:wrap;gap:10px;justify-content:space-between;align-items:center}
.logo{font-size:22px;font-weight:800}
nav a{color:#fff;text-decoration:none;display:inline-block;padding:8px 12px;border-radius:8px}
nav a:hover{background:#ffffff22}
h1{font-size:26px;margin:24px 0 2px}h2{font-size:19px;margin:0 0 12px}h3{font-size:16px;margin:0}
p{margin:4px 0;color:var(--abu)}
.stat{display:grid;grid-template-columns:repeat(5,1fr);gap:12px;margin:18px 0}
.stat div,.panel,.tugas{background:#fff;border:1px solid var(--garis);border-radius:16px;box-shadow:0 6px 18px #14285a0d}
.stat div{padding:14px 16px}.stat b{display:block;font-size:30px}
.panel{padding:18px;margin-bottom:18px;scroll-margin-top:12px}
.grid{display:grid;grid-template-columns:340px minmax(0,1fr);gap:18px;align-items:start}
label{display:block;font-weight:600;margin:10px 0 4px}
input,select,textarea,button,.tombol{font:inherit;min-height:42px;border-radius:10px;border:1px solid var(--garis);padding:8px 12px;background:#fff;color:var(--navy);max-width:100%}
form.isian input,form.isian select,form.isian textarea{width:100%}
button,.tombol{cursor:pointer;font-weight:600;text-decoration:none;display:inline-block}
.utama{background:var(--navy);color:#fff}.hapus{color:#a51d2d;background:#fff0f1}
:focus-visible{outline:3px solid #5b93f5;outline-offset:2px}
.baris{display:flex;flex-wrap:wrap;gap:8px;align-items:center}
.duo{display:grid;grid-template-columns:1fr 1fr;gap:8px}
.tugas{display:grid;grid-template-columns:130px minmax(0,1fr);margin-bottom:12px;overflow:hidden}
.hitung{display:flex;align-items:center;justify-content:center;text-align:center;padding:12px;font-size:18px;font-weight:800;background:var(--w)}
.isi{padding:14px 16px}
.hijau{--w:#d5f3df}.kuning{--w:#ffefb8}.merah{--w:#ffd9dc}.biru{--w:var(--biru)}
.lencana{display:inline-block;background:var(--w,#eef1f8);border-radius:99px;padding:2px 10px;font-size:13px;font-weight:600}
.pesan{padding:12px 16px;border-radius:12px;margin-top:16px;background:#d5f3df}.pesan.gagal{background:#ffd9dc}
.dekat{display:flex;justify-content:space-between;gap:12px;padding:9px 0;border-top:1px solid var(--garis)}
footer{text-align:center;color:var(--abu);padding:20px}
@media(max-width:820px){.grid{grid-template-columns:minmax(0,1fr)}.stat{grid-template-columns:repeat(2,1fr)}.stat div:first-child{grid-column:span 2}}
@media(max-width:480px){.tugas{grid-template-columns:minmax(0,1fr)}.duo{grid-template-columns:minmax(0,1fr)}}
</style>
</head>
<body>
<header><div class="wadah">
    <span class="logo">⏰ DeadlineKu</span>
    <nav><a href="#dashboard">Dashboard</a><a href="#form">Tambah tugas</a><a href="#daftar">Daftar tugas</a></nav>
</div></header>

<main class="wadah" id="dashboard">
    <?php if ($flash): ?><div class="pesan <?= e($flash[0]) ?>" role="alert"><?= e($flash[1]) ?></div><?php endif; ?>
    <h1>Tugas kuliahmu</h1>
    <p><?= date('d/m/Y, H:i') ?> WITA</p>

    <section class="stat">
    <?php foreach (['total' => '📚 Total tugas', 'belum' => '📝 Belum dikerjakan', 'proses' => '⏳ Sedang dikerjakan', 'selesai' => '✅ Selesai', 'terlambat' => '⚠️ Terlambat'] as $k => $label): ?>
        <div><?= $label ?><b><?= $stat[$k] ?></b></div>
    <?php endforeach; ?>
    </section>

    <section class="panel">
        <h2>Deadline terdekat</h2>
        <?php foreach ($terdekat as $t): [$warna, $label] = pengingat($t); ?>
            <div class="dekat"><span><b><?= e($t['nama']) ?></b><br><?= e($t['matkul']) ?></span><span><span class="lencana <?= $warna ?>"><?= e($label) ?></span></span></div>
        <?php endforeach; ?>
        <?php if (!$terdekat): ?><p>Tidak ada deadline yang akan datang.</p><?php endif; ?>
    </section>

    <div class="grid">
    <section class="panel" id="form">
        <h2><?= $editId ? 'Edit tugas' : 'Tambah tugas' ?></h2>
        <form method="post" class="isian">
            <?= $csrf ?><input type="hidden" name="aksi" value="simpan"><input type="hidden" name="id" value="<?= e($editId) ?>">
            <label for="nama">Nama tugas</label><input id="nama" name="nama" maxlength="100" required value="<?= e($form['nama']) ?>">
            <label for="matkul">Mata kuliah</label><input id="matkul" name="matkul" maxlength="80" required value="<?= e($form['matkul']) ?>">
            <label for="deskripsi">Deskripsi</label><textarea id="deskripsi" name="deskripsi" rows="3" maxlength="500"><?= e($form['deskripsi']) ?></textarea>
            <div class="duo">
                <div><label for="tanggal">Tanggal</label><input type="date" id="tanggal" name="tanggal" required value="<?= e($form['tanggal']) ?>"></div>
                <div><label for="jam">Jam (WITA)</label><input type="time" id="jam" name="jam" required value="<?= e($form['jam']) ?>"></div>
            </div>
            <label for="prioritas">Prioritas</label>
            <select id="prioritas" name="prioritas"><?php foreach (PRIORITAS as $k => $v): ?><option value="<?= $k ?>" <?= $form['prioritas'] === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select>
            <p class="baris"><button class="utama"><?= $editId ? 'Simpan perubahan' : 'Simpan tugas' ?></button>
            <?php if ($editId): ?><a class="tombol" href="?#daftar">Batal</a><?php endif; ?></p>
        </form>
    </section>

    <section class="panel" id="daftar">
        <h2>Daftar tugas</h2>
        <form method="get" action="#daftar" class="baris">
            <input type="search" name="cari" placeholder="Cari tugas atau mata kuliah" aria-label="Cari" value="<?= e($cari) ?>">
            <select name="filter" aria-label="Filter">
            <?php foreach (['semua' => 'Semua tugas'] + STATUS + ['terlambat' => 'Terlambat'] as $k => $v): ?><option value="<?= $k ?>" <?= $filter === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?>
            </select>
            <button class="utama">Cari</button><a class="tombol" href="?#daftar">Reset</a>
        </form>
        <p><?= count($daftar) ?> tugas ditampilkan, diurutkan dari deadline paling awal.</p>

        <?php foreach ($daftar as $id => $t): [$warna, $label] = pengingat($t); ?>
        <article class="tugas <?= $warna ?>">
            <div class="hitung"><?= e($label) ?></div>
            <div class="isi">
                <h3><?= e($t['nama']) ?></h3>
                <p><?= e($t['matkul']) ?></p>
                <?php if ($t['deskripsi'] !== ''): preg_match('/^.{0,100}/su', $t['deskripsi'], $m); ?>
                    <p><?= e($m[0]) . ($m[0] !== $t['deskripsi'] ? '…' : '') ?></p>
                <?php endif; ?>
                <p>Deadline: <b><?= date('d/m/Y', strtotime($t['tanggal'])) ?>, <?= e($t['jam']) ?></b></p>
                <p><span class="lencana <?= ['rendah' => 'hijau', 'sedang' => 'kuning', 'tinggi' => 'merah'][$t['prioritas']] ?>">Prioritas <?= PRIORITAS[$t['prioritas']] ?></span> <span class="lencana"><?= STATUS[$t['status']] ?></span></p>
                <div class="baris">
                    <form method="post" class="baris">
                        <?= $csrf ?><input type="hidden" name="aksi" value="status"><input type="hidden" name="id" value="<?= e($id) ?>">
                        <select name="status" aria-label="Ubah status" class="ubah-status"><?php foreach (STATUS as $k => $v): ?><option value="<?= $k ?>" <?= $t['status'] === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select>
                        <button>Ubah status</button>
                    </form>
                    <a class="tombol" href="?edit=<?= e($id) ?>#form">Edit</a>
                    <form method="post" class="form-hapus" data-nama="<?= e($t['nama']) ?>">
                        <?= $csrf ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= e($id) ?>">
                        <button class="hapus">Hapus</button>
                    </form>
                </div>
            </div>
        </article>
        <?php endforeach; ?>
        <?php if (!$daftar): ?><p>Tidak ada tugas yang cocok. Tekan Reset atau tambahkan tugas baru.</p><?php endif; ?>
    </section>
    </div>
</main>
<footer>DeadlineKu · Tugas individu Pemrograman Web</footer>

<script>
// Konfirmasi sebelum menghapus
document.querySelectorAll('.form-hapus').forEach(function (f) {
    f.addEventListener('submit', function (ev) {
        if (!confirm('Hapus tugas "' + f.dataset.nama + '"?')) ev.preventDefault();
    });
});
// Status langsung tersimpan saat pilihan diganti
document.querySelectorAll('.ubah-status').forEach(function (s) {
    s.addEventListener('change', function () { s.form.requestSubmit(); });
});
</script>
</body>
</html>
