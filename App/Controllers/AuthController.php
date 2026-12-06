<?php

namespace App\Controllers;

use App\Configuration;
use App\Models\Pouzivatel;
use Framework\Core\BaseController;
use Framework\Http\Request;
use Framework\Http\Responses\Response;

class AuthController extends BaseController
{
    public function index(Request $request): Response
    {
        return $this->redirect(Configuration::LOGIN_URL);
    }

    public function login(Request $request): Response
    {
        if ($this->user->isLoggedIn()) {
            return $this->redirect($this->url('home.index'));
        }

        $logged = null;
        if ($request->isPost()) {
            $logged = $this->app->getAuthenticator()->login(
                $this->pole($request, 'username'),
                $this->pole($request, 'password')
            );
            if ($logged) {
                return $this->redirect($this->url('home.index'));
            }
        }

        $message = $logged === false ? 'Nesprávne meno alebo heslo.' : null;
        return $this->html(compact('message'));
    }

    public function register(Request $request): Response
    {
        if ($this->user->isLoggedIn()) {
            return $this->redirect($this->url('home.index'));
        }

        $chyba = null;
        $meno = '';
        $email = '';

        if ($request->isPost()) {
            $meno = trim($this->pole($request, 'meno'));
            $email = trim($this->pole($request, 'email'));
            $heslo = $this->pole($request, 'heslo');
            $heslo2 = $this->pole($request, 'heslo2');

            if (!preg_match('/^[A-Za-z0-9_.-]{3,30}$/', $meno)) {
                $chyba = 'Meno: 3 – 30 znakov, povolené sú písmená bez diakritiky, čísla a _ . -';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
                $chyba = 'Zadajte platný email.';
            } elseif (strlen($heslo) < 8 || strlen($heslo) > 72) {
                $chyba = 'Heslo musí mať 8 až 72 znakov.';
            } elseif ($heslo !== $heslo2) {
                $chyba = 'Heslá sa nezhodujú.';
            } elseif (Pouzivatel::getCount('meno = ?', [$meno]) > 0) {
                $chyba = 'Toto meno je už obsadené.';
            } elseif (Pouzivatel::getCount('email = ?', [$email]) > 0) {
                $chyba = 'Tento email je už zaregistrovaný.';
            } else {
                $pouzivatel = new Pouzivatel();
                $pouzivatel->meno = $meno;
                $pouzivatel->email = $email;
                $pouzivatel->heslo = password_hash($heslo, PASSWORD_DEFAULT);
                $pouzivatel->rola = 'user'; // každý nový účet je bežný používateľ
                $pouzivatel->save();

                $this->app->getAuthenticator()->login($meno, $heslo);
                return $this->redirect($this->url('home.index'));
            }
        }

        return $this->html(compact('chyba', 'meno', 'email'));
    }

    public function logout(Request $request): Response
    {
        $this->app->getAuthenticator()->logout();
        return $this->redirect($this->url('home.index'));
    }

    // bezpečné čítanie POST hodnoty (ochrana pred poľami typu heslo[]=...)
    private function pole(Request $request, string $kluc): string
    {
        $hodnota = $request->post($kluc);
        return is_string($hodnota) ? $hodnota : '';
    }
}