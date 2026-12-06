<?php

namespace App\Models;

use Framework\Core\Model;

class Pouzivatel extends Model
{
    protected static ?string $tableName = 'pouzivatelia';
    protected static ?array $fillable = ['meno', 'email']; // rola a heslo sa z requestu nikdy nenastavia

    public ?int $id = null;
    public ?string $meno = null;
    public ?string $email = null;
    public ?string $heslo = null;
    public ?string $rola = null;
}