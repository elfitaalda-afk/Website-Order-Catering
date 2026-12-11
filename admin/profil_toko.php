<?php
require_once '../config/koneksi.php';
require_once '../config/fungsi.php';
require_once '../includes/cek_akses.php';

wajibAdmin();
$page_title = "Pengaturan Profil & Kapasitas Toko";
$extra_css = "admin.css";

$toko = getProfilToko($conn);

// Jika tabel profil_toko masih kosong, buat baris default otomatis
if (!$toko) {
    $id_admin = (int) $_SESSION['id_user'];
    mysqli_query($conn, "INSERT INTO profil_toko (id_admin, nama_toko) VALUES ($id_admin, 'Njam Njam Kitchen')");
    $toko = getProfilToko($conn);
}

$id_toko = (int) $toko['id_toko'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_profil'])) {
    $nama_toko = trim($_POST['nama_toko']);
    $deskripsi_profil = trim($_POST['deskripsi_profil']);
    $alamat_lengkap = trim($_POST['alamat_lengkap']);
    $link_google_maps = trim($_POST['link_google_maps']);
    $jadwal_buka = trim($_POST['jadwal_buka']);
    $minimal_hari_pesan = max(0, (int) $_POST['minimal_hari_pesan']);
    $kuota_porsi_harian = max(1, (int) $_POST['kuota_porsi_harian']);
    $batas_jam_bayar = max(1, (int) $_POST['batas_jam_bayar']);
    $status_toko = ($_POST['status_toko'] === 'Tutup') ? 'Tutup' : 'Buka';

    if (empty($nama_toko) || empty($alamat_lengkap)) {
        $_SESSION['pesan_error'] = "Nama toko dan alamat lengkap wajib diisi.";
    } else {
        $nama_esc = mysqli_real_escape_string($conn, $nama_toko);
        $desk_esc = mysqli_real_escape_string($conn, $deskripsi_profil);
        $alamat_esc = mysqli_real_escape_string($conn, $alamat_lengkap);
        $maps_esc = mysqli_real_escape_string($conn, $link_google_maps);
        $jadwal_esc = mysqli_real_escape_string($conn, $jadwal_buka);

        $sql = "UPDATE profil_toko SET
                nama_toko = '$nama_esc',
                deskripsi_profil = '$desk_esc',
                alamat_lengkap = '$alamat_esc',
                link_google_maps = '$maps_esc',
                jadwal_buka = '$jadwal_esc',
                minimal_hari_pesan = $minimal_hari_pesan,
                kuota_porsi_harian = $kuota_porsi_harian,
                batas_jam_bayar = $batas_jam_bayar,
                status_toko = '$status_toko'
                WHERE id_toko = $id_toko";

        if (mysqli_query($conn, $sql)) {
            $_SESSION['pesan_sukses'] = "Profil toko dan aturan kapasitas dapur berhasil diperbarui!";
            header("Location: " . BASE_URL . "/admin/profil_toko.php");
            exit;
        } else {
            $_SESSION['pesan_error'] = "Gagal menyimpan perubahan: " . mysqli_error($conn);
        }
    }
}

include '../includes/header.php';
include '../includes/navbar.php';
?>

<main class="main-content">
    <div class="container">
        <div class="admin-header">
            <div>
                <h1>⚙️ Pengaturan Profil & Kapasitas Dapur</h1>
                <p class="text-muted">Atur identitas toko, status buka/tutup, batas kuota masak harian, dan aturan H-1.</p>
            </div>
        </div>

        <?php if (isset($_SESSION['pesan_sukses'])) : ?>
            <div class="alert alert-success">
                <?= htmlspecialchars($_SESSION['pesan_sukses']); unset($_SESSION['pesan_sukses']); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['pesan_error'])) : ?>
            <div class="alert alert-error">
                <?= htmlspecialchars($_SESSION['pesan_error']); unset($_SESSION['pesan_error']); ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <form method="POST" action="profil_toko.php">
                <div class="grid-2">
                    <div>
                        <h3 class="mb-2">1. Identitas & Lokasi Toko</h3>

                        <div class="form-group">
                            <label class="form-label">Nama Katering / Toko</label>
                            <input type="text" name="nama_toko" class="form-control" required value="<?= htmlspecialchars($toko['nama_toko']); ?>">
                        </div>

                        <div class="form-group">
                            <label class="form-label">Deskripsi Singkat Profil</label>
                            <textarea name="deskripsi_profil" class="form-control" rows="3"><?= htmlspecialchars($toko['deskripsi_profil']); ?></textarea>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Alamat Lengkap Dapur</label>
                            <textarea name="alamat_lengkap" class="form-control" rows="2" required><?= htmlspecialchars($toko['alamat_lengkap']); ?></textarea>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Link Rute Google Maps</label>
                            <input type="url" name="link_google_maps" class="form-control" placeholder="https://maps.google.com/..." value="<?= htmlspecialchars($toko['link_google_maps']); ?>">
                        </div>

                        <div class="form-group">
                            <label class="form-label">Jadwal Operasional</label>
                            <input type="text" name="jadwal_buka" class="form-control" placeholder="Senin - Minggu (07.00 - 20.00 WIB)" value="<?= htmlspecialchars($toko['jadwal_buka']); ?>">
                        </div>
                    </div>

                    <div>
                        <h3 class="mb-2">2. Aturan Pemesanan & Kapasitas Masak</h3>

                        <div class="form-group">
                            <label class="form-label">Status Operasional Toko</label>
                            <select name="status_toko" class="form-control">
                                <option value="Buka" <?= ($toko['status_toko'] === 'Buka') ? 'selected' : ''; ?>>🟢 Buka (Menerima Pesanan Baru)</option>
                                <option value="Tutup" <?= ($toko['status_toko'] === 'Tutup') ? 'selected' : ''; ?>>🔴 Tutup Sementara (Libur / Dapur Penuh)</option>
                            </select>
                            <small class="form-hint">Jika ditutup, tombol pesan di katalog pelanggan otomatis dinonaktifkan.</small>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Aturan Minimal Hari Pemesanan (H-?)</label>
                            <input type="number" name="minimal_hari_pesan" class="form-control" min="0" max="30" required value="<?= (int) $toko['minimal_hari_pesan']; ?>">
                            <small class="form-hint">Isi <strong>1</strong> untuk aturan H-1 (pelanggan tidak bisa memesan mendadak di hari H).</small>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Kuota Maksimal Porsi Masak per Hari</label>
                            <input type="number" name="kuota_porsi_harian" class="form-control" min="1" required value="<?= (int) $toko['kuota_porsi_harian']; ?>">
                            <small class="form-hint">Tanggal acara otomatis penuh jika total porsi pesanan sudah mencapai batas ini.</small>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Batas Waktu Pembayaran (Dalam Jam)</label>
                            <input type="number" name="batas_jam_bayar" class="form-control" min="1" max="72" required value="<?= (int) $toko['batas_jam_bayar']; ?>">
                            <small class="form-hint">Pesanan yang belum dibayar melewati batas jam ini akan otomatis dibatalkan agar kuota tidak tertahan.</small>
                        </div>
                    </div>
                </div>

                <div class="text-right mt-2">
                    <button type="submit" name="simpan_profil" class="btn btn-primary">Simpan Pengaturan Toko</button>
                </div>
            </form>
        </div>
    </div>
</main>

<?php include '../includes/footer.php'; ?>