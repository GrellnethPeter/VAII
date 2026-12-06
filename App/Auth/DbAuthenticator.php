<?php

namespace App\Auth;

use App\Models\Pouzivatel;
use Framework\Auth\SessionAuthenticator;
use Framework\Core\IIdentity;

class DbAuthenticator extends SessionAuthenticator
{
    protected function authenticate(string $username, string $password): ?IIdentity
    {
        $pouzivatel = Pouzivatel::getAll('meno = ?', [$username], null, 1)[0] ?? null;

        if ($pouzivatel !== null && password_verify($password, $pouzivatel->heslo)) {
            return new PouzivatelIdentity((int)$pouzivatel->id, $pouzivatel->meno, $pouzivatel->rola);
        }
        return null;
    }

    public function login(string $username, string $password): bool
    {
        $ok = parent::login($username, $password);
        if ($ok) {
            session_regenerate_id(true); // ochrana proti session fixation
        }
        return $ok;
    }
}