<?php
require_once __DIR__ . '/auth.php';

$utilisateur = utilisateurConnecte();
$role = $utilisateur['role'] ?? null;

if (!isset($pageTitle)) {
    $pageTitle = 'Kopilot - Gestion de Copropriété';
}

$currentScript = basename($_SERVER['PHP_SELF'] ?? '');
$nomComplet = trim(($utilisateur['prenom'] ?? '') . ' ' . ($utilisateur['nom'] ?? '')) ?: 'Invité';
$lienAccueil = $role ? cheminAccueilParRole($role) : 'login.php';

// Rubriques de gestion partagées par le syndic et l'administrateur
$navGestion = [
    ['href' => 'immeubles.php', 'label' => 'Immeubles', 'icon' => 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4'],
    ['href' => 'coproprietaires.php', 'label' => 'Copropriétaires', 'icon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z'],
    ['href' => 'lots.php', 'label' => 'Lots', 'icon' => 'M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z'],
    ['href' => 'charges.php', 'label' => 'Charges / Dépenses', 'icon' => 'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z'],
    ['href' => 'appels-fonds.php', 'label' => 'Appels de fonds', 'icon' => 'M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l4-2 4 2 4-2 4 2z'],
    ['href' => 'paiements.php', 'label' => 'Paiements', 'icon' => 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
    ['href' => 'documents.php', 'label' => 'Documents', 'icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
    ['href' => 'reclamations.php', 'label' => 'Réclamations', 'icon' => 'M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z']
];

// Première entrée de menu selon le profil connecté
$navAccueil = [
    'ADMIN'        => ['href' => 'admin/utilisateurs.php', 'label' => 'Gestion des utilisateurs', 'icon' => 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z'],
    'SYNDIC'       => ['href' => 'dashboard.php', 'label' => 'Tableau de bord', 'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
    'PROPRIETAIRE' => ['href' => 'proprietaire/mes-fiches.php', 'label' => 'Mon espace propriétaire', 'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
];

// Liens de navigation du rôle PROPRIETAIRE.
// Les cibles viennent de la cartographie partagée (includes/espace-proprietaire.php) :
// plus d'ancres ni d'arbitrage d'onglet côté client. L'entrée active se décide
// au rendu, en comparant le script courant au fichier de l'écran.
require_once __DIR__ . '/espace-proprietaire.php';

$accueilProprietaire = $navAccueil['PROPRIETAIRE']['href'] ?? '';

$navProprietaire = [];
foreach (ongletsEspace() as $ecran) {
    $href = 'proprietaire/' . $ecran['fichier'];

    /* L'accueil de l'espace est déjà la première entrée du menu, via $navAccueil.
       Le rajouter ici produirait deux liens vers la même page — c'est le rôle
       de l'accueil que d'être l'entrée « Mon espace propriétaire ».
       On compare les URL plutôt que d'écarter la clé 'overview' en dur : si
       l'accueil change un jour, le menu reste sans doublon. */
    if ($href === $accueilProprietaire) {
        continue;
    }

    $navProprietaire[] = [
        'href'  => $href,
        'label' => $ecran['menu'],
        'icon'  => $ecran['icone'],
    ];
}

$navItems = isset($navAccueil[$role]) ? [$navAccueil[$role]] : [];

if (in_array($role, ['ADMIN', 'SYNDIC'], true)) {
    $navItems = array_merge($navItems, $navGestion);
} elseif ($role === 'PROPRIETAIRE') {
    $navItems = array_merge($navItems, $navProprietaire);
}

// États visuels d'une entrée du menu latéral (repris par la synchronisation d'onglet côté client)
// min-h-11 (44px) sous lg : cible tactile minimale. lg:min-h-0 rend au menu sa
// compacité d'origine dès que la souris reprend la main.
$classeLienBase = 'flex items-center gap-3 px-3.5 py-2.5 min-h-11 lg:min-h-0 rounded-lg transition duration-150 ease-out active:scale-[0.98] ';
$classeLienActif = $classeLienBase . 'bg-sky-600 text-white shadow-sm';
$classeLienInactif = $classeLienBase . 'hover:bg-slate-800 hover:text-white hover:translate-x-0.5 text-slate-400';

/* Thème de page : une page déclare $themePage = 'sombre' avant d'inclure ce
   fichier, et reçoit la classe de portée correspondante sur le <main>. Le fond
   doit atteindre les bords de la fenêtre : c'est pourquoi la classe est posée
   sur le conteneur de défilement et non sur le contenu. */
$themePage = $themePage ?? '';
$estSombre = $themePage === 'sombre';
?>
<!DOCTYPE html>
<html lang="fr" class="h-full<?= $estSombre ? ' theme-sombre' : '' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600&family=Inter+Tight:wght@400;500;600&family=Newsreader:opsz,wght@6..72,400;6..72,500;6..72,600&display=swap" rel="stylesheet">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <?php
    require_once __DIR__ . '/tailwind.php';
    require_once __DIR__ . '/motion.php';
    require_once __DIR__ . '/responsive.php';
    require_once __DIR__ . '/recherche.php';

    /* Palette papier : universelle, elle remplace le bleu SaaS sur tous les
       ecrans. Chargee ici plutot que page par page pour qu'aucune ne puisse
       en rester exclue par oubli. */
    require_once __DIR__ . '/palette-papier.php';

    /* Surcouche d'un seul ecran : see registre.css.
       Un .css produit un <link>, un .php est inclus : une surcouche a besoin
       de variables et de selecteurs scopes, pas seulement de regles. */
    if (isset($feuilleSurcouche)) {
        if (str_ends_with($feuilleSurcouche, '.php')) {
            require_once __DIR__ . '/../' . $feuilleSurcouche;
        } else {
            echo '<link rel="stylesheet" href="' . htmlspecialchars(urlApp($feuilleSurcouche)) . '">';
        }
    }

    /* Le thème est chargé seulement si la page le demande : la feuille
       sombre redéfinit des utilitaires du CDN, inutile de la payer partout. */
    if ($estSombre) {
        require_once __DIR__ . '/theme-sombre.php';
    }

    /* Marque : un carré plein et le mot, sans pastille ni icône. Les styles
       vivent ici, pas dans une feuille de page, pour que les 20 écrans qui
       partagent cette coque ne perdent pas leur logo si une page charge
       ensuite sa propre surcouche. */
    ?>
    <style>
        .carreau-logo {
            display: block;
            width: 9px;
            height: 9px;
            background: #9C3B22;
            flex-shrink: 0;
        }
        .logo-kopilot {
            font-family: 'Newsreader', Georgia, serif;
            font-size: 19px;
            font-weight: 600;
            letter-spacing: -.01em;
        }
        .point-logo { color: #9C3B22; }
    </style>
</head>
<body class="papier h-full flex flex-col text-slate-800 antialiased font-sans">
    <!-- Fond du tiroir : sous lg seule la navigation est visible une fois ouverte.
         Déclenché au pointerdown (réponse immédiate) et non au click. -->
    <div id="nav-backdrop" class="nav-backdrop fixed inset-0 z-40 bg-slate-900/60 lg:hidden" aria-hidden="true"></div>

    <div class="min-h-full flex flex-col lg:flex-row">
        <aside id="nav-drawer" inert class="nav-drawer fixed inset-y-0 left-0 z-50 flex w-[85%] max-w-xs flex-col bg-slate-900 text-slate-300 lg:sticky lg:top-0 lg:z-auto lg:h-screen lg:w-64 lg:max-w-none lg:shrink-0 lg:translate-x-0 lg:overflow-y-auto" aria-label="Navigation principale">
            <!-- En-tête du tiroir : fermé au pointerdown, le clic natif du lien
                étant retardé d'environ 300ms sur certains navigateurs mobiles. -->
            <div class="pt-safe h-14 shrink-0 lg:h-16 flex items-center justify-between px-4 lg:px-6 bg-slate-950/40 border-b border-slate-800">
                <a href="<?= urlApp($lienAccueil) ?>" class="flex items-center gap-2.5 logo-kopilot">
                    <span class="carreau-logo" aria-hidden="true"></span>
                    <span class="tracking-tight">Kopilot<span class="point-logo">.</span></span>
                </a>
                <button type="button" data-nav-close
                        class="inline-flex lg:hidden items-center justify-center w-11 h-11 -mr-2 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 transition-colors duration-150"
                        aria-label="Fermer le menu">
                    <svg class="pointer-events-none w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <nav class="flex-1 px-4 py-5 space-y-1 text-sm font-medium">
                <?php foreach ($navItems as $item):
                    // Entrée active décidée au rendu : l'écran courant est un fichier,
                    // plus une ancre que seul le client pouvait interpréter.
                    $isActive = $currentScript === basename($item['href'])
                        || ($item['href'] === 'charges.php' && $currentScript === 'depenses.php');
                ?>
                    <a href="<?= urlApp($item['href']) ?>"<?= $isActive ? ' aria-current="page"' : '' ?> class="<?= $isActive ? $classeLienActif : $classeLienInactif ?>">
                        <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="<?= $item['icon'] ?>"/>
                        </svg>
                        <span><?= $item['label'] ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>

            <!-- Tiroir de navigation : ouverture, fermeture, restitution du focus.
                 Les fermetures partent de pointerdown : le clic natif arrive environ
                 300 ms plus tard sur certains navigateurs mobiles et laisserait
                 l'écran figé entre-temps. -->
            <script>
                (() => {
                    const demarrer = () => {
                        const tiroir = document.getElementById('nav-drawer');
                        const fond = document.getElementById('nav-backdrop');
                        const bouton = document.getElementById('nav-toggle');

                        if (!tiroir || !fond || !bouton) {
                            return;
                        }

                        const ecranLarge = window.matchMedia('(min-width: 1024px)');
                        let ouvert = false;

                        const rendre = () => {
                            tiroir.classList.toggle('is-open', ouvert);
                            fond.classList.toggle('is-open', ouvert);
                            bouton.setAttribute('aria-expanded', String(ouvert));
                            /* inert plutôt que visibility ou aria-hidden : la navigation
                               cachée resterait atteignable au Tab dans les deux autres cas,
                               et un pointerdown traverserait un simple aria-hidden. */
                            tiroir.toggleAttribute('inert', !ouvert && !ecranLarge.matches);
                            document.documentElement.classList.toggle('nav-ouverte', ouvert);
                        };

                        const ouvrir = () => {
                            ouvert = true;
                            rendre();
                        };

                        const fermer = (reprendreLeFocus) => {
                            ouvert = false;
                            rendre();
                            if (reprendreLeFocus) {
                                bouton.focus();
                            }
                        };

                        const basculer = () => (ouvert ? fermer(false) : ouvrir());

                        bouton.addEventListener('pointerdown', basculer);
                        /* Le bouton reste focusable : sans activation clavier dédiée,
                           Entrée et Espace ne feraient rien, l'ouverture étant branchée
                           sur pointerdown. */
                        bouton.addEventListener('keydown', (evenement) => {
                            if (evenement.key === 'Enter' || evenement.key === ' ') {
                                evenement.preventDefault();
                                basculer();
                            }
                        });

                        fond.addEventListener('pointerdown', () => fermer(false));

                        /* Balayage vers la gauche pour refermer. Le panneau suit le doigt :
                           sans ça, le glissement ne ferait qu'enclencher une fermeture
                           d'un coup, ce qui paraît cassé à côté du geste natif.
                           transform étant écrit en direct, la classe is-dragging coupe la
                           transition le temps de la traction. */
                        let x0 = 0;
                        let y0 = 0;
                        let gesteHorizontal = false;

                        const relacherLeGeste = () => {
                            gesteHorizontal = false;
                            tiroir.classList.remove('is-dragging');
                            tiroir.style.transform = '';
                        };

                        tiroir.addEventListener('touchstart', (evenement) => {
                            x0 = evenement.touches[0].clientX;
                            y0 = evenement.touches[0].clientY;
                            gesteHorizontal = false;
                        }, { passive: true });

                        tiroir.addEventListener('touchmove', (evenement) => {
                            const dx = evenement.touches[0].clientX - x0;
                            const dy = evenement.touches[0].clientY - y0;
                            if (!gesteHorizontal && dx < -12 && Math.abs(dx) > Math.abs(dy) * 1.5) {
                                gesteHorizontal = true;
                                tiroir.classList.add('is-dragging');
                            }
                            if (gesteHorizontal) {
                                /* preventDefault est le seul moyen d'empêcher le défilement
                                   vertical de s'emparer du geste. */
                                evenement.preventDefault();
                                tiroir.style.transform = 'translateX(' + Math.min(0, dx) + 'px)';
                            }
                        }, { passive: false });

                        tiroir.addEventListener('touchend', (evenement) => {
                            /* Un tap simple doit continuer d'activer le lien touché. */
                            if (!gesteHorizontal) {
                                return;
                            }
                            const aPasseLeSeuil = evenement.changedTouches[0].clientX - x0 <= -60;
                            relacherLeGeste();
                            if (aPasseLeSeuil) {
                                fermer(true);
                            }
                        }, { passive: true });

                        tiroir.addEventListener('touchcancel', relacherLeGeste, { passive: true });

                        tiroir.querySelectorAll('[data-nav-close]').forEach((boutonFermer) => {
                            boutonFermer.addEventListener('pointerdown', () => fermer(true));
                        });

                        document.addEventListener('keydown', (evenement) => {
                            if (evenement.key === 'Escape' && ouvert) {
                                fermer(true);
                            }
                        });

                        /* Choisir une entrée referme le tiroir : sinon il masquerait la page
                           que le lien vient d'ouvrir. */
                        tiroir.querySelectorAll('nav a').forEach((lien) => {
                            lien.addEventListener('click', () => {
                                if (ouvert) {
                                    fermer(false);
                                }
                            });
                        });

                        ecranLarge.addEventListener('change', () => {
                            ouvert = false;
                            rendre();
                        });

                        rendre();
                    };

                    if (document.readyState === 'loading') {
                        document.addEventListener('DOMContentLoaded', demarrer);
                    } else {
                        demarrer();
                    }
                })();
            </script>

            <div class="shrink-0 p-4 pb-safe border-t border-slate-800">
                <div class="flex items-center gap-3">
                    <div class="avatar-panneau w-10 h-10 rounded-full bg-slate-800 border border-slate-700 flex items-center justify-center text-sm font-semibold text-slate-100 flex-shrink-0">
                        <?= htmlspecialchars(initiales($utilisateur['nom'] ?? '', $utilisateur['prenom'] ?? '')) ?>
                    </div>
                    <div class="min-w-0">
                        <p class="nom-utilisateur text-sm font-semibold text-white truncate"><?= htmlspecialchars($nomComplet) ?></p>
                        <p class="email-utilisateur text-xs text-slate-400 truncate"><?= htmlspecialchars($utilisateur['email'] ?? '') ?></p>
                    </div>
                </div>

                <span class="badge-role mt-3 inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium border <?= infosRole($role ?? '')['badge'] ?>">
                    <?= htmlspecialchars(infosRole($role ?? '')['label']) ?>
                </span>

                <a href="<?= urlApp('logout.php') ?>" class="mt-3 min-h-11 lg:min-h-0 flex items-center justify-center gap-1.5 w-full px-3 py-2.5 rounded-lg text-sm font-semibold text-rose-300 border border-rose-500/30 hover:bg-rose-500/10 transition duration-150 ease-out active:scale-[0.97]">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                    </svg>
                    Déconnexion
                </a>
            </div>
        </aside>

        <div class="flex-1 flex flex-col min-w-0">
            <!-- La barre tient le hamburger : sous lg c'est le seul accès au menu.
                 Sa hauteur est minimale et non fixe pour absorber le pt-safe. -->
            <header class="barre-haut pt-safe min-h-14 lg:min-h-16 bg-white border-b border-slate-200 px-3 lg:px-6 flex items-center gap-2 sticky top-0 z-30 shadow-sm">
                <button type="button" id="nav-toggle"
                        class="lg:hidden -ml-1.5 inline-flex items-center justify-center w-11 h-11 rounded-lg text-slate-600 hover:bg-slate-100 hover:text-slate-900 transition-colors duration-150 ease-out active:scale-[0.96]"
                        aria-label="Ouvrir le menu" aria-controls="nav-drawer" aria-expanded="false">
                    <svg class="pointer-events-none w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
                <h1 class="flex-1 min-w-0 truncate text-base lg:text-lg font-semibold text-slate-900"><?= htmlspecialchars($pageTitle) ?></h1>
                <div class="flex items-center gap-2 lg:gap-3 shrink-0">
                    <div class="text-right hidden md:block">
                        <span class="block text-xs font-semibold text-slate-800"><?= htmlspecialchars($nomComplet) ?></span>
                        <span class="block text-xs text-slate-500"><?= htmlspecialchars(infosRole($role ?? '')['label']) ?></span>
                    </div>
                    <div class="avatar-barre w-9 h-9 lg:w-8 lg:h-8 rounded-full bg-slate-200 border border-slate-300 flex items-center justify-center font-medium text-slate-700 text-sm lg:text-xs">
                        <?= htmlspecialchars(initiales($utilisateur['nom'] ?? '', $utilisateur['prenom'] ?? '')) ?>
                    </div>
                </div>
            </header>

            <main class="surface-page flex-1 p-4 sm:p-6 lg:p-8 bg-slate-50 overflow-y-auto animate-page-in">
