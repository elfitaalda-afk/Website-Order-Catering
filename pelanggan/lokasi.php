<?php
require_once '../config/koneksi.php';
require_once '../config/fungsi.php';

if (!isset($_SESSION['id_user'])) {
    header("Location: " . BASE_URL . "/login.php");
    exit;
}

if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
    header("Location: " . BASE_URL . "/admin/dashboard.php");
    exit;
}

$page_title = "Lokasi Dapur";
$toko = getProfilToko($conn);
$nama_toko   = !empty($toko['nama_toko']) ? $toko['nama_toko'] : 'Aldaura Space - Njam Njam Kitchen';
$alamat_toko = !empty($toko['alamat_lengkap']) ? $toko['alamat_lengkap'] : 'Jl. Prof. Dr. Hamka, Air Tawar, Padang, Sumatera Barat';
$link_maps   = !empty($toko['link_google_maps']) ? $toko['link_google_maps'] : "https://www.google.com/maps/search/?api=1&query=" . urlencode($alamat_toko);
$embed_maps  = "https://maps.google.com/maps?q=" . urlencode($alamat_toko) . "&t=&z=16&ie=UTF8&iwloc=&output=embed";

include '../includes/header.php';
include '../includes/navbar.php';
?>

<header class="top-header">
    <div class="greeting-box">
        <span class="greeting-tag">📍 Titik Lokasi & Pengambilan</span>
        <h1>Lokasi Dapur Resmi</h1>
        <p>Peta lokasi dapur untuk pengambilan pesanan mandiri atau survei langsung.</p>
    </div>
</header>

<section class="card" style="padding: 20px;">
    <div style="width: 100%; height: 420px; border-radius: 14px; overflow: hidden; border: 1px solid #E2DDD5; margin-bottom: 18px;">
        <iframe
            src="<?php echo htmlspecialchars($embed_maps); ?>"
            width="100%"
            height="100%"
            style="border: 0;"
            allowfullscreen=""
            loading="lazy"
            referrerpolicy="no-referrer-when-downgrade">
        </iframe>
    </div>

    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;">
        <div>
            <h2 style="font-size: 1.15rem; font-weight: 800; color: #231F20; margin-bottom: 4px;">
                Dapur <?php echo htmlspecialchars($nama_toko); ?>
            </h2>
            <p style="font-size: 0.94rem; color: #6B6560;">
                📌 <?php echo htmlspecialchars($alamat_toko); ?>
            </p>
        </div>

        <a href="<?php echo htmlspecialchars($link_maps); ?>" target="_blank" rel="noopener" class="btn btn-primary">
            🗺️ Buka Rute di Google Maps
        </a>
    </div>
</section>

<?php include '../includes/footer.php'; ?>