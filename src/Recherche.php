<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/** Bonus A : premiere arrivee libre sur un horizon d'un an. */
final class Recherche
{
    public static function prochaineArrivee(
        PDO $db,
        int $idBungalow,
        int $nuits,
        string $depuis,
        string $jour,
    ): ?string {
        if ($nuits < 1 || Dates::lire($depuis) === null || Dates::lire($jour) === null) {
            return null;
        }

        for ($decalage = 0; $decalage <= 365; $decalage++) {
            $arrivee = Dates::ajouter($depuis, $decalage);
            if ($arrivee < $jour) {
                continue;
            }
            $depart = Dates::ajouter($arrivee, $nuits);
            if (Disponibilite::estLibre($db, $idBungalow, $arrivee, $depart)) {
                return $arrivee;
            }
        }

        return null;
    }
}
