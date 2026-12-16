<?php
/*
Rôle : présentateur de la gestion des campagnes de saisie.
*/

require __DIR__ . '/verifierconnexion.php';
require_once __DIR__ . '/../Model/Campagne.php';

Droits::exiger('gerer_personnel');

$campagneModele = new Campagne($pdo);
$idCompte = $_SESSION['id_compte'];
$peutRouvrir = Droits::verifier('rouvrir_campagne'); // administrateur fonctionnel uniquement
$erreurCampagne = '';
$messageCampagne = '';
$nom = trim($_POST['nom'] ?? '');
$dateDebut = $_POST['date_debut'] ?? '';
$dateFin = $_POST['date_fin'] ?? '';

if (isset($_GET['resultat'])) {
    $messages = [
        'creee' => 'La campagne a été créée.',
        'ouvert' => 'La campagne a été ouverte.',
        'ferme' => 'La campagne a été fermée.',
        'rouvert' => 'La campagne a été rouverte.'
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
            $campagneModele->changerStatut($idCampagne, $statut, $idCompte);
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

if (isset($_POST['rouvrir'])) {
    // Seul l'administrateur fonctionnel peut rouvrir une campagne clôturée
    Droits::exiger('rouvrir_campagne');

    $idCampagne = filter_var($_POST['id_campagne'] ?? null, FILTER_VALIDATE_INT);
    $motif = trim($_POST['motif'] ?? '');
    $longueurMotif = preg_match_all('/./us', $motif);

    if ($idCampagne === false || !$campagneModele->trouver($idCampagne)) {
        $erreurCampagne = 'Cette campagne n’existe pas.';
    } elseif ($motif === '' || $longueurMotif === false) {
        $erreurCampagne = 'Veuillez indiquer le motif de la réouverture.';
    } elseif ($longueurMotif > 500) {
        $erreurCampagne = 'Le motif ne doit pas dépasser 500 caractères.';
    } else {
        try {
            $campagneModele->rouvrir($idCampagne, $idCompte, $motif);
            header('Location: index.php?page=gererCampagnes&resultat=rouvert');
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

// Historique des actions de chaque campagne (ouverture, fermeture, réouverture)
$journaux = [];
foreach ($campagnes as $campagne) {
    $journaux[$campagne['id_campagne']] = $campagneModele->journal($campagne['id_campagne']);
}

require __DIR__ . '/../Vue/gererCampagnes.php';