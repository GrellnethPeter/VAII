<?php
// Vygenerované s pomocou AI (Claude)
/** @var \Framework\Support\LinkGenerator $link */
/** @var \App\Models\Inzerat $inzerat */
/** @var \App\Models\Pouzivatel $druhy */
$prijemcaId = $druhy->id;
?>
<div class="toolbar">
    <h2><?= e($druhy->meno) ?></h2>
    <a href="<?= $link->url('inzerat.detail', ['id' => $inzerat->id]) ?>"><?= e($inzerat->nazov) ?></a>
</div>

<?php require __DIR__ . '/_vlakno.view.php'; ?>