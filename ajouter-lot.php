<?php
require_once __DIR__ . '/includes/auth.php';
exigerRole(['ADMIN', 'SYNDIC']);
$pageTitle = 'Ajouter un lot';
require_once __DIR__ . '/config/database.php';

$errors = [];
$numero = '';
$type = 'appartement';
$tantiemes = '';
$immeuble_id = '';
$coproprietaire_id = '';
$etage = '';
$superficie = '';
$immeublesList = [];
$coproprietairesList = [];

$filterImmeuble = isset($_GET['immeuble_id']) && ctype_digit($_GET['immeuble_id']) ? (int)$_GET['immeuble_id'] : null;

if ($filterImmeuble && empty($immeuble_id)) {
    $immeuble_id = $filterImmeuble;
}

$formAction = 'ajouter-lot.php';
if ($filterImmeuble) {
    $formAction .= '?immeuble_id=' . $filterImmeuble;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $numero = trim($_POST['numero'] ?? '');
    $type = trim($_POST['type'] ?? 'appartement');
    $tantiemes_raw = trim($_POST['tantiemes'] ?? '');
    $immeuble_id_raw = trim($_POST['immeuble_id'] ?? '');
    $coproprietaire_id_raw = trim($_POST['coproprietaire_id'] ?? '');
    $etage_raw = trim($_POST['etage'] ?? '');
    $superficie_raw = trim($_POST['superficie'] ?? '');

    $allowedTypes = ['appartement', 'parking', 'cave', 'local_commercial', 'autre'];

    if ($numero === '') {
        $errors['numero'] = 'Le numéro de lot est obligatoire.';
    } elseif (mb_strlen($numero) > 50) {
        $errors['numero'] = 'Le numéro ne doit pas dépasser 50 caractères.';
    }

    if (!in_array($type, $allowedTypes, true)) {
        $errors['type'] = 'Type de lot invalide.';
    }

    if ($tantiemes_raw === '') {
        $errors['tantiemes'] = 'Les tantièmes (millièmes) sont obligatoires.';
    } elseif (!ctype_digit($tantiemes_raw) || (int)$tantiemes_raw < 0) {
        $errors['tantiemes'] = 'Veuillez saisir un nombre entier de tantièmes positif.';
    } else {
        $tantiemes = (int)$tantiemes_raw;
    }

    if ($immeuble_id_raw === '' || !ctype_digit($immeuble_id_raw) || (int)$immeuble_id_raw <= 0) {
        $errors['immeuble_id'] = 'Veuillez sélectionner un immeuble valide.';
    } else {
        $immeuble_id = (int)$immeuble_id_raw;
    }

    if ($coproprietaire_id_raw !== '') {
        if (!ctype_digit($coproprietaire_id_raw) || (int)$coproprietaire_id_raw <= 0) {
            $errors['coproprietaire_id'] = 'Copropriétaire sélectionné invalide.';
        } else {
            $coproprietaire_id = (int)$coproprietaire_id_raw;
        }
    } else {
        $coproprietaire_id = null;
    }

    $etage = null;
    if ($etage_raw !== '') {
        if (!is_numeric($etage_raw)) {
            $errors['etage'] = "L'étage doit être un nombre entier.";
        } else {
            $etage = (int)$etage_raw;
        }
    }

    $superficie = null;
    if ($superficie_raw !== '') {
        $cleanSup = str_replace(',', '.', $superficie_raw);
        if (!is_numeric($cleanSup) || (float)$cleanSup < 0) {
            $errors['superficie'] = 'La superficie doit être un nombre positif.';
        } else {
            $superficie = (float)$cleanSup;
        }
    }

    if (empty($errors)) {
        try {
            $pdo = getPDO();
            $stmt = $pdo->prepare("
                INSERT INTO `lots` (`immeuble_id`, `coproprietaire_id`, `numero`, `type`, `etage`, `tantiemes`, `superficie`)
                VALUES (:immeuble_id, :coproprietaire_id, :numero, :type, :etage, :tantiemes, :superficie)
            ");
            $stmt->execute([
                ':immeuble_id'       => $immeuble_id,
                ':coproprietaire_id' => $coproprietaire_id,
                ':numero'            => $numero,
                ':type'              => $type,
                ':etage'             => $etage,
                ':tantiemes'         => $tantiemes,
                ':superficie'        => $superficie
            ]);

            $_SESSION['flash_success'] = 'Le lot « ' . htmlspecialchars($numero) . ' » a été enregistré et attribué avec succès.';
            $redirectUrl = 'lots.php' . ($filterImmeuble ? '?immeuble_id=' . $filterImmeuble : '');
            header('Location: ' . $redirectUrl);
            exit;
        } catch (PDOException $e) {
            $errors['general'] = 'Une erreur technique est survenue lors de l\'enregistrement. Veuillez réessayer.';
        }
    }
}

try {
    $pdo = getPDO();

    $stmtImm = $pdo->prepare("SELECT `id`, `nom`, `ville` FROM `immeubles` ORDER BY `nom` ASC");
    $stmtImm->execute();
    $immeublesList = $stmtImm->fetchAll();

    $stmtCopro = $pdo->prepare("SELECT `id`, `nom`, `prenom` FROM `coproprietaires` ORDER BY `nom` ASC, `prenom` ASC");
    $stmtCopro->execute();
    $coproprietairesList = $stmtCopro->fetchAll();
} catch (PDOException $e) {
    $errors['general'] = 'Impossible de charger les listes déroulantes. Veuillez réessayer.';
}

$backUrl = 'lots.php' . ($filterImmeuble ? '?immeuble_id=' . $filterImmeuble : '');

require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-3xl mx-auto space-y-6">
    <!-- En-tête avec bouton retour -->
    <div class="flex items-center justify-between">
        <div>
            <div class="flex items-center gap-2 text-sm text-slate-500 mb-1">
                <a href="lots.php" class="hover:text-slate-800 transition-all duration-150 ease-out">Lots & Copropriétés</a>
                <span>/</span>
                <span class="text-slate-800 font-medium">Nouveau</span>
            </div>
            <h2 class="text-2xl font-bold tracking-tight text-slate-900">Ajouter un lot</h2>
        </div>
        <a href="<?= $backUrl ?>" class="inline-flex items-center gap-2 px-3.5 py-2 text-sm font-medium text-slate-700 bg-white border border-slate-300 rounded-lg hover:bg-slate-50 shadow-sm hover:shadow-md active:scale-[0.97] transition-all duration-150 ease-out">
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
        <form method="POST" action="<?= $formAction ?>" class="p-6 md:p-8 space-y-6" novalidate>
            <!-- Immeuble rattaché -->
            <div>
                <label for="immeuble_id" class="block text-sm font-semibold text-slate-700 mb-1.5">
                    Immeuble <span class="text-rose-500">*</span>
                </label>
                <select
                    name="immeuble_id"
                    id="immeuble_id"
                    required
                    class="w-full px-3.5 py-2.5 rounded-lg border text-sm text-slate-900 bg-white shadow-sm transition-all duration-150 ease-out focus:outline-none focus:ring-2 focus:ring-indigo-500/20 <?= isset($errors['immeuble_id']) ? 'border-rose-400 bg-rose-50/30' : 'border-slate-300 hover:border-slate-400 focus:border-indigo-500' ?>"
                >
                    <option value="">-- Choisir un immeuble --</option>
                    <?php foreach ($immeublesList as $imm): ?>
                        <option value="<?= (int)$imm['id'] ?>" <?= (int)$immeuble_id === (int)$imm['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($imm['nom']) ?> (<?= htmlspecialchars($imm['ville']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['immeuble_id'])): ?>
                    <p class="mt-1.5 text-xs text-rose-600 font-medium"><?= htmlspecialchars($errors['immeuble_id']) ?></p>
                <?php endif; ?>
            </div>

            <!-- Numéro & type -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <div>
                    <label for="numero" class="block text-sm font-semibold text-slate-700 mb-1.5">
                        Numéro de lot <span class="text-rose-500">*</span>
                    </label>
                    <input
                        type="text"
                        name="numero"
                        id="numero"
                        value="<?= htmlspecialchars($numero) ?>"
                        placeholder="Ex: Lot 104, Garage B12..."
                        required
                        class="w-full px-3.5 py-2.5 rounded-lg border text-sm text-slate-900 shadow-sm transition-all duration-150 ease-out focus:outline-none focus:ring-2 focus:ring-indigo-500/20 <?= isset($errors['numero']) ? 'border-rose-400 bg-rose-50/30' : 'border-slate-300 hover:border-slate-400 focus:border-indigo-500' ?>"
                    >
                    <?php if (isset($errors['numero'])): ?>
                        <p class="mt-1.5 text-xs text-rose-600 font-medium"><?= htmlspecialchars($errors['numero']) ?></p>
                    <?php endif; ?>
                </div>

                <div>
                    <label for="type" class="block text-sm font-semibold text-slate-700 mb-1.5">
                        Type de lot <span class="text-rose-500">*</span>
                    </label>
                    <select
                        name="type"
                        id="type"
                        class="w-full px-3.5 py-2.5 rounded-lg border text-sm text-slate-900 bg-white shadow-sm transition-all duration-150 ease-out focus:outline-none focus:ring-2 focus:ring-indigo-500/20 <?= isset($errors['type']) ? 'border-rose-400 bg-rose-50/30' : 'border-slate-300 hover:border-slate-400 focus:border-indigo-500' ?>"
                    >
                        <option value="appartement" <?= $type === 'appartement' ? 'selected' : '' ?>>Appartement</option>
                        <option value="parking" <?= $type === 'parking' ? 'selected' : '' ?>>Parking / Box</option>
                        <option value="cave" <?= $type === 'cave' ? 'selected' : '' ?>>Cave</option>
                        <option value="local_commercial" <?= $type === 'local_commercial' ? 'selected' : '' ?>>Local commercial</option>
                        <option value="autre" <?= $type === 'autre' ? 'selected' : '' ?>>Autre</option>
                    </select>
                    <?php if (isset($errors['type'])): ?>
                        <p class="mt-1.5 text-xs text-rose-600 font-medium"><?= htmlspecialchars($errors['type']) ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Tantièmes -->
            <div>
                <label for="tantiemes" class="block text-sm font-semibold text-slate-700 mb-1.5">
                    Tantièmes (millièmes) <span class="text-rose-500">*</span>
                </label>
                <input
                    type="number"
                    name="tantiemes"
                    id="tantiemes"
                    value="<?= htmlspecialchars((string)$tantiemes) ?>"
                    min="0"
                    placeholder="Ex: 85 (sur 1000)"
                    required
                    class="w-full px-3.5 py-2.5 rounded-lg border text-sm text-slate-900 shadow-sm transition-all duration-150 ease-out focus:outline-none focus:ring-2 focus:ring-indigo-500/20 <?= isset($errors['tantiemes']) ? 'border-rose-400 bg-rose-50/30' : 'border-slate-300 hover:border-slate-400 focus:border-indigo-500' ?>"
                >
                <?php if (isset($errors['tantiemes'])): ?>
                    <p class="mt-1.5 text-xs text-rose-600 font-medium"><?= htmlspecialchars($errors['tantiemes']) ?></p>
                <?php endif; ?>
            </div>

            <!-- Copropriétaire -->
            <div>
                <label for="coproprietaire_id" class="block text-sm font-semibold text-slate-700 mb-1.5">
                    Copropriétaire <span class="text-xs font-normal text-slate-400">(facultatif)</span>
                </label>
                <select
                    name="coproprietaire_id"
                    id="coproprietaire_id"
                    class="w-full px-3.5 py-2.5 rounded-lg border text-sm text-slate-900 bg-white shadow-sm transition-all duration-150 ease-out focus:outline-none focus:ring-2 focus:ring-indigo-500/20 <?= isset($errors['coproprietaire_id']) ? 'border-rose-400 bg-rose-50/30' : 'border-slate-300 hover:border-slate-400 focus:border-indigo-500' ?>"
                >
                    <option value="">-- Non attribué (facultatif) --</option>
                    <?php foreach ($coproprietairesList as $cp): ?>
                        <option value="<?= (int)$cp['id'] ?>" <?= (int)$coproprietaire_id === (int)$cp['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cp['nom'] . ' ' . $cp['prenom']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['coproprietaire_id'])): ?>
                    <p class="mt-1.5 text-xs text-rose-600 font-medium"><?= htmlspecialchars($errors['coproprietaire_id']) ?></p>
                <?php endif; ?>
            </div>

            <!-- Étage & superficie -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <div>
                    <label for="etage" class="block text-sm font-semibold text-slate-700 mb-1.5">
                        Étage <span class="text-xs font-normal text-slate-400">(facultatif)</span>
                    </label>
                    <input
                        type="number"
                        name="etage"
                        id="etage"
                        value="<?= htmlspecialchars((string)$etage) ?>"
                        placeholder="Ex: 2"
                        class="w-full px-3.5 py-2.5 rounded-lg border text-sm text-slate-900 shadow-sm transition-all duration-150 ease-out focus:outline-none focus:ring-2 focus:ring-indigo-500/20 <?= isset($errors['etage']) ? 'border-rose-400 bg-rose-50/30' : 'border-slate-300 hover:border-slate-400 focus:border-indigo-500' ?>"
                    >
                    <?php if (isset($errors['etage'])): ?>
                        <p class="mt-1.5 text-xs text-rose-600 font-medium"><?= htmlspecialchars($errors['etage']) ?></p>
                    <?php endif; ?>
                </div>

                <div>
                    <label for="superficie" class="block text-sm font-semibold text-slate-700 mb-1.5">
                        Superficie (m²) <span class="text-xs font-normal text-slate-400">(facultatif)</span>
                    </label>
                    <input
                        type="text"
                        name="superficie"
                        id="superficie"
                        value="<?= htmlspecialchars((string)$superficie) ?>"
                        placeholder="Ex: 68.5"
                        class="w-full px-3.5 py-2.5 rounded-lg border text-sm text-slate-900 shadow-sm transition-all duration-150 ease-out focus:outline-none focus:ring-2 focus:ring-indigo-500/20 <?= isset($errors['superficie']) ? 'border-rose-400 bg-rose-50/30' : 'border-slate-300 hover:border-slate-400 focus:border-indigo-500' ?>"
                    >
                    <?php if (isset($errors['superficie'])): ?>
                        <p class="mt-1.5 text-xs text-rose-600 font-medium"><?= htmlspecialchars($errors['superficie']) ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Actions -->
            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="<?= $backUrl ?>" class="px-4 py-2.5 rounded-lg text-sm font-medium text-slate-700 hover:bg-slate-100 transition-all duration-150 ease-out">
                    Annuler
                </a>
                <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg text-sm font-semibold text-white bg-sky-600 hover:bg-sky-700 shadow-sm hover:shadow-md active:scale-[0.97] transition-all duration-150 ease-out focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                    </svg>
                    Enregistrer le lot
                </button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

