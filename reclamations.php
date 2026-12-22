<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/format.php';
require_once __DIR__ . '/config/database.php';
exigerRole(['ADMIN', 'SYNDIC']);

$pageTitle = 'Réclamations';
$feuilleSurcouche = 'includes/registre.css';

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
    exigerCSRF();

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

<div class="registre">
    <?php require_once __DIR__ . '/includes/flash.php'; ?>

    <?php if (!$baseDisponible): ?>
        <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-amber-800 text-sm">
            <p class="font-semibold">Information base de données :</p>
            <p class="mt-1 text-amber-700">Impossible de charger les réclamations. Vérifiez votre configuration MySQL.</p>
        </div>
    <?php endif; ?>

    <div class="entete-reg">
        <div>
            <h2 class="titre-reg">Réclamations &amp; demandes</h2>
            <p class="sous-titre-reg">Tickets ouverts depuis l'espace copropriétaire : statut et réponse transmis en temps réel.</p>
        </div>
    </div>

    <!-- Les quatre compteurs sont la seule bande de situation du projet :
         à traiter, en cours, clôturées, au total. -->
    <div class="situation">
        <div class="pos">
            <div class="caps">À traiter</div>
            <div class="v"><?= (int)$stats['nouvelles'] ?></div>
        </div>
        <div class="pos">
            <div class="caps">En cours</div>
            <div class="v"><?= (int)$stats['en_cours'] ?></div>
        </div>
        <div class="pos">
            <div class="caps">Clôturées</div>
            <div class="v"><?= (int)$stats['soldees'] ?></div>
        </div>
        <div class="pos">
            <div class="caps">Au total</div>
            <div class="v"><?= (int)$stats['total'] ?></div>
        </div>
    </div>


    <!-- Barre de filtres et recherche -->
    <div class="barre-filtres">
        <form method="GET" action="reclamations.php" class="recherche-instantanee flex flex-wrap items-center gap-3">
            <select name="statut" aria-label="Filtrer par statut" onchange="this.form.submit()"
                class="champ-reg h-10 px-3 pr-8 rounded-lg border text-sm text-slate-700 bg-white transition-colors duration-150 ease-out hover:border-slate-400 focus:outline-none">
                <option value="">Tous les statuts</option>
                <?php foreach (statutsReclamation() as $cle => $infos): ?>
                    <option value="<?= htmlspecialchars($cle) ?>" <?= $filterStatut === $cle ? 'selected' : '' ?>><?= htmlspecialchars($infos['label']) ?></option>
                <?php endforeach; ?>
            </select>

            <select name="immeuble_id" aria-label="Filtrer par copropriété" onchange="this.form.submit()"
                class="champ-reg h-10 px-3 pr-8 rounded-lg border text-sm text-slate-700 bg-white transition-colors duration-150 ease-out hover:border-slate-400 focus:outline-none">
                <option value="">Toutes les copropriétés</option>
                <?php foreach ($immeublesList as $immeuble): ?>
                    <option value="<?= (int) $immeuble['id'] ?>" <?= $filterImmeuble === (int) $immeuble['id'] ? 'selected' : '' ?>><?= htmlspecialchars($immeuble['nom']) ?></option>
                <?php endforeach; ?>
            </select>

            <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Rechercher un copropriétaire ou un terme…"
                class="champ-reg h-10 flex-1 min-w-[220px] px-3 rounded-lg border text-sm text-slate-700 placeholder:text-slate-400 focus:outline-none transition-colors duration-150 ease-out">

            <button type="submit" class="btn h-10 px-4 text-sm">
                Rechercher
            </button>

            <?php if ($filterStatut !== '' || $filterImmeuble > 0 || $search !== ''): ?>
                <a href="reclamations.php" class="raz-filtre">Réinitialiser</a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Registre à cinq colonnes. -->
    <section class="reg reg-wide">
        <div class="tete">
            <h2>Demandes</h2>
        </div>
        <table>
            <thead>
                <tr>
                    <th>Demande</th>
                    <th>Copropriétaire</th>
                    <th>Bien concerné</th>
                    <th>Statut</th>
                    <th>Traitement</th>
                </tr>
            </thead>
            <!-- data-contenu-filtre : zone remplacee par recherche.php lors d'une
                 frappe dans le champ q. A ne pas retirer. -->
            <tbody data-contenu-filtre>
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
                            $demandeur = trim(($reclamation['coproprietaire_prenom'] ?? '') . ' ' . ($reclamation['coproprietaire_nom'] ?? ''));
                        ?>
                            <tr>
                                <td>
                                    <span class="st st-dmd-<?= htmlspecialchars($reclamation['type_demande']) ?>"><s></s><?= htmlspecialchars($typeRe['label']) ?></span>
                                    <p class="note-desc"><?= nl2br(htmlspecialchars(mb_strimwidth($reclamation['description'], 0, 200, '…'))) ?></p>
                                    <span class="sous">Déposée le <?= date('d/m/Y', strtotime($reclamation['date_creation'])) ?> à <?= date('H:i', strtotime($reclamation['date_creation'])) ?></span>
                                </td>
                                <td>
                                    <?= htmlspecialchars($demandeur !== '' ? $demandeur : 'Copropriétaire supprimé') ?>
                                    <span class="sous"><?= htmlspecialchars($reclamation['coproprietaire_email'] ?? '—') ?></span>
                                </td>
                                <td>
                                    <?= $reclamation['lot_numero'] !== null ? htmlspecialchars((string) $reclamation['lot_numero']) : 'Parties communes' ?>
                                    <span class="sous"><?= htmlspecialchars($reclamation['immeuble_nom'] ?? '—') ?></span>
                                </td>
                                <td>
                                    <span class="st st-statut-<?= htmlspecialchars($reclamation['statut']) ?>"><s></s><?= htmlspecialchars(infosStatutReclamation((string) $reclamation['statut'])['label']) ?></span>
                                    <?php if (!empty($reclamation['date_traitement'])): ?>
                                        <span class="sous">le <?= date('d/m/Y', strtotime($reclamation['date_traitement'])) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <details class="zone-traitement">
                                        <summary>
                                            <?= $reclamation['reponse'] !== null || $reclamation['statut'] !== 'nouvelle' ? 'Modifier le traitement' : 'Traiter' ?>
                                        </summary>
                                        <form method="POST" action="<?= htmlspecialchars($urlCourante) ?>" class="form-traitement">
                                            <?= champCSRF() ?>
                                            <input type="hidden" name="action" value="traiter">
                                            <input type="hidden" name="reclamation_id" value="<?= (int) $reclamation['id'] ?>">

                                            <div>
                                                <span class="label-reg">Demande complète</span>
                                                <p class="zone-lecture"><?= htmlspecialchars($reclamation['description']) ?></p>
                                            </div>

                                            <div>
                                                <label class="label-reg" for="statut-<?= (int) $reclamation['id'] ?>">Statut</label>
                                                <select id="statut-<?= (int) $reclamation['id'] ?>" name="statut" class="champ-reg w-full h-9 px-2.5 text-xs">
                                                    <?php foreach (statutsReclamation() as $cle => $infosStatut): ?>
                                                        <option value="<?= htmlspecialchars($cle) ?>" <?= $reclamation['statut'] === $cle ? 'selected' : '' ?>><?= htmlspecialchars($infosStatut['label']) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>

                                            <div>
                                                <label class="label-reg" for="reponse-<?= (int) $reclamation['id'] ?>">Réponse au copropriétaire</label>
                                                <textarea id="reponse-<?= (int) $reclamation['id'] ?>" name="reponse" rows="3" maxlength="4000" placeholder="Intervention programmée, devis en cours, demande classée sans suite…"
                                                    class="champ-reg w-full px-2.5 py-2 text-xs"><?= htmlspecialchars($reclamation['reponse'] ?? '') ?></textarea>
                                            </div>

                                            <button type="submit" class="btn btn-fort w-full h-9 text-xs">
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
    </section>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>


