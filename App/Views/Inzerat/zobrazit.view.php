<?php

/** @var \Framework\Support\LinkGenerator $link */
/** @var \App\Models\Inzerat[] $inzeraty */
/** @var \App\Models\Kategoria[] $kategorie */
?>
<div class="toolbar">
    <h2>Moje inzeráty</h2>
    <a href="<?= $link->url('inzerat.pridat') ?>" class="add-btn">+ Pridať inzerát</a>
</div>

<from class="filter-bar" id="filter-bar" onsubmit="return false;">
    <input type="search" id="f-hladat" placeholder="Hľadať..." aria-labet="Hľadať">
    <select id="f-stav" aria-label="Stav">
        <option value="">Všetky stavy</option>
        <option value="aktívny">Aktívne</option>
        <option value="ukonceny">Ukončené</option>
    </select>
    <input type="number" id="f-cena-od" placeholder="Cena od" min="0" aria-label="Cena od">
    <input type="number" id="f-cena-do" placeholder="Cena do" min="0" aria-label="Cena do">
    <select id="f-zoradenie" aria-label="Zoradenie">
        <option value="datum-desc">Najnovšie</option>
        <option value="datum-asc">Najstaršie</option>
        <option value="cena-asc">Cena: od najnižšej</option>
        <option value="cena-desc">Cena: od najvyššej</option>
        <option value="nazov-asc">Názov: A-Z</option>
    </select>
    <button type="reset" class="btn" id="f-reset">Resetovať filtre</button>
</from>

<p class="count">Zobrazené: <span id="pocet-zobrazenych"><?= count($inzeraty) ?></span>
    z <?= count($inzeraty) ?></p>
<p class="prazdne" id="prazdne" hidden>Žiadny inzerát nespĺňa zadané kritériá.</p>

<div class="my-list" id="my-list">
    <?php foreach ($inzeraty as $inzerat) {
        $kategoria = $inzerat->getOneRelated(\App\Models\Kategoria::class); ?>
        <article class="my-item"
                 data-nazov="<?= e(mb_strtolower($inzerat->nazov)) ?>"
                 data-popis="<?= e(mb_strtolower((string)$inzerat->popis)) ?>"
                 data-cena="<?= e($inzerat->cena) ?>"
                 data-stav="<?= e($inzerat->stav) ?>"
                 data-datum="<?= e(strtotime($inzerat->datum)) ?>">
            <div class="my-img">obrázok inzerátu</div>
            <div class="my-info">
                <h3><a href="<?= $link->url('inzerat.upravit', ['id' => $inzerat->id]) ?>"><?= e($inzerat->nazov) ?></a></h3>
                <p class="popis"><?= e($inzerat->popis) ?></p>
                <p class="price"><?=  e($inzerat->cena) ?> €</p>
                <p class="meta">
                    <?=  e($inzerat->mesto) ?> &bull;
                    Pridané: <?=  e(date('d.m.Y', strtotime($inzerat->datum))) ?> &bull;
                    Stav: <?= $inzerat->stav === 'ukonceny' ? 'ukončený' : 'aktívny' ?>
                    Kategória: <?= e($kategoria?->nazov ?? 'bez kategórie') ?> &bull;
                </p>
            </div>
            <div class="my-actions">
                <form method="post" action="<?= $link->url('inzerat.vymazat') ?>"
                    onsubmit="return confirm('Naozaj chcete vymazať tento inzerát?');">
                    <input type="hidden" name="id" value="<?= e($inzerat->id) ?>">
                    <button type="submit" class="btn btn-danger">Vymazať</button>
                </form>
            </div>
        </article>
    <?php } ?>
</div>