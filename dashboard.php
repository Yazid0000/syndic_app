<?php
$pageTitle = 'Tableau de bord';
require_once __DIR__ . '/includes/auth.php';
exigerRole(['ADMIN', 'SYNDIC']);


require_once __DIR__ . '/config/database.php';

// Initialisation des indicateurs clés (valeurs par défaut)
$stats = [
    'coproprietaires' => 0,
    'lots'            => 0,
    'depenses'        => 0.00,
    'appels_fonds'    => 0.00
];

$recentDepenses = [];
$recentAppels = [];
$dbConnected = true;
$dbError = null;

try {
    $pdo = getPDO();

    // Comptages globaux via requêtes préparées PDO
    $stmtCopros = $pdo->prepare("SELECT COUNT(*) AS total FROM `coproprietaires`");
    $stmtCopros->execute();
    $stats['coproprietaires'] = (int) $stmtCopros->fetchColumn();

    $stmtLots = $pdo->prepare("SELECT COUNT(*) AS total FROM `lots`");
    $stmtLots->execute();
    $stats['lots'] = (int) $stmtLots->fetchColumn();

    $stmtDepenses = $pdo->prepare("SELECT COALESCE(SUM(montant), 0) AS total FROM `depenses`");
    $stmtDepenses->execute();
    $stats['depenses'] = (float) $stmtDepenses->fetchColumn();

    $stmtAppels = $pdo->prepare("SELECT COALESCE(SUM(montant), 0) AS total FROM `appels_fonds`");
    $stmtAppels->execute();
    $stats['appels_fonds'] = (float) $stmtAppels->fetchColumn();

    // 5 dernières dépenses avec nom de l'immeuble associé
    $stmtRecentDep = $pdo->prepare("
        SELECT d.id, d.titre, d.montant, d.date_depense, d.categorie, i.nom AS immeuble_nom
        FROM `depenses` d
        LEFT JOIN `immeubles` i ON d.immeuble_id = i.id
        ORDER BY d.date_depense DESC, d.id DESC
        LIMIT 5
    ");
    $stmtRecentDep->execute();
    $recentDepenses = $stmtRecentDep->fetchAll();

    // 5 derniers appels de fonds avec nom du copropriétaire
    $stmtRecentAppels = $pdo->prepare("
        SELECT a.id, a.titre, a.montant, a.statut, a.date_echeance, c.nom, c.prenom
        FROM `appels_fonds` a
        LEFT JOIN `coproprietaires` c ON a.coproprietaire_id = c.id
        ORDER BY a.date_emission DESC, a.id DESC
        LIMIT 5
    ");
    $stmtRecentAppels->execute();
    $recentAppels = $stmtRecentAppels->fetchAll();

} catch (Exception $e) {
    $dbConnected = false;
    $dbError = $e->getMessage();
}

// Valeurs dérivées à vocation d'affichage uniquement (aucune requête supplémentaire)
$totalFlux    = $stats['depenses'] + $stats['appels_fonds'];
$partDepenses = $totalFlux > 0 ? (int) round($stats['depenses'] * 100 / $totalFlux) : 0;
$partAppels   = $totalFlux > 0 ? 100 - $partDepenses : 0;

require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-7xl mx-auto space-y-8">
    <!-- En-tête de bienvenue -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold tracking-tight text-slate-900">Vue d'ensemble de la copropriété</h2>
            <p class="text-sm text-slate-500 mt-1">Consultez les indicateurs d'activité et la situation financière globale.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-medium text-emerald-700 bg-emerald-50 ring-1 ring-inset ring-emerald-200/70">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse motion-reduce:animate-none"></span>
                Système opérationnel
            </span>
            <a href="ajouter-coproprietaire.php" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg text-sm font-semibold text-white bg-sky-600 shadow-sm transition duration-150 ease-out hover:bg-sky-700 hover:shadow-md hover:-translate-y-0.5 active:translate-y-0 active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-indigo-500">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                </svg>
                Ajouter un copropriétaire
            </a>
        </div>
    </div>

    <?php if (!$dbConnected): ?>
        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-amber-800 text-sm">
            <p class="font-semibold">Information relative à la base de données :</p>
            <p class="mt-1 text-amber-700">La connexion n'a pas pu être établie. Assurez-vous d'avoir exécuté le script <code class="font-mono bg-amber-100 px-1 py-0.5 rounded">database.sql</code> dans MySQL et configuré <code class="font-mono bg-amber-100 px-1 py-0.5 rounded">config/database.php</code>.</p>
        </div>
    <?php endif; ?>

    <!-- Bandeau d'indicateurs : hairlines 1px obtenues par gap-px, figures alignées -->
    <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-px bg-slate-100 rounded-xl border border-slate-200/70 shadow-sm overflow-hidden">
        <!-- KPI 1 : Copropriétaires -->
        <a href="coproprietaires.php" class="group block bg-white p-5 transition-colors duration-150 ease-out hover:bg-slate-50/70 active:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-indigo-500/40">
            <div class="flex items-start justify-between gap-3">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Copropriétaires</span>
                <span class="flex items-center justify-center w-8 h-8 shrink-0 rounded-lg bg-slate-50 text-slate-400 ring-1 ring-inset ring-slate-200/80 transition-colors duration-150 ease-out group-hover:bg-sky-50 group-hover:text-sky-600 group-hover:ring-sky-200">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                    </svg>
                </span>
            </div>
            <p class="mt-5 text-3xl font-semibold leading-none tracking-tight text-slate-900 tabular-nums"><?= number_format($stats['coproprietaires'], 0, ',', ' ') ?></p>
            <p class="mt-2.5 inline-flex items-center gap-1.5 text-xs font-medium text-slate-500 transition-colors duration-150 ease-out group-hover:text-slate-700">
                enregistrés
                <span aria-hidden="true" class="transition-transform duration-150 ease-out group-hover:translate-x-0.5">&rarr;</span>
            </p>
        </a>

        <!-- KPI 2 : Lots -->
        <a href="lots.php" class="group block bg-white p-5 transition-colors duration-150 ease-out hover:bg-slate-50/70 active:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-indigo-500/40">
            <div class="flex items-start justify-between gap-3">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Lots gérés</span>
                <span class="flex items-center justify-center w-8 h-8 shrink-0 rounded-lg bg-slate-50 text-slate-400 ring-1 ring-inset ring-slate-200/80 transition-colors duration-150 ease-out group-hover:bg-sky-50 group-hover:text-sky-600 group-hover:ring-sky-200">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                    </svg>
                </span>
            </div>
            <p class="mt-5 text-3xl font-semibold leading-none tracking-tight text-slate-900 tabular-nums"><?= number_format($stats['lots'], 0, ',', ' ') ?></p>
            <p class="mt-2.5 inline-flex items-center gap-1.5 text-xs font-medium text-slate-500 transition-colors duration-150 ease-out group-hover:text-slate-700">
                unités
                <span aria-hidden="true" class="transition-transform duration-150 ease-out group-hover:translate-x-0.5">&rarr;</span>
            </p>
        </a>

        <!-- KPI 3 : Total Dépenses -->
        <a href="depenses.php" class="group block bg-white p-5 transition-colors duration-150 ease-out hover:bg-slate-50/70 active:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-indigo-500/40">
            <div class="flex items-start justify-between gap-3">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Total Dépenses</span>
                <span class="flex items-center justify-center w-8 h-8 shrink-0 rounded-lg bg-slate-50 text-slate-400 ring-1 ring-inset ring-slate-200/80 transition-colors duration-150 ease-out group-hover:bg-sky-50 group-hover:text-sky-600 group-hover:ring-sky-200">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                    </svg>
                </span>
            </div>
            <p class="mt-5 text-3xl font-semibold leading-none tracking-tight text-slate-900 tabular-nums"><?= number_format($stats['depenses'], 2, ',', ' ') ?> <span class="text-lg font-medium text-slate-400">€</span></p>
            <p class="mt-2.5 inline-flex items-center gap-1.5 text-xs font-medium text-slate-500 transition-colors duration-150 ease-out group-hover:text-slate-700">
                engagées
                <span aria-hidden="true" class="transition-transform duration-150 ease-out group-hover:translate-x-0.5">&rarr;</span>
            </p>
        </a>

        <!-- KPI 4 : Appels de fonds -->
        <a href="appels-fonds.php" class="group block bg-white p-5 transition-colors duration-150 ease-out hover:bg-slate-50/70 active:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-indigo-500/40">
            <div class="flex items-start justify-between gap-3">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Appels émis</span>
                <span class="flex items-center justify-center w-8 h-8 shrink-0 rounded-lg bg-slate-50 text-slate-400 ring-1 ring-inset ring-slate-200/80 transition-colors duration-150 ease-out group-hover:bg-sky-50 group-hover:text-sky-600 group-hover:ring-sky-200">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </span>
            </div>
            <p class="mt-5 text-3xl font-semibold leading-none tracking-tight text-slate-900 tabular-nums"><?= number_format($stats['appels_fonds'], 2, ',', ' ') ?> <span class="text-lg font-medium text-slate-400">€</span></p>
            <p class="mt-2.5 inline-flex items-center gap-1.5 text-xs font-medium text-slate-500 transition-colors duration-150 ease-out group-hover:text-slate-700">
                total facturé
                <span aria-hidden="true" class="transition-transform duration-150 ease-out group-hover:translate-x-0.5">&rarr;</span>
            </p>
        </a>

        <!-- Répartition des flux (poids relatifs des montants déjà chargés, aucune requête) -->
        <div class="bg-white px-5 py-4 sm:col-span-2 lg:col-span-4">
            <?php if ($totalFlux > 0): ?>
                <div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-2">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Répartition des flux financiers</span>
                    <div class="flex items-center gap-4 text-xs font-medium text-slate-600 tabular-nums">
                        <span class="inline-flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-rose-400" aria-hidden="true"></span>
                            Dépenses <?= $partDepenses ?> %
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-sky-500" aria-hidden="true"></span>
                            Appels <?= $partAppels ?> %
                        </span>
                    </div>
                </div>
                <div class="mt-3 flex h-1.5 w-full overflow-hidden rounded-full bg-slate-100" role="img" aria-label="Dépenses <?= $partDepenses ?> % et appels de fonds <?= $partAppels ?> % des flux financiers">
                    <span class="bg-rose-400" style="width: <?= $partDepenses ?>%"></span>
                    <span class="bg-sky-500" style="width: <?= $partAppels ?>%"></span>
                </div>
            <?php else: ?>
                <p class="text-xs text-slate-500">Aucun flux financier enregistré pour le moment.</p>
            <?php endif; ?>
        </div>
    </section>

    <!-- Sections des tableaux récents -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Tableau 1 : Dernières Dépenses -->
        <div class="bg-white rounded-xl border border-slate-100 shadow-sm overflow-hidden transition duration-200 ease-out hover:border-slate-200/80 hover:-translate-y-0.5 hover:shadow-md flex flex-col">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="font-semibold text-slate-900">Dernières dépenses</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Suivi des règlements et factures de copropriété</p>
                </div>
                <a href="depenses.php" class="group inline-flex items-center gap-1 rounded-md text-xs font-semibold text-sky-600 transition-all duration-150 ease-out hover:text-sky-700 active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500/40 focus-visible:ring-offset-2">
                    Voir tout
                    <span aria-hidden="true" class="transition-transform duration-150 ease-out group-hover:translate-x-0.5">&rarr;</span>
                </a>
            </div>
            <div class="overflow-x-auto flex-1">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-slate-500 text-xs font-semibold uppercase tracking-wider border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-6 border-l-2 border-transparent">Intitulé</th>
                            <th class="py-3 px-4">Immeuble</th>
                            <th class="py-3 px-4">Date</th>
                            <th class="py-3 px-6 text-right">Montant</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        <?php if (empty($recentDepenses)): ?>
                            <tr>
                                <td colspan="4" class="py-12 text-center text-slate-400 text-sm">
                                    <svg class="w-6 h-6 mx-auto mb-2 text-slate-300" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                    </svg>
                                    <p class="text-sm font-medium text-slate-600">Aucune dépense enregistrée</p>
                                    <p class="text-xs text-slate-400 mt-1">Les factures et règlements apparaîtront ici.</p>
                                    <a href="depenses.php" class="group mt-3 inline-flex items-center gap-1 text-xs font-semibold text-sky-600 transition duration-150 ease-out hover:text-sky-700 active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500/40">
                                        Enregistrer une dépense
                                        <span aria-hidden="true" class="transition-transform duration-150 ease-out group-hover:translate-x-0.5">&rarr;</span>
                                    </a>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($recentDepenses as $depense): ?>
                                <tr class="group hover:bg-slate-50/80 transition-colors duration-150">
                                    <td class="py-3.5 px-6 border-l-2 border-transparent transition-colors duration-150 ease-out group-hover:border-sky-500/60 font-medium text-slate-900">
                                        <?= htmlspecialchars($depense['titre']) ?>
                                    </td>
                                    <td class="py-3.5 px-4 text-slate-500 text-xs">
                                        <?= htmlspecialchars($depense['immeuble_nom'] ?? 'Général') ?>
                                    </td>
                                    <td class="py-3.5 px-4 text-slate-500 text-xs whitespace-nowrap tabular-nums">
                                        <?= date('d/m/Y', strtotime($depense['date_depense'])) ?>
                                    </td>
                                    <td class="py-3.5 px-6 text-right font-semibold text-slate-900 whitespace-nowrap tabular-nums">
                                        <?= number_format($depense['montant'], 2, ',', ' ') ?> €
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Tableau 2 : Derniers Appels de fonds -->
        <div class="bg-white rounded-xl border border-slate-100 shadow-sm overflow-hidden transition duration-200 ease-out hover:border-slate-200/80 hover:-translate-y-0.5 hover:shadow-md flex flex-col">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="font-semibold text-slate-900">Appels de fonds récents</h3>
                    <p class="text-xs text-slate-500 mt-0.5">État des cotisations et avis d'échéance</p>
                </div>
                <a href="appels-fonds.php" class="group inline-flex items-center gap-1 rounded-md text-xs font-semibold text-sky-600 transition-all duration-150 ease-out hover:text-sky-700 active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500/40 focus-visible:ring-offset-2">
                    Voir tout
                    <span aria-hidden="true" class="transition-transform duration-150 ease-out group-hover:translate-x-0.5">&rarr;</span>
                </a>
            </div>
            <div class="overflow-x-auto flex-1">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-slate-500 text-xs font-semibold uppercase tracking-wider border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-6 border-l-2 border-transparent">Titre / Débiteur</th>
                            <th class="py-3 px-4">Échéance</th>
                            <th class="py-3 px-4">Statut</th>
                            <th class="py-3 px-6 text-right">Montant</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        <?php if (empty($recentAppels)): ?>
                            <tr>
                                <td colspan="4" class="py-12 text-center text-slate-400 text-sm">
                                    <svg class="w-6 h-6 mx-auto mb-2 text-slate-300" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                    </svg>
                                    <p class="text-sm font-medium text-slate-600">Aucun appel de fonds enregistré</p>
                                    <p class="text-xs text-slate-400 mt-1">Les appels émis vers les copropriétaires apparaîtront ici.</p>
                                    <a href="appels-fonds.php" class="group mt-3 inline-flex items-center gap-1 text-xs font-semibold text-sky-600 transition duration-150 ease-out hover:text-sky-700 active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500/40">
                                        Émettre un appel
                                        <span aria-hidden="true" class="transition-transform duration-150 ease-out group-hover:translate-x-0.5">&rarr;</span>
                                    </a>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($recentAppels as $appel): 
                                $statutLabels = [
                                    'paye'       => ['label' => 'Payé', 'class' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
                                    'en_attente' => ['label' => 'En attente', 'class' => 'bg-amber-50 text-amber-700 border-amber-200'],
                                    'en_retard'  => ['label' => 'En retard', 'class' => 'bg-rose-50 text-rose-700 border-rose-200'],
                                    'annule'     => ['label' => 'Annulé', 'class' => 'bg-slate-100 text-slate-600 border-slate-200']
                                ];
                                $badge = $statutLabels[$appel['statut']] ?? ['label' => $appel['statut'], 'class' => 'bg-slate-100 text-slate-600 border-slate-200'];
                            ?>
                                <tr class="group hover:bg-slate-50/80 transition-colors duration-150">
                                    <td class="py-3.5 px-6 border-l-2 border-transparent transition-colors duration-150 ease-out group-hover:border-sky-500/60">
                                        <div class="font-medium text-slate-900"><?= htmlspecialchars($appel['titre']) ?></div>
                                        <div class="text-xs text-slate-500"><?= htmlspecialchars(($appel['prenom'] ?? '') . ' ' . ($appel['nom'] ?? '')) ?></div>
                                    </td>
                                    <td class="py-3.5 px-4 text-slate-500 text-xs whitespace-nowrap tabular-nums">
                                        <?= date('d/m/Y', strtotime($appel['date_echeance'])) ?>
                                    </td>
                                    <td class="py-3.5 px-4 whitespace-nowrap">
                                        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-xs font-medium border <?= $badge['class'] ?>">
                                            <span class="w-1.5 h-1.5 rounded-full bg-current opacity-70" aria-hidden="true"></span>
                                            <?= $badge['label'] ?>
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-6 text-right font-semibold text-slate-900 whitespace-nowrap tabular-nums">
                                        <?= number_format($appel['montant'], 2, ',', ' ') ?> €
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
