<?php
/**
 * Politique d'animation globale : fondu d'entrée des pages, bandeaux de retour
 * (includes/flash.php) et neutralisation pour les profils demandant moins de
 * mouvement.
 * Les keyframes et l'entrée des bandeaux restent en CSS inline : le CDN
 * Tailwind injecte sa feuille de style en JavaScript, donc après le premier
 * rendu (flash visible avant le fondu).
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

    /* Bandeaux de retour (PRG). @starting-style joue l'entrée au premier rendu,
       sans script et sans clignotement ; les navigateurs qui l'ignorent
       affichent simplement le bandeau d'emblée. */
    .flash-banner {
        transition: opacity 200ms cubic-bezier(0.16, 1, 0.3, 1),
            transform 200ms cubic-bezier(0.16, 1, 0.3, 1);
    }

    @starting-style {
        .flash-banner {
            opacity: 0;
            transform: translateY(-0.5rem);
        }
    }

    /* Sortie plus vive que l'entrée : la décision de fermer est déjà prise. */
    .flash-banner.is-closing {
        opacity: 0;
        transform: translateY(-0.25rem);
        transition: opacity 160ms cubic-bezier(0.4, 0, 1, 1),
            transform 160ms cubic-bezier(0.4, 0, 1, 1);
        pointer-events: none;
    }

    @media (prefers-reduced-motion: reduce) {
        *, ::before, ::after {
            animation-duration: 0.01ms !important;
            animation-iteration-count: 1 !important;
            transition-duration: 0.01ms !important;
        }
    }
</style>
<script>
    /* Retrait d'un bandeau après sa transition ; le délai de secours couvre le
       cas où l'événement est perdu (transition déjà terminée, onglet en veille). */
    function fermerFlash(declencheur) {
        const bandeau = declencheur.closest('.flash-banner');
        if (!bandeau) {
            return;
        }

        let retire = false;
        const retirer = () => {
            if (retire) {
                return;
            }
            retire = true;
            bandeau.remove();
        };

        bandeau.addEventListener('transitionend', retirer, { once: true });
        bandeau.classList.add('is-closing');
        setTimeout(retirer, 200);
    }
</script>
