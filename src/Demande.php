<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/**
 * Demande de sejour saisie dans le formulaire.
 *
 * Contient uniquement les donnees et les regles de validite R1, R3 et R4 :
 * la disponibilite (R2) et la tarification sont traitees ailleurs.
 */
final class Demande
{
    public function __construct(
        public readonly int $idBungalow,
        public readonly string $nomClient,
        public readonly string $email,
        public readonly string $arrivee,
        public readonly string $depart,
        public readonly int $adultes,
        public readonly int $enfants,
    ) {
    }

    /** Construit la demande a partir des champs POST (ou d'un tableau de test). */
    public static function depuisTableau(array $d): self
    {
        return new self(
            (int) ($d['id_bungalow'] ?? 0),
            trim((string) ($d['nom_client'] ?? '')),
            trim((string) ($d['email'] ?? '')),
            (string) ($d['arrivee'] ?? ''),
            (string) ($d['depart'] ?? ''),
            (int) ($d['adultes'] ?? 0),
            (int) ($d['enfants'] ?? 0),
        );
    }

    /** Liste des nuits : de l'arrivee incluse au depart exclu. */
    public function nuits(): array
    {
        if (Dates::lire($this->arrivee) === null || Dates::lire($this->depart) === null) {
            return [];
        }
        return Dates::nuits($this->arrivee, $this->depart);
    }

    public function nbNuits(): int
    {
        return count($this->nuits());
    }

    /** Deux enfants occupent une place : places = adultes + ceil(enfants / 2). */
    public function places(): int
    {
        return $this->adultes + intdiv($this->enfants + 1, 2);
    }

    /** Capacite du bungalow, ou null si le numero n'existe pas. */
    public function capacite(PDO $db): ?int
    {
        $st = $db->prepare('SELECT capacite FROM bungalow WHERE id = ?');
        $st->execute([$this->idBungalow]);
        $v = $st->fetchColumn();
        return $v === false ? null : (int) $v;
    }

    /** Prix de base du bungalow, ou null si le numero n'existe pas. */
    public function prixBase(PDO $db): ?int
    {
        $st = $db->prepare('SELECT prix_base FROM bungalow WHERE id = ?');
        $st->execute([$this->idBungalow]);
        $v = $st->fetchColumn();
        return $v === false ? null : (int) $v;
    }

    /**
     * Controles R1, R3 et R4.
     *
     * Une date mal ecrite (2027-02-30, 2027-2-5, ...) donne UN SEUL refus.
     * Les autres refus (duree, adulte, capacite, bungalow ...) s'affichent
     * ensemble lorsqu'ils se cumulent.
     *
     * @return string[] liste de refus, vide si la demande est valide
     */
    public function valider(PDO $db, string $jour): array
    {
        $datesInvalides = [];
        foreach (['Jour' => $jour, 'Arrivee' => $this->arrivee, 'Depart' => $this->depart] as $libelle => $texte) {
            if (Dates::lire($texte) === null) {
                $datesInvalides[] = $libelle . ' : ce n est pas une vraie date (format AAAA-MM-JJ).';
            }
        }
        if ($datesInvalides !== []) {
            return [$datesInvalides[0]];
        }

        $erreurs = [];
        $capacite = $this->capacite($db);

        if ($capacite === null) {
            $erreurs[] = 'Bungalow inexistant.';
        }
        if ($this->arrivee < $jour) {
            $erreurs[] = 'Arrivee dans le passe : ' . $this->arrivee . ' (jour simule : ' . $jour . ').';
        }
        if ($this->depart <= $this->arrivee) {
            $erreurs[] = 'Le depart doit etre strictement apres l arrivee.';
        } else {
            $nbNuits = $this->nbNuits();
            if ($nbNuits > 30) {
                $erreurs[] = 'Sejour trop long : ' . $nbNuits . ' nuits (30 nuits maximum).';
            }
        }
        if ($this->adultes < 1) {
            $erreurs[] = 'Au moins un adulte est necessaire.';
        }
        if ($this->enfants < 0) {
            $erreurs[] = 'Le nombre d enfants ne peut pas etre negatif.';
        }
        if ($capacite !== null && $this->adultes >= 1 && $this->enfants >= 0) {
            $places = $this->places();
            if ($places > $capacite) {
                $erreurs[] = 'Capacite depassee : ' . $places . ' places demandees pour ' . $capacite . ' places.';
            }
        }

        return $erreurs;
    }
}
