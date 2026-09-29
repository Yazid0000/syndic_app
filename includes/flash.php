<?php
/**
 * Bandeaux de retour utilisateur (PRG) : la page appelante fournit
 * $flashSuccess / $flashErreur après avoir consommé la session.
 * Entrée et sortie animées par .flash-banner (includes/motion.php).
 */
?>
<?php if (!empty($flashSuccess)): ?>
    <div class="flash-banner rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800 flex items-start justify-between gap-3 shadow-sm">
        <div class="flex items-center gap-2.5">
            <svg class="w-5 h-5 text-emerald-600 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span><?= htmlspecialchars($flashSuccess) ?></span>
        </div>
        <button type="button" onclick="fermerFlash(this)" class="cursor-pointer text-emerald-600 hover:text-emerald-800 text-xs font-semibold transition-colors duration-150 ease-out active:scale-95">
            Fermer
        </button>
    </div>
<?php endif; ?>

<?php if (!empty($flashErreur)): ?>
    <div class="flash-banner rounded-lg border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800 flex items-start justify-between gap-3 shadow-sm">
        <div class="flex items-center gap-2.5">
            <svg class="w-5 h-5 text-rose-600 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
            </svg>
            <span><?= htmlspecialchars($flashErreur) ?></span>
        </div>
        <button type="button" onclick="fermerFlash(this)" class="cursor-pointer text-rose-600 hover:text-rose-800 text-xs font-semibold transition-colors duration-150 ease-out active:scale-95">
            Fermer
        </button>
    </div>
<?php endif; ?>

