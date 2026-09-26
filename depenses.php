<?php
require_once __DIR__ . '/includes/auth.php';
exigerRole(['ADMIN', 'SYNDIC']);
$pageTitle = 'Charges & Dépenses';
require_once __DIR__ . '/config/database.php';

$depenses = [];
$immeublesList = [];
$dbConnected = true;
$dbError = null;

// Filtres
$filterImmeuble = isset($_GET['immeuble_id']) && ctype_digit($_GET['immeuble_id']) ? (int)$_GET['immeuble_id'] : null;
$filterCategorie = trim($_GET['categorie'] ?? '');
$search = trim($_GET['q'] ?? '');

$lienAjout = 'ajouter-depense.php?from=depenses';
if ($filterImmeuble) {
    $lienAjout .= '&immeuble_id=' . $filterImmeuble;
}

// Récupération message flash
$flashSuccess = $_SESSION['flash_success'] ?? null;
unset($_SESSION['flash_success']);

require_once __DIR__ . '/includes/categories.php';

// Chargement des immeubles et de la liste des dépenses
try {
    $pdo = getPDO();

    $stmtImm = $pdo->prepare("SELECT `id`, `nom`, `ville` FROM `immeubles` ORDER BY `nom` ASC");
    $stmtImm->execute();
    $immeublesList = $stmtImm->fetchAll();

    // Construction de la requête avec filtres sécurisés
    $sql = "
        SELECT 
            d.id,
            d.titre,
            d.categorie,
            d.montant,
            d.date_depense,
            d.description,
            i.id AS imm_id,
            i.nom AS imm_nom,
            i.ville AS imm_ville
        FROM `depenses` d
        INNER JOIN `immeubles` i ON d.immeuble_id = i.id
        WHERE 1=1
    ";
    $params = [];

    if ($filterImmeuble) {
        $sql .= " AND d.immeuble_id = :filter_immeuble";
        $params[':filter_immeuble'] = $filterImmeuble;
    }

    if ($filterCategorie !== '' && array_key_exists($filterCategorie, $categoriesList)) {
        $sql .= " AND d.categorie = :filter_categorie";
        $params[':filter_categorie'] = $filterCategorie;
    }

    if ($search !== '') {
        $sql .= " AND (d.titre LIKE :s1 OR d.description LIKE :s2 OR i.nom LIKE :s3)";
        $searchParam = '%' . $search . '%';
        $params[':s1'] = $searchParam;
        $params[':s2'] = $searchParam;
        $params[':s3'] = $searchParam;
    }

    $sql .= " ORDER BY d.date_depense DESC, d.id DESC";

    $stmtDepenses = $pdo->prepare($sql);
    $stmtDepenses->execute($params);
    $depenses = $stmtDepenses->fetchAll();

    // Calcul du total cumulé des dépenses affichées
    $totalAffiche = array_sum(array_column($depenses, 'montant'));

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
            <p class="mt-1 text-amber-700">Impossible de charger les dépenses. Vérifiez votre configuration MySQL.</p>
        </div>
    <?php endif; ?>

    <!-- En-tête -->
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold tracking-tight text-slate-900">Charges & Dépenses de Copropriété</h2>
            <p class="text-sm text-slate-500 mt-0.5">Enregistrement et suivi des factures, contrats d'entretien et charges communes.</p>
        </div>
        <div class="flex flex-wrap items-center gap-4">
            <div class="text-right">
                <span class="text-xs text-slate-500 block">Total des charges filtrées</span>
                <span class="text-xl font-bold text-slate-900 tabular-nums"><?= number_format($totalAffiche ?? 0, 2, ',', ' ') ?> €</span>
            </div>
            <p class="text-xs text-slate-500">Total : <span class="text-sm font-semibold tabular-nums text-slate-900"><?= count($depenses) ?></span> opération(s)</p>
            <a href="<?= $lienAjout ?>" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg text-sm font-semibold text-white bg-sky-600 shadow-sm transition duration-150 ease-out hover:bg-sky-700 hover:shadow-md hover:-translate-y-0.5 active:translate-y-0 active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-indigo-500">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                </svg>
                Nouvelle dépense
            </a>
        </div>
    </div>

    <!-- Barre de filtres et recherche -->
    <div class="bg-white p-4 rounded-xl border border-slate-200/70 shadow-sm">
        <form method="GET" action="depenses.php" class="flex flex-wrap items-center gap-3">
            <!-- Filtre immeuble -->
            <select
                name="immeuble_id"
                aria-label="Filtrer par immeuble"
                onchange="this.form.submit()"
                class="h-10 px-3 pr-8 rounded-lg border border-slate-300 text-sm text-slate-700 bg-white transition-colors duration-150 ease-out hover:border-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
            >
                <option value="">Tous les immeubles</option>
                <?php foreach ($immeublesList as $imm): ?>
                    <option value="<?= (int)$imm['id'] ?>" <?= $filterImmeuble === (int)$imm['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($imm['nom']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <!-- Filtre catégorie -->
            <select
                name="categorie"
                aria-label="Filtrer par catégorie"
                onchange="this.form.submit()"
                class="h-10 px-3 pr-8 rounded-lg border border-slate-300 text-sm text-slate-700 bg-white transition-colors duration-150 ease-out hover:border-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
            >
                <option value="">Toutes les catégories</option>
                <?php foreach ($categoriesList as $catKey => $catData): ?>
                    <option value="<?= htmlspecialchars($catKey) ?>" <?= $filterCategorie === $catKey ? 'selected' : '' ?>>
                        <?= htmlspecialchars($catData['label']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <!-- Recherche texte -->
            <div class="relative flex-1 min-w-[200px] max-w-xs">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>
                <input
                    type="text"
                    name="q"
                    aria-label="Rechercher une dépense"
                    value="<?= htmlspecialchars($search) ?>"
                    placeholder="Libellé, description..."
                    class="h-10 w-full pl-9 pr-3.5 rounded-lg border border-slate-300 text-sm placeholder-slate-400 transition-colors duration-150 ease-out hover:border-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                >
            </div>

            <button type="submit" class="h-10 px-3.5 rounded-lg border border-slate-200 bg-white text-slate-700 text-sm font-medium transition duration-150 ease-out hover:bg-slate-50 hover:-translate-y-0.5 hover:shadow-sm active:translate-y-0 active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500/40">
                Filtrer
            </button>
            <?php if ($filterImmeuble || $filterCategorie !== '' || $search !== ''): ?>
                <a href="charges.php" class="inline-flex h-10 items-center gap-1.5 rounded-lg px-3 text-xs font-semibold text-slate-600 transition duration-150 ease-out hover:bg-slate-50 hover:text-slate-900 active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500/40">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                    Réinitialiser
                </a>
            <?php endif; ?>
        </form>
    </div>

    <div class="bg-white rounded-xl border border-slate-100 shadow-sm overflow-hidden transition duration-200 ease-out hover:border-slate-200/80 hover:-translate-y-0.5 hover:shadow-md">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-slate-500 text-xs font-semibold uppercase tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="py-3 px-6 border-l-2 border-transparent">Libellé / Immeuble</th>
                        <th class="py-3 px-4">Catégorie</th>
                        <th class="py-3 px-4 whitespace-nowrap">Date</th>
                        <th class="py-3 px-6 text-right">Montant</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    <?php if (empty($depenses)): ?>
                        <tr>
                            <td colspan="4" class="py-12 text-center text-slate-400">
                                <div class="max-w-xs mx-auto">
                                    <svg class="w-10 h-10 mx-auto text-slate-300 mb-3" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                                    </svg>
                                    <p class="text-sm font-medium text-slate-600">Aucune dépense trouvée</p>
                                    <p class="text-xs text-slate-400 mt-1">Commencez par ajouter une première charge ou ajustez vos critères de recherche.</p>
                                    <a href="<?= $lienAjout ?>" class="mt-3 inline-flex items-center gap-1 text-xs font-semibold text-sky-600 transition duration-150 ease-out hover:text-sky-700 active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500/40">
                                        Ajouter une dépense
                                        <span aria-hidden="true">&rarr;</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($depenses as $dep): 
                            $catInfo = $categoriesList[$dep['categorie']] ?? ['label' => ucfirst($dep['categorie']), 'badge' => 'bg-slate-100 text-slate-700 border-slate-200'];
                        ?>
                            <tr class="group hover:bg-slate-50/80 transition-colors duration-150">
                                <!-- Libellé & Immeuble -->
                                <td class="py-3.5 px-6 border-l-2 border-transparent transition-colors duration-150 ease-out group-hover:border-sky-500/60">
                                    <div class="font-semibold text-slate-900"><?= htmlspecialchars($dep['titre']) ?></div>
                                    <div class="text-xs text-slate-500 mt-0.5 flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5 text-slate-400 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                                        </svg>
                                        <span><?= htmlspecialchars($dep['imm_nom']) ?></span>
                                    </div>
                                    <?php if (!empty($dep['description'])): ?>
                                        <p class="text-xs text-slate-400 mt-1 italic"><?= htmlspecialchars($dep['description']) ?></p>
                                    <?php endif; ?>
                                </td>

                                <!-- Catégorie -->
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium border <?= $catInfo['badge'] ?>">
                                        <?= htmlspecialchars($catInfo['label']) ?>
                                    </span>
                                </td>

                                <!-- Date -->
                                <td class="py-3.5 px-4 text-xs text-slate-500 whitespace-nowrap tabular-nums">
                                    <?= date('d/m/Y', strtotime($dep['date_depense'])) ?>
                                </td>

                                <!-- Montant -->
                                <td class="py-3.5 px-6 text-right whitespace-nowrap font-bold text-slate-900 tabular-nums">
                                    <?= number_format($dep['montant'], 2, ',', ' ') ?> €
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
