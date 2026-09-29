<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/documents.php';
require_once __DIR__ . '/includes/format.php';
require_once __DIR__ . '/config/database.php';
exigerRole(['ADMIN', 'SYNDIC']);

$pageTitle = 'Documents & PV';

$erreurs = [];
$saisie = [
    'titre'                 => '',
    'type'                  => 'pv_ag',
    'immeuble_id'           => '',
    'date_document'         => date('Y-m-d'),
    'description'           => '',
    'lien_externe'          => '',
    'visible_proprietaires' => '1',
];

$flashSuccess = $_SESSION['flash_success'] ?? null;
$flashErreur  = $_SESSION['flash_erreur'] ?? null;
unset($_SESSION['flash_success'], $_SESSION['flash_erreur']);

// Filtres de la liste
$filterImmeuble = isset($_GET['immeuble_id']) && ctype_digit($_GET['immeuble_id']) ? (int) $_GET['immeuble_id'] : 0;
$filterType     = trim($_GET['type'] ?? '');
$search         = trim($_GET['q'] ?? '');

if ($filterType !== '' && !isset(typesDocument()[$filterType])) {
    $filterType = '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'ajouter_document') {
        $saisie = [
            'titre'                 => trim((string) ($_POST['titre'] ?? '')),
            'type'                  => (string) ($_POST['type'] ?? ''),
            'immeuble_id'           => trim((string) ($_POST['immeuble_id'] ?? '')),
            'date_document'         => trim((string) ($_POST['date_document'] ?? '')),
            'description'           => trim((string) ($_POST['description'] ?? '')),
            'lien_externe'          => trim((string) ($_POST['lien_externe'] ?? '')),
            'visible_proprietaires' => ($_POST['visible_proprietaires'] ?? '1') === '1' ? '1' : '0',
        ];

        if ($saisie['titre'] === '' || mb_strlen($saisie['titre']) > 150) {
            $erreurs['titre'] = "Le titre est obligatoire (150 caractères maximum).";
        }

        if (!isset(typesDocument()[$saisie['type']])) {
            $erreurs['type'] = "Veuillez sélectionner un type de document valide.";
        }

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $saisie['date_document'])) {
            $erreurs['date_document'] = "La date du document est invalide.";
        }

        if ($saisie['immeuble_id'] !== '' && !ctype_digit($saisie['immeuble_id'])) {
            $erreurs['immeuble_id'] = "La copropriété sélectionnée est invalide.";
        }

        if (mb_strlen($saisie['description']) > 255) {
            $erreurs['description'] = "Le commentaire ne peut pas dépasser 255 caractères.";
        }

        if ($saisie['lien_externe'] !== '' && !filter_var($saisie['lien_externe'], FILTER_VALIDATE_URL)) {
            $erreurs['lien_externe'] = "Le lien indiqué n'est pas une adresse valide (https://...).";
        }

        $televersement = televerserFichierDocument($_FILES['fichier'] ?? []);

        if ($televersement['erreur'] !== null) {
            $erreurs['fichier'] = $televersement['erreur'];
        } elseif ($televersement['chemin'] === null && $saisie['lien_externe'] === '') {
            $erreurs['fichier'] = "Joignez un fichier (PDF, JPG ou PNG) ou renseignez un lien externe.";
        }

        if (empty($erreurs)) {
            try {
                $pdo = getPDO();
                $stmtInsert = $pdo->prepare("
                    INSERT INTO `documents`
                        (`immeuble_id`, `titre`, `type`, `date_document`, `fichier`, `lien_externe`,
                         `description`, `visible_proprietaires`, `ajoute_par`)
                    VALUES
                        (:immeuble_id, :titre, :type, :date_document, :fichier, :lien_externe,
                         :description, :visible_proprietaires, :ajoute_par)
                ");
                $stmtInsert->execute([
                    ':immeuble_id'           => $saisie['immeuble_id'] !== '' ? (int) $saisie['immeuble_id'] : null,
                    ':titre'                 => $saisie['titre'],
                    ':type'                  => $saisie['type'],
                    ':date_document'         => $saisie['date_document'],
                    ':fichier'               => $televersement['chemin'],
                    ':lien_externe'          => $saisie['lien_externe'] !== '' ? $saisie['lien_externe'] : null,
                    ':description'           => $saisie['description'] !== '' ? $saisie['description'] : null,
                    ':visible_proprietaires' => (int) $saisie['visible_proprietaires'],
                    ':ajoute_par'            => (int) utilisateurConnecte()['id'],
                ]);

                $_SESSION['flash_success'] = "Le document « " . $saisie['titre'] . " » a été publié pour les copropriétaires concernés.";
                rediriger('documents.php');
            } catch (PDOException $e) {
                error_log('Erreur ajout document : ' . $e->getMessage());
                supprimerFichierDocument($televersement['chemin']);
                $erreurs['general'] = "Le document n'a pas pu être enregistré. Veuillez réessayer.";
            }
        }
    }

    if ($action === 'basculer_visibilite') {
        $documentId = (int) ($_POST['document_id'] ?? 0);

        try {
            $pdo = getPDO();
            $stmt = $pdo->prepare("UPDATE `documents` SET `visible_proprietaires` = 1 - `visible_proprietaires` WHERE `id` = :id");
            $stmt->execute([':id' => $documentId]);

            $_SESSION['flash_success'] = "La visibilité du document a été mise à jour.";
        } catch (PDOException $e) {
            error_log('Erreur de bascule de visibilité : ' . $e->getMessage());
            $_SESSION['flash_erreur'] = "La mise à jour de la visibilité a échoué.";
        }

        rediriger('documents.php');
    }

    if ($action === 'supprimer_document') {
        $documentId = (int) ($_POST['document_id'] ?? 0);

        try {
            $pdo = getPDO();
            $stmt = $pdo->prepare("SELECT `titre`, `fichier` FROM `documents` WHERE `id` = :id");
            $stmt->execute([':id' => $documentId]);
            $document = $stmt->fetch();

            if ($document) {
                $stmtSuppr = $pdo->prepare("DELETE FROM `documents` WHERE `id` = :id");
                $stmtSuppr->execute([':id' => $documentId]);
                supprimerFichierDocument($document['fichier']);

                $_SESSION['flash_success'] = "Le document « " . $document['titre'] . " » a été supprimé.";
            }
        } catch (PDOException $e) {
            error_log('Erreur de suppression de document : ' . $e->getMessage());
            $_SESSION['flash_erreur'] = "La suppression du document a échoué.";
        }

        rediriger('documents.php');
    }
}

$immeublesList = [];
$documentsList = [];
$depensesJustificatifs = [];
$stats = ['total' => 0, 'publies' => 0];
$baseDisponible = true;

try {
    $pdo = getPDO();

    $stmtImmeubles = $pdo->prepare("SELECT `id`, `nom`, `ville` FROM `immeubles` ORDER BY `nom` ASC");
    $stmtImmeubles->execute();
    $immeublesList = $stmtImmeubles->fetchAll();

    $stmtStats = $pdo->query("SELECT COUNT(*) AS total, COALESCE(SUM(`visible_proprietaires` = 1), 0) AS publies FROM `documents`");
    $stats = array_map('intval', $stmtStats->fetch());

    $sql = "
        SELECT d.`id`, d.`titre`, d.`type`, d.`date_document`, d.`fichier`, d.`lien_externe`, d.`description`,
               d.`visible_proprietaires`,
               i.`nom` AS immeuble_nom,
               CONCAT(u.`prenom`, ' ', u.`nom`) AS auteur
        FROM `documents` d
        LEFT JOIN `immeubles` i ON i.`id` = d.`immeuble_id`
        LEFT JOIN `utilisateurs` u ON u.`id` = d.`ajoute_par`
        WHERE 1=1
    ";
    $params = [];

    if ($filterImmeuble > 0) {
        $sql .= " AND d.`immeuble_id` = :immeuble";
        $params[':immeuble'] = $filterImmeuble;
    }

    if ($filterType !== '') {
        $sql .= " AND d.`type` = :type";
        $params[':type'] = $filterType;
    }

    if ($search !== '') {
        $sql .= " AND (d.`titre` LIKE :s1 OR d.`description` LIKE :s2)";
        $params[':s1'] = '%' . $search . '%';
        $params[':s2'] = '%' . $search . '%';
    }

    $sql .= " ORDER BY d.`date_document` DESC, d.`id` DESC";

    $stmtDocuments = $pdo->prepare($sql);
    $stmtDocuments->execute($params);
    $documentsList = $stmtDocuments->fetchAll();

    // Justificatifs joints aux dépenses : publiés aux copropriétaires dans l'onglet Documents
    $stmtJustificatifs = $pdo->prepare("
        SELECT d.`id`, d.`titre`, d.`date_depense`, d.`montant`, d.`justificatif`, i.`nom` AS immeuble_nom
        FROM `depenses` d
        LEFT JOIN `immeubles` i ON i.`id` = d.`immeuble_id`
        WHERE d.`justificatif` IS NOT NULL AND d.`justificatif` <> ''
        ORDER BY d.`date_depense` DESC, d.`id` DESC
        LIMIT 20
    ");
    $stmtJustificatifs->execute();
    $depensesJustificatifs = $stmtJustificatifs->fetchAll();
} catch (PDOException $e) {
    $baseDisponible = false;
    error_log('Erreur gestion des documents : ' . $e->getMessage());
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-7xl mx-auto space-y-8">
    <!-- Messages flash -->
    <?php require_once __DIR__ . '/includes/flash.php'; ?>

    <?php if (!$baseDisponible): ?>
        <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-amber-800 text-sm">
            <p class="font-semibold">Information base de données :</p>
            <p class="mt-1 text-amber-700">Impossible de charger les documents. Vérifiez votre configuration MySQL.</p>
        </div>
    <?php endif; ?>

    <!-- En-tête -->
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold tracking-tight text-slate-900">Documents & PV</h2>
            <p class="text-sm text-slate-500 mt-0.5">Publication des procès-verbaux, attestations et contrats consultables par les copropriétaires.</p>
        </div>
        <div class="flex items-center gap-4 text-right">
            <div>
                <span class="text-xs text-slate-500 block">Au total</span>
                <span class="text-xl font-bold text-slate-900 tabular-nums"><?= $stats['total'] ?></span>
            </div>
            <div>
                <span class="text-xs text-slate-500 block">Visibles côté propriétaire</span>
                <span class="text-xl font-bold text-emerald-600 tabular-nums"><?= $stats['publies'] ?></span>
            </div>
        </div>
    </div>

    <!-- Publication d'un document -->
    <details class="group bg-white rounded-lg border border-slate-200/70 shadow-sm overflow-hidden">
        <summary class="cursor-pointer list-none flex items-center justify-between px-5 py-4 text-sm font-semibold text-slate-900 transition-colors duration-150 ease-out hover:bg-slate-50/80">
            <span class="flex items-center gap-2">
                <svg class="w-4 h-4 text-sky-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                </svg>
                Publier un document
            </span>
            <span class="text-xs font-medium text-slate-400 transition-transform duration-150 ease-out group-open:rotate-180" aria-hidden="true">&#9662;</span>
        </summary>

        <form method="POST" action="documents.php" enctype="multipart/form-data" class="px-5 pb-5 pt-1 border-t border-slate-100 space-y-4">
            <input type="hidden" name="action" value="ajouter_document">

            <?php if (!empty($erreurs['general'])): ?>
                <div class="rounded-lg border border-rose-200 bg-rose-50 p-3 text-sm text-rose-700"><?= htmlspecialchars($erreurs['general']) ?></div>
            <?php endif; ?>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="md:col-span-2">
                    <label for="doc-titre" class="block text-xs font-semibold text-slate-600 mb-1.5">Titre du document <span class="text-rose-500">*</span></label>
                    <input type="text" id="doc-titre" name="titre" maxlength="150" required value="<?= htmlspecialchars($saisie['titre']) ?>"
                        class="w-full h-10 px-3 rounded-lg border <?= isset($erreurs['titre']) ? 'border-rose-300' : 'border-slate-300' ?> text-sm text-slate-700 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20 transition-colors duration-150 ease-out">
                    <?php if (isset($erreurs['titre'])): ?>
                        <p class="mt-1 text-xs text-rose-600"><?= htmlspecialchars($erreurs['titre']) ?></p>
                    <?php endif; ?>
                </div>

                <div>
                    <label for="doc-type" class="block text-xs font-semibold text-slate-600 mb-1.5">Type <span class="text-rose-500">*</span></label>
                    <select id="doc-type" name="type" class="w-full h-10 px-3 rounded-lg border <?= isset($erreurs['type']) ? 'border-rose-300' : 'border-slate-300' ?> text-sm text-slate-700 bg-white focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20 transition-colors duration-150 ease-out">
                        <?php foreach (typesDocument() as $cle => $info): ?>
                            <option value="<?= htmlspecialchars($cle) ?>" <?= $saisie['type'] === $cle ? 'selected' : '' ?>><?= htmlspecialchars($info['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($erreurs['type'])): ?>
                        <p class="mt-1 text-xs text-rose-600"><?= htmlspecialchars($erreurs['type']) ?></p>
                    <?php endif; ?>
                </div>

                <div>
                    <label for="doc-immeuble" class="block text-xs font-semibold text-slate-600 mb-1.5">Copropriété</label>
                    <select id="doc-immeuble" name="immeuble_id" class="w-full h-10 px-3 rounded-lg border <?= isset($erreurs['immeuble_id']) ? 'border-rose-300' : 'border-slate-300' ?> text-sm text-slate-700 bg-white focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20 transition-colors duration-150 ease-out">
                        <option value="">Toutes les copropriétés</option>
                        <?php foreach ($immeublesList as $immeuble): ?>
                            <option value="<?= (int) $immeuble['id'] ?>" <?= $saisie['immeuble_id'] === (string) $immeuble['id'] ? 'selected' : '' ?>><?= htmlspecialchars($immeuble['nom']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($erreurs['immeuble_id'])): ?>
                        <p class="mt-1 text-xs text-rose-600"><?= htmlspecialchars($erreurs['immeuble_id']) ?></p>
                    <?php endif; ?>
                </div>

                <div>
                    <label for="doc-date" class="block text-xs font-semibold text-slate-600 mb-1.5">Date du document <span class="text-rose-500">*</span></label>
                    <input type="date" id="doc-date" name="date_document" required value="<?= htmlspecialchars($saisie['date_document']) ?>"
                        class="w-full h-10 px-3 rounded-lg border <?= isset($erreurs['date_document']) ? 'border-rose-300' : 'border-slate-300' ?> text-sm text-slate-700 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20 transition-colors duration-150 ease-out">
                    <?php if (isset($erreurs['date_document'])): ?>
                        <p class="mt-1 text-xs text-rose-600"><?= htmlspecialchars($erreurs['date_document']) ?></p>
                    <?php endif; ?>
                </div>

                <div>
                    <label for="doc-fichier" class="block text-xs font-semibold text-slate-600 mb-1.5">Fichier (PDF, JPG ou PNG)</label>
                    <input type="file" id="doc-fichier" name="fichier" accept=".pdf,.jpg,.jpeg,.png"
                        class="w-full text-sm text-slate-600 file:mr-3 file:px-3 file:py-2 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-sky-50 file:text-sky-700 hover:file:bg-sky-100 transition-colors duration-150 ease-out">
                    <?php if (isset($erreurs['fichier'])): ?>
                        <p class="mt-1 text-xs text-rose-600"><?= htmlspecialchars($erreurs['fichier']) ?></p>
                    <?php endif; ?>
                </div>

                <div class="md:col-span-3">
                    <label for="doc-lien" class="block text-xs font-semibold text-slate-600 mb-1.5">Ou lien externe (drive, site de la mairie…)</label>
                    <input type="url" id="doc-lien" name="lien_externe" placeholder="https://" value="<?= htmlspecialchars($saisie['lien_externe']) ?>"
                        class="w-full h-10 px-3 rounded-lg border <?= isset($erreurs['lien_externe']) ? 'border-rose-300' : 'border-slate-300' ?> text-sm text-slate-700 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20 transition-colors duration-150 ease-out">
                    <?php if (isset($erreurs['lien_externe'])): ?>
                        <p class="mt-1 text-xs text-rose-600"><?= htmlspecialchars($erreurs['lien_externe']) ?></p>
                    <?php endif; ?>
                </div>

                <div class="md:col-span-3">
                    <label for="doc-description" class="block text-xs font-semibold text-slate-600 mb-1.5">Commentaire affiché aux propriétaires</label>
                    <textarea id="doc-description" name="description" rows="2" maxlength="255"
                        class="w-full px-3 py-2 rounded-lg border <?= isset($erreurs['description']) ? 'border-rose-300' : 'border-slate-300' ?> text-sm text-slate-700 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20 transition-colors duration-150 ease-out"><?= htmlspecialchars($saisie['description']) ?></textarea>
                    <?php if (isset($erreurs['description'])): ?>
                        <p class="mt-1 text-xs text-rose-600"><?= htmlspecialchars($erreurs['description']) ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <label class="flex items-center gap-2 text-sm text-slate-600 cursor-pointer">
                    <input type="checkbox" name="visible_proprietaires" value="1" <?= $saisie['visible_proprietaires'] === '1' ? 'checked' : '' ?>
                        class="w-4 h-4 rounded border-slate-300 text-sky-600 focus:ring-sky-500/30 transition-colors duration-150 ease-out">
                    Visible depuis l'espace propriétaire
                </label>
                <button type="submit" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg text-sm font-semibold text-white bg-sky-600 shadow-sm transition duration-150 ease-out hover:bg-sky-700 hover:shadow-md hover:-translate-y-0.5 active:translate-y-0 active:scale-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-sky-500">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M12 4v12m0 0l-4-4m4 4l4-4"/>
                    </svg>
                    Publier
                </button>
            </div>
        </form>
    </details>

    <!-- Barre de filtres et recherche -->
    <div class="bg-white p-4 rounded-lg border border-slate-200/70 shadow-sm">
        <form method="GET" action="documents.php" class="recherche-instantanee flex flex-wrap items-center gap-3">
            <select name="immeuble_id" aria-label="Filtrer par copropriété" onchange="this.form.submit()"
                class="h-10 px-3 pr-8 rounded-lg border border-slate-300 text-sm text-slate-700 bg-white transition-colors duration-150 ease-out hover:border-slate-400 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
                <option value="">Toutes les copropriétés</option>
                <?php foreach ($immeublesList as $immeuble): ?>
                    <option value="<?= (int) $immeuble['id'] ?>" <?= $filterImmeuble === (int) $immeuble['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($immeuble['nom']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="type" aria-label="Filtrer par type" onchange="this.form.submit()"
                class="h-10 px-3 pr-8 rounded-lg border border-slate-300 text-sm text-slate-700 bg-white transition-colors duration-150 ease-out hover:border-slate-400 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
                <option value="">Tous les types</option>
                <?php foreach (typesDocument() as $cle => $info): ?>
                    <option value="<?= htmlspecialchars($cle) ?>" <?= $filterType === $cle ? 'selected' : '' ?>><?= htmlspecialchars($info['label']) ?></option>
                <?php endforeach; ?>
            </select>

            <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Rechercher un titre ou un commentaire…"
                class="h-10 flex-1 min-w-[200px] px-3 rounded-lg border border-slate-300 text-sm text-slate-700 placeholder:text-slate-400 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20 transition-colors duration-150 ease-out">

            <button type="submit" class="h-10 px-4 rounded-lg text-sm font-semibold text-slate-700 bg-slate-100 border border-slate-200 transition duration-150 ease-out hover:bg-slate-200 hover:shadow-md hover:-translate-y-0.5 active:translate-y-0 active:scale-95">
                Rechercher
            </button>

            <?php if ($filterImmeuble > 0 || $filterType !== '' || $search !== ''): ?>
                <a href="documents.php" class="h-10 inline-flex items-center px-3 rounded-lg text-xs font-semibold text-slate-500 border border-slate-200 transition duration-150 ease-out hover:text-slate-800 hover:border-slate-300 active:scale-95">
                    Réinitialiser
                </a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Liste des documents -->
    <div class="bg-white rounded-lg border border-slate-200/70 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100">
            <h3 class="text-sm font-semibold text-slate-900">Documents publiés</h3>
            <p class="text-xs text-slate-500 mt-0.5"><?= count($documentsList) ?> document(s) correspondant aux critères</p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-slate-50 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">
                        <th class="py-3 px-6">Document</th>
                        <th class="py-3 px-4 hidden sm:table-cell">Copropriété</th>
                        <th class="py-3 px-4 hidden md:table-cell">Type</th>
                        <th class="py-3 px-4">Date</th>
                        <th class="py-3 px-4 hidden lg:table-cell">Portée</th>
                        <th class="py-3 px-6 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody data-contenu-filtre class="divide-y divide-slate-100">
                    <?php if (!$baseDisponible): ?>
                        <tr>
                            <td colspan="6" class="py-8 text-center text-slate-500">Base de données indisponible.</td>
                        </tr>
                    <?php elseif (empty($documentsList)): ?>
                        <?php
                        $etatVideTitre = 'Aucun document ne correspond à votre recherche';
                        $etatVideDetail = 'Publiez un procès-verbal ou modifiez vos critères de filtre.';
                        $etatVideDansTable = true;
                        $etatVideColspan = 6;
                        require __DIR__ . '/includes/etat-vide.php';
                        ?>
                    <?php else: ?>
                        <?php foreach ($documentsList as $doc): ?>
                            <?php $infoDoc = infosTypeDocument($doc['type']); ?>
                            <tr class="group hover:bg-slate-50/80 transition-colors duration-150">
                                <td class="py-3.5 px-6 border-l-2 border-transparent transition-colors duration-150 ease-out group-hover:border-sky-500/60">
                                    <div class="font-semibold text-slate-900"><?= htmlspecialchars($doc['titre']) ?></div>
                                    <?php if (!empty($doc['description'])): ?>
                                        <div class="text-xs text-slate-400 mt-0.5 italic"><?= htmlspecialchars($doc['description']) ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($doc['auteur'])): ?>
                                        <div class="text-xs text-slate-500 mt-0.5">Ajouté par <?= htmlspecialchars($doc['auteur']) ?></div>
                                    <?php endif; ?>
                                </td>

                                <td class="py-3.5 px-4 text-xs text-slate-500 whitespace-nowrap hidden sm:table-cell">
                                    <?= htmlspecialchars($doc['immeuble_nom'] ?? 'Toutes les copropriétés') ?>
                                </td>

                                <td class="py-3.5 px-4 whitespace-nowrap hidden md:table-cell">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium border <?= $infoDoc['badge'] ?>">
                                        <?= htmlspecialchars($infoDoc['label']) ?>
                                    </span>
                                </td>

                                <td class="py-3.5 px-4 text-xs text-slate-500 whitespace-nowrap tabular-nums">
                                    <?= date('d/m/Y', strtotime($doc['date_document'])) ?>
                                </td>

                                <td class="py-3.5 px-4 whitespace-nowrap hidden lg:table-cell">
                                    <?php if ((int) $doc['visible_proprietaires'] === 1): ?>
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium border border-emerald-200 bg-emerald-50 text-emerald-700">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            Visible aux propriétaires
                                        </span>
                                    <?php else: ?>
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium border border-slate-200 bg-slate-100 text-slate-600">
                                            <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                            Masqué
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <td class="py-3.5 px-6">
                                    <div class="flex items-center justify-end gap-2">
                                        <?php if (!empty($doc['fichier'])): ?>
                                            <a href="<?= urlConsultationDocument($doc) ?>" target="_blank" rel="noopener"
                                                class="inline-flex items-center px-2.5 py-1.5 rounded-lg text-xs font-semibold text-sky-700 bg-sky-50 border border-sky-100 transition duration-150 ease-out hover:bg-sky-100 hover:shadow-md hover:-translate-y-0.5 active:scale-95">
                                                Consulter
                                            </a>
                                        <?php elseif (!empty($doc['lien_externe'])): ?>
                                            <a href="<?= htmlspecialchars($doc['lien_externe']) ?>" target="_blank" rel="noopener noreferrer"
                                                class="inline-flex items-center px-2.5 py-1.5 rounded-lg text-xs font-semibold text-sky-700 bg-sky-50 border border-sky-100 transition duration-150 ease-out hover:bg-sky-100 hover:shadow-md hover:-translate-y-0.5 active:scale-95">
                                                Ouvrir le lien
                                            </a>
                                        <?php endif; ?>

                                        <form method="POST" action="documents.php" class="inline">
                                            <input type="hidden" name="action" value="basculer_visibilite">
                                            <input type="hidden" name="document_id" value="<?= (int) $doc['id'] ?>">
                                            <button type="submit" title="Rendre visible ou masquer le document"
                                                class="px-2.5 py-1.5 rounded-lg text-xs font-semibold text-slate-600 bg-white border border-slate-200 transition duration-150 ease-out hover:bg-slate-100 hover:shadow-md hover:-translate-y-0.5 active:scale-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500/40">
                                                Visibilité
                                            </button>
                                        </form>

                                        <form method="POST" action="documents.php" class="inline" data-confirm-titre="Supprimer ce document" data-confirm-action="Supprimer" data-confirm="Le document et son fichier seront définitivement supprimés : cette action est irréversible.">
                                            <input type="hidden" name="action" value="supprimer_document">
                                            <input type="hidden" name="document_id" value="<?= (int) $doc['id'] ?>">
                                            <button type="submit"
                                                class="px-2.5 py-1.5 rounded-lg text-xs font-semibold text-rose-600 bg-white border border-rose-100 transition duration-150 ease-out hover:bg-rose-50 active:scale-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-400/40">
                                                Supprimer
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Justificatifs des dépenses (accès depuis l'onglet Documents du propriétaire) -->
    <?php if ($baseDisponible && !empty($depensesJustificatifs)): ?>
        <div class="bg-white rounded-lg border border-slate-200/70 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100">
                <h3 class="text-sm font-semibold text-slate-900">Justificatifs de dépenses</h3>
                <p class="text-xs text-slate-500 mt-0.5">Pièces jointes des factures, automatiquement visibles dans l'espace propriétaire.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="bg-slate-50 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">
                            <th class="py-3 px-6">Dépense</th>
                            <th class="py-3 px-4">Copropriété</th>
                            <th class="py-3 px-4">Date</th>
                            <th class="py-3 px-6 text-right">Montant</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($depensesJustificatifs as $justificatif): ?>
                            <tr class="group hover:bg-slate-50/80 transition-colors duration-150">
                                <td class="py-3 px-6 border-l-2 border-transparent transition-colors duration-150 ease-out group-hover:border-sky-500/60">
                                    <div class="font-medium text-slate-900"><?= htmlspecialchars($justificatif['titre']) ?></div>
                                    <a href="<?= urlApp('document.php?depense_id=' . (int) $justificatif['id']) ?>" target="_blank" rel="noopener"
                                        class="text-xs font-semibold text-sky-600 transition duration-150 ease-out hover:text-sky-800 active:scale-95 inline-block mt-0.5">
                                        Ouvrir le justificatif
                                    </a>
                                </td>
                                <td class="py-3 px-4 text-xs text-slate-500 whitespace-nowrap"><?= htmlspecialchars($justificatif['immeuble_nom'] ?? '—') ?></td>
                                <td class="py-3 px-4 text-xs text-slate-500 whitespace-nowrap tabular-nums"><?= date('d/m/Y', strtotime($justificatif['date_depense'])) ?></td>
                                <td class="py-3 px-6 text-right whitespace-nowrap font-semibold text-slate-900 tabular-nums"><?= number_format($justificatif['montant'], 2, ',', ' ') ?> €</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/dialogue.php'; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>

