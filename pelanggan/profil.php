<?php
require_once '../config/koneksi.php';
if (file_exists('../config/fungsi.php')) {
    require_once '../config/fungsi.php';
}

if (!isset($_SESSION['id_user'])) {
    header("Location: ../login.php");
    exit;
}

$id_user = (int) $_SESSION['id_user'];
$error   = '';
$sukses  = '';

// Deteksi kolom tabel users secara dinamis
$kolom_users = [];
$res_ku = mysqli_query($conn, "SHOW COLUMNS FROM users");
if ($res_ku) {
    while ($c = mysqli_fetch_assoc($res_ku)) {
        $kolom_users[] = $c['Field'];
    }
}

// Ambil data user saat ini
$q_user = mysqli_query($conn, "SELECT * FROM users WHERE id_user = $id_user LIMIT 1");
if (!$q_user || mysqli_num_rows($q_user) === 0) {
    session_unset();
    session_destroy();
    header("Location: ../login.php");
    exit;
}
$user = mysqli_fetch_assoc($q_user);

// 1. Proses Simpan Perubahan Profil
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_profil'])) {
    $nama        = trim($_POST['nama_lengkap'] ?? '');
    $email       = trim($_POST['email'] ?? '');
    $no_wa       = trim($_POST['no_whatsapp'] ?? '');
    $alamat      = trim($_POST['alamat'] ?? '');
    $pertanyaan  = trim($_POST['pertanyaan_keamanan'] ?? '');
    $jawaban     = trim($_POST['jawaban_keamanan'] ?? '');
    $pass_baru   = $_POST['password_baru'] ?? '';

    if ($nama === '' || $email === '') {
        $error = "Nama lengkap dan email wajib diisi.";
    } else {
        $email_esc = mysqli_real_escape_string($conn, $email);
        $cek_email = mysqli_query($conn, "SELECT id_user FROM users WHERE email = '$email_esc' AND id_user != $id_user LIMIT 1");

        if ($cek_email && mysqli_num_rows($cek_email) > 0) {
            $error = "Email tersebut sudah digunakan oleh akun lain.";
        } else {
            $nama_esc   = mysqli_real_escape_string($conn, $nama);
            $wa_esc     = mysqli_real_escape_string($conn, $no_wa);
            $alamat_esc = mysqli_real_escape_string($conn, $alamat);

            $sets = [
                "nama_lengkap = '$nama_esc'",
                "email = '$email_esc'"
            ];

            if (in_array('no_whatsapp', $kolom_users)) {
                $sets[] = "no_whatsapp = '$wa_esc'";
            }
            if (in_array('alamat', $kolom_users)) {
                $sets[] = "alamat = '$alamat_esc'";
            }
            if (in_array('pertanyaan_keamanan', $kolom_users) && $pertanyaan !== '') {
                $sets[] = "pertanyaan_keamanan = '" . mysqli_real_escape_string($conn, $pertanyaan) . "'";
            }
            if (in_array('jawaban_keamanan', $kolom_users) && $jawaban !== '') {
                $sets[] = "jawaban_keamanan = '" . mysqli_real_escape_string($conn, strtolower($jawaban)) . "'";
            }
            if ($pass_baru !== '') {
                $pass_hash = password_hash($pass_baru, PASSWORD_DEFAULT);
                $sets[] = "password = '$pass_hash'";
            }

            $sql_upd = "UPDATE users SET " . implode(', ', $sets) . " WHERE id_user = $id_user";
            if (mysqli_query($conn, $sql_upd)) {
                $_SESSION['nama_lengkap'] = $nama;
                $_SESSION['email']        = $email;
                $sukses = "Perubahan profil berhasil disimpan.";

                $q_user = mysqli_query($conn, "SELECT * FROM users WHERE id_user = $id_user LIMIT 1");
                $user   = mysqli_fetch_assoc($q_user);
            } else {
                $error = "Gagal memperbarui profil: " . mysqli_error($conn);
            }
        }
    }
}

// 2. Proses Hapus Akun Pelanggan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hapus_akun'])) {
    $pass_konfirmasi = $_POST['password_hapus'] ?? '';
    $hash_saat_ini   = $user['password'] ?? '';

    if ($pass_konfirmasi === '') {
        $error = "Masukkan password Anda untuk mengonfirmasi penghapusan akun.";
    } elseif (!password_verify($pass_konfirmasi, $hash_saat_ini) && $pass_konfirmasi !== $hash_saat_ini) {
        $error = "Password konfirmasi salah. Akun tidak dihapus.";
    } else {
        $ada_pesanan_aktif = false;
        $cek_tbl_p = mysqli_query($conn, "SHOW TABLES LIKE 'pesanan'");

        if ($cek_tbl_p && mysqli_num_rows($cek_tbl_p) > 0) {
            $kolom_p = [];
            $res_kp = mysqli_query($conn, "SHOW COLUMNS FROM pesanan");
            if ($res_kp) {
                while ($cp = mysqli_fetch_assoc($res_kp)) {
                    $kolom_p[] = $cp['Field'];
                }
            }
            $col_st = in_array('status_pesanan', $kolom_p) ? 'status_pesanan' : (in_array('status', $kolom_p) ? 'status' : '');
            if ($col_st !== '') {
                $q_aktif = mysqli_query($conn, "SELECT COUNT(*) AS jml FROM pesanan WHERE id_user = $id_user AND $col_st IN ('Diproses', 'Dikirim')");
                if ($q_aktif && ($r_aktif = mysqli_fetch_assoc($q_aktif)) && (int) $r_aktif['jml'] > 0) {
                    $ada_pesanan_aktif = true;
                }
            }
        }

        if ($ada_pesanan_aktif) {
            $error = "Akun tidak dapat dihapus karena masih memiliki pesanan yang sedang diproses atau dikirim.";
        } else {
            try {
                $ids_pesanan = [];
                if ($cek_tbl_p && mysqli_num_rows($cek_tbl_p) > 0) {
                    $q_ids = mysqli_query($conn, "SELECT id_pesanan FROM pesanan WHERE id_user = $id_user");
                    if ($q_ids) {
                        while ($rp = mysqli_fetch_assoc($q_ids)) {
                            $ids_pesanan[] = (int) $rp['id_pesanan'];
                        }
                    }
                }

                // Hapus ulasan terkait jika tabel ulasan tersedia
                $cek_u = mysqli_query($conn, "SHOW TABLES LIKE 'ulasan'");
                if ($cek_u && mysqli_num_rows($cek_u) > 0) {
                    $kolom_u = [];
                    $res_ku_tbl = mysqli_query($conn, "SHOW COLUMNS FROM ulasan");
                    if ($res_ku_tbl) {
                        while ($cu = mysqli_fetch_assoc($res_ku_tbl)) {
                            $kolom_u[] = $cu['Field'];
                        }
                    }
                    if (in_array('id_user', $kolom_u)) {
                        mysqli_query($conn, "DELETE FROM ulasan WHERE id_user = $id_user");
                    } elseif (in_array('id_pesanan', $kolom_u) && !empty($ids_pesanan)) {
                        mysqli_query($conn, "DELETE FROM ulasan WHERE id_pesanan IN (" . implode(',', $ids_pesanan) . ")");
                    }
                }

                // Hapus data pembayaran, detail pesanan, dan pesanan
                if (!empty($ids_pesanan)) {
                    $in_ids = implode(',', $ids_pesanan);
                    $cek_pb = mysqli_query($conn, "SHOW TABLES LIKE 'pembayaran'");
                    if ($cek_pb && mysqli_num_rows($cek_pb) > 0) {
                        mysqli_query($conn, "DELETE FROM pembayaran WHERE id_pesanan IN ($in_ids)");
                    }
                    $cek_dp = mysqli_query($conn, "SHOW TABLES LIKE 'detail_pesanan'");
                    if ($cek_dp && mysqli_num_rows($cek_dp) > 0) {
                        mysqli_query($conn, "DELETE FROM detail_pesanan WHERE id_pesanan IN ($in_ids)");
                    }
                }

                if ($cek_tbl_p && mysqli_num_rows($cek_tbl_p) > 0) {
                    mysqli_query($conn, "DELETE FROM pesanan WHERE id_user = $id_user");
                }

                if (mysqli_query($conn, "DELETE FROM users WHERE id_user = $id_user")) {
                    session_unset();
                    session_destroy();
                    session_start();
                    $_SESSION['flash_register'] = "Akun Anda telah berhasil dihapus secara permanen.";
                    header("Location: ../login.php");
                    exit;
                } else {
                    $error = "Gagal menghapus akun: " . mysqli_error($conn);
                }
            } catch (Throwable $e) {
                $error = "Terjadi kendala saat menghapus data akun: " . $e->getMessage();
            }
        }
    }
}

$base_url = defined('BASE_URL') ? BASE_URL : '..';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya - Njam-njam Kitchen</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo $base_url; ?>/assets/css/style.css?v=6">
    <style>
        .profil-grid {
            display: grid;
            grid-template-columns: 1fr 1.15fr;
            gap: 20px;
            align-items: start;
        }
        .profil-card {
            background: #FFFFFF;
            border: 1px solid #E2DDD5;
            border-radius: 18px;
            padding: 24px;
            box-shadow: 0 4px 16px rgba(35, 31, 32, 0.03);
        }
        .profil-card-title {
            margin: 0 0 18px;
            font-size: 1.05rem;
            font-weight: 800;
            color: #231F20;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .info-table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #EAE5DC;
            border-radius: 12px;
            overflow: hidden;
            font-size: 0.88rem;
        }
        .info-table tr {
            border-bottom: 1px solid #EAE5DC;
        }
        .info-table tr:last-child {
            border-bottom: none;
        }
        .info-table th {
            width: 38%;
            text-align: left;
            padding: 13px 15px;
            background: #FAF8F5;
            color: #4A4540;
            font-weight: 700;
            vertical-align: top;
        }
        .info-table td {
            padding: 13px 15px;
            color: #231F20;
            background: #FFFFFF;
        }
        .danger-zone-card {
            margin-top: 22px;
            background: #FFF9F9;
            border: 1.5px solid #F3C6C6;
            border-radius: 18px;
            padding: 22px 24px;
        }
        .danger-zone-flex {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            flex-wrap: wrap;
            gap: 16px;
        }
        .btn-hapus-akun {
            padding: 12px 20px;
            border: none;
            border-radius: 12px;
            background: #DC2626;
            color: #FFFFFF;
            font-family: inherit;
            font-weight: 700;
            font-size: 0.88rem;
            cursor: pointer;
            white-space: nowrap;
            transition: background 0.2s ease;
        }
        .btn-hapus-akun:hover {
            background: #B91C1C;
        }
        @media (max-width: 820px) {
            .profil-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
<?php include '../includes/navbar.php'; ?>

<div style="margin-bottom:20px;">
    <span style="display:inline-block; padding:5px 12px; border-radius:999px; background:#FDF0EC; color:#D95D39; font-size:0.78rem; font-weight:700; margin-bottom:6px;">
        👤 Informasi Akun Pelanggan
    </span>
    <h1 style="margin:0; font-size:1.65rem; color:#231F20;">Profil Saya</h1>
    <p style="margin:4px 0 0; color:#6B6560; font-size:0.9rem;">Data identitas dan alamat pengiriman yang tersimpan di akun Anda.</p>
</div>

<?php if ($sukses !== ''): ?>
    <div style="background:#EAF4F0; border:1.5px solid #3B6E5C; color:#244B3E; padding:13px 16px; border-radius:12px; margin-bottom:18px; font-size:0.88rem; font-weight:600;">
        ✅ <?php echo htmlspecialchars($sukses); ?>
    </div>
<?php endif; ?>

<?php if ($error !== ''): ?>
    <div style="background:#FDF0EC; border:1.5px solid #D95D39; color:#9E381B; padding:13px 16px; border-radius:12px; margin-bottom:18px; font-size:0.88rem; font-weight:600;">
        ⚠️ <?php echo htmlspecialchars($error); ?>
    </div>
<?php endif; ?>

<div class="profil-grid">
    <!-- Kolom Kiri: Data Tersimpan -->
    <div class="profil-card">
        <h2 class="profil-card-title">📋 Data Tersimpan Saat Ini</h2>

        <table class="info-table">
            <tr>
                <th>Nama Lengkap</th>
                <td><?php echo htmlspecialchars($user['nama_lengkap'] ?? '-'); ?></td>
            </tr>
            <tr>
                <th>Email Terdaftar</th>
                <td><?php echo htmlspecialchars($user['email'] ?? '-'); ?></td>
            </tr>
            <?php if (in_array('no_whatsapp', $kolom_users)): ?>
                <tr>
                    <th>No. WhatsApp</th>
                    <td><?php echo htmlspecialchars($user['no_whatsapp'] ?: '-'); ?></td>
                </tr>
            <?php endif; ?>
            <?php if (in_array('alamat', $kolom_users)): ?>
                <tr>
                    <th>Alamat Pengiriman</th>
                    <td><?php echo nl2br(htmlspecialchars($user['alamat'] ?: '-')); ?></td>
                </tr>
            <?php endif; ?>
            <?php if (in_array('pertanyaan_keamanan', $kolom_users)): ?>
                <tr>
                    <th>Pertanyaan Keamanan</th>
                    <td><?php echo htmlspecialchars($user['pertanyaan_keamanan'] ?: '-'); ?></td>
                </tr>
            <?php endif; ?>
        </table>
    </div>

    <!-- Kolom Kanan: Form Ubah Data Profil -->
    <div class="profil-card">
        <h2 class="profil-card-title">✏️ Ubah Data Profil</h2>

        <form method="POST" action="profil.php">
            <div class="form-group" style="margin-bottom:14px;">
                <label class="form-label" style="display:block; font-size:0.84rem; font-weight:700; margin-bottom:6px;">Nama Lengkap</label>
                <input type="text" name="nama_lengkap" class="form-control" required value="<?php echo htmlspecialchars($user['nama_lengkap'] ?? ''); ?>">
            </div>

            <div class="form-group" style="margin-bottom:14px;">
                <label class="form-label" style="display:block; font-size:0.84rem; font-weight:700; margin-bottom:6px;">Email</label>
                <input type="email" name="email" class="form-control" required value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>">
            </div>

            <?php if (in_array('no_whatsapp', $kolom_users)): ?>
                <div class="form-group" style="margin-bottom:14px;">
                    <label class="form-label" style="display:block; font-size:0.84rem; font-weight:700; margin-bottom:6px;">No. WhatsApp</label>
                    <input type="text" name="no_whatsapp" class="form-control" value="<?php echo htmlspecialchars($user['no_whatsapp'] ?? ''); ?>">
                </div>
            <?php endif; ?>

            <?php if (in_array('alamat', $kolom_users)): ?>
                <div class="form-group" style="margin-bottom:14px;">
                    <label class="form-label" style="display:block; font-size:0.84rem; font-weight:700; margin-bottom:6px;">Alamat Lengkap Pengiriman</label>
                    <textarea name="alamat" class="form-control" rows="2"><?php echo htmlspecialchars($user['alamat'] ?? ''); ?></textarea>
                </div>
            <?php endif; ?>

            <?php if (in_array('pertanyaan_keamanan', $kolom_users)): ?>
                <div class="form-group" style="margin-bottom:14px;">
                    <label class="form-label" style="display:block; font-size:0.84rem; font-weight:700; margin-bottom:6px;">Pertanyaan Keamanan</label>
                    <select name="pertanyaan_keamanan" class="form-control">
                        <?php
                        $opsi_tanya = [
                            "Apa makanan favorit Anda?",
                            "Di kota mana Anda lahir?",
                            "Siapa nama hewan peliharaan pertama Anda?"
                        ];
                        $tanya_aktif = $user['pertanyaan_keamanan'] ?? '';
                        foreach ($opsi_tanya as $opt):
                        ?>
                            <option value="<?php echo htmlspecialchars($opt); ?>" <?php echo ($tanya_aktif === $opt) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($opt); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group" style="margin-bottom:14px;">
                    <label class="form-label" style="display:block; font-size:0.84rem; font-weight:700; margin-bottom:6px;">Jawaban Keamanan Baru (Kosongkan jika tidak diubah)</label>
                    <input type="text" name="jawaban_keamanan" class="form-control" placeholder="Isi jika ingin mengganti jawaban keamanan">
                </div>
            <?php endif; ?>

            <div class="form-group" style="margin-bottom:18px;">
                <label class="form-label" style="display:block; font-size:0.84rem; font-weight:700; margin-bottom:6px;">Password Baru (Opsional)</label>
                <input type="password" name="password_baru" class="form-control" placeholder="Kosongkan jika tidak ingin mengganti password">
            </div>

            <button type="submit" name="simpan_profil" class="btn btn-primary btn-block" style="width:100%; padding:13px; border:none; border-radius:12px; background:#D95D39; color:#FFFFFF; font-weight:700; font-size:0.92rem; cursor:pointer;">
                Simpan Perubahan Profil
            </button>
        </form>
    </div>
</div>

<!-- Zona Hapus Akun -->
<div class="danger-zone-card">
    <h2 style="margin:0 0 6px; font-size:1.05rem; font-weight:800; color:#991B1B;">⚠️ Hapus Akun Pelanggan</h2>
    <p style="margin:0 0 16px; font-size:0.86rem; color:#7F1D1D; line-height:1.5;">
        Menghapus akun akan menghapus data profil dan riwayat pesanan Anda secara permanen. Tindakan ini tidak dapat dibatalkan.
    </p>

    <form method="POST" action="profil.php" onsubmit="return confirm('Apakah Anda yakin ingin menghapus akun ini secara permanen? Semua data akan hilang dan tidak bisa dikembalikan.');">
        <div class="danger-zone-flex">
            <div style="flex:1; min-width:240px;">
                <label style="display:block; font-size:0.82rem; font-weight:700; color:#7F1D1D; margin-bottom:6px;">
                    Konfirmasi Password Anda
                </label>
                <input
                    type="password"
                    name="password_hapus"
                    class="form-control"
                    required
                    placeholder="Masukkan password akun untuk menghapus"
                    style="background:#FFFFFF; border-color:#E5A9A9;"
                >
            </div>
            <button type="submit" name="hapus_akun" class="btn-hapus-akun">
                🗑️ Hapus Akun Permanen
            </button>
        </div>
    </form>
</div>

<?php include '../includes/footer.php'; ?>
</body>
</html>