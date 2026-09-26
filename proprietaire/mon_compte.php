<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/format.php';
exigerRole(['PROPRIETAIRE']);

$pageTitle = 'Mon compte';

$coproprietaire = null;
$lots = [];
$appels = [];
$paiements = [];
$totaux = ['appele' => 0.0, 'regle' => 0.0];
$baseDisponible = true;

try {
    $pdo = getPDO();

    $stmtCopro = $pdo->prepare("
        SELECT `id`, `nom`, `prenom`, `email`, `telephone`, `adresse`
        FROM `coproprietaires`
        WHERE `email` = :email
        LIMIT 1
    ");
    $stmtCopro->execute([':email' => utilisateurConnecte()['email']]);
    $coproprietaire = $stmtCopro->fetch() ?: null;

    if ($coproprietaire !== null) {
        $idCopro = (int) $coproprietaire['id'];

        $stmtLots = $pdo->prepare("
            SELECT l.`numero`, l.`type`, l.`etage`, l.`tantiemes`, l.`superficie`, i.`nom` AS immeuble_nom, i.`ville`
            FROM `lots` l
            JOIN `immeubles` i ON i.`id` = l.`immeuble_id`
            WHERE l.`coproprietaire_id` = :id
            ORDER BY i.`nom` ASC, l.`numero` ASC
        ");
        $stmtLots->execute([':id' => $idCopro]);
        $lots = $stmtLots->fetchAll();

        $stmtAppels = $pdo->prepare("
            SELECT `id`, `titre`, `montant`, `date_emission`, `date_echeance`, `statut`
            FROM `appels_fonds`
            WHERE `coproprietaire_id` = :id
            ORDER BY `date_emission` DESC, `id` DESC
        ");
        $stmtAppels->execute([':id' => $idCopro]);
        $appels = $stmtAppels->fetchAll();

        $stmtPaiements = $pdo->prepare("
            SELECT p.`montant`, p.`date_paiement`, p.`mode_paiement`, p.`reference`, a.`titre` AS appel_titre
            FROM `paiements` p
            LEFT JOIN `appels_fonds` a ON a.`id` = p.`appel_fonds_id`
            WHERE p.`coproprietaire_id` = :id
            ORDER BY p.`date_paiement` DESC, p.`id` DESC
        ");
        $stmtPaiements->execute([':id' => $idCopro]);
        $paiements = $stmtPaiements->fetchAll();

        foreach ($appels as $appel) {
            if ($appel['statut'] !== 'annule') {
                $totaux['appele'] += (float) $appel['montant'];
            }
        }

        foreach ($paiements as $paiement) {
            $totaux['regle'] += (float) $paiement['montant'];
        }
    }
} catch (PDOException $e) {
    $baseDisponible = false;
    error_log('Erreur espace copropriétaire : ' . $e->getMessage());
}

$solde = $totaux['regle'] - $totaux['appele'];

require_once __DIR__ . '/../includes/header.php';
?>
<div class="max-w-7xl mx-auto space-y-8">
    <?php if (!$baseDisponible): ?>
        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
            Vos informations ne peuvent pas être chargées : la connexion à la base de données a échoué.
        </div>
    <?php endif; ?>

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold tracking-tight text-slate-900">Bonjour <?= htmlspecialchars(trim(($coproprietaire['prenom'] ?? '') . ' ' . ($coproprietaire['nom'] ?? ''))) ?: htmlspecialchars(utilisateurConnecte()['prenom']) ?></h2>
            <p class="text-sm text-slate-500 mt-1">Retrouvez vos lots, vos appels de fonds et l'historique de vos règlements.</p>
        </div>
    </div>

    <?php if ($coproprietaire === null): ?>
        <div class="bg-white rounded-xl border border-slate-100 p-6 text-sm text-slate-600">
            <p class="font-semibold text-slate-800">Aucune fiche copropriétaire n'est rattachée à votre compte.</p>
            <p class="mt-1">Votre accès est identifié par l'adresse <span class="font-medium text-slate-800"><?= htmlspecialchars(utilisateurConnecte()['email']) ?></span>. Demandez au syndic de créer une fiche copropriétaire avec cette même adresse pour consulter vos lots et vos appels de fonds.</p>
        </div>
    <?php else: ?>
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
        <div class="bg-white rounded-xl border border-slate-100 p-5 shadow-sm transition-all duration-200 ease-out hover:-translate-y-1 hover:shadow-lg">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total appelé</span>
            <div class="mt-4 text-3xl font-bold tracking-tight text-slate-900"><?= number_format($totaux['appele'], 2, ',', ' ') ?> <span class="text-lg font-medium text-slate-600">€</span></div>
        </div>

        <div class="bg-white rounded-xl border border-slate-100 p-5 shadow-sm transition-all duration-200 ease-out hover:-translate-y-1 hover:shadow-lg">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total réglé</span>
            <div class="mt-4 text-3xl font-bold tracking-tight text-emerald-700"><?= number_format($totaux['regle'], 2, ',', ' ') ?> <span class="text-lg font-medium text-emerald-600">€</span></div>
        </div>

        <div class="bg-white rounded-xl border border-slate-100 p-5 shadow-sm transition-all duration-200 ease-out hover:-translate-y-1 hover:shadow-lg">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Solde</span>
            <div class="mt-4 flex items-baseline gap-2">
                <span class="text-3xl font-bold tracking-tight <?= $solde < 0 ? 'text-rose-700' : 'text-slate-900' ?>"><?= number_format(abs($solde), 2, ',', ' ') ?> <span class="text-lg font-medium text-slate-600">€</span></span>
                <span class="text-xs font-semibold <?= $solde < 0 ? 'text-rose-600' : 'text-emerald-700' ?>"><?= $solde < 0 ? 'restant à régler' : 'à jour' ?></span>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
        <?php if (empty($lots)): ?>
            <div class="sm:col-span-2 lg:col-span-3 bg-white rounded-xl border border-slate-100 p-6 text-sm text-slate-500">Aucun lot ne vous est rattaché pour le moment.</div>
        <?php else: ?>
            <?php foreach ($lots as $lot): ?>
                <div class="bg-white rounded-xl border border-slate-100 p-5 shadow-sm transition-all duration-200 ease-out hover:-translate-y-1 hover:shadow-lg">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="font-semibold text-slate-900"><?= htmlspecialchars($lot['numero']) ?></p>
                            <p class="text-xs text-slate-500 mt-0.5"><?= htmlspecialchars($lot['immeuble_nom']) ?> &middot; <?= htmlspecialchars($lot['ville']) ?></p>
                        </div>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium border bg-slate-100 text-slate-600 border-slate-200"><?= htmlspecialchars(libelleTypeLot($lot['type'])) ?></span>
                    </div>
                    <dl class="mt-4 grid grid-cols-3 gap-3 text-xs">
                        <div>
                            <dt class="text-slate-500">Étage</dt>
                            <dd class="mt-0.5 font-semibold text-slate-800"><?= $lot['etage'] !== null ? (int) $lot['etage'] : '—' ?></dd>
                        </div>
                        <div>
                            <dt class="text-slate-500">Tantièmes</dt>
                            <dd class="mt-0.5 font-semibold text-slate-800"><?= number_format((int) $lot['tantiemes'], 0, ',', ' ') ?></dd>
                        </div>
                        <div>
                            <dt class="text-slate-500">Surface</dt>
                            <dd class="mt-0.5 font-semibold text-slate-800"><?= $lot['superficie'] !== null ? number_format((float) $lot['superficie'], 2, ',', ' ') . ' m²' : '—' ?></dd>
                        </div>
                    </dl>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
        <div class="bg-white rounded-xl border border-slate-100 shadow-sm overflow-hidden transition-shadow duration-200 hover:shadow-md flex flex-col">
            <div class="px-6 py-4 border-b border-slate-100">
                <h3 class="font-semibold text-slate-900">Mes appels de fonds</h3>
                <p class="text-xs text-slate-500 mt-0.5">Cotisations appelées et état des règlements</p>
            </div>
            <div class="overflow-x-auto flex-1">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-slate-500 text-xs uppercase font-medium border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-6">Intitulé</th>
                            <th class="py-3 px-4">Échéance</th>
                            <th class="py-3 px-4">Statut</th>
                            <th class="py-3 px-6 text-right">Montant</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        <?php if (empty($appels)): ?>
                            <tr><td colspan="4" class="py-8 text-center text-slate-400 text-sm">Aucun appel de fonds</td></tr>
                        <?php else: ?>
                            <?php foreach ($appels as $appel):
                                $statutInfo = infosStatutAppel($appel['statut']);
                            ?>
                                <tr class="hover:bg-slate-50/80 transition-colors duration-150">
                                    <td class="py-3.5 px-6">
                                        <div class="font-medium text-slate-900"><?= htmlspecialchars($appel['titre']) ?></div>
                                        <div class="text-xs text-slate-500">Émis le <?= date('d/m/Y', strtotime($appel['date_emission'])) ?></div>
                                    </td>
                                    <td class="py-3.5 px-4 text-xs text-slate-500 whitespace-nowrap"><?= date('d/m/Y', strtotime($appel['date_echeance'])) ?></td>
                                    <td class="py-3.5 px-4 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium border <?= $statutInfo['badge'] ?>"><?= htmlspecialchars($statutInfo['label']) ?></span>
                                    </td>
                                    <td class="py-3.5 px-6 text-right font-semibold text-slate-900 whitespace-nowrap"><?= number_format((float) $appel['montant'], 2, ',', ' ') ?> €</td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-100 shadow-sm overflow-hidden transition-shadow duration-200 hover:shadow-md flex flex-col">
            <div class="px-6 py-4 border-b border-slate-100">
                <h3 class="font-semibold text-slate-900">Mes règlements</h3>
                <p class="text-xs text-slate-500 mt-0.5">Historique des paiements enregistrés par le syndic</p>
            </div>
            <div class="overflow-x-auto flex-1">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-slate-500 text-xs uppercase font-medium border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-6">Date</th>
                            <th class="py-3 px-4">Mode</th>
                            <th class="py-3 px-4">Référence</th>
                            <th class="py-3 px-6 text-right">Montant</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        <?php if (empty($paiements)): ?>
                            <tr><td colspan="4" class="py-8 text-center text-slate-400 text-sm">Aucun règlement enregistré</td></tr>
                        <?php else: ?>
                            <?php foreach ($paiements as $paiement):
                                $modeInfo = infosModePaiement($paiement['mode_paiement']);
                            ?>
                                <tr class="hover:bg-slate-50/80 transition-colors duration-150">
                                    <td class="py-3.5 px-6">
                                        <div class="font-medium text-slate-900"><?= date('d/m/Y', strtotime($paiement['date_paiement'])) ?></div>
                                        <div class="text-xs text-slate-500"><?= htmlspecialchars($paiement['appel_titre'] ?? 'Règlement général') ?></div>
                                    </td>
                                    <td class="py-3.5 px-4 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium border <?= $modeInfo['badge'] ?>"><?= htmlspecialchars($modeInfo['label']) ?></span>
                                    </td>
                                    <td class="py-3.5 px-4 text-xs text-slate-500 whitespace-nowrap"><?= htmlspecialchars($paiement['reference'] ?? '—') ?></td>
                                    <td class="py-3.5 px-6 text-right font-semibold text-emerald-700 whitespace-nowrap"><?= number_format((float) $paiement['montant'], 2, ',', ' ') ?> €</td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>