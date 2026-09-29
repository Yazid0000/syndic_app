<?php
require_once __DIR__ . '/includes/auth.php';
exigerRole(['ADMIN', 'SYNDIC']);
$pageTitle = 'Copropriétaires';
$feuilleSurcouche = 'includes/registre.css';
require_once __DIR__ . '/config/database.php';

$coproprietaires = [];
$dbConnected = true;
$dbError = null;

// Gestion du message flash de succès
$flashSuccess = $_SESSION['flash_success'] ?? null;
unset($_SESSION['flash_success']);

// Recherche optionnelle par nom, prénom ou email
$search = trim($_GET['q'] ?? '');

try {
    $pdo = getPDO();

    if ($search !== '') {
        $searchParam = '%' . $search . '%';
        $stmt = $pdo->prepare("
            SELECT 
                c.id, c.nom, c.prenom, c.email, c.telephone, c.adresse, c.created_at,
                (SELECT COUNT(*) FROM `lots` l WHERE l.coproprietaire_id = c.id) AS nb_lots
            FROM `coproprietaires` c
            WHERE c.nom LIKE :s1 OR c.prenom LIKE :s2 OR c.email LIKE :s3
            ORDER BY c.nom ASC, c.prenom ASC
        ");
        $stmt->execute([
            ':s1' => $searchParam,
            ':s2' => $searchParam,
            ':s3' => $searchParam
        ]);
    } else {
        $stmt = $pdo->prepare("
            SELECT 
                c.id, c.nom, c.prenom, c.email, c.telephone, c.adresse, c.created_at,
                (SELECT COUNT(*) FROM `lots` l WHERE l.coproprietaire_id = c.id) AS nb_lots
            FROM `coproprietaires` c
            ORDER BY c.nom ASC, c.prenom ASC
        ");
        $stmt->execute();
    }
    $coproprietaires = $stmt->fetchAll();
} catch (PDOException $e) {
    $dbConnected = false;
    $dbError = $e->getMessage();
    $dbContexte = 'les copropriétaires';
    error_log('[coproprietaires.php] ' . $e->getMessage());
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="registre">
    <!-- Message de notification flash -->
    <?php require_once __DIR__ . '/includes/flash.php'; ?>

    <?php require_once __DIR__ . '/includes/erreur-bdd.php'; ?>

    <div class="entete-reg">
        <div>
            <h2 class="titre-reg">Gestion des Copropriétaires</h2>
            <p class="sous-titre-reg">Consultez l'annuaire des résidents et gérez leurs coordonnées.</p>
        </div>
        <div class="chiffres-reg">
            <div class="pos-compte">
                <div class="caps">Copropriétaires affichés</div>
                <div class="v2"><?= number_format(count($coproprietaires), 0, ',', ' ') ?></div>
            </div>
            <a href="ajouter-coproprietaire.php" class="btn btn-fort">Nouveau copropriétaire</a>
        </div>
    </div>

    <!-- Barre de filtres et recherche -->
    <div class="barre-filtres">
        <form method="GET" action="coproprietaires.php" class="recherche-instantanee flex flex-wrap items-center gap-3 max-w-md">
            <div class="relative flex-1">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>
                <input
                    type="text"
                    name="q"
                    aria-label="Rechercher un copropriétaire"
                    value="<?= htmlspecialchars($search) ?>"
                    placeholder="Rechercher par nom, prénom, email..."
                    class="champ-reg h-10 w-full pl-9 pr-3.5 rounded-lg border text-sm placeholder-slate-400 transition-colors duration-150 ease-out hover:border-slate-400 focus:outline-none"
                >
            </div>
            <button type="submit" class="btn h-10 px-3.5 text-sm">
                Filtrer
            </button>
            <?php if ($search !== ''): ?>
                <a href="coproprietaires.php" class="raz-filtre">Réinitialiser</a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Registre à six colonnes : sous 640px la ligne se recompose au lieu
         de défiler horizontalement. -->
    <section class="reg reg-wide reg-copros">
        <div class="tete">
            <h2>Copropriétaires</h2>
        </div>
        <table>
            <thead>
                <tr>
                    <th>Identité</th>
                    <th>Email</th>
                    <th>Téléphone</th>
                    <th>Lots</th>
                    <th>Adresse</th>
                    <th class="d">Inscrit le</th>
                </tr>
            </thead>
            <!-- data-contenu-filtre : zone remplacee par recherche.php lors d'une
                 frappe dans le champ q. A ne pas retirer. -->
            <tbody data-contenu-filtre>
                    <?php if (empty($coproprietaires)): ?>
                        <?php
                        $etatVideTitre = 'Aucun copropriétaire trouvé';
                        $etatVideDetail = 'Commencez par ajouter un premier copropriétaire ou ajustez vos critères de recherche.';
                        $etatVideLien = 'ajouter-coproprietaire.php';
                        $etatVideLienTexte = 'Ajouter un copropriétaire';
                        $etatVideIcone = 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z';
                        $etatVideDansTable = true;
                        $etatVideColspan = 6;
                        require __DIR__ . '/includes/etat-vide.php';
                        ?>
                    <?php else: ?>
                        <?php foreach ($coproprietaires as $copro): ?>
                            <tr>
                                <!-- Identité -->
                                <td>
                                    <?= htmlspecialchars($copro['nom'] . ' ' . $copro['prenom']) ?>
                                    <span class="ref mono">#<?= (int)$copro['id'] ?></span>
                                </td>

                                <!-- Email -->
                                <td>
                                    <a href="mailto:<?= htmlspecialchars($copro['email']) ?>" class="lien-reg"><?= htmlspecialchars($copro['email']) ?></a>
                                </td>

                                <!-- Téléphone -->
                                <td class="mono"><?php if (!empty($copro['telephone'])): ?>
                                    <?= htmlspecialchars($copro['telephone']) ?>
                                <?php else: ?>
                                    <span class="sous italic">Non renseigné</span>
                                <?php endif; ?></td>

                                <!-- Lots rattachés -->
                                <td class="mono"><?= $copro['nb_lots'] > 0 ? (int)$copro['nb_lots'] . ' lot' . ($copro['nb_lots'] > 1 ? 's' : '') : '—' ?></td>

                                <!-- Adresse -->
                                <td><?php if (!empty($copro['adresse'])): ?>
                                    <?= htmlspecialchars($copro['adresse']) ?>
                                <?php else: ?>
                                    <span class="sous italic">Non renseignée</span>
                                <?php endif; ?></td>

                                <!-- Date d'inscription -->
                                <td class="d mono"><?= date('d/m/Y', strtotime($copro['created_at'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
    </section>
</div>


<?php require_once __DIR__ . '/includes/footer.php'; ?>
