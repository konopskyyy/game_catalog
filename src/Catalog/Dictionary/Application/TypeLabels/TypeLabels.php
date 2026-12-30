<?php

declare(strict_types=1);

namespace App\Catalog\Dictionary\Application\TypeLabels;

final class TypeLabels
{
    private const LABELS = [
        'action' => 'Akcja',
        'strategy' => 'Strategia',
        'rpg' => 'RPG',
        'roguelike' => 'Roguelike',
        'platformer' => 'Platformówka',
        'metroidvania' => 'Metroidvania',
        'simulation' => 'Symulacja',
    ];

    public static function label(string $value): string
    {
        return self::LABELS[$value] ?? mb_ucfirst($value);
    }
}
