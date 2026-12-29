/**
 * Dynamické filtrovanie a triedenie kariet inzerátov (domov aj "Moje inzeráty").
 * Karty sa filtrujú podľa data-* atribútov, prvky formulára sa hľadajú podľa id z konfigurácie.
 */
class InzeratFilter {
    constructor(zoznam, kartaSelektor, idecka) {
        this.zoznam = zoznam;
        this.karty = Array.from(zoznam.querySelectorAll(kartaSelektor));
        // prvky, ktoré na danej stránke neexistujú, ostanú null a ignorujú sa
        this.prvky = {};
        for (const [kluc, id] of Object.entries(idecka)) {
            this.prvky[kluc] = document.getElementById(id);
        }
        this.zapojitUdalosti();
        this.aplikovat();
    }

    zapojitUdalosti() {
        const p = this.prvky;
        const oneskorene = this.oneskorit(() => this.aplikovat(), 250);
        p.hladat?.addEventListener('input', oneskorene);
        [p.cenaOd, p.cenaDo].forEach(el => el?.addEventListener('input', () => this.aplikovat()));
        [p.stav, p.mesto, p.kategoria, p.zoradenie].forEach(el => el?.addEventListener('change', () => this.aplikovat()));

        // formuláre sa neodosielajú na server, všetko rieši JS
        [p.formular, p.hladanie].forEach(f => f?.addEventListener('submit', e => {
            e.preventDefault();
            this.aplikovat();
        }));
        p.formular?.addEventListener('reset', () => setTimeout(() => this.aplikovat(), 0));
    }

    oneskorit(funkcia, ms) {
        let casovac;
        return (...args) => {
            clearTimeout(casovac);
            casovac = setTimeout(() => funkcia(...args), ms);
        };
    }

    hodnota(kluc) {
        return this.prvky[kluc]?.value ?? '';
    }

    cislo(kluc) {
        const v = parseFloat(this.hodnota(kluc));
        return isNaN(v) || v < 0 ? null : v;
    }

    nacitatFiltre() {
        return {
            text: this.hodnota('hladat').trim().toLowerCase(),
            stav: this.hodnota('stav'),
            mesto: this.hodnota('mesto'),
            kategoria: this.hodnota('kategoria'),
            od: this.cislo('cenaOd'),
            do: this.cislo('cenaDo'),
        };
    }

    zodpoveda(karta, f) {
        const d = karta.dataset;
        const cena = parseFloat(d.cena);
        if (f.text && !(d.nazov + ' ' + d.popis).includes(f.text)) return false;
        if (f.stav && d.stav !== f.stav) return false;
        if (f.mesto && d.mesto !== f.mesto) return false;
        if (f.kategoria && d.kategoria !== f.kategoria) return false;
        if (f.od !== null && cena < f.od) return false;
        if (f.do !== null && cena > f.do) return false;
        return true;
    }

    porovnavac() {
        const [pole, smer] = (this.hodnota('zoradenie') || 'datum-desc').split('-');
        const koef = smer === 'asc' ? 1 : -1;
        return (a, b) => {
            if (pole === 'nazov') return koef * a.dataset.nazov.localeCompare(b.dataset.nazov, 'sk');
            return koef * (parseFloat(a.dataset[pole]) - parseFloat(b.dataset[pole]));
        };
    }

    aplikovat() {
        const filtre = this.nacitatFiltre();
        const viditelne = this.karty.filter(k => this.zodpoveda(k, filtre));

        this.karty.forEach(k => { k.hidden = !viditelne.includes(k); });
        // preusporiadanie existujúcich prvkov v DOM podľa zvoleného zoradenia
        viditelne.sort(this.porovnavac()).forEach(k => this.zoznam.appendChild(k));

        if (this.prvky.pocet) this.prvky.pocet.textContent = viditelne.length;
        if (this.prvky.prazdne) this.prvky.prazdne.hidden = viditelne.length > 0;
    }
}

/**
 * Živá validácia formulára inzerátu: počítadlo znakov, chybové hlášky pod poľami
 * a zablokovanie odoslania, kým je niečo neplatné.
 */

const PRAVIDLA_INZERATU = {
    nazov: {povinne: true, min: 3, max: 100, pocitadlo:true},
    popis: {max: 500, pocitadlo:true},
    cena: {povinne: true, cislo: true, min: 0.01, max: 1000000},
    mesto: {povinne: true, min: 2, max: 60},
    kategoriaId: {povinne: true},
    obrazok: {subor: true},
};

class FormularValidator {
    constructor(formular, pravidla) {
        this.formular = formular;
        this.pravidla = pravidla;
        this.polia = {};
        Object.keys(pravidla).forEach(nazov => this.pripravitPole(nazov));
        this.formular.addEventListener('submit', e => this.priOdoslani(e));
    }

    pripravitPole(nazov) {
        const prvok = this.formular.elements[nazov];
        if(!prvok) return;
        const pole = {
            prvok,
            dotknute: false,
            chyba: this.vytvoritPod(prvok, 'chyba-pole'),
            pocitadlo: this.pravidla[nazov].pocitadlo ? this.vytvoritPod(prvok, 'pocitadlo') : null,
        };
        this.polia[nazov] = pole;

        // hlášku ukážeme až po opustení poľa, potom sa kontroluje pri každom znaku
        prvok.addEventListener('blur', () => { pole.dotknute = true; this.skontrolovat(nazov); });
        prvok.addEventListener('input', () => { this.aktualizovatPocitadlo(nazov); if(pole.dotknute) this.skontrolovat(nazov); });
        prvok.addEventListener('change', () => { pole.dotknute = true; this.skontrolovat(nazov); });
        this.aktualizovatPocitadlo(nazov);
    }

    vytvoritPod(prvok, trieda) {
        const el = document.createElement('small');
        el.className = trieda;
        prvok.insertAdjacentElement('afterend', el);
        return el;
    }

    aktualizovatPocitadlo(nazov) {
        const { prvok, pocitadlo } = this.polia[nazov];
        if(!pocitadlo) return;
        const max = this.pravidla[nazov].max;
        const dlzka = prvok.value.length;
        pocitadlo.textContent = `${dlzka}/${max}`;
        pocitadlo.classList.toggle('blizko-limitu', dlzka >= max*0.9);
    }

    // vráti text chyby alebo null, ak je pole v poriadku
    overit(nazov) {
        const {prvok} = this.polia[nazov];
        const pravidlo = this.pravidla[nazov];
        if (pravidlo.subor) {
            const subor = prvok.files[0];
            if (!subor) return null;
            if (!['image/jpeg', 'image/png', 'image/webp'].includes(subor.type)) return 'Povolené sú iba JPG, PNG a WebP.';
            return subor.size > 2 * 1024 * 1024 ? 'Obrázok môže mať najviac 2 MB.' : null;
        }
        const hodnota = prvok.value.trim();

        if (prvok.validity.badInput) return 'Zadajte platné číslo.';
        if (hodnota === '') return pravidlo.povinne ? 'Toto pole je povinné.' : null;

        if (pravidlo.cislo) {
            const cislo = parseFloat(hodnota.replace(',', '.'));
            if (isNaN(cislo) || cislo < pravidlo.min || cislo > pravidlo.max) {
                return `Hodnota musí byť od ${pravidlo.min} do ${pravidlo.max}.`;
            }
            return null;
        }
        if (pravidlo.min && hodnota.length < pravidlo.min) return `Zadajte aspoň ${pravidlo.min} znaky.`;
        if (pravidlo.max && hodnota.length > pravidlo.max) return `Maximálne ${pravidlo.max} znakov.`;
        return null;
    }

    skontrolovat(nazov) {
        const {prvok, chyba} = this.polia[nazov];
        const sprava = this.overit(nazov);
        chyba.textContent = sprava ?? '';
        prvok.classList.toggle('neplatne', sprava !== null);
        prvok.setAttribute('aria-invalid', sprava !== null);
        return sprava === null;
    }

    priOdoslani(udalost) {
        // skontrolujeme všetky polia (nie len prvé zlé), aby užívateľ videl všetky chyby naraz
        const neplatne = Object.keys(this.polia).filter(nazov => {
            this.polia[nazov].dotknute = true;
            return !this.skontrolovat(nazov);
        });
        if (neplatne.length > 0) {
            udalost.preventDefault();
            this.polia[neplatne[0]].prvok.focus();
        }
    }
}

/** Pod poľom ceny priebežne ukazuje naformátovanú sumu. */
class NahladCeny {
    constructor(vstup) {
        this.vstup = vstup;
        this.format = new Intl.NumberFormat('sk-SK', {style: 'currency', currency: 'EUR'});
        this.prvok = document.createElement('p');
        this.prvok.className = 'nahlad-ceny';
        vstup.insertAdjacentElement('afterend', this.prvok);
        vstup.addEventListener('input', () => this.aktualizovat());
        this.aktualizovat();
    }

    aktualizovat() {
        const cena = parseFloat(this.vstup.value.replace(',', '.'));
        this.prvok.textContent = isNaN(cena) || cena <= 0 ? '' : `Zobrazí sa ako: ${this.format.format(cena)}`;
    }
}

/** V číselných poliach nepovolí znamienka a exponent (e, +, -), ani cez vloženie zo schránky. */
function zakazatZnamienka(vstup) {
    vstup.addEventListener('keydown', e => {
        if (['e', 'E', '+', '-'].includes(e.key)) e.preventDefault();
    });
    vstup.addEventListener('paste', e => {
        const text = e.clipboardData.getData('text');
        if (/[eE+-]/.test(text)) e.preventDefault();
    });
}

/** Náhľad vybraného obrázka ešte pred odoslaním (File API, vygenerované s pomocou AI). */
class NahladObrazka {
    constructor(vstup) {
        this.objectUrl = null;
        this.obrazok = document.createElement('img');
        this.obrazok.className = 'nahlad-obrazka';
        this.obrazok.alt = 'Náhľad obrázka';
        this.obrazok.hidden = true;
        vstup.insertAdjacentElement('afterend', this.obrazok);
        vstup.addEventListener('change', () => this.zobrazit(vstup.files[0]));
    }

    zobrazit(subor) {
        if (this.objectUrl) {
            URL.revokeObjectURL(this.objectUrl);
            this.objectUrl = null;
        }
        const jeObrazok = subor && ['image/jpeg', 'image/png', 'image/webp'].includes(subor.type);
        this.obrazok.hidden = !jeObrazok;
        if (jeObrazok) {
            this.objectUrl = URL.createObjectURL(subor);
            this.obrazok.src = this.objectUrl;
        }
    }
}

document.addEventListener('DOMContentLoaded', () => {
    // stránka "Moje inzeráty"
    const mojeInzeraty = document.getElementById('my-list');
    if (mojeInzeraty) {
        new InzeratFilter(mojeInzeraty, '.my-item', {
            hladat: 'f-hladat', stav: 'f-stav',
            zoradenie: 'f-zoradenie', pocet: 'pocet-zobrazenych', prazdne: 'prazdne', formular: 'filter-bar',
        });
    }

    // domovská stránka
    const domov = document.getElementById('home-cards');
    if (domov) {
        new InzeratFilter(domov, '.card', {
            hladat: 'f-hladat', mesto: 'mesto', kategoria: 'kategoria', cenaOd: 'cena-od', cenaDo: 'cena-do',
            zoradenie: 'zoradenie', pocet: 'pocet-zobrazenych', prazdne: 'prazdne',
            formular: 'filter-form', hladanie: 'hladanie-form',
        });
    }

    // filtre ceny: bez znamienok
    ['cena-od', 'cena-do'].forEach(id => {
        const vstup = document.getElementById(id);
        if (vstup) zakazatZnamienka(vstup);
    });

    const formular = document.getElementById('inzerat-form');
    if (formular) {
        new FormularValidator(formular, PRAVIDLA_INZERATU);
        new NahladCeny(formular.elements['cena']);
        new NahladObrazka(formular.elements['obrazok']);
    }
});

/** Odoslanie správy cez AJAX bez obnovenia stránky + polling nových správ. */
class SpravaFormular {
    constructor(formular, vlakno) {
        this.formular = formular;
        this.vlakno = vlakno;
        this.text = formular.elements['text'];
        this.chyba = formular.querySelector('.chyba-pole');
        this.tlacidlo = formular.querySelector('button');
        this.posledne = vlakno.dataset.posledne;
        formular.addEventListener('submit', e => {
            e.preventDefault();
            this.odoslat();
        });
        setTimeout(() => this.nacitatNove(), 3000);
    }

    async odoslat() {
        if (this.text.value.trim() === '') {
            this.chyba.textContent = 'Napíšte text správy.';
            return;
        }
        this.tlacidlo.disabled = true; // ochrana pred dvojitým odoslaním
        this.chyba.textContent = '';
        try {
            const odpoved = await fetch(this.formular.action, {
                method: 'POST',
                body: new FormData(this.formular),
                headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'},
            });
            const data = await odpoved.json();
            if (!odpoved.ok) {
                this.chyba.textContent = data.chyba ?? 'Správu sa nepodarilo odoslať.';
                return;
            }
            this.pridat(data);
            this.text.value = '';
        } catch (e) {
            // výpadok siete alebo vypršané prihlásenie (odpoveď nie je JSON)
            this.chyba.textContent = 'Správu sa nepodarilo odoslať. Skúste obnoviť stránku.';
        } finally {
            this.tlacidlo.disabled = false;
        }
    }

    async nacitatNove() {
        if (!document.hidden) {
            try {
                const url = new URL(this.vlakno.dataset.url, window.location.href);
                url.searchParams.set('po', this.posledne);
                const odpoved = await fetch(url, {headers: {'Accept': 'application/json'}});
                if (odpoved.status === 401 || odpoved.status === 403) return;
                if (odpoved.ok) {
                    for (const sprava of await odpoved.json()) {
                        this.pridat(sprava, 'sprava');
                        this.posledne = sprava.id;
                    }
                }
            } catch (e) {
                // výpadok: skúsime to znova o chvíľu
            }
        }
        setTimeout(() => this.nacitatNove(), 3000);
    }

    // textContent namiesto innerHTML = ochrana proti XSS
    pridat(data, trieda = 'sprava moja') {
        const blok = document.createElement('div');
        blok.className = trieda;
        const text = document.createElement('p');
        text.textContent = data.text;
        const datum = document.createElement('small');
        datum.textContent = data.datum;
        blok.append(text, datum);
        this.vlakno.appendChild(blok);
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const formular = document.getElementById('sprava-form');
    if (formular) {
        new SpravaFormular(formular, document.getElementById('vlakno'));
    }
});
