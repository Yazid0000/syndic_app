<?php
/**
 * Écran « Finances » de l'espace copropriétaire : appels de fonds et règlements.
 *
 * Charge les appels, les règlements et leurs totaux. Rien d'autre.
 */

$ongletEspace = 'finances';
$pageTitle = 'Finances & Règlements';
require_once __DIR__ . '/_espace.php';

$appels = [];
$paiements = [];
$totaux = ['appele' => 0.0, 'regle' => 0.0];

$flashSuccess = $_SESSION['flash_success'] ?? null;
unset($_SESSION['flash_success']);

if ($coproprietaire !== null) {
    try {
        $pdo = getPDO();
        $idCopro = (int) $coproprietaire['id'];

        $stmtAppels = $pdo->prepare("
            SELECT `id`, `titre`, `montant`, `date_emission`, `date_echeance`, `statut`
            FROM `appels_fonds`
            WHERE `coproprietaire_id` = :id
            ORDER BY `date_emission` DESC, `id` DESC
        ");
        $stmtAppels->execute([':id' => $idCopro]);
        $appels = $stmtAppels->fetchAll();

        $stmtPaiements = $pdo->prepare("
            SELECT p.`id`, p.`montant`, p.`date_paiement`, p.`mode_paiement`, p.`reference`,
                   a.`titre` AS appel_titre
            FROM `paiements` p
            LEFT JOIN `appels_fonds` a ON a.`id` = p.`appel_fonds_id`
            WHERE p.`coproprietaire_id` = :id
            ORDER BY p.`date_paiement` DESC, p.`id` DESC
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
    } catch (PDOException $e) {
        $baseDisponible = false;
        error_log('Erreur écran mes-finances : ' . $e->getMessage());
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="max-w-7xl mx-auto space-y-6">
    <?php require __DIR__ . '/../includes/flash.php'; ?>

    <?php if (!$baseDisponible): ?>
        <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-amber-800 text-sm">
            <p class="font-semibold">Information base de données :</p>
            <p class="mt-1 text-amber-700">Impossible de charger vos échéances. Vérifiez votre configuration MySQL.</p>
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
        <?php require __DIR__ . '/partials/finances.php'; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
