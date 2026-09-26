<?php
require_once __DIR__ . '/includes/auth.php';

deconnecter();

rediriger('login.php?deconnexion=1');
