<?php
require_once __DIR__ . '/includes/auth.php';
exigerRole(['ADMIN', 'SYNDIC']);
$pageTitle = 'Enregistrer un paiement';
require_once __DIR__ . '/config/database.php';

$errors = [];
$coproprietaire_id = '';
$appel_fonds_id = '';
$montant = '';
$date_paiement = date('Y-m-d');
$mode_paiement = 'virement';
$reference = '';
$remarques = '';
$coproprietairesList = [];
$appelsFondsList = [];

$modesList = [
    'virement'    => 'Virement bancaire',
    'cheque'      => 'Chèque',
    'especes'     => 'Espèces',
    'prelevement' => 'Prélèvement auto',
    'autre'       => 'Autre mode'
];

$filterCopro = isset($_GET['coproprietaire_id']) && ctype_digit($_GET['coproprietaire_id']) ? (int)$_GET['coproprietaire_id'] : null;

if ($filterCopro && empty($coproprietaire_id)) {
    $coproprietaire_id = $filterCopro;
}

$formAction = 'ajouter-paiement.php';
if ($filterCopro) {
    $formAction .= '?coproprietaire_id=' . $filterCopro;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $coproprietaire_id_raw = trim($_POST['coproprietaire_id'] ?? '');
    $appel_fonds_id_raw = trim($_POST['appel_fonds_id'] ?? '');
    $montant_raw = trim($_POST['montant'] ?? '');
    $date_paiement = trim($_POST['date_paiement'] ?? '');
    $mode_paiement = trim($_POST['mode_paiement'] ?? 'virement');
    $reference = trim($_POST['reference'] ?? '');
    $remarques = trim($_POST['remarques'] ?? '');

    if ($coproprietaire_id_raw === '' || !ctype_digit($coproprietaire_id_raw) || (int)$coproprietaire_id_raw <= 0) {
        $errors['coproprietaire_id'] = 'Veuillez sélectionner le copropriétaire concerné.';
    } else {
        $coproprietaire_id = (int)$coproprietaire_id_raw;
    }

    $appel_fonds_id = null;
    if ($appel_fonds_id_raw !== '') {
        if (!ctype_digit($appel_fonds_id_raw) || (int)$appel_fonds_id_raw <= 0) {
            $errors['appel_fonds_id'] = 'Appel de fonds sélectionné invalide.';
        } else {
            $appel_fonds_id = (int)$appel_fonds_id_raw;
        }
    }

    if ($montant_raw === '') {
        $errors['montant'] = 'Le montant versé est obligatoire.';
    } else {
        $cleanMontant = str_replace(',', '.', $montant_raw);
        if (!is_numeric($cleanMontant) || (float)$cleanMontant <= 0) {
            $errors['montant'] = 'Veuillez saisir un montant numérique valide supérieur à 0.';
        } else {
            $montant = (float)$cleanMontant;
        }
    }

    if ($date_paiement === '') {
        $errors['date_paiement'] = 'La date du règlement est obligatoire.';
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_paiement)) {
        $errors['date_paiement'] = 'Format de date invalide (AAAA-MM-JJ attendu).';
    }

    if (!array_key_exists($mode_paiement, $modesList)) {
        $errors['mode_paiement'] = 'Mode de paiement invalide.';
    }

    if ($reference !== '' && mb_strlen($reference) > 100) {
        $errors['reference'] = 'La référence ne peut pas dépasser 100 caractères.';
    }

    if (empty($errors)) {
        try {
            $pdo = getPDO();
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                INSERT INTO `paiements` (`coproprietaire_id`, `appel_fonds_id`, `montant`, `date_paiement`, `mode_paiement`, `reference`, `remarques`)
                VALUES (:coproprietaire_id, :appel_fonds_id, :montant, :date_paiement, :mode_paiement, :reference, :remarques)
            ");
            $stmt->execute([
                ':coproprietaire_id' => $coproprietaire_id,
                ':appel_fonds_id'    => $appel_fonds_id,
                ':montant'           => $montant,
                ':date_paiement'     => $date_paiement,
                ':mode_paiement'     => $mode_paiement,
                ':reference'         => $reference !== '' ? $reference : null,
                ':remarques'         => $remarques !== '' ? $remarques : null
            ]);

            // Appel de fonds lié : mise à jour du statut si total réglé
            if ($appel_fonds_id !== null) {
                $stmtCheck = $pdo->prepare("SELECT `montant` FROM `appels_fonds` WHERE `id` = :id");
                $stmtCheck->execute([':id' => $appel_fonds_id]);
                $montantDu = (float)$stmtCheck->fetchColumn();

                $stmtTotalPaye = $pdo->prepare("SELECT COALESCE(SUM(`montant`), 0) FROM `paiements` WHERE `appel_fonds_id` = :id");
                $stmtTotalPaye->execute([':id' => $appel_fonds_id]);
                $totalRegle = (float)$stmtTotalPaye->fetchColumn();

                if ($totalRegle >= $montantDu) {
                    $stmtUpdateStatut = $pdo->prepare("UPDATE `appels_fonds` SET `statut` = 'paye' WHERE `id` = :id");
                    $stmtUpdateStatut->execute([':id' => $appel_fonds_id]);
                }
            }

            $pdo->commit();

            $_SESSION['flash_success'] = 'Le paiement de ' . number_format($montant, 2, ',', ' ') . ' € a été enregistré avec succès.';
            $redirectUrl = 'paiements.php' . ($filterCopro ? '?coproprietaire_id=' . $filterCopro : '');
            header('Location: ' . $redirectUrl);
            exit;
        } catch (PDOException $e) {
            if ($pdo && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors['general'] = 'Une erreur technique est survenue lors de l\'enregistrement. Veuillez réessayer.';
        }
    }
}

try {
    $pdo = getPDO();

    $stmtCopros = $pdo->prepare("SELECT `id`, `nom`, `prenom` FROM `coproprietaires` ORDER BY `nom` ASC, `prenom` ASC");
    $stmtCopros->execute();
    $coproprietairesList = $stmtCopros->fetchAll();

    $stmtAppels = $pdo->prepare("
        SELECT a.id, a.titre, a.montant, c.nom AS copro_nom
        FROM `appels_fonds` a
        INNER JOIN `coproprietaires` c ON a.coproprietaire_id = c.id
        ORDER BY a.date_emission DESC
    ");
    $stmtAppels->execute();
    $appelsFondsList = $stmtAppels->fetchAll();
} catch (PDOException $e) {
    $errors['general'] = 'Impossible de charger les listes déroulantes. Veuillez réessayer.';
}

$backUrl = 'paiements.php' . ($filterCopro ? '?coproprietaire_id=' . $filterCopro : '');

require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-3xl mx-auto space-y-6">
    <!-- En-tête avec bouton retour -->
    <div class="flex items-center justify-between">
        <div>
            <div class="flex items-center gap-2 text-sm text-slate-500 mb-1">
                <a href="paiements.php" class="hover:text-slate-800 transition-all duration-150 ease-out">Paiements & Encaissements</a>
                <span>/</span>
                <span class="text-slate-800 font-medium">Nouveau</span>
            </div>
            <h2 class="text-2xl font-bold tracking-tight text-slate-900">Enregistrer un paiement</h2>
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
            <!-- Copropriétaire débiteur -->
            <div>
                <label for="coproprietaire_id" class="block text-sm font-semibold text-slate-700 mb-1.5">
                    Copropriétaire débiteur <span class="text-rose-500">*</span>
                </label>
                <select
                    name="coproprietaire_id"
                    id="coproprietaire_id"
                    required
                    class="w-full px-3.5 py-2.5 rounded-lg border text-sm text-slate-900 bg-white shadow-sm transition-all duration-150 ease-out focus:outline-none focus:ring-2 focus:ring-indigo-500/20 <?= isset($errors['coproprietaire_id']) ? 'border-rose-400 bg-rose-50/30' : 'border-slate-300 hover:border-slate-400 focus:border-indigo-500' ?>"
                >
                    <option value="">-- Sélectionner le copropriétaire --</option>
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

            <!-- Appel de fonds rattaché -->
            <div>
                <label for="appel_fonds_id" class="block text-sm font-semibold text-slate-700 mb-1.5">
                    Appel de fonds concerné <span class="text-xs font-normal text-slate-400">(facultatif)</span>
                </label>
                <select
                    name="appel_fonds_id"
                    id="appel_fonds_id"
                    class="w-full px-3.5 py-2.5 rounded-lg border text-sm text-slate-900 bg-white shadow-sm transition-all duration-150 ease-out focus:outline-none focus:ring-2 focus:ring-indigo-500/20 <?= isset($errors['appel_fonds_id']) ? 'border-rose-400 bg-rose-50/30' : 'border-slate-300 hover:border-slate-400 focus:border-indigo-500' ?>"
                >
                    <option value="">-- Aucun / Règlement libre d'avance --</option>
                    <?php foreach ($appelsFondsList as $af): ?>
                        <option value="<?= (int)$af['id'] ?>" <?= (int)$appel_fonds_id === (int)$af['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($af['titre']) ?> - <?= htmlspecialchars($af['copro_nom']) ?> (<?= number_format($af['montant'], 2, ',', ' ') ?> €)
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['appel_fonds_id'])): ?>
                    <p class="mt-1.5 text-xs text-rose-600 font-medium"><?= htmlspecialchars($errors['appel_fonds_id']) ?></p>
                <?php endif; ?>
            </div>

            <!-- Montant & date -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <div>
                    <label for="montant" class="block text-sm font-semibold text-slate-700 mb-1.5">
                        Montant versé (€) <span class="text-rose-500">*</span>
                    </label>
                    <input
                        type="text"
                        name="montant"
                        id="montant"
                        value="<?= htmlspecialchars((string)$montant) ?>"
                        placeholder="Ex: 350.00"
                        required
                        class="w-full px-3.5 py-2.5 rounded-lg border text-sm text-slate-900 shadow-sm transition-all duration-150 ease-out focus:outline-none focus:ring-2 focus:ring-indigo-500/20 <?= isset($errors['montant']) ? 'border-rose-400 bg-rose-50/30' : 'border-slate-300 hover:border-slate-400 focus:border-indigo-500' ?>"
                    >
                    <?php if (isset($errors['montant'])): ?>
                        <p class="mt-1.5 text-xs text-rose-600 font-medium"><?= htmlspecialchars($errors['montant']) ?></p>
                    <?php endif; ?>
                </div>

                <div>
                    <label for="date_paiement" class="block text-sm font-semibold text-slate-700 mb-1.5">
                        Date du règlement <span class="text-rose-500">*</span>
                    </label>
                    <input
                        type="date"
                        name="date_paiement"
                        id="date_paiement"
                        value="<?= htmlspecialchars($date_paiement) ?>"
                        required
                        class="w-full px-3.5 py-2.5 rounded-lg border text-sm text-slate-900 shadow-sm transition-all duration-150 ease-out focus:outline-none focus:ring-2 focus:ring-indigo-500/20 <?= isset($errors['date_paiement']) ? 'border-rose-400 bg-rose-50/30' : 'border-slate-300 hover:border-slate-400 focus:border-indigo-500' ?>"
                    >
                    <?php if (isset($errors['date_paiement'])): ?>
                        <p class="mt-1.5 text-xs text-rose-600 font-medium"><?= htmlspecialchars($errors['date_paiement']) ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Mode de paiement -->
            <div>
                <label for="mode_paiement" class="block text-sm font-semibold text-slate-700 mb-1.5">
                    Mode de paiement <span class="text-rose-500">*</span>
                </label>
                <select
                    name="mode_paiement"
                    id="mode_paiement"
                    class="w-full px-3.5 py-2.5 rounded-lg border text-sm text-slate-900 bg-white shadow-sm transition-all duration-150 ease-out focus:outline-none focus:ring-2 focus:ring-indigo-500/20 <?= isset($errors['mode_paiement']) ? 'border-rose-400 bg-rose-50/30' : 'border-slate-300 hover:border-slate-400 focus:border-indigo-500' ?>"
                >
                    <?php foreach ($modesList as $mKey => $mLabel): ?>
                        <option value="<?= htmlspecialchars($mKey) ?>" <?= $mode_paiement === $mKey ? 'selected' : '' ?>>
                            <?= htmlspecialchars($mLabel) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['mode_paiement'])): ?>
                    <p class="mt-1.5 text-xs text-rose-600 font-medium"><?= htmlspecialchars($errors['mode_paiement']) ?></p>
                <?php endif; ?>
            </div>

            <!-- Référence -->
            <div>
                <label for="reference" class="block text-sm font-semibold text-slate-700 mb-1.5">
                    Référence / N° de pièce <span class="text-xs font-normal text-slate-400">(facultatif)</span>
                </label>
                <input
                    type="text"
                    name="reference"
                    id="reference"
                    value="<?= htmlspecialchars($reference) ?>"
                    placeholder="Ex: VIR-2026-042, Chq #98214..."
                    class="w-full px-3.5 py-2.5 rounded-lg border text-sm text-slate-900 shadow-sm transition-all duration-150 ease-out focus:outline-none focus:ring-2 focus:ring-indigo-500/20 <?= isset($errors['reference']) ? 'border-rose-400 bg-rose-50/30' : 'border-slate-300 hover:border-slate-400 focus:border-indigo-500' ?>"
                >
                <?php if (isset($errors['reference'])): ?>
                    <p class="mt-1.5 text-xs text-rose-600 font-medium"><?= htmlspecialchars($errors['reference']) ?></p>
                <?php endif; ?>
            </div>

            <!-- Remarques -->
            <div>
                <label for="remarques" class="block text-sm font-semibold text-slate-700 mb-1.5">
                    Notes / Remarques <span class="text-xs font-normal text-slate-400">(facultatif)</span>
                </label>
                <textarea
                    name="remarques"
                    id="remarques"
                    rows="2"
                    placeholder="Commentaires additionnels..."
                    class="w-full px-3.5 py-2.5 rounded-lg border text-sm text-slate-900 shadow-sm transition-all duration-150 ease-out focus:outline-none focus:ring-2 focus:ring-indigo-500/20 border-slate-300 hover:border-slate-400 focus:border-indigo-500"
                ><?= htmlspecialchars($remarques) ?></textarea>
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
                    Enregistrer l'encaissement
                </button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

