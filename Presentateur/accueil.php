<?php
/*
Rôle : présentateur de l'accueil.
Envoie vers la connexion si personne n'est connecté, sinon vers la page d'accueil du rôle.
*/

// Page d'arrivée du site : on ouvre la session et on charge les droits
session_start();
require_once __DIR__ . '/../Model/Droits.php';

// Pas connecté : vers la connexion, sinon vers sa page d'accueil
if (empty($_SESSION['identifiant'])) {
    header('Location: index.php?page=connexion');
} else {
    header('Location: ' . Droits::pageAccueil());
}
exit;
