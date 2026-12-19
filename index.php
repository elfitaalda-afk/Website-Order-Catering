<?php
require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/config/fungsi.php';
/** @var mysqli $conn */
require_once 'includes/cek_akses.php';

wajibPelanggan();

if (!isset($_SESSION['keranjang']) || !is_array($_SESSION['keranjang'])) {
    $_SESSION['keranjang'] = [];
}

$toko = getProfilToko($conn);
$toko_buka = (($toko['status_toko'] ?? 'Buka') === 'Buka');
$pesan_notif = '';
$pesan_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah_keranjang'])) {
    wajibCsrf();
    if (!$toko_buka) {
        $pesan_error = "Maaf, dapur sedang tutup sementara sehingga belum menerima pesanan baru.";
    } else {
        $id_menu      = (int) ($_POST['id_menu'] ?? 0);
        $jumlah_porsi = max(1, (int) ($_POST['jumlah_porsi'] ?? 1));

        $stmt_m = mysqli_prepare($conn, "SELECT id_menu, nama_menu, minimal_porsi FROM menu WHERE id_menu = ? AND status_menu = 'Tersedia' LIMIT 1");
        mysqli_stmt_bind_param($stmt_m, "i", $id_menu);
        mysqli_stmt_execute($stmt_m);
        $res_m = mysqli_stmt_get_result($stmt_m);
        $data_menu = mysqli_fetch_assoc($res_m);
        mysqli_stmt_close($stmt_m);

        if ($data_menu) {
            $min_porsi  = max(1, (int) $data_menu['minimal_porsi']);
            $qty_tambah = max($jumlah_porsi, $min_porsi);

            $_SESSION['keranjang'][$id_menu] = (int) ($_SESSION['keranjang'][$id_menu] ?? 0) + $qty_tambah;
            $pesan_notif = $data_menu['nama_menu'] . " (" . $qty_tambah . " porsi) berhasil masuk ke keranjang!";
        }
    }
}

$id_user = (int) $_SESSION['id_user'];
$nama_pelanggan = $_SESSION['nama_lengkap'] ?? 'Pelanggan';
$alamat_kirim = 'Belum diatur (atur di Profil Saya)';

$stmt_u = mysqli_prepare($conn, "SELECT nama_lengkap, alamat FROM users WHERE id_user = ? LIMIT 1");
mysqli_stmt_bind_param($stmt_u, "i", $id_user);
mysqli_stmt_execute($stmt_u);
$res_u = mysqli_stmt_get_result($stmt_u);
if ($data_user = mysqli_fetch_assoc($res_u)) {
    if (!empty($data_user['nama_lengkap'])) $nama_pelanggan = $data_user['nama_lengkap'];
    if (!empty($data_user['alamat']))       $alamat_kirim   = $data_user['alamat'];
}
mysqli_stmt_close($stmt_u);

$nama_toko  = !empty($toko['nama_toko']) ? $toko['nama_toko'] : 'Njam Njam Kitchen';
$min_hari   = (int) ($toko['minimal_hari_pesan'] ?? 1);
$kuota_hari = (int) ($toko['kuota_porsi_harian'] ?? 100);
$no_wa      = '6281234567890';

$q_admin = mysqli_query($conn, "SELECT no_whatsapp FROM users WHERE role = 'admin' LIMIT 1");
if ($q_admin && $adm = mysqli_fetch_assoc($q_admin)) {
    $wa_bersih = preg_replace('/[^0-9]/', '', $adm['no_whatsapp'] ?? '');
    if (strpos($wa_bersih, '0') === 0) $wa_bersih = '62' . substr($wa_bersih, 1);
    if ($wa_bersih !== '') $no_wa = $wa_bersih;
}

$daftar_menu = [];
$query_menu = mysqli_query($conn, "SELECT * FROM menu WHERE status_menu = 'Tersedia' ORDER BY id_menu ASC");
if ($query_menu) {
    while ($row = mysqli_fetch_assoc($query_menu)) {
        $kat = $row['kategori'] ?? 'Paket Katering';
        $ikon = '🍱';
        if (stripos($kat, 'prasmanan') !== false) $ikon = '🍲';
        elseif (stripos($kat, 'healthy') !== false) $ikon = '🥗';
        elseif (stripos($kat, 'snack') !== false) $ikon = '🧁';

        $foto_db = '';
        foreach (['foto_menu', 'foto', 'gambar', 'gambar_menu', 'image', 'img'] as $kol_foto) {
            if (!empty($row[$kol_foto])) {
                $foto_db = (string) $row[$kol_foto];
                break;
            }
        }

        $daftar_menu[] = [
            'id_menu'   => (int) $row['id_menu'],
            'nama_menu' => $row['nama_menu'],
            'kategori'  => $kat,
            'deskripsi' => $row['deskripsi'] ?? '',
            'harga'     => (int) $row['harga_satuan'],
            'min_porsi' => max(1, (int) $row['minimal_porsi']),
            'ikon'      => $ikon,
            'gambar'    => $foto_db
        ];
    }
}

function cariUrlFotoMenu($foto_db) {
    $foto_trim = str_replace('\\', '/', trim((string) $foto_db));
    if ($foto_trim === '') {
        return '';
    }

    if (preg_match('#^https?://#i', $foto_trim)) {
        return $foto_trim;
    }

    $path_bersih = ltrim(preg_replace('#^(\.\./|\./)+#', '', $foto_trim), '/');
    $path_decode = rawurldecode($path_bersih);

    // 1. Cek jika path relatif sudah tersimpan lengkap di database (mis. uploads/menu/foto.jpg)
    foreach (array_unique([$path_bersih, $path_decode]) as $kandidat_path) {
        if ($kandidat_path !== '' && strpos($kandidat_path, '..') === false && is_file(__DIR__ . '/' . $kandidat_path)) {
            return implode('/', array_map('rawurlencode', explode('/', $kandidat_path)));
        }
    }

    // 2. Cek beberapa kemungkinan folder penyimpanan foto menu
    $nama_file = basename($path_bersih);
    $nama_decode = rawurldecode($nama_file);
    $kandidat_nama = array_unique([$nama_file, $nama_decode]);

    $daftar_folder = [
        'uploads/menu/',
        'uploads/',
        'assets/uploads/menu/',
        'assets/uploads/',
        'assets/img/menu/',
        'assets/img/',
        'assets/images/menu/',
        'assets/images/',
        'img/menu/',
        'img/',
        'images/menu/',
        'images/',
        'admin/uploads/menu/',
        'admin/uploads/',
        'foto_menu/',
        'foto/',
    ];

    foreach ($daftar_folder as $folder) {
        foreach ($kandidat_nama as $fn) {
            if ($fn !== '' && $fn !== '.' && $fn !== '..' && is_file(__DIR__ . '/' . $folder . $fn)) {
                return $folder . rawurlencode($fn);
            }
        }
    }

    return '';
}

function formatHargaK($angka) {
    if ($angka >= 1000 && $angka % 1000 === 0) {
        return 'Rp ' . ($angka / 1000) . 'k / porsi';
    }
    return 'Rp ' . number_format($angka, 0, ',', '.') . ' / porsi';
}

$link_wa = "https://wa.me/" . $no_wa . "?text=" . urlencode("Halo " . $nama_toko . ", saya ingin konsultasi custom menu katering.");

include 'includes/header.php';
include 'includes/navbar.php';
?>

<?php if ($pesan_notif !== ''): ?>
    <div class="toast-alert" id="toastAlert">
        <span>✅ <?php echo htmlspecialchars($pesan_notif); ?></span>
        <a href="<?php echo BASE_URL; ?>/pelanggan/keranjang.php" class="toast-link">Lihat Keranjang →</a>
    </div>
<?php endif; ?>

<?php if ($pesan_error !== ''): ?>
    <div class="alert alert-error">⚠️ <?php echo htmlspecialchars($pesan_error); ?></div>
<?php endif; ?>

<?php if (!$toko_buka): ?>
    <div class="alert alert-error">🔴 <strong>Dapur Tutup Sementara:</strong> Mohon maaf, saat ini Njam Njam Kitchen sedang tidak menerima pesanan baru.</div>
<?php endif; ?>

<header class="top-header">
    <div class="greeting-box">
        <span class="greeting-tag">🍽️ Dapur Katering Rumahan & Acara</span>
        <h1>Halo, <?php echo htmlspecialchars($nama_pelanggan); ?>!</h1>
        <p>Mau pesan hidangan spesial untuk acara apa hari ini?</p>
    </div>

    <div class="search-address-box">
        <div class="search-input-wrap">
            <span class="search-icon">🔍</span>
            <input type="text" id="inputCariMenu" placeholder="Cari menu yang kamu mau.." autocomplete="off">
        </div>
        <div class="delivery-address">
            <span>📍</span>
            <span>Dikirim ke: <strong><?php echo htmlspecialchars($alamat_kirim); ?></strong></span>
        </div>
    </div>
</header>

<section class="promo-banner">
    <div class="promo-badge">INFO DAPUR</div>
    <div class="promo-text">
        🎉 Gratis Ongkir area sekitar UNP min. 15 porsi! Pemesanan maksimal <strong>H-<?php echo $min_hari; ?></strong> • Kapasitas dapur <strong><?php echo $kuota_hari; ?> porsi/hari</strong> ✨
    </div>
</section>

<section class="category-bar" id="categoryBar">
    <button type="button" class="cat-pill active" data-kategori="semua">Semua Menu 🍽️</button>
    <button type="button" class="cat-pill" data-kategori="nasi kotak">Nasi Kotak 🍱</button>
    <button type="button" class="cat-pill" data-kategori="prasmanan">Prasmanan 🍲</button>
    <button type="button" class="cat-pill" data-kategori="healthy">Healthy 🥗</button>
    <button type="button" class="cat-pill" data-kategori="snack">Snack Box 🧁</button>
</section>

<section class="menu-grid" id="menuGrid">
    <?php foreach ($daftar_menu as $menu): ?>
        <?php
            $kat_lower = strtolower(trim($menu['kategori']));
            $teks_harga = (strpos($kat_lower, 'prasmanan') !== false ? 'Mulai ' : '') . formatHargaK($menu['harga']);
            $url_foto_menu = cariUrlFotoMenu($menu['gambar']);
        ?>
        <article class="menu-card"
                 data-nama="<?php echo htmlspecialchars(strtolower($menu['nama_menu'] . ' ' . $menu['deskripsi'])); ?>"
                 data-kategori="<?php echo htmlspecialchars($kat_lower); ?>">
            <div class="menu-visual">
                <?php if ($url_foto_menu !== ''): ?>
                    <img src="<?php echo htmlspecialchars($url_foto_menu); ?>" alt="<?php echo htmlspecialchars($menu['nama_menu']); ?>" class="menu-thumb" onerror="this.style.display='none'; if(this.nextElementSibling) this.nextElementSibling.style.display='';">
                    <div class="menu-emoji-art" style="display: none;"><?php echo $menu['ikon']; ?></div>
                <?php else: ?>
                    <div class="menu-emoji-art"><?php echo $menu['ikon']; ?></div>
                <?php endif; ?>
                <span class="menu-cat-tag"><?php echo htmlspecialchars($menu['kategori']); ?></span>
            </div>

            <div class="menu-content">
                <h3 class="menu-title"><?php echo htmlspecialchars($menu['nama_menu']); ?></h3>
                <?php if (!empty($menu['deskripsi'])): ?>
                    <p class="menu-desc"><?php echo htmlspecialchars($menu['deskripsi']); ?></p>
                <?php endif; ?>
                <div class="menu-meta-row">
                    <span class="menu-min">Min. <?php echo $menu['min_porsi']; ?> porsi</span>
                    <span class="menu-price"><?php echo htmlspecialchars($teks_harga); ?></span>
                </div>

                <form method="POST" action="" class="menu-form">
                    <?php echo csrfField(); ?>
                    <input type="hidden" name="id_menu" value="<?php echo $menu['id_menu']; ?>">
                    <div class="qty-add-group">
                        <input type="number" name="jumlah_porsi" class="qty-input" min="<?php echo $menu['min_porsi']; ?>" value="<?php echo $menu['min_porsi']; ?>" title="Jumlah Porsi" <?php echo !$toko_buka ? 'disabled' : 'required'; ?>>
                        <button type="submit" name="tambah_keranjang" class="btn-add-cart" <?php echo !$toko_buka ? 'disabled style="opacity:0.5;cursor:not-allowed;"' : ''; ?>>
                            <span>+</span> Keranjang
                        </button>
                    </div>
                </form>
            </div>
        </article>
    <?php endforeach; ?>
</section>

<div class="empty-search" id="emptySearch" style="display: none;">
    🍽️ Paket menu yang kamu cari belum ditemukan. Coba kata kunci atau kategori lain ya!
</div>

<section class="info-card" style="flex-direction: row; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 16px; min-height: unset;">
    <div style="display: flex; align-items: center; gap: 14px;">
        <div class="info-icon-circle">👩‍🍳</div>
        <div>
            <p class="info-title">Butuh Paket Khusus Acara?</p>
            <p class="info-sub" style="margin-bottom: 0;">Jika ada kendala silahkan hubungi admin Njam-Njam Kitchen</p>
        </div>
    </div>
    <a href="<?php echo htmlspecialchars($link_wa); ?>" target="_blank" rel="noopener" class="btn-wa">
        Hubungi WhatsApp 💬
    </a>
</section>

<script>
    const inputCariMenu = document.getElementById('inputCariMenu');
    const categoryPills = document.querySelectorAll('.cat-pill');
    const menuCards     = document.querySelectorAll('.menu-card');
    const emptySearch   = document.getElementById('emptySearch');
    let kategoriAktif   = 'semua';

    function filterMenu() {
        const kataKunci = inputCariMenu.value.toLowerCase().trim();
        let jumlahTampil = 0;

        menuCards.forEach(card => {
            const namaMenu = card.getAttribute('data-nama');
            const katMenu  = card.getAttribute('data-kategori');
            const cocokKata = namaMenu.includes(kataKunci);
            const cocokKat  = kategoriAktif === 'semua' || katMenu.includes(kategoriAktif);

            if (cocokKata && cocokKat) {
                card.style.display = 'flex';
                jumlahTampil++;
            } else {
                card.style.display = 'none';
            }
        });

        emptySearch.style.display = jumlahTampil === 0 ? 'block' : 'none';
    }

    inputCariMenu.addEventListener('input', filterMenu);
    categoryPills.forEach(pill => {
        pill.addEventListener('click', () => {
            categoryPills.forEach(btn => btn.classList.remove('active'));
            pill.classList.add('active');
            kategoriAktif = pill.getAttribute('data-kategori');
            filterMenu();
        });
    });

    const toastAlert = document.getElementById('toastAlert');
    if (toastAlert) {
        setTimeout(() => {
            toastAlert.style.opacity = '0';
            setTimeout(() => toastAlert.remove(), 400);
        }, 4000);
    }
</script>

<?php include 'includes/footer.php'; ?>