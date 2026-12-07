<?php
if (!isset($pageTitle)) {
    $pageTitle = 'Patient Health Record System';
}
$currentPage = basename($_SERVER['SCRIPT_NAME']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | MediTrack</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<header class="site-header">
    <div class="container nav">
        <a class="brand" href="index.php"><span class="brand-icon">+</span> MediTrack</a>
        <nav>
            <?php if (is_logged_in()): ?>
                <a href="dashboard.php" class="<?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">Dashboard</a>
                <a href="records.php" class="<?= in_array($currentPage, array('records.php', 'record_view.php', 'record_form.php'), true) ? 'active' : '' ?>">My Records</a>
                <a href="profile.php" class="<?= $currentPage === 'profile.php' ? 'active' : '' ?>">Profile</a>
                <form method="post" action="logout.php" class="inline-form">
                    <?= csrf_field() ?>
                    <button type="submit" class="nav-btn">Logout</button>
                </form>
            <?php else: ?>
                <a href="login.php" class="<?= $currentPage === 'login.php' ? 'active' : '' ?>">Login</a>
                <a href="register.php" class="<?= $currentPage === 'register.php' ? 'active' : '' ?>">Register</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main class="container main">
<?php show_flash(); ?>
