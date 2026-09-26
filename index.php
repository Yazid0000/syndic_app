<?php
require_once __DIR__ . '/includes/auth.php';

if (!estConnecte()) {
    rediriger('login.php');
}

rediriger(cheminAccueilParRole(utilisateurConnecte()['role']));