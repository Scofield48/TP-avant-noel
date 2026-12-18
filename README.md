# Bungalows de Nosy Be

Simulateur de réservation d'un petit hôtel de bungalows à Nosy Be, réalisé avec Flight PHP et SQLite. Le sujet complet est dans `tp-etudiant.md`.

## Démarrage

```bash
composer install
php -S localhost:8000 -t public    # puis ouvrir http://localhost:8000
```

La base SQLite `data/bungalows.sqlite` est créée au premier appel, à partir de `schema.sql` et `seed.sql`.
Pour repartir de zéro : supprimer ce fichier.

## Fonctionnalités

| Route | Rôle |
|---|---|
| `GET /` | Page unique : formulaire, résultat, recherche, liste des réservations |
| `POST /devis` | Contrôle la demande (R1 à R4, R7, R2) puis calcule le devis (R5, R6, R8 à R12) |
| `POST /reserver` | Refait tous les contrôles et le devis, puis enregistre la réservation dans une transaction `BEGIN IMMEDIATE` (R15) |
| `POST /annuler/@id` | Annulation logique avec pénalité, remboursement et reste dû (R13, R14) |
| `POST /libre` | Bonus A : première arrivée libre pour un bungalow et un nombre de nuits |

Le champ « Date du jour (simulation) » du formulaire fixe la date du jour utilisée par toutes les règles.

## Contenu

| Fichier | Rôle |
|---|---|
| `public/index.php` | Routes Flight |
| `app/views/accueil.php` | Page unique |
| `src/` | Classes `Bungalows\` : `Base`, `Dates`, `Format`, `Arrondi`, `Verification`, `Disponibilite`, `Saison`, `Clients`, `Tarif`, `Devis`, `Annulation`, `Reservations`, `Presentation`, `Recherche` |
| `schema.sql`, `seed.sql` | Tables et données de démonstration |
| `essais.php` | Jeux d'essai de l'énoncé et cas limites : `php essais.php` |
| `concurrence.php` | Preuve de concurrence avec deux connexions SQLite : `php concurrence.php` |
| `bonus-declencheur.sql` | Bonus B : déclencheur `CHEVAUCHEMENT` |
| `bonus-demonstration.php` | Bonus B : deux `INSERT` directs, le second est refusé : `php bonus-demonstration.php` |
| `captures/` | Captures d'écran : devis, refus, réservation, annulation |
| `NOTES.md` | Répartition, architecture, cas limites, table de décision, réponses aux questions, bogue instructif |
| `journal/` | Modèles, journaux de bord et journaux IA individuels |

## Dépôt public

Le projet est hébergé sur un dépôt public (GitHub ou GitLab.com), un par binôme. Le dossier `journal/` y est envoyé avec le code, un journal par personne : poussez après chaque commit (`git push`), étiquettes comprises (`git push --tags`). La marche à suivre est dans `tp-etudiant.md`, section 1.3.
