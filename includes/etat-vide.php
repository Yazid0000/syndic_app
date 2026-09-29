<?php
/**
 * État vide (includes/etat-vide.php).
 *
 * Une liste sans résultat n'est pas une page en panne : le design dit ce qui
 * manque, pourquoi, et propose la sortie. Vingt pages du projet écrivaient
 * cela chacune dans sa coin, avec trois niveaux de soin — d'où ce composant.
 *
 * Variables attendues (seule $etatVideTitre est obligatoire) :
 *   $etatVideTitre      titre du constat, ex. « Aucune dépense trouvée »
 *   $etatVideDetail     cause probable, une phrase
 *   $etatVideLien       URL de l'action de sortie
 *   $etatVideLienTexte  libellé de l'action
 *   $etatVideIcone      tracé du SVG, ou '' pour un état sans icône
 *   $etatVideDansTable  true depuis un <tbody> : le composant produit alors la
 *                       ligne <tr>/<td>, sans quoi la table casse
 *   $etatVideColspan    nombre de colonnes à fusionner (défaut 6)
 */
$etatVideDansTable = $etatVideDansTable ?? false;
$etatVideIcone = $etatVideIcone ?? 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z';
$etatVideColspan = $etatVideColspan ?? 6;

ob_start();
?>
    <div class="py-12">
        <div class="max-w-xs mx-auto">
            <?php if ($etatVideIcone !== ''): ?>
                <svg class="w-10 h-10 mx-auto text-slate-300 mb-3" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="<?= htmlspecialchars($etatVideIcone) ?>"/>
                </svg>
            <?php endif; ?>
            <p class="text-sm font-medium text-slate-600"><?= htmlspecialchars($etatVideTitre) ?></p>
            <?php if (!empty($etatVideDetail)): ?>
                <p class="text-xs text-slate-400 mt-1"><?= htmlspecialchars($etatVideDetail) ?></p>
            <?php endif; ?>
            <?php if (!empty($etatVideLien)): ?>
                <a href="<?= htmlspecialchars($etatVideLien) ?>" class="mt-3 inline-flex items-center gap-1 text-xs font-semibold text-sky-600 transition duration-150 ease-out hover:text-sky-700 active:scale-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500/40">
                    <?= htmlspecialchars($etatVideLienTexte ?? 'Créer') ?>
                    <span aria-hidden="true">&rarr;</span>
                </a>
            <?php endif; ?>
        </div>
    </div>
<?php
/* Le même corps sert aux deux enveloppes : seul le conteneur change. */
$etatVideCorps = ob_get_clean();
?>

<?php if ($etatVideDansTable): ?>
    <tr>
        <td colspan="<?= (int) $etatVideColspan ?>" class="text-center"><?= $etatVideCorps ?></td>
    </tr>
<?php else: ?>
    <div class="text-center"><?= $etatVideCorps ?></div>
<?php endif; ?>
<?php
/* Un include partage la portée de la page appelante : sans cette remise à zéro,
   un second appel sur la même page hériterait du premier (une icône supprimée
   pour une recherche sans résultat resterait absente pour la liste vide). */
unset($etatVideTitre, $etatVideDetail, $etatVideLien, $etatVideLienTexte, $etatVideIcone, $etatVideDansTable, $etatVideColspan, $etatVideCorps);
