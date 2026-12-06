<?php
/** @var string|null $message */
/** @var \Framework\Support\LinkGenerator $link */
?>
<div class="toolbar"><h2>Prihlásenie</h2></div>

<form class="form-card" method="post" action="<?= $link->url('auth.login') ?>">
    <?php if ($message !== null) { ?>
        <p class="chyba"><?= e($message) ?></p>
    <?php } ?>

    <label for="username">Používateľské meno</label>
    <input type="text" id="username" name="username" required autofocus>

    <label for="password">Heslo</label>
    <input type="password" id="password" name="password" required>

    <button type="submit" class="btn btn-primary">Prihlásiť sa</button>
    <p class="meta">Nemáte účet? <a href="<?= $link->url('auth.register') ?>">Zaregistrujte sa</a></p>
</form>