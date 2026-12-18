<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/**
 * Disponibilite d'un bungalow : un seul comptage SQL des periodes en conflit.
 *
 * Deux periodes se chevauchent si elles ont au moins une nuit commune :
 *   arrivee1 < depart2  ET  depart1 > arrivee2
 * Le depart le jour d'une arrivee n'est donc PAS un chevauchement.
 */
final class Disponibilite
{
    /** Nombre de reservations CONFIRMEE qui bloquent le sejour demande. */
    public static function conflits(
        PDO $db,
        int $idBungalow,
        string $arrivee,
        string $depart,
    ): int {
        $sql = "SELECT COUNT(*) FROM reservation r
                WHERE r.id_bungalow = :bung
                  AND r.statut = 'CONFIRMEE'
                  AND r.arrivee < :depart
                  AND r.depart  > :arrivee";
        $st = $db->prepare($sql);
        $st->execute([
            ':bung' => $idBungalow,
            ':arrivee' => $arrivee,
            ':depart' => $depart,
        ]);
        return (int) $st->fetchColumn();
    }

    public static function estLibre(
        PDO $db,
        int $idBungalow,
        string $arrivee,
        string $depart,
    ): bool {
        return self::conflits($db, $idBungalow, $arrivee, $depart) === 0;
    }
}
