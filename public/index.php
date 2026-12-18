<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Annulation;
use Bungalows\Base;
use Bungalows\Demande;
use Bungalows\Devis;
use Bungalows\Disponibilite;
use Bungalows\Recherche;
use Bungalows\Reservation;
use Bungalows\Tarif;

Flight::set('flight.views.path', __DIR__ . '/../app/views');

/**
 * Affiche la page. Variables transmises a la vue (toutes facultatives) :
 *   saisie    : tableau des champs du formulaire, pour les reafficher
 *   resultat  : ['erreurs' => [textes], 'lignes' => [[libelle, valeur], ...],
 *                'detail' => [[nuit, prix], ...], 'reservable' => true|false]
 *   message   : ['type' => 'ok' | 'erreur', 'texte' => '...']
 */
function page(array $extra = []): void
{
    $db = Base::ouvrir();
    Flight::render('accueil', $extra + [
        'bungalows' => $db->query('SELECT * FROM bungalow ORDER BY id')->fetchAll(),
        'reservations' => $db->query('SELECT r.*, b.nom AS bungalow FROM reservation r JOIN bungalow b ON b.id = r.id_bungalow ORDER BY r.arrivee, r.id')->fetchAll(),
        'jour' => jourDuFormulaire(),
        'saisie' => [],
        'resultat' => null,
        'message' => null,
        'prochaine' => null,
    ]);
}

/** Champs du formulaire, reaffichables tels quels. */
function champs(): array
{
    $d = Flight::request()->data;
    return [
        'id_bungalow' => (int) $d->id_bungalow,
        'nom_client' => trim((string) $d->nom_client),
        'email' => trim((string) $d->email),
        'arrivee' => (string) $d->arrivee,
        'depart' => (string) $d->depart,
        'adultes' => (int) $d->adultes,
        'enfants' => (int) $d->enfants,
    ];
}

/** Date du jour du formulaire (simulation). Par defaut : la vraie date du jour. */
function jourDuFormulaire(): string
{
    $jour = (string) (Flight::request()->data->jour ?: Flight::request()->query->jour);
    return $jour !== '' ? $jour : date('Y-m-d');
}

Flight::route('GET /', fn () => page());

// Niveaux 1 et 2 : controles, disponibilite et devis.
Flight::route('POST /devis', function (): void {
    $jour = jourDuFormulaire();
    $donnees = champs();
    $demande = Demande::depuisTableau($donnees);
    $db = Base::ouvrir();

    // Niveau 1 : validite de la demande.
    $erreurs = $demande->valider($db, $jour);

    // Niveau 2 + R2 : controles supplementaires, uniquement si la demande est valide.
    if ($erreurs === []) {
        $court = Tarif::controleSejourMinimal($demande);
        if ($court !== null) {
            $erreurs[] = $court;
        }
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
        page([
            'saisie' => $donnees,
            'resultat' => [
                'erreurs' => $erreurs,
                'lignes' => [],
                'detail' => [],
                'reservable' => false,
            ],
        ]);
        return;
    }

    $devis = Devis::calculer($db, $demande, $jour);
    page([
        'saisie' => $donnees,
        'resultat' => [
            'erreurs' => [],
            'lignes' => $devis->lignes(),
            'detail' => $devis->detail,
            'reservable' => true,
        ],
    ]);
});

// Niveau 3 : reservation dans une transaction verrouillee.
Flight::route('POST /reserver', function (): void {
    $jour = jourDuFormulaire();
    $donnees = champs();
    $demande = Demande::depuisTableau($donnees);
    $db = Base::ouvrir();

    $erreurs = $demande->valider($db, $jour);
    if ($erreurs === []) {
        $court = Tarif::controleSejourMinimal($demande);
        if ($court !== null) {
            $erreurs[] = $court;
        }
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

    $ar = fn (int $n): string => number_format($n, 0, ',', ' ') . ' Ar';

    if ($erreurs !== []) {
        page([
            'saisie' => $donnees,
            'message' => ['type' => 'erreur', 'texte' => implode(' ', $erreurs)],
            'resultat' => [
                'erreurs' => $erreurs,
                'lignes' => [],
                'detail' => [],
                'reservable' => false,
            ],
        ]);
        return;
    }

    $devis = Devis::calculer($db, $demande, $jour);
    try {
        $resultat = Reservation::enregistrer($db, $demande, $devis, $jour);
    } catch (\Throwable $e) {
        page([
            'saisie' => $donnees,
            'message' => ['type' => 'erreur', 'texte' => 'Reservation impossible : ' . $e->getMessage()],
        ]);
        return;
    }

    if (!$resultat['ok']) {
        page([
            'saisie' => $donnees,
            'message' => ['type' => 'erreur', 'texte' => implode(' ', $resultat['erreurs'])],
            'resultat' => [
                'erreurs' => $resultat['erreurs'],
                'lignes' => [],
                'detail' => [],
                'reservable' => false,
            ],
        ]);
        return;
    }

    page([
        'saisie' => $donnees,
        'message' => [
            'type' => 'ok',
            'texte' => sprintf(
                'Reservation n°%d enregistree : net %s, taxe %s (a payer sur place), acompte verse %s.',
                $resultat['id'],
                $ar($devis->net),
                $ar($devis->taxe),
                $ar($devis->acompte),
            ),
        ],
    ]);
});

// Niveau 3 : annulation logique avec penalite.
Flight::route('POST /annuler/@id', function (string $id): void {
    $db = Base::ouvrir();
    $resultat = Annulation::annuler($db, (int) $id, jourDuFormulaire());
    page(['message' => ['type' => $resultat['type'], 'texte' => $resultat['texte']]]);
});

// Bonus A : prochaine arrivee libre pour un nombre de nuits donne.
Flight::route('POST /prochaine', function (): void {
    $jour = jourDuFormulaire();
    $d = Flight::request()->data;
    $idBungalow = (int) $d->id_bungalow;
    $nuits = (int) $d->nuits;
    $depuis = (string) ($d->depuis ?: $jour);
    $db = Base::ouvrir();

    $date = Recherche::prochaineArrivee($db, $idBungalow, $nuits, $depuis, $jour);
    page([
        'prochaine' => [
            'id_bungalow' => $idBungalow,
            'nuits' => $nuits,
            'depuis' => $depuis,
            'date' => $date,
        ],
    ]);
});

Flight::start();
