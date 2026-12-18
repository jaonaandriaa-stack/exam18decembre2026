<?php
declare(strict_types=1);

/**
 * Jeux d'essai du TP, executer avec : php tests/verifier.php
 * La base de demonstration est recrenee au debut du script.
 */
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Annulation;
use Bungalows\Base;
use Bungalows\Demande;
use Bungalows\Devis;
use Bungalows\Disponibilite;
use Bungalows\Reservation;
use Bungalows\Tarif;

$failures = 0;
$total = 0;

function dbNeuf(): PDO
{
    $chemin = __DIR__ . '/../data/bungalows.sqlite';
    if (file_exists($chemin)) {
        unlink($chemin);
    }
    return Base::ouvrir();
}

function essai(string $titre, bool $reussi): void
{
    global $failures, $total;
    $total++;
    if (!$reussi) {
        $failures++;
    }
    echo ($reussi ? '  OK   ' : '  ECHEC') . '  ' . $titre . PHP_EOL;
}

function contient(array $messages, string $motif): bool
{
    foreach ($messages as $message) {
        if (str_contains($message, $motif)) {
            return true;
        }
    }
    return false;
}

/** Refus du niveau 1 : validation + disponibilite. */
function refusNiveau1(PDO $db, array $champs, string $jour): array
{
    $d = Demande::depuisTableau($champs);
    $erreurs = $d->valider($db, $jour);
    if ($erreurs === []) {
        $conflits = Disponibilite::conflits(
            $db,
            $d->idBungalow,
            $d->arrivee,
            $d->depart
        );
        if ($conflits > 0) {
            $erreurs[] = 'Bungalow indisponible (' . $conflits . ' conflit(s)).';
        }
    }
    return $erreurs;
}

function d(int $bung, string $arrivee, string $depart, int $adultes = 2, int $enfants = 0): array
{
    return [
        'id_bungalow' => $bung,
        'nom_client' => 'Client test',
        'email' => 'test@exemple.mg',
        'arrivee' => $arrivee,
        'depart' => $depart,
        'adultes' => $adultes,
        'enfants' => $enfants,
    ];
}

echo '=== Niveau 1 : disponibilite et validation ===' . PHP_EOL;
$db = dbNeuf();
$jour = '2026-12-18';

$cas = [
    ['Ylang 2/1 enfant : capacite', d(1, '2027-02-10', '2027-02-13', 2, 1), 'Capacite depassee'],
    ['Vanille 2/4 enfants : accepte', d(2, '2027-02-10', '2027-02-13', 2, 4), null],
    ['Vanille 2/5 enfants : capacite', d(2, '2027-02-10', '2027-02-13', 2, 5), 'Capacite depassee'],
    ['Vanille 0 adulte : refus', d(2, '2027-02-10', '2027-02-13', 0, 1), 'Au moins un adulte'],
    ['Vanille 30 fevrier : date invalide', d(2, '2027-02-30', '2027-03-04'), 'date'],
    ['Vanille depart = arrivee', d(2, '2027-02-10', '2027-02-10'), 'strictement'],
    ['Vanille 31 nuits', d(2, '2027-02-10', '2027-03-13'), '30 nuits maximum'],
    ['Ylang arrivee dans le passe', d(1, '2026-12-10', '2026-12-12'), 'passe'],
    ['Ylang 14 -> 16 janvier : occupe', d(1, '2027-01-14', '2027-01-16'), 'indisponible'],
    ['Ylang 13 -> 15 janvier : une nuit commune', d(1, '2027-01-13', '2027-01-15'), 'indisponible'],
    ['Ylang 12 -> 16 janvier : occupe', d(1, '2027-01-12', '2027-01-16'), 'indisponible'],
    ['Ylang 16 -> 18 janvier : arrivee au depart', d(1, '2027-01-16', '2027-01-18'), null],
    ['Vanille 2 -> 4 mars : fermeture', d(2, '2027-03-02', '2027-03-04'), 'indisponible'],
    ['Vanille 27 fevrier -> 1 mars : depart a la fermeture', d(2, '2027-02-27', '2027-03-01'), null],
    ['Vanille 8 -> 10 mars : arrivee a la reouverture', d(2, '2027-03-08', '2027-03-10'), null],
];

foreach ($cas as [$titre, $champs, $motif]) {
    $erreurs = refusNiveau1($db, $champs, $jour);
    if ($motif === null) {
        essai($titre, $erreurs === []);
    } elseif ($motif === 'date') {
        essai($titre, count($erreurs) === 1 && contient($erreurs, 'date'));
    } else {
        essai($titre, contient($erreurs, $motif));
    }
}

echo PHP_EOL . '=== Niveau 2 : tarification ===' . PHP_EOL;

function avecEmail(array $champs, string $email): array
{
    $champs['email'] = $email;
    return $champs;
}

function verifierDevis(
    string $titre,
    array $champs,
    string $jour,
    int $nuits,
    int $sousTotal,
    string $typeRemise,
    int $remise,
    int $net,
    int $taxe,
    int $acompte,
): void {
    $db = Base::ouvrir();
    $devis = Devis::calculer($db, Demande::depuisTableau($champs), $jour);
    $reussi = $devis->nbNuits === $nuits
        && $devis->sousTotal === $sousTotal
        && $devis->typeRemise === $typeRemise
        && $devis->remise === $remise
        && $devis->net === $net
        && $devis->taxe === $taxe
        && $devis->acompte === $acompte;
    essai($titre . ' (' . $devis->sousTotal . ' / ' . $devis->net . ' / ' . $devis->acompte . ')', $reussi);
}

$inconnu = 'inconnu@exemple.mg';
essai('Prix jeudi 4 fevrier 2027', Tarif::prixNuit(180000, '2027-02-04') === 180000);
essai('Prix vendredi 5 fevrier 2027', Tarif::prixNuit(180000, '2027-02-05') === 216000);
essai('Prix vendredi 16 juillet 2027', Tarif::prixNuit(180000, '2027-07-16') === 324000);

verifierDevis('A Vanille 4 -> 7 fevrier', avecEmail(d(2, '2027-02-04', '2027-02-07'), $inconnu), '2026-12-18', 3, 612000, 'aucune', 0, 612000, 12000, 184000);
verifierDevis('B Vanille 8 -> 15 fevrier', avecEmail(d(2, '2027-02-08', '2027-02-15'), $inconnu), '2026-12-18', 7, 1332000, 'longue duree', 133200, 1198800, 28000, 360000);
verifierDevis('C idem B avec faly', avecEmail(d(2, '2027-02-08', '2027-02-15', 2, 0), 'faly@exemple.mg'), '2026-12-18', 7, 1332000, 'longue duree', 133200, 1198800, 28000, 360000);
verifierDevis('D Vanille 8 -> 13 fevrier faly 3/1', avecEmail(d(2, '2027-02-08', '2027-02-13', 3, 1), 'faly@exemple.mg'), '2026-12-18', 5, 936000, 'fidelite', 74880, 861120, 30000, 259000);
verifierDevis('D2 idem avec rakoto', avecEmail(d(2, '2027-02-08', '2027-02-13'), 'rakoto@exemple.mg'), '2026-12-18', 5, 936000, 'fidelite', 46800, 889200, 20000, 267000);
verifierDevis('E Vanille 13 -> 18 juillet faly', avecEmail(d(2, '2027-07-13', '2027-07-18'), 'faly@exemple.mg'), '2026-12-18', 5, 1350000, 'aucune', 0, 1350000, 20000, 405000);
verifierDevis('F Baobab 1 -> 15 mars', avecEmail(d(3, '2027-03-01', '2027-03-15'), $inconnu), '2026-12-18', 14, 3700000, 'longue duree', 555000, 3145000, 28000, 944000);
verifierDevis('G Baobab 1 -> 11 mars, jour 26/02', avecEmail(d(3, '2027-03-01', '2027-03-11'), $inconnu), '2027-02-26', 10, 2600000, 'longue duree', 260000, 2340000, 28000, 2340000);
verifierDevis('H Vanille 28/12 -> 03/01, 2 adultes 2 enfants', avecEmail(d(2, '2027-12-28', '2028-01-03', 2, 2), $inconnu), '2026-12-18', 6, 1728000, 'aucune', 0, 1728000, 24000, 519000);

essai('Sejour minimal 24 -> 27 decembre : 5 nuits', str_contains(
    (string) Tarif::controleSejourMinimal(Demande::depuisTableau(d(2, '2027-12-24', '2027-12-27'))), '5 nuits minimum'));
essai('Sejour minimal 14 -> 16 juillet : 3 nuits', str_contains(
    (string) Tarif::controleSejourMinimal(Demande::depuisTableau(d(2, '2027-07-14', '2027-07-16'))), '3 nuits minimum'));
essai('Sejour minimal 20 -> 23 decembre : accepte', Tarif::controleSejourMinimal(
    Demande::depuisTableau(d(2, '2027-12-20', '2027-12-23'))) === null);

echo PHP_EOL . '=== Niveau 3 : annulation et reservation suree ===' . PHP_EOL;

function verifierAnnulation(
    string $titre,
    int $id,
    string $jour,
    int $penalite,
    int $remboursement,
    ?PDO $db = null,
): void {
    $db ??= dbNeuf();
    Annulation::annuler($db, $id, $jour);
    $ligne = $db->query('SELECT * FROM reservation WHERE id = ' . $id)->fetch();
    essai(
        $titre . ' (penalite ' . $ligne['penalite'] . ', remb. ' . $ligne['remboursement'] . ')',
        $ligne['statut'] === 'ANNULEE'
            && (int) $ligne['penalite'] === $penalite
            && (int) $ligne['remboursement'] === $remboursement
            && $ligne['annulee_le'] === $jour
    );
}

function reservationHaute(): array
{
    $db = dbNeuf();
    $demande = Demande::depuisTableau(avecEmail(d(2, '2027-08-10', '2027-08-15'), 'inconnu@exemple.mg'));
    $devis = Devis::calculer($db, $demande, '2026-12-18');
    $resultat = Reservation::enregistrer($db, $demande, $devis, '2026-12-18');
    return [$db, (int) $resultat['id'], $devis];
}

verifierAnnulation('Rakoto annulee le 27/12 : 0 %', 3, '2026-12-27', 0, 137000);
verifierAnnulation('Rakoto annulee le 03/01 : 30 %', 3, '2027-01-03', 136800, 200);
verifierAnnulation('Rakoto annulee le 05/01 : 70 %', 3, '2027-01-05', 319200, 0);

[$dbHaute, $idHaute, $devisHaute] = reservationHaute();
essai('Reservation haute saison net/taxe/acompte', $devisHaute->net === 1458000 && $devisHaute->taxe === 20000 && $devisHaute->acompte === 438000);
unset($dbHaute);

foreach ([
    ['13/07/2027 : 28 jours', '2027-07-13', 0, 438000],
    ['28/07/2027 : 13 jours', '2027-07-28', 1020600, 0],
    ['06/08/2027 : 4 jours', '2027-08-06', 1020600, 0],
    ['07/08/2027 : 3 jours', '2027-08-07', 1458000, 0],
] as [$titre, $jour, $penalite, $remboursement]) {
    [$dbHaute, $id] = reservationHaute();
    verifierAnnulation('Haute saison ' . $titre, $id, $jour, $penalite, $remboursement, $dbHaute);
}

$db = dbNeuf();
$refus = Annulation::annuler($db, 9999, '2026-12-27');
essai('Reservation inconnue refusee', !$refus['ok']);
Annulation::annuler($db, 3, '2026-12-27');
$refus = Annulation::annuler($db, 3, '2026-12-27');
essai('Deuxieme annulation refusee', !$refus['ok'] && str_contains($refus['texte'], 'deja annulee'));
$refus = Annulation::annuler($db, 6, '2026-09-11');
essai('Annulation au depart refusee', !$refus['ok']);

// Une reservation annulee ne bloque plus le bungalow.
$db = dbNeuf();
$demande = Demande::depuisTableau(avecEmail(d(1, '2027-01-14', '2027-01-16'), 'test@exemple.mg'));
$devis = Devis::calculer($db, $demande, '2026-12-18');
$resultat = Reservation::enregistrer($db, $demande, $devis, '2026-12-18');
essai('Creation refusee sur sejour occupe', !$resultat['ok']);
Annulation::annuler($db, 4, '2026-12-27');
$resultat = Reservation::enregistrer($db, $demande, $devis, '2026-12-18');
essai('Creation acceptee apres annulation', $resultat['ok']);
$resultat = Reservation::enregistrer($db, $demande, $devis, '2026-12-18');
essai('Double reservation refusee', !$resultat['ok']);

// Les sejours termines annules ne comptent pas dans la fidelite.
$db = dbNeuf();
essai('Rakoto a 2 sejours termines', Tarif::nbSejoursTermines($db, 'rakoto@exemple.mg', '2026-12-18') === 2);
$db->exec("UPDATE reservation SET statut = 'ANNULEE' WHERE id = 1");
essai('Un sejour annule ne compte plus', Tarif::nbSejoursTermines($db, 'rakoto@exemple.mg', '2026-12-18') === 1);
$demandeFuture = Demande::depuisTableau(avecEmail(d(1, '2027-06-10', '2027-06-13'), 'rakoto@exemple.mg'));
Reservation::enregistrer($db, $demandeFuture, Devis::calculer($db, $demandeFuture, '2026-12-18'), '2026-12-18');
essai('Un sejour futur ne compte pas', Tarif::nbSejoursTermines($db, 'rakoto@exemple.mg', '2026-12-18') === 1);

echo PHP_EOL . $total . ' essais, ' . $failures . ' echec(s).' . PHP_EOL;
exit($failures === 0 ? 0 : 1);
