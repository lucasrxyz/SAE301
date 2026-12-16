<?php
/*
Rôle : présentateur de la gestion des campagnes de saisie.
*/

require __DIR__ . '/verifierconnexion.php';
require_once __DIR__ . '/../Model/Campagne.php';

Droits::exiger('gerer_personnel');

$campagneModele = new Campagne($pdo);
$erreurCampagne = '';
$messageCampagne = '';
$nom = trim($_POST['nom'] ?? '');
$dateDebut = $_POST['date_debut'] ?? '';
$dateFin = $_POST['date_fin'] ?? '';

if (isset($_GET['resultat'])) {
    $messages = [
        'creee' => 'La campagne a été créée.',
        'ouvert' => 'La campagne a été ouverte.',
        'ferme' => 'La campagne a été fermée.'
    ];
    $messageCampagne = $messages[$_GET['resultat']] ?? '';
}

if (isset($_POST['creer'])) {
    $debutValide = DateTime::createFromFormat('!Y-m-d', $dateDebut);
    $finValide = DateTime::createFromFormat('!Y-m-d', $dateFin);
    $longueurNom = preg_match_all('/./us', $nom);

    if ($nom === '' || $longueurNom === false) {
        $erreurCampagne = 'Veuillez saisir le nom de la campagne.';
    } elseif ($longueurNom > 100) {
        $erreurCampagne = 'Le nom de la campagne ne doit pas dépasser 100 caractères.';
    } elseif (
        !$debutValide
        || $debutValide->format('Y-m-d') !== $dateDebut
        || !$finValide
        || $finValide->format('Y-m-d') !== $dateFin
        || $dateFin < $dateDebut
    ) {
        $erreurCampagne = 'Veuillez saisir une période valide.';
    } else {
        $campagneModele->creer($nom, $dateDebut, $dateFin);
        header('Location: index.php?page=gererCampagnes&resultat=creee');
        exit;
    }
}

if (isset($_POST['changer_statut'])) {
    $idCampagne = filter_var($_POST['id_campagne'] ?? null, FILTER_VALIDATE_INT);
    $statut = $_POST['statut'] ?? '';
    $campagne = $idCampagne === false ? null : $campagneModele->trouver($idCampagne);

    if (!$campagne) {
        $erreurCampagne = 'Cette campagne n’existe pas.';
    } elseif (!in_array($statut, [Campagne::OUVERTE, Campagne::FERMEE], true)) {
        $erreurCampagne = 'Action de campagne invalide.';
    } else {
        try {
            $campagneModele->changerStatut($idCampagne, $statut);
            header('Location: index.php?page=gererCampagnes&resultat=' . ($statut === Campagne::OUVERTE ? 'ouvert' : 'ferme'));
            exit;
        } catch (DomainException $erreur) {
            $erreurCampagne = $erreur->getMessage();
        } catch (PDOException $erreur) {
            if ($erreur->getCode() === '23505') {
                $erreurCampagne = 'Une autre campagne est déjà ouverte.';
            } else {
                throw $erreur;
            }
        }
    }
}

$campagnes = $campagneModele->lister();
require __DIR__ . '/../Vue/gererCampagnes.php';
