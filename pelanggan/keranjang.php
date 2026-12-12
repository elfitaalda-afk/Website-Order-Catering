<?php
require_once '../config/koneksi.php';

if (!isset($_SESSION['id_user'])) {
    header("Location: ../login.php");
    exit;
}

$id_user = (int) $_SESSION['id_user'];

if (!isset($_SESSION['keranjang']) || !is_array($_SESSION['keranjang'])) {
    $_SESSION['keranjang'] = [];
}

// Kosongkan seluruh keranjang
if (isset($_GET['kosongkan']) && $_GET['kosongkan'] == '1') {
    $_SESSION['keranjang'] = [];
    $_SESSION['flash_keranjang'] = "Keranjang belanja berhasil dikosongkan.";
    header("Location: keranjang.php");
    exit;
}

// Hapus satu item dari keranjang
if (isset($_GET['hapus'])) {
    $id_hapus = (int) $_GET['hapus'];
    if (isset($_SESSION['keranjang'][$id_hapus])) {
        unset($_SESSION['keranjang'][$id_hapus]);
        $_SESSION['flash_keranjang'] = "Menu berhasil dihapus dari keranjang.";
    }
    header("Location: keranjang.php");
    exit;
}

// Deteksi kolom tabel menu secara dinamis
$kolom_menu = [];
$res_km = mysqli_query($conn, "SHOW COLUMNS FROM menu");
if ($res_km) {
    while ($cm = mysqli_fetch_assoc($res_km)) {
        $kolom_menu[] = $cm['Field'];
    }
}

$col_harga = '';
foreach (['harga', 'harga_porsi', 'harga_satuan', 'harga_menu', 'harga_paket', 'price'] as $k) {
    if (in_array($k, $kolom_menu)) {
        $col_harga = $k;
        break;
    }
}
if ($col_harga === '') {
    foreach ($kolom_menu as $col_name) {
        if (stripos($col_name, 'harga') !== false || stripos($col_name, 'price') !== false) {
            $col_harga = $col_name;
            break;
        }
    }
}

$col_min = '';
foreach (['minimal_order', 'min_order', 'min_porsi', 'minimal_porsi', 'min_order_porsi', 'minimal', 'min_qty'] as $k) {
    if (in_array($k, $kolom_menu)) {
        $col_min = $k;
        break;
    }
}
if ($col_min === '') {
    foreach ($kolom_menu as $col_name) {
        if (stripos($col_name, 'min') !== false) {
            $col_min = $col_name;
            break;
        }
    }
}

$col_kategori = '';
foreach (['kategori', 'jenis_menu', 'tipe_menu'] as $k) {
    if (in_array($k, $kolom_menu)) {
        $col_kategori = $k;
        break;
    }
}

// Simpan perubahan jumlah porsi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['jumlah']) && is_array($_POST['jumlah'])) {
    foreach ($_POST['jumlah'] as $id_m_raw => $qty_raw) {
        $id_m = (int) $id_m_raw;
        $qty  = (int) $qty_raw;

        if (!isset($_SESSION['keranjang'][$id_m])) {
            continue;
        }

        if ($qty <= 0) {
            unset($_SESSION['keranjang'][$id_m]);
            continue;
        }

        $min_order = 1;
        if ($col_min !== '') {
            $q_min = mysqli_query($conn, "SELECT $col_min FROM menu WHERE id_menu = $id_m LIMIT 1");
            if ($q_min && $r_min = mysqli_fetch_assoc($q_min)) {
                $min_order = max(1, (int) $r_min[$col_min]);
            }
        }

        if ($qty < $min_order) {
            $qty = $min_order;
        }

        if (is_array($_SESSION['keranjang'][$id_m])) {
            $_SESSION['keranjang'][$id_m]['jumlah'] = $qty;
            if (isset($_SESSION['keranjang'][$id_m]['qty'])) {
                $_SESSION['keranjang'][$id_m]['qty'] = $qty;
            }
        } else {
            $_SESSION['keranjang'][$id_m] = $qty;
        }
    }

    $_SESSION['flash_keranjang'] = "Jumlah porsi pesanan berhasil diperbarui.";
    header("Location: keranjang.php");
    exit;
}

// Susun daftar item keranjang dari database
$items_keranjang = [];
$total_porsi     = 0;
$subtotal_harga  = 0;

foreach ($_SESSION['keranjang'] as $id_m_key => $val_item) {
    $id_m = (int) $id_m_key;
    $qty  = is_array($val_item) ? (int) ($val_item['jumlah'] ?? $val_item['qty'] ?? 1) : (int) $val_item;

    if ($id_m <= 0 || $qty <= 0) {
        continue;
    }

    $q_menu = mysqli_query($conn, "SELECT * FROM menu WHERE id_menu = $id_m LIMIT 1");
    if ($q_menu && $menu = mysqli_fetch_assoc($q_menu)) {
        $harga = 0;
        if ($col_harga !== '' && isset($menu[$col_harga])) {
            $harga = (float) $menu[$col_harga];
        }
        if ($harga <= 0) {
            foreach ($menu as $k_m => $v_m) {
                if ((stripos($k_m, 'harga') !== false || stripos($k_m, 'price') !== false) && (float) $v_m > 0) {
                    $harga = (float) $v_m;
                    break;
                }
            }
        }
        if ($harga <= 0 && is_array($val_item)) {
            $harga = (float) ($val_item['harga'] ?? $val_item['harga_porsi'] ?? 0);
        }

        $min_order = 1;
        if ($col_min !== '' && isset($menu[$col_min]) && (int) $menu[$col_min] > 0) {
            $min_order = (int) $menu[$col_min];
        } elseif (is_array($val_item) && !empty($val_item['minimal_order'])) {
            $min_order = max(1, (int) $val_item['minimal_order']);
        }

        if ($qty < $min_order) {
            $qty = $min_order;
        }

        $subtotal = $harga * $qty;
        $total_porsi += $qty;
        $subtotal_harga += $subtotal;

        $items_keranjang[] = [
            'id_menu'   => $id_m,
            'nama_menu' => $menu['nama_menu'] ?? 'Menu Katering',
            'kategori'  => ($col_kategori !== '' && !empty($menu[$col_kategori])) ? $menu[$col_kategori] : 'Paket Catering',
            'harga'     => $harga,
            'min_order' => $min_order,
            'qty'       => $qty,
            'subtotal'  => $subtotal
        ];
    }
}

// Cek promo Bonus Voucher Order Pertama (Rp 15.000)
$diskon_voucher = 0;
if ($subtotal_harga >= 15000) {
    $kolom_pesanan = [];
    $res_kp = mysqli_query($conn, "SHOW COLUMNS FROM pesanan");
    if ($res_kp) {
        while ($cp = mysqli_fetch_assoc($res_kp)) {
            $kolom_pesanan[] = $cp['Field'];
        }
    }
    $col_status = in_array('status_pesanan', $kolom_pesanan) ? 'status_pesanan' : (in_array('status', $kolom_pesanan) ? 'status' : '');
    $where_status = ($col_status !== '') ? "AND $col_status IN ('Diproses', 'Dikirim', 'Selesai')" : "";

    $q_cek_order = mysqli_query($conn, "SELECT COUNT(*) AS jml FROM pesanan WHERE id_user = $id_user $where_status");
    if ($q_cek_order && $r_cek = mysqli_fetch_assoc($q_cek_order)) {
        if ((int) $r_cek['jml'] === 0) {
            $diskon_voucher = 15000;
        }
    }
}

$estimasi_total = max(0, $subtotal_harga - $diskon_voucher);

$flash_pesan = $_SESSION['flash_keranjang'] ?? '';
unset($_SESSION['flash_keranjang']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keranjang Belanja - Njam-njam Kitchen</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/style.css?v=5">
</head>
<body>
<?php include '../includes/navbar.php'; ?>

<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:20px;">
    <div>
        <h1 style="margin:0; font-size:1.65rem; color:#231F20;">🛒 Keranjang Belanja Anda</h1>
        <p style="margin:4px 0 0; font-size:0.88rem; color:#6B6560;">Atur jumlah porsi pesanan sebelum melanjutkan ke pengaturan jadwal acara.</p>
    </div>
    <a href="../index.php" style="display:inline-flex; align-items:center; gap:6px; padding:10px 16px; border-radius:12px; border:1px solid #E2DDD5; background:#FFFFFF; color:#231F20; font-weight:700; font-size:0.86rem; text-decoration:none; box-shadow:0 2px 6px rgba(0,0,0,0.03);">
        + Tambah Menu Lain
    </a>
</div>

<?php if ($flash_pesan !== ''): ?>
    <div style="background:#EAF4F0; border:1.5px solid #3B6E5C; color:#244B3E; padding:13px 16px; border-radius:12px; margin-bottom:16px; font-size:0.88rem; font-weight:600;">
        ✅ <?php echo htmlspecialchars($flash_pesan); ?>
    </div>
<?php endif; ?>

<?php if (!empty($items_keranjang)): ?>
    <div style="background:#FFFFFF; border:1px solid #E2DDD5; border-radius:20px; padding:24px; box-shadow:0 4px 16px rgba(35,31,32,0.03);">
        <form method="POST" action="keranjang.php">
            <div style="overflow-x:auto;">
                <table style="width:100%; border-collapse:collapse; font-size:0.9rem;">
                    <thead>
                        <tr style="background:#F5F2EC; color:#4A4540; text-align:left;">
                            <th style="padding:14px 16px; border-radius:12px 0 0 12px;">Paket Menu</th>
                            <th style="padding:14px 16px;">Harga / Porsi</th>
                            <th style="padding:14px 16px;">Minimal Order</th>
                            <th style="padding:14px 16px;">Jumlah Porsi</th>
                            <th style="padding:14px 16px;">Subtotal</th>
                            <th style="padding:14px 16px; text-align:center; border-radius:0 12px 12px 0;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items_keranjang as $item): ?>
                            <tr style="border-bottom:1px solid #EFECE6;">
                                <td style="padding:16px;">
                                    <strong style="display:block; color:#231F20; font-size:0.95rem;"><?php echo htmlspecialchars($item['nama_menu']); ?></strong>
                                    <span style="font-size:0.8rem; color:#6B6560;"><?php echo htmlspecialchars($item['kategori']); ?></span>
                                </td>
                                <td style="padding:16px; color:#231F20; font-weight:500;">
                                    Rp <?php echo number_format($item['harga'], 0, ',', '.'); ?>
                                </td>
                                <td style="padding:16px; color:#6B6560;">
                                    <?php echo $item['min_order']; ?> porsi
                                </td>
                                <td style="padding:16px;">
                                    <input
                                        type="number"
                                        name="jumlah[<?php echo $item['id_menu']; ?>]"
                                        value="<?php echo $item['qty']; ?>"
                                        min="<?php echo $item['min_order']; ?>"
                                        style="width:84px; padding:9px 12px; border:1.5px solid #DCD6CD; border-radius:10px; font-family:inherit; font-weight:700; font-size:0.9rem; color:#231F20; text-align:center;"
                                    >
                                </td>
                                <td style="padding:16px; font-weight:800; color:#231F20;">
                                    Rp <?php echo number_format($item['subtotal'], 0, ',', '.'); ?>
                                </td>
                                <td style="padding:16px; text-align:center;">
                                    <a
                                        href="keranjang.php?hapus=<?php echo $item['id_menu']; ?>"
                                        onclick="return confirm('Hapus menu ini dari keranjang?');"
                                        style="display:inline-block; padding:7px 14px; border-radius:9px; background:#FDECEC; color:#B91C1C; font-weight:700; font-size:0.82rem; text-decoration:none;"
                                    >
                                        Hapus
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Baris Tombol Aksi Keranjang -->
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; padding:18px 0 20px;">
                <a
                    href="keranjang.php?kosongkan=1"
                    onclick="return confirm('Yakin ingin mengosongkan seluruh isi keranjang?');"
                    style="display:inline-flex; align-items:center; gap:6px; padding:10px 16px; border-radius:11px; border:1px solid #E2DDD5; background:#FAF8F5; color:#6B6560; font-weight:700; font-size:0.85rem; text-decoration:none;"
                >
                    🗑️ Kosongkan Keranjang
                </a>

                <button
                    type="submit"
                    name="simpan_porsi"
                    style="display:inline-flex; align-items:center; gap:6px; padding:10px 18px; border-radius:11px; border:1.5px solid #D95D39; background:#FFFFFF; color:#D95D39; font-family:inherit; font-weight:700; font-size:0.85rem; cursor:pointer;"
                >
                    💾 Simpan Perubahan Porsi
                </button>
            </div>
        </form>

        <!-- Kotak Rangkuman Pesanan Sejajar Penuh -->
        <div style="width:100%; background:#FAF8F5; border:1.5px solid #E2DDD5; border-radius:16px; padding:20px 24px; box-sizing:border-box;">
            <div style="font-size:1rem; font-weight:800; color:#231F20; margin-bottom:14px; padding-bottom:10px; border-bottom:1px solid #E8E3DA;">
                🧾 Rangkuman Pesanan
            </div>

            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px; font-size:0.92rem; color:#4A4540;">
                <span>Total Porsi Keseluruhan</span>
                <strong style="color:#231F20;"><?php echo $total_porsi; ?> porsi</strong>
            </div>

            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; font-size:0.92rem; color:#4A4540;">
                <span>Subtotal Harga Menu</span>
                <strong style="color:#231F20;">Rp <?php echo number_format($subtotal_harga, 0, ',', '.'); ?></strong>
            </div>

            <?php if ($diskon_voucher > 0): ?>
                <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; background:#EAF4F0; border:1px solid #CBE3D9; padding:10px 14px; border-radius:10px; margin-bottom:14px; font-size:0.88rem; color:#244B3E;">
                    <span style="font-weight:600;">🎁 Bonus Voucher Order Pertama</span>
                    <strong style="white-space:nowrap;">- Rp <?php echo number_format($diskon_voucher, 0, ',', '.'); ?></strong>
                </div>
            <?php endif; ?>

            <div style="display:flex; justify-content:space-between; align-items:center; padding-top:14px; border-top:1.5px dashed #D8D1C7; margin-bottom:18px;">
                <span style="font-size:1rem; font-weight:700; color:#231F20;">Estimasi Total Bayar</span>
                <strong style="font-size:1.35rem; font-weight:800; color:#D95D39;">
                    Rp <?php echo number_format($estimasi_total, 0, ',', '.'); ?>
                </strong>
            </div>

            <a
                href="checkout.php"
                style="display:flex; justify-content:center; align-items:center; gap:8px; width:100%; padding:14px 20px; border-radius:12px; background:#D95D39; color:#FFFFFF; font-weight:700; font-size:0.95rem; text-decoration:none; box-sizing:border-box; box-shadow:0 6px 16px rgba(217,93,57,0.22);"
            >
                Lanjut ke Pengaturan Acara &amp; Checkout →
            </a>
        </div>
    </div>
<?php else: ?>
    <div style="background:#FFFFFF; border:1px solid #E2DDD5; border-radius:20px; padding:44px 24px; text-align:center;">
        <div style="font-size:2.6rem; margin-bottom:10px;">🛒</div>
        <h2 style="margin:0 0 6px; font-size:1.2rem; color:#231F20;">Keranjang Belanja Masih Kosong</h2>
        <p style="margin:0 0 20px; font-size:0.9rem; color:#6B6560;">Silakan pilih paket catering atau snack box terlebih dahulu di halaman beranda.</p>
        <a href="../index.php" style="display:inline-block; padding:12px 22px; border-radius:12px; background:#D95D39; color:#FFFFFF; font-weight:700; font-size:0.9rem; text-decoration:none;">
            Lihat Menu Catering
        </a>
    </div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
</body>
</html>