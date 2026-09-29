<?php
/**
 * Onglet Mes Biens (Lots, tantièmes, caractéristiques, copropriété)
 */
?>
<div class="space-y-6">
    <!-- En-tête de section aéré -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white rounded-lg border border-slate-200/80 p-6 shadow-sm">
        <div>
            <h2 class="text-lg font-bold tracking-tight text-slate-900">Mes biens immobiliers</h2>
            <p class="text-xs text-slate-500 mt-1">Détail des appartements, parkings, caves et lots privatifs rattachés à votre profil</p>
        </div>
        <div class="flex items-center gap-2">
            <span class="text-xs font-semibold px-3 py-1.5 rounded-lg bg-slate-100 text-slate-700 border border-slate-200">
                <?= count($lots) ?> lot<?= count($lots) > 1 ? 's' : '' ?> détenu<?= count($lots) > 1 ? 's' : '' ?>
            </span>
            <span class="text-xs font-semibold px-3 py-1.5 rounded-lg bg-sky-50 text-sky-700 border border-sky-200 tabular-nums">
                <?= number_format($totalTantiemes, 0, ',', ' ') ?> / 1000 tantièmes
            </span>
        </div>
    </div>

    <!-- Grille de lots avec espacements généreux et cartes modernes -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <?php if (empty($lots)): ?>
            <div class="col-span-full bg-white rounded-lg border border-slate-200/80 p-12 text-center text-sm text-slate-500 shadow-sm">
                <svg class="w-12 h-12 mx-auto text-slate-300 mb-3" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                </svg>
                Aucun lot ne vous est rattaché pour le moment.
            </div>
        <?php else: ?>
            <?php foreach ($lots as $lot): ?>
                <div class="bg-white rounded-lg border border-slate-200/80 p-6 shadow-sm flex flex-col justify-between group">
                    <div>
                        <div class="flex items-start justify-between gap-3 pb-4 border-b border-slate-100">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="w-2.5 h-2.5 rounded-full bg-sky-500 group-hover:scale-125 transition-transform duration-150 ease-out"></span>
                                    <h3 class="font-bold text-slate-900 text-lg"><?= htmlspecialchars($lot['numero']) ?></h3>
                                </div>
                                <p class="text-xs text-slate-500 mt-1 font-medium"><?= htmlspecialchars($lot['immeuble_nom']) ?> &middot; <?= htmlspecialchars($lot['ville']) ?></p>
                            </div>
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold border bg-sky-50 text-sky-700 border-sky-200">
                                <?= htmlspecialchars(libelleTypeLot($lot['type'])) ?>
                            </span>
                        </div>

                        <dl class="mt-5 grid grid-cols-3 gap-2 p-3 sm:gap-3 sm:p-4 rounded-lg bg-slate-50/80 border border-slate-100 text-xs">
                            <div>
                                <dt class="text-slate-400 font-medium">Étage</dt>
                                <dd class="mt-1 font-bold text-slate-800 text-sm"><?= $lot['etage'] !== null ? ($lot['etage'] == 0 ? 'RDC' : (int) $lot['etage']) : '—' ?></dd>
                            </div>
                            <div>
                                <dt class="text-slate-400 font-medium">Tantièmes</dt>
                                <dd class="mt-1 font-bold text-slate-800 text-sm tabular-nums"><?= number_format((int) $lot['tantiemes'], 0, ',', ' ') ?> / 1000</dd>
                            </div>
                            <div>
                                <dt class="text-slate-400 font-medium">Superficie</dt>
                                <dd class="mt-1 font-bold text-slate-800 text-sm tabular-nums"><?= $lot['superficie'] !== null ? number_format((float) $lot['superficie'], 1, ',', ' ') . ' m²' : '—' ?></dd>
                            </div>
                        </dl>

                        <div class="mt-4 text-xs text-slate-500 space-y-1">
                            <p class="flex items-center gap-2">
                                <span class="text-slate-400">Adresse :</span>
                                <span class="text-slate-700 font-medium truncate"><?= htmlspecialchars($lot['immeuble_adresse'] ?? '—') ?></span>
                            </p>
                        </div>
                    </div>

                    <div class="mt-5 pt-4 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                        <span class="inline-flex items-center gap-1.5 text-slate-600 font-medium">
                            <svg class="w-3.5 h-3.5 text-emerald-600" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                            </svg>
                            Actif en copropriété
                        </span>
                        <span class="font-mono text-[11px] text-slate-400">Réf #<?= (int)$lot['id'] ?></span>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>