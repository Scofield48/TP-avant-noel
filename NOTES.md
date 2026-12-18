# Notes du binôme

**Binôme :** ANDRINIRIANA Tsiferana Fortune (A, ETU004343) et ROVAFITIAVANA Diary (B, ETU004296)
**Groupe / classe :** à compléter

## Répartition du travail

| Niveau | Personne A | Personne B |
|---|---|---|
| 1 | Validation de la demande (R1, R3, R4) : `Verification`, route `POST /devis` | Disponibilité (R2) : `Disponibilite`, requête SQL de comptage |
| 2 | Saisons, week-end, séjour minimal (R5 à R7) : `Saison`, `Arrondi` | Remises, taxe, acompte (R8 à R12) : `Clients`, `Tarif`, `Devis` |
| 3 | Annulation (R13, R14) : `Annulation`, route `POST /annuler/@id` | Réservation sûre (R9, R15) : `Reservations`, route `POST /reserver`, `concurrence.php` |

Noms de méthodes convenus au niveau 2 : `Saison::prixNuit(prixBase, nuit)`, `Saison::estHaute(nuit)`, `Saison::sejourMinimal(nuits)` (écrites par A, utilisées par B dans `Tarif::calculer`).

## Architecture choisie

Les routes de `public/index.php` restent courtes : elles lisent le formulaire, appellent une classe de `src/` et transmettent le résultat à la page. La date du jour est toujours un paramètre.

| Classe (`src/`, espace de noms `Bungalows`) | Rôle |
|---|---|
| `Base` | Connexion SQLite fournie ; ajout de `fichier()` pour ouvrir un fichier avec un délai d'attente réglable |
| `Dates` | Outils de dates fournis (lecture, écart en jours, ajout, liste des nuits) |
| `Format` | Affichage des montants en ariary et accord singulier/pluriel dans les messages |
| `Arrondi` | Arrondis en entiers : pourcentage à l'ariary le plus proche (0,5 vers le haut), 30 % au millier supérieur |
| `Verification` | Contrôles de la demande : dates réelles (R1), départ après arrivée, 30 nuits (R4), adulte (R4), capacité (R3), bungalow existant |
| `Disponibilite` | Une requête SQL compte les réservations `CONFIRMEE` et les fermetures en conflit ; paramètre `$ignorer` pour exclure une réservation (R2) |
| `Saison` | Coefficient de saison (R5), majoration week-end et prix d'une nuit (R6), séjour minimal (R7) |
| `Clients` | Nombre de séjours terminés d'un courriel, en base, à la date du jour (R9) |
| `Tarif` | Remises (R8, R9, R10), taxe (R11), acompte (R12), détail nuit par nuit |
| `Devis` | Enchaîne les contrôles dans l'ordre de la section 2.4 puis calcule le devis |
| `Annulation` | Paliers de pénalité, seuils doublés en haute saison, remboursement et reste dû (R13, R14) |
| `Reservations` | `reserver()` et `annuler()` : transaction `BEGIN IMMEDIATE`, `COMMIT` ou `ROLLBACK` dans tous les cas (R15) |
| `Presentation` | Prépare les variables transmises à la page (lignes du devis, refus, messages) |
| `Recherche` | Bonus A : première arrivée libre dans un horizon d'un an |

Routes : `GET /`, `POST /devis`, `POST /reserver`, `POST /annuler/@id`, `POST /libre` (bonus A).

Autres fichiers : `concurrence.php` (preuve de concurrence), `essais.php` (jeux d'essai de l'énoncé, `php essais.php`), `bonus-declencheur.sql` et `bonus-demonstration.php` (bonus B), `captures/` (captures d'écran de la page).

## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | R1 | `2027-02-30` ou `2027-2-5` | Date invalide : seul ce refus s'affiche, aucun autre contrôle n'est fait | `curl` avec `arrivee=2027-02-30`, `essais.php` |
| 2 | R1 | Arrivée le jour même de la date du jour | Permise : le refus « passé » ne s'applique que si arrivée < date du jour | `essais.php`, arrivée 2026-12-18 avec jour 2026-12-18 |
| 3 | R2 | Arrivée le jour d'un départ, départ le jour de la fermeture, arrivée le jour de la réouverture | Acceptés : comparaisons strictes `arrivee < :depart AND depart > :arrivee`, `fin` de fermeture exclue | Jeux d'essai du niveau 1 dans `essais.php` |
| 4 | R2 | Réservation `ANNULEE` sur les mêmes dates | Ne bloque pas : la requête ne compte que `CONFIRMEE` | Recréation après annulation dans `essais.php` |
| 5 | R3 | 2 adultes et 1 enfant dans Ylang (2 places) | Refus : 1 enfant occupe une place (arrondi au supérieur), donc 3 places | Jeu d'essai Ylang 2/1 |
| 6 | R3, R4 | 0 adulte et 1 enfant dans Vanille | Seul le refus « au moins un adulte » s'affiche : la capacité (1 place) n'est pas dépassée | Jeu d'essai Vanille 0/1 |
| 7 | R7 | Séjour du 31 décembre au 2 janvier | La nuit du 1er janvier compte dans la période de Noël : 5 nuits minimum, refus avec 2 nuits | `essais.php` |
| 8 | R7, R2 | Séjour trop court sur des dates déjà occupées | Les deux refus s'affichent ensemble, car la demande est valide | `essais.php`, base modifiée à 2027-07-14 → 2027-07-16 |
| 9 | R9 | Départ égal à la date du jour ; courriel en majuscules avec espaces ; séjour annulé ou futur | Départ égal au jour : terminé ; courriel normalisé (`LOWER(TRIM())`) ; annulé ou futur : non compté | `essais.php` : Rakoto 2 séjours terminés, 1 après annulation du premier |
| 10 | R9, R10 | Client fidèle (8 %) sur 7 nuits (10 %) ; client fidèle en haute saison | La plus forte remise est retenue (exemple C) ; la fidélité n'existe pas en haute saison (exemple E) | Exemples C et E de l'énoncé |
| 11 | R11 | Séjour de 14 nuits | Taxe comptée sur 7 nuits seulement : 28 000 Ar pour 2 adultes | Exemple F |
| 12 | R12 | Arrivée dans exactement 7 jours, puis dans 6 jours | À 7 jours : 30 % du net arrondi au millier supérieur ; à 6 jours : net entier | `essais.php`, exemple G |
| 13 | R13 | Annulation après la date d'arrivée mais avant le départ | Pénalité 100 % (jours négatifs) ; remboursement `max(0, …)` ; reste dû `max(0, …)` | `essais.php`, annulation le 2027-01-12 d'un séjour du 10 au 14 |
| 14 | R14 | Séjour du 14 au 20 juillet qui traverse le 15 juillet | Seule la nuit d'arrivée (14 juillet, saison moyenne) décide : seuils normaux, 30 % à 13 jours | `essais.php` |
| 15 | R15 | Exception pendant l'insertion | Le `ROLLBACK` est dans un bloc `finally` : la transaction est toujours fermée | `essais.php` avec un déclencheur qui lève une erreur |

## Table de décision de l'annulation

| Jours avant l'arrivée | Hors haute saison | Haute saison (nuit d'arrivée à 150 %) |
|---|---|---|
| Palier 1 | 14 jours ou plus : 0 % | 28 jours ou plus : 0 % |
| Palier 2 | de 7 à 13 jours : 30 % | de 14 à 27 jours : 30 % |
| Palier 3 | de 2 à 6 jours : 70 % | de 4 à 13 jours : 70 % |
| Palier 4 | 0 ou 1 jour, ou arrivée dépassée : 100 % | 0 à 3 jours, ou arrivée dépassée : 100 % |

Pénalité = net × pourcentage, arrondie à l'ariary le plus proche (0,5 vers le haut). Remboursement = `max(0, versé − pénalité)`. Reste dû = `max(0, pénalité − versé)`.

Cas de test choisis (une valeur de chaque côté de chaque seuil) :

| Saison de la nuit d'arrivée | Jours avant | Pourcentage attendu |
|---|---|---|
| Hors haute | 14 / 13 | 0 % / 30 % |
| Hors haute | 7 / 6 | 30 % / 70 % |
| Hors haute | 2 / 1 | 70 % / 100 % |
| Hors haute | −2 (arrivée dépassée) | 100 % |
| Haute | 28 / 27 | 0 % / 30 % |
| Haute | 14 / 13 | 30 % / 70 % |
| Haute | 4 / 3 | 70 % / 100 % |

Les valeurs de l'énoncé (annulations de Rakoto, du 10 au 15 août 2027) sont toutes vérifiées dans `essais.php`.

## Réponses aux questions

Tableau du niveau 1 : 10 → 14 / 14 → 16 : non ; 10 → 14 / 13 → 15 : oui ; 10 → 20 / 12 → 13 : oui ; 10 → 12 / 10 → 12 : oui.

1. Deux séjours se chevauchent si `arrivée1 < départ2` **et** `départ1 > arrivée2`. Les comparaisons sont strictes : un départ le jour J et une arrivée le jour J ne se chevauchent pas. Sur une droite, deux segments se recouvrent quand chacun commence avant que l'autre ne finisse.
2. Le client qui part libère le bungalow le jour du départ, le suivant peut arriver le même jour. Refuser cette arrivée laisserait le bungalow vide une nuit entière et ferait perdre de l'argent à la gérante. Exemple : Rakoto Andrianina quitte Ylang le 14 janvier 2027 au matin, Rasoa Miora y arrive l'après-midi du même jour.
3. « Non applicable » (R9) : la condition n'est pas remplie, la remise n'existe pas du tout (exemple E : une nuit de haute saison, donc pas de fidélité, même pour un client à 5 séjours). « Non cumulable » (R10) : les deux remises existent, mais on n'applique que la plus forte (exemple C : la fidélité de 8 % est valable, mais la longue durée de 10 % est plus forte et seule elle s'applique).
4. La taxe de séjour est comptée sur les 7 premières nuits seulement : 2 000 Ar × 2 adultes × 7 nuits = 28 000 Ar, quel que soit le nombre de nuits au-delà.
5. Seule la nuit d'arrivée décide du barème (R14). Le 14 juillet est de saison moyenne : seuils normaux, 13 jours avant l'arrivée donnent 30 %. Le 15 juillet est de haute saison : seuils doublés, 13 jours avant l'arrivée tombent dans le palier de 4 à 13 jours, soit 70 %. En haute saison la gérante ne revend pas le bungalow, donc elle est plus sévère.
6. Un `DELETE` effacerait toute trace de la réservation. La gérante perdrait la pénalité et le reste dû, la date d'annulation, et aussi la somme versée à rembourser et l'identité du client. L'historique des séjours serait faussé et rien ne prouverait ce qui a été facturé.
7. Sans verrou : A vérifie que le bungalow est libre ; B vérifie, il est toujours libre ; A insère ; B insère. Deux réservations confirmées existent sur les mêmes nuits. Avec `BEGIN IMMEDIATE`, A prend le verrou d'écriture avant sa vérification. B ne peut pas ouvrir sa propre transaction d'écriture tant que A n'a pas fait `COMMIT` (ou `ROLLBACK`). Quand B peut enfin vérifier, il voit la réservation de A et refuse. La vérification et l'insertion forment un seul bloc indivisible. `concurrence.php` le montre.

Question bonus : non, le déclencheur ne rend pas `BEGIN IMMEDIATE` inutile. Le déclencheur est un filet de sécurité : il bloque tout `INSERT` fautif, même écrit à la main, mais il répond par une erreur technique (`CHEVAUCHEMENT`) et ne contrôle ni les fermetures, ni les règles R1, R3, R4, ni le calcul du devis. La transaction protège l'enchaînement complet (contrôles, calcul, insertion) et permet de répondre par un refus clair. Les deux se complètent : défense en profondeur.

## Bogue le plus instructif

Symptôme : `essais.php` s'arrêtait avec « cannot start a transaction within a transaction » à la deuxième réservation, alors que la première, refusée, semblait avoir tout fermé.
Cause : le `ROLLBACK` du bloc `finally` dépendait de `PDO::inTransaction()`, qui renvoie `false` quand la transaction a été ouverte par un `BEGIN IMMEDIATE` écrit à la main (PHP 8.3 avec SQLite). Le `ROLLBACK` n'était donc jamais exécuté.
Correction : après un `BEGIN IMMEDIATE` réussi, le `finally` exécute toujours `ROLLBACK` tant que le `COMMIT` n'a pas réussi, en ignorant seulement l'erreur « no transaction is active ». Les essais vérifient la fermeture en tentant un nouveau `BEGIN`.
