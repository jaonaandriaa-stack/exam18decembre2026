<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/** Regles R13 et R14 : penalite, remboursement et reste dû. */
final class Annulation
{
    /**
     * Paliers de penalite. En haute saison, tous les seuils sont doubles ;
     * seule la nuit d'arrivee decide (R14).
     */
    public static function pourcentage(int $jours, bool $haute): int
    {
        if ($haute) {
            if ($jours >= 28) {
                return 0;
            }
            if ($jours >= 14) {
                return 30;
            }
            if ($jours >= 4) {
                return 70;
            }
            return 100;
        }

        if ($jours >= 14) {
            return 0;
        }
        if ($jours >= 7) {
            return 30;
        }
        if ($jours >= 2) {
            return 70;
        }
        return 100;
    }

    /**
     * Annulation logique : la ligne reste avec le statut ANNULEE.
     *
     * @return array{ok: bool, type: string, texte: string}
     */
    public static function annuler(PDO $db, int $id, string $jour): array
    {
        $refus = fn (string $texte): array => ['ok' => false, 'type' => 'erreur', 'texte' => $texte];
        $ar = fn (int $n): string => number_format($n, 0, ',', ' ') . ' Ar';

        if (Dates::lire($jour) === null) {
            return $refus('Date d annulation invalide (format AAAA-MM-JJ).');
        }

        $st = $db->prepare('SELECT * FROM reservation WHERE id = ?');
        $st->execute([$id]);
        $reservation = $st->fetch();
        if ($reservation === false) {
            return $refus('Reservation inconnue : n°' . $id . '.');
        }
        if ($reservation['statut'] === 'ANNULEE') {
            return $refus('Reservation deja annulee : n°' . $id . '.');
        }
        if ($jour >= $reservation['depart']) {
            return $refus('Sejour termine : annulation impossible apres le ' . $reservation['depart'] . '.');
        }

        $haute = Saison::estHaute($reservation['arrivee']);
        $jours = Dates::ecartJours($jour, $reservation['arrivee']);
        $pourcentage = self::pourcentage($jours, $haute);

        $net = (int) $reservation['net'];
        $verse = (int) $reservation['verse'];
        $penalite = Tarif::arrondiPourcentage($net, $pourcentage);
        $remboursement = max(0, $verse - $penalite);
        $resteDu = max(0, $penalite - $verse);

        $update = $db->prepare(
            "UPDATE reservation
                SET statut = 'ANNULEE', penalite = ?, remboursement = ?, annulee_le = ?
              WHERE id = ?"
        );
        $update->execute([$penalite, $remboursement, $jour, $id]);

        return [
            'ok' => true,
            'type' => 'ok',
            'texte' => sprintf(
                'Reservation n°%d annulee le %s (%d jours avant l arrivee, %s) : penalite %s, remboursement %s, reste du %s.',
                $id,
                $jour,
                $jours,
                $haute ? 'haute saison' : 'hors haute saison',
                $ar($penalite),
                $ar($remboursement),
                $ar($resteDu),
            ),
        ];
    }
}
