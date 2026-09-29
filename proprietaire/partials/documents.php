<?php
/**
 * Onglet Documents & Assemblées (Transparence des dépenses, PV d'AG, Règlement)
 */
?>
<div class="space-y-8">
    <!-- En-tête informatif -->
    <div class="bg-gradient-to-r from-sky-900 via-slate-800 to-slate-900 rounded-lg p-6 sm:p-7 text-white shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-sky-500/20 text-sky-300 border border-sky-400/20 mb-2">
                <span class="w-1.5 h-1.5 rounded-full bg-sky-400"></span>
                Transparence & Gouvernance
            </div>
            <h3 class="text-lg font-bold text-white">Documents réglementaires & Dépenses de copropriété</h3>
            <p class="text-xs text-slate-300 mt-1 max-w-xl">Consultez en temps réel les PV d'Assemblées Générales, les attestations légales et l'historique des dépenses de la résidence <span class="font-semibold text-white"><?= htmlspecialchars($immeublePrincipal) ?></span>.</p>
        </div>
        <div class="flex-shrink-0">
            <span class="px-3.5 py-2 rounded-lg bg-white/10 text-xs font-semibold text-white border border-white/15 inline-block">
                Exercice <?= date('Y') ?>
            </span>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Dépenses récentes de l'immeuble (Transparence financière) -->
        <div class="lg:col-span-2 bg-white rounded-lg border border-slate-200/80 p-6 sm:p-7 shadow-sm flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                    <div>
                        <h4 class="font-bold text-slate-900 text-base">Dépenses & travaux de la résidence</h4>
                        <p class="text-xs text-slate-500 mt-0.5">Dernières dépenses d'exploitation et contrats de maintenance</p>
                    </div>
                    <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-slate-100 text-slate-700">
                        <?= htmlspecialchars($immeublePrincipal) ?>
                    </span>
                </div>

                <div class="mt-4 divide-y divide-slate-100">
                    <?php if (empty($depensesImmeuble)): ?>
                            <?php
                            $etatVideTitre = 'Aucune dépense récente enregistrée pour votre résidence';
                            $etatVideDetail = 'Le détail de vos charges apparaîtra ici.';
                            $etatVideIcone = 'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z';
                            require __DIR__ . '/../../includes/etat-vide.php';
                            ?>
                    <?php else: ?>
                        <?php foreach ($depensesImmeuble as $depense): ?>
                            <div class="py-4 flex items-center justify-between gap-4 hover:bg-slate-50/80 rounded-lg px-2.5 transition-colors duration-150 ease-out">
                                <div class="min-w-0">
                                    <p class="text-sm font-bold text-slate-900 truncate"><?= htmlspecialchars($depense['titre']) ?></p>
                                    <p class="text-xs text-slate-500 mt-0.5 tabular-nums">
                                        <?= date('d/m/Y', strtotime($depense['date_depense'])) ?> &middot; <?= htmlspecialchars($depense['description'] ?? 'Frais d\'exploitation') ?>
                                        <?php if (!empty($depense['justificatif'])): ?>
                                            &middot; <a href="<?= htmlspecialchars($depense['justificatif']) ?>" target="_blank" rel="noopener" class="font-semibold text-sky-600 hover:text-sky-700 underline decoration-dotted transition-colors duration-150 ease-out">Justificatif</a>
                                        <?php endif; ?>
                                    </p>
                                </div>
                                <div class="text-right whitespace-nowrap">
                                    <span class="text-sm font-extrabold text-slate-900 tabular-nums"><?= number_format((float)$depense['montant'], 2, ',', ' ') ?> €</span>
                                    <span class="block text-[11px] text-slate-400 capitalize"><?= htmlspecialchars(str_replace('_', ' ', $depense['categorie'])) ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <div class="mt-6 pt-4 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
                <span class="flex items-center gap-1.5">
                    <svg class="w-4 h-4 text-emerald-600" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                    Comptabilité certifiée par votre syndic
                </span>
                <span class="text-sky-600 font-medium">Clôture annuelle au 31 décembre</span>
            </div>
        </div>

        <!-- Documents clés de la copropriété (PV d'AG, Règlements) -->
        <div class="bg-white rounded-lg border border-slate-200/80 p-6 sm:p-7 shadow-sm flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between gap-2">
                    <h4 class="font-bold text-slate-900 text-base">Documents & Assemblées</h4>
                    <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-slate-100 text-slate-700 border border-slate-200">
                        <?= count($documentsPublies) ?>
                    </span>
                </div>
                <p class="text-xs text-slate-500 mt-0.5">Pièces réglementaires publiées par votre syndic</p>

                <div class="mt-5 space-y-3.5">
                    <?php if (empty($documentsPublies)): ?>
                            <?php
                            $etatVideTitre = 'Aucun document publié par votre syndic';
                            $etatVideDetail = 'Procès-verbaux, règlements et attestations apparaîtront ici.';
                            $etatVideIcone = 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z';
                            require __DIR__ . '/../../includes/etat-vide.php';
                            ?>
                    <?php else: ?>
                        <?php foreach ($documentsPublies as $document):
                            $typeDocument = infosTypeDocument($document['type']);
                            $adresseDocument = urlConsultationDocument($document);
                        ?>
                            <div class="p-4 rounded-lg border border-slate-200/80 bg-slate-50/60 hover:bg-slate-100/70 transition-colors duration-150 ease-out flex items-center justify-between gap-3 group">
                                <div class="flex items-center gap-3 min-w-0">
                                    <span class="p-2.5 rounded-lg border <?= $typeDocument['badge'] ?> group-hover:scale-110 transition-transform duration-150 ease-out">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                                        </svg>
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-xs font-bold text-slate-900 truncate"><?= htmlspecialchars($document['titre']) ?></p>
                                        <p class="text-[11px] text-slate-400 tabular-nums">
                                            <?= htmlspecialchars($typeDocument['label']) ?> &middot; <?= date('d/m/Y', strtotime($document['date_document'])) ?>
                                            &middot; <?= !empty($document['immeuble_nom']) ? htmlspecialchars($document['immeuble_nom']) : 'Toutes copropriétés' ?>
                                        </p>
                                    </div>
                                </div>
                                <?php if ($adresseDocument !== null): ?>
                                    <a href="<?= htmlspecialchars($adresseDocument) ?>" target="_blank" rel="noopener" class="shrink-0 text-xs font-semibold text-sky-600 group-hover:text-sky-700 active:scale-95 transition duration-150 ease-out">Consulter</a>
                                <?php else: ?>
                                    <span class="shrink-0 text-xs font-medium text-slate-400">Sur demande</span>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <p class="text-[11px] text-slate-400 mt-6 pt-4 border-t border-slate-100 text-center">Besoin d'un duplicata officiel ? Contactez le syndic via l'onglet Réclamations.</p>
        </div>
    </div>
</div>