<?php
/**
 * Écran « Documents » de l'espace copropriétaire : documents publiés par le
 * syndic et dernières dépenses des immeubles du propriétaire.
 */

$ongletEspace = 'documents';
$pageTitle = 'Documents & PV';
require_once __DIR__ . '/_espace.php';

$documentsPublies = [];
$depensesImmeuble = [];
$immeubleIds = [];
$immeublePrincipal = 'Copropriété';

if ($coproprietaire !== null) {
    try {
        $pdo = getPDO();
        $idCopro = (int) $coproprietaire['id'];

        /* Les immeubles du propriétaire bornent les documents visibles et
           déterminent le bâtiment principal affiché. */
        $stmtLots = $pdo->prepare("
            SELECT l.`immeuble_id`, i.`nom` AS immeuble_nom
            FROM `lots` l
            JOIN `immeubles` i ON i.`id` = l.`immeuble_id`
            WHERE l.`coproprietaire_id` = :id
            ORDER BY i.`nom` ASC
        ");
        $stmtLots->execute([':id' => $idCopro]);
        $lotsLeger = $stmtLots->fetchAll();

        if (!empty($lotsLeger)) {
            $immeublePrincipal = $lotsLeger[0]['immeuble_nom'];
            $immeubleIds = array_values(array_unique(array_column($lotsLeger, 'immeuble_id')));
            $placeholders = implode(',', array_fill(0, count($immeubleIds), '?'));
        }

        if (!empty($immeubleIds)) {
            $stmtDep = $pdo->prepare("
                SELECT d.`titre`, d.`categorie`, d.`montant`, d.`date_depense`, d.`description`, d.`justificatif`,
                       i.`nom` AS immeuble_nom
                FROM `depenses` d
                JOIN `immeubles` i ON i.`id` = d.`immeuble_id`
                WHERE d.`immeuble_id` IN ($placeholders)
                ORDER BY d.`date_depense` DESC
                LIMIT 5
            ");
            $stmtDep->execute($immeubleIds);
            $depensesImmeuble = $stmtDep->fetchAll();
        }

        /* Un document sans immeuble est commun à la copropriété : il reste
           visible, ce qui est la règle d'affichage du back-office. */
        $sqlDocuments = "
            SELECT d.`id`, d.`titre`, d.`type`, d.`date_document`, d.`fichier`, d.`lien_externe`, d.`description`,
                   i.`nom` AS immeuble_nom
            FROM `documents` d
            LEFT JOIN `immeubles` i ON i.`id` = d.`immeuble_id`
            WHERE d.`visible_proprietaires` = 1
        ";
        $paramsDocuments = [];

        if (!empty($immeubleIds)) {
            $sqlDocuments .= ' AND (d.`immeuble_id` IS NULL OR d.`immeuble_id` IN (' . $placeholders . '))';
            $paramsDocuments = $immeubleIds;
        } else {
            $sqlDocuments .= ' AND d.`immeuble_id` IS NULL';
        }
        $sqlDocuments .= ' ORDER BY d.`date_document` DESC, d.`id` DESC';

        $stmtDocuments = $pdo->prepare($sqlDocuments);
        $stmtDocuments->execute($paramsDocuments);
        $documentsPublies = $stmtDocuments->fetchAll();
    } catch (PDOException $e) {
        $baseDisponible = false;
        error_log('Erreur écran mes-documents : ' . $e->getMessage());
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="max-w-7xl mx-auto space-y-6">
    <?php require __DIR__ . '/../includes/flash.php'; ?>

    <?php if (!$baseDisponible): ?>
        <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-amber-800 text-sm">
            <p class="font-semibold">Information base de données :</p>
            <p class="mt-1 text-amber-700">Impossible de charger vos documents. Vérifiez votre configuration MySQL.</p>
        </div>
    <?php endif; ?>

    <?php navigationEspace($ongletEspace); ?>

    <?php if ($coproprietaire === null): ?>
        <?php
        $etatVideTitre = 'Aucune fiche copropriétaire associée';
        $etatVideDetail = 'Votre adresse email (' . utilisateurConnecte()['email'] . ') n\'a pas encore été rattachée à un lot par votre syndic.';
        $etatVideIcone = 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z';
        require __DIR__ . '/../includes/etat-vide.php';
        ?>
    <?php else: ?>
        <?php require __DIR__ . '/partials/documents.php'; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
