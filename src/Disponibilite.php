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
 * Les fermetures ont exactement les memes bornes que les reservations.
 */
final class Disponibilite
{
    /**
     * Nombre de lignes (reservations CONFIRMEE + fermetures) en conflit.
     *
     * @param int|null $ignorer id d'une reservation a exclure du comptage
     *                         (utile pour modifier un sejour existant)
     */
    public static function conflits(
        PDO $db,
        int $idBungalow,
        string $arrivee,
        string $depart,
        ?int $ignorer = null,
    ): int {
        $sql = "SELECT
                  (SELECT COUNT(*) FROM reservation r
                    WHERE r.id_bungalow = :bung_res
                      AND r.statut = 'CONFIRMEE'
                      AND (:ignorer IS NULL OR r.id <> :ignorer_id)
                      AND r.arrivee < :depart_res
                      AND r.depart  > :arrivee_res)
                +
                  (SELECT COUNT(*) FROM fermeture f
                    WHERE f.id_bungalow = :bung_fer
                      AND f.debut < :depart_fer
                      AND f.fin   > :arrivee_fer) AS conflits";

        $st = $db->prepare($sql);
        $st->bindValue(':bung_res', $idBungalow, PDO::PARAM_INT);
        $st->bindValue(':bung_fer', $idBungalow, PDO::PARAM_INT);
        $st->bindValue(':arrivee_res', $arrivee, PDO::PARAM_STR);
        $st->bindValue(':depart_res', $depart, PDO::PARAM_STR);
        $st->bindValue(':arrivee_fer', $arrivee, PDO::PARAM_STR);
        $st->bindValue(':depart_fer', $depart, PDO::PARAM_STR);
        if ($ignorer === null) {
            $st->bindValue(':ignorer', null, PDO::PARAM_NULL);
            $st->bindValue(':ignorer_id', null, PDO::PARAM_NULL);
        } else {
            $st->bindValue(':ignorer', $ignorer, PDO::PARAM_INT);
            $st->bindValue(':ignorer_id', $ignorer, PDO::PARAM_INT);
        }
        $st->execute();

        return (int) $st->fetchColumn();
    }

    public static function estLibre(
        PDO $db,
        int $idBungalow,
        string $arrivee,
        string $depart,
        ?int $ignorer = null,
    ): bool {
        return self::conflits($db, $idBungalow, $arrivee, $depart, $ignorer) === 0;
    }
}
