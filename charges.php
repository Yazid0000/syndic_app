<?php
require_once __DIR__ . '/includes/auth.php';
exigerRole(['ADMIN', 'SYNDIC']);
$pageTitle = 'Charges & Dépenses';
$feuilleSurcouche = 'includes/registre.css';
require_once __DIR__ . '/config/database.php';

$depenses = [];
$immeublesList = [];
$dbConnected = true;
$dbError = null;

// Filtres
$filterImmeuble = isset($_GET['immeuble_id']) && ctype_digit($_GET['immeuble_id']) ? (int)$_GET['immeuble_id'] : null;
$filterCategorie = trim($_GET['categorie'] ?? '');
$search = trim($_GET['q'] ?? '');

$lienAjout = 'ajouter-depense.php';
if ($filterImmeuble) {
    $lienAjout .= '?immeuble_id=' . $filterImmeuble;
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
    $dbContexte = 'les dépenses';
    error_log('[charges.php] ' . $e->getMessage());
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="registre">
    <!-- Message flash -->
    <?php require_once __DIR__ . '/includes/flash.php'; ?>

    <?php require_once __DIR__ . '/includes/erreur-bdd.php'; ?>

    <!-- En-tête : le total est un chiffre de registre, pas un encart à côté d'un
         titre. L'action principale est la seule chose en accent plein. -->
    <div class="entete-reg">
        <div>
            <h2 class="titre-reg">Charges &amp; Dépenses</h2>
            <p class="sous-titre-reg">Factures, contrats d'entretien et charges communes.</p>
        </div>
        <div class="chiffres-reg">
            <div class="pos-titre">
                <div class="caps">Total des charges</div>
                <div class="v"><?= number_format($totalAffiche ?? 0, 2, ',', ' ') ?><i>€</i></div>
            </div>
            <div class="pos-compte">
                <div class="caps">Opérations</div>
                <div class="v2"><?= number_format(count($depenses), 0, ',', ' ') ?></div>
            </div>
            <a href="<?= $lienAjout ?>" class="btn btn-fort">Nouvelle dépense</a>
        </div>
    </div>

    <!-- Filtres : une barre de saisie, pas une carte. Le fond vient de la page,
         seul un filet sépare la zone de travail. -->
    <div class="barre-filtres">
        <form method="GET" action="charges.php" class="recherche-instantanee flex flex-wrap items-center gap-3">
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

            <!-- Filtre catégorie -->
            <select
                name="categorie"
                aria-label="Filtrer par catégorie"
                onchange="this.form.submit()"
                class="champ-reg h-10 px-3 pr-8 rounded-lg border text-sm text-slate-700 bg-white transition-colors duration-150 ease-out hover:border-slate-400 focus:outline-none"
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
                    class="champ-reg h-10 w-full pl-9 pr-3.5 rounded-lg border text-sm placeholder-slate-400 transition-colors duration-150 ease-out hover:border-slate-400 focus:outline-none"
                >
            </div>

            <button type="submit" class="btn h-10 px-3.5 text-sm">
                Filtrer
            </button>
            <?php if ($filterImmeuble || $filterCategorie !== '' || $search !== ''): ?>
                <a href="charges.php" class="raz-filtre">Réinitialiser</a>
            <?php endif; ?>
        </form>
    </div>

    <section class="reg reg-large">
        <div class="tete">
            <h2>Dépenses</h2>
            <a href="<?= $lienAjout ?>" class="lien-reg">Ajouter <span aria-hidden="true">&rarr;</span></a>
        </div>
        <table>
            <thead>
                <tr>
                    <th>Libellé / Immeuble</th>
                    <th>Catégorie</th>
                    <th class="d">Date</th>
                    <th class="d">Montant</th>
                </tr>
            </thead>
            <!-- data-contenu-filtre : zone remplacée par recherche.php lors d'une
                 frappe dans le champ q. À ne pas retirer. -->
            <tbody data-contenu-filtre>
                    <?php if (empty($depenses)): ?>
                        <?php
                        $etatVideTitre = 'Aucune dépense trouvée';
                        $etatVideDetail = 'Commencez par ajouter une première dépense ou ajustez vos critères de recherche.';
                        $etatVideLien = $lienAjout;
                        $etatVideLienTexte = 'Ajouter une dépense';
                        $etatVideIcone = 'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z';
                        $etatVideDansTable = true;
                        $etatVideColspan = 4;
                        require __DIR__ . '/includes/etat-vide.php';
                        ?>
                    <?php else: ?>
                        <?php foreach ($depenses as $dep): 
                            $catInfo = $categoriesList[$dep['categorie']] ?? ['label' => ucfirst($dep['categorie']), 'badge' => 'bg-slate-100 text-slate-700 border-slate-200'];
                        ?>
                            <tr>
                                <td>
                                    <?= htmlspecialchars($dep['titre']) ?>
                                    <span class="sous"><?= htmlspecialchars($dep['imm_nom']) ?></span>
                                    <?php if (!empty($dep['description'])): ?>
                                        <span class="sous italic"><?= htmlspecialchars($dep['description']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="st st-cat-<?= htmlspecialchars($dep['categorie']) ?>"><s></s><?= htmlspecialchars($catInfo['label']) ?></span>
                                </td>
                                <td class="d mono"><?= date('d/m/Y', strtotime($dep['date_depense'])) ?></td>
                                <td class="d mnt"><?= number_format($dep['montant'], 2, ',', ' ') ?> €</td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        <div class="solde">
            <span class="caps">Total des charges filtrées</span>
            <span class="v"><?= number_format($totalAffiche ?? 0, 2, ',', ' ') ?> €</span>
        </div>
    </section>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
