<?php
// Vygenerované s pomocou AI (Claude)
/** @var \Framework\Support\LinkGenerator $link */
/** @var \Framework\Auth\AppUser $user */
/** @var \App\Models\Inzerat $inzerat */
/** @var \App\Models\Kategoria|null $kategoria */
/** @var \App\Models\Pouzivatel $predajca */
/** @var \App\Models\Sprava[] $spravy */
?>

<article class="detail">
    <h2><?= e($inzerat->nazov) ?></h2>
    <?php if ($inzerat->obrazok !== null) { ?>
        <div class="detail-img"><?php require __DIR__ . '/_obrazok.view.php'; ?></div>
    <?php } ?>
    <p class="price"><?= e($inzerat->cena) ?> €</p>
    <p class="meta">
        <?= e($inzerat->mesto) ?>, <?= e($kategoria?->nazov ?? 'bez kategórie') ?>,
        pridané <?= e(date('d.m.Y', strtotime($inzerat->datum))) ?>,
        predajca <?= e($predajca->meno) ?>
    </p>
    <?php if ($inzerat->stav === 'ukonceny') { ?>
        <p class="chyba">Inzerát je ukončený.</p>
    <?php } ?>
    <p class="detail-popis"><?= nl2br(e($inzerat->popis)) ?></p>
</article>

<section class="kontakt">
    <?php if (!$user->isLoggedIn()) { ?>
        <p><a href="<?= $link->url('auth.login') ?>">Prihláste sa</a>, ak chcete napísať predajcovi.</p>
    <?php } elseif ($user->getId() === $inzerat->pouzivatelId) { ?>
        <p>Toto je váš inzerát. Na záujemcov odpoviete v časti
            <a href="<?= $link->url('sprava.index') ?>">Správy</a>.</p>
    <?php } elseif ($inzerat->stav !== 'ukonceny' || count($spravy) > 0) {
        $prijemcaId = $inzerat->pouzivatelId; ?>
        <h3>Napísať predajcovi</h3>
        <?php require __DIR__ . '/../Sprava/_vlakno.view.php'; ?>
    <?php } ?>
</section>