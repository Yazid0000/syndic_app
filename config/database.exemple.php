<?php
/**
 * GABARIT de configuration. Copier en config/database.php et adapter.
 *
 *   cp config/database.exemple.php config/database.php
 *
 * Le fichier database.php est ignore par git : il porte les identifiants de
 * connexion, qui ne doivent pas etre versionnes. Seul ce gabarit est suivi.
 */

define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'syndic_db');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

/**
 * Affiche le detail technique des erreurs a l'ecran : mettre a true pour
 * diagnostiquer, remettre a false des la mise en service. Les messages PDO
 * revelent la structure des tables.
 */
define('APP_DEBUG', false);

function getPDO(): PDO {
    static $pdo = null;

    if ($pdo === null) {
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', DB_HOST, DB_PORT, DB_NAME, DB_CHARSET);
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            error_log('Erreur de connexion BDD : ' . $e->getMessage());
            die('Une erreur est survenue lors de la connexion a la base de donnees.');
        }
    }

    return $pdo;
}