<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/utilisateurs.php';
exigerRole(['ADMIN']);

$pageTitle = 'Gestion des Utilisateurs';
$feuilleSurcouche = 'includes/registre.css';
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

    <!-- En-tete de section -->
    <div class="entete-reg">
        <div>
            <h1 class="titre-reg">Gestion des utilisateurs &amp; accès</h1>
            <p class="sous-titre-reg">Créez et modifiez les comptes, attribuez les rôles et associez les copropriétaires à leurs lots.</p>
        </div>
        <div class="actions-registre">
            <?php if ($modeEdition): ?>
                <a href="<?= urlApp('admin/utilisateurs.php' . ($filtreRole !== '' ? '?role=' . urlencode($filtreRole) : '')) ?>" class="btn">Nouveau compte</a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Metriques : une seule bande filetee, pas quatre cartes jumelles. -->
    <section class="situation">
        <div class="pos">
            <div class="caps">Comptes totaux</div>
            <div class="v"><?= number_format($statistiques['total'], 0, ',', ' ') ?></div>
            <div class="n"><?= (int) $statistiques['actifs'] ?> actif(s)</div>
        </div>
        <div class="pos">
            <div class="caps">Administrateurs</div>
            <div class="v"><?= (int) ($statistiques['par_role']['ADMIN']['total'] ?? 0) ?></div>
            <div class="n"><?= (int) ($statistiques['par_role']['ADMIN']['actifs'] ?? 0) ?> actif(s)</div>
        </div>
        <div class="pos">
            <div class="caps">Syndics gestionnaires</div>
            <div class="v"><?= (int) ($statistiques['par_role']['SYNDIC']['total'] ?? 0) ?></div>
            <div class="n"><?= (int) ($statistiques['par_role']['SYNDIC']['actifs'] ?? 0) ?> actif(s)</div>
        </div>
        <div class="pos">
            <div class="caps">Propriétaires en ligne</div>
            <div class="v"><?= (int) ($statistiques['par_role']['PROPRIETAIRE']['total'] ?? 0) ?></div>
            <div class="n"><?= $statistiques['sans_fiche'] > 0 ? '<em>' . (int) $statistiques['sans_fiche'] . '</em> sans fiche liée' : 'tous rattachés' ?></div>
        </div>
    </section>

    <!-- Zone principale : registre des comptes (2/3) + formulaire lateral (1/3) -->
    <div class="grille-page">

        <!-- Colonne gauche : liste des comptes -->
        <section class="reg reg-comptes">
            <div class="barre-filtres">
                <form method="GET" action="<?= urlApp('admin/utilisateurs.php') ?>" class="recherche-instantanee">
                    <?php if ($filtreRole !== ''): ?>
                        <input type="hidden" name="role" value="<?= htmlspecialchars($filtreRole) ?>">
                    <?php endif; ?>
                    <input type="text" name="q" value="<?= htmlspecialchars($recherche) ?>"
                        placeholder="Rechercher nom, email…" class="champ-reg h-10 px-3">
                    <button type="submit" class="btn">Filtrer</button>
                    <?php if ($recherche !== ''): ?>
                        <a href="<?= urlApp('admin/utilisateurs.php' . ($filtreRole !== '' ? '?role=' . urlencode($filtreRole) : '')) ?>" class="lien-reg h-10" title="Effacer la recherche">Effacer</a>
                    <?php endif; ?>
                </form>

                <div class="filtres-role">
                    <a href="<?= urlApp('admin/utilisateurs.php' . ($recherche !== '' ? '?q=' . urlencode($recherche) : '')) ?>" class="<?= $filtreRole === '' ? 'actif' : '' ?>">Tous</a>
                    <?php foreach (ROLES_VALIDES as $r): ?>
                        <a href="<?= urlApp('admin/utilisateurs.php?role=' . urlencode($r) . ($recherche !== '' ? '&q=' . urlencode($recherche) : '')) ?>" class="<?= $filtreRole === $r ? 'actif' : '' ?>">
                            <?= htmlspecialchars(infosRole($r)['label']) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Tableau -->
            <div class="overflow-x-auto">
                <table>
                    <thead>
                        <tr>
                            <th>Utilisateur</th>
                            <th>Rôle</th>
                            <th>Statut</th>
                            <th class="hidden md:table-cell">Fiche liée</th>
                            <th class="d">Actions</th>
                        </tr>
                    </thead>
                    <!-- data-contenu-filtre : zone remplacee par recherche.php lors
                         d'une frappe dans le champ q. A ne pas retirer. -->
                    <tbody data-contenu-filtre>
                        <?php if (empty($utilisateurs)): ?>
                            <?php
                            $filtresActifs = $filtreRole !== '' || $recherche !== '';
                            $etatVideTitre = $filtresActifs
                                ? 'Aucun compte ne correspond aux filtres sélectionnés'
                                : 'Aucun compte enregistré';
                            $etatVideDetail = $filtresActifs
                                ? 'Élargissez ou réinitialisez vos critères pour retrouver vos comptes.'
                                : 'Créez un premier compte depuis le formulaire ci-contre.';
                            $etatVideIcone = 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z';
                            $etatVideDansTable = true;
                            $etatVideColspan = 5;
                            require __DIR__ . '/../includes/etat-vide.php';
                            ?>
                        <?php else: ?>
                            <?php foreach ($utilisateurs as $compte):
                                $roleCompte = infosRole($compte['role']);
                                $estActif = $compte['statut'] === 'actif';
                                $estMoi = (int) $compte['id'] === $idCompteCourant;
                            ?>
                                <tr>
                                    <td>
                                        <span class="ref mono"><?= htmlspecialchars(initiales($compte['nom'], $compte['prenom'])) ?></span>
                                        <p class="note-desc">
                                            <?= htmlspecialchars($compte['prenom'] . ' ' . $compte['nom']) ?>
                                            <?php if ($estMoi): ?>
                                                <span class="etiq-non">Vous</span>
                                            <?php endif; ?>
                                        </p>
                                        <span class="sous"><?= htmlspecialchars($compte['email']) ?></span>
                                    </td>
                                    <td>
                                        <span class="st st-role-<?= htmlspecialchars(strtolower($compte['role'])) ?>"><s></s><?= htmlspecialchars($roleCompte['label']) ?></span>
                                    </td>
                                    <td>
                                        <span class="st <?= $estActif ? 'etat-actif' : 'etat-inactif' ?>"><s></s><?= $estActif ? 'Actif' : 'Inactif' ?></span>
                                    </td>
                                    <td class="hidden md:table-cell">
                                        <?php if ($compte['role'] === 'PROPRIETAIRE'): ?>
                                            <?php if (!empty($compte['coproprietaire_id'])): ?>
                                                <?= htmlspecialchars($compte['fiche_prenom'] . ' ' . $compte['fiche_nom']) ?>
                                                <span class="sous"><?= (int) $compte['nb_lots'] ?> lot(s)</span>
                                            <?php else: ?>
                                                <span class="st etat-sans-fiche"><s></s>Non rattaché</span>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="sous">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="d">
                                        <div class="actions-ligne">
                                            <a href="<?= urlApp('admin/utilisateurs.php?editer=' . (int) $compte['id'] . ($filtreRole !== '' ? '&role=' . urlencode($filtreRole) : '')) ?>" class="lien-reg" title="Modifier ce compte">Modifier</a>
                                            <?php if (!$estMoi): ?>
                                                <form method="POST" action="<?= urlApp('admin/utilisateurs.php' . ($filtreRole !== '' ? '?role=' . urlencode($filtreRole) : '')) ?>" class="inline" data-confirm-titre="<?= $estActif ? 'Désactiver ce compte' : 'Réactiver ce compte' ?>" data-confirm-action="<?= $estActif ? 'Désactiver' : 'Réactiver' ?>" data-confirm="<?= $estActif ? htmlspecialchars($compte['email']) . ' ne pourra plus se connecter. Cette action reste réversible.' : htmlspecialchars($compte['email']) . ' pourra de nouveau se connecter.' ?>">
                                                    <?= champCSRF() ?>
                                                    <input type="hidden" name="action" value="basculer_statut">
                                                    <input type="hidden" name="utilisateur_id" value="<?= (int) $compte['id'] ?>">
                                                    <button type="submit" class="btn-discret" title="<?= $estActif ? 'Désactiver ce compte' : 'Activer ce compte' ?>">
                                                        <?= $estActif ? 'Désactiver' : 'Réactiver' ?>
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
        </section>

        <!-- Colonne droite : formulaire creation / edition -->
        <section class="rail-form">
            <div class="tete">
                <h2>
                    <?= $modeEdition ? 'Modifier le compte' : 'Nouveau compte' ?>
                </h2>
                <?php if ($modeEdition): ?>
                    <a href="<?= urlApp('admin/utilisateurs.php' . ($filtreRole !== '' ? '?role=' . urlencode($filtreRole) : '')) ?>" class="lien-reg">Annuler</a>
                <?php endif; ?>
            </div>
            <p class="sous-titre-reg legende-rail">
                <?= $modeEdition ? 'Identité, rôle, fiche rattachée et mot de passe' : 'Identifiants et accès pour un nouvel utilisateur' ?>
            </p>

            <?php if (isset($erreurs['general'])): ?>
                <div class="msg-generale"><?= htmlspecialchars($erreurs['general']) ?></div>
            <?php endif; ?>

            <form method="POST" action="<?= urlApp('admin/utilisateurs.php' . ($modeEdition ? '?editer=' . (int) $compteEnEdition['id'] : '')) ?>" novalidate>
                <?= champCSRF() ?>
                <input type="hidden" name="action" value="<?= $modeEdition ? 'modifier_utilisateur' : 'creer_utilisateur' ?>">
                <?php if ($modeEdition): ?>
                    <input type="hidden" name="id" value="<?= (int) $compteEnEdition['id'] ?>">
                <?php endif; ?>

                <div class="paire">
                    <div>
                        <label for="prenom" class="label-reg">Prénom</label>
                        <input type="text" name="prenom" id="prenom" value="<?= htmlspecialchars($saisie['prenom']) ?>" required
                            class="champ-reg w-full px-3 py-2 <?= isset($erreurs['prenom']) ? 'est-errone' : '' ?>">
                        <?php if (isset($erreurs['prenom'])): ?>
                            <p class="msg-erreur"><?= htmlspecialchars($erreurs['prenom']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div>
                        <label for="nom" class="label-reg">Nom</label>
                        <input type="text" name="nom" id="nom" value="<?= htmlspecialchars($saisie['nom']) ?>" required
                            class="champ-reg w-full px-3 py-2 <?= isset($erreurs['nom']) ? 'est-errone' : '' ?>">
                        <?php if (isset($erreurs['nom'])): ?>
                            <p class="msg-erreur"><?= htmlspecialchars($erreurs['nom']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <div>
                    <label for="email" class="label-reg">Adresse email</label>
                    <input type="email" name="email" id="email" value="<?= htmlspecialchars($saisie['email']) ?>" required
                        class="champ-reg w-full px-3 py-2 <?= isset($erreurs['email']) ? 'est-errone' : '' ?>">
                    <?php if (isset($erreurs['email'])): ?>
                        <p class="msg-erreur"><?= htmlspecialchars($erreurs['email']) ?></p>
                    <?php endif; ?>
                </div>

                <div>
                    <label for="role" class="label-reg">Rôle applicatif</label>
                    <select name="role" id="role" onchange="basculerChampCopro(this.value)"
                        class="champ-reg w-full px-3 py-2 <?= isset($erreurs['role']) ? 'est-errone' : '' ?>">
                        <?php foreach (ROLES_VALIDES as $r):
                            $info = infosRole($r);
                        ?>
                            <option value="<?= $r ?>" <?= $saisie['role'] === $r ? 'selected' : '' ?>>
                                <?= htmlspecialchars($info['label']) ?><?= !empty($info['description']) ? ' — ' . htmlspecialchars($info['description']) : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($erreurs['role'])): ?>
                        <p class="msg-erreur"><?= htmlspecialchars($erreurs['role']) ?></p>
                    <?php endif; ?>
                </div>

                <!-- Champ coproprietaire rattache : n'a de sens que pour un
                     proprietaire, le role le masque donc. -->
                <div id="champ_coproprietaire" class="<?= $saisie['role'] === 'PROPRIETAIRE' ? '' : 'hidden' ?>">
                    <label for="coproprietaire_id" class="label-reg">Fiche copropriétaire liée</label>
                    <select name="coproprietaire_id" id="coproprietaire_id"
                        class="champ-reg w-full px-3 py-2 <?= isset($erreurs['coproprietaire_id']) ? 'est-errone' : '' ?>">
                        <option value="">— Associer automatiquement ou laisser libre —</option>
                        <?php foreach ($coproprietairesDispos as $fiche):
                            $estActuellementLie = (int) $saisie['coproprietaire_id'] === (int) $fiche['id'];
                            $estOccupeParAutre = !empty($fiche['compteLie']) && !$estActuellementLie;
                        ?>
                            <option value="<?= (int) $fiche['id'] ?>" <?= $estActuellementLie ? 'selected' : '' ?> <?= $estOccupeParAutre ? 'disabled' : '' ?>>
                                <?= htmlspecialchars($fiche['nom'] . ' ' . $fiche['prenom']) ?> (<?= htmlspecialchars($fiche['email']) ?>)<?= $estOccupeParAutre ? ' — Déjà lié à ' . htmlspecialchars($fiche['compteLie']) : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <p class="aide">Permet au compte d'accéder directement à ses lots, appels de fonds et quittances.</p>
                    <?php if (isset($erreurs['coproprietaire_id'])): ?>
                        <p class="msg-erreur"><?= htmlspecialchars($erreurs['coproprietaire_id']) ?></p>
                    <?php endif; ?>
                </div>

                <div class="paire">
                    <div>
                        <label for="statut" class="label-reg">Statut du compte</label>
                        <select name="statut" id="statut" class="champ-reg w-full px-3 py-2">
                            <option value="actif" <?= $saisie['statut'] === 'actif' ? 'selected' : '' ?>>Actif (accès autorisé)</option>
                            <option value="inactif" <?= $saisie['statut'] === 'inactif' ? 'selected' : '' ?>>Inactif (accès bloqué)</option>
                        </select>
                    </div>

                    <div>
                        <label for="mot_de_passe" class="label-reg">
                            Mot de passe <?= $modeEdition ? '<span class="precision">(optionnel)</span>' : '' ?>
                        </label>
                        <input type="password" name="mot_de_passe" id="mot_de_passe"
                            class="champ-reg w-full px-3 py-2 <?= isset($erreurs['mot_de_passe']) ? 'est-errone' : '' ?>"
                            placeholder="<?= $modeEdition ? 'Laisser vide pour conserver' : 'Min. 8 caractères' ?>"
                            <?= $modeEdition ? '' : 'required' ?>>
                    </div>
                </div>
                <?php if (isset($erreurs['mot_de_passe'])): ?>
                    <p class="msg-erreur"><?= htmlspecialchars($erreurs['mot_de_passe']) ?></p>
                <?php endif; ?>

                <button type="submit" class="btn btn-fort w-full">
                    <?= $modeEdition ? 'Enregistrer les modifications' : 'Créer l’utilisateur' ?>
                </button>
            </form>
        </section>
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
