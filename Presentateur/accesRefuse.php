<?php
/*
Rôle : présentateur de la page Accès refusé.
Vérifie la connexion puis affiche la page qui dit que l'utilisateur n'a pas le droit.
*/

// Vérifie que l'utilisateur est connecté
require __DIR__ . '/verifierconnexion.php';

require __DIR__ . '/../Vue/accesRefuse.php';
