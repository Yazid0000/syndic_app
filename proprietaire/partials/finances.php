<?php
/**
 * Onglet Paiements & Finances (Appels de fonds avec avis PDF & Historique des règlements avec quittances)
 */
?>
<div class="space-y-8">
    <!-- Mini KPI finances -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
        <div class="bg-white rounded-lg border border-slate-200/80 p-5 shadow-sm">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total Appelé</span>
            <div class="mt-2 text-2xl font-extrabold text-slate-900 tabular-nums"><?= number_format($totaux['appele'], 2, ',', ' ') ?> €</div>
            <p class="text-xs text-slate-500 mt-1 tabular-nums"><?= count($appels) ?> appel(s) émis</p>
        </div>
        <div class="bg-white rounded-lg border border-slate-200/80 p-5 shadow-sm">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total Versé</span>
            <div class="mt-2 text-2xl font-extrabold text-emerald-600 tabular-nums"><?= number_format($totaux['regle'], 2, ',', ' ') ?> €</div>
            <p class="text-xs text-slate-500 mt-1 tabular-nums"><?= count($paiements) ?> règlement(s) enregistré(s)</p>
        </div>
        <div class="bg-white rounded-lg border border-slate-200/80 p-5 shadow-sm">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Solde Débiteur / Créditeur</span>
            <div class="mt-2 text-2xl font-extrabold tabular-nums <?= $solde < 0 ? 'text-rose-600' : 'text-slate-900' ?>">
                <?= number_format(abs($solde), 2, ',', ' ') ?> €
            </div>
            <p class="text-xs font-semibold mt-1 <?= $solde < 0 ? 'text-rose-600' : 'text-emerald-600' ?>">
                <?= $solde < 0 ? 'Reste à régler au syndic' : 'Compte à jour' ?>
            </p>
        </div>
    </div>

    <!-- Deux tables aérées pour les appels et les paiements -->
    <div class="grid grid-cols-1 xl:grid-cols-2 gap-8">
        <!-- Appels de fonds -->
        <div class="bg-white rounded-lg border border-slate-200/80 shadow-sm overflow-hidden flex flex-col">
            <div class="p-6 border-b border-slate-100 flex items-center justify-between bg-slate-50/40">
                <div>
                    <h3 class="font-bold text-slate-900 text-base">Appels de fonds & cotisations</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Échéances de charges trimestrielles et travaux votés</p>
                </div>
                <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-slate-100 text-slate-700 border border-slate-200 tabular-nums">
                    <?= count($appels) ?> appel<?= count($appels) > 1 ? 's' : '' ?>
                </span>
            </div>

            <div class="overflow-x-auto flex-1">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-slate-500 text-xs uppercase font-semibold border-b border-slate-200/80">
                        <tr>
                            <th class="py-3.5 px-6">Intitulé</th>
                            <th class="py-3.5 px-3">Échéance</th>
                            <th class="py-3.5 px-3">Statut</th>
                            <th class="py-3.5 px-4 text-right">Montant</th>
                            <th class="py-3.5 px-5 text-center">Avis PDF</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        <?php if (empty($appels)): ?>
                            <?php
                            $etatVideTitre = 'Aucun appel de fonds pour le moment';
                            $etatVideDetail = 'Les échéances de charges vous seront adressées ici.';
                            $etatVideIcone = 'M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l4-2 4 2 4-2 4 2z';
                            $etatVideDansTable = true;
                            $etatVideColspan = 5;
                            require __DIR__ . '/../../includes/etat-vide.php';
                            ?>
                        <?php else: ?>
                            <?php foreach ($appels as $appel):
                                $statutInfo = infosStatutAppel($appel['statut']);
                            ?>
                                <tr class="hover:bg-slate-50/80 transition-colors duration-150 ease-out">
                                    <td class="py-4 px-6">
                                        <div class="font-bold text-slate-900"><?= htmlspecialchars($appel['titre']) ?></div>
                                        <div class="text-[11px] text-slate-400 mt-0.5">Émis le <?= date('d/m/Y', strtotime($appel['date_emission'])) ?></div>
                                    </td>
                                    <td class="py-4 px-3 text-xs text-slate-600 whitespace-nowrap tabular-nums">
                                        <?= date('d/m/Y', strtotime($appel['date_echeance'])) ?>
                                    </td>
                                    <td class="py-4 px-3 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border <?= $statutInfo['badge'] ?>">
                                            <?= htmlspecialchars($statutInfo['label']) ?>
                                        </span>
                                    </td>
                                    <td class="py-4 px-4 text-right font-bold text-slate-900 whitespace-nowrap tabular-nums">
                                        <?= number_format((float) $appel['montant'], 2, ',', ' ') ?> €
                                    </td>
                                    <td class="py-4 px-5 text-center whitespace-nowrap">
                                        <a href="<?= urlApp('proprietaire/avis.php?id=' . (int)$appel['id']) ?>" target="_blank" title="Voir l'avis d'échéance officiel" class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-xs font-medium text-sky-700 bg-sky-50 hover:bg-sky-100 border border-sky-200 transition duration-150 ease-out active:scale-95">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                            </svg>
                                            Avis
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Règlements & Quittances -->
        <div class="bg-white rounded-lg border border-slate-200/80 shadow-sm overflow-hidden flex flex-col">
            <div class="p-6 border-b border-slate-100 flex items-center justify-between bg-slate-50/40">
                <div>
                    <h3 class="font-bold text-slate-900 text-base">Historique des règlements</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Versements reçus & quittances de paiement téléchargeables</p>
                </div>
                <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-slate-100 text-slate-700 border border-slate-200 tabular-nums">
                    <?= count($paiements) ?> règlement<?= count($paiements) > 1 ? 's' : '' ?>
                </span>
            </div>

            <div class="overflow-x-auto flex-1">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-slate-500 text-xs uppercase font-semibold border-b border-slate-200/80">
                        <tr>
                            <th class="py-3.5 px-6">Date</th>
                            <th class="py-3.5 px-3">Mode</th>
                            <th class="py-3.5 px-3">Référence</th>
                            <th class="py-3.5 px-4 text-right">Montant</th>
                            <th class="py-3.5 px-5 text-center">Quittance</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        <?php if (empty($paiements)): ?>
                            <?php
                            $etatVideTitre = 'Aucun versement enregistré pour le moment';
                            $etatVideDetail = 'Vos quittances apparaîtront ici après chaque règlement.';
                            $etatVideIcone = 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z';
                            $etatVideDansTable = true;
                            $etatVideColspan = 5;
                            require __DIR__ . '/../../includes/etat-vide.php';
                            ?>
                        <?php else: ?>
                            <?php foreach ($paiements as $paiement):
                                $modeInfo = infosModePaiement($paiement['mode_paiement']);
                            ?>
                                <tr class="hover:bg-slate-50/80 transition-colors duration-150 ease-out">
                                    <td class="py-4 px-6">
                                        <div class="font-bold text-slate-900 tabular-nums"><?= date('d/m/Y', strtotime($paiement['date_paiement'])) ?></div>
                                        <div class="text-[11px] text-slate-400 mt-0.5"><?= htmlspecialchars($paiement['appel_titre'] ?? 'Charges générales') ?></div>
                                    </td>
                                    <td class="py-4 px-3 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold border <?= $modeInfo['badge'] ?>">
                                            <?= htmlspecialchars($modeInfo['label']) ?>
                                        </span>
                                    </td>
                                    <td class="py-4 px-3 text-xs font-mono text-slate-500 whitespace-nowrap">
                                        <?= htmlspecialchars($paiement['reference'] ?? '—') ?>
                                    </td>
                                    <td class="py-4 px-4 text-right font-bold text-emerald-600 whitespace-nowrap tabular-nums">
                                        <?= number_format((float) $paiement['montant'], 2, ',', ' ') ?> €
                                    </td>
                                    <td class="py-4 px-5 text-center whitespace-nowrap">
                                        <a href="<?= urlApp('proprietaire/recu.php?id=' . (int)$paiement['id']) ?>" target="_blank" title="Imprimer la quittance de paiement" class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-xs font-medium text-emerald-700 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 transition duration-150 ease-out active:scale-95">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                            </svg>
                                            Reçu
                                        </a>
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