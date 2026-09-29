<?php
require_once __DIR__ . '/includes/auth.php';
exigerRole(['ADMIN', 'SYNDIC']);
$pageTitle = 'Immeubles';
$feuilleSurcouche = 'includes/registre.css';
require_once __DIR__ . '/config/database.php';

$immeubles = [];
$dbConnected = true;
$dbError = null;

// Messages flash en session
$flashSuccess = $_SESSION['flash_success'] ?? null;
unset($_SESSION['flash_success']);

// Récupération des immeubles avec statistiques de lots et tantièmes
try {
    $pdo = getPDO();
    $stmt = $pdo->prepare("
        SELECT 
            i.id,
            i.nom,
            i.adresse,
            i.code_postal,
            i.ville,
            i.nombre_etages,
            (SELECT COUNT(*) FROM `lots` l WHERE l.immeuble_id = i.id) AS nb_lots_reel,
            (SELECT COALESCE(SUM(l.tantiemes), 0) FROM `lots` l WHERE l.immeuble_id = i.id) AS total_tantiemes
        FROM `immeubles` i
        ORDER BY i.nom ASC
    ");
    $stmt->execute();
    $immeubles = $stmt->fetchAll();
} catch (PDOException $e) {
    $dbConnected = false;
    $dbError = $e->getMessage();
    $dbContexte = 'les immeubles';
    error_log('[immeubles.php] ' . $e->getMessage());
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="registre">
    <!-- Message flash -->
    <?php require_once __DIR__ . '/includes/flash.php'; ?>

    <?php require_once __DIR__ . '/includes/erreur-bdd.php'; ?>

    <div class="entete-reg">
        <div>
            <h2 class="titre-reg">Gestion des Immeubles</h2>
            <p class="sous-titre-reg">Administrez le parc immobilier de copropriété sous gestion.</p>
        </div>
        <div class="chiffres-reg">
            <div class="pos-compte">
                <div class="caps">Immeubles affichés</div>
                <div class="v2"><?= number_format(count($immeubles), 0, ',', ' ') ?></div>
            </div>
            <a href="ajouter-immeuble.php" class="btn btn-fort">Nouvel immeuble</a>
        </div>
    </div>

    <section class="reg reg-wide">
        <div class="tete">
            <h2>Parc des copropriétés</h2>
        </div>

        <table>

            <thead>
                <tr>
                    <th>Immeuble</th>
                    <th>Adresse</th>
                    <th>Étages</th>
                    <th>Lots</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                    <?php if (empty($immeubles)): ?>
                        <?php
                        $etatVideTitre = 'Aucun immeuble enregistré';
                        $etatVideDetail = 'Utilisez le bouton « Nouvel immeuble » pour ajouter une première résidence.';
                        $etatVideLien = 'ajouter-immeuble.php';
                        $etatVideLienTexte = 'Ajouter un immeuble';
                        $etatVideIcone = 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4';
                        $etatVideDansTable = true;
                        $etatVideColspan = 5;
                        require __DIR__ . '/includes/etat-vide.php';
                        ?>
                    <?php else: ?>
                        <?php foreach ($immeubles as $imm): ?>
                            <tr>
                                <!-- Immeuble -->
                                <td>
                                    <?= htmlspecialchars($imm['nom']) ?>
                                    <span class="ref mono">Réf. #<?= (int)$imm['id'] ?></span>
                                </td>

                                <!-- Adresse -->
                                <td>
                                    <?= htmlspecialchars($imm['adresse']) ?>
                                    <span class="sous"><?= htmlspecialchars(trim(($imm['code_postal'] ?? '') . ' ' . ($imm['ville'] ?? ''))) ?></span>
                                </td>

                                <!-- Nombre d'étages -->
                                <td class="mono"><?= (int)$imm['nombre_etages'] ?> étage<?= (int)$imm['nombre_etages'] > 1 ? 's' : '' ?></td>

                                <!-- Nombre de lots -->
                                <td class="mono"><?= (int)$imm['nb_lots_reel'] ?> lot<?= (int)$imm['nb_lots_reel'] > 1 ? 's' : '' ?></td>

                                <!-- Actions -->
                                <td>
                                    <a href="lots.php?immeuble_id=<?= (int)$imm['id'] ?>" class="lien-reg">Voir lots <span aria-hidden="true">&rarr;</span></a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
        </table>
    </section>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
