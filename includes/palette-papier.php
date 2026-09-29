<?php
/**
 * Remplace la palette bleue SaaS (classes Tailwind sky-*) par la palette papier,
 * sur tous les ecrans.
 *
 * Rappel de la methode, deja employee par includes/theme-sombre.php : on
 * redefinit les utilitaires dans une portee, ce qui porte la specificite a
 * (0,2,0) contre (0,1,0) pour le CDN Tailwind, injecte apres cette feuille.
 * Aucun !important, balisage intact, reversible en un retrait.
 *
 * Pourquoi ne pas reecrire les 309 classes une a une : elles se ramenent a
 * sept familles (anneau de focus, bordure de focus, bouton, lien, badge,
 * bordure d'accent, fond special) et Tailwind n'est pas versionne ici. Un
 * remappage par jeton garde les pages lisibles et le changement reversible.
 *
 * Les statuts metier (modes de reglement, categories, etats d'appel) ne sont
 * pas concernes : ils portent deja leurs couleurs propres via registre.css.
 *
 * La portee est posee par header.php sur le <body> de tous les ecrans.
 */

$terreCuite = '#9C3B22';
$terreFonce = '#7E2D18';
$encre      = '#191713';
$papier     = '#F2EFE8';
?>

<style>
    /* --- Fond de page ----------------------------------------------------- */
    body { background: <?= $papier ?>; color: <?= $encre ?>; }

    /* La surface de travail portait bg-slate-50, un gris bleute froid qui jure
       avec le papier. Elle passe en creme, une shade au-dessus du fond pour que
       la zone de lecture reste distincte du cadre. */
    .papier .bg-slate-50 { background-color: #EFEBE1; }
    .papier .surface-page { background-color: #EFEBE1; }

    /* La fenetre de connexion est la seule page dont le fond vient d'un
       bg-slate-100 pose sur le <body> : meme correction, sinon elle reste le
       seul ecran gris bleute de l'application. */
    .papier .bg-slate-100 { background-color: #E7E1D4; }

    /* --- Neutralisation des gris froids ------------------------------------
       Tailwind fait du slate un gris bleute. Pose sur papier, chaque filet
       slate-200/300 se lit comme une legere trame bleue. On les remplace par
       des equivalents a dominante chaude, sans toucher aux valeurs
       semantiques (emerald, rose, amber) ni aux statuts du registre. */
    .papier .border-slate-100 { border-color: #E4DFD2; }
    .papier .border-slate-200 { border-color: #DAD3C2; }
    .papier .border-slate-300 { border-color: #CCC3AF; }
    .papier .border-slate-400 { border-color: #B8AE99; }

    /* bg-slate-100 est porte par le <body>, qui porte aussi la portee papier :
       un selecteur descendant ne peut pas se matcher lui-meme. On cible donc
       l'element directement, et on couvre aussi le cas imbrique pour les
       cartes qui l'utilsent. */
    body.papier.bg-slate-100 { background-color: #E7E1D4; }
    .papier .bg-slate-100 { background-color: #E7E1D4; }
    .papier .bg-slate-200 { background-color: #DDD5C5; }

    /* Le panneau de presentation du login est le dernier aplat bleu nuit de
       l'application. Il passe a l'encre : meme role qu'un bandeau de garde,
       mais dans la teinte du papier plutot qu'en bleu SaaS. */
    .papier .bg-slate-900 { background-color: #1D1A16; }

    /* Titres de colonnes et libelles : le gris-bleu se lisait comme du bleu
       a faible contraste sur creme. */
    .papier .text-slate-400 { color: #8A8271; }
    .papier .text-slate-500 { color: #6E6758; }
    .papier .text-slate-300 { color: #A79D89; }

    /* --- Anneau et bordure de focus des saisies --------------------------
       L'anneau passe du bleu a la terre cuite : c'est le seul repere de
       navigation clavier, il doit rester nettement detache de la surface. */
    .papier input:focus,
    .papier select:focus,
    .papier textarea:focus {
        border-color: <?= $terreCuite ?>;
        outline: none;
        box-shadow: 0 0 0 3px rgba(156, 59, 34, .18);
    }

    .papier .focus\:border-sky-500:focus { border-color: <?= $terreCuite ?>; }
    .papier .focus\:ring-sky-500\/20:focus { --tw-ring-color: rgba(156, 59, 34, .22); }
    .papier .focus\:ring-sky-500\/30:focus { --tw-ring-color: rgba(156, 59, 34, .3); }
    .papier .focus\:ring-sky-500\/10:focus { --tw-ring-color: rgba(156, 59, 34, .12); }

    .papier .focus-visible\:ring-sky-500:focus-visible { --tw-ring-color: rgba(156, 59, 34, .5); }
    .papier .focus-visible\:ring-sky-500\/40:focus-visible { --tw-ring-color: rgba(156, 59, 34, .42); }
    .papier .ring-sky-200 { --tw-ring-color: rgba(156, 59, 34, .3); }
    .papier .ring-sky-500\/20 { --tw-ring-color: rgba(156, 59, 34, .2); }

    /* --- Bouton d'action --------------------------------------------------
       Le bleu SaaS laisse la place a la terre cuite, meme accent que le reste
       du registre : c'est la couleur qui signale l'action principale. */
    .papier .bg-sky-600,
    .papier .bg-sky-500 { background-color: <?= $terreCuite ?>; }
    .papier .hover\:bg-sky-700:hover,
    .papier .hover\:bg-sky-500:hover { background-color: <?= $terreFonce ?>; }
    .papier .hover\:bg-sky-400:hover { background-color: #b04a2e; }
    .papier .shadow-sky-600\/20 { --tw-shadow-color: rgba(156, 59, 34, .22); }
    .papier .active\:bg-sky-700:active { background-color: <?= $terreFonce ?>; }

    /* --- Liens et texte actif ---------------------------------------------
       Les tonalites claires (sky-100 a sky-400) sont traitees plus bas, avec
       le bloc des fonds sombres. */
    .papier .text-sky-600,
    .papier .text-sky-700,
    .papier .text-sky-800 { color: <?= $terreCuite ?>; }
    .papier .hover\:text-sky-600:hover,
    .papier .hover\:text-sky-700:hover,
    .papier .hover\:text-sky-800:hover,
    .papier .group:hover .group-hover\:text-sky-700 { color: <?= $terreFonce ?>; }

    /* --- Fonds doux, badges et approbations ------------------------------ */
    .papier .bg-sky-50,
    .papier .bg-sky-50\/50,
    .papier .bg-sky-50\/60 { background-color: #f6efe9; }
    .papier .bg-sky-100 { background-color: #efe0d6; }
    .papier .bg-sky-500\/20 { background-color: rgba(156, 59, 34, .14); }

    /* Puce d'icone et badge poses sur fond sombre : le bleu y sert de contraste
       contre l'obscurite, il doit donc s'eclaircir et non reverdir comme en
       theme clair. Ces valeurs remplacent celles du bloc Liens, plus haut. */
    .papier .bg-sky-400 { background-color: #d8a894; }
    .papier .text-sky-100,
    .papier .text-sky-200 { color: #e8c4b4; }
    .papier .text-sky-300 { color: #d8a894; }
    .papier .text-sky-400 { color: #c8907a; }
    .papier .hover\:bg-sky-100:hover { background-color: #efe0d6; }
    .papier .file\:bg-sky-50 { background-color: #f6efe9; }
    .papier .file\:text-sky-700 { color: <?= $terreCuite ?>; }
    .papier .hover\:file\:bg-sky-100:hover { background-color: #efe0d6; }

    /* --- Bordures d'accent ------------------------------------------------ */
    .papier .border-sky-100 { border-color: #e6d3c6; }
    .papier .border-sky-200 { border-color: #ddbfab; }
    .papier .border-sky-400\/20 { border-color: rgba(156, 59, 34, .28); }
    .papier .border-sky-600 { border-color: <?= $terreCuite ?>; }
    .papier .group:hover .group-hover\:border-sky-500\/60 { border-color: rgba(156, 59, 34, .55); }

    /* --- Fonds special ---------------------------------------------------
       Seuls degrades de l'application : les bandeaux de l'espace
       proprietaire, texte blanc pose dessus. Ils doivent rester d'un seul ton
       sombre, sinon le texte perd son contraste sur les arrets clairs et le
       degrade bleu nuit survit a mi-chemin. Un aplat evite d'avoir a
       synchroniser trois arrets. */
    .papier .from-sky-900,
    .papier .via-slate-800,
    .papier .to-slate-900,
    .papier .from-slate-900,
    .papier .via-slate-850,
    .papier .to-slate-800 {
        --tw-gradient-from: #1D1A16;
        --tw-gradient-via: #1D1A16;
        --tw-gradient-to: #1D1A16;
    }

    /* --- Typographie de page ------------------------------------------------
       Le corps passait par font-sans (system-ui). On pose la pile Inter Tight :
       elle porte le corps de texte, les libelles et les chiffres. Les titres
       passent a Newsreader, ce qui donne la bascule serif/sans du registre.

       Selecteurs prefixes par « body » : le CDN Tailwind est injecte apres et
       porte font-sans en (0,1,0) sur le <body> lui-meme — un selecteur
       d'element (0,0,1) perdrait. « body.papier » (0,1,1) l'emporte. */
    body.papier {
        font-family: 'Inter Tight', system-ui, -apple-system, sans-serif;
        font-size: 14px;
        line-height: 1.55;
        color: <?= $encre ?>;
    }

    /* Titres de page : le motif « text-2xl font-bold tracking-tight
       text-slate-900 » est repete a l'identique sur les 16 ecrans non convertis.
       On le reprend une fois plutot que seize. */
    body h1,
    body h2,
    body h3 {
        font-family: 'Newsreader', Georgia, serif;
        font-weight: 500;
        letter-spacing: -.012em;
        color: <?= $encre ?>;
    }

    /* Le h2 de page est le seul a garder l'echelle d'origine ; les sous-titres
       et titres de section retombent d'un cran. */
    body h1 { font-size: 25px; }
    body h2 { font-size: 22px; }
    body h3 { font-size: 17px; }

    /* Le h2 de login vit sur le panneau sombre : il doit rester blanc. */
    body .theme-sombre h2,
    body .theme-sombre h3 { color: #F2EFE8; }

    /* Les intitules en capitales des tableaux passent en mono : c'est la
       police qui leur donne l'air d'une ligne d'en-tete et non d'un libelle
       de formulaire. */
    body th {
        font-family: 'IBM Plex Mono', monospace;
        font-variant-numeric: tabular-nums;
    }

    /* Chiffres alignes au chiffre pres dans toutes les colonnes. */
    body td { font-variant-numeric: tabular-nums; }

    /* Les etiquettes de formulaire hereditent de la pile du corps, sans quoi
       elles retombent sur la police du navigateur et se lisent plus large que
       le texte qu'elles decrivent. */
    body label { font-family: 'Inter Tight', system-ui, sans-serif; }

    body input,
    body select,
    body textarea,
    body button { font-family: inherit; }

    /* --- Forme des tableaux ------------------------------------------------
       Les seize ecrans non convertis partagent le meme jeu de classes sur
       leurs tableaux : thead bg-slate-50 uppercase tracking-wider, th py-3
       px-6, tbody divide-y divide-slate-100, cellules text-slate-700. On leur
       donne ici la forme du registre — filets fins, une seule teinte d'accent,
       pas de bande de zebre — sans toucher au balisage.

       Les trois ecrans du registre (dashboard, charges, paiements) sont exclus :
       ils portent deja .reg, dessine par registre.css, charge apres cette
       feuille. Les exclure evite une seconde source de verite. */
    main table:not(.reg) {
        border-collapse: collapse;
        color: <?= $encre ?>;
    }

    /* L'en-tete etait un aplat gris avec un border-b : sur papier il devient
       une simple ligne de titrage, et l'accent terracotta passe en filet sous
       le tableau. */
    main table:not(.reg) thead {
        background: transparent;
        color: #6E6758;
    }

    main table:not(.reg) thead th {
        font-size: 10px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: .08em;
        border-bottom: 1px solid rgba(25, 23, 19, .32);
    }

    /* Les intitules courts (« Montant dû », « Statut ») se coupaient en deux
       lignes : l'interlettrage de 0.14em suffisait a faire deborder la colonne.
       On garantit une seule ligne au-dela de sm, ou le tableau a la largeur
       pour. En dessous, la colonne est trop etroite et la forcer sur une ligne
       ajouterait du debordement horizontal — un titre fracture vaut mieux
       qu'une colonne tronquee. */
    @media (min-width: 640px) {
        main table:not(.reg) thead th { white-space: nowrap; }
    }

    /* Filet de corps : le divide-slate-100 traçait un bleu de 1px entre chaque
       ligne, visible des que le tableau sortait du fond blanc. */
    main table:not(.reg) tbody { border-bottom: 1px solid rgba(25, 23, 19, .32); }

    main table:not(.reg) tbody td {
        border-bottom: 1px solid rgba(25, 23, 19, .14);
        color: <?= $encre ?>;
    }

    main table:not(.reg) tbody tr:hover td { background: rgba(156, 59, 34, .05); }

    main table:not(.reg) tbody tr:last-child td { border-bottom: 0; }

    /* Le lien de la derniere colonne (voir, modifier) est le seul element
       interactif d'une ligne : on le distingue par l'accent plutot que par un
       bouton, pour ne pas alourdir chaque ligne d'un pave. */
    main table:not(.reg) tbody a { color: <?= $terreCuite ?>; }
    main table:not(.reg) tbody a:hover { color: <?= $terreFonce ?>; }

    /* Les gris foncés restaient encre-lilas : sur papier, le texte courant
       comme les libellés se lisaient violacé, et c'était le dernier résidu
       visible du thème SaaS. On ferme la gamme 600 → 900 sur l'encre chaude.
       500, 400 et 300 sont déjà traités plus haut. */
    .papier .text-slate-900 { color: <?= $encre ?>; }
    .papier .text-slate-800 { color: #262218; }
    .papier .text-slate-700 { color: #38322A; }
    .papier .text-slate-600 { color: #5C5546; }

    /* Le texte secondaire : gris chaud, lisible sans peser. */
    .papier .text-slate-200 { color: #C8C0AC; }
    .papier .text-slate-100 { color: #DAD3C2; }

    /* Placeholders : ils restaient en slate-400 bleuté et se lisaient comme
       une valeur saisie, pas comme un exemple. */
    .papier .placeholder\:text-slate-400::placeholder { color: #8A8271; }
    .papier input::placeholder,
    .papier textarea::placeholder { color: #8A8271; opacity: 1; }

    /* --- Cartes ------------------------------------------------------------
       rounded-lg (8px) a ete choisi pour une interface SaaS. Sur papier les
       angles se resserrent a 3px : le rayon etait trop grand pour la densite
       du registre et lisait comme un composant interactif. */
    .papier .rounded-lg,
    .papier .rounded-xl,
    .papier .rounded-2xl { border-radius: 3px; }

    /* Les ombres portees disparaissent au profit d'un filet : sur fond creme
       une ombre diffuse donne un halo sale. On garde une ombre unique pour les
       surfaces qui doivent vraiment flotter (menus, tiroirs). */
    .papier .shadow,
    .papier .shadow-sm,
    .papier .shadow-md,
    .papier .shadow-lg { box-shadow: none; }

    .papier .shadow,
    .papier .shadow-sm { border: 1px solid rgba(25, 23, 19, .16); }

    .papier .dropdown,
    .papier [role="menu"] {
        box-shadow: 0 8px 24px rgba(25, 23, 19, .14);
        border: 1px solid rgba(25, 23, 19, .20);
    }

    /* --- Champs de saisie --------------------------------------------------
       Les champs etaient des boites blanches a coins ronds. Ils passent au
       filet seul, avec un fond papier legerement releve pour rester distinct du
       plan de la page. */
    .papier input:not([type="checkbox"]):not([type="radio"]),
    .papier select,
    .papier textarea {
        background: #F7F4ED;
        border: 1px solid rgba(25, 23, 19, .22);
        border-radius: 3px;
        box-shadow: none;
    }

    .papier input:not([type="checkbox"]):not([type="radio"]):focus,
    .papier select:focus,
    .papier textarea:focus {
        border-color: <?= $terreCuite ?>;
        background: #FBF9F4;
    }

    .papier .bg-sky-600\/90 { background-color: rgba(156, 59, 34, .92); }

    /* --- Le rail ----------------------------------------------------------
       Le rail sombre des departs est concu pour un site bleu nuit. Sur fond
       papier il devient un bloc lourd sans raison : on le ramene a la meme
       matiere que la page, avec un filet pour seul separateur. */
    .papier #nav-drawer {
        background: <?= $papier ?>;
        color: #6E6758;
        border-right: 1px solid rgba(25, 23, 19, .32);
    }

    .papier #nav-drawer > div:first-child {
        background: transparent;
        border-bottom: 1px solid rgba(25, 23, 19, .14);
    }

    .papier #nav-drawer nav a {
        color: #6E6758;
        border-radius: 0;
        border-left: 2px solid transparent;
        transition: color 150ms ease-out, background-color 150ms ease-out;
    }

    .papier #nav-drawer nav a:hover {
        background: rgba(156, 59, 34, .10);
        color: #191713;
        transform: none;
    }

    .papier #nav-drawer nav a[aria-current="page"] {
        background: transparent;
        color: #191713;
        font-weight: 500;
        border-left-color: <?= $terreCuite ?>;
        box-shadow: none;
    }

    .papier #nav-drawer > div:last-child {
        border-top: 1px solid rgba(25, 23, 19, .14);
    }

    .papier #nav-drawer .avatar-panneau {
        background: rgba(25, 23, 19, .06);
        border-color: rgba(25, 23, 19, .32);
        color: #191713;
    }

    /* Le nom etait en text-white, prevu pour un rail sombre : sur fond papier
       il devient invisible. L'identite doit rester lisible, c'est la seule
       correction qui n'est pas purement esthetique. */
    .papier #nav-drawer .nom-utilisateur { color: #191713; }
    .papier #nav-drawer .email-utilisateur { color: #6E6758; }

    .papier #nav-drawer a[href$="logout.php"] {
        color: #6E6758;
        border-color: rgba(25, 23, 19, .32);
    }

    .papier #nav-drawer a[href$="logout.php"]:hover {
        color: <?= $terreCuite ?>;
        background: rgba(156, 59, 34, .10);
        border-color: <?= $terreCuite ?>;
    }

    /* Le badge de role garde sa couleur semantique : elle porte une
       information (qui est connecte), pas une decoration. Le badge d'origine,
       en revanche, etait une pastille bleue a contour vert-bleu qui n'avait
       aucun sens dans une gamme terre cuite : on le ramene au carre plein et
       au mot, comme les statuts du registre. */
    .papier #nav-drawer .badge-role {
        background: transparent;
        border: 0;
        padding: 0;
        border-radius: 0;
        font-family: 'IBM Plex Mono', monospace;
        font-size: 9.5px;
        letter-spacing: .12em;
        text-transform: uppercase;
    }
</style>