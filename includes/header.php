<?php
if (!defined('BASE_URL')) {
    $script_dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
    $base_auto = preg_replace('#/(admin|pelanggan|includes|config)$#', '', $script_dir);
    define('BASE_URL', rtrim($base_auto, '/'));
}
$css_rel = file_exists('assets/css/style.css') ? 'assets/css/style.css' : '../assets/css/style.css';
$css_ver = file_exists($css_rel) ? filemtime($css_rel) : time();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? htmlspecialchars($page_title) . ' - ' : ''; ?>Njam Njam Kitchen</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo $css_rel . '?v=' . $css_ver; ?>">
</head>
<body>