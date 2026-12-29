<?php

namespace App\Controllers;

use App\Configuration;
use App\Models\Inzerat;
use App\Models\Kategoria;
use App\Models\Pouzivatel;
use App\Models\Sprava;
use Framework\Core\BaseController;
use Framework\Http\HttpException;
use Framework\Http\Request;
use Framework\Http\Responses\Response;
use Framework\Http\UploadedFile;

class InzeratController extends BaseController
{
    private const MAX_VELKOST_OBRAZKA = 2 * 1024 * 1024; // 2 MB
    private const POVOLENE_TYPY = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    public function index(Request $request): Response
    {
        return $this->html();
    }

    // zobrazit(): admin vidí všetko, user len svoje
    public function zobrazit(Request $request): Response
    {
        $inzeraty = $this->user->isAdmin()
            ? Inzerat::getAll(null, [], 'datum DESC')
            : Inzerat::getAll('pouzivatelId = ?', [$this->user->getId()], 'datum DESC');
        return $this->html(compact('inzeraty'));
    }

    //create
    public function pridat(Request $request): Response
    {
        $inzerat = new Inzerat();
        $chyba = null;

        if ($request->isPost()) {
            $chyba = $this->naplnitUlozit($request, $inzerat);
            if ($chyba === null) {
                return $this->redirect($this->url('inzerat.zobrazit'));
            }
        }
        $kategorie = Kategoria::getAll(null, [], 'nazov ASC');
        return $this->html(compact('inzerat', 'chyba', 'kategorie'), 'formular');
    }

    //update
    public function upravit(Request $request): Response
    {
        $inzerat = $this->nacitatPovoleny($request->get('id'));
        if ($inzerat === null) {
            throw new HttpException(404, 'Inzerát nebol nájdený');
        }
        $chyba = null;
        if ($request->isPost()) {
            $chyba = $this->naplnitUlozit($request, $inzerat);
            if ($chyba === null) {
                return $this->redirect($this->url('inzerat.zobrazit'));
            }
        }
        $kategorie = Kategoria::getAll(null, [], 'nazov ASC');
        return $this->html(compact('inzerat', 'chyba', 'kategorie'), 'formular');
    }

    //delete
    public function vymazat(Request $request): Response
    {
        if ($request->isPost()) {
            $inzerat = $this->nacitatPovoleny($request->post('id'));
            $inzerat->delete();
            $this->zmazatObrazok($inzerat->obrazok);
        }
        return $this->redirect($this->url('inzerat.zobrazit'));
    }

    // naplní model z formulára, overí vstupy aj obrázok a uloží ho do DB
    // (časť validácie a spracovania obrázkov vygenerovaná s pomocou AI)
    private function naplnitUlozit(Request $request, Inzerat $inzerat): ?string
    {
        $inzerat->setFromRequest($request);
        $inzerat->nazov = trim((string)$inzerat->nazov);
        $inzerat->popis = trim((string)$inzerat->popis);
        $inzerat->mesto = trim((string)$inzerat->mesto);
        $inzerat->cena = str_replace(',', '.', trim((string)$inzerat->cena));

        if (mb_strlen($inzerat->nazov) < 3 || mb_strlen($inzerat->nazov) > 100) {
            return 'Názov inzerátu musí mať 3 až 100 znakov.';
        }
        if (mb_strlen($inzerat->popis) > 500) {
            return 'Popis môže mať najviac 500 znakov.';
        }
        if (!preg_match('/^\d+(?:\.\d{1,2})?$/', $inzerat->cena) || (float)$inzerat->cena < 0.01 || (float)$inzerat->cena > 1000000) {
            return 'Cena musí byť kladné číslo (max. 2 desatinné miesta) v rozmedzí 0,01 € až 1 000 000 €.';
        }
        if (mb_strlen($inzerat->mesto) < 2 || mb_strlen($inzerat->mesto) > 60) {
            return 'Mesto musí mať 2 až 60 znakov.';
        }

        // prepojenie na kategóriu (1:N), kategória je povinná a vyberá sa zo zoznamu
        $kategoriaId = $request->post('kategoriaId');
        if (!is_string($kategoriaId) || !ctype_digit($kategoriaId) || Kategoria::getOne((int)$kategoriaId) === null) {
            return 'Vyberte platnú kategóriu.';
        }
        $inzerat->kategoriaId = (int)$kategoriaId;

        if (!in_array($inzerat->stav, ['aktivny', 'ukonceny'], true)) {
            $inzerat->stav = 'aktivny';
        }
        if ($inzerat->id === null) {
            $inzerat->datum = date('Y-m-d H:i:s');
            $inzerat->stav = 'aktivny';
            $inzerat->pouzivatelId = $this->user->getId();
        }

        // spracovanie obrázka až po úspešnej validácii textových polí
        $staryObrazok = $inzerat->obrazok;
        $novyObrazok = null;
        $subor = $request->file('obrazok');
        if ($subor instanceof UploadedFile && $subor->getError() !== UPLOAD_ERR_NO_FILE) {
            $chybaObrazka = $this->ulozitObrazok($subor, $novyObrazok);
            if ($chybaObrazka !== null) {
                return $chybaObrazka;
            }
            $inzerat->obrazok = $novyObrazok;
        } elseif ($request->post('odstranitObrazok') === '1') {
            $inzerat->obrazok = null;
        }

        try {
            $inzerat->save();
        } catch (\Throwable $e) {
            $this->zmazatObrazok($novyObrazok);
            throw $e;
        }
        if ($staryObrazok !== null && $staryObrazok !== $inzerat->obrazok) {
            $this->zmazatObrazok($staryObrazok);
        }
        return null;
    }

    // overí nahraný obrázok (chyba, veľkosť, skutočný MIME typ cez finfo) a uloží ho pod náhodným menom
    private function ulozitObrazok(UploadedFile $subor, ?string &$ulozenyNazov): ?string
    {
        if (!$subor->isOk()) {
            return 'Obrázok sa nepodarilo nahrať (skontrolujte veľkosť, max. 2 MB).';
        }
        if ($subor->getSize() > self::MAX_VELKOST_OBRAZKA) {
            return 'Obrázok môže mať najviac 2 MB.';
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($subor->getFileTempPath());
        if (!is_string($mime) || !isset(self::POVOLENE_TYPY[$mime])) {
            return 'Povolené sú iba obrázky JPG, PNG a WebP.';
        }

        $adresar = $this->adresarUploadov();
        if (!is_dir($adresar) && !mkdir($adresar, 0775, true) && !is_dir($adresar)) {
            return 'Priečinok pre obrázky sa nepodarilo vytvoriť.';
        }

        $nazov = bin2hex(random_bytes(16)) . '.' . self::POVOLENE_TYPY[$mime];
        if (!$subor->store($adresar . $nazov)) {
            return 'Obrázok sa nepodarilo uložiť.';
        }
        $ulozenyNazov = $nazov;
        return null;
    }

    private function zmazatObrazok(?string $nazov): void
    {
        if ($nazov === null || $nazov === '') {
            return;
        }
        $cesta = $this->adresarUploadov() . basename($nazov);
        if (is_file($cesta)) {
            unlink($cesta);
        }
    }

    private function adresarUploadov(): string
    {
        return dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . Configuration::UPLOAD_DIR;
    }

    public function authorize(Request $request, string $action): bool
    {
        return $action === 'detail' || $this->user->isLoggedIn();
    }

    private function nacitatPovoleny(mixed $id): Inzerat
    {
        $inzerat = is_scalar($id) ? Inzerat::getOne($id) : null;
        if ($inzerat === null) {
            throw new HttpException(404, 'Inzerát nebol nájdený');
        }
        if (!$this->user->isAdmin() && (int)$inzerat->pouzivatelId !== $this->user->getId()) {
            throw new HttpException(403);
        }
        return $inzerat;
    }
    
    public function detail(Request $request): Response
    {
        $id = $request->get('id');
        $inzerat = is_string($id) && ctype_digit($id) ? Inzerat::getOne((int)$id) : null;
        if ($inzerat === null) {
            throw new HttpException(404, 'Inzerát nebol nájdený');
        }
        $kategoria = $inzerat->kategoriaId === null ? null : Kategoria::getOne($inzerat->kategoriaId);
        $predajca = Pouzivatel::getOne($inzerat->pouzivatelId);
        $spravy = $this->user->isLoggedIn()
            ? Sprava::vlakno($inzerat->id, $this->user->getId(), $inzerat->pouzivatelId)
            : [];
        return $this->html(compact('inzerat', 'kategoria', 'predajca', 'spravy'));
    }
}