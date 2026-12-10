<?php
// Otomatis batalkan pesanan 'Menunggu Bayar' yang sudah kedaluwarsa
if (isset($conn) && function_exists('autoBatalPesananTelat')) {
    autoBatalPesananTelat($conn);
}

$judul_halaman = isset($page_title) ? $page_title . " | Njam Njam Kitchen" : "Njam Njam Kitchen - Katering Rumahan";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($judul_halaman); ?></title>
    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- CSS Utama -->
    <link rel="stylesheet" href="<?= BASE_URL; ?>/assets/css/style.css">
    <?php if (isset($extra_css) && !empty($extra_css)) : ?>
        <link rel="stylesheet" href="<?= BASE_URL; ?>/assets/css/<?= htmlspecialchars($extra_css); ?>">
    <?php endif; ?>
</head>
<body>