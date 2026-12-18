<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;
use Throwable;

/**
 * Reservation sure (R15) : la verification de disponibilite et l'insertion
 * sont faites dans la MEME transaction, verrouillee des le debut.
 */
final class Reservation
{
    /**
     * @return array{ok: bool, id: int|null, erreurs: string[]}
     */
    public static function enregistrer(
        PDO $db,
        Demande $demande,
        Devis $devis,
        string $jour,
    ): array {
        $transactionOuverte = false;
        try {
            //begin immediate: prend le verrou d'ecriture avant toute lecture.
            $db->exec('BEGIN IMMEDIATE');
            $transactionOuverte = true;

            // Les controles sont refaits sous verrou, pas seulement dans la route.
            $erreurs = $demande->valider($db, $jour);
            $court = Tarif::controleSejourMinimal($demande);
            if ($court !== null) {
                $erreurs[] = $court;
            }
            if ($erreurs === []) {
                $conflits = Disponibilite::conflits(
                    $db,
                    $demande->idBungalow,
                    $demande->arrivee,
                    $demande->depart
                );
                if ($conflits > 0) {
                    $erreurs[] = 'Bungalow indisponible : ' . $conflits . ' periode(s) en conflit.';
                }
            }

            if ($erreurs !== []) {
                $db->exec('ROLLBACK');
                $transactionOuverte = false;
                return ['ok' => false, 'id' => null, 'erreurs' => $erreurs];
            }

            $insert = $db->prepare(
                "INSERT INTO reservation
                    (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants,
                     statut, net, taxe, verse, cree_le)
                 VALUES
                    (:bung, :nom, :email, :arrivee, :depart, :adultes, :enfants,
                     'CONFIRMEE', :net, :taxe, :verse, :cree)"
            );
            $insert->execute([
                ':bung' => $demande->idBungalow,
                ':nom' => $demande->nomClient,
                ':email' => $demande->email,
                ':arrivee' => $demande->arrivee,
                ':depart' => $demande->depart,
                ':adultes' => $demande->adultes,
                ':enfants' => $demande->enfants,
                ':net' => $devis->net,
                ':taxe' => $devis->taxe,
                ':verse' => $devis->acompte,
                ':cree' => $jour,
            ]);
            $id = (int) $db->lastInsertId();

            $db->exec('COMMIT');
            $transactionOuverte = false;
            return ['ok' => true, 'id' => $id, 'erreurs' => []];
        } catch (Throwable $e) {
            // Toute sortie de la methode ferme la transaction.
            if ($transactionOuverte) {
                try {
                    $db->exec('ROLLBACK');
                } catch (Throwable) {
                    // Le verrou a deja ete libere : rien a faire.
                }
            }
            throw $e;
        }
    }
}
