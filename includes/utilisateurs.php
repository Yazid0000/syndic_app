<?php
/**
 * Comptes utilisateurs : validation, écritures et rattachement à la fiche
 * copropriétaire.
 *
 * Toute écriture sur la table `utilisateurs` passe par ce fichier : c'est le
 * seul endroit où un mot de passe est haché, et le seul endroit où les garde
 * d'accès (dernier administrateur actif, auto-modération) sont vérifiées.
 */

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/database.php';

const LONGUEUR_MINIMALE_MOT_DE_PASSE = 8;

/** Champs d'un formulaire de compte, conservés tels quels pour le réaffichage. */
function lireSaisieUtilisateur(array $source): array
{
    return [
        'nom'              => trim((string) ($source['nom'] ?? '')),
        'prenom'           => trim((string) ($source['prenom'] ?? '')),
        'email'            => trim((string) ($source['email'] ?? '')),
        'role'             => (string) ($source['role'] ?? ''),
        'statut'           => ($source['statut'] ?? '') === 'inactif' ? 'inactif' : 'actif',
        'mot_de_passe'     => (string) ($source['mot_de_passe'] ?? ''),
        'coproprietaire_id'=> trim((string) ($source['coproprietaire_id'] ?? '')),
        'creer_fiche'      => !empty($source['creer_fiche']),
    ];
}

/**
 * Contrôle une saisie de compte.
 *
 * @param int|null $idExistant Identifiant du compte en cours de modification, exclu du test d'unicité email.
 * @return array Erreurs indexées par champ, vide quand la saisie est recevable.
 */
function validerSaisieUtilisateur(PDO $pdo, array $saisie, ?int $idExistant, bool $motDePasseRequis): array
{
    $erreurs = [];

    if ($saisie['nom'] === '' || mb_strlen($saisie['nom']) > 100) {
        $erreurs['nom'] = 'Le nom est obligatoire (100 caractères maximum).';
    }

    if ($saisie['prenom'] === '' || mb_strlen($saisie['prenom']) > 100) {
        $erreurs['prenom'] = 'Le prénom est obligatoire (100 caractères maximum).';
    }

    if (!filter_var($saisie['email'], FILTER_VALIDATE_EMAIL)) {
        $erreurs['email'] = 'Veuillez saisir une adresse email valide.';
    } elseif (mb_strlen($saisie['email']) > 150) {
        $erreurs['email'] = "L'adresse email ne peut pas dépasser 150 caractères.";
    } elseif (emailUtilisateurDejaPris($pdo, $saisie['email'], $idExistant)) {
        $erreurs['email'] = 'Un autre compte utilise déjà cette adresse email.';
    }

    if (!in_array($saisie['role'], ROLES_VALIDES, true)) {
        $erreurs['role'] = 'Veuillez sélectionner un rôle valide.';
    }

    if ($saisie['coproprietaire_id'] !== '' && filter_var($saisie['coproprietaire_id'], FILTER_VALIDATE_INT) === false) {
        $erreurs['coproprietaire_id'] = 'Fiche copropriétaire invalide.';
    }

    if ($saisie['mot_de_passe'] !== '' || $motDePasseRequis) {
        if (strlen($saisie['mot_de_passe']) < LONGUEUR_MINIMALE_MOT_DE_PASSE) {
            $erreurs['mot_de_passe'] = sprintf(
                'Le mot de passe doit contenir au moins %d caractères.',
                LONGUEUR_MINIMALE_MOT_DE_PASSE
            );
        }
    }

    return $erreurs;
}

/** Une autre adresse email est-elle déjà utilisée par un compte ? */
function emailUtilisateurDejaPris(PDO $pdo, string $email, ?int $idExistant): bool
{
    if ($idExistant === null) {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM `utilisateurs` WHERE `email` = :email');
        $stmt->execute([':email' => $email]);
    } else {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM `utilisateurs` WHERE `email` = :email AND `id` <> :id');
        $stmt->execute([':email' => $email, ':id' => $idExistant]);
    }

    return (int) $stmt->fetchColumn() > 0;
}

/**
 * Identifiant de la fiche copropriétaire à rattacher à un compte PROPRIETAIRE.
 *
 * Trois cas, dans cet ordre :
 *  1. une fiche a été choisie dans le formulaire ;
 *  2. « créer la fiche » est coché : la fiche est créée avec les coordonnées du compte ;
 *  3. aucune consigne : la fiche portant le même email est rattachée automatiquement.
 *
 * @throws RuntimeException quand la fiche est introuvable ou déjà rattachée à un autre compte.
 */
function resoudreCoproprietaireId(PDO $pdo, array $saisie, ?int $idUtilisateur): ?int
{
    if ($saisie['role'] !== 'PROPRIETAIRE') {
        return null;
    }

    $choix = $saisie['coproprietaire_id'] === '' ? null : (int) $saisie['coproprietaire_id'];

    if ($choix !== null) {
        $stmt = $pdo->prepare('SELECT `id`, `nom`, `prenom`, `email` FROM `coproprietaires` WHERE `id` = :id');
        $stmt->execute([':id' => $choix]);
        $fiche = $stmt->fetch();

        if (!$fiche) {
            throw new RuntimeException('La fiche copropriétaire sélectionnée est introuvable.');
        }

        verifierFicheLibre($pdo, (int) $fiche['id'], $idUtilisateur);

        return (int) $fiche['id'];
    }

    if ($saisie['creer_fiche']) {
        $stmt = $pdo->prepare('SELECT `id` FROM `coproprietaires` WHERE `email` = :email');
        $stmt->execute([':email' => $saisie['email']]);
        $existante = (int) ($stmt->fetchColumn() ?: 0);

        if ($existante > 0) {
            verifierFicheLibre($pdo, $existante, $idUtilisateur);

            return $existante;
        }

        $stmtInsert = $pdo->prepare(
            'INSERT INTO `coproprietaires` (`nom`, `prenom`, `email`) VALUES (:nom, :prenom, :email)'
        );
        $stmtInsert->execute([
            ':nom'    => $saisie['nom'],
            ':prenom' => $saisie['prenom'],
            ':email'  => $saisie['email'],
        ]);

        return (int) $pdo->lastInsertId();
    }

    $stmt = $pdo->prepare('SELECT `id` FROM `coproprietaires` WHERE `email` = :email');
    $stmt->execute([':email' => $saisie['email']]);
    $trouvee = (int) ($stmt->fetchColumn() ?: 0);

    if ($trouvee === 0) {
        return null;
    }

    $stmtPris = $pdo->prepare(
        'SELECT `id` FROM `utilisateurs` WHERE `coproprietaire_id` = :fiche AND `id` <> :id LIMIT 1'
    );
    $stmtPris->execute([':fiche' => $trouvee, ':id' => (int) ($idUtilisateur ?? 0)]);

    return $stmtPris->fetch() ? null : $trouvee;
}

/** @throws RuntimeException si un autre compte occupe déjà cette fiche. */
function verifierFicheLibre(PDO $pdo, int $coproprietaireId, ?int $idUtilisateur): void
{
    $stmt = $pdo->prepare(
        'SELECT `nom`, `prenom`, `email` FROM `utilisateurs`
         WHERE `coproprietaire_id` = :fiche AND `id` <> :id
         LIMIT 1'
    );
    $stmt->execute([':fiche' => $coproprietaireId, ':id' => (int) ($idUtilisateur ?? 0)]);
    $concurrent = $stmt->fetch();

    if ($concurrent) {
        throw new RuntimeException(sprintf(
            'Cette fiche est déjà rattachée au compte de %s %s (%s).',
            $concurrent['prenom'],
            $concurrent['nom'],
            $concurrent['email']
        ));
    }
}

/**
 * Création d'un compte. Le mot de passe n'est jamais stocké en clair :
 * il est haché ici, et ici seulement.
 *
 * @return array{id: int, coproprietaire_id: int|null}
 */
function creerUtilisateur(PDO $pdo, array $saisie): array
{
    try {
        $pdo->beginTransaction();

        $coproprietaireId = resoudreCoproprietaireId($pdo, $saisie, null);

        $stmt = $pdo->prepare(
            'INSERT INTO `utilisateurs` (`nom`, `prenom`, `email`, `mot_de_passe`, `role`, `coproprietaire_id`, `statut`)
             VALUES (:nom, :prenom, :email, :mot_de_passe, :role, :coproprietaire_id, :statut)'
        );
        $stmt->execute([
            ':nom'               => $saisie['nom'],
            ':prenom'            => $saisie['prenom'],
            ':email'             => $saisie['email'],
            ':mot_de_passe'      => password_hash($saisie['mot_de_passe'], PASSWORD_DEFAULT),
            ':role'              => $saisie['role'],
            ':coproprietaire_id' => $coproprietaireId,
            ':statut'            => $saisie['statut'],
        ]);

        $pdo->commit();

        return ['id' => (int) $pdo->lastInsertId(), 'coproprietaire_id' => $coproprietaireId];
    } catch (PDOException $e) {
        $pdo->rollBack();

        // Index unique pris de vitesse entre le contrôle et l'insertion.
        if ($e->getCode() === '23000') {
            throw new RuntimeException('Un compte vient de prendre cette adresse email. Merci de réessayer.', 0, $e);
        }

        throw $e;
    }
}

/**
 * Mise à jour d'un compte : identité, rôle, statut, rattachement et,
 * si un nouveau mot de passe est saisi, hachage de celui-ci.
 *
 * Garde d'accès : un compte ne peut pas se rétrograder ni se désactiver
 * lui-même, et le dernier administrateur actif ne peut être ni rétrogradé
 * ni désactivé (sinon plus personne ne peut administrer l'application).
 */
function modifierUtilisateur(PDO $pdo, int $id, array $saisie, int $idCompteCourant): void
{
    $cible = detailsUtilisateur($pdo, $id);

    if ($cible === null) {
        throw new RuntimeException('Ce compte est introuvable.');
    }

    $resteAdministrateurActif = $cible['role'] === 'ADMIN'
        && $saisie['role'] === 'ADMIN'
        && $saisie['statut'] === 'actif';

    if ($id === $idCompteCourant && !$resteAdministrateurActif) {
        throw new RuntimeException('Vous ne pouvez pas modifier votre propre rôle ni désactiver votre propre compte.');
    }

    if (!$resteAdministrateurActif
        && $cible['role'] === 'ADMIN'
        && $cible['statut'] === 'actif'
        && nombreAdministrateursActifs($pdo, $id) === 0
    ) {
        throw new RuntimeException(
            'Au moins un administrateur actif doit rester en place : ce compte ne peut pas être rétrogradé ni désactivé.'
        );
    }

    try {
        $pdo->beginTransaction();

        $coproprietaireId = resoudreCoproprietaireId($pdo, $saisie, $id);

        $champs = '`nom` = :nom, `prenom` = :prenom, `email` = :email, `role` = :role, `coproprietaire_id` = :coproprietaire_id, `statut` = :statut';
        $params = [
            ':nom'               => $saisie['nom'],
            ':prenom'            => $saisie['prenom'],
            ':email'             => $saisie['email'],
            ':role'              => $saisie['role'],
            ':coproprietaire_id' => $coproprietaireId,
            ':statut'            => $saisie['statut'],
            ':id'                => $id,
        ];

        if ($saisie['mot_de_passe'] !== '') {
            $champs .= ', `mot_de_passe` = :mot_de_passe';
            $params[':mot_de_passe'] = password_hash($saisie['mot_de_passe'], PASSWORD_DEFAULT);
        }

        $pdo->prepare("UPDATE `utilisateurs` SET $champs WHERE `id` = :id")->execute($params);

        $pdo->commit();
    } catch (PDOException $e) {
        $pdo->rollBack();

        if ($e->getCode() === '23000') {
            throw new RuntimeException('Un compte vient de prendre cette adresse email. Merci de réessayer.', 0, $e);
        }

        throw $e;
    }
}

/** Nombre d'administrateurs actifs, hors l'identifiant fourni. */
function nombreAdministrateursActifs(PDO $pdo, int $idExclu): int
{
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM `utilisateurs` WHERE `role` = 'ADMIN' AND `statut` = 'actif' AND `id` <> :id"
    );
    $stmt->execute([':id' => $idExclu]);

    return (int) $stmt->fetchColumn();
}

/**
 * Active ou désactive un compte, avec les mêmes gardes que la modification.
 *
 * @return string Message de confirmation à remonter à l'administrateur.
 */
function basculerStatutUtilisateur(PDO $pdo, int $id, int $idCompteCourant): string
{
    $stmt = $pdo->prepare('SELECT `nom`, `prenom`, `role`, `statut` FROM `utilisateurs` WHERE `id` = :id');
    $stmt->execute([':id' => $id]);
    $cible = $stmt->fetch();

    if (!$cible) {
        throw new RuntimeException('Ce compte est introuvable.');
    }

    if ($id === $idCompteCourant) {
        throw new RuntimeException('Vous ne pouvez pas modifier le statut de votre propre compte.');
    }

    if ($cible['role'] === 'ADMIN'
        && $cible['statut'] === 'actif'
        && nombreAdministrateursActifs($pdo, $id) === 0
    ) {
        throw new RuntimeException('Le dernier administrateur actif ne peut pas être désactivé.');
    }

    $pdo->prepare("UPDATE `utilisateurs` SET `statut` = IF(`statut` = 'actif', 'inactif', 'actif') WHERE `id` = :id")
        ->execute([':id' => $id]);

    return sprintf(
        'Le compte de %s %s est désormais %s.',
        $cible['prenom'],
        $cible['nom'],
        $cible['statut'] === 'actif' ? 'désactivé' : 'activé'
    );
}

/** Fiche d'un compte, rattachement inclus. Null si le compte n'existe pas. */
function detailsUtilisateur(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare(
        'SELECT `id`, `nom`, `prenom`, `email`, `role`, `statut`, `coproprietaire_id`, `derniere_connexion`, `date_creation`
         FROM `utilisateurs`
         WHERE `id` = :id'
    );
    $stmt->execute([':id' => $id]);

    return $stmt->fetch() ?: null;
}

/**
 * Liste administrable : rattachement copropriétaire et nombre de lots joints,
 * avec filtres par rôle et par texte libre (nom, prénom, email).
 */
function listeUtilisateurs(PDO $pdo, string $filtreRole = '', string $recherche = '', ?int $limite = null): array
{
    $conditions = [];
    $params = [];

    if (in_array($filtreRole, ROLES_VALIDES, true)) {
        $conditions[] = 'u.`role` = :role';
        $params[':role'] = $filtreRole;
    }

    if ($recherche !== '') {
        $conditions[] = "(u.`nom` LIKE :recherche OR u.`prenom` LIKE :recherche OR u.`email` LIKE :recherche)";
        $params[':recherche'] = '%' . $recherche . '%';
    }

    $sql = "
        SELECT u.`id`, u.`nom`, u.`prenom`, u.`email`, u.`role`, u.`statut`,
               u.`coproprietaire_id`, u.`derniere_connexion`, u.`date_creation`,
               c.`nom` AS fiche_nom, c.`prenom` AS fiche_prenom, c.`email` AS fiche_email,
               (SELECT COUNT(*) FROM `lots` l WHERE l.`coproprietaire_id` = u.`coproprietaire_id`) AS nb_lots
        FROM `utilisateurs` u
        LEFT JOIN `coproprietaires` c ON c.`id` = u.`coproprietaire_id`
    ";

    if ($conditions !== []) {
        $sql .= 'WHERE ' . implode(' AND ', $conditions) . ' ';
    }

    $sql .= 'ORDER BY FIELD(u.`role`, \'ADMIN\', \'SYNDIC\', \'PROPRIETAIRE\'), u.`nom`, u.`prenom`';

    if ($limite !== null) {
        $sql .= ' LIMIT ' . max(1, $limite);
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll();
}

/** Compteurs par rôle pour les cartes de la console. */
function statistiquesUtilisateurs(PDO $pdo): array
{
    $stats = ['total' => 0, 'actifs' => 0, 'par_role' => [], 'sans_fiche' => 0];

    foreach ($pdo->query("
        SELECT `role`, COUNT(*) AS total, SUM(`statut` = 'actif') AS actifs,
               SUM(`role` = 'PROPRIETAIRE' AND `coproprietaire_id` IS NULL) AS sans_fiche
        FROM `utilisateurs`
        GROUP BY `role`
    ") as $ligne) {
        $stats['par_role'][$ligne['role']] = [
            'total'  => (int) $ligne['total'],
            'actifs' => (int) $ligne['actifs'],
        ];
        $stats['total']      += (int) $ligne['total'];
        $stats['actifs']     += (int) $ligne['actifs'];
        $stats['sans_fiche'] += (int) $ligne['sans_fiche'];
    }

    return $stats;
}

/**
 * Fiches copropriétaires proposées au rattachement, avec le compte
 * qui les occupe déjà le cas échéant (l'option est alors affichée mais refusée).
 */
function coproprietairesDisponibles(PDO $pdo): array
{
    return $pdo->query("
        SELECT c.`id`, c.`nom`, c.`prenom`, c.`email`,
               (SELECT GROUP_CONCAT(u.`email` SEPARATOR ', ')
                FROM `utilisateurs` u
                WHERE u.`coproprietaire_id` = c.`id`) AS compteLie
        FROM `coproprietaires` c
        ORDER BY c.`nom`, c.`prenom`
    ")->fetchAll();
}

/**
 * Fiche copropriétaire du compte connecté : la clé de rattachement fait foi,
 * l'email ne sert que de repli pour les comptes antérieurs à la migration.
 * Dans ce cas la liaison est enregistrée au passage, le compte n'a plus
 * à repasser par cette détection.
 */
function coproprietaireLie(array $utilisateur): ?array
{
    $pdo = getPDO();
    $idLie = (int) ($utilisateur['coproprietaire_id'] ?? 0);

    // Les sessions ouvertes avant la migration ne portent pas encore la clé.
    if ($idLie === 0 && !empty($utilisateur['id'])) {
        $stmtCle = $pdo->prepare('SELECT `coproprietaire_id` FROM `utilisateurs` WHERE `id` = :id');
        $stmtCle->execute([':id' => (int) $utilisateur['id']]);
        $idLie = (int) ($stmtCle->fetchColumn() ?: 0);
    }

    if ($idLie > 0) {
        $stmtParId = $pdo->prepare('SELECT `id`, `nom`, `prenom`, `email`, `telephone`, `adresse` FROM `coproprietaires` WHERE `id` = :id LIMIT 1');
        $stmtParId->execute([':id' => $idLie]);
        $fiche = $stmtParId->fetch();

        // La fiche liée a été supprimée entre-temps : on retente par email.
        if ($fiche) {
            return $fiche;
        }
    }

    $stmtParEmail = $pdo->prepare('SELECT `id`, `nom`, `prenom`, `email`, `telephone`, `adresse` FROM `coproprietaires` WHERE `email` = :email LIMIT 1');
    $stmtParEmail->execute([':email' => $utilisateur['email'] ?? '']);
    $fiche = $stmtParEmail->fetch() ?: null;

    if ($fiche !== null && $idLie === 0 && !empty($utilisateur['id'])) {
        $pdo->prepare('UPDATE `utilisateurs` SET `coproprietaire_id` = :fiche WHERE `id` = :id AND `coproprietaire_id` IS NULL')
            ->execute([':fiche' => (int) $fiche['id'], ':id' => (int) $utilisateur['id']]);
    }

    return $fiche;
}
