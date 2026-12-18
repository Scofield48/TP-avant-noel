# Journal d'usage de l'IA individuel

**Nom et prénom :** ANDRINIRIANA Tsiferana Fortune
**Numéro étudiant :** ETU004343
**Binôme avec :** NOM Prénom (ETU______)

## Règle

L'usage d'un assistant IA est **autorisé, à condition de le déclarer** dans ce journal. Vous restez responsable du code livré : vous devez pouvoir l'expliquer et le modifier en séance.

À déclarer : chaque échange qui a influencé le code, les jeux d'essai, la table de décision, les notes ou les réponses aux questions. Une ligne par échange important (pas par message). Si vous n'avez pas utilisé d'IA, écrivez-le en une phrase dans la section « Journal ».

## Mode d'emploi

Copiez ce modèle sous le nom `journal-ia-ETU` suivi de **votre** numéro, par exemple `journal/journal-ia-ETU1234.md`. Chaque personne du binôme tient son propre fichier. Validez-le et poussez-le avec le reste (`git push`) : il fait partie du dépôt public.

## Journal

| N° | Heure | Outil et modèle | Demande (résumé en une phrase) | Réponse : gardée, modifiée ou rejetée | Vos modifications | Vérification faite (jeu d'essai, relecture) | Hash du commit |
|---|---|---|---|---|---|---|---|
| 0 | *(exemple)* 11h10 | Assistant X, modèle Y | Condition de chevauchement de deux périodes | Modifiée | `<=` remplacé par `<` après le tableau à la main | Tableau de l'énoncé : 4 cas sur 4 | `a1b2c3d` |
| 1 | 08h38 | Claude (Anthropic), Claude Sonnet 5.5 | Réaliser tout le TP à partir de `tp-etudiant.md` : validation de la demande (R1, R3, R4) | Gardée | À compléter | `essais.php` : jeux d'essai du niveau 1 | `6539068` |
| 2 | 08h38 | Claude (Anthropic), Claude Sonnet 5.5 | Disponibilité par une requête SQL de comptage (R2) | Gardée | À compléter | `essais.php` : tableau des 4 chevauchements et jeux d'essai Ylang, Vanille | `eb9731e` |
| 3 | 08h38 | Claude (Anthropic), Claude Sonnet 5.5 | Route `POST /devis` et tarification (R5 à R12) | Gardée | À compléter | `essais.php` : exemples A à H, séjour minimal | `80d0e32`, `b8ce407`, `e0c2df2`, `5fbef6a` |
| 4 | 08h38 | Claude (Anthropic), Claude Sonnet 5.5 | Annulation, réservation transactionnelle, `concurrence.php` (R13 à R15) | Gardée | À compléter | `essais.php` : annulations de l'énoncé ; `php concurrence.php` | `4189725`, `8f18ad9`, `5f7a911` |
| 5 | 08h38 | Claude (Anthropic), Claude Sonnet 5.5 | Bonus A et B, jeux d'essai automatisés | Gardée | À compléter | `php essais.php`, `php bonus-demonstration.php` | `9be4c58`, `ebdd545`, `17d6936` |
| 6 | 08h38 | Claude (Anthropic), Claude Sonnet 5.5 | `NOTES.md`, README, captures, historique Git et journaux | Gardée | À compléter | Relecture des exigences R1 à R15 | `d236106` |

## Bilan personnel (trois à cinq lignes)

1. Un cas où l'IA s'est trompée, et comment vous l'avez repéré :
2. Une chose comprise grâce à elle :
3. Une règle (R1 à R15) que vous savez maintenant expliquer sans elle :

## Déclaration

- [ ] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
- [ ] Je peux expliquer l'ensemble du code livré.
