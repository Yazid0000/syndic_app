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

/* ------------------------------------------------------------------
 * Réclamations & documents : libellés partagés par les trois espaces.
 * ------------------------------------------------------------------ */

/** Types de demande du portail copropriétaire (source unique du formulaire et des listes). */
function typesDemande(): array
{
    return [
        'panne'         => ['label' => 'Incident / Panne',       'exemple' => 'ascenseur, porte parking, éclairage', 'badge' => 'bg-amber-50 text-amber-700 border-amber-200'],
        'fuite'         => ['label' => 'Fuite / Dégât des eaux', 'exemple' => 'parties communes',                    'badge' => 'bg-rose-50 text-rose-700 border-rose-200'],
        'comptabilite'  => ['label' => 'Question comptable',     'exemple' => 'appel de fonds, régularisation',      'badge' => 'bg-sky-50 text-sky-700 border-sky-200'],
        'administratif' => ['label' => 'Document administratif', 'exemple' => 'attestation, quittance',              'badge' => 'bg-violet-50 text-violet-700 border-violet-200'],
        'autre'         => ['label' => 'Autre demande',          'exemple' => '',                                    'badge' => 'bg-slate-100 text-slate-600 border-slate-200'],
    ];
}

function infosTypeDemande(string $type): array
{
    $types = typesDemande();

    return $types[$type] ?? ['label' => ucfirst($type), 'exemple' => '', 'badge' => 'bg-slate-100 text-slate-600 border-slate-200'];
}

/** Cycle de vie d'une réclamation : nouvelle -> en_cours -> traitee (ou rejetee). */
function statutsReclamation(): array
{
    return [
        'nouvelle' => ['label' => 'Nouvelle', 'badge' => 'bg-sky-50 text-sky-700 border-sky-200'],
        'en_cours' => ['label' => 'En cours', 'badge' => 'bg-amber-50 text-amber-700 border-amber-200'],
        'traitee'  => ['label' => 'Traitée',  'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
        'rejetee'  => ['label' => 'Rejetée',  'badge' => 'bg-rose-50 text-rose-700 border-rose-200'],
    ];
}

function infosStatutReclamation(string $statut): array
{
    $statuts = statutsReclamation();

    return $statuts[$statut] ?? ['label' => ucfirst($statut), 'badge' => 'bg-slate-100 text-slate-600 border-slate-200'];
}

function typesDocument(): array
{
    return [
        'pv_ag'        => ['label' => "PV d'assemblée générale",  'badge' => 'bg-sky-50 text-sky-700 border-sky-200'],
        'reglement'    => ['label' => 'Règlement de copropriété', 'badge' => 'bg-indigo-50 text-indigo-700 border-indigo-200'],
        'attestation'  => ['label' => 'Attestation & assurance',  'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
        'compte_rendu' => ['label' => 'Budget & compte rendu',    'badge' => 'bg-violet-50 text-violet-700 border-violet-200'],
        'justificatif' => ['label' => 'Justificatif de dépense',  'badge' => 'bg-slate-50 text-slate-700 border-slate-200'],
        'autre'        => ['label' => 'Autre document',           'badge' => 'bg-slate-100 text-slate-600 border-slate-200'],
    ];
}

function infosTypeDocument(string $type): array
{
    $types = typesDocument();

    return $types[$type] ?? ['label' => ucfirst($type), 'badge' => 'bg-slate-100 text-slate-600 border-slate-200'];
}

