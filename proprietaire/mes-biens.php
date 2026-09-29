<?php
/**
 * Écran « Mes biens » de l'espace copropriétaire.
 *
 * Ne charge que les lots du propriétaire : ni appels de fonds, ni règlements,
 * ni documents. C'était le gain attendu du découpage — l'ancienne page unique
 * exécutait cinq requêtes quel que soit l'onglet affiché.
 */

$ongletEspace = 'biens';
$pageTitle = 'Mes biens';
require_once __DIR__ . '/_espace.php';

$lots = [];
$erreurBase = null;

if ($coproprietaire !== null) {
    try {
        $stmtLots = getPDO()->prepare("
            SELECT l.`id`, l.`numero`, l.`type`, l.`etage`, l.`tantiemes`, l.`superficie`,
                   i.`nom` AS immeuble_nom, i.`ville`, i.`adresse` AS immeuble_adresse, i.`code_postal` AS immeuble_cp
            FROM `lots` l
            JOIN `immeubles` i ON i.`id` = l.`immeuble_id`
            WHERE l.`coproprietaire_id` = :id
            ORDER BY i.`nom` ASC, l.`numero` ASC
        ");
        $stmtLots->execute([':id' => (int) $coproprietaire['id']]);
        $lots = $stmtLots->fetchAll();
    } catch (PDOException $e) {
        $baseDisponible = false;
        $erreurBase = $e->getMessage();
        error_log('Erreur écran mes-biens : ' . $e->getMessage());
    }
}

$totalTantiemes = array_sum(array_column($lots, 'tantiemes'));

require_once __DIR__ . '/../includes/header.php';
?>

<div class="max-w-5xl mx-auto space-y-6">
    <?php require __DIR__ . '/../includes/flash.php'; ?>

    <?php if (!$baseDisponible): ?>
        <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-amber-800 text-sm">
            <p class="font-semibold">Information base de données :</p>
            <p class="mt-1 text-amber-700">Impossible de charger vos lots. Vérifiez votre configuration MySQL.</p>
        </div>
    <?php endif; ?>

    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
        <div>
            <h2 class="text-2xl font-bold tracking-tight text-slate-900">Mes biens</h2>
            <p class="text-sm text-slate-500 mt-0.5">Les lots dont vous êtes propriétaire dans cette copropriété.</p>
        </div>
        <?php if (!empty($lots)): ?>
            <p class="text-xs text-slate-500">
                Tantièmes cumulés :
                <span class="font-semibold tabular-nums text-slate-900"><?= number_format($totalTantiemes, 0, ',', ' ') ?> / 1000</span>
            </p>
        <?php endif; ?>
    </div>

    <?php navigationEspace($ongletEspace); ?>

    <?php if ($coproprietaire === null): ?>
        <?php
        $etatVideTitre = 'Aucune fiche copropriétaire associée';
        $etatVideDetail = 'Votre adresse email (' . utilisateurConnecte()['email'] . ') n\'a pas encore été rattachée à un lot par votre syndic.';
        $etatVideIcone = 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z';
        require __DIR__ . '/../includes/etat-vide.php';
        ?>
    <?php else: ?>
        <?php require __DIR__ . '/partials/biens.php'; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
