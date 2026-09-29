<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/format.php';
require_once __DIR__ . '/../includes/utilisateurs.php';
exigerRole(['PROPRIETAIRE', 'ADMIN', 'SYNDIC']);

$appelId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$appelId) {
    header('Location: ' . urlApp('proprietaire/mes-finances.php'));
    exit;
}

$user = utilisateurConnecte();
$appel = null;

try {
    $pdo = getPDO();

    if ($user['role'] === 'PROPRIETAIRE') {
        $copro = coproprietaireLie($user);
        if (!$copro) {
            die('Compte copropriétaire non identifié.');
        }
        $coproId = (int)$copro['id'];

        $stmt = $pdo->prepare("
            SELECT a.*, 
                   i.nom AS immeuble_nom, i.adresse AS immeuble_adresse, i.code_postal AS immeuble_cp, i.ville AS immeuble_ville,
                   c.nom AS copro_nom, c.prenom AS copro_prenom, c.email AS copro_email, c.adresse AS copro_adresse, c.telephone AS copro_telephone
            FROM appels_fonds a
            LEFT JOIN immeubles i ON i.id = a.immeuble_id
            JOIN coproprietaires c ON c.id = a.coproprietaire_id
            WHERE a.id = :id AND a.coproprietaire_id = :cid
            LIMIT 1
        ");
        $stmt->execute([':id' => $appelId, ':cid' => $coproId]);
        $appel = $stmt->fetch();
    } else {
        $stmt = $pdo->prepare("
            SELECT a.*, 
                   i.nom AS immeuble_nom, i.adresse AS immeuble_adresse, i.code_postal AS immeuble_cp, i.ville AS immeuble_ville,
                   c.nom AS copro_nom, c.prenom AS copro_prenom, c.email AS copro_email, c.adresse AS copro_adresse, c.telephone AS copro_telephone
            FROM appels_fonds a
            LEFT JOIN immeubles i ON i.id = a.immeuble_id
            JOIN coproprietaires c ON c.id = a.coproprietaire_id
            WHERE a.id = :id
            LIMIT 1
        ");
        $stmt->execute([':id' => $appelId]);
        $appel = $stmt->fetch();
    }
} catch (PDOException $e) {
    die('Erreur : ' . htmlspecialchars($e->getMessage()));
}

if (!$appel) {
    die('Appel de fonds introuvable ou accès non autorisé.');
}

$statutInfo = infosStatutAppel($appel['statut']);
$numeroAvis = 'AVIS-' . date('Ymd', strtotime($appel['date_emission'])) . '-' . str_pad((string)$appel['id'], 4, '0', STR_PAD_LEFT);
?>
<!DOCTYPE html>
<html lang="fr" class="h-full bg-slate-100">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Avis d'échéance <?= htmlspecialchars($numeroAvis) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <?php require_once __DIR__ . '/../includes/tailwind.php'; ?>
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: white !important; padding: 0 !important; }
            .print-shadow-none { box-shadow: none !important; border: 1px solid #e2e8f0 !important; }
        }
    </style>
</head>
<body class="min-h-full py-8 px-4 flex flex-col items-center justify-center font-sans antialiased text-slate-800">

    <div class="no-print w-full max-w-3xl mb-4 flex items-center justify-between">
        <a href="<?= urlApp('proprietaire/mes-finances.php') ?>" class="inline-flex items-center gap-2 text-sm font-semibold text-slate-600 hover:text-slate-900 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            Retour à mon espace
        </a>
        <button onclick="window.print()" class="inline-flex items-center gap-2 px-4 py-2 bg-sky-600 text-white text-sm font-semibold rounded-lg shadow-sm hover:bg-sky-500 active:scale-95 transition cursor-pointer">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
            </svg>
            Imprimer / Enregistrer en PDF
        </button>
    </div>

    <div class="w-full max-w-3xl bg-white rounded-lg shadow-xl border border-slate-200/80 p-5 sm:p-8 lg:p-12 print-shadow-none">
        
        <!-- Entête Avis -->
        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-6 pb-8 border-b border-slate-200">
            <div class="flex items-center gap-3">
                <span class="flex items-center justify-center w-10 h-10 rounded-lg bg-sky-600 text-white font-bold shadow-sm">
                    <svg class="w-5 h-5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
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
                <div>
                    <h1 class="text-xl font-bold tracking-tight text-slate-900">Kopilot<span class="text-sky-600">.</span></h1>
                    <p class="text-xs text-slate-500 font-medium">Cabinet de gestion de copropriété</p>
                </div>
            </div>
            <div class="sm:text-right">
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold uppercase tracking-wider <?= $statutInfo['badge'] ?>">
                    <?= htmlspecialchars($statutInfo['label']) ?>
                </span>
                <p class="text-xs font-mono text-slate-500 mt-2">N° Avis : <?= htmlspecialchars($numeroAvis) ?></p>
                <p class="text-xs text-slate-500">Émis le : <?= date('d/m/Y', strtotime($appel['date_emission'])) ?></p>
            </div>
        </div>

        <!-- Coordonnées 2 colonnes -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-8 py-8 text-sm border-b border-slate-200">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2">Syndic de copropriété</p>
                <p class="font-bold text-slate-900">Cabinet Kopilot Immobilier</p>
                <p class="text-slate-600 mt-1">Service Gestion & Recouvrement</p>
                <p class="text-slate-600">contact@kopilot-syndic.fr</p>
                <p class="text-slate-600">01 42 68 00 00</p>
            </div>
            <div class="sm:text-right">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2">Destinataire</p>
                <p class="font-bold text-slate-900"><?= htmlspecialchars(($appel['copro_prenom'] ?? '') . ' ' . ($appel['copro_nom'] ?? '')) ?></p>
                <?php if (!empty($appel['copro_adresse'])): ?>
                    <p class="text-slate-600 mt-1"><?= htmlspecialchars($appel['copro_adresse']) ?></p>
                <?php endif; ?>
                <p class="text-slate-600"><?= htmlspecialchars($appel['copro_email'] ?? '') ?></p>
                <?php if (!empty($appel['immeuble_nom'])): ?>
                    <p class="text-xs text-sky-700 font-medium mt-1">Copropriété : <?= htmlspecialchars($appel['immeuble_nom']) ?> (<?= htmlspecialchars($appel['immeuble_ville'] ?? '') ?>)</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Appel de fonds détaillé -->
        <div class="py-8">
            <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-400 mb-4">Détails de l'appel de fonds</h2>
            <!-- overflow-x-auto et non overflow-hidden : sinon la colonne Montant
                 est rognée sans recours sous ~480px. -->
            <div class="overflow-x-auto rounded-lg border border-slate-200">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-slate-600 text-xs uppercase font-semibold">
                        <tr>
                            <th class="py-3 px-4">Objet de la cotisation</th>
                            <th class="py-3 px-4">Date d'exigibilité</th>
                            <th class="py-3 px-4 text-right">Montant exigible</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        <tr>
                            <td class="py-4 px-4 font-medium text-slate-900">
                                <?= htmlspecialchars($appel['titre']) ?>
                                <?php if (!empty($appel['description'])): ?>
                                    <div class="text-xs text-slate-500 font-normal mt-0.5"><?= htmlspecialchars($appel['description']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="py-4 px-4 whitespace-nowrap text-rose-700 font-semibold tabular-nums">
                                <?= date('d/m/Y', strtotime($appel['date_echeance'])) ?>
                            </td>
                            <td class="py-4 px-4 text-right font-bold text-slate-900 text-base whitespace-nowrap tabular-nums">
                                <?= number_format((float)$appel['montant'], 2, ',', ' ') ?> €
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="mt-6 flex justify-end">
                <div class="w-full sm:w-64 bg-slate-50 border border-slate-200 rounded-lg p-4 text-right">
                    <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Montant total à régler</span>
                    <p class="text-2xl font-extrabold text-slate-900 tracking-tight mt-1 tabular-nums"><?= number_format((float)$appel['montant'], 2, ',', ' ') ?> €</p>
                </div>
            </div>
        </div>

        <!-- Coordonnées bancaires pour règlement -->
        <div class="pt-6 border-t border-slate-200">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-3">Modalités de règlement</p>
            <div class="p-4 rounded-lg bg-sky-50/50 border border-sky-100 text-xs text-slate-700 grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <span class="font-semibold text-slate-900 block mb-1">Règlement par virement bancaire :</span>
                    <p class="font-mono text-slate-800">IBAN : FR76 3000 4000 0123 4567 8901 234</p>
                    <p class="font-mono text-slate-800">BIC : BNPAFRPP</p>
                </div>
                <div>
                    <span class="font-semibold text-slate-900 block mb-1">Motif obligatoire du virement :</span>
                    <p class="font-mono bg-white px-2 py-1 rounded border border-slate-200 inline-block font-semibold text-sky-700"><?= htmlspecialchars($numeroAvis) ?></p>
                </div>
            </div>
        </div>

    </div>

</body>
</html>