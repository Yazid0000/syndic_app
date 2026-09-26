<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
exigerRole(['ADMIN']);

$pageTitle = "Console d'administration";

$erreurs = [];
$flash = $_SESSION['flash_admin'] ?? null;
unset($_SESSION['flash_admin']);

$saisie = ['nom' => '', 'prenom' => '', 'email' => '', 'role' => 'PROPRIETAIRE'];

$filtreRole = (string) ($_GET['role'] ?? '');
if (!in_array($filtreRole, ROLES_VALIDES, true)) {
    $filtreRole = '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'creer_utilisateur') {
        $saisie = [
            'nom'    => trim($_POST['nom'] ?? ''),
            'prenom' => trim($_POST['prenom'] ?? ''),
            'email'  => trim($_POST['email'] ?? ''),
            'role'   => (string) ($_POST['role'] ?? ''),
        ];
        $motDePasse = (string) ($_POST['mot_de_passe'] ?? '');

        if ($saisie['nom'] === '' || mb_strlen($saisie['nom']) > 100) {
            $erreurs['nom'] = "Le nom est obligatoire (100 caractères maximum).";
        }

        if ($saisie['prenom'] === '' || mb_strlen($saisie['prenom']) > 100) {
            $erreurs['prenom'] = "Le prénom est obligatoire (100 caractères maximum).";
        }

        if (!filter_var($saisie['email'], FILTER_VALIDATE_EMAIL)) {
            $erreurs['email'] = "Veuillez saisir une adresse email valide.";
        }

        if (strlen($motDePasse) < 8) {
            $erreurs['mot_de_passe'] = "Le mot de passe doit contenir au moins 8 caractères.";
        }

        if (!in_array($saisie['role'], ROLES_VALIDES, true)) {
            $erreurs['role'] = "Veuillez sélectionner un rôle valide.";
        }

        if (empty($erreurs)) {
            try {
                $pdo = getPDO();

                $stmtExiste = $pdo->prepare("SELECT COUNT(*) FROM `utilisateurs` WHERE `email` = :email");
                $stmtExiste->execute([':email' => $saisie['email']]);

                if ((int) $stmtExiste->fetchColumn() > 0) {
                    $erreurs['email'] = "Un compte utilise déjà cette adresse email.";
                } else {
                    $stmtInsert = $pdo->prepare("
                        INSERT INTO `utilisateurs` (`nom`, `prenom`, `email`, `mot_de_passe`, `role`, `statut`)
                        VALUES (:nom, :prenom, :email, :hash, :role, 'actif')
                    ");
                    $stmtInsert->execute([
                        ':nom'    => $saisie['nom'],
                        ':prenom' => $saisie['prenom'],
                        ':email'  => $saisie['email'],
                        ':hash'   => password_hash($motDePasse, PASSWORD_DEFAULT),
                        ':role'   => $saisie['role'],
                    ]);

                    $_SESSION['flash_admin'] = sprintf(
                        "Le compte de %s %s a été créé avec le rôle %s.",
                        $saisie['prenom'],
                        $saisie['nom'],
                        infosRole($saisie['role'])['label']
                    );

                    rediriger('admin/dashboard.php');
                }
            } catch (PDOException $e) {
                error_log('Erreur création utilisateur : ' . $e->getMessage());
                $erreurs['general'] = "Le compte n'a pas pu être créé. Veuillez réessayer.";
            }
        }
    }

    if ($action === 'basculer_statut') {
        $id = (int) ($_POST['utilisateur_id'] ?? 0);

        if ($id === (int) utilisateurConnecte()['id']) {
            $_SESSION['flash_admin'] = "Vous ne pouvez pas modifier le statut de votre propre compte.";
        } else {
            try {
                $pdo = getPDO();

                $stmtCible = $pdo->prepare("SELECT CONCAT(`prenom`, ' ', `nom`) FROM `utilisateurs` WHERE `id` = :id");
                $stmtCible->execute([':id' => $id]);
                $cible = $stmtCible->fetchColumn();

                if ($cible === false) {
                    $_SESSION['flash_admin'] = "Ce compte est introuvable.";
                } else {
                    $stmtMaj = $pdo->prepare("
                        UPDATE `utilisateurs`
                        SET `statut` = IF(`statut` = 'actif', 'inactif', 'actif')
                        WHERE `id` = :id
                    ");
                    $stmtMaj->execute([':id' => $id]);

                    $_SESSION['flash_admin'] = "Le statut du compte de $cible a été mis à jour.";
                }
            } catch (PDOException $e) {
                error_log('Erreur changement de statut : ' . $e->getMessage());
                $_SESSION['flash_admin'] = "La mise à jour du statut a échoué. Veuillez réessayer.";
            }
        }

        rediriger('admin/dashboard.php' . ($filtreRole !== '' ? '?role=' . urlencode($filtreRole) : ''));
    }
}
$stats = ['total' => 0, 'actifs' => 0, 'par_role' => []];
$utilisateurs = [];
$nbCoproprietaires = 0;
$baseDisponible = true;

try {
    $pdo = getPDO();

    $stmtStats = $pdo->prepare("
        SELECT `role`, COUNT(*) AS total, SUM(`statut` = 'actif') AS actifs
        FROM `utilisateurs`
        GROUP BY `role`
    ");
    $stmtStats->execute();

    foreach ($stmtStats->fetchAll() as $ligne) {
        $stats['par_role'][$ligne['role']] = [
            'total'  => (int) $ligne['total'],
            'actifs' => (int) $ligne['actifs'],
        ];
        $stats['total'] += (int) $ligne['total'];
        $stats['actifs'] += (int) $ligne['actifs'];
    }

    if ($filtreRole !== '') {
        $stmtUtilisateurs = $pdo->prepare("
            SELECT `id`, `nom`, `prenom`, `email`, `role`, `statut`, `derniere_connexion`
            FROM `utilisateurs`
            WHERE `role` = :role
            ORDER BY `nom` ASC, `prenom` ASC
        ");
        $stmtUtilisateurs->execute([':role' => $filtreRole]);
    } else {
        $stmtUtilisateurs = $pdo->prepare("
            SELECT `id`, `nom`, `prenom`, `email`, `role`, `statut`, `derniere_connexion`
            FROM `utilisateurs`
            ORDER BY `role` ASC, `nom` ASC, `prenom` ASC
        ");
        $stmtUtilisateurs->execute();
    }

    $utilisateurs = $stmtUtilisateurs->fetchAll();

    $stmtCopros = $pdo->prepare("SELECT COUNT(*) FROM `coproprietaires`");
    $stmtCopros->execute();
    $nbCoproprietaires = (int) $stmtCopros->fetchColumn();
} catch (PDOException $e) {
    $baseDisponible = false;
    error_log('Erreur console administration : ' . $e->getMessage());
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="max-w-7xl mx-auto space-y-8">
    <?php if ($flash): ?>
        <div class="flex items-start gap-2.5 rounded-xl border border-sky-200 bg-sky-50 p-4 text-sm text-sky-800">
            <svg class="w-4 h-4 mt-0.5 flex-shrink-0 text-sky-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span><?= htmlspecialchars($flash) ?></span>
        </div>
    <?php endif; ?>

    <?php if (!$baseDisponible): ?>
        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
            Les comptes utilisateurs ne peuvent pas être chargés : la connexion à la base de données a échoué.
        </div>
    <?php endif; ?>

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold tracking-tight text-slate-900">Utilisateurs &amp; rôles</h2>
            <p class="text-sm text-slate-500 mt-1">Créez les comptes, attribuez les rôles et contrôlez les accès à l'application.</p>
        </div>
        <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full text-xs font-medium bg-white border border-slate-200 text-slate-600">
            <?= count($utilisateurs) ?> compte(s) affiché(s)
        </span>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        <div class="bg-white rounded-xl border border-slate-100 p-5 shadow-sm transition-all duration-200 ease-out hover:-translate-y-1 hover:shadow-lg">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Comptes utilisateurs</span>
            <div class="mt-4 flex items-baseline justify-between">
                <span class="text-3xl font-bold tracking-tight text-slate-900"><?= number_format($stats['total'], 0, ',', ' ') ?></span>
                <span class="text-xs text-slate-500">créés</span>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-100 p-5 shadow-sm transition-all duration-200 ease-out hover:-translate-y-1 hover:shadow-lg">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Comptes actifs</span>
            <div class="mt-4 flex items-baseline justify-between">
                <span class="text-3xl font-bold tracking-tight text-emerald-700"><?= number_format($stats['actifs'], 0, ',', ' ') ?></span>
                <span class="text-xs text-slate-500">autorisés</span>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-100 p-5 shadow-sm transition-all duration-200 ease-out hover:-translate-y-1 hover:shadow-lg">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Syndics</span>
            <div class="mt-4 flex items-baseline justify-between">
                <span class="text-3xl font-bold tracking-tight text-sky-700"><?= number_format($stats['par_role']['SYNDIC']['total'] ?? 0, 0, ',', ' ') ?></span>
                <span class="text-xs text-slate-500">gestionnaires</span>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-100 p-5 shadow-sm transition-all duration-200 ease-out hover:-translate-y-1 hover:shadow-lg">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Fiches copropriétaires</span>
            <div class="mt-4 flex items-baseline justify-between">
                <span class="text-3xl font-bold tracking-tight text-slate-900"><?= number_format($nbCoproprietaires, 0, ',', ' ') ?></span>
                <span class="text-xs text-slate-500"><?= (int) ($stats['par_role']['PROPRIETAIRE']['total'] ?? 0) ?> en ligne</span>
            </div>
        </div>
    </div>
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white rounded-xl border border-slate-100 shadow-sm overflow-hidden transition-shadow duration-200 hover:shadow-md flex flex-col">
            <div class="px-6 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h3 class="font-semibold text-slate-900">Comptes de l'application</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Statut d'accès et dernier passage sur la plateforme</p>
                </div>
                <div class="flex flex-wrap items-center gap-1.5 text-xs font-medium">
                    <a href="<?= urlApp('admin/dashboard.php') ?>" class="px-2.5 py-1.5 rounded-lg border transition-all duration-150 ease-out active:scale-95 <?= $filtreRole === '' ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-600 border-slate-200 hover:border-slate-300' ?>">Tous</a>
                    <?php foreach (ROLES_VALIDES as $rolePossible): ?>
                        <a href="<?= urlApp('admin/dashboard.php?role=' . urlencode($rolePossible)) ?>" class="px-2.5 py-1.5 rounded-lg border transition-all duration-150 ease-out active:scale-95 <?= $filtreRole === $rolePossible ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-600 border-slate-200 hover:border-slate-300' ?>"><?= htmlspecialchars(infosRole($rolePossible)['label']) ?></a>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="overflow-x-auto flex-1">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-slate-500 text-xs uppercase font-medium border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-6">Utilisateur</th>
                            <th class="py-3 px-4">Rôle</th>
                            <th class="py-3 px-4">Statut</th>
                            <th class="py-3 px-4">Dernière connexion</th>
                            <th class="py-3 px-6 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        <?php if (empty($utilisateurs)): ?>
                            <tr>
                                <td colspan="5" class="py-8 text-center text-slate-400 text-sm">Aucun compte à afficher</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($utilisateurs as $compte):
                                $roleCompte = infosRole($compte['role']);
                                $estActif = $compte['statut'] === 'actif';
                                $estMoi = (int) $compte['id'] === (int) utilisateurConnecte()['id'];
                            ?>
                                <tr class="hover:bg-slate-50/80 transition-colors duration-150">
                                    <td class="py-3.5 px-6">
                                        <div class="flex items-center gap-3">
                                            <div class="w-8 h-8 rounded-full bg-slate-100 border border-slate-200 flex items-center justify-center text-[11px] font-semibold text-slate-600 flex-shrink-0"><?= htmlspecialchars(initiales($compte['nom'], $compte['prenom'])) ?></div>
                                            <div class="min-w-0">
                                                <div class="font-medium text-slate-900"><?= htmlspecialchars($compte['prenom'] . ' ' . $compte['nom']) ?></div>
                                                <div class="text-xs text-slate-500"><?= htmlspecialchars($compte['email']) ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium border <?= $roleCompte['badge'] ?>"><?= htmlspecialchars($roleCompte['label']) ?></span>
                                    </td>
                                    <td class="py-3.5 px-4 whitespace-nowrap">
                                        <span class="inline-flex items-center gap-1.5 text-xs font-medium <?= $estActif ? 'text-emerald-700' : 'text-slate-500' ?>">
                                            <span class="w-2 h-2 rounded-full <?= $estActif ? 'bg-emerald-500' : 'bg-slate-400' ?>"></span>
                                            <?= $estActif ? 'Actif' : 'Inactif' ?>
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4 text-xs text-slate-500 whitespace-nowrap">
                                        <?= $compte['derniere_connexion'] ? date('d/m/Y H:i', strtotime($compte['derniere_connexion'])) : 'Jamais connecté' ?>
                                    </td>
                                    <td class="py-3.5 px-6 text-right">
                                        <form method="POST" action="<?= urlApp('admin/dashboard.php') ?>" class="inline">
                                            <input type="hidden" name="action" value="basculer_statut">
                                            <input type="hidden" name="utilisateur_id" value="<?= (int) $compte['id'] ?>">
                                            <button type="submit" class="text-xs font-semibold px-2.5 py-1.5 rounded-lg border transition-all duration-150 ease-out active:scale-95 disabled:opacity-40 disabled:cursor-not-allowed <?= $estActif ? 'text-rose-600 border-rose-200 hover:bg-rose-50' : 'text-emerald-700 border-emerald-200 hover:bg-emerald-50' ?>" <?= $estMoi ? 'disabled' : '' ?>>
                                                <?= $estActif ? 'Désactiver' : 'Réactiver' ?>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="bg-white rounded-xl border border-slate-100 shadow-sm overflow-hidden transition-shadow duration-200 hover:shadow-md h-fit">
            <div class="px-6 py-4 border-b border-slate-100">
                <h3 class="font-semibold text-slate-900">Nouveau compte</h3>
                <p class="text-xs text-slate-500 mt-0.5">Le mot de passe créé ici est à communiquer à l'utilisateur</p>
            </div>

            <form method="POST" action="<?= urlApp('admin/dashboard.php') ?>" class="p-6 space-y-4" novalidate>
                <input type="hidden" name="action" value="creer_utilisateur">

                <div>
                    <label for="prenom" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">Prénom</label>
                    <input type="text" name="prenom" id="prenom" value="<?= htmlspecialchars($saisie['prenom']) ?>" class="w-full px-3.5 py-2.5 rounded-lg border text-sm <?= isset($erreurs['prenom']) ? 'border-rose-400' : 'border-slate-300 hover:border-slate-400 focus:border-indigo-500' ?> transition-all duration-150 ease-out focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                    <?php if (isset($erreurs['prenom'])): ?><p class="mt-1 text-xs text-rose-600 font-medium"><?= htmlspecialchars($erreurs['prenom']) ?></p><?php endif; ?>
                </div>

                <div>
                    <label for="nom" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">Nom</label>
                    <input type="text" name="nom" id="nom" value="<?= htmlspecialchars($saisie['nom']) ?>" class="w-full px-3.5 py-2.5 rounded-lg border text-sm <?= isset($erreurs['nom']) ? 'border-rose-400' : 'border-slate-300 hover:border-slate-400 focus:border-indigo-500' ?> transition-all duration-150 ease-out focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                    <?php if (isset($erreurs['nom'])): ?><p class="mt-1 text-xs text-rose-600 font-medium"><?= htmlspecialchars($erreurs['nom']) ?></p><?php endif; ?>
                </div>

                <div>
                    <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">Adresse email</label>
                    <input type="email" name="email" id="email" value="<?= htmlspecialchars($saisie['email']) ?>" class="w-full px-3.5 py-2.5 rounded-lg border text-sm <?= isset($erreurs['email']) ? 'border-rose-400' : 'border-slate-300 hover:border-slate-400 focus:border-indigo-500' ?> transition-all duration-150 ease-out focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                    <?php if (isset($erreurs['email'])): ?><p class="mt-1 text-xs text-rose-600 font-medium"><?= htmlspecialchars($erreurs['email']) ?></p><?php endif; ?>
                </div>

                <div>
                    <label for="mot_de_passe" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">Mot de passe</label>
                    <input type="password" name="mot_de_passe" id="mot_de_passe" class="w-full px-3.5 py-2.5 rounded-lg border text-sm <?= isset($erreurs['mot_de_passe']) ? 'border-rose-400' : 'border-slate-300 hover:border-slate-400 focus:border-indigo-500' ?> transition-all duration-150 ease-out focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                    <?php if (isset($erreurs['mot_de_passe'])): ?><p class="mt-1 text-xs text-rose-600 font-medium"><?= htmlspecialchars($erreurs['mot_de_passe']) ?></p><?php else: ?><p class="mt-1 text-xs text-slate-500">8 caractères minimum.</p><?php endif; ?>
                </div>

                <div>
                    <label for="role" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">Rôle</label>
                    <select name="role" id="role" class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 text-sm bg-white transition-all duration-150 ease-out hover:border-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                        <?php foreach (ROLES_VALIDES as $rolePossible): ?>
                            <option value="<?= $rolePossible ?>" <?= $saisie['role'] === $rolePossible ? 'selected' : '' ?>><?= htmlspecialchars(infosRole($rolePossible)['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($erreurs['role'])): ?><p class="mt-1 text-xs text-rose-600 font-medium"><?= htmlspecialchars($erreurs['role']) ?></p><?php endif; ?>
                </div>

                <button type="submit" class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg text-sm font-semibold text-white bg-slate-900 hover:bg-slate-800 shadow-sm hover:shadow-md active:scale-[0.97] transition-all duration-150 ease-out focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-slate-700">
                    Créer le compte
                </button>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
