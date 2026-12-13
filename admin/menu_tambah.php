<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/cek_akses.php';

wajibAdmin();
header("Location: menu.php");
exit;