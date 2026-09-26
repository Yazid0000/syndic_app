<?php
require_once __DIR__ . '/includes/auth.php';
exigerRole(['ADMIN', 'SYNDIC']);
$pageTitle = 'Paiements & Encaissements';
require_once __DIR__ . '/config/database.php';


$paiements = [];
$coproprietairesList = [];
$dbConnected = true;
$dbError = null;

// Filtres
$filterCopro = isset($_GET['coproprietaire_id']) && ctype_digit($_GET['coproprietaire_id']) ? (int)$_GET['coproprietaire_id'] : null;
$filterMode = trim($_GET['mode_paiement'] ?? '');
$search = trim($_GET['q'] ?? '');

// Récupération message flash
$flashSuccess = $_SESSION['flash_success'] ?? null;
unset($_SESSION['flash_success']);

$modesConfig = [
    'virement'    => ['label' => 'Virement bancaire', 'badge' => 'bg-sky-50 text-sky-700 border-sky-200'],
    'cheque'      => ['label' => 'Chèque',            'badge' => 'bg-slate-50 text-slate-700 border-slate-200'],
    'especes'     => ['label' => 'Espèces',           'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
    'prelevement' => ['label' => 'Prélèvement auto',  'badge' => 'bg-violet-50 text-violet-700 border-violet-200'],
    'autre'       => ['label' => 'Autre mode',        'badge' => 'bg-slate-50 text-slate-600 border-slate-200']
];

// Chargement des données pour affichage
try {
    $pdo = getPDO();

    // Liste des copropriétaires pour le formulaire et le filtre
    $stmtCopros = $pdo->prepare("SELECT `id`, `nom`, `prenom`, `email` FROM `coproprietaires` ORDER BY `nom` ASC, `prenom` ASC");
    $stmtCopros->execute();
    $coproprietairesList = $stmtCopros->fetchAll();

    // Liste des règlements enregistrés
    $sql = "
        SELECT 
            p.id,
            p.montant,
            p.date_paiement,
            p.mode_paiement,
            p.reference,
            p.remarques,
            c.id AS copro_id,
            c.nom AS copro_nom,
            c.prenom AS copro_prenom,
            c.email AS copro_email,
            a.id AS appel_id,
            a.titre AS appel_titre
        FROM `paiements` p
        INNER JOIN `coproprietaires` c ON p.coproprietaire_id = c.id
        LEFT JOIN `appels_fonds` a ON p.appel_fonds_id = a.id
        WHERE 1=1
    ";
    $params = [];

    if ($filterCopro) {
        $sql .= " AND p.coproprietaire_id = :filter_copro";
        $params[':filter_copro'] = $filterCopro;
    }

    if ($filterMode !== '' && array_key_exists($filterMode, $modesConfig)) {
        $sql .= " AND p.mode_paiement = :filter_mode";
        $params[':filter_mode'] = $filterMode;
    }

    if ($search !== '') {
        $sql .= " AND (c.nom LIKE :s1 OR c.prenom LIKE :s2 OR p.reference LIKE :s3 OR a.titre LIKE :s4)";
        $searchParam = '%' . $search . '%';
        $params[':s1'] = $searchParam;
        $params[':s2'] = $searchParam;
        $params[':s3'] = $searchParam;
        $params[':s4'] = $searchParam;
    }

    $sql .= " ORDER BY p.date_paiement DESC, p.id DESC";

    $stmtPaiements = $pdo->prepare($sql);
    $stmtPaiements->execute($params);
    $paiements = $stmtPaiements->fetchAll();

    // Calcul du total encaissé affiché
    $totalEncaisse = array_sum(array_column($paiements, 'montant'));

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
            <p class="mt-1 text-amber-700">Impossible de charger les paiements. Vérifiez votre configuration MySQL.</p>
        </div>
    <?php endif; ?>
    <!-- En-tête -->
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold tracking-tight text-slate-900">Paiements & Encaissements</h2>
            <p class="text-sm text-slate-500 mt-0.5">Suivi des règlements reçus des copropriétaires et rapprochement des appels de fonds.</p>
        </div>
        <div class="sm:text-right flex flex-col items-start sm:items-end gap-3">
            <a href="ajouter-paiement.php<?= $filterCopro ? '?coproprietaire_id=' . $filterCopro : '' ?>" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg text-sm font-semibold text-white bg-sky-600 shadow-sm transition duration-150 ease-out hover:bg-sky-700 hover:shadow-md hover:-translate-y-0.5 active:translate-y-0 active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-indigo-500">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                </svg>
                Enregistrer un paiement
            </a>
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Encaissements affichés</p>
            <p class="mt-1.5 text-2xl font-semibold leading-none tracking-tight text-slate-900 tabular-nums"><?= number_format($totalEncaisse ?? 0, 2, ',', ' ') ?> <span class="text-lg font-medium text-slate-400">€</span></p>
            <p class="mt-2 text-xs text-slate-500"><span class="font-semibold tabular-nums text-slate-700"><?= count($paiements) ?></span> règlement(s) correspondant aux filtres</p>
        </div>
    </div>
    <!-- Barre de filtrage & recherche -->
    <div class="bg-white p-4 rounded-xl border border-slate-200/70 shadow-sm">
        <form method="GET" action="paiements.php" class="flex flex-wrap items-center gap-3">
            <!-- Filtre copropriétaire -->            <select 
                name="coproprietaire_id" 
                aria-label="Filtrer par copropriétaire"
                onchange="this.form.submit()"
                class="h-10 px-3 pr-8 rounded-lg border border-slate-300 text-sm text-slate-700 bg-white transition-colors duration-150 ease-out hover:border-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
            >
                <option value="">Tous les copropriétaires</option>
                <?php foreach ($coproprietairesList as $cp): ?>
                    <option value="<?= (int)$cp['id'] ?>" <?= $filterCopro === (int)$cp['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cp['nom'] . ' ' . $cp['prenom']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <!-- Filtre mode de paiement -->            <select 
                name="mode_paiement" 
                aria-label="Filtrer par mode de paiement"
                onchange="this.form.submit()"
                class="h-10 px-3 pr-8 rounded-lg border border-slate-300 text-sm text-slate-700 bg-white transition-colors duration-150 ease-out hover:border-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
            >
                <option value="">Tous les modes</option>
                <?php foreach ($modesConfig as $mKey => $mData): ?>
                    <option value="<?= htmlspecialchars($mKey) ?>" <?= $filterMode === $mKey ? 'selected' : '' ?>>
                        <?= htmlspecialchars($mData['label']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <!-- Recherche texte -->            <div class="relative flex-1 min-w-[200px] max-w-xs">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>
                <input 
                    type="text" 
                    name="q" 
                    aria-label="Rechercher un règlement"
                    value="<?= htmlspecialchars($search) ?>" 
                    placeholder="Copropriétaire, référence, appel..." 
                    class="h-10 w-full pl-9 pr-3.5 rounded-lg border border-slate-300 text-sm placeholder-slate-400 transition-colors duration-150 ease-out hover:border-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                >
            </div>
            <button type="submit" class="h-10 px-3.5 rounded-lg border border-slate-200 bg-white text-slate-700 text-sm font-medium transition duration-150 ease-out hover:bg-slate-50 hover:-translate-y-0.5 hover:shadow-sm active:translate-y-0 active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500/40">
                Filtrer
            </button>
            <?php if ($filterCopro || $filterMode !== '' || $search !== ''): ?>
                <a href="paiements.php" class="inline-flex h-10 items-center gap-1.5 rounded-lg px-3 text-xs font-semibold text-slate-600 transition duration-150 ease-out hover:bg-slate-50 hover:text-slate-900 active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500/40">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                    Réinitialiser
                </a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Liste des paiements -->
    <div class="bg-white rounded-xl border border-slate-100 shadow-sm overflow-hidden transition duration-200 ease-out hover:border-slate-200/80 hover:-translate-y-0.5 hover:shadow-md">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">                        <thead class="bg-slate-50 text-slate-500 text-xs font-semibold uppercase tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="py-3 px-6 border-l-2 border-transparent">Copropriétaire</th>
                        <th class="py-3 px-4">Appel lié / Réf.</th>
                        <th class="py-3 px-4">Mode</th>
                        <th class="py-3 px-4 whitespace-nowrap">Date</th>
                        <th class="py-3 px-6 text-right">Montant versé</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    <?php if (empty($paiements)): ?>                                <tr>
                            <td colspan="5" class="py-12 text-center text-slate-400">
                                <div class="max-w-xs mx-auto">
                                    <svg class="w-10 h-10 mx-auto text-slate-300 mb-3" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                    <p class="text-sm font-medium text-slate-600">Aucun paiement enregistré</p>
                                    <p class="text-xs text-slate-400 mt-1">Enregistrez un premier règlement depuis la page dédiée.</p>
                                    <a href="ajouter-paiement.php<?= $filterCopro ? '?coproprietaire_id=' . $filterCopro : '' ?>" class="mt-3 inline-flex items-center gap-1 text-xs font-semibold text-sky-600 transition duration-150 ease-out hover:text-sky-700 active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500/40">
                                        Enregistrer un paiement
                                        <span aria-hidden="true">&rarr;</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($paiements as $p): 
                            $modeInfo = $modesConfig[$p['mode_paiement']] ?? ['label' => ucfirst($p['mode_paiement']), 'badge' => 'bg-slate-100 text-slate-700 border-slate-200'];
                        ?>                                    <tr class="group hover:bg-slate-50/80 transition-colors duration-150">
                                <!-- Copropriétaire -->
                                <td class="py-3.5 px-6 whitespace-nowrap border-l-2 border-transparent transition-colors duration-150 ease-out group-hover:border-sky-500/60">
                                    <div class="font-semibold text-slate-900 text-xs">
                                        <?= htmlspecialchars($p['copro_nom'] . ' ' . $p['copro_prenom']) ?>
                                    </div>
                                    <span class="text-xs text-slate-400"><?= htmlspecialchars($p['copro_email']) ?></span>
                                </td>

                                <!-- Appel de fonds lié & Référence -->
                                <td class="py-3.5 px-4">
                                    <?php if (!empty($p['appel_titre'])): ?>
                                        <span class="font-medium text-slate-800 text-xs block"><?= htmlspecialchars($p['appel_titre']) ?></span>
                                    <?php else: ?>
                                        <span class="text-xs text-slate-400 italic block">Paiement libre</span>
                                    <?php endif; ?>                                            <?php if (!empty($p['reference'])): ?>
                                        <span class="mt-1 inline-block rounded border border-slate-200 bg-slate-50 px-1.5 py-0.5 font-mono text-[11px] text-slate-600">Réf. <?= htmlspecialchars($p['reference']) ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($p['remarques'])): ?>
                                        <p class="text-xs text-slate-400 italic mt-0.5"><?= htmlspecialchars($p['remarques']) ?></p>
                                    <?php endif; ?>
                                </td>

                                <!-- Mode de paiement -->
                                <td class="py-3.5 px-4 whitespace-nowrap">                                            <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-xs font-medium border <?= $modeInfo['badge'] ?>">
                                        <span class="w-1.5 h-1.5 rounded-full bg-current opacity-70" aria-hidden="true"></span>
                                        <?= htmlspecialchars($modeInfo['label']) ?>
                                    </span>
                                </td>

                                <!-- Date de paiement -->                                        <td class="py-3.5 px-4 text-xs text-slate-500 whitespace-nowrap tabular-nums">
                                    <?= date('d/m/Y', strtotime($p['date_paiement'])) ?>
                                </td>

                                <!-- Montant versé -->                                        <td class="py-3.5 px-6 text-right whitespace-nowrap font-semibold text-emerald-700 tabular-nums">
                                    + <?= number_format($p['montant'], 2, ',', ' ') ?> €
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
