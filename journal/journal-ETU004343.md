# Journal de bord individuel

**Nom et prénom :** ANDRINIRIANA Tsiferana Fortune
**Numéro étudiant :** ETU004343
**Binôme avec :** NOM Prénom (ETU______)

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
| 1 | 18/12 08h38 | 1 | Validation de la demande (R1, R3, R4) | `6539068` | Vanille 2/5, 0/1, 30 février, 10 → 10, plus de 30 nuits, arrivée dans le passé | Date invalide : seul refus affiché |
| 2 | 18/12 08h38 | 1 | Disponibilité par une requête SQL de comptage (R2) | `eb9731e` | Ylang 14 → 16, 13 → 15, 12 → 16 refusés ; 16 → 18 accepté ; fermeture de Vanille | Bornes strictes `<` et `>` |
| 3 | 18/12 08h38 | 1 | Route `POST /devis`, contrôles du niveau 1 | `80d0e32` | 15 jeux d'essai du niveau 1 | Étiquette `niveau-1` |
| 4 | 18/12 08h38 | 2 | Saisons, week-end, séjour minimal (R5 à R7) | `b8ce407` | Prix 180 000 / 216 000 / 324 000 ; minimum 24 → 27 déc., 14 → 16 juil. | Bornes de saison testées une à une |
| 5 | 18/12 08h38 | 2 | Remises, taxe, acompte (R8 à R12) | `e0c2df2` | Exemples A à H | Acompte arrondi au millier supérieur sans `float` |
| 6 | 18/12 08h38 | 2 | Devis détaillé dans `POST /devis` | `5fbef6a` | Exemples A à H, séjour minimal | Étiquette `niveau-2` |
| 7 | 18/12 08h38 | 3 | Pénalité d'annulation et seuils de haute saison (R13, R14) | `4189725` | Paliers hors haute saison et haute saison | Seule la nuit d'arrivée compte |
| 8 | 18/12 08h38 | 3 | Routes `POST /reserver` et `POST /annuler/@id`, transaction `BEGIN IMMEDIATE` (R9, R13 à R15) | `8f18ad9` | Annulations de Rakoto, réservation du 10 au 15 août 2027, refus répétés | Bogue `inTransaction()` : voir `NOTES.md` |
| 9 | 18/12 08h38 | 3 | `concurrence.php` : double réservation sans verrou, refus avec verrou | `5f7a911` | `php concurrence.php` | Étiquette `niveau-3` |
| 10 | 18/12 08h38 | Bonus | Prochaine arrivée libre (bonus A) | `9be4c58` | Ylang 2 nuits dès le 10 janvier : 16 janvier | |
| 11 | 18/12 08h38 | Bonus | Déclencheur `CHEVAUCHEMENT` (bonus B) | `ebdd545` | `php bonus-demonstration.php` | |
| 12 | 18/12 08h38 | Tous | Jeux d'essai automatisés `essais.php` | `17d6936` | `php essais.php` : 274 vérifications, 0 échec | |
| 13 | 18/12 08h38 | Tous | `NOTES.md`, README, captures d'écran | `d236106` | Relecture des exigences R1 à R15 | |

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
| 1 | `niveau-1` | `80d0e32` |
| 2 | `niveau-2` | `5fbef6a` |
| 3 | `niveau-3` | `5f7a911` |
