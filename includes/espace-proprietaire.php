<?php
/**
 * Cartographie des écrans de l'espace copropriétaire.
 *
 * Source unique de vérité partagée par trois consommateurs qui ne doivent
 * jamais diverger : le menu latéral (includes/header.php), la sous-navigation
 * des pages (proprietaire/_espace.php) et le routeur de compatibilité qui
 * traduit les anciennes ancres. L'icône est conservée ici pour que le menu
 * latéral n'ait pas sa propre copie de la liste.
 *
 * Aucun effet de bord : cet include ne touche ni la session ni la base. Il est
 * donc chargeable par le menu global, y compris pour les rôles admin et syndic
 * dont les pages n'utilisent pas l'espace propriétaire.
 */

/** Les cinq écrans, dans l'ordre d'affichage du menu. */
function ongletsEspace(): array
{
    return [
        'overview' => [
            'fichier' => 'mes-fiches.php',
            'label'   => 'Mon espace',
            'menu'    => 'Vue d\'ensemble',
            'icone'   => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a2 2 0 001 1h3m10-11l2 2m-2-2v10a2 2 0 01-1 1h-3m-6 0a2 2 0 001-1v-4a2 2 0 011-1h2a2 2 0 011 1v4a2 2 0 01-1 1m-6 0h6',
        ],
        'biens' => [
            'fichier' => 'mes-biens.php',
            'label'   => 'Mes biens',
            'menu'    => 'Mes biens',
            'icone'   => 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a2 2 0 011 1v5m-4 0h4',
        ],
        'finances' => [
            'fichier' => 'mes-finances.php',
            'label'   => 'Finances',
            'menu'    => 'Finances & Règlements',
            'icone'   => 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
        ],
        'documents' => [
            'fichier' => 'mes-documents.php',
            'label'   => 'Documents',
            'menu'    => 'Documents & PV',
            'icone'   => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
        ],
        'reclamations' => [
            'fichier' => 'mes-reclamations.php',
            'label'   => 'Réclamations',
            'menu'    => 'Réclamations & Syndic',
            'icone'   => 'M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z',
        ],
    ];
}

/** Fichier correspondant à une clé d'écran, ou null si la clé est inconnue. */
function fichierEcranEspace(string $onglet): ?string
{
    return ongletsEspace()[$onglet]['fichier'] ?? null;
}

/**
 * Anciennes ancres, encore présentes dans les mails et les signets, vers les
 * nouvelles URL. « lots » et « signalement » sont les libellés d'origine, conservés
 * pour que les liens les plus anciens restent cliquables.
 */
function ecranDepuisAncienneAncre(string $ancre): ?string
{
    $legacy = [
        ''             => 'overview',
        'overview'     => 'overview',
        'biens'        => 'biens',
        'lots'         => 'biens',
        'finances'     => 'finances',
        'documents'    => 'documents',
        'reclamations' => 'reclamations',
        'signalement'  => 'reclamations',
    ];

    $normalisee = strtolower(trim($ancre));

    return $legacy[$normalisee] ?? null;
}
