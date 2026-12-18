# Journal de bord individuel

**Nom et prénom :** ROVAFITIAVANA Diary
**Numéro étudiant :** ETU004296
**Binôme avec :** ANDRINIRIANA Tsiferana Fortune (ETU004343)

## Mode d'emploi

1. Copiez ce modèle sous le nom `journal-ETU` suivi de **votre** numéro, par exemple `journal/journal-ETU1234.md`. Chaque personne du binôme tient **son propre** journal : deux fichiers, aucun conflit à la fusion.
2. Remplissez-le **au fil du travail**, une ligne par commit important (au moins un par tâche, et un par relecture croisée).
3. Le hash s'obtient avec `git log --oneline` : recopiez les 7 premiers caractères du commit qui contient le travail décrit. Il n'est connu qu'après le commit : ajoutez-le au journal, puis validez le journal dans le commit suivant.
4. Validez et poussez le fichier avec le reste (`git push`) : il fait partie du dépôt public.

Messages de commit : une phrase courte en français, à l'infinitif ou au nom. Exemple : `Ajout du contrôle de capacité`.

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 0 | *(exemple)* 18/12 10h50 | 1 | Contrôle de capacité (R3) | `a1b2c3d` | Vanille 2/5 : refus | Oubli de l'arrondi supérieur, corrigé |
| 1 | 18/12 08h38 | 1 | Disponibilité par une requête SQL de comptage (R2) | `bd2e097` | Ylang 14 → 16, 13 → 15, 12 → 16 refusés ; 16 → 18 accepté ; fermeture de Vanille | Bornes strictes `<` et `>` |
| 2 | 18/12 08h38 | 2 | Remises, taxe, acompte (R8 à R12) | `10975ab` | Exemples A à H | Acompte arrondi au millier supérieur sans `float` |
| 3 | 18/12 08h38 | 2 | Devis détaillé dans `POST /devis` | `f1a03f2` | Exemples A à H, séjour minimal | Étiquette `niveau-2` |
| 4 | 18/12 08h38 | 3 | Routes `POST /reserver` et `POST /annuler/@id`, transaction `BEGIN IMMEDIATE` (R9, R13 à R15) | `c46532d` | Annulations de Rakoto, réservation du 10 au 15 août 2027, refus répétés | Bogue `inTransaction()` : voir `NOTES.md` |
| 5 | 18/12 08h38 | 3 | `concurrence.php` : double réservation sans verrou, refus avec verrou | `203d699` | `php concurrence.php` | Étiquette `niveau-3` |
| 6 | 18/12 08h38 | Bonus | Déclencheur `CHEVAUCHEMENT` (bonus B) | `1471dff` | `php bonus-demonstration.php` |  |
| 7 | 18/12 08h38 | Tous | `NOTES.md`, README, captures d'écran | `2917d54` | Relecture des exigences R1 à R15 |  |

## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | | | |
| 2 | | | |
| 3 | | | |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 2 | `niveau-2` | `f1a03f2` |
