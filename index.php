<?php
require_once 'config/koneksi.php';

if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
    header("Location: admin/dashboard.php");
    exit;
}

if (!isset($_SESSION['keranjang']) || !is_array($_SESSION['keranjang'])) {
    $_SESSION['keranjang'] = [];
}

$pesan_notif = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah_keranjang'])) {
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit;
    }

    $id_menu   = htmlspecialchars($_POST['id_menu']);
    $nama_menu = htmlspecialchars($_POST['nama_menu']);
    $harga     = (int) $_POST['harga'];
    $min_porsi = max(1, (int) $_POST['min_porsi']);
    $gambar    = htmlspecialchars($_POST['gambar'] ?? '');

    if (isset($_SESSION['keranjang'][$id_menu])) {
        if (is_array($_SESSION['keranjang'][$id_menu])) {
            $_SESSION['keranjang'][$id_menu]['jumlah'] = ($_SESSION['keranjang'][$id_menu]['jumlah'] ?? 0) + $min_porsi;
            $_SESSION['keranjang'][$id_menu]['qty']    = $_SESSION['keranjang'][$id_menu]['jumlah'];
        } else {
            $_SESSION['keranjang'][$id_menu] = (int) $_SESSION['keranjang'][$id_menu] + $min_porsi;
        }
    } else {
        $_SESSION['keranjang'][$id_menu] = [
            'id_menu'   => $id_menu,
            'nama_menu' => $nama_menu,
            'harga'     => $harga,
            'jumlah'    => $min_porsi,
            'qty'       => $min_porsi,
            'min_porsi' => $min_porsi,
            'gambar'    => $gambar
        ];
    }

    $pesan_notif = $nama_menu . " (" . $min_porsi . " porsi) berhasil masuk ke keranjang!";
}

$nama_pelanggan = !empty($_SESSION['nama']) ? $_SESSION['nama'] : 'Chan & Aura';
$alamat_kirim   = 'Jl. Prof. Dr. Hamka, Padang';

if (isset($_SESSION['user_id'])) {
    $id_user = (int) $_SESSION['user_id'];
    $query_user = mysqli_query($conn, "SELECT * FROM users WHERE id_user = $id_user LIMIT 1");
    if ($query_user && mysqli_num_rows($query_user) > 0) {
        $data_user = mysqli_fetch_assoc($query_user);
        if (!empty($data_user['nama'])) {
            $nama_pelanggan = $data_user['nama'];
        }
        if (!empty($data_user['alamat'])) {
            $alamat_kirim = $data_user['alamat'];
        }
    }
}

$nama_toko   = 'Njam Njam Kitchen';
$alamat_toko = 'Jl. Prof. Dr. Hamka, Padang';
$patokan     = 'Dekat UNP Padang';
$no_wa       = '6281234567890';

$query_toko = mysqli_query($conn, "SELECT * FROM profil_toko LIMIT 1");
if ($query_toko && mysqli_num_rows($query_toko) > 0) {
    $data_toko = mysqli_fetch_assoc($query_toko);
    if (!empty($data_toko['nama_toko'])) {
        $nama_toko = $data_toko['nama_toko'];
    }
    if (!empty($data_toko['alamat'])) {
        $alamat_toko = $data_toko['alamat'];
    }
    if (!empty($data_toko['no_whatsapp'])) {
        $wa_bersih = preg_replace('/[^0-9]/', '', $data_toko['no_whatsapp']);
        if (strpos($wa_bersih, '0') === 0) {
            $wa_bersih = '62' . substr($wa_bersih, 1);
        }
        if (!empty($wa_bersih)) {
            $no_wa = $wa_bersih;
        }
    }
}

$daftar_menu = [];
$query_menu = mysqli_query($conn, "SELECT * FROM menu ORDER BY id_menu ASC");
if ($query_menu && mysqli_num_rows($query_menu) > 0) {
    while ($row = mysqli_fetch_assoc($query_menu)) {
        $daftar_menu[] = [
            'id_menu'   => $row['id_menu'],
            'nama_menu' => $row['nama_menu'] ?? 'Paket Katering',
            'kategori'  => $row['kategori'] ?? 'Nasi Kotak',
            'harga'     => (int) ($row['harga'] ?? 25000),
            'min_porsi' => (int) ($row['min_order'] ?? ($row['minimal_porsi'] ?? 10)),
            'ikon'      => '🍱',
            'gambar'    => $row['gambar'] ?? ''
        ];
    }
} else {
    $daftar_menu = [
        [
            'id_menu'   => '1',
            'nama_menu' => 'Ayam Bakar Madu',
            'kategori'  => 'Nasi Kotak',
            'harga'     => 25000,
            'min_porsi' => 10,
            'ikon'      => '🍗',
            'gambar'    => ''
        ],
        [
            'id_menu'   => '2',
            'nama_menu' => 'Prasmanan Acara',
            'kategori'  => 'Prasmanan',
            'harga'     => 45000,
            'min_porsi' => 50,
            'ikon'      => '🎉',
            'gambar'    => ''
        ],
        [
            'id_menu'   => '3',
            'nama_menu' => 'Snack Box Arisan',
            'kategori'  => 'Healthy',
            'harga'     => 12000,
            'min_porsi' => 20,
            'ikon'      => '🧁',
            'gambar'    => ''
        ]
    ];
}

function formatHargaK($angka) {
    if ($angka >= 1000 && $angka % 1000 === 0) {
        return 'Rp ' . ($angka / 1000) . 'k/porsi';
    }
    return 'Rp ' . number_format($angka, 0, ',', '.') . '/porsi';
}

$link_wa   = "https://wa.me/" . $no_wa . "?text=" . urlencode("Halo " . $nama_toko . ", saya ingin konsultasi custom menu katering.");
$link_maps = "https://www.google.com/maps/search/?api=1&query=" . urlencode($alamat_toko);

include 'includes/header.php';
include 'includes/navbar.php';
?>

<?php if (!empty($pesan_notif)): ?>
    <div class="toast-alert" id="toastAlert">
        <span>✅ <?php echo $pesan_notif; ?></span>
        <a href="pelanggan/keranjang.php" class="toast-link">Lihat Keranjang</a>
    </div>
<?php endif; ?>

<header class="top-header">
    <div class="greeting-box">
        <h1>Halo, <?php echo htmlspecialchars($nama_pelanggan); ?>!</h1>
        <p>Mau pesan katering untuk acara apa hari ini? 👋🌸</p>
    </div>

    <div class="search-address-box">
        <div class="search-input-wrap">
            <span class="search-icon">🔍</span>
            <input type="text" id="inputCariMenu" placeholder="Cari paket menu favoritmu..." autocomplete="off">
        </div>
        <div class="delivery-address">
            <span>📍</span>
            <span>Dikirim ke: <strong><?php echo htmlspecialchars($alamat_kirim); ?></strong></span>
        </div>
    </div>
</header>

<section class="promo-banner">
    🎉 Gratis Ongkir area sekitar UNP untuk pemesanan min. 15 porsi! Order H-1 ya! ✨
</section>

<section class="category-bar" id="categoryBar">
    <button type="button" class="cat-pill active" data-kategori="semua">Semua 🍽️</button>
    <button type="button" class="cat-pill" data-kategori="nasi kotak">Nasi Kotak 🍱</button>
    <button type="button" class="cat-pill" data-kategori="prasmanan">Prasmanan 🎉</button>
    <button type="button" class="cat-pill" data-kategori="healthy">Healthy 🥗</button>
</section>

<section class="menu-grid" id="menuGrid">
    <?php foreach ($daftar_menu as $menu): ?>
        <?php
            $kat_lower = strtolower(trim($menu['kategori']));
            $is_prasmanan = strpos($kat_lower, 'prasmanan') !== false;
            $teks_harga = ($is_prasmanan ? 'Mulai ' : '') . formatHargaK($menu['harga']);
        ?>
        <article class="menu-card"
                 data-nama="<?php echo htmlspecialchars(strtolower($menu['nama_menu'])); ?>"
                 data-kategori="<?php echo htmlspecialchars($kat_lower); ?>">
            <?php if (!empty($menu['gambar']) && file_exists('uploads/menu/' . $menu['gambar'])): ?>
                <img src="uploads/menu/<?php echo htmlspecialchars($menu['gambar']); ?>" alt="<?php echo htmlspecialchars($menu['nama_menu']); ?>" class="menu-thumb">
            <?php endif; ?>

            <div class="menu-title">
                <?php echo htmlspecialchars($menu['nama_menu']); ?> <?php echo $menu['ikon']; ?>
            </div>
            <div class="menu-min">
                (Min. <?php echo (int) $menu['min_porsi']; ?> porsi)
            </div>
            <div class="menu-price">
                <?php echo htmlspecialchars($teks_harga); ?>
            </div>

            <form method="POST" action="" class="menu-form">
                <input type="hidden" name="id_menu" value="<?php echo htmlspecialchars($menu['id_menu']); ?>">
                <input type="hidden" name="nama_menu" value="<?php echo htmlspecialchars($menu['nama_menu']); ?>">
                <input type="hidden" name="harga" value="<?php echo (int) $menu['harga']; ?>">
                <input type="hidden" name="min_porsi" value="<?php echo (int) $menu['min_porsi']; ?>">
                <input type="hidden" name="gambar" value="<?php echo htmlspecialchars($menu['gambar']); ?>">
                <button type="submit" name="tambah_keranjang" class="btn-add-cart">
                    <span>➕</span> Keranjang
                </button>
            </form>
        </article>
    <?php endforeach; ?>
</section>

<div class="empty-search" id="emptySearch" style="display: none;">
    Paket menu yang kamu cari belum ditemukan. Coba kata kunci atau kategori lain ya!
</div>

<section class="bottom-grid">
    <div class="info-column">
        <h2 class="section-heading">Info Penting Cepat</h2>
        <div class="info-card">
            <p class="info-title">Bantuan Cepat</p>
            <p class="info-sub">Konsultasi Custom Menu?</p>
            <a href="<?php echo htmlspecialchars($link_wa); ?>" target="_blank" rel="noopener" class="btn-wa">
                Hubungi WhatsApp 💬
            </a>
        </div>
    </div>

    <div class="map-column" id="lokasi-dapur">
        <div class="map-header-row">
            <h2 class="section-heading">Fitur Map Penting 📍</h2>
            <span class="trust-badge">Biar Terpercaya & Aman!</span>
        </div>

        <div class="map-card" id="mapCardBox">
            <div class="mini-map-visual" aria-hidden="true">
                <svg viewBox="0 0 160 130" width="100%" height="100%">
                    <rect width="160" height="130" rx="10" fill="#E0F2FE"/>
                    <path d="M0 35 L160 20" stroke="#FFFFFF" stroke-width="9"/>
                    <path d="M0 95 L160 78" stroke="#FFFFFF" stroke-width="11"/>
                    <path d="M45 0 L62 130" stroke="#FFFFFF" stroke-width="9"/>
                    <path d="M115 0 L102 130" stroke="#FFFFFF" stroke-width="7"/>
                    <path d="M0 35 L160 20" stroke="#94A3B8" stroke-width="1.5" stroke-dasharray="4 3"/>
                    <path d="M0 95 L160 78" stroke="#94A3B8" stroke-width="1.5"/>
                    <path d="M45 0 L62 130" stroke="#94A3B8" stroke-width="1.5"/>
                    <rect x="12" y="46" width="26" height="36" rx="4" fill="#BBF7D0" stroke="#475569" stroke-width="1.2"/>
                    <rect x="72" y="38" width="28" height="34" rx="4" fill="#FDE68A" stroke="#475569" stroke-width="1.2"/>
                    <rect x="118" y="42" width="30" height="30" rx="4" fill="#FBCFE8" stroke="#475569" stroke-width="1.2"/>
                    <g transform="translate(86, 52)">
                        <path d="M0 -18 C-7 -18 -12 -12 -12 -6 C-12 3 0 14 0 14 C0 14 12 3 12 -6 C12 -12 7 -18 0 -18 Z" fill="#EF4444" stroke="#1E293B" stroke-width="2"/>
                        <circle cx="0" cy="-6" r="4" fill="#FFFFFF"/>
                    </g>
                </svg>
            </div>

            <div class="map-details">
                <p class="map-question">Ambil Sendiri / Survei? 🏡</p>
                <p class="map-place">Dapur <?php echo htmlspecialchars($nama_toko); ?> 📍</p>
                <p class="map-near">(<?php echo htmlspecialchars($patokan); ?>)</p>
                <p class="map-address">Alamat lengkap: <?php echo htmlspecialchars($alamat_toko); ?></p>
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