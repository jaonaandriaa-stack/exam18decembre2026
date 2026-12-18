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
