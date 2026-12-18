<?php
declare(strict_types=1);

namespace Bungalows;

/** Saison et week-end d'une nuit. Les bornes sont inclusives. */
final class Saison
{
    public const BASSE = 100;
    public const MOYENNE = 120;
    public const HAUTE = 150;

    /** Coefficient de saison applique a une nuit (100, 120 ou 150). */
    public static function de(string $nuit): int
    {
        $md = self::moisJour($nuit);

        // Haute saison : 15/07 - 15/09 et 15/12 - 05/01 (chevauchement d'annee).
        if (($md >= '07-15' && $md <= '09-15')
            || ($md >= '12-15' && $md <= '12-31')
            || ($md >= '01-01' && $md <= '01-05')) {
            return self::HAUTE;
        }

        // Moyenne saison : 01/05 - 14/07 et 16/09 - 30/11.
        if (($md >= '05-01' && $md <= '07-14')
            || ($md >= '09-16' && $md <= '11-30')) {
            return self::MOYENNE;
        }

        return self::BASSE;
    }

    public static function estHaute(string $nuit): bool
    {
        return self::de($nuit) === self::HAUTE;
    }

    /** Vendredi (5) et samedi (6) : +20 %. */
    public static function estWeekEnd(string $nuit): bool
    {
        $date = Dates::lire($nuit);
        // format('N') : 1 = lundi ... 7 = dimanche. Seuls vendredi et samedi.
        $jour = $date !== null ? (int) $date->format('N') : 0;
        return $jour === 5 || $jour === 6;
    }

    /** 24 decembre - 1er janvier inclus : declenche 5 nuits minimum (R7). */
    public static function estNoel(string $nuit): bool
    {
        $md = self::moisJour($nuit);
        return ($md >= '12-24' && $md <= '12-31') || $md === '01-01';
    }

    public static function nom(int $coefficient): string
    {
        return match ($coefficient) {
            self::HAUTE => 'haute',
            self::MOYENNE => 'moyenne',
            default => 'basse',
        };
    }

    private static function moisJour(string $nuit): string
    {
        return substr($nuit, 5, 5);
    }
}
