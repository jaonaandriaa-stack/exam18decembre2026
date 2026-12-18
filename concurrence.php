<?php
declare(strict_types=1);

/**
 * Preuve de concurrence : php concurrence.php
 *
 * (a) verification puis insertion SANS verrou : deux clients passent.
 * (b) BEGIN IMMEDIATE : le second client est refuse pendant que le premier
 *     tient le verrou, puis refuse pour chevauchement apres son commit.
 */
require __DIR__ . '/vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Demande;
use Bungalows\Devis;
use Bungalows\Disponibilite;
use Bungalows\Reservation;

$chemin = __DIR__ . '/data/concurrence.sqlite';

function baseConcurrence(string $chemin): PDO
{
    if (file_exists($chemin)) {
        unlink($chemin);
    }
    $db = new PDO('sqlite:' . $chemin);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $db->exec('PRAGMA foreign_keys = ON');
    $db->exec(file_get_contents(__DIR__ . '/schema.sql'));
    $db->exec(file_get_contents(__DIR__ . '/seed.sql'));
    return $db;
}

function insertionDirecte(PDO $db, string $nom): void
{
    $st = $db->prepare(
        "INSERT INTO reservation
            (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants,
             statut, net, taxe, verse, cree_le)
         VALUES
            (2, :nom, 'client@exemple.mg', '2027-05-10', '2027-05-13',
             2, 0, 'CONFIRMEE', 540000, 12000, 162000, '2026-12-18')"
    );
    $st->execute([':nom' => $nom]);
}

function nombreReservations(PDO $db): int
{
    return (int) $db->query(
        "SELECT COUNT(*) FROM reservation
          WHERE id_bungalow = 2 AND arrivee = '2027-05-10' AND statut = 'CONFIRMEE'"
    )->fetchColumn();
}

$demande = Demande::depuisTableau([
    'id_bungalow' => 2,
    'nom_client' => 'Second client',
    'email' => 'second@exemple.mg',
    'arrivee' => '2027-05-10',
    'depart' => '2027-05-13',
    'adultes' => 2,
    'enfants' => 0,
]);
$jour = '2026-12-18';

echo "(a) SANS verrou : deux connexions verifient puis insertent\n";
$a = baseConcurrence($chemin);
$b = new PDO('sqlite:' . $chemin);
$b->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$libreA = Disponibilite::estLibre($a, 2, '2027-05-10', '2027-05-13');
$libreB = Disponibilite::estLibre($b, 2, '2027-05-10', '2027-05-13');
echo '  Client A voit libre : ' . ($libreA ? 'oui' : 'non') . PHP_EOL;
echo '  Client B voit libre : ' . ($libreB ? 'oui' : 'non') . PHP_EOL;
insertionDirecte($a, 'Premier client');
insertionDirecte($b, 'Second client');
echo '  Reservations enregistrees : ' . nombreReservations($a) . ' (double reservation !)' . PHP_EOL;

echo PHP_EOL . "(b) AVEC BEGIN IMMEDIATE : la seconde demande est bloquee\n";
$a = baseConcurrence($chemin);
$b = new PDO('sqlite:' . $chemin);
$b->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$b->exec('PRAGMA busy_timeout = 400'); // on ne veut pas attendre indefiniment

$a->exec('BEGIN IMMEDIATE');
echo '  A prend le verrou d ecriture et verifie : '
    . (Disponibilite::estLibre($a, 2, '2027-05-10', '2027-05-13') ? 'libre' : 'occupe') . PHP_EOL;
insertionDirecte($a, 'Premier client');
echo '  A a insere mais n a pas encore COMMIT' . PHP_EOL;

$devis = Devis::calculer($b, $demande, $jour);
try {
    Reservation::enregistrer($b, $demande, $devis, $jour);
    echo '  B a pourtant ete accepte : PROBLEME' . PHP_EOL;
} catch (PDOException $e) {
    echo '  B est refusee tant que A tient le verrou : ' . $e->getMessage() . PHP_EOL;
}

$a->exec('COMMIT');
echo '  A fait COMMIT' . PHP_EOL;

$devis = Devis::calculer($b, $demande, $jour);
$resultat = Reservation::enregistrer($b, $demande, $devis, $jour);
echo '  B reessaie apres COMMIT : '
    . ($resultat['ok'] ? 'acceptee (PROBLEME)' : implode(' ', $resultat['erreurs'])) . PHP_EOL;
echo '  Reservations enregistrees : ' . nombreReservations($b) . ' (une seule)' . PHP_EOL;

if (file_exists($chemin)) {
    unlink($chemin);
}
