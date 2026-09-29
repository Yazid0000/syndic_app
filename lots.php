<?php
require_once __DIR__ . '/includes/auth.php';
exigerRole(['ADMIN', 'SYNDIC']);
$pageTitle = 'Lots';
$feuilleSurcouche = 'includes/registre.css';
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

<div class="registre">
    <!-- Message flash -->
    <?php require_once __DIR__ . '/includes/flash.php'; ?>

    <?php require_once __DIR__ . '/includes/erreur-bdd.php'; ?>

    <div class="entete-reg">
        <div>
            <h2 class="titre-reg">Gestion des Lots &amp; Copropriétés</h2>
            <p class="sous-titre-reg">Répertoire des appartements, parkings, caves et affectation aux copropriétaires.</p>
        </div>
        <div class="chiffres-reg">
            <div class="pos-compte">
                <div class="caps">Lots affichés</div>
                <div class="v2"><?= number_format(count($lots), 0, ',', ' ') ?></div>
            </div>
            <a href="ajouter-lot.php<?= $filterImmeuble ? '?immeuble_id=' . $filterImmeuble : '' ?>" class="btn btn-fort">Ajouter un lot</a>
        </div>
    </div>
    <!-- Barre de filtrage & recherche -->
    <div class="barre-filtres">
        <form method="GET" action="lots.php" class="recherche-instantanee flex flex-wrap items-center gap-3">
            <!-- Filtre par immeuble -->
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
                    aria-label="Rechercher un lot"
                    value="<?= htmlspecialchars($search) ?>"
                    placeholder="Lot, copropriétaire, immeuble..."
                    class="champ-reg h-10 w-full pl-9 pr-3.5 rounded-lg border text-sm placeholder-slate-400 transition-colors duration-150 ease-out hover:border-slate-400 focus:outline-none"
                >
            </div>

            <button type="submit" class="btn h-10 px-3.5 text-sm">
                Filtrer
            </button>
            <?php if ($filterImmeuble || $search !== ''): ?>
                <a href="lots.php" class="raz-filtre">Réinitialiser</a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Registre à cinq colonnes : sous 640px la ligne se recompose au lieu
         de défiler horizontalement. -->
    <section class="reg reg-wide">
        <div class="tete">
            <h2>Lots</h2>
        </div>
        <table>
            <thead>
                <tr>
                    <th>Lot / Type</th>
                    <th>Immeuble</th>
                    <th>Propriétaire</th>
                    <th class="d">Tantièmes</th>
                    <th class="d">Superficie</th>
                </tr>
            </thead>
            <!-- data-contenu-filtre : zone remplacee par recherche.php lors d'une
                 frappe dans le champ q. A ne pas retirer. -->
            <tbody data-contenu-filtre>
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
                                'appartement'      => 'Appartement',
                                'parking'          => 'Parking',
                                'cave'             => 'Cave',
                                'local_commercial' => 'Commerce',
                                'autre'            => 'Autre'
                            ];
                            $typeLabel = $typeLabels[$lot['type']] ?? ucfirst($lot['type']);
                        ?>
                            <tr>
                                <!-- Numéro & Type -->
                                <td>
                                    <span class="ref mono"><?= htmlspecialchars($lot['numero']) ?></span>
                                    <span class="st st-type-<?= htmlspecialchars($lot['type']) ?>"><s></s><?= htmlspecialchars($typeLabel) ?></span>
                                    <?php if ($lot['etage'] !== null): ?>
                                        <span class="sous"><?= $lot['etage'] == 0 ? 'RDC' : ($lot['etage'] > 0 ? $lot['etage'] . 'e étage' : 'Sous-sol ' . $lot['etage']) ?></span>
                                    <?php endif; ?>
                                </td>

                                <!-- Immeuble -->
                                <td><?= htmlspecialchars($lot['imm_nom']) ?></td>

                                <!-- Copropriétaire -->
                                <td>
                                    <?php if (!empty($lot['copro_id'])): ?>
                                        <?= htmlspecialchars($lot['copro_nom'] . ' ' . $lot['copro_prenom']) ?>
                                        <span class="sous"><?= htmlspecialchars($lot['copro_email']) ?></span>
                                    <?php else: ?>
                                        <span class="sous italic">Non attribué</span>
                                    <?php endif; ?>
                                </td>

                                <!-- Tantièmes -->
                                <td class="d mono"><?= (int)$lot['tantiemes'] ?> / 1000</td>

                                <!-- Superficie -->
                                <td class="d mono"><?= $lot['superficie'] !== null ? number_format((float)$lot['superficie'], 2, ',', ' ') . ' m²' : '—' ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
    </section>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
