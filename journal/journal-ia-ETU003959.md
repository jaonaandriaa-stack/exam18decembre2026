# Journal d'usage de l'IA individuel

**Nom et prénom :** ANDRIANARY Jaona
**Numéro étudiant :** ETU003959
**Binôme avec :** HASIMANANA Fitahiana (ETU004299)

## Règle

L'usage d'un assistant IA est autorisé à condition d'être déclaré. Je reste responsable du code livré et je dois pouvoir l'expliquer en séance.

## Journal

| N° | Heure | Outil et modèle | Demande (résumé en une phrase) | Réponse : gardée, modifiée ou rejetée | Vos modifications | Vérification faite (jeu d'essai, relecture) | Hash du commit |
|---|---|---|---|---|---|---|---|
| 1 | 11h25 | OpenCode, Big Pickle | Vérifier la condition de chevauchement avec des bornes ouvertes | Gardée | Aucune, j'ai gardé les comparaisons strictes `<` et `>` | Tableau papier 4 cas sur 4, essai Ylang 16 → 18 janvier | `6bc28bd` |
| 2 | 13h20 | OpenCode, Big Pickle | Calculer le prix d'une nuit sans nombre à virgule | Modifiée | L'assistant écrivait `round(...)` : remplacé par `intdiv(base * saison * weekEnd + 5000, 10000)` | Vanille jeudi 4 février 180 000, vendredi 5 février 216 000, 16 juillet 324 000 | `b13ebe2` |
| 3 | 14h40 | OpenCode, Big Pickle | Comprendre pourquoi le dimanche était majoré dans l'exemple B | Gardée (diagnostic) | Remplacé `format('N') >= 5` par un test explicite des jours 5 et 6 | Exemples B, F, G et H relancés avec `php tests/verifier.php` | `66b5948` |
| 4 | 15h15 | OpenCode, Big Pickle | Confirmation des paliers de pénalité en haute saison | Modifiée | Un palier proposé donnait 30 % à 13 jours en haute saison : corrigé en 70 % après la table de décision | Rakoto 3 janvier 136 800 / 200 et réservation d'août annulée le 28 juillet | `b9f435e` |
| 5 | 16h25 | OpenCode, Big Pickle | Différence entre le déclencheur SQLite et `BEGIN IMMEDIATE` | Gardée (explication) | Réécrit dans `NOTES.md` avec un test réel de deux `INSERT` | `INSERT` direct refusé avec le message CHEVAUCHEMENT | `6b52fe4` |

## Bilan personnel

1. L'IA a proposé `round()` pour un prix : le résultat aurait pu dériver d'un centime d'ariary. Je l'ai remplacé par un arrondi entier et vérifié sur le vendredi de l'exemple A.
2. J'ai compris que `format('N')` donne 7 pour le dimanche et qu'il faut tester exactement 5 ou 6 pour vendredi et samedi.
3. Je sais expliquer R14 sans l'IA : seuls les seuils doublés comptent, et c'est la nuit d'arrivée qui décide, pas la saison des autres nuits.
4. Le déclencheur protège la base, la transaction protège l'enchaînement lecture-écriture : ce sont deux défenses complémentaires.

## Déclaration

- [x] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
- [x] Je peux expliquer l'ensemble du code livré.
