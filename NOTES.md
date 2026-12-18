# Notes du binôme

**Binôme :** Jaona ANDRIANARY (ETU003959) et Fitahiana HASIMANANA (ETU004299)
**Groupe / classe :** TP Flight PHP — Bungalows de Nosy Be

## Répartition du travail

| Niveau | Personne A — Jaona (ETU003959) | Personne B — Fitahiana (ETU004299) |
|---|---|---|
| 1 | Validation de la demande (R1, R3, R4), route `/devis`, tableau de chevauchement | Disponibilité (R2) : requête SQL, fermetures, réservation à ignorer |
| 2 | Saisons, prix des nuits, week-end, arrondis (R5, R6) | Séjour minimal, remises, taxe, acompte (R7 à R12) |
| 3 | Table de décision et annulation (R13, R14), routes | Réservation sûre (R9, R15), preuve de concurrence |

Au niveau 2, nous avons convenu ensemble des noms de méthodes avant de coder :
`Saison::de()`, `Tarif::prixNuit()`, `Tarif::detailNuits()`, `Tarif::minimumNuits()`,
`Tarif::remise()` et `Devis::calculer()`. Les montants restent des entiers partout.

## Architecture choisie

| Classe | Rôle |
|---|---|
| `Base` | Connexion SQLite fournie, base créée depuis `schema.sql` + `seed.sql` |
| `Dates` | Lecture stricte `AAAA-MM-JJ`, écart en jours, ajout, liste des nuits |
| `Demande` | Données du formulaire, validation R1/R3/R4, places occupées |
| `Disponibilite` | Un seul `SELECT COUNT(*)` avec paramètres liés pour les conflits (réservations + fermetures) |
| `Saison` | (à venir) Saison de chaque nuit, week-end, période de Noël |
| `Tarif` | (à venir) Prix des nuits, séjour minimal, remises, taxe, acompte |
| `Devis` | (à venir) Assemblage du devis et lignes affichées |
| `Reservation` / `Annulation` | (à venir) `BEGIN IMMEDIATE`, pénalités et remboursements |
| `Recherche` | (à venir) Prochaine arrivée libre (bonus A) |

Les routes de `public/index.php` restent courtes : elles lisent la requête, appellent
une classe de `src/`, puis transmettent le résultat à la vue.

## Question 1 — condition de chevauchement

Le tableau rempli à la main :

| Période 1 | Période 2 | Chevauchement ? |
|---|---|---|
| 10 → 14 janvier | 14 → 16 janvier | Non (une seule nuit en commun ? non : 14 janvier est le départ de la 1re) |
| 10 → 14 janvier | 13 → 15 janvier | Oui (nuit du 13) |
| 10 → 20 janvier | 12 → 13 janvier | Oui (nuits des 12 et 13) |
| 10 → 12 janvier | 10 → 12 janvier | Oui (nuits des 10 et 11) |

Condition unique, avec deux comparaisons :

```
arrivee1 < depart2  ET  depart1 > arrivee2
```

Sur une droite, deux segments `[arrivee, depart[` se touchent sans se chevaucher
quand la fin de l'un est exactement le début de l'autre : les comparaisons sont
donc strictes (`<` et `>`), jamais `<=` ou `>=`.

## Question 2 — arrivée le jour d'un départ

Une nuit est la date du soir ; le jour du départ n'est pas une nuit. Si Rakoto
part le 14 janvier après le petit-déjeuner, le bungalow est libre pour la nuit
du 14 et Rasoa peut arriver le 14 dans l'après-midi. Refuser cette arrivée
perdrait une nuit vendable et obligerait le client à dormir ailleurs alors que
le ménage a eu lieu dans la journée.

## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | R1 | `2027-02-30`, `2027-2-5` | Lecture stricte avec `Dates::lire()` : un seul refus, les autres règles ne sont pas évaluées | `php tests/verifier.php` et requête `curl` |
| 2 | R2 | Départ le 14, arrivée le 14 | Comparaisons strictes, pas de chevauchement | Ylang 16 → 18 janvier accepté |
| 3 | R2 | Fermeture du 1er au 8 mars | Mêmes bornes que les réservations : `debut < depart` et `fin > arrivee` | Vanille 2 → 4 mars refusé, 8 → 10 mars accepté |
| 4 | R3 | 2 adultes + 5 enfants | `ceil(2 + 5/2) = 5` places, refus sur Vanille (4 places) | Jeu d'essai du niveau 1 |
| 5 | R1 | Arrivée le jour même | Autorisée (`arrivee >= jour`) | Essai complémentaire avec `jour = 2027-02-10` |
| 6 | R2 | Réservation ANNULEE | Filtrée par `statut = 'CONFIRMEE'`, elle ne bloque plus | À vérifier au niveau 3 |

## Table de décision de l'annulation

À compléter au niveau 3.

## Réponses aux questions

1. Voir « Question 1 » ci-dessus.
2. Voir « Question 2 » ci-dessus.
3. En attente du niveau 2.
4. En attente du niveau 2.
5. En attente du niveau 3.
6. En attente du niveau 3.
7. En attente du niveau 3.

## Bogue le plus instructif

À compléter en fin de TP.
