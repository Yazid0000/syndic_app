<?php
/**
 * Accueil de l'espace copropriétaire (vue d'ensemble).
 *
 * C'est le seul écran agrégé : il annonce l'état du compte en un coup d'œil et
 * sert de point d'entrée quand aucune fiche n'existe encore. Les quatre autres
 * écrans sont volontairement monosources.
 */

$ongletEspace = 'overview';
$pageTitle = 'Mon espace';
require_once __DIR__ . '/_espace.php';

$lots = [];
$appels = [];
$paiements = [];
$depensesImmeuble = [];
$totaux = ['appele' => 0.0, 'regle' => 0.0];
$immeubleIds = [];
$immeublePrincipal = 'Copropriété';

$flashSuccess = $_SESSION['flash_success'] ?? null;
unset($_SESSION['flash_success']);

if ($coproprietaire !== null) {
    try {
        $pdo = getPDO();
        $idCopro = (int) $coproprietaire['id'];

        $stmtLots = $pdo->prepare("
            SELECT l.`id`, l.`numero`, l.`type`, l.`etage`, l.`tantiemes`, l.`superficie`, l.`immeuble_id`,
                   i.`nom` AS immeuble_nom, i.`ville`, i.`adresse` AS immeuble_adresse, i.`code_postal` AS immeuble_cp
            FROM `lots` l
            JOIN `immeubles` i ON i.`id` = l.`immeuble_id`
            WHERE l.`coproprietaire_id` = :id
            ORDER BY i.`nom` ASC, l.`numero` ASC
        ");
        $stmtLots->execute([':id' => $idCopro]);
        $lots = $stmtLots->fetchAll();

        if (!empty($lots)) {
            $immeublePrincipal = $lots[0]['immeuble_nom'];
            $immeubleIds = array_values(array_unique(array_column($lots, 'immeuble_id')));
        }

        $stmtAppels = $pdo->prepare("
            SELECT `id`, `titre`, `montant`, `date_emission`, `date_echeance`, `statut`
            FROM `appels_fonds`
            WHERE `coproprietaire_id` = :id
            ORDER BY `date_emission` DESC, `id` DESC
        ");
        $stmtAppels->execute([':id' => $idCopro]);
        $appels = $stmtAppels->fetchAll();

        $stmtPaiements = $pdo->prepare("
            SELECT `id`, `montant`, `date_paiement`
            FROM `paiements`
            WHERE `coproprietaire_id` = :id
            ORDER BY `date_paiement` DESC, `id` DESC
        ");
        $stmtPaiements->execute([':id' => $idCopro]);
        $paiements = $stmtPaiements->fetchAll();

        foreach ($appels as $appel) {
            if ($appel['statut'] !== 'annule') {
                $totaux['appele'] += (float) $appel['montant'];
            }
        }
        foreach ($paiements as $paiement) {
            $totaux['regle'] += (float) $paiement['montant'];
        }

        if (!empty($immeubleIds)) {
            $placeholders = implode(',', array_fill(0, count($immeubleIds), '?'));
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
    } catch (PDOException $e) {
        $baseDisponible = false;
        error_log('Erreur écran mes-fiches : ' . $e->getMessage());
    }
}

$totalTantiemes = array_sum(array_column($lots, 'tantiemes'));

require_once __DIR__ . '/../includes/header.php';
?>

<div class="max-w-7xl mx-auto space-y-6">
    <?php require __DIR__ . '/../includes/flash.php'; ?>

    <?php if (!$baseDisponible): ?>
        <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-amber-800 text-sm">
            <p class="font-semibold">Information base de données :</p>
            <p class="mt-1 text-amber-700">Impossible de charger votre espace. Vérifiez votre configuration MySQL.</p>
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
        <?php require __DIR__ . '/partials/overview.php'; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
