<?php
require_once __DIR__ . '/includes/auth.php';
exigerRole(['ADMIN', 'SYNDIC']);
$pageTitle = 'Appels de fonds';
$feuilleSurcouche = 'includes/registre.css';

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
    exigerCSRF();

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
    $dbContexte = 'les appels de fonds';
    error_log('[appels-fonds.php] ' . $e->getMessage());
}

$statutConfig = [
    'paye'       => ['label' => 'Payé',       'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
    'en_attente' => ['label' => 'En attente', 'badge' => 'bg-amber-50 text-amber-700 border-amber-200'],
    'en_retard'  => ['label' => 'En retard',  'badge' => 'bg-rose-50 text-rose-700 border-rose-200'],
    'annule'     => ['label' => 'Annulé',     'badge' => 'bg-slate-100 text-slate-600 border-slate-200']
];

require_once __DIR__ . '/includes/header.php';
?>

<div class="registre">
    <!-- Message flash -->
    <?php require_once __DIR__ . '/includes/flash.php'; ?>

    <?php if (isset($errors['general'])): ?>
        <div class="rounded-lg border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800 flex items-start gap-3">
            <svg class="w-5 h-5 text-rose-500 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
            </svg>
            <span><?= htmlspecialchars($errors['general']) ?></span>
        </div>
    <?php endif; ?>

    <?php require_once __DIR__ . '/includes/erreur-bdd.php'; ?>

    <!-- En-tête : comme sur les autres registres, le total descend en pied de
         liste — il n'est ainsi montré qu'une fois. Ici on ne garde que le
         volume, et le bouton prend la place qu'il avait contre lui. -->
    <div class="entete-reg">
        <div>
            <h2 class="titre-reg">Appels de Fonds &amp; Cotisations</h2>
            <p class="sous-titre-reg">Génération automatique au prorata des tantièmes et suivi des règlements.</p>
        </div>
        <div class="chiffres-reg">
            <div class="pos-compte">
                <div class="caps">Appels affichés</div>
                <div class="v2"><?= number_format(count($appelsFonds), 0, ',', ' ') ?></div>
            </div>
            <a href="<?= $lienAjout ?>" class="btn btn-fort">Nouvel appel de fonds</a>
        </div>
    </div>

    <!-- Barre de filtrage & recherche -->
    <div class="barre-filtres">
        <form method="GET" action="appels-fonds.php" class="recherche-instantanee flex flex-wrap items-center gap-3">
            <!-- Filtre immeuble -->
            <select
                name="immeuble_id"
                aria-label="Filtrer par immeuble"
                onchange="this.form.submit()"
                class="champ-reg h-10 px-3 pr-8 rounded-lg border text-sm text-slate-700 bg-white transition-colors duration-150 ease-out hover:border-slate-400 focus:outline-none"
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
                class="champ-reg h-10 px-3 pr-8 rounded-lg border text-sm text-slate-700 bg-white transition-colors duration-150 ease-out hover:border-slate-400 focus:outline-none"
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
                    class="champ-reg h-10 w-full pl-9 pr-3.5 rounded-lg border text-sm placeholder-slate-400 transition-colors duration-150 ease-out hover:border-slate-400 focus:outline-none"
                >
            </div>

            <button type="submit" class="btn h-10 px-3.5 text-sm">
                Filtrer
            </button>
            <?php if ($filterImmeuble || $filterStatut !== '' || $search !== ''): ?>
                <a href="appels-fonds.php" class="raz-filtre">Réinitialiser</a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Registre à cinq colonnes, comme celui des paiements : sous 640px la
         ligne se recompose (intitulé + montant, puis copropriétaire, puis
         échéance + statut) au lieu de défiler horizontalement. -->
    <section class="reg reg-wide">
        <div class="tete">
            <h2>Appels de fonds</h2>
            <a href="<?= $lienAjout ?>" class="lien-reg">Générer <span aria-hidden="true">&rarr;</span></a>
        </div>
        <table>
            <thead>
                <tr>
                    <th>Titre / Immeuble</th>
                    <th>Copropriétaire</th>
                    <th>Échéance</th>
                    <th>Statut</th>
                    <th class="d">Montant dû</th>
                </tr>
            </thead>
            <!-- data-contenu-filtre : zone remplacée par recherche.php lors d'une
                 frappe dans le champ q. À ne pas retirer. -->
            <tbody data-contenu-filtre>
                    <?php if (empty($appelsFonds)): ?>
                        <?php
                        $etatVideTitre = 'Aucun appel de fonds trouvé';
                        $etatVideDetail = 'Générez un appel de fonds au prorata des tantièmes depuis sa page dédiée.';
                        $etatVideLien = $lienAjout;
                        $etatVideLienTexte = 'Générer un appel de fonds';
                        $etatVideIcone = 'M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l4-2 4 2 4-2 4 2z';
                        $etatVideDansTable = true;
                        $etatVideColspan = 5;
                        require __DIR__ . '/includes/etat-vide.php';
                        ?>
                    <?php else: ?>
                        <?php foreach ($appelsFonds as $appel): ?>
                            <tr>
                                <!-- Titre & Immeuble -->
                                <td>
                                    <?= htmlspecialchars($appel['titre']) ?>
                                    <span class="sous"><?= htmlspecialchars($appel['imm_nom'] ?? 'Général') ?></span>
                                    <?php if (!empty($appel['description'])): ?>
                                        <span class="sous italic"><?= htmlspecialchars($appel['description']) ?></span>
                                    <?php endif; ?>
                                </td>

                                <!-- Copropriétaire -->
                                <td>
                                    <?= htmlspecialchars($appel['copro_nom'] . ' ' . $appel['copro_prenom']) ?>
                                    <span class="sous"><?= htmlspecialchars($appel['copro_email']) ?></span>
                                </td>

                                <!-- Échéance : l'émission est conservée en sous-ligne,
                                     elle ne figure dans aucune autre colonne. -->
                                <td class="mono">
                                    <?= date('d/m/Y', strtotime($appel['date_echeance'])) ?>
                                    <span class="sous">Émis le <?= date('d/m/Y', strtotime($appel['date_emission'])) ?></span>
                                </td>

                                <!-- Statut : le <select> reprend la grammaire des statuts
                                     statiques (carré + mot). C'est la seule cellule de la
                                     page qui reste modifiable sur place. -->
                                <td>
                                    <form method="POST" action="appels-fonds.php<?= $filterImmeuble ? '?immeuble_id=' . $filterImmeuble : '' ?>" class="inline-block">
                                        <?= champCSRF() ?>
                                        <input type="hidden" name="action" value="changer_statut">
                                        <input type="hidden" name="appel_id" value="<?= (int)$appel['id'] ?>">
                                        <select 
                                            name="statut" 
                                            onchange="this.form.submit()"
                                            class="st-select st-<?= htmlspecialchars($appel['statut']) ?>"
                                            aria-label="Statut de l'appel « <?= htmlspecialchars($appel['titre']) ?> »"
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
                                <td class="d mnt"><?= number_format($appel['montant'], 2, ',', ' ') ?> €</td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
            <div class="solde">
            <span class="caps">Cotisations affichées</span>
            <span class="v"><?= number_format($totalMontantAppels ?? 0, 2, ',', ' ') ?> €</span>
        </div>
    </section>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
