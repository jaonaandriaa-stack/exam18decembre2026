<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/**
 * Devis complet d'une demande deja validee : nuits, remise, net, taxe,
 * total et acompte (R5 a R12).
 */
final class Devis
{
    public function __construct(
        public readonly int $nbNuits,
        public readonly array $detail,
        public readonly int $sousTotal,
        public readonly string $typeRemise,
        public readonly int $pourcentageRemise,
        public readonly int $remise,
        public readonly int $net,
        public readonly int $taxe,
        public readonly int $total,
        public readonly int $acompte,
        public readonly int $nbSejoursTermines,
    ) {
    }

    public static function calculer(PDO $db, Demande $demande, string $jour): self
    {
        $nuits = $demande->nuits();
        $base = $demande->prixBase($db) ?? 0;
        $nbNuits = count($nuits);

        $detail = Tarif::detailNuits($base, $nuits);
        $sousTotal = Tarif::sousTotal($base, $nuits);

        $fidelite = Tarif::pourcentageFidelite($db, $demande->email, $jour, $nuits);
        $remiseChoisie = Tarif::remise($sousTotal, $nbNuits, $fidelite);

        $net = $sousTotal - $remiseChoisie['montant'];
        $taxe = Tarif::taxe($demande->adultes, $nbNuits);

        return new self(
            $nbNuits,
            $detail,
            $sousTotal,
            $remiseChoisie['type'],
            $remiseChoisie['pourcentage'],
            $remiseChoisie['montant'],
            $net,
            $taxe,
            $net + $taxe,
            Tarif::acompte($net, $jour, $demande->arrivee),
            Tarif::nbSejoursTermines($db, $demande->email, $jour),
        );
    }

    /** Paires libelle / valeur pour la vue. Les nombres non monetaires sont des textes. */
    public function lignes(): array
    {
        return [
            ['Nombre de nuits', (string) $this->nbNuits],
            ['Sous-total des nuits', $this->sousTotal],
            ['Remise', $this->typeRemise === 'aucune'
                ? 'aucune'
                : $this->typeRemise . ' ' . $this->pourcentageRemise . ' %'],
            ['Montant de la remise', $this->remise],
            ['Net (nuits apres remise)', $this->net],
            ['Taxe de sejour (sur place)', $this->taxe],
            ['Total', $this->total],
            ['Acompte a verser en ligne', $this->acompte],
            ['Sejours termines du client', (string) $this->nbSejoursTermines],
        ];
    }
}
