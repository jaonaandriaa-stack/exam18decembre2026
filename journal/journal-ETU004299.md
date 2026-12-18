# Journal de bord individuel

**Nom et prénom :** HASIMANANA Fitahiana
**Numéro étudiant :** ETU004299
**Binôme avec :** ANDRIANARY Jaona (ETU003959)

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 1 | 18/12 11h15 | 1 | Validation de la demande : dates, adulte, capacité (R1, R3, R4) | `b176fe4` | Vanille 2 adultes / 5 enfants refusé | `Dates::lire()` séparé des règles métier |
| 2 | 18/12 11h50 | 1 | Fermetures dans la disponibilité et réservation à ignorer | `dd2e76f` | Vanille 8 → 10 mars accepté, 2 → 4 mars refusé | Une seule requête `COUNT(*)`, paramètres liés |
| 3 | 18/12 12h30 | 1 | Automatisation du jeu d'essai du niveau 1 | `1933d14` | 15 essais, 0 échec | `tests/verifier.php` |
| 4 | 18/12 13h05 | 2 | Saisons de chaque nuit et séjour minimal R7 | `7ecd596` | 24 → 27 décembre 2027 : refus (5 nuits) | 24/12–01/01 inclus plus fort que haute saison |
| 5 | 18/12 13h45 | 2 | Remises de durée et de fidélité, non cumulables | `f59bf66` | Exemples C (10 % battent 8 %) et E (fidélité non applicable) | Égalité → longue durée |
| 6 | 18/12 14h25 | 2 | Assemblage du devis et détail nuit par nuit | `39fe97a` | Exemple A : 612 000 / 12 000 / 184 000 Ar | Les nombres non monétaires sont affichés comme textes |
| 7 | 18/12 15h00 | 2 | Relecture du niveau 2 et réponses aux questions 3 et 4 | `c117852` | Exemples C et E relus ensemble | Étiquette `niveau-2` posée |
| 8 | 18/12 15h40 | 3 | Réservation sûre avec `BEGIN IMMEDIATE` | `95db357` | Deux réservations de suite : la seconde est refusée | `ROLLBACK` dans le `catch`, `COMMIT` en fin de réussite |
| 9 | 18/12 16h15 | 3 | Preuve de concurrence et vérification du niveau 3 | `be4311a` | Sans verrou : 2 lignes ; avec verrou : 1 ligne ; 47 essais | `concurrence.php` avec deux connexions |

## Relectures croisées

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | `6bc28bd` | La première version ne comptait pas les fermetures | `dd2e76f` |
| 2 | `b13ebe2` | Le dimanche était majoré comme le vendredi et le samedi | `66b5948` |
| 3 | `a922dab` | Recalculer le devis dans la route plutôt que de faire confiance aux champs cachés | `be4311a` |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | — (posée par Jaona) |
| 2 | `niveau-2` | `c117852` |
| 3 | `niveau-3` | — (posée par Jaona) |
