<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/cek_akses.php';

wajibAdmin();
$id = (int) ($_GET['id'] ?? 0);
header("Location: menu.php" . ($id > 0 ? "?edit=" . $id : ""));
exit;