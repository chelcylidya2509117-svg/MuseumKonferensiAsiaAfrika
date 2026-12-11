<?php
// fungsi.php - Fungsi bantu yang dipakai semua halaman.
// Wajib di-include paling atas, sebelum ada keluaran HTML apa pun.

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/service/database.php";

// Mengamankan teks sebelum dicetak ke HTML (mencegah XSS)
function e($teks) {
    return htmlspecialchars((string) $teks, ENT_QUOTES, "UTF-8");
}

// Menjalankan kueri berparameter (prepared statement) dan mengembalikan statement-nya.
// $tipe: i = integer, s = string, d = double. Contoh: jalankan("... WHERE id = ?", "i", [$id])
function jalankan($sql, $tipe = "", $param = []) {
    global $koneksi;
    $stmt = mysqli_prepare($koneksi, $sql);
    if ($tipe !== "") {
        mysqli_stmt_bind_param($stmt, $tipe, ...$param);
    }
    mysqli_stmt_execute($stmt);
    return $stmt;
}

// Mengambil satu baris hasil SELECT sebagai array asosiatif (atau null)
function ambil_satu($sql, $tipe = "", $param = []) {
    $stmt  = jalankan($sql, $tipe, $param);
    $hasil = mysqli_stmt_get_result($stmt);
    $baris = mysqli_fetch_assoc($hasil);
    return $baris ?: null;
}

// ---------- Sesi & hak akses ----------
function sudah_login() {
    return !empty($_SESSION["id_anggota"]);
}

function adalah_admin() {
    return sudah_login() && ($_SESSION["peran"] ?? "") === "admin";
}

// Penjaga halaman: hanya yang sudah login
function wajib_login() {
    if (!sudah_login()) {
        header("Location: login.php?perlu=login");
        exit;
    }
}

// Penjaga halaman: hanya admin
function wajib_admin() {
    wajib_login();
    if (!adalah_admin()) {
        http_response_code(403);
        $judul_halaman = "Akses Ditolak - Museum KAA";
        include __DIR__ . "/layout/header.php";
        echo '<div class="main-layout"><main><h2 class="section-title">AKSES DITOLAK</h2>'
           . '<p class="pesan pesan-gagal">Halaman ini hanya untuk admin. Akun Anda terdaftar sebagai anggota biasa.</p>'
           . '<p><a class="btn-primary" href="katalog.php">Kembali ke Katalog</a></p></main></div>';
        include __DIR__ . "/layout/footer.php";
        exit;
    }
}

// ---------- Token CSRF untuk formulir yang mengubah data ----------
function csrf_token() {
    if (empty($_SESSION["csrf"])) {
        $_SESSION["csrf"] = bin2hex(random_bytes(16));
    }
    return $_SESSION["csrf"];
}

function csrf_valid() {
    return isset($_POST["csrf"], $_SESSION["csrf"]) && hash_equals($_SESSION["csrf"], $_POST["csrf"]);
}

// Gambar koleksi dipetakan dari nomor inventaris (tabel belum punya kolom gambar)
function gambar_koleksi(string $nomorInventaris, string $kategori = '', int $idKoleksi = 0): string
{
    $nomor = strtoupper(trim($nomorInventaris));

    // Pemetaan tetap per nomor inventaris (sesuaikan dengan file .png di folder arsip_kaa)
    $mapNomor = [
        'KAA-1955-001' => 'desasila.png',
        'KAA-1955-002' => 'naskah.png',
        'KAA-1955-003' => 'ruang.png',
        'KAA-1955-004' => 'jurnalis.png',
        'KAA-1955-005' => 'negara.png',
        'KAA-1955-006' => 'menteri.png',
        'KAA-1995-007' => 'sejarah.png',
    ];

    if (isset($mapNomor[$nomor]) && file_exists(__DIR__ . '/' . $mapNomor[$nomor])) {
        return $mapNomor[$nomor];
    }

    // Jika ada koleksi baru yang nomor inventarisnya belum masuk $mapNomor,
    // gunakan variasi berdasarkan ID koleksi agar tidak menumpuk di satu gambar saja
    $galeri = ['desasila.png', 'naskah.png', 'ruang.png', 'jurnalis.png', 'negara.png', 'menteri.png', 'sejarah.png'];
    $tersedia = array_values(array_filter($galeri, fn($f) => file_exists(__DIR__ . '/' . $f)));

    if (!empty($tersedia)) {
        $index = $idKoleksi > 0
            ? (($idKoleksi - 1) % count($tersedia))
            : (crc32($nomor) % count($tersedia));
        return $tersedia[$index];
    }

    return 'naskah.png';
}