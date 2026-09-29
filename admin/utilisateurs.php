<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/utilisateurs.php';
exigerRole(['ADMIN']);

$pageTitle = 'Gestion des Utilisateurs';

$erreurs = [];
$saisie = [
    'nom'               => '',
    'prenom'            => '',
    'email'             => '',
    'mot_de_passe'      => '',
    'role'              => 'PROPRIETAIRE',
    'statut'            => 'actif',
    'coproprietaire_id' => '',
];

$compteEnEdition = null;
$modeEdition = false;
$idEdition = filter_input(INPUT_GET, 'editer', FILTER_VALIDATE_INT) ?: null;

$filtreRole = (string) ($_GET['role'] ?? '');
if (!in_array($filtreRole, ROLES_VALIDES, true)) {
    $filtreRole = '';
}
$recherche = trim((string) ($_GET['q'] ?? ''));

$compteCourant = utilisateurConnecte();
$idCompteCourant = (int) ($compteCourant['id'] ?? 0);

$flashMessage = $_SESSION['flash_utilisateur_msg'] ?? null;
$flashType    = $_SESSION['flash_utilisateur_type'] ?? 'succes';
unset($_SESSION['flash_utilisateur_msg'], $_SESSION['flash_utilisateur_type']);

$pdo = getPDO();

if ($idEdition !== null) {
    $compteEnEdition = detailsUtilisateur($pdo, $idEdition);
    if ($compteEnEdition !== null) {
        $modeEdition = true;
        $saisie = [
            'nom'               => $compteEnEdition['nom'],
            'prenom'            => $compteEnEdition['prenom'],
            'email'             => $compteEnEdition['email'],
            'mot_de_passe'      => '',
            'role'              => $compteEnEdition['role'],
            'statut'            => $compteEnEdition['statut'],
            'coproprietaire_id' => (string) ($compteEnEdition['coproprietaire_id'] ?? ''),
        ];
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigerCSRF();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'creer_utilisateur') {
        $saisie = [
            'nom'               => trim((string) ($_POST['nom'] ?? '')),
            'prenom'            => trim((string) ($_POST['prenom'] ?? '')),
            'email'             => trim((string) ($_POST['email'] ?? '')),
            'mot_de_passe'      => (string) ($_POST['mot_de_passe'] ?? ''),
            'role'              => (string) ($_POST['role'] ?? ''),
            'statut'            => (string) ($_POST['statut'] ?? 'actif'),
            'coproprietaire_id' => trim((string) ($_POST['coproprietaire_id'] ?? '')),
        ];

        $erreurs = validerSaisieUtilisateur($pdo, $saisie, null);

        if ($erreurs === []) {
            try {
                creerUtilisateur($pdo, $saisie);
                $_SESSION['flash_utilisateur_msg'] = sprintf(
                    'Le compte de %s %s a été créé avec le rôle %s.',
                    $saisie['prenom'],
                    $saisie['nom'],
                    infosRole($saisie['role'])['label']
                );
                $_SESSION['flash_utilisateur_type'] = 'succes';

                $redirect = 'admin/utilisateurs.php' . ($filtreRole !== '' ? '?role=' . urlencode($filtreRole) : '');
                rediriger($redirect);
            } catch (RuntimeException $e) {
                $erreurs['general'] = $e->getMessage();
            } catch (Throwable $e) {
                error_log('Erreur création utilisateur : ' . $e->getMessage());
                $erreurs['general'] = "Le compte n'a pas pu être créé en raison d'une erreur inattendue.";
            }
        }
    }

    if ($action === 'modifier_utilisateur') {
        $idCible = (int) ($_POST['id'] ?? 0);
        $saisie = [
            'nom'               => trim((string) ($_POST['nom'] ?? '')),
            'prenom'            => trim((string) ($_POST['prenom'] ?? '')),
            'email'             => trim((string) ($_POST['email'] ?? '')),
            'mot_de_passe'      => (string) ($_POST['mot_de_passe'] ?? ''),
            'role'              => (string) ($_POST['role'] ?? ''),
            'statut'            => (string) ($_POST['statut'] ?? 'actif'),
            'coproprietaire_id' => trim((string) ($_POST['coproprietaire_id'] ?? '')),
        ];

        $erreurs = validerSaisieUtilisateur($pdo, $saisie, $idCible);

        if ($erreurs === []) {
            try {
                modifierUtilisateur($pdo, $idCible, $saisie, $idCompteCourant);
                $_SESSION['flash_utilisateur_msg'] = sprintf(
                    'Les modifications du compte de %s %s ont été enregistrées.',
                    $saisie['prenom'],
                    $saisie['nom']
                );
                $_SESSION['flash_utilisateur_type'] = 'succes';

                $redirect = 'admin/utilisateurs.php' . ($filtreRole !== '' ? '?role=' . urlencode($filtreRole) : '');
                rediriger($redirect);
            } catch (RuntimeException $e) {
                $erreurs['general'] = $e->getMessage();
                $modeEdition = true;
                $compteEnEdition = detailsUtilisateur($pdo, $idCible);
            } catch (Throwable $e) {
                error_log('Erreur modification utilisateur : ' . $e->getMessage());
                $erreurs['general'] = "La mise à jour a échoué en raison d'une erreur inattendue.";
                $modeEdition = true;
                $compteEnEdition = detailsUtilisateur($pdo, $idCible);
            }
        } else {
            $modeEdition = true;
            $compteEnEdition = detailsUtilisateur($pdo, $idCible);
        }
    }

    if ($action === 'basculer_statut') {
        $idCible = (int) ($_POST['utilisateur_id'] ?? 0);

        try {
            $message = basculerStatutUtilisateur($pdo, $idCible, $idCompteCourant);
            $_SESSION['flash_utilisateur_msg'] = $message;
            $_SESSION['flash_utilisateur_type'] = 'succes';
        } catch (RuntimeException $e) {
            $_SESSION['flash_utilisateur_msg'] = $e->getMessage();
            $_SESSION['flash_utilisateur_type'] = 'erreur';
        } catch (Throwable $e) {
            error_log('Erreur bascule statut : ' . $e->getMessage());
            $_SESSION['flash_utilisateur_msg'] = 'La mise à jour du statut a échoué.';
            $_SESSION['flash_utilisateur_type'] = 'erreur';
        }

        $paramsUrl = [];
        if ($filtreRole !== '') {
            $paramsUrl['role'] = $filtreRole;
        }
        if ($recherche !== '') {
            $paramsUrl['q'] = $recherche;
        }

        $redirect = 'admin/utilisateurs.php' . ($paramsUrl !== [] ? '?' . http_build_query($paramsUrl) : '');
        rediriger($redirect);
    }
}

$utilisateurs = listeUtilisateurs($pdo, $filtreRole, $recherche);
$statistiques = statistiquesUtilisateurs($pdo);
$coproprietairesDispos = coproprietairesDisponibles($pdo);

require_once __DIR__ . '/../includes/header.php';
?>
<div class="max-w-7xl mx-auto space-y-8">
    <?php if ($flashMessage !== null): ?>
        <div class="flash-banner rounded-lg border p-4 text-sm flex items-start justify-between gap-3 shadow-sm <?= $flashType === 'succes' ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-rose-200 bg-rose-50 text-rose-800' ?>">
            <div class="flex items-center gap-2.5">
                <?php if ($flashType === 'succes'): ?>
                    <svg class="w-5 h-5 text-emerald-600 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                <?php else: ?>
                    <svg class="w-5 h-5 text-rose-600 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                <?php endif; ?>
                <span><?= htmlspecialchars($flashMessage) ?></span>
            </div>
            <button type="button" onclick="fermerFlash(this)" class="cursor-pointer text-xs font-semibold hover:opacity-75 transition-opacity">
                Fermer
            </button>
        </div>
    <?php endif; ?>

    <!-- En-tête de section -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold tracking-tight text-slate-900">Gestion des utilisateurs &amp; accès</h2>
            <p class="text-sm text-slate-500 mt-1">Créez et modifiez les comptes, attribuez les rôles et associez les copropriétaires à leurs lots.</p>
        </div>
        <div class="flex items-center gap-2">
            <?php if ($modeEdition): ?>
                <a href="<?= urlApp('admin/utilisateurs.php' . ($filtreRole !== '' ? '?role=' . urlencode($filtreRole) : '')) ?>" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg text-sm font-semibold text-slate-700 bg-white border border-slate-300 shadow-sm transition hover:bg-slate-50">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                    </svg>
                    Nouveau compte
                </a>
            <?php endif; ?>
            <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full text-xs font-medium bg-white border border-slate-200 text-slate-600">
                <?= count($utilisateurs) ?> compte(s) affiché(s)
            </span>
        </div>
    </div>

    <!-- Métriques rapides -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        <div class="bg-white rounded-lg border border-slate-100 p-5 shadow-sm">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Comptes totaux</span>
            <div class="mt-4 flex items-baseline justify-between">
                <span class="text-3xl font-bold tracking-tight text-slate-900"><?= number_format($statistiques['total'], 0, ',', ' ') ?></span>
                <span class="text-xs text-slate-500"><?= $statistiques['actifs'] ?> actif(s)</span>
            </div>
        </div>

        <div class="bg-white rounded-lg border border-slate-100 p-5 shadow-sm">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Administrateurs</span>
            <div class="mt-4 flex items-baseline justify-between">
                <span class="text-3xl font-bold tracking-tight text-sky-700"><?= (int) ($statistiques['par_role']['ADMIN']['total'] ?? 0) ?></span>
                <span class="text-xs text-slate-500"><?= (int) ($statistiques['par_role']['ADMIN']['actifs'] ?? 0) ?> actif(s)</span>
            </div>
        </div>

        <div class="bg-white rounded-lg border border-slate-100 p-5 shadow-sm">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Syndics gestionnaires</span>
            <div class="mt-4 flex items-baseline justify-between">
                <span class="text-3xl font-bold tracking-tight text-sky-700"><?= (int) ($statistiques['par_role']['SYNDIC']['total'] ?? 0) ?></span>
                <span class="text-xs text-slate-500"><?= (int) ($statistiques['par_role']['SYNDIC']['actifs'] ?? 0) ?> actif(s)</span>
            </div>
        </div>

        <div class="bg-white rounded-lg border border-slate-100 p-5 shadow-sm">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Propriétaires en ligne</span>
            <div class="mt-4 flex items-baseline justify-between">
                <span class="text-3xl font-bold tracking-tight text-slate-900"><?= (int) ($statistiques['par_role']['PROPRIETAIRE']['total'] ?? 0) ?></span>
                <span class="text-xs <?= $statistiques['sans_fiche'] > 0 ? 'text-amber-600 font-semibold' : 'text-slate-500' ?>">
                    <?= $statistiques['sans_fiche'] > 0 ? $statistiques['sans_fiche'] . ' sans fiche liée' : 'tous rattachés' ?>
                </span>
            </div>
        </div>
    </div>
    <!-- Zone principale : Tableau (2/3) + Formulaire dynamique (1/3) -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">

        <!-- Colonne gauche : liste des comptes -->
        <div class="lg:col-span-2 bg-white rounded-lg border border-slate-100 shadow-sm overflow-hidden flex flex-col">
            <!-- Barre de filtres et recherche -->
            <div class="p-4 sm:p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <form method="GET" action="<?= urlApp('admin/utilisateurs.php') ?>" class="recherche-instantanee flex flex-1 items-center gap-2 max-w-sm">
                    <?php if ($filtreRole !== ''): ?>
                        <input type="hidden" name="role" value="<?= htmlspecialchars($filtreRole) ?>">
                    <?php endif; ?>
                    <div class="relative flex-1">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                        </div>
                        <input
                            type="text"
                            name="q"
                            value="<?= htmlspecialchars($recherche) ?>"
                            placeholder="Rechercher nom, email..."
                            class="h-9 w-full pl-9 pr-3 rounded-lg border border-slate-300 text-xs placeholder-slate-400 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20"
                        >
                    </div>
                    <button type="submit" class="h-9 px-3 rounded-lg border border-slate-200 bg-white text-slate-700 text-xs font-semibold hover:bg-slate-50 active:scale-95 transition">
                        Filtrer
                    </button>
                    <?php if ($recherche !== ''): ?>
                        <a href="<?= urlApp('admin/utilisateurs.php' . ($filtreRole !== '' ? '?role=' . urlencode($filtreRole) : '')) ?>" class="h-9 px-2 inline-flex items-center text-xs text-slate-500 hover:text-slate-800" title="Effacer la recherche">
                            ✕
                        </a>
                    <?php endif; ?>
                </form>

                <div class="flex flex-wrap items-center gap-1.5 text-xs font-medium">
                    <a href="<?= urlApp('admin/utilisateurs.php' . ($recherche !== '' ? '?q=' . urlencode($recherche) : '')) ?>" class="px-2.5 py-1.5 rounded-lg border transition <?= $filtreRole === '' ? 'bg-sky-600 text-white border-sky-600' : 'bg-white text-slate-600 border-slate-200 hover:border-slate-300' ?>">Tous</a>
                    <?php foreach (ROLES_VALIDES as $r): ?>
                        <a href="<?= urlApp('admin/utilisateurs.php?role=' . urlencode($r) . ($recherche !== '' ? '&q=' . urlencode($recherche) : '')) ?>" class="px-2.5 py-1.5 rounded-lg border transition <?= $filtreRole === $r ? 'bg-sky-600 text-white border-sky-600' : 'bg-white text-slate-600 border-slate-200 hover:border-slate-300' ?>">
                            <?= htmlspecialchars(infosRole($r)['label']) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Tableau -->
            <div class="overflow-x-auto flex-1">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-slate-500 text-xs uppercase font-medium border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-4 sm:px-5">Utilisateur</th>
                            <th class="py-3 px-3">Rôle</th>
                            <th class="py-3 px-3">Statut</th>
                            <th class="py-3 px-3">Fiche liée</th>
                            <th class="py-3 px-4 sm:px-5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody data-contenu-filtre class="divide-y divide-slate-100 text-slate-700">
                        <?php if (empty($utilisateurs)): ?>
                            <tr>
                                <td colspan="5" class="py-12 text-center text-slate-400 text-sm">
                                    Aucun compte ne correspond à vos critères.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($utilisateurs as $compte):
                                $roleCompte = infosRole($compte['role']);
                                $estActif = $compte['statut'] === 'actif';
                                $estMoi = (int) $compte['id'] === $idCompteCourant;
                                $estEnEdition = $modeEdition && (int) $compte['id'] === (int) ($compteEnEdition['id'] ?? 0);
                            ?>
                                <tr class="hover:bg-slate-50/80 transition-colors <?= $estEnEdition ? 'bg-sky-50/60' : '' ?>">
                                    <td class="py-3.5 px-4 sm:px-5">
                                        <div class="flex items-center gap-3">
                                            <div class="w-9 h-9 rounded-full bg-slate-100 border border-slate-200 flex items-center justify-center text-xs font-semibold text-slate-600 flex-shrink-0">
                                                <?= htmlspecialchars(initiales($compte['nom'], $compte['prenom'])) ?>
                                            </div>
                                            <div class="min-w-0">
                                                <div class="font-medium text-slate-900 flex items-center gap-1.5">
                                                    <span><?= htmlspecialchars($compte['prenom'] . ' ' . $compte['nom']) ?></span>
                                                    <?php if ($estMoi): ?>
                                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-slate-100 text-slate-600">Vous</span>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="text-xs text-slate-500 truncate"><?= htmlspecialchars($compte['email']) ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-3 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium <?= $roleCompte['badge'] ?>">
                                            <?= htmlspecialchars($roleCompte['label']) ?>
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-3 whitespace-nowrap">
                                        <span class="inline-flex items-center gap-1.5 text-xs font-medium <?= $estActif ? 'text-emerald-700' : 'text-slate-500' ?>">
                                            <span class="w-1.5 h-1.5 rounded-full <?= $estActif ? 'bg-emerald-500' : 'bg-slate-400' ?>"></span>
                                            <?= $estActif ? 'Actif' : 'Inactif' ?>
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-3 text-xs">
                                        <?php if ($compte['role'] === 'PROPRIETAIRE'): ?>
                                            <?php if (!empty($compte['coproprietaire_id'])): ?>
                                                <div class="font-medium text-slate-900 truncate" title="<?= htmlspecialchars($compte['fiche_prenom'] . ' ' . $compte['fiche_nom']) ?>">
                                                    <?= htmlspecialchars($compte['fiche_prenom'] . ' ' . $compte['fiche_nom']) ?>
                                                </div>
                                                <div class="text-slate-500 text-[11px]"><?= (int) $compte['nb_lots'] ?> lot(s)</div>
                                            <?php else: ?>
                                                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[11px] font-medium bg-amber-50 text-amber-700 border border-amber-200">
                                                    Non rattaché
                                                </span>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="text-slate-400 text-xs">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3.5 px-4 sm:px-5 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1">
                                            <a href="<?= urlApp('admin/utilisateurs.php?editer=' . (int) $compte['id'] . ($filtreRole !== '' ? '&role=' . urlencode($filtreRole) : '')) ?>" class="p-1.5 text-slate-500 hover:text-sky-600 rounded-lg hover:bg-slate-100 transition duration-150 ease-out focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500/40 focus-visible:ring-offset-2" title="Modifier ce compte" aria-label="Modifier le compte de <?= htmlspecialchars($compte['prenom'] . ' ' . $compte['nom']) ?>">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                                                </svg>
                                            </a>
                                            <?php if (!$estMoi): ?>
                                                <form method="POST" action="<?= urlApp('admin/utilisateurs.php' . ($filtreRole !== '' ? '?role=' . urlencode($filtreRole) : '')) ?>" class="inline-block" data-confirm-titre="<?= $estActif ? 'Désactiver ce compte' : 'Réactiver ce compte' ?>" data-confirm-action="<?= $estActif ? 'Désactiver' : 'Réactiver' ?>" data-confirm="<?= $estActif ? htmlspecialchars($compte['email']) . ' ne pourra plus se connecter. Cette action reste réversible.' : htmlspecialchars($compte['email']) . ' pourra de nouveau se connecter.' ?>">
                                                    <?= champCSRF() ?>
                                                    <input type="hidden" name="action" value="basculer_statut">
                                                    <input type="hidden" name="utilisateur_id" value="<?= (int) $compte['id'] ?>">
                                                    <button type="submit" class="p-1.5 <?= $estActif ? 'text-rose-600/70 hover:text-rose-700 hover:bg-rose-50' : 'text-emerald-600/70 hover:text-emerald-700 hover:bg-emerald-50' ?> rounded-lg transition duration-150 ease-out focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500/40 focus-visible:ring-offset-2" title="<?= $estActif ? 'Désactiver ce compte' : 'Activer ce compte' ?>" aria-label="<?= $estActif ? 'Désactiver' : 'Activer' ?> le compte de <?= htmlspecialchars($compte['prenom'] . ' ' . $compte['nom']) ?>">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="<?= $estActif ? 'M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636' : 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z' ?>"/>
                                                        </svg>
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Colonne droite : Formulaire Création / Édition -->
        <div class="bg-white rounded-lg border border-slate-100 shadow-sm overflow-hidden sticky top-6">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="font-semibold text-slate-900">
                        <?= $modeEdition ? 'Modifier le compte' : 'Nouveau compte' ?>
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">
                        <?= $modeEdition ? 'Identité, rôle, fiche rattachée et mot de passe' : 'Identifiants et accès pour un nouvel utilisateur' ?>
                    </p>
                </div>
                <?php if ($modeEdition): ?>
                    <a href="<?= urlApp('admin/utilisateurs.php' . ($filtreRole !== '' ? '?role=' . urlencode($filtreRole) : '')) ?>" class="text-xs text-slate-500 hover:text-slate-800 font-medium">
                        Annuler
                    </a>
                <?php endif; ?>
            </div>

            <?php if (isset($erreurs['general'])): ?>
                <div class="mx-5 mt-4 p-3 rounded-lg bg-rose-50 border border-rose-200 text-xs text-rose-800">
                    <?= htmlspecialchars($erreurs['general']) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="<?= urlApp('admin/utilisateurs.php' . ($modeEdition ? '?editer=' . (int) $compteEnEdition['id'] : '')) ?>" class="p-5 space-y-4" novalidate>
                <?= champCSRF() ?>
                <input type="hidden" name="action" value="<?= $modeEdition ? 'modifier_utilisateur' : 'creer_utilisateur' ?>">
                <?php if ($modeEdition): ?>
                    <input type="hidden" name="id" value="<?= (int) $compteEnEdition['id'] ?>">
                <?php endif; ?>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="prenom" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">Prénom</label>
                        <input
                            type="text"
                            name="prenom"
                            id="prenom"
                            value="<?= htmlspecialchars($saisie['prenom']) ?>"
                            class="w-full px-3 py-2 rounded-lg border text-sm <?= isset($erreurs['prenom']) ? 'border-rose-400' : 'border-slate-300 focus:border-sky-500' ?> focus:outline-none focus:ring-2 focus:ring-sky-500/20"
                            required
                        >
                        <?php if (isset($erreurs['prenom'])): ?>
                            <p class="mt-1 text-xs text-rose-600"><?= htmlspecialchars($erreurs['prenom']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div>
                        <label for="nom" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">Nom</label>
                        <input
                            type="text"
                            name="nom"
                            id="nom"
                            value="<?= htmlspecialchars($saisie['nom']) ?>"
                            class="w-full px-3 py-2 rounded-lg border text-sm <?= isset($erreurs['nom']) ? 'border-rose-400' : 'border-slate-300 focus:border-sky-500' ?> focus:outline-none focus:ring-2 focus:ring-sky-500/20"
                            required
                        >
                        <?php if (isset($erreurs['nom'])): ?>
                            <p class="mt-1 text-xs text-rose-600"><?= htmlspecialchars($erreurs['nom']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <div>
                    <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">Adresse email</label>
                    <input
                        type="email"
                        name="email"
                        id="email"
                        value="<?= htmlspecialchars($saisie['email']) ?>"
                        class="w-full px-3 py-2 rounded-lg border text-sm <?= isset($erreurs['email']) ? 'border-rose-400' : 'border-slate-300 focus:border-sky-500' ?> focus:outline-none focus:ring-2 focus:ring-sky-500/20"
                        required
                    >
                    <?php if (isset($erreurs['email'])): ?>
                        <p class="mt-1 text-xs text-rose-600"><?= htmlspecialchars($erreurs['email']) ?></p>
                    <?php endif; ?>
                </div>

                <div>
                    <label for="role" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">Rôle applicatif</label>
                    <select
                        name="role"
                        id="role"
                        class="w-full px-3 py-2 rounded-lg border text-sm <?= isset($erreurs['role']) ? 'border-rose-400' : 'border-slate-300 focus:border-sky-500' ?> focus:outline-none focus:ring-2 focus:ring-sky-500/20"
                        onchange="basculerChampCopro(this.value)"
                    >
                        <?php foreach (ROLES_VALIDES as $r):
                            $info = infosRole($r);
                        ?>
                            <option value="<?= $r ?>" <?= $saisie['role'] === $r ? 'selected' : '' ?>>
                                <?= htmlspecialchars($info['label']) ?><?= !empty($info['description']) ? ' — ' . htmlspecialchars($info['description']) : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($erreurs['role'])): ?>
                        <p class="mt-1 text-xs text-rose-600"><?= htmlspecialchars($erreurs['role']) ?></p>
                    <?php endif; ?>
                </div>

                <!-- Champ Copropriétaire rattaché (visible pour PROPRIETAIRE) -->
                <div id="champ_coproprietaire" class="<?= $saisie['role'] === 'PROPRIETAIRE' ? '' : 'hidden' ?>">
                    <label for="coproprietaire_id" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">Fiche copropriétaire liée</label>
                    <select
                        name="coproprietaire_id"
                        id="coproprietaire_id"
                        class="w-full px-3 py-2 rounded-lg border text-sm <?= isset($erreurs['coproprietaire_id']) ? 'border-rose-400' : 'border-slate-300 focus:border-sky-500' ?> focus:outline-none focus:ring-2 focus:ring-sky-500/20"
                    >
                        <option value="">— Associer automatiquement ou laisser libre —</option>
                        <?php foreach ($coproprietairesDispos as $fiche):
                            $estActuellementLie = (int) $saisie['coproprietaire_id'] === (int) $fiche['id'];
                            $estOccupeParAutre = !empty($fiche['compteLie']) && !$estActuellementLie;
                        ?>
                            <option value="<?= (int) $fiche['id'] ?>" <?= $estActuellementLie ? 'selected' : '' ?> <?= $estOccupeParAutre ? 'disabled class="text-slate-400 bg-slate-50"' : '' ?>>
                                <?= htmlspecialchars($fiche['nom'] . ' ' . $fiche['prenom']) ?> (<?= htmlspecialchars($fiche['email']) ?>)<?= $estOccupeParAutre ? ' — Déjà lié à ' . htmlspecialchars($fiche['compteLie']) : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <p class="mt-1 text-[11px] text-slate-500">
                        Permet au compte d'accéder directement à ses lots, appels de fonds et quittances.
                    </p>
                    <?php if (isset($erreurs['coproprietaire_id'])): ?>
                        <p class="mt-1 text-xs text-rose-600"><?= htmlspecialchars($erreurs['coproprietaire_id']) ?></p>
                    <?php endif; ?>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="statut" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">Statut du compte</label>
                        <select
                            name="statut"
                            id="statut"
                            class="w-full px-3 py-2 rounded-lg border text-sm border-slate-300 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20"
                        >
                            <option value="actif" <?= $saisie['statut'] === 'actif' ? 'selected' : '' ?>>Actif (accès autorisé)</option>
                            <option value="inactif" <?= $saisie['statut'] === 'inactif' ? 'selected' : '' ?>>Inactif (accès bloqué)</option>
                        </select>
                    </div>

                    <div>
                        <label for="mot_de_passe" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                            Mot de passe <?= $modeEdition ? '<span class="text-slate-400 font-normal lowercase">(optionnel)</span>' : '' ?>
                        </label>
                        <input
                            type="password"
                            name="mot_de_passe"
                            id="mot_de_passe"
                            class="w-full px-3 py-2 rounded-lg border text-sm <?= isset($erreurs['mot_de_passe']) ? 'border-rose-400' : 'border-slate-300 focus:border-sky-500' ?> focus:outline-none focus:ring-2 focus:ring-sky-500/20"
                            placeholder="<?= $modeEdition ? 'Laisser vide pour conserver' : 'Min. 8 caractères' ?>"
                            <?= $modeEdition ? '' : 'required' ?>
                        >
                    </div>
                </div>
                <?php if (isset($erreurs['mot_de_passe'])): ?>
                    <p class="text-xs text-rose-600"><?= htmlspecialchars($erreurs['mot_de_passe']) ?></p>
                <?php endif; ?>

                <div class="pt-2">
                    <button type="submit" class="w-full py-2.5 px-4 rounded-lg bg-sky-600 text-white text-sm font-semibold hover:bg-sky-700 active:scale-95 transition shadow-sm">
                        <?= $modeEdition ? 'Enregistrer les modifications' : 'Créer l’utilisateur' ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
function basculerChampCopro(role) {
    const champ = document.getElementById('champ_coproprietaire');
    if (champ) {
        if (role === 'PROPRIETAIRE') {
            champ.classList.remove('hidden');
        } else {
            champ.classList.add('hidden');
        }
    }
}
</script>

<?php require_once __DIR__ . '/../includes/dialogue.php'; ?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
