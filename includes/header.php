<?php
if (!isset($page_title)) {
    $page_title = page_title();
}
$user = current_user();
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($page_title) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="topbar">
    <div class="container navwrap">
        <a class="brand" href="index.php">
            <span class="brand-badge">HM</span>
            <span><?= e(app_config()['site_name']) ?></span>
        </a>
        <nav class="nav">
            <a href="index.php">Accueil</a>
            <a href="index.php#services">Services</a>
            <a href="index.php#professionals">Professionnels</a>
            <a href="index.php#reservation">Réservation</a>
            <?php if ($user): ?>
                <a href="dashboard.php">Dashboard</a>
                <a href="logout.php">Déconnexion</a>
            <?php else: ?>
                <a href="login.php">Connexion</a>
                <a href="register.php">Inscription</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main>
