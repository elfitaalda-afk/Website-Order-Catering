<?php
require_once 'config/koneksi.php';
require_once 'config/fungsi.php';

if (!isset($_SESSION['id_user'])) {
    header("Location: " . BASE_URL . "/login.php");
    exit;
}

if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
    header("Location: " . BASE_URL . "/admin/dashboard.php");
    exit;
}

if (!isset($_SESSION['keranjang']) || !is_array($_SESSION['keranjang'])) {
    $_SESSION['keranjang'] = [];
}

$pesan_notif = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah_keranjang'])) {
    $id_menu      = (int) $_POST['id_menu'];
    $jumlah_porsi = max(1, (int) $_POST['jumlah_porsi']);

    $q_menu = mysqli_query($conn, "SELECT * FROM menu WHERE id_menu = $id_menu AND status_menu = 'Tersedia' LIMIT 1");
    $data_menu = mysqli_fetch_assoc($q_menu);

    if ($data_menu) {
        $min_porsi = max(1, (int) $data_menu['minimal_porsi']);
        $qty_tambah = max($jumlah_porsi, $min_porsi);

        if (isset($_SESSION['keranjang'][$id_menu])) {
            if (is_array($_SESSION['keranjang'][$id_menu])) {
                $_SESSION['keranjang'][$id_menu]['jumlah'] += $qty_tambah;
                $_SESSION['keranjang'][$id_menu]['qty'] = $_SESSION['keranjang'][$id_menu]['jumlah'];
            } else {
                $_SESSION['keranjang'][$id_menu] = (int) $_SESSION['keranjang'][$id_menu] + $qty_tambah;
            }
        } else {
            $_SESSION['keranjang'][$id_menu] = $qty_tambah;
        }

        $pesan_notif = $data_menu['nama_menu'] . " (" . $qty_tambah . " porsi) berhasil masuk ke keranjang!";
    }
}

$id_user = (int) $_SESSION['id_user'];
$nama_pelanggan = !empty($_SESSION['nama_lengkap']) ? $_SESSION['nama_lengkap'] : 'Pelanggan';
$alamat_kirim = 'Jl. Prof. Dr. Hamka, Padang';

$query_user = mysqli_query($conn, "SELECT * FROM users WHERE id_user = $id_user LIMIT 1");
if ($query_user && mysqli_num_rows($query_user) > 0) {
    $data_user = mysqli_fetch_assoc($query_user);
    if (!empty($data_user['nama_lengkap'])) {
        $nama_pelanggan = $data_user['nama_lengkap'];
    }
    if (!empty($data_user['alamat'])) {
        $alamat_kirim = $data_user['alamat'];
    }
}

$toko = getProfilToko($conn);
$nama_toko   = !empty($toko['nama_toko']) ? $toko['nama_toko'] : 'Aldaura Space';
$alamat_toko = !empty($toko['alamat_lengkap']) ? $toko['alamat_lengkap'] : 'Jl. Prof. Dr. Hamka, Air Tawar, Padang';
$min_hari    = (int) ($toko['minimal_hari_pesan'] ?? 1);
$kuota_hari  = (int) ($toko['kuota_porsi_harian'] ?? 100);
$no_wa       = '6281234567890';

$q_admin = mysqli_query($conn, "SELECT no_whatsapp FROM users WHERE role = 'admin' LIMIT 1");
if ($q_admin && mysqli_num_rows($q_admin) > 0) {
    $adm = mysqli_fetch_assoc($q_admin);
    if (!empty($adm['no_whatsapp'])) {
        $wa_bersih = preg_replace('/[^0-9]/', '', $adm['no_whatsapp']);
        if (strpos($wa_bersih, '0') === 0) {
            $wa_bersih = '62' . substr($wa_bersih, 1);
        }
        if (!empty($wa_bersih)) {
            $no_wa = $wa_bersih;
        }
    }
}

$daftar_menu = [];
$query_menu = mysqli_query($conn, "SELECT * FROM menu WHERE status_menu = 'Tersedia' ORDER BY id_menu ASC");
if ($query_menu && mysqli_num_rows($query_menu) > 0) {
    while ($row = mysqli_fetch_assoc($query_menu)) {
        $kat = $row['kategori'] ?? 'Paket Katering';
        $ikon = '🍱';
        if (stripos($kat, 'prasmanan') !== false) {
            $ikon = '🍲';
        } elseif (stripos($kat, 'healthy') !== false) {
            $ikon = '🥗';
        } elseif (stripos($kat, 'snack') !== false) {
            $ikon = '🧁';
        }

        $daftar_menu[] = [
            'id_menu'   => (int) $row['id_menu'],
            'nama_menu' => $row['nama_menu'],
            'kategori'  => $kat,
            'deskripsi' => $row['deskripsi'] ?? '',
            'harga'     => (int) $row['harga_satuan'],
            'min_porsi' => max(1, (int) $row['minimal_porsi']),
            'ikon'      => $ikon,
            'gambar'    => $row['foto_menu'] ?? ''
        ];
    }
}

function formatHargaK($angka) {
    if ($angka >= 1000 && $angka % 1000 === 0) {
        return 'Rp ' . ($angka / 1000) . 'k / porsi';
    }
    return 'Rp ' . number_format($angka, 0, ',', '.') . ' / porsi';
}

$link_wa   = "https://wa.me/" . $no_wa . "?text=" . urlencode("Halo " . $nama_toko . ", saya ingin konsultasi custom menu katering.");
$link_maps = !empty($toko['link_google_maps']) ? $toko['link_google_maps'] : "https://www.google.com/maps/search/?api=1&query=" . urlencode($alamat_toko);

include 'includes/header.php';
include 'includes/navbar.php';
?>

<?php if (!empty($pesan_notif)): ?>
    <div class="toast-alert" id="toastAlert">
        <span>✅ <?php echo htmlspecialchars($pesan_notif); ?></span>
        <a href="<?php echo BASE_URL; ?>/pelanggan/keranjang.php" class="toast-link">Lihat Keranjang →</a>
    </div>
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
            <input type="text" id="inputCariMenu" placeholder="Cari ayam bakar, prasmanan, snack..." autocomplete="off">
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
            $is_prasmanan = strpos($kat_lower, 'prasmanan') !== false;
            $teks_harga = ($is_prasmanan ? 'Mulai ' : '') . formatHargaK($menu['harga']);
        ?>
        <article class="menu-card"
                 data-nama="<?php echo htmlspecialchars(strtolower($menu['nama_menu'] . ' ' . $menu['deskripsi'])); ?>"
                 data-kategori="<?php echo htmlspecialchars($kat_lower); ?>">
            <div class="menu-visual">
                <?php
                    $url_foto_menu = '';
                    if (!empty($menu['gambar'])) {
                        if (file_exists('uploads/menu/' . $menu['gambar'])) {
                            $url_foto_menu = BASE_URL . '/uploads/menu/' . $menu['gambar'];
                        } elseif (file_exists('assets/img/' . $menu['gambar'])) {
                            $url_foto_menu = BASE_URL . '/assets/img/' . $menu['gambar'];
                        }
                    }
                ?>
                <?php if ($url_foto_menu !== ''): ?>
                    <img src="<?php echo htmlspecialchars($url_foto_menu); ?>" alt="<?php echo htmlspecialchars($menu['nama_menu']); ?>" class="menu-thumb">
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
                    <span class="menu-min">Min. <?php echo (int) $menu['min_porsi']; ?> porsi</span>
                    <span class="menu-price"><?php echo htmlspecialchars($teks_harga); ?></span>
                </div>

                <form method="POST" action="" class="menu-form">
                    <input type="hidden" name="id_menu" value="<?php echo (int) $menu['id_menu']; ?>">
                    <div class="qty-add-group">
                        <input type="number" name="jumlah_porsi" class="qty-input" min="<?php echo (int) $menu['min_porsi']; ?>" value="<?php echo (int) $menu['min_porsi']; ?>" title="Jumlah Porsi" required>
                        <button type="submit" name="tambah_keranjang" class="btn-add-cart">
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

<section class="bottom-grid">
    <div class="info-column">
        <h2 class="section-heading">💬 Bantuan & Custom Menu</h2>
        <div class="info-card">
            <div class="info-icon-circle">👩‍🍳</div>
            <div>
                <p class="info-title">Butuh Paket Khusus Acara?</p>
                <p class="info-sub">Konsultasi pilihan lauk, anggaran, atau jadwal pengiriman langsung dengan tim dapur.</p>
                <a href="<?php echo htmlspecialchars($link_wa); ?>" target="_blank" rel="noopener" class="btn-wa">
                    Hubungi WhatsApp 💬
                </a>
            </div>
        </div>
    </div>

    <div class="map-column" id="lokasi-dapur">
        <div class="map-header-row">
            <h2 class="section-heading">📍 Lokasi Dapur Resmi</h2>
            <span class="trust-badge">✓ Terpercaya & Higienis</span>
        </div>

        <div class="map-card" id="mapCardBox">
            <div class="mini-map-visual" aria-hidden="true">
                <svg viewBox="0 0 160 130" width="100%" height="100%">
                    <rect width="160" height="130" rx="10" fill="#FEF3C7"/>
                    <path d="M0 35 L160 20" stroke="#FFFFFF" stroke-width="9"/>
                    <path d="M0 95 L160 78" stroke="#FFFFFF" stroke-width="11"/>
                    <path d="M45 0 L62 130" stroke="#FFFFFF" stroke-width="9"/>
                    <path d="M115 0 L102 130" stroke="#FFFFFF" stroke-width="7"/>
                    <path d="M0 35 L160 20" stroke="#D97706" stroke-width="1.5" stroke-dasharray="4 3"/>
                    <path d="M0 95 L160 78" stroke="#D97706" stroke-width="1.5"/>
                    <path d="M45 0 L62 130" stroke="#D97706" stroke-width="1.5"/>
                    <rect x="12" y="46" width="26" height="36" rx="4" fill="#BBF7D0" stroke="#78350F" stroke-width="1.2"/>
                    <rect x="72" y="38" width="28" height="34" rx="4" fill="#FED7AA" stroke="#78350F" stroke-width="1.2"/>
                    <rect x="118" y="42" width="30" height="30" rx="4" fill="#FBCFE8" stroke="#78350F" stroke-width="1.2"/>
                    <g transform="translate(86, 52)">
                        <path d="M0 -18 C-7 -18 -12 -12 -12 -6 C-12 3 0 14 0 14 C0 14 12 3 12 -6 C12 -12 7 -18 0 -18 Z" fill="#EA580C" stroke="#431407" stroke-width="2"/>
                        <circle cx="0" cy="-6" r="4" fill="#FFFFFF"/>
                    </g>
                </svg>
            </div>

            <div class="map-details">
                <p class="map-question">Ambil Sendiri / Survei Dapur? 🏡</p>
                <p class="map-place">Dapur <?php echo htmlspecialchars($nama_toko); ?></p>
                <p class="map-address"><?php echo htmlspecialchars($alamat_toko); ?></p>
                <a href="<?php echo htmlspecialchars($link_maps); ?>" target="_blank" rel="noopener" class="btn-maps">
                    🗺️ Buka Rute di Google Maps
                </a>
            </div>
        </div>
    </div>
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

    function sorotLokasiDapur() {
        const mapCard = document.getElementById('mapCardBox');
        if (mapCard) {
            mapCard.classList.add('highlight-pulse');
            setTimeout(() => {
                mapCard.classList.remove('highlight-pulse');
            }, 1600);
        }
    }

    const toastAlert = document.getElementById('toastAlert');
    if (toastAlert) {
        setTimeout(() => {
            toastAlert.style.opacity = '0';
            setTimeout(() => toastAlert.remove(), 400);
        }, 4000);
    }
</script>

<?php include 'includes/footer.php'; ?>