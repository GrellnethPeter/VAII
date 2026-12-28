<?php
// Vygenerované s pomocou AI (Claude)
/** @var \Framework\Support\LinkGenerator $link */
/** @var array $konverzacie */
?>
<div class="toolbar"><h2>Správy</h2></div>

<?php if (count($konverzacie) === 0) { ?>
    <p class="prazdne">Zatiaľ nemáte žiadne správy. Predajcovi napíšete z detailu inzerátu.</p>
<?php } ?>

<div class="my-list">
    <?php foreach ($konverzacie as $k) { ?>
        <a class="konverzacia" href="<?= $link->url('sprava.konverzacia', ['id' => $k['inzerat']->id, 's' => $k['druhy']->id]) ?>">
            <strong><?= e($k['inzerat']->nazov) ?></strong> – <?= e($k['druhy']->meno) ?>
            <p class="popis"><?= e($k['sprava']->text) ?></p>
            <small class="meta"><?= e(date('d.m.Y H:i', strtotime($k['sprava']->datum))) ?></small>
        </a>
    <?php } ?>
</div>