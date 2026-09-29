<?php
/**
 * Stockage des documents de copropriété (PV d'AG, règlements, attestations).
 * Les fichiers sont rangés hors des pages publiques, dans uploads/documents/AAAA/,
 * et servis uniquement via document.php après contrôle d'accès.
 */

require_once __DIR__ . '/auth.php';

const DOCUMENTS_DOSSIER   = 'uploads/documents';
const DOCUMENTS_TAILLE_MAX = 5242880; // 5 Mo
const DOCUMENTS_MIME_AUTORISES = [
    'application/pdf' => 'pdf',
    'image/jpeg'      => 'jpg',
    'image/png'       => 'png',
];

/** Chemin relatif du dossier de l'année courante, créé à la demande. */
function dossierDocuments(): ?string
{
    $relatif = DOCUMENTS_DOSSIER . '/' . date('Y');
    $absolu  = dirname(__DIR__) . '/' . $relatif;

    if (!is_dir($absolu) && !mkdir($absolu, 0775, true) && !is_dir($absolu)) {
        return null;
    }

    return $relatif;
}

/**
 * Valide et range un fichier téléversé.
 * @return array{chemin: ?string, erreur: ?string} chemin relatif du fichier, ou message d'erreur.
 */
function televerserFichierDocument(array $fichier): array
{
    $erreurUpload = (int) ($fichier['error'] ?? UPLOAD_ERR_NO_FILE);

    if ($erreurUpload === UPLOAD_ERR_NO_FILE) {
        return ['chemin' => null, 'erreur' => null];
    }

    if ($erreurUpload !== UPLOAD_ERR_OK || !is_uploaded_file($fichier['tmp_name'] ?? '')) {
        return ['chemin' => null, 'erreur' => "Le téléversement du fichier a échoué. Veuillez réessayer."];
    }

    if ((int) $fichier['size'] > DOCUMENTS_TAILLE_MAX) {
        return ['chemin' => null, 'erreur' => "Le fichier ne doit pas dépasser 5 Mo."];
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($fichier['tmp_name']);
    if (!isset(DOCUMENTS_MIME_AUTORISES[$mime])) {
        return ['chemin' => null, 'erreur' => "Format non pris en charge : seuls les fichiers PDF, JPG et PNG sont acceptés."];
    }

    $dossier = dossierDocuments();
    if ($dossier === null) {
        return ['chemin' => null, 'erreur' => "Le dossier de stockage des documents est indisponible."];
    }

    $nomFichier = bin2hex(random_bytes(16)) . '.' . DOCUMENTS_MIME_AUTORISES[$mime];

    if (!move_uploaded_file($fichier['tmp_name'], dirname(__DIR__) . '/' . $dossier . '/' . $nomFichier)) {
        return ['chemin' => null, 'erreur' => "Le fichier n'a pas pu être enregistré sur le serveur."];
    }

    return ['chemin' => $dossier . '/' . $nomFichier, 'erreur' => null];
}

/** Chemin absolu d'un document stocké, ou null si le chemin sort du dossier autorisé. */
function cheminAbsoluDocument(?string $chemin): ?string
{
    if ($chemin === null || $chemin === '') {
        return null;
    }

    $normalise = str_replace('\\', '/', $chemin);
    if (strpos($normalise, DOCUMENTS_DOSSIER . '/') !== 0 || strpos($normalise, '..') !== false) {
        return null;
    }

    $absolu = dirname(__DIR__) . '/' . $normalise;

    return is_file($absolu) ? $absolu : null;
}

function supprimerFichierDocument(?string $chemin): void
{
    $absolu = cheminAbsoluDocument($chemin);

    if ($absolu !== null) {
        unlink($absolu);
    }
}

/** Adresse de consultation d'un document : fichier protégé ou lien externe. */
function urlConsultationDocument(array $document): ?string
{
    if (!empty($document['fichier'])) {
        return urlApp('document.php?id=' . (int) $document['id']);
    }

    return !empty($document['lien_externe']) ? $document['lien_externe'] : null;
}
