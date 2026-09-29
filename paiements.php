<?php
require_once __DIR__ . '/includes/auth.php';
exigerRole(['ADMIN', 'SYNDIC']);
$pageTitle = 'Paiements & Encaissements';
$feuilleSurcouche = 'includes/registre.css';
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
    $dbContexte = 'les paiements';
    error_log('[paiements.php] ' . $e->getMessage());
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="registre">
    <!-- Message flash -->
    <?php require_once __DIR__ . '/includes/flash.php'; ?>

    <?php require_once __DIR__ . '/includes/erreur-bdd.php'; ?>
    <!-- En-tête : le total encaissé descend en pied de registre, il n'est
         répété qu'une fois. Ici on ne garde que le volume. -->
    <div class="entete-reg">
        <div>
            <h2 class="titre-reg">Paiements &amp; Encaissements</h2>
            <p class="sous-titre-reg">Règlements reçus et rapprochement des appels de fonds.</p>
        </div>
        <div class="chiffres-reg">
            <div class="pos-compte">
                <div class="caps">Règlements affichés</div>
                <div class="v2"><?= number_format(count($paiements), 0, ',', ' ') ?></div>
            </div>
            <a href="ajouter-paiement.php<?= $filterCopro ? '?coproprietaire_id=' . $filterCopro : '' ?>" class="btn btn-fort">Enregistrer un paiement</a>
        </div>
    </div>
    <!-- Barre de filtrage & recherche -->
    <div class="barre-filtres">
        <form method="GET" action="paiements.php" class="recherche-instantanee flex flex-wrap items-center gap-3">
            <!-- Filtre copropriétaire -->            <select 
                name="coproprietaire_id" 
                aria-label="Filtrer par copropriétaire"
                onchange="this.form.submit()"
                class="champ-reg h-10 px-3 pr-8 rounded-lg border text-sm text-slate-700 bg-white transition-colors duration-150 ease-out hover:border-slate-400 focus:outline-none"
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
                class="champ-reg h-10 px-3 pr-8 rounded-lg border text-sm text-slate-700 bg-white transition-colors duration-150 ease-out hover:border-slate-400 focus:outline-none"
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
                    class="champ-reg h-10 w-full pl-9 pr-3.5 rounded-lg border text-sm placeholder-slate-400 transition-colors duration-150 ease-out hover:border-slate-400 focus:outline-none"
                >
            </div>
            <button type="submit" class="btn h-10 px-3.5 text-sm">
                Filtrer
            </button>
            <?php if ($filterCopro || $filterMode !== '' || $search !== ''): ?>
                <a href="paiements.php" class="raz-filtre">Réinitialiser</a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Liste des paiements -->
    <section class="reg reg-wide">
        <div class="tete">
            <h2>Règlements</h2>
            <a href="ajouter-paiement.php<?= $filterCopro ? '?coproprietaire_id=' . $filterCopro : '' ?>" class="lien-reg">Enregistrer <span aria-hidden="true">&rarr;</span></a>
        </div>
        <table>
            <thead>
                <tr>
                    <th>Copropriétaire</th>
                    <th>Appel lié / Réf.</th>
                    <th>Mode</th>
                    <th class="d">Date</th>
                    <th class="d">Montant versé</th>
                </tr>
            </thead>
            <!-- data-contenu-filtre : zone remplacée par recherche.php lors d'une
                 frappe dans le champ q. À ne pas retirer. -->
            <tbody data-contenu-filtre>
                    <?php if (empty($paiements)): ?>
                        <?php
                        /* Un registre filtré à vide n'est pas un registre vide :
                           le message ne doit pas inviter à saisir un doublon. */
                        $filtreActif = $filterCopro || $filterMode !== '' || $search !== '';
                        $etatVideTitre = $filtreActif ? 'Aucun règlement ne correspond' : 'Aucun paiement enregistré';
                        $etatVideDetail = $filtreActif
                            ? 'Élargissez ou annulez les filtres pour retrouver vos règlements.'
                            : 'Enregistrez un premier règlement depuis la page dédiée.';
                        $etatVideLien = $filtreActif ? 'paiements.php' : 'ajouter-paiement.php' . ($filterCopro ? '?coproprietaire_id=' . $filterCopro : '');
                        $etatVideLienTexte = $filtreActif ? 'Réinitialiser les filtres' : 'Enregistrer un paiement';
                        $etatVideIcone = 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z';
                        $etatVideDansTable = true;
                        $etatVideColspan = 5;
                        require __DIR__ . '/includes/etat-vide.php';
                        ?>
                    <?php else: ?>
                        <?php foreach ($paiements as $p): 
                            $modeInfo = $modesConfig[$p['mode_paiement']] ?? ['label' => ucfirst($p['mode_paiement']), 'badge' => 'bg-slate-100 text-slate-700 border-slate-200'];
                        ?>                                    <tr>
                                <td>
                                    <?= htmlspecialchars($p['copro_nom'] . ' ' . $p['copro_prenom']) ?>
                                    <span class="sous"><?= htmlspecialchars($p['copro_email']) ?></span>
                                </td>
                                <td>
                                    <?php if (!empty($p['appel_titre'])): ?>
                                        <?= htmlspecialchars($p['appel_titre']) ?>
                                    <?php else: ?>
                                        <span class="sous italic">Paiement libre</span>
                                    <?php endif; ?>
                                    <?php if (!empty($p['reference'])): ?>
                                        <span class="ref mono">Réf. <?= htmlspecialchars($p['reference']) ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($p['remarques'])): ?>
                                        <span class="sous italic"><?= htmlspecialchars($p['remarques']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="st st-mode-<?= htmlspecialchars($p['mode_paiement']) ?>"><s></s><?= htmlspecialchars($modeInfo['label']) ?></span>
                                </td>
                                <td class="d mono"><?= date('d/m/Y', strtotime($p['date_paiement'])) ?></td>
                                <td class="d mnt"><?= number_format($p['montant'], 2, ',', ' ') ?> €</td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        <div class="solde">
            <span class="caps">Encaissements affichés</span>
            <span class="v"><?= number_format($totalEncaisse ?? 0, 2, ',', ' ') ?> €</span>
        </div>
    </section>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
