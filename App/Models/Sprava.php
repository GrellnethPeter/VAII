<?php
// Vygenerované s pomocou AI (Claude)

namespace App\Models;

use Framework\Core\Model;

class Sprava extends Model
{
    protected static ?string $tableName = 'spravy';
    protected static ?array $fillable = ['text']; // ostatné polia nastavuje len server

    public ?int $id = null;
    public ?string $text = null;
    public ?string $datum = null;
    public ?int $inzeratId = null;
    public ?int $odosielatelId = null;
    public ?int $prijemcaId = null;

    // všetky správy medzi dvoma používateľmi k jednému inzerátu
    public static function vlakno(int $inzeratId, int $ja, int $druhy): array
    {
        return static::getAll(
            'inzeratId = ? AND ((odosielatelId = ? AND prijemcaId = ?) OR (odosielatelId = ? AND prijemcaId = ?))',
            [$inzeratId, $ja, $druhy, $druhy, $ja],
            'datum ASC, id ASC'
        );
    }
}