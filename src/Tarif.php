<?php
declare(strict_types=1);

namespace Bungalows;

/** Regles de tarification R5 a R12. Tous les calculs se font en entiers. */
final class Tarif
{
    /**
     * R7 : 5 nuits minimum si une nuit tombe entre le 24/12 et le 01/01 inclus,
     * 3 nuits minimum si une nuit est de haute saison, sinon 1 nuit.
     * L'exigence la plus forte s'applique.
     */
    public static function minimumNuits(array $nuits): int
    {
        $noel = false;
        $haute = false;
        foreach ($nuits as $nuit) {
            if (Saison::estNoel($nuit)) {
                $noel = true;
            }
            if (Saison::estHaute($nuit)) {
                $haute = true;
            }
        }
        return $noel ? 5 : ($haute ? 3 : 1);
    }

    /**
     * R5 + R6 : base * saison * week-end / 10 000, arrondi a l'ariary le plus
     * proche (0,5 vers le haut) uniquement avec des entiers.
     */
    public static function prixNuit(int $base, string $nuit): int
    {
        $saison = Saison::de($nuit);
        $weekEnd = Saison::estWeekEnd($nuit) ? 120 : 100;
        return intdiv($base * $saison * $weekEnd + 5000, 10000);
    }

    /** @return array<int, array{0: string, 1: int}> paires nuit / prix */
    public static function detailNuits(int $base, array $nuits): array
    {
        $detail = [];
        foreach ($nuits as $nuit) {
            $detail[] = [$nuit, self::prixNuit($base, $nuit)];
        }
        return $detail;
    }

    public static function sousTotal(int $base, array $nuits): int
    {
        $total = 0;
        foreach ($nuits as $nuit) {
            $total += self::prixNuit($base, $nuit);
        }
        return $total;
    }

    /** Refus de sejour trop court, ou null si le sejour est assez long. */
    public static function controleSejourMinimal(Demande $demande): ?string
    {
        $nuits = $demande->nuits();
        $minimum = self::minimumNuits($nuits);
        $nb = count($nuits);
        if ($nb >= $minimum) {
            return null;
        }
        $raison = self::minimumNuits($nuits) === 5
            ? 'une nuit tombe entre le 24 decembre et le 1er janvier'
            : 'une nuit est de haute saison';
        return 'Sejour trop court : ' . $minimum . ' nuits minimum (' . $raison . ').';
    }
}
