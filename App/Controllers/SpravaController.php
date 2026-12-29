<?php
// Vygenerované s pomocou AI (Claude)

namespace App\Controllers;

use App\Models\Inzerat;
use App\Models\Pouzivatel;
use App\Models\Sprava;
use Framework\Core\BaseController;
use Framework\Http\HttpException;
use Framework\Http\Request;
use Framework\Http\Responses\Response;

class SpravaController extends BaseController
{
    public function authorize(Request $request, string $action): bool
    {
        return $this->user->isLoggedIn();
    }

    // schránka: jedna položka za každú dvojicu (inzerát, druhý používateľ)
    public function index(Request $request): Response
    {
        $ja = $this->user->getId();
        $spravy = Sprava::getAll('odosielatelId = ? OR prijemcaId = ?', [$ja, $ja], 'datum DESC, id DESC');

        $konverzacie = [];
        foreach ($spravy as $sprava) {
            $druhy = $sprava->odosielatelId === $ja ? $sprava->prijemcaId : $sprava->odosielatelId;
            // správy idú od najnovšej, takže prvá nájdená je posledná v konverzácii
            $konverzacie[$sprava->inzeratId . '-' . $druhy] ??= [
                'sprava' => $sprava,
                'inzerat' => Inzerat::getOne($sprava->inzeratId),
                'druhy' => Pouzivatel::getOne($druhy),
            ];
        }
        return $this->html(compact('konverzacie'));
    }

    public function konverzacia(Request $request): Response
    {
        $inzerat = Inzerat::getOne($this->cislo($request->get('id')));
        $druhy = Pouzivatel::getOne($this->cislo($request->get('s')));
        if ($inzerat === null || $druhy === null) {
            throw new HttpException(404, 'Konverzácia neexistuje');
        }

        // prázdne (cudzie) vlákno sa nezobrazí
        $spravy = Sprava::vlakno($inzerat->id, $this->user->getId(), $druhy->id);
        if (count($spravy) === 0) {
            throw new HttpException(404, 'Konverzácia neexistuje');
        }
        return $this->html(compact('inzerat', 'druhy', 'spravy'));
    }

    // AJAX: uloží správu a vráti ju ako JSON
    public function odoslat(Request $request): Response
    {
        if (!$request->isPost()) {
            throw new HttpException(405);
        }

        $ja = $this->user->getId();
        $inzerat = Inzerat::getOne($this->cislo($request->post('inzeratId')));
        if ($inzerat === null) {
            return $this->chyba('Inzerát neexistuje.', 404);
        }

        $text = $request->post('text');
        $text = is_string($text) ? trim($text) : '';
        if ($text === '' || mb_strlen($text) > 1000) {
            return $this->chyba('Správa musí mať 1 až 1000 znakov.');
        }

        if ($inzerat->pouzivatelId === $ja) {
            // predajca môže len odpovedať niekomu, kto mu už písal
            $prijemca = $this->cislo($request->post('prijemcaId'));
            if ($prijemca === null || Sprava::getCount(
                    'inzeratId = ? AND odosielatelId = ? AND prijemcaId = ?',
                    [$inzerat->id, $prijemca, $ja]
                ) === 0) {
                return $this->chyba('Neplatný príjemca.', 403);
            }
        } else {
            // záujemca píše vždy predajcovi, príjemca z formulára sa ignoruje
            $prijemca = $inzerat->pouzivatelId;
            if ($inzerat->stav === 'ukonceny' && count(Sprava::vlakno($inzerat->id, $ja, $prijemca)) === 0) {
                return $this->chyba('Inzerát je už ukončený.');
            }
        }

        $sprava = new Sprava();
        $sprava->text = $text;
        $sprava->datum = date('Y-m-d H:i:s');
        $sprava->inzeratId = $inzerat->id;
        $sprava->odosielatelId = $ja;
        $sprava->prijemcaId = $prijemca;
        $sprava->save();

        return $this->json([
            'text' => $sprava->text,
            'datum' => date('d.m.Y H:i', strtotime($sprava->datum)),
        ]);
    }

    // AJAX (polling): nové správy od druhého používateľa
    public function nove(Request $request): Response
    {
        $spravy = Sprava::getAll(
            'inzeratId = ? AND odosielatelId = ? AND prijemcaId = ? AND id > ?',
            [
                $this->cislo($request->get('id')),
                $this->cislo($request->get('s')),
                $this->user->getId(), // vždy len správy určené mne
                $this->cislo($request->get('po')) ?? 0,
            ],
            'id ASC'
        );
        return $this->json(array_map(fn($s) => [
            'id' => (int)$s->id,
            'text' => $s->text,
            'datum' => date('d.m.Y H:i', strtotime($s->datum)),
        ], $spravy));
    }

    private function chyba(string $hlaska, int $kod = 422): Response
    {
        return $this->json(['chyba' => $hlaska])->setStatusCode($kod);
    }

    // vráti celé číslo alebo null, ak vstup nie je platné ID
    private function cislo(mixed $hodnota): ?int
    {
        return is_string($hodnota) && ctype_digit($hodnota) ? (int)$hodnota : null;
    }
}