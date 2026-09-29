<?php
require_once __DIR__ . '/includes/auth.php';
exigerRole(['ADMIN', 'SYNDIC']);
$pageTitle = 'Lots';
require_once __DIR__ . '/config/database.php';


$lots = [];
$immeublesList = [];
$dbConnected = true;
$dbError = null;

// Filtres
$filterImmeuble = isset($_GET['immeuble_id']) && ctype_digit($_GET['immeuble_id']) ? (int)$_GET['immeuble_id'] : null;
$search = trim($_GET['q'] ?? '');

// Récupération des messages flash
$flashSuccess = $_SESSION['flash_success'] ?? null;
unset($_SESSION['flash_success']);


// Chargement des listes déroulantes (immeubles et copropriétaires)
try {
    $pdo = getPDO();

    $stmtImm = $pdo->prepare("SELECT `id`, `nom`, `ville` FROM `immeubles` ORDER BY `nom` ASC");
    $stmtImm->execute();
    $immeublesList = $stmtImm->fetchAll();

    // Construction de la requête pour la liste des lots
    $sql = "
        SELECT 
            l.id,
            l.numero,
            l.type,
            l.etage,
            l.tantiemes,
            l.superficie,
            i.id AS imm_id,
            i.nom AS imm_nom,
            c.id AS copro_id,
            c.nom AS copro_nom,
            c.prenom AS copro_prenom,
            c.email AS copro_email
        FROM `lots` l
        INNER JOIN `immeubles` i ON l.immeuble_id = i.id
        LEFT JOIN `coproprietaires` c ON l.coproprietaire_id = c.id
        WHERE 1=1
    ";
    $params = [];

    if ($filterImmeuble) {
        $sql .= " AND l.immeuble_id = :filter_immeuble";
        $params[':filter_immeuble'] = $filterImmeuble;
    }

    if ($search !== '') {
        $sql .= " AND (l.numero LIKE :s1 OR c.nom LIKE :s2 OR c.prenom LIKE :s3 OR i.nom LIKE :s4)";
        $searchParam = '%' . $search . '%';
        $params[':s1'] = $searchParam;
        $params[':s2'] = $searchParam;
        $params[':s3'] = $searchParam;
        $params[':s4'] = $searchParam;
    }

    $sql .= " ORDER BY i.nom ASC, l.numero ASC";

    $stmtLots = $pdo->prepare($sql);
    $stmtLots->execute($params);
    $lots = $stmtLots->fetchAll();

} catch (PDOException $e) {
    $dbConnected = false;
    $dbError = $e->getMessage();
    $dbContexte = 'les lots';
    error_log('[lots.php] ' . $e->getMessage());
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-7xl mx-auto space-y-8">
    <!-- Message flash -->
    <?php require_once __DIR__ . '/includes/flash.php'; ?>

    <?php require_once __DIR__ . '/includes/erreur-bdd.php'; ?>
    <!-- En-tête -->
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold tracking-tight text-slate-900">Gestion des Lots & Copropriétés</h2>
            <p class="text-sm text-slate-500 mt-0.5">Répertoire des appartements, parkings, caves et affectation aux copropriétaires.</p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <p class="text-xs text-slate-500"><span class="text-sm font-semibold tabular-nums text-slate-900"><?= count($lots) ?></span> lot(s) affiché(s)</p>
            <a href="ajouter-lot.php<?= $filterImmeuble ? '?immeuble_id=' . $filterImmeuble : '' ?>" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg text-sm font-semibold text-white bg-sky-600 shadow-sm transition duration-150 ease-out hover:bg-sky-700 hover:shadow-md hover:-translate-y-0.5 active:translate-y-0 active:scale-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-sky-500">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                </svg>
                Ajouter un lot
            </a>
        </div>
    </div>
    <!-- Barre de filtrage & recherche -->
    <div class="bg-white p-4 rounded-lg border border-slate-200/70 shadow-sm">
        <form method="GET" action="lots.php" class="recherche-instantanee flex flex-wrap items-center gap-3">
            <!-- Filtre par immeuble -->            <select 
                name="immeuble_id" 
                aria-label="Filtrer par immeuble"
                onchange="this.form.submit()"
                class="h-10 px-3 pr-8 rounded-lg border border-slate-300 text-sm text-slate-700 bg-white transition-colors duration-150 ease-out hover:border-slate-400 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20"
            >
                <option value="">Tous les immeubles</option>
                <?php foreach ($immeublesList as $imm): ?>
                    <option value="<?= (int)$imm['id'] ?>" <?= $filterImmeuble === (int)$imm['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($imm['nom']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <!-- Recherche texte -->
            <div class="relative flex-1 min-w-[200px] max-w-sm">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>                <input 
                    type="text" 
                    name="q" 
                    aria-label="Rechercher un lot"
                    value="<?= htmlspecialchars($search) ?>" 
                    placeholder="Lot, copropriétaire, immeuble..." 
                    class="h-10 w-full pl-9 pr-3.5 rounded-lg border border-slate-300 text-sm placeholder-slate-400 transition-colors duration-150 ease-out hover:border-slate-400 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20"
                >
            </div>
            <button type="submit" class="h-10 px-3.5 rounded-lg border border-slate-200 bg-white text-slate-700 text-sm font-medium transition duration-150 ease-out hover:bg-slate-50 hover:-translate-y-0.5 hover:shadow-sm active:translate-y-0 active:scale-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500/40">
                Filtrer
            </button>
            <?php if ($filterImmeuble || $search !== ''): ?>
                <a href="lots.php" class="inline-flex h-10 items-center gap-1.5 rounded-lg px-3 text-xs font-semibold text-slate-600 transition duration-150 ease-out hover:bg-slate-50 hover:text-slate-900 active:scale-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500/40">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                    Réinitialiser
                </a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Liste des lots -->
    <div class="bg-white rounded-lg border border-slate-100 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">                        <thead class="bg-slate-50 text-slate-500 text-xs font-semibold uppercase tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="py-3 px-6 border-l-2 border-transparent">Lot / Type</th>
                        <th class="py-3 px-4 hidden md:table-cell">Immeuble</th>
                        <th class="py-3 px-6 hidden sm:table-cell">Propriétaire</th>
                        <th class="py-3 px-4 text-center">Tantièmes</th>
                        <th class="py-3 px-4 text-right">Superficie</th>
                    </tr>
                </thead>
                <tbody data-contenu-filtre class="divide-y divide-slate-100 text-slate-700">
                    <?php if (empty($lots)): ?>
                        <?php
                        $etatVideTitre = 'Aucun lot trouvé';
                        $etatVideDetail = 'Créez un nouveau lot depuis la page dédiée.';
                        $etatVideLien = 'ajouter-lot.php' . ($filterImmeuble ? '?immeuble_id=' . $filterImmeuble : '');
                        $etatVideLienTexte = 'Ajouter un lot';
                        $etatVideIcone = 'M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z';
                        $etatVideDansTable = true;
                        $etatVideColspan = 5;
                        require __DIR__ . '/includes/etat-vide.php';
                        ?>
                    <?php else: ?>
                        <?php foreach ($lots as $lot): 
                            $typeLabels = [
                                'appartement'      => ['label' => 'Appartement', 'badge' => 'bg-sky-50 text-sky-700 border-sky-200'],                                        'parking'          => ['label' => 'Parking',     'badge' => 'bg-slate-50 text-slate-700 border-slate-200'],
                                'cave'             => ['label' => 'Cave',        'badge' => 'bg-slate-50 text-slate-700 border-slate-200'],
                                'local_commercial' => ['label' => 'Commerce',    'badge' => 'bg-violet-50 text-violet-700 border-violet-200'],
                                'autre'            => ['label' => 'Autre',       'badge' => 'bg-slate-50 text-slate-600 border-slate-200']
                            ];
                            $badgeInfo = $typeLabels[$lot['type']] ?? ['label' => ucfirst($lot['type']), 'badge' => 'bg-slate-100 text-slate-700 border-slate-200'];
                        ?>                                    <tr class="group hover:bg-slate-50/80 transition-colors duration-150">
                                <!-- Numéro & Type -->
                                <td class="py-3.5 px-6 whitespace-nowrap border-l-2 border-transparent transition-colors duration-150 ease-out group-hover:border-sky-500/60">
                                    <div class="flex items-center gap-2.5">
                                        <span class="font-semibold text-slate-900 tabular-nums"><?= htmlspecialchars($lot['numero']) ?></span>
                                        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-xs font-medium border <?= $badgeInfo['badge'] ?>">
                                            <span class="w-1.5 h-1.5 rounded-full bg-current opacity-70" aria-hidden="true"></span>
                                            <?= $badgeInfo['label'] ?>
                                        </span>
                                    </div>
                                    <?php if ($lot['etage'] !== null): ?>
                                        <span class="text-xs text-slate-400 block mt-0.5">
                                            <?= $lot['etage'] == 0 ? 'RDC' : ($lot['etage'] > 0 ? $lot['etage'] . 'e étage' : 'Sous-sol ' . $lot['etage']) ?>
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <!-- Immeuble -->
                                <td class="py-3.5 px-4 whitespace-nowrap text-xs text-slate-600 font-medium hidden md:table-cell">
                                    <?= htmlspecialchars($lot['imm_nom']) ?>
                                </td>

                                <!-- Copropriétaire -->
                                <td class="py-3.5 px-6 whitespace-nowrap hidden sm:table-cell">
                                    <?php if (!empty($lot['copro_id'])): ?>
                                        <div class="flex items-center gap-2">
                                            <div class="w-6 h-6 rounded-full bg-slate-100 border border-slate-200 text-slate-600 text-xs font-semibold flex items-center justify-center">
                                                <?= mb_strtoupper(mb_substr($lot['copro_prenom'], 0, 1) . mb_substr($lot['copro_nom'], 0, 1)) ?>
                                            </div>
                                            <div>
                                                <span class="font-medium text-slate-900 text-xs block"><?= htmlspecialchars($lot['copro_nom'] . ' ' . $lot['copro_prenom']) ?></span>
                                                <span class="text-slate-400 text-xs"><?= htmlspecialchars($lot['copro_email']) ?></span>
                                            </div>
                                        </div>
                                    <?php else: ?>                                                <span class="inline-flex items-center rounded-lg border border-dashed border-slate-300 bg-slate-50 px-2 py-0.5 text-xs font-medium text-slate-500 italic">
                                            Non attribué
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <!-- Tantièmes -->
                                <td class="py-3.5 px-4 text-center whitespace-nowrap font-medium text-slate-800 text-xs">                                            <span class="inline-block rounded-lg border border-slate-200 bg-slate-50 px-2 py-1 font-mono text-[11px] tabular-nums text-slate-700"><?= (int)$lot['tantiemes'] ?> / 1000</span>
                                </td>

                                <!-- Superficie -->                                        <td class="py-3.5 px-4 text-right whitespace-nowrap text-xs text-slate-600 font-medium tabular-nums">
                                    <?= $lot['superficie'] !== null ? number_format((float)$lot['superficie'], 2, ',', ' ') . ' m²' : '—' ?>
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
