<?php
/**
 * Bandeau d'échec de chargement.
 *
 * La page appelante fournit :
 *   $dbConnected  false si une requête a levé une PDOException ;
 *   $dbError      le message de l'exception (non affiché par défaut) ;
 *   $dbContexte   le nom lisible de la liste, ex. « les appels de fonds ».
 *
 * Le détail technique n'est révélé que si APP_DEBUG est défini, sinon il part
 * dans le journal serveur : « Vérifiez votre configuration MySQL » a envoyé
 * chercher le problème dans la base alors qu'une requête était fautive.
 */
/* APP_DEBUG est defini dans config/database.php, volontairement hors depot car
   ce fichier porte les identifiants de connexion. Sur un poste ou le include
   est appele sans la config (page de diagnostic, tests), l'absence de la
   constante ne doit pas produire une erreur : on reste en mode restreint. */
$appDebug = defined('APP_DEBUG') && APP_DEBUG === true;
?>
<?php if (isset($dbConnected) && !$dbConnected): ?>
    <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-amber-800 text-sm">
        <p class="font-semibold">Information base de données :</p>
        <p class="mt-1 text-amber-700">
            Impossible de charger <?= htmlspecialchars($dbContexte ?? 'les données') ?>.
        </p>
        <?php if (!empty($dbError)): ?>
            <?php if ($appDebug): ?>
                <p class="mt-2 pt-2 border-t border-amber-200 font-mono text-[11px] text-amber-900/80 break-words">
                    <?= htmlspecialchars($dbError) ?>
                </p>
            <?php else: ?>
                <p class="mt-1 text-amber-700/80 text-xs">
                    Le détail technique a été enregistré dans le journal serveur.
                </p>
            <?php endif; ?>
        <?php endif; ?>
    </div>
<?php endif; ?>
