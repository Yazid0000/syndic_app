<?php
require_once __DIR__ . '/includes/auth.php';
exigerRole(['ADMIN', 'SYNDIC']);
$pageTitle = 'Immeubles';
require_once __DIR__ . '/config/database.php';

$immeubles = [];
$dbConnected = true;
$dbError = null;

// Messages flash en session
$flashSuccess = $_SESSION['flash_success'] ?? null;
unset($_SESSION['flash_success']);

// Récupération des immeubles avec statistiques de lots et tantièmes
try {
    $pdo = getPDO();
    $stmt = $pdo->prepare("
        SELECT 
            i.id,
            i.nom,
            i.adresse,
            i.code_postal,
            i.ville,
            i.nombre_etages,
            (SELECT COUNT(*) FROM `lots` l WHERE l.immeuble_id = i.id) AS nb_lots_reel,
            (SELECT COALESCE(SUM(l.tantiemes), 0) FROM `lots` l WHERE l.immeuble_id = i.id) AS total_tantiemes
        FROM `immeubles` i
        ORDER BY i.nom ASC
    ");
    $stmt->execute();
    $immeubles = $stmt->fetchAll();
} catch (PDOException $e) {
    $dbConnected = false;
    $dbError = $e->getMessage();
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-7xl mx-auto space-y-8">
    <!-- Message flash -->
    <?php if ($flashSuccess): ?>
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800 flex items-start justify-between gap-3 shadow-sm">
            <div class="flex items-center gap-2.5">
                <svg class="w-5 h-5 text-emerald-600 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span><?= $flashSuccess ?></span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-800 text-xs font-semibold transition-all duration-150 ease-out active:scale-95">
                Fermer
            </button>
        </div>
    <?php endif; ?>

    <?php if (!$dbConnected): ?>
        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-amber-800 text-sm">
            <p class="font-semibold">Information base de données :</p>
            <p class="mt-1 text-amber-700">Impossible de charger les immeubles. Vérifiez votre configuration MySQL.</p>
        </div>
    <?php endif; ?>

    <!-- En-tête de section -->
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold tracking-tight text-slate-900">Gestion des Immeubles</h2>
            <p class="text-sm text-slate-500 mt-0.5">Administrez le parc immobilier de copropriété sous gestion.</p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <p class="text-xs text-slate-500">Total : <span class="text-sm font-semibold tabular-nums text-slate-900"><?= count($immeubles) ?></span> immeuble(s)</p>
            <a href="ajouter-immeuble.php" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg text-sm font-semibold text-white bg-sky-600 shadow-sm transition duration-150 ease-out hover:bg-sky-700 hover:shadow-md hover:-translate-y-0.5 active:translate-y-0 active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-indigo-500">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                </svg>
                Nouvel immeuble
            </a>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-100 shadow-sm overflow-hidden transition duration-200 ease-out hover:border-slate-200/80 hover:-translate-y-0.5 hover:shadow-md">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h3 class="font-semibold text-slate-900">Parc des copropriétés</h3>
                <p class="text-xs text-slate-500 mt-0.5">Liste des résidences et caractéristiques</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-slate-500 text-xs font-semibold uppercase tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="py-3 px-6 border-l-2 border-transparent">Immeuble</th>
                        <th class="py-3 px-6">Adresse</th>
                        <th class="py-3 px-4 text-center">Étages</th>
                        <th class="py-3 px-4 text-center">Lots</th>
                        <th class="py-3 px-6 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    <?php if (empty($immeubles)): ?>
                        <tr>
                            <td colspan="5" class="py-12 text-center text-slate-400">
                                <div class="max-w-xs mx-auto">
                                    <svg class="w-10 h-10 mx-auto text-slate-300 mb-3" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                                    </svg>
                                    <p class="text-sm font-medium text-slate-600">Aucun immeuble enregistré</p>
                                    <p class="text-xs text-slate-400 mt-1">Utilisez le bouton « Nouvel immeuble » pour ajouter une première résidence.</p>
                                    <a href="ajouter-immeuble.php" class="mt-3 inline-flex items-center gap-1 text-xs font-semibold text-sky-600 transition duration-150 ease-out hover:text-sky-700 active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500/40">
                                        Ajouter un immeuble
                                        <span aria-hidden="true">&rarr;</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($immeubles as $imm): ?>
                            <tr class="group hover:bg-slate-50/80 transition-colors duration-150">
                                <!-- Immeuble -->
                                <td class="py-3.5 px-6 whitespace-nowrap border-l-2 border-transparent transition-colors duration-150 ease-out group-hover:border-sky-500/60">
                                    <div class="flex items-center gap-3">
                                        <div class="w-9 h-9 rounded-lg bg-sky-50 border border-sky-100 text-sky-600 flex items-center justify-center font-bold text-xs">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                                            </svg>
                                        </div>
                                        <div>
                                            <span class="font-semibold text-slate-900 block"><?= htmlspecialchars($imm['nom']) ?></span>
                                            <span class="text-xs text-slate-400">Réf. #<?= (int)$imm['id'] ?></span>
                                        </div>
                                    </div>
                                </td>

                                <!-- Adresse -->
                                <td class="py-3.5 px-6 text-slate-600 text-xs">
                                    <div><?= htmlspecialchars($imm['adresse']) ?></div>
                                    <div class="text-slate-400 mt-0.5">
                                        <?= htmlspecialchars(trim(($imm['code_postal'] ?? '') . ' ' . ($imm['ville'] ?? ''))) ?>
                                    </div>
                                </td>

                                <!-- Nombre d'étages -->
                                <td class="py-3.5 px-4 text-center whitespace-nowrap tabular-nums">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium bg-slate-100 text-slate-800 border border-slate-200">
                                        <?= (int)$imm['nombre_etages'] ?> étage<?= (int)$imm['nombre_etages'] > 1 ? 's' : '' ?>
                                    </span>
                                </td>

                                <!-- Nombre de lots -->
                                <td class="py-3.5 px-4 text-center whitespace-nowrap tabular-nums">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-sky-50 text-sky-700 border border-sky-200">
                                        <?= (int)$imm['nb_lots_reel'] ?> lot<?= (int)$imm['nb_lots_reel'] > 1 ? 's' : '' ?>
                                    </span>
                                </td>

                                <!-- Actions -->
                                <td class="py-3.5 px-6 text-right whitespace-nowrap">
                                    <a href="lots.php?immeuble_id=<?= (int)$imm['id'] ?>" class="inline-flex items-center gap-1 text-xs font-semibold text-sky-600 hover:text-sky-800 transition-all duration-150 ease-out">
                                        <span>Voir lots</span>
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                                        </svg>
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

<?php require_once __DIR__ . '/includes/footer.php'; ?>
