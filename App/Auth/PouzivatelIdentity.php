<?php

namespace App\Auth;

use Framework\Core\IIdentity;

class PouzivatelIdentity implements IIdentity
{
    public const ROLA_ADMIN = 'admin';
    public const ROLA_USER = 'user';

    public function __construct(
        private int $id,
        private string $meno,
        private string $rola
    ) {
    }

    public function getName(): string
    {
        return $this->meno;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getRola(): string
    {
        return $this->rola;
    }

    public function isAdmin(): bool
    {
        return $this->rola === self::ROLA_ADMIN;
    }
}