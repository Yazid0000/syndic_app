<?php
require_once __DIR__ . '/includes/auth.php';
exigerRole(['ADMIN', 'SYNDIC']);
$pageTitle = 'Appels de fonds';
require_once __DIR__ . '/config/database.php';

$errors = [];

$appelsFonds = [];
$immeublesList = [];
$quotesPartsSimulation = [];
$dbConnected = true;
$dbError = null;

// Filtres
$filterImmeuble = isset($_GET['immeuble_id']) && ctype_digit($_GET['immeuble_id']) ? (int)$_GET['immeuble_id'] : null;
$filterStatut = trim($_GET['statut'] ?? '');
$search = trim($_GET['q'] ?? '');

$lienAjout = 'nouvel-appel.php';
if ($filterImmeuble) {
    $lienAjout .= '?immeuble_id=' . $filterImmeuble;
}

// Messages flash
$flashSuccess = $_SESSION['flash_success'] ?? null;
unset($_SESSION['flash_success']);

// Action rapide de mise à jour du statut (ex: marquer comme payé)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'changer_statut') {
    $appelId = isset($_POST['appel_id']) && ctype_digit($_POST['appel_id']) ? (int)$_POST['appel_id'] : 0;
    $nouveauStatut = trim($_POST['statut'] ?? '');
    $statutsValides = ['en_attente', 'paye', 'en_retard', 'annule'];

    if ($appelId > 0 && in_array($nouveauStatut, $statutsValides, true)) {
        try {
            $pdo = getPDO();
            $stmt = $pdo->prepare("UPDATE `appels_fonds` SET `statut` = :statut WHERE `id` = :id");
            $stmt->execute([':statut' => $nouveauStatut, ':id' => $appelId]);
            $_SESSION['flash_success'] = "Le statut de l'appel de fonds #{$appelId} a été mis à jour.";
            header('Location: appels-fonds.php' . ($filterImmeuble ? '?immeuble_id=' . $filterImmeuble : ''));
            exit;
        } catch (PDOException $e) {
            $errors['general'] = "Erreur lors de la mise à jour du statut.";
        }
    }
}

// Chargement des données pour affichage
try {
    $pdo = getPDO();

    // Immeubles
    $stmtImm = $pdo->prepare("SELECT `id`, `nom`, `ville` FROM `immeubles` ORDER BY `nom` ASC");
    $stmtImm->execute();
    $immeublesList = $stmtImm->fetchAll();

    // Répartition simulée des tantièmes si un immeuble est sélectionné
    if ($filterImmeuble) {
        $stmtSim = $pdo->prepare("
            SELECT 
                c.id AS copro_id,
                c.nom,
                c.prenom,
                SUM(l.tantiemes) AS total_tantiemes,
                GROUP_CONCAT(l.numero SEPARATOR ', ') AS lots
            FROM `lots` l
            INNER JOIN `coproprietaires` c ON l.coproprietaire_id = c.id
            WHERE l.immeuble_id = :imm_id
            GROUP BY c.id
            ORDER BY c.nom ASC
        ");
        $stmtSim->execute([':imm_id' => $filterImmeuble]);
        $quotesPartsSimulation = $stmtSim->fetchAll();
    }

    // Liste des appels de fonds émis
    $sql = "
        SELECT 
            a.id,
            a.titre,
            a.montant,
            a.montant_global,
            a.tantiemes_total,
            a.date_emission,
            a.date_echeance,
            a.statut,
            a.description,
            c.id AS copro_id,
            c.nom AS copro_nom,
            c.prenom AS copro_prenom,
            c.email AS copro_email,
            i.id AS imm_id,
            i.nom AS imm_nom
        FROM `appels_fonds` a
        INNER JOIN `coproprietaires` c ON a.coproprietaire_id = c.id
        LEFT JOIN `immeubles` i ON a.immeuble_id = i.id
        WHERE 1=1
    ";
    $params = [];

    if ($filterImmeuble) {
        $sql .= " AND a.immeuble_id = :filter_immeuble";
        $params[':filter_immeuble'] = $filterImmeuble;
    }

    if ($filterStatut !== '') {
        $sql .= " AND a.statut = :filter_statut";
        $params[':filter_statut'] = $filterStatut;
    }

    if ($search !== '') {
        $sql .= " AND (a.titre LIKE :s1 OR c.nom LIKE :s2 OR c.prenom LIKE :s3 OR c.email LIKE :s4)";
        $searchParam = '%' . $search . '%';
        $params[':s1'] = $searchParam;
        $params[':s2'] = $searchParam;
        $params[':s3'] = $searchParam;
        $params[':s4'] = $searchParam;
    }

    $sql .= " ORDER BY a.date_emission DESC, a.id DESC";

    $stmtAppels = $pdo->prepare($sql);
    $stmtAppels->execute($params);
    $appelsFonds = $stmtAppels->fetchAll();

    $totalMontantAppels = array_sum(array_column($appelsFonds, 'montant'));

} catch (PDOException $e) {
    $dbConnected = false;
    $dbError = $e->getMessage();
}

$statutConfig = [
    'paye'       => ['label' => 'Payé',       'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
    'en_attente' => ['label' => 'En attente', 'badge' => 'bg-amber-50 text-amber-700 border-amber-200'],
    'en_retard'  => ['label' => 'En retard',  'badge' => 'bg-rose-50 text-rose-700 border-rose-200'],
    'annule'     => ['label' => 'Annulé',     'badge' => 'bg-slate-100 text-slate-600 border-slate-200']
];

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

    <?php if (isset($errors['general'])): ?>
        <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800 flex items-start gap-3">
            <svg class="w-5 h-5 text-rose-500 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
            </svg>
            <span><?= htmlspecialchars($errors['general']) ?></span>
        </div>
    <?php endif; ?>

    <?php if (!$dbConnected): ?>
        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-amber-800 text-sm">
            <p class="font-semibold">Information base de données :</p>
            <p class="mt-1 text-amber-700">Impossible de charger les appels de fonds. Vérifiez votre configuration MySQL.</p>
        </div>
    <?php endif; ?>

    <!-- En-tête -->
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold tracking-tight text-slate-900">Appels de Fonds & Cotisations</h2>
            <p class="text-sm text-slate-500 mt-0.5">Génération automatique des appels de fonds au prorata des tantièmes et suivi des règlements.</p>
        </div>
        <div class="flex flex-wrap items-center gap-4">
            <div class="text-right">
                <span class="text-xs text-slate-500 block">Total des cotisations filtrées</span>
                <span class="text-xl font-bold text-slate-900 tabular-nums"><?= number_format($totalMontantAppels ?? 0, 2, ',', ' ') ?> €</span>
            </div>
            <p class="text-xs text-slate-500">Total : <span class="text-sm font-semibold tabular-nums text-slate-900"><?= count($appelsFonds) ?></span> appel(s)</p>
            <a href="<?= $lienAjout ?>" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg text-sm font-semibold text-white bg-sky-600 shadow-sm transition duration-150 ease-out hover:bg-sky-700 hover:shadow-md hover:-translate-y-0.5 active:translate-y-0 active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-indigo-500">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                </svg>
                Nouvel appel de fonds
            </a>
        </div>
    </div>

    <!-- Barre de filtrage & recherche -->
    <div class="bg-white p-4 rounded-xl border border-slate-200/70 shadow-sm">
        <form method="GET" action="appels-fonds.php" class="flex flex-wrap items-center gap-3">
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

            <!-- Filtre statut -->
            <select
                name="statut"
                aria-label="Filtrer par statut"
                onchange="this.form.submit()"
                class="h-10 px-3 pr-8 rounded-lg border border-slate-300 text-sm text-slate-700 bg-white transition-colors duration-150 ease-out hover:border-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
            >
                <option value="">Tous les statuts</option>
                <?php foreach ($statutConfig as $sKey => $sData): ?>
                    <option value="<?= htmlspecialchars($sKey) ?>" <?= $filterStatut === $sKey ? 'selected' : '' ?>>
                        <?= htmlspecialchars($sData['label']) ?>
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
                    aria-label="Rechercher un appel de fonds"
                    value="<?= htmlspecialchars($search) ?>"
                    placeholder="Titre, copropriétaire, email..."
                    class="h-10 w-full pl-9 pr-3.5 rounded-lg border border-slate-300 text-sm placeholder-slate-400 transition-colors duration-150 ease-out hover:border-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                >
            </div>

            <button type="submit" class="h-10 px-3.5 rounded-lg border border-slate-200 bg-white text-slate-700 text-sm font-medium transition duration-150 ease-out hover:bg-slate-50 hover:-translate-y-0.5 hover:shadow-sm active:translate-y-0 active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500/40">
                Filtrer
            </button>
            <?php if ($filterImmeuble || $filterStatut !== '' || $search !== ''): ?>
                <a href="appels-fonds.php" class="inline-flex h-10 items-center gap-1.5 rounded-lg px-3 text-xs font-semibold text-slate-600 transition duration-150 ease-out hover:bg-slate-50 hover:text-slate-900 active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500/40">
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
                        <th class="py-3 px-6 border-l-2 border-transparent">Titre / Immeuble</th>
                        <th class="py-3 px-6">Copropriétaire</th>
                        <th class="py-3 px-4">Échéance</th>
                        <th class="py-3 px-4 text-center">Statut</th>
                        <th class="py-3 px-6 text-right">Montant dû</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    <?php if (empty($appelsFonds)): ?>
                        <tr>
                            <td colspan="5" class="py-12 text-center text-slate-400">
                                <div class="max-w-xs mx-auto">
                                    <svg class="w-10 h-10 mx-auto text-slate-300 mb-3" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l4-2 4 2 4-2 4 2z"/>
                                    </svg>
                                    <p class="text-sm font-medium text-slate-600">Aucun appel de fonds trouvé</p>
                                    <p class="text-xs text-slate-400 mt-1">Générez un appel de fonds au prorata des tantièmes depuis sa page dédiée.</p>
                                    <a href="<?= $lienAjout ?>" class="mt-3 inline-flex items-center gap-1 text-xs font-semibold text-sky-600 transition duration-150 ease-out hover:text-sky-700 active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500/40">
                                        Générer un appel de fonds
                                        <span aria-hidden="true">&rarr;</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($appelsFonds as $appel): 
                            $badge = $statutConfig[$appel['statut']] ?? ['label' => $appel['statut'], 'badge' => 'bg-slate-100 text-slate-600 border-slate-200'];
                        ?>
                            <tr class="group hover:bg-slate-50/80 transition-colors duration-150">
                                <!-- Titre & Immeuble -->
                                <td class="py-3.5 px-6 border-l-2 border-transparent transition-colors duration-150 ease-out group-hover:border-sky-500/60">
                                    <div class="font-semibold text-slate-900"><?= htmlspecialchars($appel['titre']) ?></div>
                                    <div class="text-xs text-slate-500 mt-0.5">
                                        <?= htmlspecialchars($appel['imm_nom'] ?? 'Général') ?>
                                    </div>
                                    <?php if (!empty($appel['description'])): ?>
                                        <p class="text-xs text-slate-400 mt-1 italic"><?= htmlspecialchars($appel['description']) ?></p>
                                    <?php endif; ?>
                                </td>

                                <!-- Copropriétaire -->
                                <td class="py-3.5 px-6 whitespace-nowrap">
                                    <div class="font-medium text-slate-900 text-xs">
                                        <?= htmlspecialchars($appel['copro_nom'] . ' ' . $appel['copro_prenom']) ?>
                                    </div>
                                    <span class="text-xs text-slate-400"><?= htmlspecialchars($appel['copro_email']) ?></span>
                                </td>

                                <!-- Date Échéance -->
                                <td class="py-3.5 px-4 text-xs text-slate-500 whitespace-nowrap tabular-nums">
                                    <div><?= date('d/m/Y', strtotime($appel['date_echeance'])) ?></div>
                                    <span class="text-xs text-slate-400">Émis le <?= date('d/m/Y', strtotime($appel['date_emission'])) ?></span>
                                </td>

                                <!-- Statut avec sélecteur de changement direct -->
                                <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                    <form method="POST" action="appels-fonds.php<?= $filterImmeuble ? '?immeuble_id=' . $filterImmeuble : '' ?>" class="inline-block">
                                        <input type="hidden" name="action" value="changer_statut">
                                        <input type="hidden" name="appel_id" value="<?= (int)$appel['id'] ?>">
                                        <select 
                                            name="statut" 
                                            onchange="this.form.submit()"
                                            class="text-xs font-semibold rounded-full px-2.5 py-1 border cursor-pointer transition-all duration-150 ease-out hover:shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/20 <?= $badge['badge'] ?>"
                                        >
                                            <?php foreach ($statutConfig as $sKey => $sData): ?>
                                                <option value="<?= htmlspecialchars($sKey) ?>" <?= $appel['statut'] === $sKey ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($sData['label']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </form>
                                </td>

                                <!-- Montant dû -->
                                <td class="py-3.5 px-6 text-right whitespace-nowrap tabular-nums">
                                    <span class="font-bold text-slate-900 text-sm"><?= number_format($appel['montant'], 2, ',', ' ') ?> €</span>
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
