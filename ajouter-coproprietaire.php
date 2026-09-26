<?php
require_once __DIR__ . '/includes/auth.php';
exigerRole(['ADMIN', 'SYNDIC']);
$pageTitle = 'Ajouter un copropriétaire';
require_once __DIR__ . '/config/database.php';

$errors = [];
$nom = '';
$prenom = '';
$email = '';
$telephone = '';
$adresse = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $telephone = trim($_POST['telephone'] ?? '');
    $adresse = trim($_POST['adresse'] ?? '');

    // Validation
    if (empty($nom)) {
        $errors['nom'] = 'Le nom est obligatoire.';
    } elseif (mb_strlen($nom) > 100) {
        $errors['nom'] = 'Le nom ne peut pas dépasser 100 caractères.';
    }

    if (empty($prenom)) {
        $errors['prenom'] = 'Le prénom est obligatoire.';
    } elseif (mb_strlen($prenom) > 100) {
        $errors['prenom'] = 'Le prénom ne peut pas dépasser 100 caractères.';
    }

    if (empty($email)) {
        $errors['email'] = "L'adresse email est obligatoire.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = "Le format de l'adresse email est invalide.";
    } elseif (mb_strlen($email) > 150) {
        $errors['email'] = "L'adresse email ne peut pas dépasser 150 caractères.";
    }

    if (!empty($telephone) && mb_strlen($telephone) > 30) {
        $errors['telephone'] = 'Le téléphone ne peut pas dépasser 30 caractères.';
    }

    if (!empty($adresse) && mb_strlen($adresse) > 255) {
        $errors['adresse'] = "L'adresse ne peut pas dépasser 255 caractères.";
    }

    // Vérification de l'unicité de l'email si aucune erreur préalable
    if (empty($errors)) {
        try {
            $pdo = getPDO();

            $checkStmt = $pdo->prepare('SELECT COUNT(*) FROM `coproprietaires` WHERE `email` = :email');
            $checkStmt->execute([':email' => $email]);
            if ($checkStmt->fetchColumn() > 0) {
                $errors['email'] = 'Cette adresse email est déjà associée à un copropriétaire.';
            } else {
                // Insertion sécurisée par requête préparée PDO
                $insertStmt = $pdo->prepare('
                    INSERT INTO `coproprietaires` (`nom`, `prenom`, `email`, `telephone`, `adresse`)
                    VALUES (:nom, :prenom, :email, :telephone, :adresse)
                ');
                $insertStmt->execute([
                    ':nom'       => $nom,
                    ':prenom'    => $prenom,
                    ':email'     => $email,
                    ':telephone' => $telephone !== '' ? $telephone : null,
                    ':adresse'   => $adresse !== '' ? $adresse : null
                ]);

                $_SESSION['flash_success'] = 'Le copropriétaire ' . htmlspecialchars($prenom . ' ' . $nom) . ' a été ajouté avec succès.';
                header('Location: coproprietaires.php');
                exit;
            }
        } catch (PDOException $e) {
            $errors['general'] = 'Une erreur technique est survenue lors de l\'enregistrement. Veuillez réessayer.';
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-3xl mx-auto space-y-6">
    <!-- En-tête avec bouton retour -->
    <div class="flex items-center justify-between">
        <div>
            <div class="flex items-center gap-2 text-sm text-slate-500 mb-1">
                <a href="coproprietaires.php" class="hover:text-slate-800 transition-all duration-150 ease-out">Copropriétaires</a>
                <span>/</span>
                <span class="text-slate-800 font-medium">Nouveau</span>
            </div>
            <h2 class="text-2xl font-bold tracking-tight text-slate-900">Ajouter un copropriétaire</h2>
        </div>
        <a href="coproprietaires.php" class="inline-flex items-center gap-2 px-3.5 py-2 text-sm font-medium text-slate-700 bg-white border border-slate-300 rounded-lg hover:bg-slate-50 shadow-sm hover:shadow-md active:scale-[0.97] transition-all duration-150 ease-out">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            Retour à la liste
        </a>
    </div>

    <?php if (isset($errors['general'])): ?>
        <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800 flex items-start gap-3">
            <svg class="w-5 h-5 text-rose-500 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
            </svg>
            <span><?= htmlspecialchars($errors['general']) ?></span>
        </div>
    <?php endif; ?>

    <!-- Formulaire -->
    <div class="bg-white rounded-xl border border-slate-100 shadow-sm overflow-hidden transition duration-200 ease-out hover:border-slate-200/80 hover:-translate-y-0.5 hover:shadow-md">
        <form method="POST" action="ajouter-coproprietaire.php" class="p-6 md:p-8 space-y-6" novalidate>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <!-- Nom -->
                <div>
                    <label for="nom" class="block text-sm font-semibold text-slate-700 mb-1.5">
                        Nom <span class="text-rose-500">*</span>
                    </label>
                    <input 
                        type="text" 
                        name="nom" 
                        id="nom" 
                        value="<?= htmlspecialchars($nom) ?>" 
                        required
                        class="w-full px-3.5 py-2.5 rounded-lg border text-sm text-slate-900 shadow-sm transition-all duration-150 ease-out focus:outline-none focus:ring-2 focus:ring-indigo-500/20 <?= isset($errors['nom']) ? 'border-rose-400 bg-rose-50/30' : 'border-slate-300 hover:border-slate-400 focus:border-indigo-500' ?>"
                        placeholder="Ex: Dupont"
                    >
                    <?php if (isset($errors['nom'])): ?>
                        <p class="mt-1.5 text-xs text-rose-600 font-medium"><?= htmlspecialchars($errors['nom']) ?></p>
                    <?php endif; ?>
                </div>

                <!-- Prénom -->
                <div>
                    <label for="prenom" class="block text-sm font-semibold text-slate-700 mb-1.5">
                        Prénom <span class="text-rose-500">*</span>
                    </label>
                    <input 
                        type="text" 
                        name="prenom" 
                        id="prenom" 
                        value="<?= htmlspecialchars($prenom) ?>" 
                        required
                        class="w-full px-3.5 py-2.5 rounded-lg border text-sm text-slate-900 shadow-sm transition-all duration-150 ease-out focus:outline-none focus:ring-2 focus:ring-indigo-500/20 <?= isset($errors['prenom']) ? 'border-rose-400 bg-rose-50/30' : 'border-slate-300 hover:border-slate-400 focus:border-indigo-500' ?>"
                        placeholder="Ex: Jean"
                    >
                    <?php if (isset($errors['prenom'])): ?>
                        <p class="mt-1.5 text-xs text-rose-600 font-medium"><?= htmlspecialchars($errors['prenom']) ?></p>
                    <?php endif; ?>
                </div>

                <!-- Email -->
                <div>
                    <label for="email" class="block text-sm font-semibold text-slate-700 mb-1.5">
                        Adresse email <span class="text-rose-500">*</span>
                    </label>
                    <input 
                        type="email" 
                        name="email" 
                        id="email" 
                        value="<?= htmlspecialchars($email) ?>" 
                        required
                        class="w-full px-3.5 py-2.5 rounded-lg border text-sm text-slate-900 shadow-sm transition-all duration-150 ease-out focus:outline-none focus:ring-2 focus:ring-indigo-500/20 <?= isset($errors['email']) ? 'border-rose-400 bg-rose-50/30' : 'border-slate-300 hover:border-slate-400 focus:border-indigo-500' ?>"
                        placeholder="jean.dupont@email.com"
                    >
                    <?php if (isset($errors['email'])): ?>
                        <p class="mt-1.5 text-xs text-rose-600 font-medium"><?= htmlspecialchars($errors['email']) ?></p>
                    <?php endif; ?>
                </div>

                <!-- Téléphone -->
                <div>
                    <label for="telephone" class="block text-sm font-semibold text-slate-700 mb-1.5">
                        Téléphone
                    </label>
                    <input 
                        type="tel" 
                        name="telephone" 
                        id="telephone" 
                        value="<?= htmlspecialchars($telephone) ?>" 
                        class="w-full px-3.5 py-2.5 rounded-lg border text-sm text-slate-900 shadow-sm transition-all duration-150 ease-out focus:outline-none focus:ring-2 focus:ring-indigo-500/20 <?= isset($errors['telephone']) ? 'border-rose-400 bg-rose-50/30' : 'border-slate-300 hover:border-slate-400 focus:border-indigo-500' ?>"
                        placeholder="06 12 34 56 78"
                    >
                    <?php if (isset($errors['telephone'])): ?>
                        <p class="mt-1.5 text-xs text-rose-600 font-medium"><?= htmlspecialchars($errors['telephone']) ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Adresse -->
            <div>
                <label for="adresse" class="block text-sm font-semibold text-slate-700 mb-1.5">
                    Adresse postale <span class="text-xs font-normal text-slate-400">(facultative)</span>
                </label>
                <input 
                    type="text" 
                    name="adresse" 
                    id="adresse" 
                    value="<?= htmlspecialchars($adresse) ?>" 
                    class="w-full px-3.5 py-2.5 rounded-lg border text-sm text-slate-900 shadow-sm transition-all duration-150 ease-out border-slate-300 hover:border-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 <?= isset($errors['adresse']) ? 'border-rose-400 bg-rose-50/30' : '' ?>"
                    placeholder="12 Avenue des Fleurs, 75016 Paris"
                >
                <?php if (isset($errors['adresse'])): ?>
                    <p class="mt-1.5 text-xs text-rose-600 font-medium"><?= htmlspecialchars($errors['adresse']) ?></p>
                <?php endif; ?>
            </div>

            <!-- Actions -->
            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="coproprietaires.php" class="px-4 py-2.5 rounded-lg text-sm font-medium text-slate-700 hover:bg-slate-100 transition-all duration-150 ease-out">
                    Annuler
                </a>
                <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg text-sm font-semibold text-white bg-sky-600 hover:bg-sky-700 shadow-sm hover:shadow-md active:scale-[0.97] transition-all duration-150 ease-out focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                    </svg>
                    Enregistrer le copropriétaire
                </button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
