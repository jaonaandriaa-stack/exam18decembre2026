# Journal de bord individuel

**Nom et prénom :** ANDRIANARY Jaona
**Numéro étudiant :** ETU003959
**Binôme avec :** HASIMANANA Fitahiana (ETU004299)

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 1 | 18/12 11h00 | 1 | Initialisation du dépôt du projet de départ | `95aa9f6` | Page d'accueil servie avec `php -S` | `composer install` puis premier commit |
| 2 | 18/12 11h30 | 1 | Condition de chevauchement en SQL, deux comparaisons strictes | `6bc28bd` | Tableau à la main : 4 cas sur 4 | `<=` aurait refusé une arrivée le jour d'un départ |
| 3 | 18/12 12h10 | 1 | Route `POST /devis` et affichage des refus | `8dd1045` | 15 essais du niveau 1 | Ylang 14 → 16 janvier refusé, 16 → 18 janvier accepté |
| 4 | 18/12 12h45 | 1 | Documentation Q1/Q2 et relecture du niveau 1 | `3844abc` | Requêtes `curl` sur les bornes de fermeture | Étiquette `niveau-1` posée |
| 5 | 18/12 13h25 | 2 | Prix d'une nuit : saison, week-end, arrondi en entiers | `b13ebe2` | Vanille vendredi 5 février 2027 : 216 000 Ar | Aucun `float` dans les calculs d'argent |
| 6 | 18/12 14h05 | 2 | Taxe de séjour sur 7 nuits et acompte au millier supérieur | `ea219b0` | Exemples G (net entier exigé) et H | `min(7, nuits)` pour la taxe |
| 7 | 18/12 14h45 | 2 | Vérification A à H et correction du week-end | `66b5948` | B, F, G, H revenus aux valeurs de l'énoncé | `format('N') >= 5` comptait le dimanche |
| 8 | 18/12 15h20 | 3 | Table de décision et règles d'annulation R13/R14 | `b9f435e` | Rakoto annulé le 3 janvier : 136 800 / 200 / 0 | Seule la nuit d'arrivée décide des seuils doublés |
| 9 | 18/12 16h00 | 3 | Routes `POST /reserver` et `POST /annuler/@id` | `a922dab` | Double réservation refusée, annulation logique affichée | Le devis est recalculé côté serveur |
| 10 | 18/12 16h30 | Bonus | Recherche de la prochaine arrivée libre et déclencheur SQL | `6b52fe4` | Ylang à partir du 10 janvier : 16 janvier ; `INSERT` refusé avec CHEVAUCHEMENT | `BEGIN IMMEDIATE` reste nécessaire |

## Relectures croisées

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | `dd2e76f` | Vérifier que le paramètre « ignorer » n'exclut pas les fermetures | `8dd1045` |
| 2 | `f59bf66` | Tester le non-cumul sur l'exemple C avant d'assembler le devis | `66b5948` |
| 3 | `95db357` | Vérifier que la transaction est fermée même quand la disponibilité échoue | `a922dab` |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | `3844abc` |
| 2 | `niveau-2` | — (posée par Fitahiana) |
| 3 | `niveau-3` | `be4311a` |
