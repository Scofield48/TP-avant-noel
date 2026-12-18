<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Devis;
use Bungalows\Presentation;
use Bungalows\Recherche;
use Bungalows\Reservations;

Flight::set('flight.views.path', __DIR__ . '/../app/views');

/**
 * Affiche la page. Variables transmises à la vue (toutes facultatives) :
 *   saisie    : tableau des champs du formulaire, pour les réafficher
 *   resultat  : ['erreurs' => [textes], 'lignes' => [[libellé, valeur], ...],
 *                'detail' => [[nuit, prix], ...], 'reservable' => true|false]
 *   message   : ['type' => 'ok' | 'erreur', 'texte' => '...']
 */
function page(array $extra = []): void
{
    $db = Base::ouvrir();
    Flight::render('accueil', $extra + [
        'bungalows' => $db->query('SELECT * FROM bungalow ORDER BY id')->fetchAll(),
        'reservations' => $db->query('SELECT r.*, b.nom AS bungalow FROM reservation r JOIN bungalow b ON b.id = r.id_bungalow ORDER BY r.arrivee, r.id')->fetchAll(),
        'jour' => jourDuFormulaire(),
        'saisie' => [],
        'resultat' => null,
        'message' => null,
        'recherche' => null,
        'saisie_libre' => [],
    ]);
}

/** Lit les champs du formulaire de demande de séjour. */
function demande(): array
{
    $d = Flight::request()->data;
    return [
        'id_bungalow' => (int) $d->id_bungalow,
        'nom_client' => trim((string) $d->nom_client),
        'email' => trim((string) $d->email),
        'arrivee' => (string) $d->arrivee,
        'depart' => (string) $d->depart,
        'adultes' => (int) $d->adultes,
        'enfants' => (int) $d->enfants,
    ];
}

/** Date du jour du formulaire (simulation). Par défaut : la vraie date du jour. */
function jourDuFormulaire(): string
{
    $jour = (string) (Flight::request()->data->jour ?: Flight::request()->query->jour);
    return $jour !== '' ? $jour : date('Y-m-d');
}

function rechercheLibre(): array
{
    $d = Flight::request()->data;
    return [
        'id_bungalow' => (int) $d->id_bungalow,
        'nuits' => (int) $d->nuits,
        'debut' => (string) $d->debut,
    ];
}

Flight::route('GET /', fn () => page());

Flight::route('POST /devis', function () {
    $demande = demande();
    $evaluation = Devis::evaluer(Base::ouvrir(), $demande, jourDuFormulaire());
    if ($evaluation['erreurs'] !== []) {
        page(['saisie' => $demande, 'resultat' => Presentation::refus($evaluation['erreurs'])]);
        return;
    }
    page([
        'saisie' => $demande,
        'resultat' => Presentation::devis($evaluation['devis'], true),
        'message' => ['type' => 'ok', 'texte' => 'Demande acceptable : le bungalow est disponible et la demande respecte les règles.'],
    ]);
});

Flight::route('POST /reserver', function () {
    $demande = demande();
    $reservation = Reservations::reserver(Base::ouvrir(), $demande, jourDuFormulaire());
    if ($reservation['ok']) {
        page([
            'resultat' => Presentation::devis($reservation['devis'], false),
            'message' => ['type' => 'ok', 'texte' => Presentation::confirmation($reservation)],
        ]);
        return;
    }
    page([
        'saisie' => $demande,
        'resultat' => Presentation::refus($reservation['erreurs']),
        'message' => ['type' => 'erreur', 'texte' => "Réservation refusée : rien n'a été enregistré."],
    ]);
});

Flight::route('POST /annuler/@id', function ($id) {
    $annulation = Reservations::annuler(Base::ouvrir(), (int) $id, jourDuFormulaire());
    page(['message' => $annulation['ok']
        ? ['type' => 'ok', 'texte' => Presentation::annulation($annulation)]
        : ['type' => 'erreur', 'texte' => implode(' ', $annulation['erreurs'])]]);
});

Flight::route('POST /libre', function () {
    $saisie = rechercheLibre();
    page([
        'saisie_libre' => $saisie,
        'recherche' => Recherche::executer(Base::ouvrir(), $saisie['id_bungalow'], $saisie['nuits'], $saisie['debut']),
    ]);
});

Flight::start();
