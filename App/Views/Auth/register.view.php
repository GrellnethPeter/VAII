<?php
/** @var string|null $chyba */
/** @var string $meno */
/** @var string $email */
/** @var \Framework\Support\LinkGenerator $link */
?>
<div class="toolbar"><h2>Registrácia</h2></div>

<form class="form-card" method="post" action="<?= $link->url('auth.register') ?>">
    <?php if ($chyba !== null) { ?>
        <p class="chyba"><?= e($chyba) ?></p>
    <?php } ?>

    <label for="meno">Používateľské meno</label>
    <input type="text" id="meno" name="meno" minlength="3" maxlength="30"
           pattern="[A-Za-z0-9_.\-]{3,30}" value="<?= e($meno) ?>" required>

    <label for="email">Email</label>
    <input type="email" id="email" name="email" maxlength="100" value="<?= e($email) ?>" required>

    <label for="heslo">Heslo (min. 8 znakov)</label>
    <input type="password" id="heslo" name="heslo" minlength="8" maxlength="72" required>

    <label for="heslo2">Heslo znova</label>
    <input type="password" id="heslo2" name="heslo2" minlength="8" maxlength="72" required>

    <button type="submit" class="btn btn-primary">Registrovať</button>
    <p class="meta">Už máte účet? <a href="<?= $link->url('auth.login') ?>">Prihláste sa</a></p>
</form>