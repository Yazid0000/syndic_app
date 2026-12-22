<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/documents.php';
require_once __DIR__ . '/includes/format.php';
require_once __DIR__ . '/config/database.php';
exigerRole(['ADMIN', 'SYNDIC']);

$pageTitle = 'Documents & PV';
$feuilleSurcouche = 'includes/registre.css';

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
    exigerCSRF();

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

<div class="registre">
    <!-- Messages flash -->
    <?php require_once __DIR__ . '/includes/flash.php'; ?>

    <?php if (!$baseDisponible): ?>
        <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-amber-800 text-sm">
            <p class="font-semibold">Information base de données :</p>
            <p class="mt-1 text-amber-700">Impossible de charger les documents. Vérifiez votre configuration MySQL.</p>
        </div>
    <?php endif; ?>

    <div class="entete-reg">
        <div>
            <h2 class="titre-reg">Documents &amp; PV</h2>
            <p class="sous-titre-reg">Publication des procès-verbaux, attestations et contrats consultables par les copropriétaires.</p>
        </div>
        <div class="chiffres-reg">
            <div class="pos-compte">
                <div class="caps">Au total</div>
                <div class="v2"><?= (int)$stats['total'] ?></div>
            </div>
            <div class="pos-compte">
                <div class="caps">Visibles côté propriétaire</div>
                <div class="v2"><?= (int)$stats['publies'] ?></div>
            </div>
        </div>
    </div>

    <!-- Publication d'un document -->
    <!-- Publication d'un document : repliee par defaut, meme largeur que le registre. -->
    <details class="zone-publication">
        <summary>Publier un document <span aria-hidden="true">▾</span></summary>

        <form method="POST" action="documents.php" enctype="multipart/form-data" class="form-publication">
            <?= champCSRF() ?>
            <input type="hidden" name="action" value="ajouter_document">

            <?php if (!empty($erreurs['general'])): ?>
                <div class="rounded-lg border border-rose-200 bg-rose-50 p-3 text-sm text-rose-700"><?= htmlspecialchars($erreurs['general']) ?></div>
            <?php endif; ?>

            <div class="grille-champs">
                <div class="large-2">
                    <label for="doc-titre" class="label-reg">Titre du document <span class="obligatoire">*</span></label>
                    <input type="text" id="doc-titre" name="titre" maxlength="150" required value="<?= htmlspecialchars($saisie['titre']) ?>"
                        class="champ-reg w-full h-10 px-3 <?= isset($erreurs['titre']) ? 'est-errone' : '' ?>">
                    <?php if (isset($erreurs['titre'])): ?>
                        <p class="msg-erreur"><?= htmlspecialchars($erreurs['titre']) ?></p>
                    <?php endif; ?>
                </div>

                <div>
                    <label for="doc-type" class="label-reg">Type <span class="obligatoire">*</span></label>
                    <select id="doc-type" name="type" class="champ-reg w-full h-10 px-3 <?= isset($erreurs['type']) ? 'est-errone' : '' ?>">
                        <?php foreach (typesDocument() as $cle => $info): ?>
                            <option value="<?= htmlspecialchars($cle) ?>" <?= $saisie['type'] === $cle ? 'selected' : '' ?>><?= htmlspecialchars($info['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($erreurs['type'])): ?>
                        <p class="msg-erreur"><?= htmlspecialchars($erreurs['type']) ?></p>
                    <?php endif; ?>
                </div>

                <div>
                    <label for="doc-immeuble" class="label-reg">Copropriété</label>
                    <select id="doc-immeuble" name="immeuble_id" class="champ-reg w-full h-10 px-3 <?= isset($erreurs['immeuble_id']) ? 'est-errone' : '' ?>">
                        <option value="">Toutes les copropriétés</option>
                        <?php foreach ($immeublesList as $immeuble): ?>
                            <option value="<?= (int) $immeuble['id'] ?>" <?= $saisie['immeuble_id'] === (string) $immeuble['id'] ? 'selected' : '' ?>><?= htmlspecialchars($immeuble['nom']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($erreurs['immeuble_id'])): ?>
                        <p class="msg-erreur"><?= htmlspecialchars($erreurs['immeuble_id']) ?></p>
                    <?php endif; ?>
                </div>

                <div>
                    <label for="doc-date" class="label-reg">Date du document <span class="obligatoire">*</span></label>
                    <input type="date" id="doc-date" name="date_document" required value="<?= htmlspecialchars($saisie['date_document']) ?>"
                        class="champ-reg w-full h-10 px-3 <?= isset($erreurs['date_document']) ? 'est-errone' : '' ?>">
                    <?php if (isset($erreurs['date_document'])): ?>
                        <p class="msg-erreur"><?= htmlspecialchars($erreurs['date_document']) ?></p>
                    <?php endif; ?>
                </div>

                <div>
                    <label for="doc-fichier" class="label-reg">Fichier (PDF, JPG ou PNG)</label>
                    <input type="file" id="doc-fichier" name="fichier" accept=".pdf,.jpg,.jpeg,.png" class="champ-fichier w-full">
                    <?php if (isset($erreurs['fichier'])): ?>
                        <p class="msg-erreur"><?= htmlspecialchars($erreurs['fichier']) ?></p>
                    <?php endif; ?>
                </div>

                <div class="large-3">
                    <label for="doc-lien" class="label-reg">Ou lien externe (drive, site de la mairie…)</label>
                    <input type="url" id="doc-lien" name="lien_externe" placeholder="https://" value="<?= htmlspecialchars($saisie['lien_externe']) ?>"
                        class="champ-reg w-full h-10 px-3 <?= isset($erreurs['lien_externe']) ? 'est-errone' : '' ?>">
                    <?php if (isset($erreurs['lien_externe'])): ?>
                        <p class="msg-erreur"><?= htmlspecialchars($erreurs['lien_externe']) ?></p>
                    <?php endif; ?>
                </div>

                <div class="large-3">
                    <label for="doc-description" class="label-reg">Commentaire affiché aux propriétaires</label>
                    <textarea id="doc-description" name="description" rows="2" maxlength="255"
                        class="champ-reg w-full px-3 py-2 <?= isset($erreurs['description']) ? 'est-errone' : '' ?>"><?= htmlspecialchars($saisie['description']) ?></textarea>
                    <?php if (isset($erreurs['description'])): ?>
                        <p class="msg-erreur"><?= htmlspecialchars($erreurs['description']) ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="pied-publication">
                <label class="case-cocher">
                    <input type="checkbox" name="visible_proprietaires" value="1" <?= $saisie['visible_proprietaires'] === '1' ? 'checked' : '' ?>>
                    Visible depuis l'espace propriétaire
                </label>
                <button type="submit" class="btn btn-fort">Publier</button>
            </div>
        </form>
    </details>

    <!-- Barre de filtres -->
    <div class="barre-filtres">
        <form method="GET" action="documents.php" class="recherche-instantanee flex flex-wrap items-center gap-3">
            <select name="immeuble_id" aria-label="Filtrer par copropriété" onchange="this.form.submit()" class="champ-reg h-10 px-3">
                <option value="">Toutes les copropriétés</option>
                <?php foreach ($immeublesList as $immeuble): ?>
                    <option value="<?= (int) $immeuble['id'] ?>" <?= $filterImmeuble === (int) $immeuble['id'] ? 'selected' : '' ?>><?= htmlspecialchars($immeuble['nom']) ?></option>
                <?php endforeach; ?>
            </select>

            <select name="type" aria-label="Filtrer par type" onchange="this.form.submit()" class="champ-reg h-10 px-3">
                <option value="">Tous les types</option>
                <?php foreach (typesDocument() as $cle => $info): ?>
                    <option value="<?= htmlspecialchars($cle) ?>" <?= $filterType === $cle ? 'selected' : '' ?>><?= htmlspecialchars($info['label']) ?></option>
                <?php endforeach; ?>
            </select>

            <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Rechercher un titre ou un commentaire…"
                class="champ-reg h-10 flex-1 min-w-[200px] px-3">

            <button type="submit" class="btn">Rechercher</button>

            <?php if ($filterImmeuble > 0 || $filterType !== '' || $search !== ''): ?>
                <a href="documents.php" class="lien-reg h-10">Réinitialiser</a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Liste des documents -->
    <section class="reg reg-docs">
        <div class="tete">
            <h2>Documents publiés</h2>
            <p class="note-reg"><?= count($documentsList) ?> document(s) correspondant aux critères</p>
        </div>
        <div class="overflow-x-auto">
            <table>
                <thead>
                    <tr>
                        <th>Document</th>
                        <th class="hidden sm:table-cell">Copropriété</th>
                        <th class="hidden md:table-cell">Type</th>
                        <th>Date</th>
                        <th class="hidden lg:table-cell">Portée</th>
                        <th class="d">Actions</th>
                    </tr>
                </thead>
                <!-- data-contenu-filtre : zone remplacee par recherche.php lors
                     d'une frappe dans le champ q. A ne pas retirer. -->
                <tbody data-contenu-filtre>
                    <?php if (!$baseDisponible): ?>
                        <tr>
                            <td colspan="6">Base de données indisponible.</td>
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
                        <?php foreach ($documentsList as $doc):
                            $infoDoc = infosTypeDocument((string) $doc['type']);
                        ?>
                            <tr>
                                <td>
                                    <p class="note-desc"><?= htmlspecialchars($doc['titre']) ?></p>
                                    <?php if (!empty($doc['description'])): ?>
                                        <span class="sous italic"><?= htmlspecialchars($doc['description']) ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($doc['auteur'])): ?>
                                        <span class="sous">Ajouté par <?= htmlspecialchars($doc['auteur']) ?></span>
                                    <?php endif; ?>
                                </td>

                                <td class="hidden sm:table-cell nowrap">
                                    <?= htmlspecialchars($doc['immeuble_nom'] ?? 'Toutes les copropriétés') ?>
                                </td>

                                <td class="hidden md:table-cell">
                                    <span class="st st-doc-<?= htmlspecialchars($doc['type']) ?>"><s></s><?= htmlspecialchars($infoDoc['label']) ?></span>
                                </td>

                                <td class="mono"><?= date('d/m/Y', strtotime($doc['date_document'])) ?></td>

                                <td class="hidden lg:table-cell">
                                    <?php if ((int) $doc['visible_proprietaires'] === 1): ?>
                                        <span class="st etiq-oui"><s></s>Visible aux propriétaires</span>
                                    <?php else: ?>
                                        <span class="st etiq-non"><s></s>Masqué</span>
                                    <?php endif; ?>
                                </td>

                                <td class="d">
                                    <div class="actions-ligne">
                                        <?php if (!empty($doc['fichier'])): ?>
                                            <a href="<?= urlConsultationDocument($doc) ?>" target="_blank" rel="noopener" class="lien-reg">Consulter</a>
                                        <?php elseif (!empty($doc['lien_externe'])): ?>
                                            <a href="<?= htmlspecialchars($doc['lien_externe']) ?>" target="_blank" rel="noopener noreferrer" class="lien-reg">Ouvrir le lien</a>
                                        <?php endif; ?>

                                        <form method="POST" action="documents.php" class="inline">
                                            <?= champCSRF() ?>
                                            <input type="hidden" name="action" value="basculer_visibilite">
                                            <input type="hidden" name="document_id" value="<?= (int) $doc['id'] ?>">
                                            <button type="submit" title="Rendre visible ou masquer le document" class="btn-discret">Visibilité</button>
                                        </form>

                                        <form method="POST" action="documents.php" class="inline" data-confirm-titre="Supprimer ce document" data-confirm-action="Supprimer" data-confirm="Le document et son fichier seront définitivement supprimés : cette action est irréversible.">
                                            <?= champCSRF() ?>
                                            <input type="hidden" name="action" value="supprimer_document">
                                            <input type="hidden" name="document_id" value="<?= (int) $doc['id'] ?>">
                                            <button type="submit" class="btn-danger">Supprimer</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <!-- Justificatifs des depenses (acces depuis l'onglet Documents du proprietaire) -->
    <?php if ($baseDisponible && !empty($depensesJustificatifs)): ?>
        <section class="reg reg-large">
            <div class="tete">
                <h2>Justificatifs de dépenses</h2>
                <p class="note-reg">Pièces jointes des factures, automatiquement visibles dans l'espace propriétaire.</p>
            </div>
            <div class="overflow-x-auto">
                <table>
                    <thead>
                        <tr>
                            <th>Dépense</th>
                            <th>Copropriété</th>
                            <th>Date</th>
                            <th class="d">Montant</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($depensesJustificatifs as $justificatif): ?>
                            <tr>
                                <td>
                                    <p class="note-desc"><?= htmlspecialchars($justificatif['titre']) ?></p>
                                    <span class="sous"><a href="<?= urlApp('document.php?depense_id=' . (int) $justificatif['id']) ?>" target="_blank" rel="noopener" class="lien-reg">Ouvrir le justificatif</a></span>
                                </td>
                                <td><?= htmlspecialchars($justificatif['immeuble_nom'] ?? '—') ?></td>
                                <td class="mono"><?= date('d/m/Y', strtotime($justificatif['date_depense'])) ?></td>
                                <td class="d mnt"><?= number_format($justificatif['montant'], 2, ',', ' ') ?> €</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/dialogue.php'; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>

