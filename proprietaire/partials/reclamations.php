<?php
/**
 * Onglet Réclamations & Contact Syndic (Formulaire incident, astreinte 24/7, contact référent)
 */
?>
<div class="space-y-8">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Formulaire de demande / incident -->
        <div class="lg:col-span-2 bg-white rounded-lg border border-slate-200/80 p-6 sm:p-8 shadow-sm">
            <div class="flex items-center gap-3.5 mb-6 pb-4 border-b border-slate-100">
                <span class="p-3 rounded-lg bg-sky-50 text-sky-600 border border-sky-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
                    </svg>
                </span>
                <div>
                    <h3 class="font-bold text-slate-900 text-base">Signaler un incident ou ouvrir un ticket</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Demande transmise au gestionnaire de votre copropriété</p>
                </div>
            </div>

            <?php if (!empty($erreursReclamation['general'])): ?>
                <div class="mb-5 rounded-lg border border-rose-200 bg-rose-50/80 p-3.5 text-xs text-rose-800 flex items-start gap-2.5">
                    <svg class="w-4 h-4 text-rose-500 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                    <span><?= htmlspecialchars($erreursReclamation['general']) ?></span>
                </div>
            <?php endif; ?>

            <form action="<?= urlApp('proprietaire/mes-reclamations.php') ?>" method="POST" class="space-y-5">
                <input type="hidden" name="action" value="signalement">
                <?= champCSRF() ?>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <div>
                        <label for="type_demande" class="block text-xs font-semibold text-slate-700 mb-1.5">Nature de la réclamation</label>
                        <select name="type_demande" id="type_demande" required class="w-full text-xs rounded-lg border border-slate-300 px-3.5 py-2.5 bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500 transition-colors duration-150 ease-out">
                            <?php foreach (typesDemande() as $valeurType => $infosType): ?>
                                <option value="<?= $valeurType ?>" <?= $saisieReclamation['type_demande'] === $valeurType ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($infosType['label'] . ($infosType['exemple'] !== '' ? ' (' . $infosType['exemple'] . ')' : '')) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($erreursReclamation['type_demande'])): ?>
                            <p class="mt-1.5 text-[11px] font-medium text-rose-600"><?= htmlspecialchars($erreursReclamation['type_demande']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div>
                        <label for="lot_id" class="block text-xs font-semibold text-slate-700 mb-1.5">Bien concerné</label>
                        <select name="lot_id" id="lot_id" class="w-full text-xs rounded-lg border border-slate-300 px-3.5 py-2.5 bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500 transition-colors duration-150 ease-out">
                            <option value="">Parties communes de l'immeuble</option>
                            <?php foreach ($lots as $l): ?>
                                <option value="<?= (int) $l['id'] ?>" <?= (string) $saisieReclamation['lot_id'] === (string) $l['id'] ? 'selected' : '' ?>>
                                    Lot <?= htmlspecialchars($l['numero'] . ' (' . libelleTypeLot($l['type']) . ')') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($erreursReclamation['lot_id'])): ?>
                            <p class="mt-1.5 text-[11px] font-medium text-rose-600"><?= htmlspecialchars($erreursReclamation['lot_id']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <div>
                    <label for="description" class="block text-xs font-semibold text-slate-700 mb-1.5">Description précise de la situation</label>
                    <textarea name="description" id="description" rows="4" required minlength="10" maxlength="2000" placeholder="Veuillez détailler le lieu exact, l'urgence ou les circonstances constatées..." class="w-full text-xs rounded-lg border border-slate-300 p-3.5 bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500 transition-colors duration-150 ease-out"><?= htmlspecialchars($saisieReclamation['description']) ?></textarea>
                    <?php if (isset($erreursReclamation['description'])): ?>
                        <p class="mt-1.5 text-[11px] font-medium text-rose-600"><?= htmlspecialchars($erreursReclamation['description']) ?></p>
                    <?php endif; ?>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-2">
                    <p class="text-[11px] text-slate-400">Un accusé de réception vous sera instantanément délivré.</p>
                    <button type="submit" class="inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-lg bg-sky-600 hover:bg-sky-500 text-white text-xs font-semibold shadow-md shadow-sky-600/20 hover:shadow-lg hover:-translate-y-0.5 active:translate-y-0 active:scale-95 duration-150 ease-out transition cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                        </svg>
                        Transmettre le signalement
                    </button>
                </div>
            </form>
        </div>

        <!-- Coordonnées & Urgences Syndic -->
        <div class="bg-gradient-to-br from-slate-900 via-slate-850 to-slate-800 text-white rounded-lg p-6 sm:p-8 shadow-sm flex flex-col justify-between border border-slate-700/60">
            <div>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-semibold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 mb-4">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-ping"></span>
                    Gestionnaire de résidence
                </span>

                <h4 class="font-extrabold text-white text-xl"><?= htmlspecialchars(CABINET_SYNDIC['nom']) ?></h4>
                <p class="text-xs text-slate-300 mt-1"><?= htmlspecialchars(CABINET_SYNDIC['sous_titre']) ?></p>
                <?php if ($syndicContact !== null): ?>
                    <p class="text-xs text-slate-300 mt-3">
                        Gestionnaire référent :
                        <span class="font-semibold text-white"><?= htmlspecialchars(trim($syndicContact['prenom'] . ' ' . $syndicContact['nom'])) ?></span>
                    </p>
                <?php endif; ?>

                <div class="mt-8 space-y-5 text-xs">
                    <div class="flex items-center gap-3.5 text-slate-200">
                        <span class="p-2.5 rounded-lg bg-white/10 text-sky-300 flex-shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                            </svg>
                        </span>
                        <div>
                            <span class="text-[11px] text-slate-400 block">Email direct</span>
                            <span class="font-medium"><?= htmlspecialchars($syndicContact['email'] ?? CABINET_SYNDIC['email']) ?></span>
                        </div>
                    </div>

                    <div class="flex items-center gap-3.5 text-slate-200">
                        <span class="p-2.5 rounded-lg bg-white/10 text-emerald-300 flex-shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                            </svg>
                        </span>
                        <div>
                            <span class="text-[11px] text-slate-400 block">Accueil téléphonique</span>
                            <span class="font-medium"><?= htmlspecialchars(CABINET_SYNDIC['telephone'] . ' (' . CABINET_SYNDIC['horaires'] . ')') ?></span>
                        </div>
                    </div>

                    <div class="p-4 rounded-lg bg-rose-500/10 border border-rose-500/20 text-rose-200 text-xs">
                        <div class="flex items-center gap-2 font-bold text-rose-300 mb-1">
                            <svg class="w-4 h-4 text-rose-400 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                            </svg>
                            Astreinte Urgence 24/7 :
                        </div>
                        <p class="font-mono text-white text-base font-bold tracking-wider"><?= htmlspecialchars(CABINET_SYNDIC['astreinte']) ?></p>
                        <p class="text-[11px] text-slate-300 mt-1">Pour fuite d'eau importante, blocage ascenseur ou urgence sécurité.</p>
                    </div>
                </div>
            </div>

            <p class="text-[11px] text-slate-400 mt-8 pt-4 border-t border-slate-700/60">
                <?= CABINET_SYNDIC['mentions'] ?>
            </p>
        </div>
    </div>

    <!-- Suivi des demandes déposées : statut et réponse mis à jour par le syndic -->
    <div class="bg-white rounded-lg border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between gap-3">
            <div>
                <h4 class="font-bold text-slate-900 text-base">Suivi de vos demandes</h4>
                <p class="text-xs text-slate-500 mt-0.5">Historique transmis au gestionnaire de votre copropriété</p>
            </div>
            <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-slate-100 text-slate-700 border border-slate-200">
                <?= count($reclamations) ?> demande<?= count($reclamations) > 1 ? 's' : '' ?>
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-slate-500 text-xs uppercase font-semibold border-b border-slate-200/80">
                    <tr>
                        <th class="py-3.5 px-6">Demande</th>
                        <th class="py-3.5 px-3">Concerne</th>
                        <th class="py-3.5 px-3">Statut</th>
                        <th class="py-3.5 px-6 text-right">Déposée le</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    <?php if (empty($reclamations)): ?>
                        <?php
                        $etatVideTitre = 'Aucune demande déposée pour le moment';
                        $etatVideDetail = 'Utilisez le formulaire ci-dessus pour signaler un incident ou poser une question.';
                        $etatVideIcone = 'M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z';
                        $etatVideDansTable = true;
                        $etatVideColspan = 4;
                        require __DIR__ . '/../../includes/etat-vide.php';
                        ?>
                    <?php else: ?>
                        <?php foreach ($reclamations as $reclamation):
                            $typeReclamation = infosTypeDemande($reclamation['type_demande']);
                            $statutReclamation = infosStatutReclamation($reclamation['statut']);
                        ?>
                            <tr class="hover:bg-slate-50/80 transition-colors duration-150 ease-out align-top">
                                <td class="py-4 px-6">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold border <?= $typeReclamation['badge'] ?>">
                                        <?= htmlspecialchars($typeReclamation['label']) ?>
                                    </span>
                                    <p class="text-xs text-slate-600 mt-2 max-w-xl"><?= nl2br(htmlspecialchars($reclamation['description'])) ?></p>
                                    <?php if (!empty($reclamation['reponse'])): ?>
                                        <p class="mt-2.5 max-w-xl text-xs text-emerald-900 bg-emerald-50/80 border border-emerald-100 rounded-lg px-3.5 py-2.5">
                                            <span class="font-semibold">Réponse du syndic : </span><?= nl2br(htmlspecialchars($reclamation['reponse'])) ?>
                                        </p>
                                    <?php endif; ?>
                                </td>
                                <td class="py-4 px-3 text-xs text-slate-500 whitespace-nowrap">
                                    <?= $reclamation['lot_numero'] !== null ? 'Lot ' . htmlspecialchars($reclamation['lot_numero']) : 'Parties communes' ?>
                                    <span class="block text-[11px] text-slate-400 mt-0.5"><?= htmlspecialchars($reclamation['immeuble_nom'] ?? '—') ?></span>
                                </td>
                                <td class="py-4 px-3 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold border <?= $statutReclamation['badge'] ?>">
                                        <?= htmlspecialchars($statutReclamation['label']) ?>
                                    </span>
                                    <?php if (!empty($reclamation['date_traitement'])): ?>
                                        <span class="block text-[11px] text-slate-400 mt-1">le <?= date('d/m/Y', strtotime($reclamation['date_traitement'])) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-4 px-6 text-right text-xs text-slate-500 whitespace-nowrap">
                                    <?= date('d/m/Y', strtotime($reclamation['date_creation'])) ?>
                                    <span class="block text-[11px] text-slate-400 mt-0.5"><?= date('H:i', strtotime($reclamation['date_creation'])) ?></span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>