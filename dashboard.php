<?php
$pageTitle = 'Tableau de bord';
$feuilleSurcouche = 'includes/registre.css';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/format.php';
exigerRole(['ADMIN', 'SYNDIC']);


require_once __DIR__ . '/config/database.php';

// Initialisation des indicateurs clés (valeurs par défaut)
$stats = [
    'coproprietaires' => 0,
    'lots'            => 0,
    'depenses'        => 0.00,
    'appels_fonds'    => 0.00,
    'immeubles'       => 0,
    'reste_du'        => 0.00
];

$recentDepenses = [];
$recentAppels = [];
$dbConnected = true;
$dbError = null;

try {
    $pdo = getPDO();

    // Comptages globaux via requêtes préparées PDO
    $stmtCopros = $pdo->prepare("SELECT COUNT(*) AS total FROM `coproprietaires`");
    $stmtCopros->execute();
    $stats['coproprietaires'] = (int) $stmtCopros->fetchColumn();

    $stmtLots = $pdo->prepare("SELECT COUNT(*) AS total FROM `lots`");
    $stmtLots->execute();
    $stats['lots'] = (int) $stmtLots->fetchColumn();

    $stmtImmeubles = $pdo->prepare("SELECT COUNT(*) AS total FROM `immeubles`");
    $stmtImmeubles->execute();
    $stats['immeubles'] = (int) $stmtImmeubles->fetchColumn();

    $stmtDepenses = $pdo->prepare("SELECT COALESCE(SUM(montant), 0) AS total FROM `depenses`");
    $stmtDepenses->execute();
    $stats['depenses'] = (float) $stmtDepenses->fetchColumn();

    $stmtAppels = $pdo->prepare("SELECT COALESCE(SUM(montant), 0) AS total FROM `appels_fonds`");
    $stmtAppels->execute();
    $stats['appels_fonds'] = (float) $stmtAppels->fetchColumn();

    // Reste à recouvrer : ce qui n'est ni payé ni annulé. Un appel en retard
    // n'est pas une simple pastille, c'est une somme due.
    $stmtReste = $pdo->prepare("
        SELECT COALESCE(SUM(montant), 0) AS total
        FROM `appels_fonds`
        WHERE `statut` IN ('en_attente', 'en_retard')
    ");
    $stmtReste->execute();
    $stats['reste_du'] = (float) $stmtReste->fetchColumn();

    // 5 dernières dépenses avec nom de l'immeuble associé
    $stmtRecentDep = $pdo->prepare("
        SELECT d.id, d.titre, d.montant, d.date_depense, d.categorie, i.nom AS immeuble_nom
        FROM `depenses` d
        LEFT JOIN `immeubles` i ON d.immeuble_id = i.id
        ORDER BY d.date_depense DESC, d.id DESC
        LIMIT 5
    ");
    $stmtRecentDep->execute();
    $recentDepenses = $stmtRecentDep->fetchAll();

    // 5 derniers appels de fonds avec nom du copropriétaire
    $stmtRecentAppels = $pdo->prepare("
        SELECT a.id, a.titre, a.montant, a.statut, a.date_echeance, c.nom, c.prenom
        FROM `appels_fonds` a
        LEFT JOIN `coproprietaires` c ON a.coproprietaire_id = c.id
        ORDER BY a.date_emission DESC, a.id DESC
        LIMIT 5
    ");
    $stmtRecentAppels->execute();
    $recentAppels = $stmtRecentAppels->fetchAll();

} catch (Exception $e) {
    $dbConnected = false;
    $dbError = $e->getMessage();
}

// Valeurs dérivées à vocation d'affichage uniquement (aucune requête supplémentaire)
$totalFlux    = $stats['depenses'] + $stats['appels_fonds'];
$partDepenses = $totalFlux > 0 ? (int) round($stats['depenses'] * 100 / $totalFlux) : 0;
$partAppels   = $totalFlux > 0 ? 100 - $partDepenses : 0;

require_once __DIR__ . '/includes/header.php';
?>

<div class="registre">
    <!-- Situation : une seule bande, quatre colonnes séparées par un filet.
         Pas de cartes jumelles : la structure porte l'information, elle ne
         l'encadre pas. -->
    <section class="situation">
        <div class="pos">
            <div class="caps">Copropriétaires</div>
            <div class="v"><?= number_format($stats['coproprietaires'], 0, ',', ' ') ?></div>
            <div class="n">Inscrits au registre</div>
        </div>
        <div class="pos">
            <div class="caps">Lots</div>
            <div class="v"><?= number_format($stats['lots'], 0, ',', ' ') ?></div>
            <div class="n">Répartis sur <em><?= (int) $stats['immeubles'] ?></em> immeubles</div>
        </div>
        <div class="pos">
            <div class="caps">Total des dépenses</div>
            <div class="v"><?= number_format($stats['depenses'], 2, ',', ' ') ?><i>€</i></div>
            <div class="n">Sur l'exercice courant</div>
        </div>
        <div class="pos">
            <div class="caps">Appels émis</div>
            <div class="v"><?= number_format($stats['appels_fonds'], 2, ',', ' ') ?><i>€</i></div>
            <div class="n"><em><?= number_format($stats['reste_du'], 2, ',', ' ') ?> €</em> restent dus</div>
        </div>
    </section>

    <div class="actions-registre">
        <a href="ajouter-coproprietaire.php" class="btn btn-fort">Ajouter un copropriétaire</a>
        <a href="nouvel-appel.php" class="btn">Nouvel appel de fonds</a>
    </div>

    <?php if (!$dbConnected): ?>
        <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-amber-800 text-sm">
            <p class="font-semibold">Information relative à la base de données :</p>
            <p class="mt-1 text-amber-700">La connexion n'a pas pu être établie. Assurez-vous d'avoir exécuté le script <code class="font-mono bg-amber-100 px-1 py-0.5 rounded">database.sql</code> dans MySQL et configuré <code class="font-mono bg-amber-100 px-1 py-0.5 rounded">config/database.php</code>.</p>
        </div>
    <?php endif; ?>

    <!-- Bandeau d'indicateurs : hairlines 1px obtenues par gap-px, figures alignées -->



        <!-- Répartition des flux (poids relatifs des montants déjà chargés, aucune requête) -->
        <?php if ($totalFlux > 0): ?>
            <section class="rep">
                <div class="piste" role="img" aria-label="Dépenses <?= $partDepenses ?> % et appels de fonds <?= $partAppels ?> % des flux financiers">
                    <i style="width: <?= $partDepenses ?>%"></i>
                </div>
                <div class="legende">
                    <span><s class="s1"></s>Dépenses <em><?= $partDepenses ?> %</em></span>
                    <span><s class="s2"></s>Appels <em><?= $partAppels ?> %</em></span>
                </div>
            </section>
        <?php else: ?>
            <p class="vide-flux">Aucun flux financier enregistré pour le moment.</p>
        <?php endif; ?>

    <!-- Deux registres côte à côte : le total n'est pas dans une carte KPI mais
         en pied de registre, ce qui est sa place dans un document comptable. -->
    <div class="colonnes">
        <section class="reg">
            <div class="tete">
                <h2>Dernières dépenses</h2>
                <a href="depenses.php" class="lien-reg">Tout voir <span aria-hidden="true">&rarr;</span></a>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Intitulé</th>
                        <th class="d">Montant</th>
                    </tr>
                </thead>
                    <tbody>
                        <?php if (empty($recentDepenses)): ?>
                            <?php
                            $etatVideTitre = 'Aucune dépense enregistrée';
                            $etatVideDetail = 'Les factures et règlements apparaîtront ici.';
                            $etatVideLien = 'depenses.php';
                            $etatVideLienTexte = 'Enregistrer une dépense';
                            $etatVideIcone = 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z';
                            $etatVideDansTable = true;
                            $etatVideColspan = 2;
                            require __DIR__ . '/includes/etat-vide.php';
                            ?>
                        <?php else: ?>
                            <?php foreach ($recentDepenses as $depense): ?>
                                <tr>
                                    <td>
                                        <?= htmlspecialchars($depense['titre']) ?>
                                        <span class="sous"><?= htmlspecialchars($depense['immeuble_nom'] ?? 'Général') ?> · <?= date('d/m/Y', strtotime($depense['date_depense'])) ?></span>
                                    </td>
                                    <td class="d mnt"><?= number_format($depense['montant'], 2, ',', ' ') ?> €</td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            <div class="solde">
                <span class="caps">Total</span>
                <span class="v"><?= number_format($stats['depenses'], 2, ',', ' ') ?> €</span>
            </div>
        </section>

        <section class="reg">
            <div class="tete">
                <h2>Appels de fonds</h2>
                <a href="appels-fonds.php" class="lien-reg">Tout voir <span aria-hidden="true">&rarr;</span></a>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Débiteur</th>
                        <th>Statut</th>
                        <th class="d">Montant</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recentAppels)): ?>
                        <?php
                        $etatVideTitre = 'Aucun appel de fonds enregistré';
                            $etatVideDetail = 'Les appels émis vers les copropriétaires apparaîtront ici.';
                            $etatVideLien = 'appels-fonds.php';
                            $etatVideLienTexte = 'Émettre un appel';
                            $etatVideIcone = 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z';
                        $etatVideDansTable = true;
                        $etatVideColspan = 3;
                            require __DIR__ . '/includes/etat-vide.php';
                            ?>
                        <?php else: ?>
                            <?php foreach ($recentAppels as $appel):
                                $statut = infosStatutAppel((string) $appel['statut']);
                            ?>
                                <tr>
                                    <td>
                                        <?= htmlspecialchars($appel['titre']) ?>
                                        <span class="sous"><?= htmlspecialchars(trim(($appel['prenom'] ?? '') . ' ' . ($appel['nom'] ?? ''))) ?> &middot; <?= date('d/m/Y', strtotime($appel['date_echeance'])) ?></span>
                                    </td>
                                    <td>
                                        <span class="st st-<?= htmlspecialchars($appel['statut']) ?>"><s></s><?= htmlspecialchars($statut['label']) ?></span>
                                    </td>
                                    <td class="d mnt"><?= number_format($appel['montant'], 2, ',', ' ') ?> &euro;</td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            <div class="solde">
                <span class="caps">Reste à recouvrer</span>
                <span class="v accent"><?= number_format($stats['reste_du'], 2, ',', ' ') ?> €</span>
            </div>
        </section>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
