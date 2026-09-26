<?php
require_once __DIR__ . '/includes/auth.php';
exigerRole(['ADMIN', 'SYNDIC']);
$pageTitle = 'Ajouter une dépense';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/categories.php';

$errors = [];
$titre = '';
$montant = '';
$date_depense = date('Y-m-d');
$immeuble_id = '';
$categorie = 'maintenance';
$description = '';
$immeublesList = [];

$from = (($_GET['from'] ?? '') === 'depenses') ? 'depenses' : 'charges';
$filterImmeuble = isset($_GET['immeuble_id']) && ctype_digit($_GET['immeuble_id']) ? (int)$_GET['immeuble_id'] : null;

if ($filterImmeuble && empty($immeuble_id)) {
    $immeuble_id = $filterImmeuble;
}

$formAction = 'ajouter-depense.php';
if ($from === 'depenses') {
    $formAction .= '?from=depenses';
}
if ($filterImmeuble) {
    $formAction .= ($from === 'depenses' ? '&' : '?') . 'immeuble_id=' . $filterImmeuble;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titre = trim($_POST['titre'] ?? '');
    $montant_raw = trim($_POST['montant'] ?? '');
    $date_depense = trim($_POST['date_depense'] ?? '');
    $immeuble_id_raw = trim($_POST['immeuble_id'] ?? '');
    $categorie = trim($_POST['categorie'] ?? 'maintenance');
    $description = trim($_POST['description'] ?? '');

    if ($titre === '') {
        $errors['titre'] = "Le libellé de la dépense est obligatoire.";
    } elseif (mb_strlen($titre) > 150) {
        $errors['titre'] = "Le libellé ne doit pas dépasser 150 caractères.";
    }

    if ($montant_raw === '') {
        $errors['montant'] = "Le montant de la dépense est obligatoire.";
    } else {
        $cleanMontant = str_replace(',', '.', $montant_raw);
        if (!is_numeric($cleanMontant) || (float)$cleanMontant <= 0) {
            $errors['montant'] = "Veuillez saisir un montant numérique valide supérieur à 0.";
        } else {
            $montant = (float)$cleanMontant;
        }
    }

    if ($date_depense === '') {
        $errors['date_depense'] = "La date de la dépense est obligatoire.";
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_depense)) {
        $errors['date_depense'] = "Format de date invalide (AAAA-MM-JJ attendu).";
    }

    if ($immeuble_id_raw === '' || !ctype_digit($immeuble_id_raw) || (int)$immeuble_id_raw <= 0) {
        $errors['immeuble_id'] = "Veuillez sélectionner un immeuble concerné.";
    } else {
        $immeuble_id = (int)$immeuble_id_raw;
    }

    if (!array_key_exists($categorie, $categoriesList)) {
        $errors['categorie'] = "Catégorie de charge invalide.";
    }

    if (empty($errors)) {
        try {
            $pdo = getPDO();
            $stmt = $pdo->prepare("
                INSERT INTO `depenses` (`immeuble_id`, `titre`, `categorie`, `montant`, `date_depense`, `description`)
                VALUES (:immeuble_id, :titre, :categorie, :montant, :date_depense, :description)
            ");
            $stmt->execute([
                ':immeuble_id'  => $immeuble_id,
                ':titre'        => $titre,
                ':categorie'    => $categorie,
                ':montant'      => $montant,
                ':date_depense' => $date_depense,
                ':description'  => $description !== '' ? $description : null
            ]);

            $_SESSION['flash_success'] = "La dépense « " . htmlspecialchars($titre) . " » de " . number_format($montant, 2, ',', ' ') . " € a été enregistrée avec succès.";
            $redirectUrl = ($from === 'depenses' ? 'depenses.php' : 'charges.php') . ($filterImmeuble ? '?immeuble_id=' . $filterImmeuble : '');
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
} catch (PDOException $e) {
    $errors['general'] = 'Impossible de charger la liste des immeubles. Veuillez réessayer.';
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-3xl mx-auto space-y-6">
    <!-- En-tête avec bouton retour -->
    <div class="flex items-center justify-between">
        <div>
            <div class="flex items-center gap-2 text-sm text-slate-500 mb-1">
                <a href="<?= $from === 'depenses' ? 'depenses.php' : 'charges.php' ?>" class="hover:text-slate-800 transition-all duration-150 ease-out">Charges & Dépenses</a>
                <span>/</span>
                <span class="text-slate-800 font-medium">Nouveau</span>
            </div>
            <h2 class="text-2xl font-bold tracking-tight text-slate-900">Ajouter une dépense</h2>
        </div>
        <a href="<?= $from === 'depenses' ? 'depenses.php' : 'charges.php' ?>" class="inline-flex items-center gap-2 px-3.5 py-2 text-sm font-medium text-slate-700 bg-white border border-slate-300 rounded-lg hover:bg-slate-50 shadow-sm hover:shadow-md active:scale-[0.97] transition-all duration-150 ease-out">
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
            <!-- Immeuble concerné -->
            <div>
                <label for="immeuble_id" class="block text-sm font-semibold text-slate-700 mb-1.5">
                    Immeuble concerné <span class="text-rose-500">*</span>
                </label>
                <select
                    name="immeuble_id"
                    id="immeuble_id"
                    required
                    class="w-full px-3.5 py-2.5 rounded-lg border text-sm text-slate-900 bg-white shadow-sm transition-all duration-150 ease-out focus:outline-none focus:ring-2 focus:ring-indigo-500/20 <?= isset($errors['immeuble_id']) ? 'border-rose-400 bg-rose-50/30' : 'border-slate-300 hover:border-slate-400 focus:border-indigo-500' ?>"
                >
                    <option value="">-- Sélectionner l'immeuble --</option>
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

            <!-- Libellé & catégorie -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <div>
                    <label for="titre" class="block text-sm font-semibold text-slate-700 mb-1.5">
                        Libellé de la dépense <span class="text-rose-500">*</span>
                    </label>
                    <input
                        type="text"
                        name="titre"
                        id="titre"
                        value="<?= htmlspecialchars($titre) ?>"
                        required
                        class="w-full px-3.5 py-2.5 rounded-lg border text-sm text-slate-900 shadow-sm transition-all duration-150 ease-out focus:outline-none focus:ring-2 focus:ring-indigo-500/20 <?= isset($errors['titre']) ? 'border-rose-400 bg-rose-50/30' : 'border-slate-300 hover:border-slate-400 focus:border-indigo-500' ?>"
                        placeholder="Ex: Électricité communs, Nettoyage..."
                    >
                    <?php if (isset($errors['titre'])): ?>
                        <p class="mt-1.5 text-xs text-rose-600 font-medium"><?= htmlspecialchars($errors['titre']) ?></p>
                    <?php endif; ?>
                </div>

                <div>
                    <label for="categorie" class="block text-sm font-semibold text-slate-700 mb-1.5">
                        Catégorie <span class="text-rose-500">*</span>
                    </label>
                    <select
                        name="categorie"
                        id="categorie"
                        class="w-full px-3.5 py-2.5 rounded-lg border text-sm text-slate-900 bg-white shadow-sm transition-all duration-150 ease-out focus:outline-none focus:ring-2 focus:ring-indigo-500/20 <?= isset($errors['categorie']) ? 'border-rose-400 bg-rose-50/30' : 'border-slate-300 hover:border-slate-400 focus:border-indigo-500' ?>"
                    >
                        <?php foreach ($categoriesList as $catKey => $catData): ?>
                            <option value="<?= htmlspecialchars($catKey) ?>" <?= $categorie === $catKey ? 'selected' : '' ?>>
                                <?= htmlspecialchars($catData['label']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['categorie'])): ?>
                        <p class="mt-1.5 text-xs text-rose-600 font-medium"><?= htmlspecialchars($errors['categorie']) ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Montant & date -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <div>
                    <label for="montant" class="block text-sm font-semibold text-slate-700 mb-1.5">
                        Montant (€) <span class="text-rose-500">*</span>
                    </label>
                    <input
                        type="text"
                        name="montant"
                        id="montant"
                        value="<?= htmlspecialchars((string)$montant) ?>"
                        required
                        class="w-full px-3.5 py-2.5 rounded-lg border text-sm text-slate-900 shadow-sm transition-all duration-150 ease-out focus:outline-none focus:ring-2 focus:ring-indigo-500/20 <?= isset($errors['montant']) ? 'border-rose-400 bg-rose-50/30' : 'border-slate-300 hover:border-slate-400 focus:border-indigo-500' ?>"
                        placeholder="Ex: 350.00"
                    >
                    <?php if (isset($errors['montant'])): ?>
                        <p class="mt-1.5 text-xs text-rose-600 font-medium"><?= htmlspecialchars($errors['montant']) ?></p>
                    <?php endif; ?>
                </div>

                <div>
                    <label for="date_depense" class="block text-sm font-semibold text-slate-700 mb-1.5">
                        Date <span class="text-rose-500">*</span>
                    </label>
                    <input
                        type="date"
                        name="date_depense"
                        id="date_depense"
                        value="<?= htmlspecialchars($date_depense) ?>"
                        required
                        class="w-full px-3.5 py-2.5 rounded-lg border text-sm text-slate-900 shadow-sm transition-all duration-150 ease-out focus:outline-none focus:ring-2 focus:ring-indigo-500/20 <?= isset($errors['date_depense']) ? 'border-rose-400 bg-rose-50/30' : 'border-slate-300 hover:border-slate-400 focus:border-indigo-500' ?>"
                    >
                    <?php if (isset($errors['date_depense'])): ?>
                        <p class="mt-1.5 text-xs text-rose-600 font-medium"><?= htmlspecialchars($errors['date_depense']) ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Description -->
            <div>
                <label for="description" class="block text-sm font-semibold text-slate-700 mb-1.5">
                    Description / Détails <span class="text-xs font-normal text-slate-400">(facultatif)</span>
                </label>
                <textarea
                    name="description"
                    id="description"
                    rows="2"
                    placeholder="Numéro de facture, prestataire, période concernée..."
                    class="w-full px-3.5 py-2.5 rounded-lg border text-sm text-slate-900 shadow-sm transition-all duration-150 ease-out focus:outline-none focus:ring-2 focus:ring-indigo-500/20 border-slate-300 hover:border-slate-400 focus:border-indigo-500"
                ><?= htmlspecialchars($description) ?></textarea>
            </div>

            <!-- Actions -->
            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="<?= $from === 'depenses' ? 'depenses.php' : 'charges.php' ?>" class="px-4 py-2.5 rounded-lg text-sm font-medium text-slate-700 hover:bg-slate-100 transition-all duration-150 ease-out">
                    Annuler
                </a>
                <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg text-sm font-semibold text-white bg-sky-600 hover:bg-sky-700 shadow-sm hover:shadow-md active:scale-[0.97] transition-all duration-150 ease-out focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                    </svg>
                    Enregistrer la dépense
                </button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
