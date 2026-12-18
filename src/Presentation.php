<?php
declare(strict_types=1);

namespace Bungalows;

final class Presentation
{
    public static function refus(array $erreurs): array
    {
        return ['erreurs' => $erreurs, 'lignes' => [], 'detail' => [], 'reservable' => false];
    }

    public static function devis(array $devis, bool $reservable): array
    {
        $libelles = ['LONGUE_DUREE' => 'Remise de longue durée', 'FIDELITE' => 'Remise de fidélité'];
        $remise = $devis['remise_type'] === null
            ? ['Remise', 'aucune']
            : [sprintf('%s (%d %%)', $libelles[$devis['remise_type']], $devis['remise_pourcentage']), $devis['remise']];
        $acompte = $devis['acompte_integral']
            ? 'Acompte à verser en ligne (net entier : arrivée dans moins de 7 jours)'
            : 'Acompte à verser en ligne (30 % du net, arrondi au millier supérieur)';
        return [
            'erreurs' => [],
            'lignes' => [
                ['Nombre de nuits', (string) $devis['nuits']],
                ['Séjours terminés du client', (string) $devis['sejours_termines']],
                ['Sous-total des nuits', $devis['sous_total']],
                $remise,
                ['Net (nuits après remise)', $devis['net']],
                ['Taxe de séjour (payée sur place)', $devis['taxe']],
                ['Total (net + taxe)', $devis['total']],
                [$acompte, $devis['acompte']],
            ],
            'detail' => $devis['detail'],
            'reservable' => $reservable,
        ];
    }

    public static function confirmation(array $reservation): string
    {
        return sprintf(
            'Réservation n° %d enregistrée. Acompte versé : %s. Taxe de séjour à payer sur place : %s.',
            $reservation['id'],
            Format::ariary($reservation['devis']['acompte']),
            Format::ariary($reservation['devis']['taxe'])
        );
    }

    public static function annulation(array $annulation): string
    {
        return sprintf(
            "Réservation n° %d annulée le %s (%s avant l'arrivée%s). Pénalité : %s (%d %%), remboursement : %s, reste dû : %s.",
            $annulation['id'],
            $annulation['jour'],
            Format::pluriel($annulation['jours'], 'jour', 'jours'),
            $annulation['haute_saison'] ? ', arrivée en haute saison' : '',
            Format::ariary($annulation['penalite']),
            $annulation['pourcentage'],
            Format::ariary($annulation['remboursement']),
            Format::ariary($annulation['reste_du'])
        );
    }
}
