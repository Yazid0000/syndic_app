<?php
require_once __DIR__ . '/includes/auth.php';
exigerRole(['ADMIN', 'SYNDIC']);
$pageTitle = 'Ajouter un immeuble';
require_once __DIR__ . '/config/database.php';

$errors = [];
$nom = '';
$adresse = '';
$code_postal = '';
$ville = '';
$nombre_etages = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom'] ?? '');
    $adresse = trim($_POST['adresse'] ?? '');
    $code_postal = trim($_POST['code_postal'] ?? '');
    $ville = trim($_POST['ville'] ?? '');
    $nombre_etages_raw = trim($_POST['nombre_etages'] ?? '');

    if ($nom === '') {
        $errors['nom'] = "Le nom de l'immeuble est obligatoire.";
    } elseif (mb_strlen($nom) > 150) {
        $errors['nom'] = "Le nom ne doit pas dépasser 150 caractères.";
    }

    if ($adresse === '') {
        $errors['adresse'] = "L'adresse est obligatoire.";
    } elseif (mb_strlen($adresse) > 255) {
        $errors['adresse'] = "L'adresse ne doit pas dépasser 255 caractères.";
    }

    if ($nombre_etages_raw === '') {
        $errors['nombre_etages'] = "Le nombre d'étages est obligatoire.";
    } elseif (!ctype_digit($nombre_etages_raw) || (int)$nombre_etages_raw < 0) {
        $errors['nombre_etages'] = "Veuillez entrer un nombre d'étages entier positif (ex: 0 pour plain-pied, 3, etc.).";
    } else {
        $nombre_etages = (int)$nombre_etages_raw;
    }

    if ($code_postal !== '' && mb_strlen($code_postal) > 20) {
        $errors['code_postal'] = "Le code postal ne doit pas dépasser 20 caractères.";
    }

    if ($ville !== '' && mb_strlen($ville) > 100) {
        $errors['ville'] = "La ville ne doit pas dépasser 100 caractères.";
    }

    if (empty($errors)) {
        try {
            $pdo = getPDO();
            $stmt = $pdo->prepare("
                INSERT INTO `immeubles` (`nom`, `adresse`, `code_postal`, `ville`, `nombre_etages`, `nombre_lots`)
                VALUES (:nom, :adresse, :code_postal, :ville, :nombre_etages, 0)
            ");
            $stmt->execute([
                ':nom'           => $nom,
                ':adresse'       => $adresse,
                ':code_postal'   => $code_postal !== '' ? $code_postal : '',
                ':ville'         => $ville !== '' ? $ville : '',
                ':nombre_etages' => $nombre_etages
            ]);

            $_SESSION['flash_success'] = "L'immeuble « " . htmlspecialchars($nom) . " » a été enregistré avec succès.";
            header('Location: immeubles.php');
            exit;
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
                <a href="immeubles.php" class="hover:text-slate-800 transition-all duration-150 ease-out">Immeubles</a>
                <span>/</span>
                <span class="text-slate-800 font-medium">Nouveau</span>
            </div>
            <h2 class="text-2xl font-bold tracking-tight text-slate-900">Ajouter un immeuble</h2>
        </div>
        <a href="immeubles.php" class="inline-flex items-center gap-2 px-3.5 py-2 text-sm font-medium text-slate-700 bg-white border border-slate-300 rounded-lg hover:bg-slate-50 shadow-sm hover:shadow-md active:scale-[0.97] transition-all duration-150 ease-out">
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
        <form method="POST" action="ajouter-immeuble.php" class="p-6 md:p-8 space-y-6" novalidate>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <!-- Nom de l'immeuble -->
                <div>
                    <label for="nom" class="block text-sm font-semibold text-slate-700 mb-1.5">
                        Nom de l'immeuble <span class="text-rose-500">*</span>
                    </label>
                    <input
                        type="text"
                        name="nom"
                        id="nom"
                        value="<?= htmlspecialchars($nom) ?>"
                        required
                        class="w-full px-3.5 py-2.5 rounded-lg border text-sm text-slate-900 shadow-sm transition-all duration-150 ease-out focus:outline-none focus:ring-2 focus:ring-indigo-500/20 <?= isset($errors['nom']) ? 'border-rose-400 bg-rose-50/30' : 'border-slate-300 hover:border-slate-400 focus:border-indigo-500' ?>"
                        placeholder="Ex: Résidence Les Mimosas"
                    >
                    <?php if (isset($errors['nom'])): ?>
                        <p class="mt-1.5 text-xs text-rose-600 font-medium"><?= htmlspecialchars($errors['nom']) ?></p>
                    <?php endif; ?>
                </div>

                <!-- Nombre d'étages -->
                <div>
                    <label for="nombre_etages" class="block text-sm font-semibold text-slate-700 mb-1.5">
                        Nombre d'étages <span class="text-rose-500">*</span>
                    </label>
                    <input
                        type="number"
                        name="nombre_etages"
                        id="nombre_etages"
                        value="<?= htmlspecialchars((string)$nombre_etages) ?>"
                        min="0"
                        required
                        class="w-full px-3.5 py-2.5 rounded-lg border text-sm text-slate-900 shadow-sm transition-all duration-150 ease-out focus:outline-none focus:ring-2 focus:ring-indigo-500/20 <?= isset($errors['nombre_etages']) ? 'border-rose-400 bg-rose-50/30' : 'border-slate-300 hover:border-slate-400 focus:border-indigo-500' ?>"
                        placeholder="Ex: 4"
                    >
                    <?php if (isset($errors['nombre_etages'])): ?>
                        <p class="mt-1.5 text-xs text-rose-600 font-medium"><?= htmlspecialchars($errors['nombre_etages']) ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Adresse -->
            <div>
                <label for="adresse" class="block text-sm font-semibold text-slate-700 mb-1.5">
                    Adresse <span class="text-rose-500">*</span>
                </label>
                <input
                    type="text"
                    name="adresse"
                    id="adresse"
                    value="<?= htmlspecialchars($adresse) ?>"
                    required
                    class="w-full px-3.5 py-2.5 rounded-lg border text-sm text-slate-900 shadow-sm transition-all duration-150 ease-out focus:outline-none focus:ring-2 focus:ring-indigo-500/20 <?= isset($errors['adresse']) ? 'border-rose-400 bg-rose-50/30' : 'border-slate-300 hover:border-slate-400 focus:border-indigo-500' ?>"
                    placeholder="Ex: 24 Rue Principale"
                >
                <?php if (isset($errors['adresse'])): ?>
                    <p class="mt-1.5 text-xs text-rose-600 font-medium"><?= htmlspecialchars($errors['adresse']) ?></p>
                <?php endif; ?>
            </div>

            <!-- Code postal & ville -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <div>
                    <label for="code_postal" class="block text-sm font-semibold text-slate-700 mb-1.5">
                        Code postal <span class="text-xs font-normal text-slate-400">(facultatif)</span>
                    </label>
                    <input
                        type="text"
                        name="code_postal"
                        id="code_postal"
                        value="<?= htmlspecialchars($code_postal) ?>"
                        class="w-full px-3.5 py-2.5 rounded-lg border text-sm text-slate-900 shadow-sm transition-all duration-150 ease-out focus:outline-none focus:ring-2 focus:ring-indigo-500/20 <?= isset($errors['code_postal']) ? 'border-rose-400 bg-rose-50/30' : 'border-slate-300 hover:border-slate-400 focus:border-indigo-500' ?>"
                        placeholder="75001"
                    >
                    <?php if (isset($errors['code_postal'])): ?>
                        <p class="mt-1.5 text-xs text-rose-600 font-medium"><?= htmlspecialchars($errors['code_postal']) ?></p>
                    <?php endif; ?>
                </div>
                <div>
                    <label for="ville" class="block text-sm font-semibold text-slate-700 mb-1.5">
                        Ville <span class="text-xs font-normal text-slate-400">(facultatif)</span>
                    </label>
                    <input
                        type="text"
                        name="ville"
                        id="ville"
                        value="<?= htmlspecialchars($ville) ?>"
                        class="w-full px-3.5 py-2.5 rounded-lg border text-sm text-slate-900 shadow-sm transition-all duration-150 ease-out focus:outline-none focus:ring-2 focus:ring-indigo-500/20 <?= isset($errors['ville']) ? 'border-rose-400 bg-rose-50/30' : 'border-slate-300 hover:border-slate-400 focus:border-indigo-500' ?>"
                        placeholder="Paris"
                    >
                    <?php if (isset($errors['ville'])): ?>
                        <p class="mt-1.5 text-xs text-rose-600 font-medium"><?= htmlspecialchars($errors['ville']) ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Actions -->
            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="immeubles.php" class="px-4 py-2.5 rounded-lg text-sm font-medium text-slate-700 hover:bg-slate-100 transition-all duration-150 ease-out">
                    Annuler
                </a>
                <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg text-sm font-semibold text-white bg-sky-600 hover:bg-sky-700 shadow-sm hover:shadow-md active:scale-[0.97] transition-all duration-150 ease-out focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                    </svg>
                    Enregistrer l'immeuble
                </button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
