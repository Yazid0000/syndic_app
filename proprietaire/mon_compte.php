<?php
/**
 * Routeur de compatibilité de l'espace copropriétaire.
 *
 * L'espace était une page unique servie par des ancres (mon_compte.php#finances).
 * Ces URL sont présentes dans les mails de notification, les signets et
 * l'historique des navigateurs : les supprimer laisserait ces liens morts. Ce
 * fichier les traduit vers les nouvelles pages et ne sert plus de contenu.
 *
 * La redirection permanente (301) déclare aux navigateurs et aux moteurs que la
 * nouvelle adresse est la bonne ; un simple302 les ferait rester en boucle sur
 * les robots qui suivent les redirections.
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/espace-proprietaire.php';

exigerRole(['PROPRIETAIRE']);

/* Fragment d'URL (#finances) ou paramètre ?onglet=finances : les deux formes
   ont circulé, on accepte les deux. */
$ancre = ltrim($_SERVER['HTTP_FRAGMENT'] ?? '', '#');

if ($ancre === '' && isset($_GET['onglet'])) {
    $ancre = (string) $_GET['onglet'];
}

$ecran = ecranDepuisAncienneAncre($ancre);
$fichier = $ecran !== null ? fichierEcranEspace($ecran) : 'mes-fiches.php';

/* On ne redirige pas une URL déjà canonique : un 301 vers soi-même ferait
   boucler un navigateur qui suit la redirection. */
$cheminActuel = basename((string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH));

if ($cheminActuel === $fichier) {
    require __DIR__ . '/' . $fichier;
    return;
}

header('Location: ' . urlApp('proprietaire/' . $fichier), true, 301);
exit;
