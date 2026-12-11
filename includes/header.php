<?php
if (!defined('BASE_URL')) {
    $script_dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
    $base_auto = preg_replace('#/(admin|pelanggan|includes|config)$#', '', $script_dir);
    define('BASE_URL', rtrim($base_auto, '/'));
}
$css_href = file_exists('assets/css/style.css') ? 'assets/css/style.css?v=5' : '../assets/css/style.css?v=5';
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
    <link rel="stylesheet" href="<?php echo $css_href; ?>">
    <style>
        :root {
            --bg-main: #FAF8F5;
            --bg-sidebar: #F2EFE9;
            --bg-card: #FFFFFF;
            --primary: #D95D39;
            --primary-dark: #B84726;
            --primary-soft: #FDF2EE;
            --sage: #3B6E5C;
            --sage-soft: #EAF4F0;
            --border: #E2DDD5;
            --text-dark: #231F20;
            --text-muted: #6B6560;
        }
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: var(--bg-main);
            color: var(--text-dark);
            line-height: 1.5;
        }
        .navbar {
            background-color: var(--bg-sidebar);
            border-bottom: 1px solid var(--border);
            padding: 16px 32px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .navbar a {
            text-decoration: none;
            color: var(--text-dark);
            font-weight: 700;
            font-size: 0.94rem;
        }
        .auth-wrapper {
            width: 100%;
            max-width: 440px;
            margin: 44px auto;
            padding: 0 16px;
        }
        .card {
            background-color: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: 18px;
            padding: 28px;
            box-shadow: 0 8px 24px rgba(35, 31, 32, 0.06);
        }
        .auth-title {
            font-size: 1.45rem;
            font-weight: 800;
            color: var(--text-dark);
            margin-bottom: 4px;
        }
        .auth-subtitle {
            font-size: 0.9rem;
            color: var(--text-muted);
            margin-bottom: 22px;
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-label {
            display: block;
            font-weight: 700;
            font-size: 0.88rem;
            margin-bottom: 6px;
            color: var(--text-dark);
        }
        .form-control {
            width: 100%;
            padding: 11px 14px;
            border: 1px solid var(--border);
            border-radius: 10px;
            font-family: inherit;
            font-size: 0.92rem;
            background-color: #FFFFFF;
            color: var(--text-dark);
        }
        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(217, 93, 57, 0.14);
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 11px 16px;
            border: none;
            border-radius: 10px;
            font-family: inherit;
            font-size: 0.94rem;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
        }
        .btn-primary {
            background-color: var(--primary);
            color: #FFFFFF;
        }
        .btn-primary:hover {
            background-color: var(--primary-dark);
        }
        .btn-block {
            width: 100%;
        }
        .text-center {
            text-align: center;
        }
        .alert {
            padding: 11px 14px;
            border-radius: 10px;
            margin-bottom: 16px;
            font-size: 0.88rem;
            font-weight: 600;
        }
        .alert-success {
            background-color: var(--sage-soft);
            color: var(--sage);
        }
        .alert-error {
            background-color: #FEE2E2;
            color: #991B1B;
        }
    </style>
</head>
<body>