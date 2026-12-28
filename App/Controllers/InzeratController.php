<?php

namespace App\Controllers;

use App\Models\Inzerat;
use App\Models\Kategoria;
use App\Models\Pouzivatel;
use App\Models\Sprava;
use Framework\Core\BaseController;
use Framework\Http\HttpException;
use Framework\Http\Request;
use Framework\Http\Responses\Response;

class InzeratController extends BaseController
{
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
            $this->nacitatPovoleny($request->post('id'))->delete();
        }
        return $this->redirect($this->url('inzerat.zobrazit'));
    }

    //naplni model z formulara a ulozi ho do DB, vrati chybu ak sa vyskytne
    private function naplnitUlozit(Request $request, Inzerat $inzerat): ?string
    {
        $inzerat->setFromRequest($request);
        $inzerat->cena = str_replace(',', '.', (string)$inzerat->cena);

        if (trim((string)$inzerat->nazov) === '') {
            return 'Názov inzerátu nesmie byť prázdny.';
        }
        if (!is_numeric($inzerat->cena) || $inzerat->cena < 0.01 || $inzerat->cena > 1000000) {
            return 'Cena musí byť v rozmedzí 0,01 € až 1 000 000 €.';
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
        $inzerat->save();
        return null;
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