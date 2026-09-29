<?php
/**
 * Thème sombre (includes/theme-sombre.php).
 *
 * Portée : .theme-sombre, posée sur le <main> par includes/header.php quand la
 * page déclare $themePage = 'sombre'. Rien d'autre n'est affected : les autres
 * pages restent claires, et retirer la classe suffit à revenir en arrière.
 *
 * Méthode : on redéfinit les utilitaires Tailwind À L'INTÉRIEUR de la portée
 * (`.theme-sombre .bg-white`), ce qui porte la spécificité à (0,2,0) contre
 * (0,1,0) pour Tailwind. Aucun !important n'est nécessaire — sauf sur les
 * variantes de survol, où l'on atteint (0,3,0) par construction.
 *
 * C'est un pis-aller assumé : la voie idiomatique serait d'ajouter des variantes
 * `dark:` au balisage, ce qui suppose de toucher chaque élément de chaque page.
 * Le remappage par jetons garde le balisage intact et réversible en un retrait.
 *
 * Les surfaces montent en luminance au lieu de porter une ombre : sur fond
 * sombre, shadow-sm est invisible et les bordures 1px redeviennent le seul
 * séparateur lisible.
 */
?>

<style>
    /* --- Jetons --------------------------------------------------------- */
    /* Noir profond mais jamais #000 : le noir absolu couplé à un blanc
       absolu provoque un effet de halo (halation) qui fait vibrer la
       typographie et fatigue sur une lecture prolongée. On s'arrête à un
       gris-noir froid et on descend la luminance du texte en conséquence. */
    .theme-sombre {
        --fond: #0b0b0d;
        --surface: #161619;
        --surface-haute: #1f1f23;
        --surface-active: #292930;
        --bordure: #2c2c33;
        --texte: #e6e6ea;
        --texte-doux: #c3c3ca;
        --texte-secondaire: #9b9ba4;
        --texte-tertiaire: #7c7c86;
        --accent: #4d94ff;
        --accent-fonce: #2f6fe4;
    }

    /* Fond de page : posé sur le <html>, il atteint toute la fenêtre, y compris
       sous la barre latérale et au-delà du contenu. */
    .theme-sombre,
    .theme-sombre .bg-slate-50\/70 {
        background-color: var(--fond);
    }

    /* Surfaces : cartes, panneaux, en-têtes de tableau, barre du haut */
    .theme-sombre .bg-white,
    .theme-sombre .bg-slate-50\/80 {
        background-color: var(--surface);
    }

    .theme-sombre .bg-slate-50 {
        background-color: var(--surface-haute);
    }

    .theme-sombre .bg-slate-100 {
        background-color: var(--surface-active);
    }

    /* Barre latérale : slate-900 tire vers le bleu et ne rejoignait pas le
       noir de la page. On le ramène au même neutre que le fond. */
    .theme-sombre .bg-slate-900 { background-color: #101013; }
    .theme-sombre .bg-slate-950\/40 { background-color: #0e0e11; }
    .theme-sombre .text-slate-300 { color: #b4b4bd; }
    .theme-sombre .text-slate-400 { color: #7c7c86; }
    .theme-sombre .text-slate-800 { color: var(--texte); }
    .theme-sombre .hover\:bg-slate-800:hover { background-color: #1d1d22; }
    .theme-sombre .border-slate-800 { border-color: #24242a; }
    .theme-sombre .text-slate-900 { color: var(--texte); }

    /* Typographie */
    .theme-sombre .text-slate-900 { color: var(--texte); }
    .theme-sombre .text-slate-700 { color: var(--texte-doux); }
    .theme-sombre .text-slate-600 { color: var(--texte-doux); }
    .theme-sombre .text-slate-500 { color: var(--texte-secondaire); }
    .theme-sombre .text-slate-400 { color: var(--texte-tertiaire); }

    /* Bordures : elles remplacent les ombres, invisibles sur fond noir */
    /* Séparation des lignes de tableau. C'est LE point critique d'un thème
       sombre sur des données : en clair la bordure était à peine visible,
       son équivalent sombre l'est encore moins et les chiffres fusionnent en
       colonne illisible. On la remonte juste assez pour lire une ligne sans
       tracer une grille. */
    .theme-sombre .divide-slate-100 > * + * {
        border-color: #2a2a31;
    }

    .theme-sombre .border-slate-200,
    .theme-sombre .border-slate-200\/70,
    .theme-sombre .ring-slate-200\/80 {
        border-color: var(--bordure);
        --tw-ring-color: var(--bordure);
    }

    /* Ombres : supprimées. Une ombre portée sur fond noir ne se voit pas et
       coûtent un repaint inutile ; la bordure fait le même travail. */
    .theme-sombre .shadow-sm,
    .theme-sombre .shadow,
    .theme-sombre .shadow-md,
    .theme-sombre .shadow-lg {
        box-shadow: none;
    }

    /* Survol : en thème sombre, survoler éclaircit la surface (élévation),
       et non l'inverse comme en thème clair. */
    .theme-sombre .hover\:bg-slate-50\/70:hover,
    .theme-sombre .hover\:bg-slate-50\/80:hover {
        background-color: var(--surface-haute);
    }

    .theme-sombre .active\:bg-slate-100:active {
        background-color: var(--surface-active);
    }

    /* Puce d'icône des KPI : survol teinté bleu, mais dans une gamme lisible
       sur fond sombre au lieu du sky-50 pastel du thème clair. */
    .theme-sombre .group:hover .group-hover\:bg-sky-50 {
        background-color: #16243a;
    }

    .theme-sombre .group:hover .group-hover\:text-sky-600 {
        color: #7cb0f5;
    }

    .theme-sombre .group:hover .group-hover\:ring-sky-200 {
        --tw-ring-color: #2b3f5c;
    }

    /* Couleurs sémantiques : éclaircies, sinon le contraste sur fond noir
       tombe sous le seuil de lecture. */
    .theme-sombre .text-emerald-600 { color: #34d399; }
    .theme-sombre .text-rose-600 { color: #f87171; }
    .theme-sombre .text-amber-600 { color: #fbbf24; }
    .theme-sombre .text-sky-600,
    .theme-sombre .text-sky-700 { color: #7cb0f5; }
    .theme-sombre .text-sky-400 { color: #7cb0f5; }

    /* Pastilles d'état : les fonds pastels du thème clair sont illisibles sur
       noir et formeraient une tache claire au milieu de la page. */
    .theme-sombre .bg-emerald-50 { background-color: #0d2a1e; }
    .theme-sombre .text-emerald-700 { color: #6ee7b7; }
    .theme-sombre .ring-emerald-200\/70 { --tw-ring-color: #1d5c40; }

    .theme-sombre .bg-rose-50 { background-color: #2d1518; }
    .theme-sombre .text-rose-700 { color: #fca5a5; }
    .theme-sombre .ring-rose-200\/70 { --tw-ring-color: #6b2733; }

    /* --- Chrome : le badge de rôle et l'avatar -------------------------
       Ces deux éléments étaient les seules zones claires restantes après le
       passage au thème sombre : le badge de rôle arrive du tableau
       infosRole() (includes/auth.php) sous forme de classes Tailwind, et
       l'avatar est peint en bg-slate-200. Ni l'un ni l'autre n'est utilisé
       dans le contenu, on les traite donc ici plutôt qu'au cas par cas. */
    .theme-sombre .bg-sky-50 { background-color: #16243a; }
    .theme-sombre .border-sky-200,
    .theme-sombre .border-sky-200\/70 { border-color: #2b3f5c; }
    .theme-sombre .text-sky-700 { color: #7cb0f5; }

    .theme-sombre .bg-slate-200 { background-color: #2a2a31; }
    .theme-sombre .border-slate-300 { border-color: #3a3a42; }

    /* Bouton d'action : le bleu de la référence, plus lumineux que sky-600 */
    .theme-sombre .bg-sky-600 { background-color: var(--accent-fonce); }
    .theme-sombre .hover\:bg-sky-700:hover { background-color: var(--accent); }

    /* Bannière d'erreur base de données */
    .theme-sombre .bg-amber-50 { background-color: #2a2317; }
    .theme-sombre .text-amber-800 { color: #fcd34d; }
    .theme-sombre .text-amber-700 { color: #fbbf24; }
    .theme-sombre .bg-amber-100 { background-color: #3a2f18; }
    .theme-sombre .border-amber-200 { border-color: #4a3b1c; }

    /* Le survol des lignes de tableau passe par .hover\:bg-slate-50/80, traité
       plus haut. Les anneaux de focus ne sont volontairement pas remappés :
       ils garantissent la navigation clavier, le seul repère non visuel. */
</style>
