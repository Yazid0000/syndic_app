<?php
require_once __DIR__ . '/includes/auth.php';
exigerRole(['ADMIN', 'SYNDIC']);
$pageTitle = 'Copropriétaires';
require_once __DIR__ . '/config/database.php';

$coproprietaires = [];
$dbConnected = true;
$dbError = null;

// Gestion du message flash de succès
$flashSuccess = $_SESSION['flash_success'] ?? null;
unset($_SESSION['flash_success']);

// Recherche optionnelle par nom, prénom ou email
$search = trim($_GET['q'] ?? '');

try {
    $pdo = getPDO();

    if ($search !== '') {
        $searchParam = '%' . $search . '%';
        $stmt = $pdo->prepare("
            SELECT 
                c.id, c.nom, c.prenom, c.email, c.telephone, c.adresse, c.created_at,
                (SELECT COUNT(*) FROM `lots` l WHERE l.coproprietaire_id = c.id) AS nb_lots
            FROM `coproprietaires` c
            WHERE c.nom LIKE :s1 OR c.prenom LIKE :s2 OR c.email LIKE :s3
            ORDER BY c.nom ASC, c.prenom ASC
        ");
        $stmt->execute([
            ':s1' => $searchParam,
            ':s2' => $searchParam,
            ':s3' => $searchParam
        ]);
    } else {
        $stmt = $pdo->prepare("
            SELECT 
                c.id, c.nom, c.prenom, c.email, c.telephone, c.adresse, c.created_at,
                (SELECT COUNT(*) FROM `lots` l WHERE l.coproprietaire_id = c.id) AS nb_lots
            FROM `coproprietaires` c
            ORDER BY c.nom ASC, c.prenom ASC
        ");
        $stmt->execute();
    }
    $coproprietaires = $stmt->fetchAll();
} catch (PDOException $e) {
    $dbConnected = false;
    $dbError = $e->getMessage();
    $dbContexte = 'les copropriétaires';
    error_log('[coproprietaires.php] ' . $e->getMessage());
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-7xl mx-auto space-y-6">
    <!-- Message de notification flash -->
    <?php require_once __DIR__ . '/includes/flash.php'; ?>

    <?php require_once __DIR__ . '/includes/erreur-bdd.php'; ?>

    <!-- En-tête : Titre, recherche et bouton d'action -->
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold tracking-tight text-slate-900">Gestion des Copropriétaires</h2>
            <p class="text-sm text-slate-500 mt-0.5">Consultez l'annuaire des résidents et gérez leurs coordonnées.</p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <p class="text-xs text-slate-500">Total : <span class="text-sm font-semibold tabular-nums text-slate-900"><?= count($coproprietaires) ?></span> copropriétaire(s)</p>
            <a href="ajouter-coproprietaire.php" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg text-sm font-semibold text-white bg-sky-600 shadow-sm transition duration-150 ease-out hover:bg-sky-700 hover:shadow-md hover:-translate-y-0.5 active:translate-y-0 active:scale-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-sky-500">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                </svg>
                Nouveau copropriétaire
            </a>
        </div>
    </div>

    <!-- Barre de filtres et recherche -->
    <div class="bg-white p-4 rounded-lg border border-slate-200/70 shadow-sm">
        <form method="GET" action="coproprietaires.php" class="recherche-instantanee flex flex-wrap items-center gap-3 max-w-md">
            <div class="relative flex-1">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>
                <input
                    type="text"
                    name="q"
                    aria-label="Rechercher un copropriétaire"
                    value="<?= htmlspecialchars($search) ?>"
                    placeholder="Rechercher par nom, prénom, email..."
                    class="h-10 w-full pl-9 pr-3.5 rounded-lg border border-slate-300 text-sm placeholder-slate-400 transition-colors duration-150 ease-out hover:border-slate-400 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20"
                >
            </div>
            <button type="submit" class="h-10 px-3.5 rounded-lg border border-slate-200 bg-white text-slate-700 text-sm font-medium transition duration-150 ease-out hover:bg-slate-50 hover:-translate-y-0.5 hover:shadow-sm active:translate-y-0 active:scale-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500/40">
                Filtrer
            </button>
            <?php if ($search !== ''): ?>
                <a href="coproprietaires.php" class="inline-flex h-10 items-center gap-1.5 rounded-lg px-3 text-xs font-semibold text-slate-600 transition duration-150 ease-out hover:bg-slate-50 hover:text-slate-900 active:scale-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500/40">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                    Réinitialiser
                </a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Tableau responsive des copropriétaires -->
    <div class="bg-white rounded-lg border border-slate-100 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-slate-500 text-xs font-semibold uppercase tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="py-3 px-6 border-l-2 border-transparent">Identité</th>
                        <!-- Email, Adresse et Date d'inscription sont secondaires : masqués
                             sous sm/md, les colonnes restantes tiennent sans défilement.
                             L'email est repris sous l'identité. -->
                        <th class="py-3 px-6 hidden sm:table-cell">Email</th>
                        <th class="py-3 px-6">Téléphone</th>
                        <th class="py-3 px-6">Lots rattachés</th>
                        <th class="py-3 px-6 hidden md:table-cell">Adresse</th>
                        <th class="py-3 px-6 text-right hidden md:table-cell">Inscrit le</th>
                    </tr>
                </thead>
                <tbody data-contenu-filtre class="divide-y divide-slate-100 text-slate-700">
                    <?php if (empty($coproprietaires)): ?>
                        <?php
                        $etatVideTitre = 'Aucun copropriétaire trouvé';
                        $etatVideDetail = 'Commencez par ajouter un premier copropriétaire ou ajustez vos critères de recherche.';
                        $etatVideLien = 'ajouter-coproprietaire.php';
                        $etatVideLienTexte = 'Ajouter un copropriétaire';
                        $etatVideIcone = 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z';
                        $etatVideDansTable = true;
                        $etatVideColspan = 6;
                        require __DIR__ . '/includes/etat-vide.php';
                        ?>
                    <?php else: ?>
                        <?php foreach ($coproprietaires as $copro): 
                            $initials = mb_strtoupper(mb_substr($copro['prenom'], 0, 1) . mb_substr($copro['nom'], 0, 1));
                        ?>
                            <tr class="group hover:bg-slate-50/80 transition-colors duration-150">
                                <!-- Identité avec avatar d'initiales -->
                                <td class="py-3.5 px-6 whitespace-nowrap border-l-2 border-transparent transition-colors duration-150 ease-out group-hover:border-sky-500/60">
                                    <div class="flex items-center gap-3">
                                        <div class="w-9 h-9 rounded-full bg-slate-100 border border-slate-200 text-slate-600 flex items-center justify-center font-semibold text-xs tracking-tight">
                                            <?= htmlspecialchars($initials) ?>
                                        </div>
                                        <div>
                                            <span class="font-medium text-slate-900 block"><?= htmlspecialchars($copro['nom'] . ' ' . $copro['prenom']) ?></span>
                                            <span class="sm:hidden block max-w-[10rem] truncate text-xs text-slate-400"><?= htmlspecialchars($copro['email']) ?></span>
                                            <span class="hidden sm:block text-xs text-slate-400">ID: #<?= (int)$copro['id'] ?></span>
                                        </div>
                                    </div>
                                </td>

                                <!-- Email -->
                                <td class="py-3.5 px-6 whitespace-nowrap hidden sm:table-cell">
                                    <a href="mailto:<?= htmlspecialchars($copro['email']) ?>" class="text-sky-600 hover:text-sky-800 text-sm font-medium transition-colors duration-150 ease-out">
                                        <?= htmlspecialchars($copro['email']) ?>
                                    </a>
                                </td>

                                <!-- Téléphone -->
                                <td class="py-3.5 px-6 whitespace-nowrap text-slate-600 text-sm">
                                    <?php if (!empty($copro['telephone'])): ?>
                                        <span><?= htmlspecialchars($copro['telephone']) ?></span>
                                    <?php else: ?>
                                        <span class="text-xs text-slate-400 italic">Non renseigné</span>
                                    <?php endif; ?>
                                </td>

                                <!-- Lots rattachés -->
                                <td class="py-3.5 px-6 whitespace-nowrap">
                                    <?php if ($copro['nb_lots'] > 0): ?>
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-800 border border-slate-200">
                                            <?= (int)$copro['nb_lots'] ?> lot<?= $copro['nb_lots'] > 1 ? 's' : '' ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-xs text-slate-400">Aucun lot</span>
                                    <?php endif; ?>
                                </td>

                                <!-- Adresse -->
                                <td class="py-3.5 px-6 text-xs text-slate-500 max-w-xs truncate hidden md:table-cell">
                                    <?= !empty($copro['adresse']) ? htmlspecialchars($copro['adresse']) : '<span class="italic text-slate-400">Non renseignée</span>' ?>
                                </td>

                                <!-- Date d'inscription -->
                                <td class="py-3.5 px-6 text-right whitespace-nowrap text-xs text-slate-500 tabular-nums hidden md:table-cell">
                                    <?= date('d/m/Y', strtotime($copro['created_at'])) ?>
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
