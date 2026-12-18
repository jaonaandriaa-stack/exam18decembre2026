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
| `Saison` | Saison de chaque nuit (100/120/150), vendredi et samedi, période de Noël |
| `Tarif` | Prix des nuits, séjour minimal, remises, taxe, acompte |
| `Devis` | Assemblage du devis et lignes affichées |
| `Reservation` | `BEGIN IMMEDIATE`, revalidations sous verrou et insertion |
| `Annulation` | Pénalités, remboursement, reste dû, suppression logique |
| `Recherche` | Prochaine arrivée libre sur un horizon d'un an (bonus A) |

Routes : `GET /`, `POST /devis`, `POST /reserver`, `POST /annuler/@id`, `POST /prochaine`.
Le script `tests/verifier.php` rejoue les 47 jeux d'essai du TP ; `concurrence.php`
montre la double réservation sans verrou et son refus avec `BEGIN IMMEDIATE`.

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
| 7 | R6 | Dimanche 14 février | Uniquement vendredi et samedi : `format('N') === 5 ou 6` (bug corrigé avec `>= 5`) | Exemples B, F, G, H |
| 8 | R9 | Faly : 5 séjours terminés mais séjour en haute saison | Remise de fidélité « non applicable », pas seulement « écartée » | Exemple E |
| 9 | R10 | 7 nuits + 5 séjours terminés | 10 % > 8 %, remise de longue durée retenue, sans cumul | Exemple C |
| 10 | R12 | Arrivée le 1er mars, jour simulé 26 février | Écart de 3 jours < 7 : net entier exigé | Exemple G |

## Relectures croisées

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | `6bc28bd` | Manquaient les fermetures et le paramètre « ignorer » | `dd2e76f` |
| 2 | `b13ebe2` | `format('N') >= 5` comptait le dimanche comme nuit de week-end | `66b5948` |
| 3 | `95db357` | Vérifier que la transaction est fermée aussi quand la disponibilité échoue | `be4311a` |

## Table de décision de l'annulation

Seule la nuit d'arrivée décide de la colonne à utiliser (R14).

| Jours avant l'arrivée | Hors haute saison | Haute saison (seuils doublés) |
|---|---|---|
| 14 ou plus (28 ou plus) | 0 % | 0 % |
| 7 à 13 (14 à 27) | 30 % | 30 % |
| 2 à 6 (4 à 13) | 70 % | 70 % |
| 0 ou 1, ou arrivée dépassée (0 à 3) | 100 % | 100 % |

Implémentation : `Annulation::pourcentage(int $jours, bool $haute)`, avec des
comparaisons `>=` du palier le plus haut vers le plus bas. La pénalité est
arrondie à l'ariary le plus proche avec `Tarif::arrondiPourcentage()`.
`remboursement = max(0, versé − pénalité)` et `reste dû = max(0, pénalité − versé)`.

## Réponses aux questions

1. Voir « Question 1 » ci-dessus.
2. Voir « Question 2 » ci-dessus.
3. **Non cumulable** (R10) : la remise existe bien mais on ne garde que la plus forte. Dans l'exemple C, Faly a 5 séjours terminés donc 8 % de fidélité, mais le séjour fait 7 nuits donc 10 % de longue durée : on garde 10 %, les 8 % sont écartés. **Non applicable** (R9) : la règle ne s'active même pas. Dans l'exemple E, une nuit est de haute saison, donc le pourcentage de fidélité vaut 0 avant même la comparaison : il n'y a rien à écarter.
4. La taxe est de 2 000 Ar par adulte et par nuit, mais seulement sur les 7 premières nuits (R11). Pour 14 nuits et 2 adultes : `2 000 × 2 × min(14, 7) = 28 000 Ar`, pas `56 000 Ar`.
5. Les deux annulations ont lieu 13 jours avant l'arrivée. Hors haute saison, 13 jours tombe dans le palier « 7 à 13 » donc pénalité 30 %. Mais l'arrivée du 15 juillet 2027 est de haute saison (la borne du 15 juillet est incluse), donc R14 double les seuils : le palier 30 % devient « 14 à 27 jours », et le palier 70 % devient « 4 à 13 jours ». Treize jours tombe alors dans 4–13, donc 70 %. Seule la nuit d'arrivée compte, pas tout le séjour.
6. `DELETE` détruirait l'historique. Deux informations perdues : le montant versé (et donc la preuve du remboursement dû au client) et le calcul de fidélité (R9), car les séjours terminés `CONFIRMEE` donnent droit à une remise. On perdrait aussi la pénalité, la date d'annulation et la preuve qu'un litige a existé. La suppression logique garde la ligne, passe le statut à `ANNULEE` et libère le bungalow sans effacer les faits.
7. **Séquence sans verrou** (double réservation) :
   - Client A lit « pas de conflit » pour Vanille 10 → 13 mai.
   - Client B lit « pas de conflit » pour le même séjour (A n'a pas encore écrit).
   - Client A insère sa réservation.
   - Client B insère la sienne : les deux dorment dans le même bungalow.
   Avec `BEGIN IMMEDIATE`, A prend le verrou d'écriture avant de lire. B essaie aussi d'ouvrir `BEGIN IMMEDIATE` mais SQLite le bloque (`database is locked`) tant que A n'a pas fait `COMMIT` ou `ROLLBACK`. Quand B peut enfin lire, l'insertion de A est visible et la requête de disponibilité trouve un conflit : B est refusé. L'ordre devient « lire → décider → écrire » atomique.

## Question bonus (déclencheur)

Le déclencheur ne rend pas `BEGIN IMMEDIATE` inutile. Il protège la base contre un `INSERT` écrit à la main ou par un autre programme (défense en profondeur), mais il ne remplace pas le raisonnement de l'application : sans transaction verrouillée tôt, deux clients peuvent encore lire « libre » en même temps, puis l'un des deux échoue au moment de l'insertion avec une erreur SQL au lieu d'un refus propre affiché à l'utilisateur. `BEGIN IMMEDIATE` évite la course côté application ; le déclencheur reste le filet de sécurité.

## Bogue le plus instructif

Le sous-total de l'exemple B (8 → 15 février) valait 1 368 000 Ar au lieu de 1 332 000 Ar. La cause : `Saison::estWeekEnd()` utilisait `format('N') >= 5`, ce qui incluait le dimanche (7). Or seules les nuits du vendredi (5) et du samedi (6) sont majorées. Deux nuits supplémentaires étaient donc comptées à 216 000 Ar au lieu de 180 000 Ar. Correction : tester explicitement `5 ou 6`, puis relancer `php tests/verifier.php` : les exemples B, F, G et H sont revenus aux valeurs de l'énoncé. Le jeu d'essai écrit à la main avant le codage a permis de repérer l'écart.
