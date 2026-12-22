<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

if (estConnecte()) {
    rediriger(cheminAccueilParRole(utilisateurConnecte()['role']));
}

$erreurs = [];
$email = '';

$messagesSession = [
    'connexion_requise' => 'Veuillez vous connecter pour accéder à cette page.',
    'acces_refuse'      => "Votre profil ne permet pas d'accéder à cette section.",
];

$info = null;
if (isset($_GET['deconnexion'])) {
    $info = 'Vous avez été déconnecté avec succès.';
} elseif (isset($_GET['erreur'], $messagesSession[$_GET['erreur']])) {
    $info = $messagesSession[$_GET['erreur']];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigerCSRF();

    $email      = trim($_POST['email'] ?? '');
    $motDePasse = (string) ($_POST['mot_de_passe'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreurs['email'] = "Veuillez saisir une adresse email valide.";
    }

    if ($motDePasse === '') {
        $erreurs['mot_de_passe'] = "Le mot de passe est obligatoire.";
    }

    if (empty($erreurs)) {
        try {
            $pdo = getPDO();

            $stmt = $pdo->prepare("
                SELECT `id`, `nom`, `prenom`, `email`, `mot_de_passe`, `role`, `statut`, `coproprietaire_id`
                FROM `utilisateurs`
                WHERE `email` = :email
                LIMIT 1
            ");
            $stmt->execute([':email' => $email]);
            $utilisateur = $stmt->fetch();

            if (!$utilisateur || !password_verify($motDePasse, $utilisateur['mot_de_passe'])) {
                $erreurs['general'] = "Email ou mot de passe incorrect.";
            } elseif ($utilisateur['statut'] !== 'actif') {
                $erreurs['general'] = "Ce compte a été désactivé. Contactez l'administrateur de la copropriété.";
            } else {
                $stmtMaj = $pdo->prepare("UPDATE `utilisateurs` SET `derniere_connexion` = NOW() WHERE `id` = :id");
                $stmtMaj->execute([':id' => $utilisateur['id']]);

                connecterUtilisateur($utilisateur);

                rediriger(cheminAccueilParRole($utilisateur['role']));
            }
        } catch (PDOException $e) {
            error_log('Erreur de connexion utilisateur : ' . $e->getMessage());
            $erreurs['general'] = "Service momentanément indisponible. Vérifiez la configuration de la base de données.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Connexion - Kopilot</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <?php
    require_once __DIR__ . '/includes/tailwind.php';
    require_once __DIR__ . '/includes/motion.php';
    require_once __DIR__ . '/includes/responsive.php';
    require_once __DIR__ . '/includes/palette-papier.php';
    ?>
</head>
<body class="papier min-h-screen bg-slate-100 flex items-center justify-center p-4 text-slate-800 antialiased font-sans">
    <div class="w-full max-w-4xl grid lg:grid-cols-5 bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden animate-page-in">

        <!-- Panneau de présentation : compact sous lg, pour que le formulaire
             reste atteignable sans défilement. -->
        <section class="lg:col-span-2 bg-slate-900 text-slate-400 p-5 sm:p-7 lg:p-8 flex flex-col justify-between gap-5 lg:gap-8">
            <div>
                <div class="flex items-center gap-3 text-white font-semibold text-lg tracking-tight transition-opacity duration-150 hover:opacity-90">
                    <span class="flex items-center justify-center w-9 h-9 rounded-lg bg-sky-600/90 text-sky-200 border border-sky-400/20 shadow-sm ring-1 ring-sky-500/10">
                        <svg class="w-4 h-4 text-sky-100" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 21h18"/>
                            <path d="M5 21V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16"/>
                            <path d="M9 9h1"/>
                            <path d="M9 13h1"/>
                            <path d="M9 17h1"/>
                            <path d="M14 9h1"/>
                            <path d="M14 13h1"/>
                            <path d="M14 17h1"/>
                        </svg>
                    </span>
                    <span class="tracking-tight">Kopilot<span class="text-sky-400 font-bold">.</span></span>
                </div>

                <h2 class="mt-6 lg:mt-8 text-lg lg:text-xl font-semibold text-white leading-snug">
                    La gestion de votre copropriété, centralisée.
                </h2>
                <p class="mt-2 text-sm leading-relaxed">
                    Immeubles, lots, charges, appels de fonds et encaissements : chaque acteur accède à son espace avec les droits qui lui correspondent.
                </p>

                <ul class="mt-6 lg:mt-8 space-y-3 text-sm hidden sm:block">
                    <?php foreach (['Suivi des immeubles et des lots', 'Appels de fonds et dépenses', 'Rapprochement des paiements'] as $atout): ?>
                        <li class="flex items-start gap-2.5">
                            <svg class="w-4 h-4 mt-0.5 flex-shrink-0 text-sky-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                            </svg>
                            <span><?= htmlspecialchars($atout) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <p class="text-xs text-slate-500 hidden sm:block">Exercice fiscal <?= date('Y') ?></p>
        </section>

        <!-- Formulaire de connexion -->
        <section class="lg:col-span-3 p-5 sm:p-7 lg:p-8">
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Connexion</h1>
            <p class="text-sm text-slate-500 mt-1">Accédez à votre espace selon votre profil.</p>

            <?php if ($info): ?>
                <div class="mt-6 flex items-start gap-2.5 rounded-lg border border-sky-200 bg-sky-50 p-3.5 text-sm text-sky-800">
                    <svg class="w-4 h-4 mt-px flex-shrink-0 text-sky-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span><?= htmlspecialchars($info) ?></span>
                </div>
            <?php endif; ?>


            <?php if (isset($erreurs['general'])): ?>
                <div class="mt-6 flex items-start gap-2.5 rounded-lg border border-rose-200 bg-rose-50 p-3.5 text-sm text-rose-800">
                    <svg class="w-4 h-4 mt-px flex-shrink-0 text-rose-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008M10.29 3.86L1.82 18a1.5 1.5 0 001.29 2.25h17.78a1.5 1.5 0 001.29-2.25L13.71 3.86a1.5 1.5 0 00-2.58 0z"/>
                    </svg>
                    <span><?= htmlspecialchars($erreurs['general']) ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" action="login.php" class="mt-6 space-y-5" novalidate>
                <?= champCSRF() ?>
                <div>
                    <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-2">Adresse email</label>
                    <input type="email" name="email" id="email" value="<?= htmlspecialchars($email) ?>" autocomplete="username" autofocus placeholder="prenom.nom@exemple.fr"
                        class="w-full min-h-12 px-3.5 py-3 rounded-lg border text-sm text-slate-900 placeholder-slate-400 transition duration-150 ease-out focus:outline-none focus:ring-2 focus:ring-sky-500/20 <?= isset($erreurs['email']) ? 'border-rose-400 bg-rose-50/30' : 'border-slate-300 hover:border-slate-400 focus:border-sky-500' ?>">
                    <?php if (isset($erreurs['email'])): ?>
                        <p class="mt-1 text-xs text-rose-600 font-medium"><?= htmlspecialchars($erreurs['email']) ?></p>
                    <?php endif; ?>
                </div>

                <div>
                    <label for="mot_de_passe" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-2">Mot de passe</label>
                    <input type="password" name="mot_de_passe" id="mot_de_passe" autocomplete="current-password" placeholder="Mot de passe"
                        class="w-full min-h-12 px-3.5 py-3 rounded-lg border text-sm text-slate-900 placeholder-slate-400 transition duration-150 ease-out focus:outline-none focus:ring-2 focus:ring-sky-500/20 <?= isset($erreurs['mot_de_passe']) ? 'border-rose-400 bg-rose-50/30' : 'border-slate-300 hover:border-slate-400 focus:border-sky-500' ?>">
                    <?php if (isset($erreurs['mot_de_passe'])): ?>
                        <p class="mt-1 text-xs text-rose-600 font-medium"><?= htmlspecialchars($erreurs['mot_de_passe']) ?></p>
                    <?php endif; ?>
                </div>

                <button type="submit" class="w-full min-h-12 inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg text-sm font-semibold text-white bg-sky-600 hover:bg-sky-700 shadow-sm hover:shadow-md active:scale-[0.97] transition duration-150 ease-out focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-sky-500">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4M10 17l5-5-5-5M15 12H3"/>
                    </svg>
                    Se connecter
                </button>
            </form>

            <details class="mt-6 rounded-lg border border-slate-200 bg-slate-50 p-3 text-sm text-slate-600">
                <!-- py-2 -my-2 : 44px de zone tactile sans élargir visuellement le bloc.
                     Pas de passage en flex : cela ferait disparaître le triangle natif. -->
                <summary class="cursor-pointer py-2 -my-2 font-semibold text-slate-700 transition-colors duration-150 hover:text-slate-900">Comptes de démonstration</summary>
                <ul class="mt-2 space-y-1 font-mono text-xs">
                    <li>admin@test.com &middot; ADMIN</li>
                    <li>syndic@test.com &middot; SYNDIC</li>
                    <li>proprio@test.com &middot; PROPRIETAIRE</li>
                </ul>
                <p class="mt-2">Mot de passe commun : <span class="font-mono font-semibold text-slate-800">password123</span></p>
            </details>
        </section>
    </div>
</body>
</html>

