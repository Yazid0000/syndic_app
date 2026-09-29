<?php
/**
 * Écran « Réclamations » de l'espace copropriétaire : suivi des demandes et
 * formulaire de signalement.
 *
 * Le traitement du POST vit ici, et nulle part ailleurs : le dépôt d'une demande
 * n'a de sens que depuis cet écran. L'ancienne page unique le partageait avec
 * quatre onglets sans rapport.
 */

$ongletEspace = 'reclamations';
$pageTitle = 'Réclamations & Syndic';
require_once __DIR__ . '/_espace.php';

$reclamations = [];
$lots = [];
$erreursReclamation = [];
$saisieReclamation = ['type_demande' => 'panne', 'lot_id' => '', 'description' => ''];

$flashSuccess = $_SESSION['flash_success'] ?? null;
unset($_SESSION['flash_success']);

if ($coproprietaire !== null) {
    try {
        $pdo = getPDO();
        $idCopro = (int) $coproprietaire['id'];

        /* Les lots du propriétaire : seul choix valide pour le champ « lot ».
           `type` est nécessaire au libellé de l'option (libelleTypeLot). */
        $stmtLots = $pdo->prepare("
            SELECT l.`id`, l.`numero`, l.`type`, l.`immeuble_id`, i.`nom` AS immeuble_nom
            FROM `lots` l
            JOIN `immeubles` i ON i.`id` = l.`immeuble_id`
            WHERE l.`coproprietaire_id` = :id
            ORDER BY i.`nom` ASC, l.`numero` ASC
        ");
        $stmtLots->execute([':id' => $idCopro]);
        $lots = $stmtLots->fetchAll();

        $stmtReclamations = $pdo->prepare("
            SELECT r.`id`, r.`type_demande`, r.`description`, r.`statut`, r.`reponse`,
                   r.`date_creation`, r.`date_traitement`,
                   l.`numero` AS lot_numero, i.`nom` AS immeuble_nom
            FROM `reclamations` r
            LEFT JOIN `lots` l ON l.`id` = r.`lot_id`
            LEFT JOIN `immeubles` i ON i.`id` = r.`immeuble_id`
            WHERE r.`coproprietaire_id` = :id
            ORDER BY r.`date_creation` DESC, r.`id` DESC
        ");
        $stmtReclamations->execute([':id' => $idCopro]);
        $reclamations = $stmtReclamations->fetchAll();
    } catch (PDOException $e) {
        $baseDisponible = false;
        error_log('Erreur écran mes-reclamations : ' . $e->getMessage());
    }
}

/* Contact du syndic référent, affiché dans le pied de l'écran. */
$syndicContact = null;
if ($baseDisponible) {
    try {
        $syndicContact = getPDO()->query("
            SELECT `nom`, `prenom`, `email`
            FROM `utilisateurs`
            WHERE `role` = 'SYNDIC' AND `statut` = 'actif'
            ORDER BY `id` ASC
            LIMIT 1
        ")->fetch() ?: null;
    } catch (PDOException $e) {
        $syndicContact = null;
    }
}


/*
 * Dépôt d'une réclamation : la demande est rattachée au copropriétaire connecté
 * (jamais à un identifiant fourni par le formulaire), puis remontée au syndic.
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'signalement') {
    exigerCSRF();

    $saisieReclamation = [
        'type_demande' => (string) ($_POST['type_demande'] ?? ''),
        'lot_id'       => trim((string) ($_POST['lot_id'] ?? '')),
        'description'  => trim((string) ($_POST['description'] ?? '')),
    ];

    if (!isset(typesDemande()[$saisieReclamation['type_demande']])) {
        $erreursReclamation['type_demande'] = "Veuillez sélectionner la nature de votre demande.";
    }

    if (mb_strlen($saisieReclamation['description']) < 10) {
        $erreursReclamation['description'] = "Décrivez votre demande en 10 caractères minimum.";
    } elseif (mb_strlen($saisieReclamation['description']) > 2000) {
        $erreursReclamation['description'] = "La description ne peut pas dépasser 2000 caractères.";
    }

    /* Le lot sélectionné doit obligatoirement appartenir au copropriétaire
       connecté : sans cette vérification, on pourrait déposer une demande au
       nom d'un lot d'autrui en forçant l'identifiant. */
    $lotConcerne = null;
    if ($saisieReclamation['lot_id'] !== '') {
        foreach ($lots as $lotProprietaire) {
            if ((int) $lotProprietaire['id'] === (int) $saisieReclamation['lot_id']) {
                $lotConcerne = $lotProprietaire;
                break;
            }
        }

        if ($lotConcerne === null) {
            $erreursReclamation['lot_id'] = "Ce lot ne fait pas partie de votre patrimoine.";
        }
    }

    if ($coproprietaire === null) {
        $erreursReclamation['general'] = "Votre fiche copropriétaire est introuvable : la demande ne peut pas être enregistrée.";
    }

    if (empty($erreursReclamation)) {
        /* Parties communes : la demande est rattachée à l'immeuble du lot choisi,
           à défaut l'immeuble du premier lot du propriétaire. */
        $immeubleConcerne = $lotConcerne !== null
            ? (int) $lotConcerne['immeuble_id']
            : (int) ($lots[0]['immeuble_id'] ?? 0);

        try {
            $stmtInsert = getPDO()->prepare("
                INSERT INTO `reclamations` (`coproprietaire_id`, `immeuble_id`, `lot_id`, `type_demande`, `description`, `statut`)
                VALUES (:coproprietaire_id, :immeuble_id, :lot_id, :type_demande, :description, 'nouvelle')
            ");
            $stmtInsert->execute([
                ':coproprietaire_id' => (int) $coproprietaire['id'],
                ':immeuble_id'       => $immeubleConcerne > 0 ? $immeubleConcerne : null,
                ':lot_id'            => $lotConcerne !== null ? (int) $lotConcerne['id'] : null,
                ':type_demande'      => $saisieReclamation['type_demande'],
                ':description'       => $saisieReclamation['description'],
            ]);

            $_SESSION['flash_success'] = 'Votre demande a été transmise au syndic. Le suivi et la réponse sont disponibles ci-dessous.';
            rediriger('proprietaire/mes-reclamations.php');
        } catch (PDOException $e) {
            error_log('Erreur dépôt de réclamation : ' . $e->getMessage());
            $erreursReclamation['general'] = "La demande n'a pas pu être enregistrée. Veuillez réessayer.";
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="max-w-7xl mx-auto space-y-6">
    <?php require __DIR__ . '/../includes/flash.php'; ?>

    <?php if (!$baseDisponible): ?>
        <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-amber-800 text-sm">
            <p class="font-semibold">Information base de données :</p>
            <p class="mt-1 text-amber-700">Impossible de charger vos demandes. Vérifiez votre configuration MySQL.</p>
        </div>
    <?php endif; ?>

    <?php navigationEspace($ongletEspace); ?>

    <?php if ($coproprietaire === null): ?>
        <?php
        $etatVideTitre = 'Aucune fiche copropriétaire associée';
        $etatVideDetail = 'Votre adresse email (' . utilisateurConnecte()['email'] . ') n\'a pas encore été rattachée à un lot par votre syndic.';
        $etatVideIcone = 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z';
        require __DIR__ . '/../includes/etat-vide.php';
        ?>
    <?php else: ?>
        <?php require __DIR__ . '/partials/reclamations.php'; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
