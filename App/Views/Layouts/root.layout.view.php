<?php

/** @var string $contentHTML */
/** @var \Framework\Auth\AppUser $user */
/** @var \Framework\Support\LinkGenerator $link */
?>
<!DOCTYPE html>
<html lang="sk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= App\Configuration::APP_NAME ?></title>
    <link rel="icon" type="image/png" href="<?= $link->asset('images/logo.png') ?>">
    <link rel="stylesheet" href="<?= $link->asset('css/style.css') ?>">
    <script src="<?= $link->asset('js/script.js') ?>?v=<?= filemtime(__DIR__ . '/../../../public/js/script.js') ?>" defer></script>
</head>
<body>
    <header>
        <a href="<?= $link->url('home.index') ?>"><img src="<?= $link->asset('images/logo.png') ?>" alt="Online bazár" class="logo-img"></a>
        <h1>Online bazár</h1>
        <nav>
            <a href="<?= $link->url('home.index') ?>">Domov</a>
            <?php if ($user->isLoggedIn()) { ?>
                <a href="<?= $link->url('inzerat.zobrazit') ?>">Moje inzeráty</a>
                <a href="<?= $link->url('sprava.index') ?>">Správy</a>
                <?php if ($user->isAdmin()) { ?>
                    <a href="<?= $link->url('kategoria.index') ?>">Admin panel</a>
                <?php } ?>
            <?php } ?>
        </nav>
        <div class="user">
            <?php if ($user->isLoggedIn()) { ?>
                <?= e($user->getName()) ?>
                <a href="<?= $link->url('auth.logout') ?>">Odhlásiť</a>
            <?php } else { ?>
                <a href="<?= $link->url('auth.login') ?>">Prihlásiť</a>
                <a href="<?= $link->url('auth.register') ?>">Registrovať</a>
            <?php } ?>
        </div>
    </header>

    <main>
        <?= $contentHTML ?>
    </main>

    <footer>
        <p>&copy; 2026 Online bazár.</p>
    </footer>
</body>
</html>