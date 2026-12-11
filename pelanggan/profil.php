<?php
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$id_user = (int) $_SESSION['user_id'];
$pesan_sukses = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_profil'])) {
    $nama        = mysqli_real_escape_string($conn, trim($_POST['nama']));
    $no_whatsapp = mysqli_real_escape_string($conn, trim($_POST['no_whatsapp']));
    $alamat      = mysqli_real_escape_string($conn, trim($_POST['alamat']));

    $update = mysqli_query($conn, "UPDATE users SET nama = '$nama', no_whatsapp = '$no_whatsapp', alamat = '$alamat' WHERE id_user = $id_user");
    if ($update) {
        $_SESSION['nama'] = $nama;
        $pesan_sukses = 'Data profil berhasil diperbarui!';
    }
}

$query_user = mysqli_query($conn, "SELECT * FROM users WHERE id_user = $id_user LIMIT 1");
$user = mysqli_fetch_assoc($query_user);

include '../includes/header.php';
include '../includes/navbar.php';
?>

<div class="container">
    <div class="card">
        <div class="card-header">👤 Profil Pelanggan</div>

        <?php if (!empty($pesan_sukses)): ?>
            <div class="alert alert-success"><?php echo $pesan_sukses; ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label>Nama Lengkap</label>
                <input type="text" name="nama" class="form-control" value="<?php echo htmlspecialchars($user['nama'] ?? ''); ?>" required>
            </div>

            <div class="form-group">
                <label>Email</label>
                <input type="email" class="form-control" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" readonly>
            </div>

            <div class="form-group">
                <label>Nomor WhatsApp</label>
                <input type="text" name="no_whatsapp" class="form-control" value="<?php echo htmlspecialchars($user['no_whatsapp'] ?? ''); ?>" required>
            </div>

            <div class="form-group">
                <label>Alamat Pengiriman Default</label>
                <textarea name="alamat" class="form-control" rows="3" required><?php echo htmlspecialchars($user['alamat'] ?? 'Jl. Prof. Dr. Hamka, Padang'); ?></textarea>
            </div>

            <button type="submit" name="simpan_profil" class="btn btn-success">Simpan Perubahan</button>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>