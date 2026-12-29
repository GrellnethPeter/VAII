<?php
// Vygenerované s pomocou AI
/** @var \App\Models\Inzerat $inzerat */
if ($inzerat->obrazok !== null) { ?>
    <img src="<?= e(\App\Configuration::UPLOAD_URL . $inzerat->obrazok) ?>" alt="<?= e($inzerat->nazov) ?>">
<?php } else { ?>
    obrázok inzerátu
<?php } ?>
