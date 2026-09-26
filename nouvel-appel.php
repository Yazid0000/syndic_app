<?php
require_once __DIR__ . '/includes/auth.php';
exigerRole(['ADMIN', 'SYNDIC']);
$pageTitle = 'Générer un appel de fonds';
require_once __DIR__ . '/config/database.php';

$errors = [];
$titre = '';
$montant_total = '';
$immeuble_id = '';
$date_emission = date('Y-m-d');
$date_echeance = date('Y-m-d', strtotime('+30 days'));
$description = '';
$immeublesList = [];

$prefiltre = isset($_GET['immeuble_id']) && ctype_digit($_GET['immeuble_id']) ? (int)$_GET['immeuble_id'] : null;
if ($prefiltre && empty($immeuble_id)) {
    $immeuble_id = $prefiltre;
}

$formAction = 'nouvel-appel.php' . ($prefiltre ? '?immeuble_id=' . $prefiltre : '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titre = trim($_POST['titre'] ?? '');
    $montant_total_raw = trim($_POST['montant_total'] ?? '');
    $immeuble_id_raw = trim($_POST['immeuble_id'] ?? '');
    $date_emission = trim($_POST['date_emission'] ?? '');
    $date_echeance = trim($_POST['date_echeance'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if ($titre === '') {
        $errors['titre'] = "Le titre de l'appel de fonds est obligatoire.";
    } elseif (mb_strlen($titre) > 150) {
        $errors['titre'] = "Le titre ne doit pas dépasser 150 caractères.";
    }

    if ($montant_total_raw === '') {
        $errors['montant_total'] = "Le budget total à répartir est obligatoire.";
    } else {
        $cleanTotal = str_replace(',', '.', $montant_total_raw);
        if (!is_numeric($cleanTotal) || (float)$cleanTotal <= 0) {
            $errors['montant_total'] = "Veuillez saisir un montant total valide supérieur à 0.";
        } else {
            $montant_total = (float)$cleanTotal;
        }
    }

    if ($immeuble_id_raw === '' || !ctype_digit($immeuble_id_raw) || (int)$immeuble_id_raw <= 0) {
        $errors['immeuble_id'] = "Veuillez sélectionner l'immeuble concerné.";
    } else {
        $immeuble_id = (int)$immeuble_id_raw;
    }

    if ($date_emission === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_emission)) {
        $errors['date_emission'] = "Date d'émission invalide.";
    }

    if ($date_echeance === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_echeance)) {
        $errors['date_echeance'] = "Date d'échéance invalide.";
    } elseif ($date_echeance < $date_emission) {
        $errors['date_echeance'] = "La date d'échéance ne peut pas être antérieure à la date d'émission.";
    }

    if (empty($errors)) {
        try {
            $pdo = getPDO();

            // Lots et tantièmes par copropriétaire pour cet immeuble
            $stmtCoproLots = $pdo->prepare("
                SELECT
                    c.id AS copro_id,
                    c.nom AS copro_nom,
                    c.prenom AS copro_prenom,
                    SUM(l.tantiemes) AS total_tantiemes_copro,
                    GROUP_CONCAT(l.numero SEPARATOR ', ') AS liste_lots
                FROM `lots` l
                INNER JOIN `coproprietaires` c ON l.coproprietaire_id = c.id
                WHERE l.immeuble_id = :imm_id
                GROUP BY c.id
            ");
            $stmtCoproLots->execute([':imm_id' => $immeuble_id]);
            $coprosBeneficiaires = $stmtCoproLots->fetchAll();

            $stmtTotalTantiemes = $pdo->prepare("
                SELECT COALESCE(SUM(tantiemes), 0) FROM `lots` WHERE `immeuble_id` = :imm_id
            ");
            $stmtTotalTantiemes->execute([':imm_id' => $immeuble_id]);
            $totalTantiemesImmeuble = (int)$stmtTotalTantiemes->fetchColumn();

            if (empty($coprosBeneficiaires) || $totalTantiemesImmeuble <= 0) {
                $errors['general'] = "Cet immeuble ne possède aucun lot attribué avec des tantièmes. Impossible de générer l'appel de fonds.";
            } else {
                $pdo->beginTransaction();

                $stmtInsertAppel = $pdo->prepare("
                    INSERT INTO `appels_fonds` (
                        `coproprietaire_id`, `immeuble_id`, `titre`, `montant`,
                        `montant_global`, `tantiemes_total`, `date_emission`, `date_echeance`,
                        `statut`, `description`
                    ) VALUES (
                        :coproprietaire_id, :immeuble_id, :titre, :montant,
                        :montant_global, :tantiemes_total, :date_emission, :date_echeance,
                        'en_attente', :description
                    )
                ");

                $nbGeneres = 0;
                foreach ($coprosBeneficiaires as $cp) {
                    $tantiemesCopro = (int)$cp['total_tantiemes_copro'];
                    // Calcul au prorata strict des tantièmes
                    $quotePart = round(($montant_total * $tantiemesCopro) / $totalTantiemesImmeuble, 2);

                    $descDetail = "Quote-part pour {$tantiemesCopro}/{$totalTantiemesImmeuble} tantièmes (Lots: {$cp['liste_lots']}).";
                    if ($description !== '') {
                        $descDetail .= " - " . $description;
                    }

                    $stmtInsertAppel->execute([
                        ':coproprietaire_id' => (int)$cp['copro_id'],
                        ':immeuble_id'       => $immeuble_id,
                        ':titre'             => $titre,
                        ':montant'           => $quotePart,
                        ':montant_global'    => $montant_total,
                        ':tantiemes_total'   => $totalTantiemesImmeuble,
                        ':date_emission'     => $date_emission,
                        ':date_echeance'     => $date_echeance,
                        ':description'       => $descDetail
                    ]);
                    $nbGeneres++;
                }

                $pdo->commit();

                $_SESSION['flash_success'] = "Appel de fonds « " . htmlspecialchars($titre) . " » réparti avec succès : {$nbGeneres} avis individuels générés selon les quotes-parts.";
                header('Location: appels-fonds.php?immeuble_id=' . $immeuble_id);
                exit;
            }
        } catch (PDOException $e) {
            if (isset($pdo) && $pdo && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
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
                <a href="appels-fonds.php" class="hover:text-slate-800 transition-all duration-150 ease-out">Appels de fonds</a>
                <span>/</span>
                <span class="text-slate-800 font-medium">Nouveau</span>
            </div>
            <h2 class="text-2xl font-bold tracking-tight text-slate-900">Générer un appel de fonds</h2>
        </div>
        <a href="appels-fonds.php" class="inline-flex items-center gap-2 px-3.5 py-2 text-sm font-medium text-slate-700 bg-white border border-slate-300 rounded-lg hover:bg-slate-50 shadow-sm hover:shadow-md active:scale-[0.97] transition-all duration-150 ease-out">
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
                    <option value="">-- Choisir la copropriété --</option>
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

            <!-- Titre de l'appel -->
            <div>
                <label for="titre" class="block text-sm font-semibold text-slate-700 mb-1.5">
                    Titre de l'appel <span class="text-rose-500">*</span>
                </label>
                <input
                    type="text"
                    name="titre"
                    id="titre"
                    value="<?= htmlspecialchars($titre) ?>"
                    required
                    class="w-full px-3.5 py-2.5 rounded-lg border text-sm text-slate-900 shadow-sm transition-all duration-150 ease-out focus:outline-none focus:ring-2 focus:ring-indigo-500/20 <?= isset($errors['titre']) ? 'border-rose-400 bg-rose-50/30' : 'border-slate-300 hover:border-slate-400 focus:border-indigo-500' ?>"
                    placeholder="Ex: Charges prévisionnelles Q2 2026..."
                >
                <?php if (isset($errors['titre'])): ?>
                    <p class="mt-1.5 text-xs text-rose-600 font-medium"><?= htmlspecialchars($errors['titre']) ?></p>
                <?php endif; ?>
            </div>

            <!-- Budget total global à répartir -->
            <div>
                <label for="montant_total" class="block text-sm font-semibold text-slate-700 mb-1.5">
                    Budget total à répartir (€) <span class="text-rose-500">*</span>
                </label>
                <input
                    type="text"
                    name="montant_total"
                    id="montant_total"
                    value="<?= htmlspecialchars((string)$montant_total) ?>"
                    required
                    class="w-full px-3.5 py-2.5 rounded-lg border text-sm text-slate-900 shadow-sm transition-all duration-150 ease-out focus:outline-none focus:ring-2 focus:ring-indigo-500/20 <?= isset($errors['montant_total']) ? 'border-rose-400 bg-rose-50/30' : 'border-slate-300 hover:border-slate-400 focus:border-indigo-500' ?>"
                    placeholder="Ex: 5000.00"
                >
                <p class="text-xs text-slate-400 mt-1.5">Chaque propriétaire recevra sa facture calculée au prorata de ses tantièmes.</p>
                <?php if (isset($errors['montant_total'])): ?>
                    <p class="mt-1.5 text-xs text-rose-600 font-medium"><?= htmlspecialchars($errors['montant_total']) ?></p>
                <?php endif; ?>
            </div>

            <!-- Dates d'émission et d'échéance -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <div>
                    <label for="date_emission" class="block text-sm font-semibold text-slate-700 mb-1.5">
                        Date d'émission <span class="text-rose-500">*</span>
                    </label>
                    <input
                        type="date"
                        name="date_emission"
                        id="date_emission"
                        value="<?= htmlspecialchars($date_emission) ?>"
                        required
                        class="w-full px-3.5 py-2.5 rounded-lg border text-sm text-slate-900 shadow-sm transition-all duration-150 ease-out focus:outline-none focus:ring-2 focus:ring-indigo-500/20 <?= isset($errors['date_emission']) ? 'border-rose-400 bg-rose-50/30' : 'border-slate-300 hover:border-slate-400 focus:border-indigo-500' ?>"
                    >
                    <?php if (isset($errors['date_emission'])): ?>
                        <p class="mt-1.5 text-xs text-rose-600 font-medium"><?= htmlspecialchars($errors['date_emission']) ?></p>
                    <?php endif; ?>
                </div>
                <div>
                    <label for="date_echeance" class="block text-sm font-semibold text-slate-700 mb-1.5">
                        Date d'échéance <span class="text-rose-500">*</span>
                    </label>
                    <input
                        type="date"
                        name="date_echeance"
                        id="date_echeance"
                        value="<?= htmlspecialchars($date_echeance) ?>"
                        required
                        class="w-full px-3.5 py-2.5 rounded-lg border text-sm text-slate-900 shadow-sm transition-all duration-150 ease-out focus:outline-none focus:ring-2 focus:ring-indigo-500/20 <?= isset($errors['date_echeance']) ? 'border-rose-400 bg-rose-50/30' : 'border-slate-300 hover:border-slate-400 focus:border-indigo-500' ?>"
                    >
                    <?php if (isset($errors['date_echeance'])): ?>
                        <p class="mt-1.5 text-xs text-rose-600 font-medium"><?= htmlspecialchars($errors['date_echeance']) ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Description / Motif -->
            <div>
                <label for="description" class="block text-sm font-semibold text-slate-700 mb-1.5">
                    Description / Motif <span class="text-xs font-normal text-slate-400">(facultatif)</span>
                </label>
                <textarea
                    name="description"
                    id="description"
                    rows="2"
                    placeholder="Détail des postes de dépenses concernés..."
                    class="w-full px-3.5 py-2.5 rounded-lg border text-sm text-slate-900 shadow-sm transition-all duration-150 ease-out focus:outline-none focus:ring-2 focus:ring-indigo-500/20 border-slate-300 hover:border-slate-400 focus:border-indigo-500"
                ><?= htmlspecialchars($description) ?></textarea>
            </div>

            <!-- Actions -->
            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="appels-fonds.php" class="px-4 py-2.5 rounded-lg text-sm font-medium text-slate-700 hover:bg-slate-100 transition-all duration-150 ease-out">
                    Annuler
                </a>
                <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg text-sm font-semibold text-white bg-sky-600 hover:bg-sky-700 shadow-sm hover:shadow-md active:scale-[0.97] transition-all duration-150 ease-out focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                    </svg>
                    Générer et répartir les appels
                </button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>