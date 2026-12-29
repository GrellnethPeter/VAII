<?php
// Vygenerované s pomocou AI (Claude)
/** @var \Framework\Support\LinkGenerator $link */
/** @var \Framework\Auth\AppUser $user */
/** @var \App\Models\Inzerat $inzerat */
/** @var \App\Models\Sprava[] $spravy */
/** @var int $prijemcaId */
?>
<div class="vlakno" id="vlakno"
     data-url="<?= e($link->url('sprava.nove', ['id' => $inzerat->id, 's' => $prijemcaId])) ?>"
     data-posledne="<?= $spravy === [] ? 0 : max(array_map(fn($s) => (int)$s->id, $spravy)) ?>">
    <?php foreach ($spravy as $sprava) { ?>
        <div class="sprava <?= $sprava->odosielatelId === $user->getId() ? 'moja' : '' ?>">
            <p><?= e($sprava->text) ?></p>
            <small><?= e(date('d.m.Y H:i', strtotime($sprava->datum))) ?></small>
        </div>
    <?php } ?>
</div>

<form class="form-card" id="sprava-form" method="post" action="<?= $link->url('sprava.odoslat') ?>" novalidate>
    <input type="hidden" name="inzeratId" value="<?= e($inzerat->id) ?>">
    <input type="hidden" name="prijemcaId" value="<?= e($prijemcaId) ?>">
    <label for="text">Správa</label>
    <textarea id="text" name="text" rows="3" maxlength="1000" required></textarea>
    <small class="chyba-pole" aria-live="polite"></small>
    <button type="submit" class="btn btn-primary">Odoslať</button>
</form>