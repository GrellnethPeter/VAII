<?php

/** @var \Framework\Support\LinkGenerator $link */
/** @var \App\Models\Kategoria[] $kategorie */
/** @var \App\Models\Inzerat[] $inzeraty */
/** @var string|null $kategoriaId */
?>
<div class="toolbar">
    <h2>Inzeráty</h2>

    <form class="search" id="hladanie-form" role="search">
        <input type="search" id="f-hladat" name="q" placeholder="Hľadať podľa kľúčového slova..." aria-label="Hľadať inzeráty">
        <button type="submit" class="search-btn">Hľadať</button>
    </form>

    <div class="sort">
        <label for="zoradenie">Zoradiť podľa:</label>
        <select id="zoradenie" name="zoradenie">
            <option value="datum-desc">Najnovšie</option>
            <option value="cena-asc">Najlacnejšie</option>
            <option value="cena-desc">Najdrahšie</option>
            <option value="nazov-asc">Názov A–Z</option>
    </select>
    </div>

    <a href="<?= $link->url('inzerat.pridat') ?>" class="add-btn">+ Pridať inzerát</a>
</div>

<div class="layout">
    <aside class="filters">
        <h3>Filtre</h3>
        <form method="get" id="filter-form" action="<?= $link->url('home.index') ?>">
            <label for="kategoria">Kategória</label>
            <select id="kategoria" name="kategoria">
                <option value="">Všetky</option>
                <?php foreach ($kategorie as $kategoria) { ?>
                    <option value="<?= e($kategoria->id) ?>"
                        <?= (string)$kategoriaId === (string)$kategoria->id ? 'selected' : '' ?>>
                        <?= e($kategoria->nazov) ?>
                    </option>
                <?php } ?>
            </select>

            <label for="mesto">Lokalita</label>
            <select id="mesto" name="mesto">
                <option value="">Všetky</option>
                <?php
                $mesta = array_unique(array_map(fn($i) => $i->mesto, $inzeraty));
                sort($mesta);
                foreach ($mesta as $mesto) { ?>
                    <option value="<?= e(mb_strtolower($mesto)) ?>"><?= e($mesto) ?></option>
                <?php } ?>
            </select>

            <label for="cena-od">Cena (€)</label>
            <div class="price-range">
                <input type="number" id="cena-od" name="cena_od" placeholder="od" min="0">
                <input type="number" id="cena-do" name="cena_do" placeholder="do" min="0" aria-label="Cena do">
            </div>
            <button type="reset" class="btn">Zrušiť filtre</button>
        </form>
    </aside>
    <section class="listing">
        <p class="count">Nájdených inzerátov: <span id="pocet-zobrazenych"><?= count($inzeraty) ?></span></p>

        <div class="cards" id="home-cards">
            <?php foreach ($inzeraty as $inzerat) { ?>
                <article class="card"
                         data-nazov="<?= e(mb_strtolower($inzerat->nazov)) ?>"
                         data-popis="<?= e(mb_strtolower((string)$inzerat->popis)) ?>"
                         data-cena="<?= e($inzerat->cena) ?>"
                         data-mesto="<?= e(mb_strtolower($inzerat->mesto)) ?>"
                         data-kategoria="<?= e($inzerat->kategoriaId) ?>"
                         data-datum="<?= e(strtotime($inzerat->datum)) ?>">
                    <div class="card-img"><?php require __DIR__ . '/../Inzerat/_obrazok.view.php'; ?></div>
                    <div class="card-body">
                        <h3><a href="<?= $link->url('inzerat.detail', ['id' => $inzerat->id]) ?>"><?= e($inzerat->nazov) ?></a></h3>
                        <p class="popis"><?= e($inzerat->popis) ?></p>
                        <p class="price"><?= e($inzerat->cena) ?> €</p>
                        <p class="meta"><?= e($inzerat->mesto) ?></p>
                    </div>
                </article>
            <?php } ?>
        </div>

        <p class="prazdne" id="prazdne" hidden>Žiadny inzerát nezodpovedá filtrom.</p>
    </section>
</div>

<nav class="pagination" aria-label="Stránkovanie">
    <ul>
        <li><a href="#">&laquo;</a></li>
        <li><a href="#" class="active" aria-current="page">1</a></li>
        <li><a href="#">2</a></li>
        <li><a href="#">3</a></li>
        <li><span>...</span></li>
        <li><a href="#">8</a></li>
        <li><a href="#">&raquo;</a></li>
    </ul>
</nav>