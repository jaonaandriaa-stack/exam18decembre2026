# Journal d'usage de l'IA individuel

**Nom et prénom :** HASIMANANA Fitahiana
**Numéro étudiant :** ETU004299
**Binôme avec :** ANDRIANARY Jaona (ETU003959)

## Règle

L'usage d'un assistant IA est autorisé à condition d'être déclaré. Je reste responsable du code livré et je dois pouvoir l'expliquer en séance.

## Journal

| N° | Heure | Outil et modèle | Demande (résumé en une phrase) | Réponse : gardée, modifiée ou rejetée | Vos modifications | Vérification faite (jeu d'essai, relecture) | Hash du commit |
|---|---|---|---|---|---|---|---|
| 1 | 11h10 | OpenCode, Big Pickle | Contrôler les dates et compter les places occupées par les enfants | Modifiée | J'ai gardé `Dates::lire()` et remplacé l'arrondi par `intdiv(enfants + 1, 2)` | `2027-02-30` refusé seul, Vanille 2/5 refusé, 2/4 accepté | `b176fe4` |
| 2 | 11h45 | OpenCode, Big Pickle | Écrire la requête de disponibilité avec fermetures et réservation à ignorer | Modifiée | Ajout du filtre `statut = 'CONFIRMEE'` et de paramètres liés distincts | Vanille 2 → 4 mars refusé, 8 → 10 mars accepté, test avec `ignorer` | `dd2e76f` |
| 3 | 13h40 | OpenCode, Big Pickle | Vérifier le non-cumul des remises et la fidélité en haute saison | Gardée | Aucune, j'ai seulement ajouté les commentaires R9 et R10 dans le code | Exemples C, D, D2 et E | `f59bf66` |
| 4 | 15h35 | OpenCode, Big Pickle | Différence entre `BEGIN` et `BEGIN IMMEDIATE` en SQLite | Modifiée | L'assistant ouvrait la transaction après la lecture : déplacée avant, avec `ROLLBACK` dans le `catch` | `concurrence.php` : 2 lignes sans verrou, 1 ligne avec verrou | `95db357` |
| 5 | 16h10 | OpenCode, Big Pickle | Choisir les cas de test d'annulation en haute saison | Modifiée | Un cas proposé donnait 30 % à 13 jours avant l'arrivée ; corrigé en 70 % avec la table de décision | Annulations des 13 et 28 juillet, 6 et 7 août 2027 | `be4311a` |

## Bilan personnel

1. L'IA a placé `BEGIN` après la vérification de disponibilité : la fenêtre de course restait ouverte. Je l'ai déplacé avant toute lecture et j'ai vérifié avec deux connexions.
2. J'ai compris pourquoi `TRIM` et `UPPER` sur le courriel sont nécessaires pour identifier un client (R9).
3. Je sais expliquer R10 sans l'IA : une seule remise, la plus forte, et la longue durée gagne en cas d'égalité.
4. J'ai compris que la date du jour doit rester un paramètre : sinon aucun jeu d'essai n'est reproductible.

## Déclaration

- [x] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
- [x] Je peux expliquer l'ensemble du code livré.
