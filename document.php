<?php
/**
 * Consultation d'une pièce jointe protégée :
 *  - ?id=...          document publié depuis l'espace syndic/admin ;
 *  - ?depense_id=...  justificatif joint à une dépense.
 * Un copropriétaire n'accède qu'aux documents visibles de ses immeubles
 * et aux justificatifs des dépenses de ses immeubles.
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/documents.php';
exigerRole(['PROPRIETAIRE', 'ADMIN', 'SYNDIC']);

$utilisateur = utilisateurConnecte();
$documentId  = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$depenseId   = filter_input(INPUT_GET, 'depense_id', FILTER_VALIDATE_INT);

if (!$documentId && !$depenseId) {
    http_response_code(404);
    die('Document introuvable.');
}

// Sous-requête d'isolation : lots appartenant au copropriétaire connecté
$filtreProprietaire = " AND d.`immeuble_id` IN (
        SELECT l.`immeuble_id`
        FROM `lots` l
        INNER JOIN `coproprietaires` c ON c.`id` = l.`coproprietaire_id`
        WHERE c.`email` = :email
    )";

try {
    $pdo = getPDO();

    if ($documentId) {
        $sql = "SELECT d.`titre`, d.`fichier` FROM `documents` d WHERE d.`id` = :id";
        $params = [':id' => $documentId];

        if ($utilisateur['role'] === 'PROPRIETAIRE') {
            $sql .= " AND d.`visible_proprietaires` = 1
                      AND (d.`immeuble_id` IS NULL OR d.`immeuble_id` IN (
                            SELECT l.`immeuble_id`
                            FROM `lots` l
                            INNER JOIN `coproprietaires` c ON c.`id` = l.`coproprietaire_id`
                            WHERE c.`email` = :email
                      ))";
            $params[':email'] = $utilisateur['email'];
        }
    } else {
        $sql = "SELECT d.`titre`, d.`justificatif` AS fichier FROM `depenses` d WHERE d.`id` = :id";
        $params = [':id' => $depenseId];

        if ($utilisateur['role'] === 'PROPRIETAIRE') {
            $sql .= $filtreProprietaire;
            $params[':email'] = $utilisateur['email'];
        }
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $piece = $stmt->fetch();
} catch (PDOException $e) {
    error_log('Erreur de consultation de pièce jointe : ' . $e->getMessage());
    http_response_code(500);
    die('Une erreur est survenue lors de la récupération du document.');
}

$cheminFichier = $piece ? cheminAbsoluDocument($piece['fichier'] ?? null) : null;

if ($cheminFichier === null) {
    http_response_code(404);
    die('Document introuvable ou accès non autorisé.');
}

$nomTelechargement = trim(preg_replace('/[^A-Za-z0-9]+/', '-', $piece['titre']), '-') . '.' . pathinfo($cheminFichier, PATHINFO_EXTENSION);

header('Content-Type: ' . (new finfo(FILEINFO_MIME_TYPE))->file($cheminFichier));
header('Content-Length: ' . filesize($cheminFichier));
header('Content-Disposition: inline; filename="' . $nomTelechargement . '"');
header('X-Content-Type-Options: nosniff');

readfile($cheminFichier);
