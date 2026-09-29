<?php
/**
 * Onglet Vue d'ensemble (KPI, synthèse financière & raccourcis clés)
 */
?>
<div class="space-y-8">
    <!-- KPI Synthèse Financière -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        <div class="bg-white rounded-lg border border-slate-200/80 p-6 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total Appelé</span>
                <span class="p-2.5 rounded-lg bg-slate-100 text-slate-500">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l4-2 4 2 4-2 4 2z"/>
                    </svg>
                </span>
            </div>
            <div class="mt-4 text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900 tabular-nums">
                <?= number_format($totaux['appele'], 2, ',', ' ') ?> <span class="text-sm font-semibold text-slate-400">€</span>
            </div>
            <p class="text-xs text-slate-500 mt-1">Cumul des cotisations et charges</p>
        </div>

        <div class="bg-white rounded-lg border border-slate-200/80 p-6 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total Réglé</span>
                <span class="p-2.5 rounded-lg bg-emerald-50 text-emerald-600">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                    </svg>
                </span>
            </div>
            <div class="mt-4 text-2xl sm:text-3xl font-extrabold tracking-tight text-emerald-600 tabular-nums">
                <?= number_format($totaux['regle'], 2, ',', ' ') ?> <span class="text-sm font-semibold text-emerald-500">€</span>
            </div>
            <p class="text-xs text-slate-500 mt-1">Versements validés par le syndic</p>
        </div>

        <div class="bg-white rounded-lg border border-slate-200/80 p-6 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Solde de compte</span>
                <span class="p-2.5 rounded-lg <?= $solde < 0 ? 'bg-rose-50 text-rose-600' : 'bg-emerald-50 text-emerald-600' ?>">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </span>
            </div>
            <div class="mt-4 flex items-baseline gap-2">
                <span class="text-2xl sm:text-3xl font-extrabold tracking-tight tabular-nums <?= $solde < 0 ? 'text-rose-600' : 'text-slate-900' ?>">
                    <?= number_format(abs($solde), 2, ',', ' ') ?> <span class="text-sm font-semibold text-slate-400">€</span>
                </span>
            </div>
            <p class="text-xs font-semibold mt-1 <?= $solde < 0 ? 'text-rose-600' : 'text-emerald-600' ?>">
                <?= $solde < 0 ? 'Restant dû à régler' : 'Compte à jour (aucun retard)' ?>
            </p>
        </div>

        <div class="bg-white rounded-lg border border-slate-200/80 p-6 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Patrimoine géré</span>
                <span class="p-2.5 rounded-lg bg-sky-50 text-sky-600">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                    </svg>
                </span>
            </div>
            <div class="mt-4 text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900 tabular-nums">
                <?= count($lots) ?> <span class="text-sm font-semibold text-slate-400">lot<?= count($lots) > 1 ? 's' : '' ?></span>
            </div>
            <p class="text-xs text-slate-500 mt-1 tabular-nums"><?= number_format($totalTantiemes, 0, ',', ' ') ?> tantièmes au total</p>
        </div>
    </div>

    <!-- Deux blocs d'accès rapide avec listes aérées -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Derniers mouvements financiers -->
        <div class="bg-white rounded-lg border border-slate-200/80 p-6 sm:p-7 shadow-sm flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Dernières opérations financières</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Appels récents et derniers paiements reçus</p>
                    </div>
                    <a href="<?= urlApp('proprietaire/mes-finances.php') ?>" class="text-xs font-semibold text-sky-600 hover:text-sky-700 inline-flex items-center gap-1 active:scale-95 transition-transform duration-150 ease-out">
                        Voir tout
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                    </button>
                </div>

                <div class="mt-4 divide-y divide-slate-100">
                    <?php
                    $derniersAppels = array_slice($appels, 0, 3);
                    if (empty($derniersAppels)):
                    ?>
                        <?php
                        $etatVideTitre = 'Aucun appel de fonds enregistré';
                        $etatVideDetail = 'Les échéances de charges apparaîtront ici.';
                        $etatVideIcone = 'M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l4-2 4 2 4-2 4 2z';
                        require __DIR__ . '/../../includes/etat-vide.php';
                        ?>
                    <?php else: ?>
                        <?php foreach ($derniersAppels as $app):
                            $statutInfo = infosStatutAppel($app['statut']);
                        ?>
                            <div class="py-3.5 px-2 rounded-lg flex items-center justify-between gap-3 hover:bg-slate-50/80 transition-colors duration-150 ease-out">
                                <div class="min-w-0">
                                    <p class="text-xs font-bold text-slate-800 truncate"><?= htmlspecialchars($app['titre']) ?></p>
                                    <p class="text-[11px] text-slate-400 mt-0.5 tabular-nums">Échéance le <?= date('d/m/Y', strtotime($app['date_echeance'])) ?></p>
                                </div>
                                <div class="flex items-center gap-3">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold border <?= $statutInfo['badge'] ?>">
                                        <?= htmlspecialchars($statutInfo['label']) ?>
                                    </span>
                                    <span class="font-bold text-xs text-slate-900 whitespace-nowrap tabular-nums">
                                        <?= number_format((float)$app['montant'], 2, ',', ' ') ?> €
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <div class="mt-4 pt-4 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                <span>Total réglé à ce jour :</span>
                <span class="font-bold text-emerald-600 tabular-nums"><?= number_format($totaux['regle'], 2, ',', ' ') ?> €</span>
            </div>
        </div>

        <!-- Aperçu de vos biens principaux -->
        <div class="bg-white rounded-lg border border-slate-200/80 p-6 sm:p-7 shadow-sm flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Vos biens immobiliers</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Lots privatifs rattachés à votre profil</p>
                    </div>
                    <a href="<?= urlApp('proprietaire/mes-biens.php') ?>" class="text-xs font-semibold text-sky-600 hover:text-sky-700 inline-flex items-center gap-1 active:scale-95 transition-transform duration-150 ease-out">
                        Voir les <?= count($lots) ?> lots
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                    </a>
                </div>

                <div class="mt-4 space-y-3">
                    <?php
                    $lotsApercu = array_slice($lots, 0, 3);
                    if (empty($lotsApercu)):
                    ?>
                        <?php
                        $etatVideTitre = 'Aucun lot rattaché pour l\'instant';
                        $etatVideDetail = 'Votre syndic doit vous associer à un lot pour que ses détails apparaissent.';
                        $etatVideIcone = 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4';
                        require __DIR__ . '/../../includes/etat-vide.php';
                        ?>
                    <?php else: ?>
                        <?php foreach ($lotsApercu as $lotItem): ?>
                            <div class="p-3.5 rounded-lg border border-slate-100 bg-slate-50/60 hover:bg-slate-100/70 flex items-center justify-between gap-3 transition-colors duration-150 ease-out">
                                <div class="flex items-center gap-3">
                                    <span class="p-2 rounded-lg bg-sky-100 text-sky-700">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                                        </svg>
                                    </span>
                                    <div>
                                        <p class="text-xs font-bold text-slate-900"><?= htmlspecialchars($lotItem['numero']) ?> &middot; <?= htmlspecialchars(libelleTypeLot($lotItem['type'])) ?></p>
                                        <p class="text-[11px] text-slate-400"><?= htmlspecialchars($lotItem['immeuble_nom']) ?> (<?= htmlspecialchars($lotItem['ville']) ?>)</p>
                                    </div>
                                </div>
                                <span class="text-xs font-bold text-slate-700 bg-white px-2.5 py-1 rounded-lg border border-slate-200 tabular-nums">
                                    <?= number_format((int)$lotItem['tantiemes'], 0, ',', ' ') ?> / 1000
                                </span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <div class="mt-4 pt-4 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                <span>Immeuble principal</span>
                <span class="font-medium text-slate-800"><?= htmlspecialchars($immeublePrincipal) ?></span>
            </div>
        </div>
    </div>
</div>