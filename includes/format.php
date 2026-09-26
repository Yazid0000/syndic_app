<?php
/**
 * Libellés et styles partagés pour l'affichage des statuts et des modes de paiement.
 */

function infosStatutAppel(string $statut): array
{
    $statuts = [
        'paye'       => ['label' => 'Payé',       'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
        'en_attente' => ['label' => 'En attente', 'badge' => 'bg-amber-50 text-amber-700 border-amber-200'],
        'en_retard'  => ['label' => 'En retard',  'badge' => 'bg-rose-50 text-rose-700 border-rose-200'],
        'annule'     => ['label' => 'Annulé',     'badge' => 'bg-slate-100 text-slate-600 border-slate-200'],
    ];

    return $statuts[$statut] ?? ['label' => $statut, 'badge' => 'bg-slate-100 text-slate-600 border-slate-200'];
}

function infosModePaiement(string $mode): array
{
    $modes = [
        'virement'    => ['label' => 'Virement bancaire', 'badge' => 'bg-sky-50 text-sky-700 border-sky-200'],
        'cheque'      => ['label' => 'Chèque',            'badge' => 'bg-purple-50 text-purple-700 border-purple-200'],
        'especes'     => ['label' => 'Espèces',           'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
        'prelevement' => ['label' => 'Prélèvement auto',  'badge' => 'bg-blue-50 text-blue-700 border-blue-200'],
        'autre'       => ['label' => 'Autre mode',        'badge' => 'bg-slate-100 text-slate-700 border-slate-200'],
    ];

    return $modes[$mode] ?? ['label' => ucfirst($mode), 'badge' => 'bg-slate-100 text-slate-700 border-slate-200'];
}

function libelleTypeLot(string $type): string
{
    $types = [
        'appartement'      => 'Appartement',
        'parking'          => 'Parking',
        'cave'             => 'Cave',
        'local_commercial' => 'Local commercial',
        'autre'            => 'Autre',
    ];

    return $types[$type] ?? $type;
}
