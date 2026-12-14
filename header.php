<?php
$pageTitle = $pageTitle ?? 'Aplikace praxí';
$user = current_user();
?>
<!doctype html>
<html lang="cs">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#5b55b7">
    <title><?= h($pageTitle) ?> | Aplikace praxí</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css?v=2">
</head>
<body>
<div class="app-shell">
    <header class="topbar">
        <a class="brand" href="dashboard.php"><span class="brand-mark">P</span><span>Praxe<span class="brand-light">Track</span></span></a>
        <?php if ($user): ?>
        <nav class="topnav" aria-label="Hlavní navigace">
            <a href="dashboard.php">Moje praxe</a>
            <a href="praxe_form.php">Přidat praxi</a>
            <a href="change_password.php">Změna hesla</a>
        </nav>
        <div class="account-menu">
            <span class="account-name"><?= h($user['jmeno'] . ' ' . $user['prijmeni']) ?></span>
            <a class="text-link" href="logout.php">Odhlásit</a>
        </div>
        <?php endif; ?>
    </header>
    <main class="main-content">
