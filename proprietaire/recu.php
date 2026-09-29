<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/format.php';
require_once __DIR__ . '/../includes/utilisateurs.php';
exigerRole(['PROPRIETAIRE', 'ADMIN', 'SYNDIC']);

$paiementId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$paiementId) {
    header('Location: ' . urlApp('proprietaire/mes-finances.php'));
    exit;
}

$user = utilisateurConnecte();
$paiement = null;
$immeuble = null;

try {
    $pdo = getPDO();

    if ($user['role'] === 'PROPRIETAIRE') {
        $copro = coproprietaireLie($user);
        if (!$copro) {
            die('Compte copropriétaire non identifié.');
        }
        $coproId = (int)$copro['id'];

        $stmt = $pdo->prepare("
            SELECT p.*, 
                   a.titre AS appel_titre, a.date_emission, a.date_echeance, a.immeuble_id,
                   c.nom AS copro_nom, c.prenom AS copro_prenom, c.email AS copro_email, c.adresse AS copro_adresse, c.telephone AS copro_telephone
            FROM paiements p
            LEFT JOIN appels_fonds a ON a.id = p.appel_fonds_id
            JOIN coproprietaires c ON c.id = p.coproprietaire_id
            WHERE p.id = :id AND p.coproprietaire_id = :cid
            LIMIT 1
        ");
        $stmt->execute([':id' => $paiementId, ':cid' => $coproId]);
        $paiement = $stmt->fetch();
    } else {
        $stmt = $pdo->prepare("
            SELECT p.*, 
                   a.titre AS appel_titre, a.date_emission, a.date_echeance, a.immeuble_id,
                   c.nom AS copro_nom, c.prenom AS copro_prenom, c.email AS copro_email, c.adresse AS copro_adresse, c.telephone AS copro_telephone
            FROM paiements p
            LEFT JOIN appels_fonds a ON a.id = p.appel_fonds_id
            JOIN coproprietaires c ON c.id = p.coproprietaire_id
            WHERE p.id = :id
            LIMIT 1
        ");
        $stmt->execute([':id' => $paiementId]);
        $paiement = $stmt->fetch();
    }

    if ($paiement && !empty($paiement['immeuble_id'])) {
        $stmtImm = $pdo->prepare('SELECT * FROM immeubles WHERE id = :id LIMIT 1');
        $stmtImm->execute([':id' => $paiement['immeuble_id']]);
        $immeuble = $stmtImm->fetch();
    }
} catch (PDOException $e) {
    die('Erreur : ' . htmlspecialchars($e->getMessage()));
}

if (!$paiement) {
    die('Paiement introuvable ou accès non autorisé.');
}

$modeInfo = infosModePaiement($paiement['mode_paiement']);
$numeroRecu = 'REC-' . date('Ymd', strtotime($paiement['date_paiement'])) . '-' . str_pad((string)$paiement['id'], 4, '0', STR_PAD_LEFT);
?>
<!DOCTYPE html>
<html lang="fr" class="h-full bg-slate-100">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quittance de paiement <?= htmlspecialchars($numeroRecu) ?></title>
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
        
        <!-- Entête Quittance -->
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
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold uppercase tracking-wider bg-emerald-50 text-emerald-700 border border-emerald-200">
                    Quittance de règlement
                </span>
                <p class="text-xs font-mono text-slate-500 mt-2">Réf. : <?= htmlspecialchars($numeroRecu) ?></p>
                <p class="text-xs text-slate-500">Date d'émission : <?= date('d/m/Y') ?></p>
            </div>
        </div>

        <!-- Coordonnées 2 colonnes -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-8 py-8 text-sm border-b border-slate-200">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2">Syndic émetteur</p>
                <p class="font-bold text-slate-900">Cabinet Kopilot Immobilier</p>
                <p class="text-slate-600 mt-1">Service Comptabilité Copropriété</p>
                <p class="text-slate-600">contact@kopilot-syndic.fr</p>
                <p class="text-slate-600">01 42 68 00 00</p>
            </div>
            <div class="sm:text-right">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2">Copropriétaire</p>
                <p class="font-bold text-slate-900"><?= htmlspecialchars(($paiement['copro_prenom'] ?? '') . ' ' . ($paiement['copro_nom'] ?? '')) ?></p>
                <?php if (!empty($paiement['copro_adresse'])): ?>
                    <p class="text-slate-600 mt-1"><?= htmlspecialchars($paiement['copro_adresse']) ?></p>
                <?php endif; ?>
                <p class="text-slate-600"><?= htmlspecialchars($paiement['copro_email'] ?? '') ?></p>
                <?php if (!empty($immeuble)): ?>
                    <p class="text-xs text-sky-700 font-medium mt-1">Copropriété : <?= htmlspecialchars($immeuble['nom']) ?> (<?= htmlspecialchars($immeuble['ville']) ?>)</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Détail du règlement -->
        <div class="py-8">
            <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-400 mb-4">Détails du versement</h2>
            <div class="overflow-x-auto rounded-lg border border-slate-200">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-slate-600 text-xs uppercase font-semibold">
                        <tr>
                            <th class="py-3 px-4">Désignation</th>
                            <th class="py-3 px-4">Date de valeur</th>
                            <th class="py-3 px-4">Mode / Réf.</th>
                            <th class="py-3 px-4 text-right">Montant réglé</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        <tr>
                            <td class="py-4 px-4 font-medium text-slate-900">
                                <?= htmlspecialchars($paiement['appel_titre'] ?? 'Paiement de charges de copropriété') ?>
                                <?php if (!empty($paiement['remarques'])): ?>
                                    <div class="text-xs text-slate-500 font-normal mt-0.5"><?= htmlspecialchars($paiement['remarques']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="py-4 px-4 whitespace-nowrap text-slate-600 tabular-nums">
                                <?= date('d/m/Y', strtotime($paiement['date_paiement'])) ?>
                            </td>
                            <td class="py-4 px-4 whitespace-nowrap">
                                <span class="font-medium text-slate-800"><?= htmlspecialchars($modeInfo['label']) ?></span>
                                <?php if (!empty($paiement['reference'])): ?>
                                    <span class="block text-xs font-mono text-slate-500"><?= htmlspecialchars($paiement['reference']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="py-4 px-4 text-right font-bold text-emerald-700 text-base whitespace-nowrap tabular-nums">
                                <?= number_format((float)$paiement['montant'], 2, ',', ' ') ?> €
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="mt-6 flex justify-end">
                <div class="w-full sm:w-64 bg-emerald-50/70 border border-emerald-200/80 rounded-lg p-4 text-right">
                    <span class="text-xs font-semibold text-emerald-800 uppercase tracking-wider">Total encaissé</span>
                    <p class="text-2xl font-extrabold text-emerald-700 tracking-tight mt-1 tabular-nums"><?= number_format((float)$paiement['montant'], 2, ',', ' ') ?> €</p>
                </div>
            </div>
        </div>

        <!-- Mentions légales & Attestation -->
        <div class="pt-6 border-t border-slate-200 text-xs text-slate-500 space-y-2">
            <p class="font-medium text-slate-700">Attestation de paiement :</p>
            <p>Le syndic soussigné atteste avoir bien reçu la somme mentionnée ci-dessus en règlement des charges courantes et/ou exceptionnelles de copropriété au profit du syndicat des copropriétaires.</p>
            <p class="text-[11px] text-slate-400 pt-2">Document généré automatiquement le <?= date('d/m/Y à H:i') ?> par le portail Kopilot Copropriété. Fait foi sous réserve d'encaissement effectif des sommes.</p>
        </div>

    </div>

</body>
</html>