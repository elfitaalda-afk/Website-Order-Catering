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

$page_title = "Profil Saya";
$id_user = (int) $_SESSION['id_user'];

$kolom_users = [];
$res_ku = mysqli_query($conn, "SHOW COLUMNS FROM users");
if ($res_ku) {
    while ($c = mysqli_fetch_assoc($res_ku)) {
        $kolom_users[] = $c['Field'];
    }
}

if (!in_array('alamat', $kolom_users)) {
    mysqli_query($conn, "ALTER TABLE users ADD COLUMN alamat TEXT NULL");
}

$pesan_sukses = '';
$pesan_error  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_profil'])) {
    $nama_baru   = trim($_POST['nama_lengkap'] ?? '');
    $email_baru  = trim($_POST['email'] ?? '');
    $wa_baru     = trim($_POST['no_whatsapp'] ?? '');
    $alamat_baru = trim($_POST['alamat'] ?? '');

    if ($nama_baru === '' || $email_baru === '') {
        $pesan_error = "Nama lengkap dan email tidak boleh kosong.";
    } else {
        $nama_esc   = mysqli_real_escape_string($conn, $nama_baru);
        $email_esc  = mysqli_real_escape_string($conn, $email_baru);
        $wa_esc     = mysqli_real_escape_string($conn, $wa_baru);
        $alamat_esc = mysqli_real_escape_string($conn, $alamat_baru);

        $cek_email = mysqli_query($conn, "SELECT id_user FROM users WHERE email = '$email_esc' AND id_user != $id_user LIMIT 1");
        if ($cek_email && mysqli_num_rows($cek_email) > 0) {
            $pesan_error = "Email tersebut sudah digunakan oleh akun lain.";
        } else {
            $sql_up = "UPDATE users SET nama_lengkap = '$nama_esc', email = '$email_esc', no_whatsapp = '$wa_esc', alamat = '$alamat_esc' WHERE id_user = $id_user";
            if (mysqli_query($conn, $sql_up)) {
                $_SESSION['nama_lengkap'] = $nama_baru;
                $_SESSION['email'] = $email_baru;
                $pesan_sukses = "Data profil Anda berhasil diperbarui.";
            } else {
                $pesan_error = "Gagal menyimpan perubahan profil.";
            }
        }
    }
}

$q_user = mysqli_query($conn, "SELECT * FROM users WHERE id_user = $id_user LIMIT 1");
$profil = ($q_user && mysqli_num_rows($q_user) > 0) ? mysqli_fetch_assoc($q_user) : [];

include '../includes/header.php';
include '../includes/navbar.php';
?>

<header class="top-header">
    <div class="greeting-box">
        <span class="greeting-tag">👤 Informasi Akun Pelanggan</span>
        <h1>Profil Saya</h1>
        <p>Data identitas dan alamat pengiriman yang tersimpan di akun Anda.</p>
    </div>
</header>

<?php if ($pesan_sukses !== ''): ?>
    <div class="alert alert-success">✅ <?php echo htmlspecialchars($pesan_sukses); ?></div>
<?php endif; ?>

<?php if ($pesan_error !== ''): ?>
    <div class="alert alert-error">⚠️ <?php echo htmlspecialchars($pesan_error); ?></div>
<?php endif; ?>

<section class="profile-grid">
    <div class="card">
        <div class="card-header">📋 Data Tersimpan Saat Ini</div>
        <table class="table">
            <tbody>
                <tr>
                    <th style="width: 38%;">Nama Lengkap</th>
                    <td><strong><?php echo htmlspecialchars($profil['nama_lengkap'] ?? '-'); ?></strong></td>
                </tr>
                <tr>
                    <th>Email Terdaftar</th>
                    <td><?php echo htmlspecialchars($profil['email'] ?? '-'); ?></td>
                </tr>
                <tr>
                    <th>No. WhatsApp</th>
                    <td><?php echo !empty($profil['no_whatsapp']) ? htmlspecialchars($profil['no_whatsapp']) : '<span style="color:#6B6560;">Belum diisi</span>'; ?></td>
                </tr>
                <tr>
                    <th>Alamat Pengiriman</th>
                    <td><?php echo !empty($profil['alamat']) ? nl2br(htmlspecialchars($profil['alamat'])) : '<span style="color:#6B6560;">Belum diisi</span>'; ?></td>
                </tr>
                <?php if (!empty($profil['pertanyaan_keamanan'])): ?>
                <tr>
                    <th>Pertanyaan Keamanan</th>
                    <td><?php echo htmlspecialchars($profil['pertanyaan_keamanan']); ?></td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="card">
        <div class="card-header">✏️ Ubah Data Profil</div>
        <form method="POST" action="profil.php">
            <div class="form-group">
                <label class="form-label">Nama Lengkap</label>
                <input type="text" name="nama_lengkap" class="form-control" required value="<?php echo htmlspecialchars($profil['nama_lengkap'] ?? ''); ?>">
            </div>

            <div class="form-group">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" required value="<?php echo htmlspecialchars($profil['email'] ?? ''); ?>">
            </div>

            <div class="form-group">
                <label class="form-label">No. WhatsApp</label>
                <input type="text" name="no_whatsapp" class="form-control" placeholder="081234567890" value="<?php echo htmlspecialchars($profil['no_whatsapp'] ?? ''); ?>">
            </div>

            <div class="form-group">
                <label class="form-label">Alamat Lengkap Pengiriman</label>
                <textarea name="alamat" class="form-control" rows="3" placeholder="Masukkan alamat lengkap pengiriman katering..."><?php echo htmlspecialchars($profil['alamat'] ?? ''); ?></textarea>
            </div>

            <button type="submit" name="simpan_profil" class="btn btn-primary btn-block">Simpan Perubahan Profil</button>
        </form>
    </div>
</section>

<?php include '../includes/footer.php'; ?>