<?php
/**
 * Socle commun aux écrans de l'espace copropriétaire.
 *
 * Équivalent de includes/header.php pour le back-office, mais spécialisé : il
 * n'expose que ce dont les cinq écrans du propriétaire ont besoin, et il prend
 * en charge ce qui leur était commun — authentification, chargement de la fiche,
 * sous-navigation.
 *
 * Chaque écran ne déclare que deux choses : la clé de sa route ($ongletEspace)
 * et les données qu'il charge. Le socle ne lance aucune requête métier : un
 * écran qui n'a pas besoin des règlements ne les charge pas, ce qui était
 * précisément le défaut de la page unique à onglets.
 *
 * Variables attendues avant l'inclusion :
 *   $ongletEspace  clé de la page courante par ongletsEspace()
 *   $pageTitle     titre affiché dans la barre et le document
 * Variables produites à la disposition de la vue :
 *   $coproprietaire, $baseDisponible, $solde, $erreurBase
 */

// L underscored évite que le fichier soit atteignable par une URL directe :
// un appel à /proprietaire/_espace.php ne doit rien produire de visible.
$estRequeteDirecte = basename($_SERVER['PHP_SELF'] ?? '') === basename(__FILE__);
if ($estRequeteDirecte) {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/espace-proprietaire.php';
require_once __DIR__ . '/../includes/organisation.php';
require_once __DIR__ . '/../includes/utilisateurs.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/format.php';

exigerRole(['PROPRIETAIRE']);

$ongletsEspace = ongletsEspace();

/* Une clé inconnue ne doit pas produire une page blanche : on retombe sur
   l'accueil de l'espace, qui est l'écran le plus proche d'un état neutre. */
$ongletEspace = array_key_exists($ongletEspace ?? '', $ongletsEspace) ? $ongletEspace : 'overview';

$pageTitle = $pageTitle ?? 'Mon espace';
$baseDisponible = true;
$erreurBase = null;

/* Fiche du copropriétaire et totaux : l'écran lui-même complète avec ses
   propres requêtes, ce socle ne charge que ce que tous les écrans partagent. */
$coproprietaire = null;
$solde = 0.0;

try {
    $pdo = getPDO();
    $coproprietaire = coproprietaireLie(utilisateurConnecte());

    if ($coproprietaire !== null) {
        $idCopro = (int) $coproprietaire['id'];

        /* Le solde est affiché sur la vue d'ensemble et sur les finances. Le
           calculer ici évite deux requêtes identiques, et le coût est marginal
           sur les autres écrans : deux agrégats indexés.

           Deux marqueurs distincts sont obligatoires : avec les requêtes
           préparées natives (émulation désactivée dans config/database.php),
           réutiliser le même nom lèverait « Invalid parameter number ». */
        $stmtSolde = $pdo->prepare("
            SELECT
                COALESCE((SELECT SUM(`montant`) FROM `appels_fonds`
                          WHERE `coproprietaire_id` = :id_appels AND `statut` <> 'annule'), 0)
              - COALESCE((SELECT SUM(`montant`) FROM `paiements`
                          WHERE `coproprietaire_id` = :id_paiements), 0) AS `solde`
        ");
        $stmtSolde->execute([':id_appels' => $idCopro, ':id_paiements' => $idCopro]);
        $solde = (float) ($stmtSolde->fetchColumn() ?: 0);
    }
} catch (PDOException $e) {
    $baseDisponible = false;
    $erreurBase = $e->getMessage();
    error_log('Erreur espace copropriétaire : ' . $e->getMessage());
}

/* Sous-navigation de l'espace. Ce sont des liens, pas des onglets simulés :
   survol, Cmd-clic, ouverture dans un nouvel onglet et historique natif
   fonctionnent sans une ligne de JavaScript. Aucune animation d'apparition —
   une navigation est un changement de page, pas une transition d'état. */
function navigationEspace(string $ongletCourant): void
{
    global $ongletsEspace;

    /* lg:hidden — ce bandeau n'existe que sous lg, où le menu latéral est un
       tiroir caché. À partir de lg la colonne devient permanente et liste déjà
       les mêmes écrans : l'afficher en plus ne ferait que doublonner la même
       navigation deux fois sur la même page. Les deux ne sont donc jamais
       visibles ensemble, et le point de rupture est celui du tiroir.

       Les libellés sont volontairement plus courts qu'au menu latéral (« Finances »
       contre « Finances & Règlements ») : le bandeau est horizontal et défile sur
       un écran étroit, la colonne latérale a toute la largeur disponible. */
    echo '<nav aria-label="Sections de mon espace" class="lg:hidden bg-white border-b border-slate-200">';
    echo '<div class="max-w-7xl mx-auto px-4 sm:px-6">';
    echo '<ul class="-mb-px flex gap-1 overflow-x-auto">';

    foreach ($ongletsEspace as $cle => $ecran) {
        $actif = $cle === $ongletCourant;
        $classes = $actif
            ? 'border-sky-600 text-sky-700 font-semibold'
            : 'border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-700 font-medium';

        printf(
            '<li class="shrink-0"><a href="%s" aria-current="%s" class="block py-3 px-3 sm:px-4 border-b-2 text-sm transition-colors duration-150 ease-out %s">%s</a></li>',
            htmlspecialchars(urlApp('proprietaire/' . $ecran['fichier'])),
            $actif ? 'page' : 'false',
            $classes,
            htmlspecialchars($ecran['label'])
        );
    }

    echo '</ul></div></nav>';
}
