<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/format.php';
require_once __DIR__ . '/config/database.php';
exigerRole(['ADMIN', 'SYNDIC']);

$pageTitle = 'Réclamations';

// Les filtres GET sont conservés lors du renvoi après traitement (PRG)
$queryString = (string) ($_SERVER['QUERY_STRING'] ?? '');
$urlCourante = 'reclamations.php' . ($queryString !== '' ? '?' . $queryString : '');

$flashSuccess = $_SESSION['flash_success'] ?? null;
$flashErreur  = $_SESSION['flash_erreur'] ?? null;
unset($_SESSION['flash_success'], $_SESSION['flash_erreur']);

// Filtres de la liste
$filterStatut   = trim($_GET['statut'] ?? '');
$filterImmeuble = isset($_GET['immeuble_id']) && ctype_digit($_GET['immeuble_id']) ? (int) $_GET['immeuble_id'] : 0;
$search         = trim($_GET['q'] ?? '');

if ($filterStatut !== '' && !isset(statutsReclamation()[$filterStatut])) {
    $filterStatut = '';
}

/*
 * Traitement d'une demande : le statut et la réponse écrits ici sont
 * immédiatement visibles par le copropriétaire dans son espace.
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'traiter') {
    $reclamationId = (int) ($_POST['reclamation_id'] ?? 0);
    $statut        = (string) ($_POST['statut'] ?? '');
    $reponse       = trim((string) ($_POST['reponse'] ?? ''));

    if (!isset(statutsReclamation()[$statut])) {
        $_SESSION['flash_erreur'] = 'Le statut demandé est invalide.';
        rediriger($urlCourante);
    }

    if (mb_strlen($reponse) > 4000) {
        $_SESSION['flash_erreur'] = 'La réponse ne peut pas dépasser 4000 caractères.';
        rediriger($urlCourante);
    }

    if (in_array($statut, ['traitee', 'rejetee'], true) && $reponse === '') {
        $_SESSION['flash_erreur'] = "Précisez la suite donnée au copropriétaire avant de clôturer la demande.";
        rediriger($urlCourante);
    }

    try {
        $pdo = getPDO();
        $stmt = $pdo->prepare("
            UPDATE `reclamations`
            SET `statut` = :statut,
                `reponse` = :reponse,
                `traite_par` = :traite_par,
                `date_traitement` = NOW()
            WHERE `id` = :id
        ");
        $stmt->execute([
            ':statut'     => $statut,
            ':reponse'    => $reponse !== '' ? $reponse : null,
            ':traite_par' => (int) utilisateurConnecte()['id'],
            ':id'         => $reclamationId,
        ]);

        $_SESSION['flash_success'] = 'La demande a été mise à jour : le copropriétaire voit le nouveau statut dans son espace.';
    } catch (PDOException $e) {
        error_log('Erreur de traitement de réclamation : ' . $e->getMessage());
        $_SESSION['flash_erreur'] = "La mise à jour de la demande a échoué. Veuillez réessayer.";
    }

    rediriger($urlCourante);
}

$immeublesList   = [];
$reclamations    = [];
$stats           = ['total' => 0, 'nouvelles' => 0, 'en_cours' => 0, 'soldees' => 0];
$baseDisponible  = true;

try {
    $pdo = getPDO();

    $stmtImmeubles = $pdo->prepare("SELECT `id`, `nom` FROM `immeubles` ORDER BY `nom` ASC");
    $stmtImmeubles->execute();
    $immeublesList = $stmtImmeubles->fetchAll();

    $stmtStats = $pdo->query("
        SELECT COUNT(*) AS total,
               COALESCE(SUM(`statut` = 'nouvelle'), 0) AS nouvelles,
               COALESCE(SUM(`statut` = 'en_cours'), 0) AS en_cours,
               COALESCE(SUM(`statut` IN ('traitee', 'rejetee')), 0) AS soldees
        FROM `reclamations`
    ");
    $stats = array_map('intval', $stmtStats->fetch());

    $sql = "
        SELECT r.`id`, r.`type_demande`, r.`description`, r.`statut`, r.`reponse`,
               r.`date_creation`, r.`date_traitement`,
               c.`nom` AS coproprietaire_nom, c.`prenom` AS coproprietaire_prenom, c.`email` AS coproprietaire_email,
               l.`numero` AS lot_numero, i.`nom` AS immeuble_nom
        FROM `reclamations` r
        LEFT JOIN `coproprietaires` c ON c.`id` = r.`coproprietaire_id`
        LEFT JOIN `lots` l ON l.`id` = r.`lot_id`
        LEFT JOIN `immeubles` i ON i.`id` = r.`immeuble_id`
        WHERE 1=1
    ";
    $params = [];

    if ($filterStatut !== '') {
        $sql .= " AND r.`statut` = :statut";
        $params[':statut'] = $filterStatut;
    }

    if ($filterImmeuble > 0) {
        $sql .= " AND r.`immeuble_id` = :immeuble";
        $params[':immeuble'] = $filterImmeuble;
    }

    if ($search !== '') {
        $sql .= " AND (r.`description` LIKE :recherche OR CONCAT(c.`prenom`, ' ', c.`nom`) LIKE :recherche2)";
        $params[':recherche']  = '%' . $search . '%';
        $params[':recherche2'] = '%' . $search . '%';
    }

    // Les demandes à traiter remontent en premier
    $sql .= " ORDER BY (r.`statut` = 'nouvelle') DESC, (r.`statut` = 'en_cours') DESC, r.`date_creation` DESC";

    $stmtReclamations = $pdo->prepare($sql);
    $stmtReclamations->execute($params);
    $reclamations = $stmtReclamations->fetchAll();
} catch (PDOException $e) {
    $baseDisponible = false;
    error_log('Erreur affichage des réclamations : ' . $e->getMessage());
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-7xl mx-auto space-y-8">
    <?php require_once __DIR__ . '/includes/flash.php'; ?>

    <?php if (!$baseDisponible): ?>
        <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-amber-800 text-sm">
            <p class="font-semibold">Information base de données :</p>
            <p class="mt-1 text-amber-700">Impossible de charger les réclamations. Vérifiez votre configuration MySQL.</p>
        </div>
    <?php endif; ?>

    <!-- En-tête et compteurs -->
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold tracking-tight text-slate-900">Réclamations & demandes</h2>
            <p class="text-sm text-slate-500 mt-0.5">Tickets ouverts depuis l'espace copropriétaire : statut et réponse transmis en temps réel.</p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <div class="px-3.5 py-2 rounded-lg border border-slate-200 bg-white text-center shadow-sm">
                <span class="block text-[11px] font-semibold uppercase tracking-wide text-slate-400">À traiter</span>
                <span class="text-lg font-bold text-sky-600 tabular-nums"><?= $stats['nouvelles'] ?></span>
            </div>
            <div class="px-3.5 py-2 rounded-lg border border-slate-200 bg-white text-center shadow-sm">
                <span class="block text-[11px] font-semibold uppercase tracking-wide text-slate-400">En cours</span>
                <span class="text-lg font-bold text-amber-600 tabular-nums"><?= $stats['en_cours'] ?></span>
            </div>
            <div class="px-3.5 py-2 rounded-lg border border-slate-200 bg-white text-center shadow-sm">
                <span class="block text-[11px] font-semibold uppercase tracking-wide text-slate-400">Clôturées</span>
                <span class="text-lg font-bold text-emerald-600 tabular-nums"><?= $stats['soldees'] ?></span>
            </div>
            <div class="px-3.5 py-2 rounded-lg border border-slate-200 bg-white text-center shadow-sm">
                <span class="block text-[11px] font-semibold uppercase tracking-wide text-slate-400">Au total</span>
                <span class="text-lg font-bold text-slate-900 tabular-nums"><?= $stats['total'] ?></span>
            </div>
        </div>
    </div>


    <!-- Barre de filtres et recherche -->
    <div class="bg-white p-4 rounded-lg border border-slate-200/70 shadow-sm">
        <form method="GET" action="reclamations.php" class="recherche-instantanee flex flex-wrap items-center gap-3">
            <select name="statut" aria-label="Filtrer par statut" onchange="this.form.submit()"
                class="h-10 px-3 pr-8 rounded-lg border border-slate-300 text-sm text-slate-700 bg-white transition-colors duration-150 ease-out hover:border-slate-400 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
                <option value="">Tous les statuts</option>
                <?php foreach (statutsReclamation() as $cle => $infos): ?>
                    <option value="<?= htmlspecialchars($cle) ?>" <?= $filterStatut === $cle ? 'selected' : '' ?>><?= htmlspecialchars($infos['label']) ?></option>
                <?php endforeach; ?>
            </select>

            <select name="immeuble_id" aria-label="Filtrer par copropriété" onchange="this.form.submit()"
                class="h-10 px-3 pr-8 rounded-lg border border-slate-300 text-sm text-slate-700 bg-white transition-colors duration-150 ease-out hover:border-slate-400 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
                <option value="">Toutes les copropriétés</option>
                <?php foreach ($immeublesList as $immeuble): ?>
                    <option value="<?= (int) $immeuble['id'] ?>" <?= $filterImmeuble === (int) $immeuble['id'] ? 'selected' : '' ?>><?= htmlspecialchars($immeuble['nom']) ?></option>
                <?php endforeach; ?>
            </select>

            <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Rechercher un copropriétaire ou un terme…"
                class="h-10 flex-1 min-w-[220px] px-3 rounded-lg border border-slate-300 text-sm text-slate-700 placeholder:text-slate-400 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20 transition-colors duration-150 ease-out">

            <button type="submit" class="h-10 px-4 rounded-lg text-sm font-semibold text-slate-700 bg-slate-100 border border-slate-200 transition duration-150 ease-out hover:bg-slate-200 hover:shadow-md hover:-translate-y-0.5 active:translate-y-0 active:scale-95">
                Rechercher
            </button>

            <?php if ($filterStatut !== '' || $filterImmeuble > 0 || $search !== ''): ?>
                <a href="reclamations.php" class="h-10 inline-flex items-center px-3 rounded-lg text-xs font-semibold text-slate-500 border border-slate-200 transition duration-150 ease-out hover:text-slate-800 hover:border-slate-300 active:scale-95">
                    Réinitialiser
                </a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Liste des demandes -->
    <div class="bg-white rounded-lg border border-slate-200/70 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50/80 border-b border-slate-200 text-[11px] uppercase tracking-wider text-slate-500 font-semibold">
                    <tr>
                        <th class="py-3.5 px-6">Demande</th>
                        <th class="py-3.5 px-4 hidden sm:table-cell">Copropriétaire</th>
                        <th class="py-3.5 px-4 hidden md:table-cell">Bien concerné</th>
                        <th class="py-3.5 px-4">Statut</th>
                        <th class="py-3.5 px-6 text-right">Traitement</th>
                    </tr>
                </thead>
                <tbody data-contenu-filtre class="divide-y divide-slate-100">
                    <?php if (empty($reclamations)): ?>
                        <?php
                        $filtresActifs = $filterStatut !== '' || $filterImmeuble > 0 || $search !== '';
                        $etatVideTitre = $filtresActifs
                            ? 'Aucune demande ne correspond aux filtres sélectionnés'
                            : 'Aucune demande déposée pour le moment';
                        $etatVideDetail = $filtresActifs
                            ? 'Élargissez ou réinitialisez vos critères pour retrouver vos demandes.'
                            : 'Les demandes des copropriétaires apparaîtront ici.';
                        $etatVideIcone = 'M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z';
                        $etatVideDansTable = true;
                        $etatVideColspan = 5;
                        require __DIR__ . '/includes/etat-vide.php';
                        ?>
                    <?php else: ?>
                        <?php foreach ($reclamations as $reclamation):
                            $typeRe    = infosTypeDemande((string) $reclamation['type_demande']);
                            $statutRe  = infosStatutReclamation((string) $reclamation['statut']);
                            $demandeur = trim(($reclamation['coproprietaire_prenom'] ?? '') . ' ' . ($reclamation['coproprietaire_nom'] ?? ''));
                        ?>
                            <tr class="align-top hover:bg-slate-50/80 transition-colors duration-150 ease-out">
                                <td class="py-4 px-6">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold border <?= $typeRe['badge'] ?>">
                                        <?= htmlspecialchars($typeRe['label']) ?>
                                    </span>
                                    <p class="text-sm text-slate-700 mt-2 max-w-xl"><?= nl2br(htmlspecialchars(mb_strimwidth($reclamation['description'], 0, 200, '…'))) ?></p>
                                    <span class="block text-[11px] text-slate-400 mt-1.5">Déposée le <?= date('d/m/Y', strtotime($reclamation['date_creation'])) ?> à <?= date('H:i', strtotime($reclamation['date_creation'])) ?></span>
                                </td>
                                <td class="py-4 px-4 whitespace-nowrap hidden sm:table-cell">
                                    <span class="block font-semibold text-slate-800 text-xs"><?= htmlspecialchars($demandeur !== '' ? $demandeur : 'Copropriétaire supprimé') ?></span>
                                    <span class="block text-[11px] text-slate-400 mt-0.5"><?= htmlspecialchars($reclamation['coproprietaire_email'] ?? '—') ?></span>
                                </td>
                                <td class="py-4 px-4 text-xs text-slate-600 whitespace-nowrap hidden md:table-cell">
                                    <?= $reclamation['lot_numero'] !== null ? 'Lot ' . htmlspecialchars($reclamation['lot_numero']) : 'Parties communes' ?>
                                    <span class="block text-[11px] text-slate-400 mt-0.5"><?= htmlspecialchars($reclamation['immeuble_nom'] ?? '—') ?></span>
                                </td>
                                <td class="py-4 px-4 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold border <?= $statutRe['badge'] ?>">
                                        <?= htmlspecialchars($statutRe['label']) ?>
                                    </span>
                                    <?php if (!empty($reclamation['date_traitement'])): ?>
                                        <span class="block text-[11px] text-slate-400 mt-1">le <?= date('d/m/Y', strtotime($reclamation['date_traitement'])) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-4 px-6 text-right">
                                    <details class="inline-block w-full max-w-[260px] text-left">
                                        <summary class="cursor-pointer list-none inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-semibold text-sky-700 bg-sky-50 border border-sky-100 transition duration-150 ease-out hover:bg-sky-100 hover:shadow-md hover:-translate-y-0.5 active:translate-y-0 active:scale-95 [&::-webkit-details-marker]:hidden">
                                            <?= $reclamation['reponse'] !== null || $reclamation['statut'] !== 'nouvelle' ? 'Modifier le traitement' : 'Traiter' ?>
                                        </summary>
                                        <form method="POST" action="<?= htmlspecialchars($urlCourante) ?>" class="mt-3 p-3.5 rounded-lg border border-slate-200 bg-slate-50/80 space-y-2.5">
                                            <input type="hidden" name="action" value="traiter">
                                            <input type="hidden" name="reclamation_id" value="<?= (int) $reclamation['id'] ?>">

                                            <div>
                                                <span class="block text-[11px] font-semibold text-slate-500 mb-1">Demande complète</span>
                                                <p class="max-h-32 overflow-y-auto text-[11px] leading-relaxed text-slate-600 whitespace-pre-line border border-slate-200 rounded-lg bg-white px-2.5 py-2"><?= htmlspecialchars($reclamation['description']) ?></p>
                                            </div>

                                            <div>
                                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Statut</label>
                                                <select name="statut" class="w-full h-9 px-2.5 rounded-lg border border-slate-300 text-xs text-slate-700 bg-white focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20 transition-colors duration-150 ease-out">
                                                    <?php foreach (statutsReclamation() as $cle => $infosStatut): ?>
                                                        <option value="<?= htmlspecialchars($cle) ?>" <?= $reclamation['statut'] === $cle ? 'selected' : '' ?>><?= htmlspecialchars($infosStatut['label']) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>

                                            <div>
                                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Réponse au copropriétaire</label>
                                                <textarea name="reponse" rows="3" maxlength="4000" placeholder="Intervention programmée, devis en cours, demande classée sans suite…"
                                                    class="w-full px-2.5 py-2 rounded-lg border border-slate-300 text-xs text-slate-700 placeholder:text-slate-400 bg-white focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20 transition-colors duration-150 ease-out"><?= htmlspecialchars($reclamation['reponse'] ?? '') ?></textarea>
                                            </div>

                                            <button type="submit" class="w-full h-9 rounded-lg text-xs font-semibold text-white bg-sky-600 transition duration-150 ease-out hover:bg-sky-700 hover:shadow-md active:scale-95">
                                                Enregistrer
                                            </button>
                                        </form>
                                    </details>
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


