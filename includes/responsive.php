<?php
/**
 * Socle tactile et responsive partagé.
 *
 * Tout ce qui suit corrige des comportements d'appareil impossibles à régler
 * classe par classe (le zoom iOS au focus, les zones tactiles, les encoches)
 * ou qui concernent les 30 pages à la fois. Le sélecteur d'attribut
 * [class~="..."] vise les utilitaires Tailwind déjà écrits dans le balisage
 * pour éviter de retoucher chaque page.
 */
?>
<style>
    html {
        /* Safari iOS gonfle la police en mode paysage sans cette règle. */
        -webkit-text-size-adjust: 100%;
        text-size-adjust: 100%;
    }

    /* -webkit-tap-highlight-color est retiré : les liens et boutons du projet
       portent déjà un état active:scale, la surbrillance bleue de WebKit ne
       ferait que doublonner le retour visuel. */
    a, button, summary, [role="button"], label {
        -webkit-tap-highlight-color: transparent;
    }

    /* Safari iOS zoome automatiquement la page quand un champ reçoit le focus
       avec une police inférieure à 16px. Tous les champs du projet sont en
       text-sm (14px) : on force le 16px sous le seuil, sans quoi la page se
       dézoome brutalement après la saisie. */
    @media (max-width: 639.98px) {
        input, select, textarea {
            font-size: 16px !important;
        }
    }

    /* Cible tactile minimale (44px) sur pointeur grossier. Sans effet sur les
       liens en display:inline, dont la hauteur n'est pas applicable : seules
       les vraies commandes (boutons, contrôles de formulaire, liens en
       inline-flex comme les actions de tableau) sont agrandies. */
    @media (pointer: coarse) {
        button, select, input[type="date"], input[type="file"], input[type="submit"],
        a[href]:where(.inline-flex, .flex, .inline-block, .block) {
            min-height: 44px;
        }
    }

    /* Le <main> défile pour son propre compte : sans cette règle, arriver en
       butée déclenche le "pull to refresh" du navigateur et fait disparaître
       la barre d'adresse sous le contenu. */
    main {
        overscroll-behavior-y: contain;
        -webkit-overflow-scrolling: touch;
    }

    [class~="overflow-x-auto"] {
        overscroll-behavior-x: contain;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: thin;
    }

    /* Tableaux denses : 24px de padding latéral par cellule suffisent à faire
       dépasser un tableau de 5 colonnes sur un écran de 360px. Une seule règle
       plutôt que deux cents classes sm: réparties dans le balisage. Le
       !important répond à la même contrainte que .pb-safe : la feuille du CDN
       est injectée après la nôtre, un simple sélecteur d'élément perdrait.
       Elle ne concerne pas les tableaux en cartes, dont les cellules sont
       pilotées plus bas. */
    @media (max-width: 639.98px) {
        main table:not(.en-cartes) :is(th, td) {
            padding-left: 0.75rem !important;
            padding-right: 0.75rem !important;
        }
    }

    /* --- Tableaux en cartes sous sm ------------------------------------ */
    /* Un tableau de 5 colonnes sur un écran de 360px impose soit un scroll
       horizontal (le contenu défile hors de l'écran, la ligne se coupe), soit
       des colonnes masquées (l'utilisateur perd l'information). On recompose
       donc la ligne en carte : chaque cellule porte son intitulé via
       data-label, repris automatiquement en pseudo-élément.

       Un seul balisage sert aux deux affichages — le tableau n'est pas dupliqué
       en version carte. Les animations sont exclues : une réfraction de mise
       en page n'est pas une transition d'état, et animer un simple changement
       de display donne un rendu saccadé.

       Seuls les tableaux marqués .en-cartes sont recomposés ; les autres
       conservent le scroll horizontal et leurs colonnes masquées. */
    @media (max-width: 639.98px) {
        main table.en-cartes,
        main table.en-cartes :is(thead, tbody, tfoot, tr, th, td) {
            display: block;
        }

        /* Le <thead> n'a plus de rôle visuel : les intitulés sont portés par
           les data-label. On le masque visuellement sans le retirer du DOM,
           pour qu'un lecteur d'écran conserve la structure du tableau. */
        main table.en-cartes thead {
            position: absolute;
            width: 1px;
            height: 1px;
            overflow: hidden;
            clip-path: inset(50%);
            white-space: nowrap;
        }

        main table.en-cartes tr {
            padding: 0.875rem 1rem;
            border-bottom: 1px solid #f1f5f9;
        }

        main table.en-cartes tr:last-child {
            border-bottom: 0;
        }

        main table.en-cartes td {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 1rem;
            padding: 0.25rem 0 !important;
            text-align: right;
        }

        main table.en-cartes td::before {
            content: attr(data-label);
            flex-shrink: 0;
            font-size: 0.75rem;
            font-weight: 600;
            color: #64748b;
            text-align: left;
        }

        /* La cellule d'intitulé (celle qui porte le nom de la ligne) fait
           exception : elle reste le titre de la carte, pas une paire clé/valeur. */
        main table.en-cartes td.entete-ligne {
            display: block;
            padding-bottom: 0.5rem !important;
            text-align: left;
        }

        main table.en-cartes td.entete-ligne::before {
            display: none;
        }

        /* Les cellules d'action n'ont pas d'intitulé utile à afficher. */
        main table.en-cartes td.actions::before {
            content: none;
        }

        main table.en-cartes td.actions {
            justify-content: flex-end;
            padding-top: 0.625rem !important;
        }

        /* Le rowspan d'un état vide n'a plus de sens hors tableau. */
        main table.en-cartes td[colspan] {
            display: block;
            text-align: center;
        }

        main table.en-cartes td[colspan]::before {
            content: none;
        }
    }

    /* Réservé à l'encoche et à la barre de gestes : les valeurs env() ne sont
       pas des utilitaires Tailwind, on les garde donc ici. Le !important est
       nécessaire car le CDN Tailwind injecte sa feuille de style après la
       nôtre : sans lui, les p-4 / px-6 du balisage reprendraient le dessus.
       Le 1rem correspond au gutter déjà présent dans le design, l'env() ne
       fait que s'y additionner (0px sur les écrans sans encoche). */
    .pt-safe { padding-top: calc(0px + env(safe-area-inset-top, 0px)) !important; }
    .pb-safe { padding-bottom: calc(1rem + env(safe-area-inset-bottom, 0px)) !important; }

    /* --- Tiroir de navigation mobile (Drawer) --------------------------- */
    /* Décisions de mouvement selon les règles d'animation :
       - Outil : CSS transitions (hautement compositées, interruption native fluide).
       - Propriétés : transform (tiroir) et opacity (fond). Zéro reflow.
       - Timing asymétrique :
         * Entrée : 240ms cubic-bezier(0.16, 1, 0.3, 1) (décélération forte, arrivée rapide).
         * Sortie : 200ms cubic-bezier(0.4, 0, 1, 1) ou cubic-bezier(0.23, 1, 0.32, 1) pour une rétractation nette et sans traînée.
       - Réduction de mouvement : fondu pur, sans glissement brutal hors champ.
    */
    .nav-drawer {
        transform: translateX(-100%);
        transition: transform 200ms cubic-bezier(0.4, 0, 1, 1);
        will-change: transform;
    }

    .nav-backdrop {
        opacity: 0;
        visibility: hidden;
        transition: opacity 180ms cubic-bezier(0.4, 0, 1, 1), visibility 0ms linear 180ms;
        will-change: opacity;
    }

    .nav-drawer.is-open {
        transform: translateX(0);
        transition: transform 240ms cubic-bezier(0.16, 1, 0.3, 1);
    }

    .nav-backdrop.is-open {
        opacity: 1;
        visibility: visible;
        transition: opacity 220ms cubic-bezier(0.16, 1, 0.3, 1), visibility 0ms;
    }

    /* Le doigt écrit transform en direct pendant un balayage gestuel : la transition
       ferait de la résistance et le panneau semblerait collant. */
    .nav-drawer.is-dragging {
        transition: none !important;
    }

    /* Tiroir ouvert : l'arrière-plan est figé, sinon un défilement à deux doigts
       déraille derrière le menu et le pouce se retrouve piégé sous lui. */
    html.nav-ouverte body {
        overflow: hidden;
    }

    @media (prefers-reduced-motion: reduce) {
        .nav-drawer {
            transform: none !important;
            opacity: 0;
            visibility: hidden;
            transition: opacity 150ms ease-out, visibility 0ms linear 150ms !important;
        }
        .nav-drawer.is-open {
            opacity: 1;
            visibility: visible;
            transition: opacity 150ms ease-out, visibility 0ms !important;
        }
        .nav-backdrop {
            transition: opacity 150ms ease-out, visibility 0ms linear 150ms !important;
        }
        .nav-backdrop.is-open {
            transition: opacity 150ms ease-out, visibility 0ms !important;
        }
    }

    @media (min-width: 1024px) {
        .nav-drawer {
            transform: none !important;
            opacity: 1 !important;
            visibility: visible !important;
            transition: none !important;
        }
    }
</style>
