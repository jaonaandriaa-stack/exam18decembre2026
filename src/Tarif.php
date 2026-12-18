<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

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

    /** R8 : 10 % des 7 nuits, 15 % des 14 nuits. */
    public static function pourcentageLongueDuree(int $nbNuits): int
    {
        if ($nbNuits >= 14) {
            return 15;
        }
        if ($nbNuits >= 7) {
            return 10;
        }
        return 0;
    }

    /** Nombre de sejours termines (CONFIRMEE, depart <= jour) pour un courriel. */
    public static function nbSejoursTermines(PDO $db, string $email, string $jour): int
    {
        $st = $db->prepare(
            "SELECT COUNT(*) FROM reservation
             WHERE statut = 'CONFIRMEE'
               AND depart <= :jour
               AND UPPER(TRIM(email)) = :email"
        );
        $st->execute([
            ':jour' => $jour,
            ':email' => strtoupper(trim($email)),
        ]);
        return (int) $st->fetchColumn();
    }

    /** R9 : 5 % des 2 sejours, 8 % des 5, jamais en haute saison. */
    public static function pourcentageFidelite(PDO $db, string $email, string $jour, array $nuits): int
    {
        foreach ($nuits as $nuit) {
            if (Saison::estHaute($nuit)) {
                return 0;
            }
        }
        $nb = self::nbSejoursTermines($db, $email, $jour);
        if ($nb >= 5) {
            return 8;
        }
        if ($nb >= 2) {
            return 5;
        }
        return 0;
    }

    /** Arrondi a l'ariary le plus proche, 0,5 vers le haut, sans flottant. */
    public static function arrondiPourcentage(int $base, int $pourcentage): int
    {
        return intdiv($base * $pourcentage + 50, 100);
    }

    /**
     * R10 : une seule remise, la plus forte. En cas d'egalite, la remise de
     * longue duree est retenue.
     *
     * @return array{type: string, pourcentage: int, montant: int}
     */
    public static function remise(int $sousTotal, int $nbNuits, int $pourcentageFidelite): array
    {
        $longue = self::pourcentageLongueDuree($nbNuits);
        if ($longue === 0 && $pourcentageFidelite === 0) {
            return ['type' => 'aucune', 'pourcentage' => 0, 'montant' => 0];
        }
        if ($longue >= $pourcentageFidelite) {
            return [
                'type' => 'longue duree',
                'pourcentage' => $longue,
                'montant' => self::arrondiPourcentage($sousTotal, $longue),
            ];
        }
        return [
            'type' => 'fidelite',
            'pourcentage' => $pourcentageFidelite,
            'montant' => self::arrondiPourcentage($sousTotal, $pourcentageFidelite),
        ];
    }

    /** R11 : 2 000 Ar par adulte et par nuit, sur les 7 premieres nuits seulement. */
    public static function taxe(int $adultes, int $nbNuits): int
    {
        return 2000 * $adultes * min($nbNuits, 7);
    }

    /**
     * R12 : 30 % du net arrondi au millier superieur, sans depasser le net.
     * Arrivee dans moins de 7 jours : le net entier est exige.
     */
    public static function acompte(int $net, string $jour, string $arrivee): int
    {
        if (Dates::ecartJours($jour, $arrivee) < 7) {
            return $net;
        }
        return min($net, intdiv($net * 30 + 99999, 100000) * 1000);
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
