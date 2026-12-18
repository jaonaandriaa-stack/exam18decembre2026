<?php
declare(strict_types=1);

/**
 * Jeux d'essai du TP, executer avec : php tests/verifier.php
 * La base de demonstration est recrenee au debut du script.
 */
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Demande;
use Bungalows\Disponibilite;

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

echo PHP_EOL . $total . ' essais, ' . $failures . ' echec(s).' . PHP_EOL;
exit($failures === 0 ? 0 : 1);
