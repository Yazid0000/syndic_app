<?php
/**
 * Politique d'animation globale : fondu d'entrée des pages + neutralisation
 * pour les profils demandant moins de mouvement.
 * Les keyframes restent en CSS inline : le CDN Tailwind injecte sa feuille de
 * style en JavaScript, donc après le premier rendu (flash visible avant le fondu).
 */
?>
<style>
    @keyframes page-shift {
        from {
            transform: translateY(0.5rem);
        }

        to {
            transform: none;
        }
    }

    @keyframes page-fade {
        from {
            opacity: 0;
        }

        to {
            opacity: 1;
        }
    }

    /* Deux durées distinctes : le déplacement atterrit vite (sensation d'arrivée),
       l'opacité s'installe plus lentement (sensation de douceur). */
    .animate-page-in {
        animation: page-shift 200ms cubic-bezier(0.16, 1, 0.3, 1) both,
            page-fade 320ms cubic-bezier(0.16, 1, 0.3, 1) both;
    }

    @media (prefers-reduced-motion: reduce) {
        *, ::before, ::after {
            animation-duration: 0.01ms !important;
            animation-iteration-count: 1 !important;
            transition-duration: 0.01ms !important;
        }
    }
</style>
