<?php
/**
 * Session, authentification et contrôle d'accès par rôle.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

const ROLES_VALIDES = ['ADMIN', 'SYNDIC', 'PROPRIETAIRE'];

/**
 * Construit une URL absolue vers un fichier de l'application.
 * Indispensable pour les pages situées dans des sous-dossiers (admin/, proprietaire/).
 */
function urlApp(string $chemin = ''): string
{
    static $prefixe = null;

    if ($prefixe === null) {
        $racine  = str_replace('\\', '/', dirname(__DIR__));
        $docRoot = str_replace('\\', '/', rtrim($_SERVER['DOCUMENT_ROOT'] ?? '', '/'));

        $prefixe = ($docRoot !== '' && strpos($racine, $docRoot) === 0)
            ? substr($racine, strlen($docRoot))
            : '';
    }

    return $prefixe . '/' . ltrim($chemin, '/');
}

/** Redirige vers une page de l'application et interrompt le script. */
function rediriger(string $chemin): void
{
    header('Location: ' . urlApp($chemin));
    exit;
}

function utilisateurConnecte(): ?array
{
    return $_SESSION['utilisateur'] ?? null;
}

function estConnecte(): bool
{
    return utilisateurConnecte() !== null;
}

/** Page d'accueil associée au rôle de l'utilisateur. */
function cheminAccueilParRole(string $role): string
{
    $accueil = [
        'ADMIN'        => 'admin/utilisateurs.php',
        'SYNDIC'       => 'dashboard.php',
        'PROPRIETAIRE' => 'proprietaire/mes-fiches.php',
    ];

    return $accueil[$role] ?? 'login.php';
}

/** Libellé, badge et description associés au rôle. */
function infosRole(string $role): array
{
    $roles = [
        'ADMIN'        => [
            'label'       => 'Administrateur',
            'badge'       => 'bg-rose-50 text-rose-700 border-rose-200',
            'description' => 'Gestion globale du système et des utilisateurs',
        ],
        'SYNDIC'       => [
            'label'       => 'Syndic',
            'badge'       => 'bg-sky-50 text-sky-700 border-sky-200',
            'description' => 'Gestion opérationnelle, lots, charges et finances',
        ],
        'PROPRIETAIRE' => [
            'label'       => 'Copropriétaire',
            'badge'       => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'description' => 'Consultation de lots, appels de fonds et réclamations',
        ],
    ];

    return $roles[$role] ?? [
        'label'       => $role,
        'badge'       => 'bg-slate-100 text-slate-600 border-slate-200',
        'description' => 'Accès standard',
    ];
}

/** Initiales affichées dans les avatars. */
function initiales(string $nom, string $prenom): string
{
    return mb_strtoupper(mb_substr($prenom, 0, 1) . mb_substr($nom, 0, 1));
}

function exigerConnexion(): void
{
    if (!estConnecte()) {
        rediriger('login.php?erreur=connexion_requise');
    }
}

/** Réserve la page aux rôles fournis ; les autres utilisateurs sont renvoyés vers leur espace. */
function exigerRole(array $roles): void
{
    exigerConnexion();

    if (!in_array(utilisateurConnecte()['role'], $roles, true)) {
        rediriger(cheminAccueilParRole(utilisateurConnecte()['role']));
    }
}

/** Ouvre la session applicative après vérification des identifiants. */
function connecterUtilisateur(array $utilisateur): void
{
    session_regenerate_id(true);

    $_SESSION['utilisateur'] = [
        'id'                => (int) $utilisateur['id'],
        'nom'               => $utilisateur['nom'],
        'prenom'            => $utilisateur['prenom'],
        'email'             => $utilisateur['email'],
        'role'              => $utilisateur['role'],
        'coproprietaire_id' => isset($utilisateur['coproprietaire_id']) ? (int) $utilisateur['coproprietaire_id'] : null,
    ];
}

function deconnecter(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }

    session_destroy();
}

/**
 * Jeton anti-falsification de requête cross-site, créé à la première ouverture
 * de formulaire et valable toute la session.
 */
function jetonCSRF(): string
{
    if (empty($_SESSION['csrf_jeton'])) {
        $_SESSION['csrf_jeton'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_jeton'];
}

/** Champ masqué à insérer dans tout formulaire qui écrit en base. */
function champCSRF(): string
{
    return '<input type="hidden" name="_csrf" value="' . htmlspecialchars(jetonCSRF(), ENT_QUOTES) . '">';
}

/**
 * Coupe court d'une soumission dont le jeton manque ou ne correspond pas :
 * sans lui, une page externe pourrait faire créer un compte administrateur
 * par un administrateur déjà connecté.
 */
function exigerCSRF(): void
{
    $fourni = (string) ($_POST['_csrf'] ?? '');

    if ($fourni === '' || !hash_equals(jetonCSRF(), $fourni)) {
        http_response_code(403);
        exit('Votre session a expiré ou le formulaire a été altéré. Rechargez la page et réessayez.');
    }
}
