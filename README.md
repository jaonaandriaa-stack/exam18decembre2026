# Bungalows de Nosy Be

Projet livré par le binôme **Jaona ANDRIANARY (ETU003959)** et **Fitahiana HASIMANANA (ETU004299)**.
Simulateur de réservation en PHP (Flight) et SQLite : validation des demandes,
disponibilité, devis complet, réservation sûre et annulations.

## Démarrage

```bash
composer install
php -S localhost:8000 -t public    # puis ouvrir http://localhost:8000
```

La base SQLite `data/bungalows.sqlite` est créée au premier appel à partir de
`schema.sql` et `seed.sql`. Pour repartir de zéro : supprimer ce fichier.

## Routes

| Route | Rôle |
|---|---|
| `GET /` | Page : formulaire, réservations, recherche du bonus A |
| `POST /devis` | Contrôles R1 à R4 et R7, disponibilité R2, devis R5/R6/R8 à R12 |
| `POST /reserver` | Contrôles refaits, `BEGIN IMMEDIATE`, insertion avec acompte versé |
| `POST /annuler/@id` | Annulation logique, pénalité, remboursement, reste dû |
| `POST /prochaine` | Bonus A : première arrivée libre |

## Vérifications

```bash
php tests/verifier.php   # 47 jeux d'essai du TP
php concurrence.php      # double réservation sans verrou, puis protection par BEGIN IMMEDIATE
```

Le déclencheur du bonus B est dans `bonus-declencheur.sql` (à exécuter sur la base
si l'on veut que SQLite refuse lui-même les chevauchements).

## Contenu

| Fichier | Rôle |
|---|---|
| `public/index.php` | Routes Flight, courtes |
| `app/views/accueil.php` | Page unique |
| `src/Base.php`, `src/Dates.php` | Fournis : connexion SQLite et outils de dates |
| `src/Demande.php`, `src/Disponibilite.php` | Niveau 1 |
| `src/Saison.php`, `src/Tarif.php`, `src/Devis.php` | Niveau 2 |
| `src/Reservation.php`, `src/Annulation.php` | Niveau 3 |
| `src/Recherche.php` | Bonus A |
| `NOTES.md` | Répartition, cas limites, table de décision, réponses aux questions |
| `journal/journal-ETU003959.md`, `journal/journal-ETU004299.md` | Journaux de bord individuels |
| `journal/journal-ia-ETU003959.md`, `journal/journal-ia-ETU004299.md` | Journaux d'usage de l'IA |
| `captures/` | Quatre captures d'écran (devis, refus, réservation, annulation) |
