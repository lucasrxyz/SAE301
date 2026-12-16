<?php
/*
Rôle : présentateur de l'import des publications depuis un fichier BibTeX.
*/

require __DIR__ . '/verifierconnexion.php';
require_once __DIR__ . '/../Model/Personnel.php';
require_once __DIR__ . '/../Model/importerBibtex.php';
require_once __DIR__ . '/../Model/Campagne.php';

Droits::exiger('declarer_activite');

$personnelModele = new Personnel($pdo);
$bibtexModele = new ImporterBibtex($pdo);
$campagneModele = new Campagne($pdo);
$campagneOuverte = $campagneModele->ouverte() !== null;
$peutChoisirPersonnel = Droits::verifier('gerer_personnel');
if ($peutChoisirPersonnel) {
    $personnels = $personnelModele->lister(Droits::perimetre($pdo), 'tous', '');
} else {
    $personnel = $personnelModele->trouver($_SESSION['id_personnel']);
    $personnels = $personnel ? [$personnel] : [];
}
$idsPersonnels = array_map('intval', array_column($personnels, 'id'));
$idPersonnel = $peutChoisirPersonnel
    ? (int) ($_POST['id_personnel'] ?? 0)
    : (int) $_SESSION['id_personnel'];
$erreurBibtex = $campagneOuverte ? '' : 'La saisie est fermée : aucune campagne n’est ouverte.';
$messageAucunPersonnel = $peutChoisirPersonnel
    ? 'Aucun personnel n’est disponible pour l’import.'
    : 'Aucun profil personnel n’est associé à votre compte.';
$messageImport = '';
$publicationsApercu = [];
$nbNouvelles = 0;

if (!$personnels) {
    $erreurBibtex = $messageAucunPersonnel;
}

if (isset($_GET['importe'])) {
    $messageImport = (int) $_GET['importe'] . ' nouvelle(s) publication(s) importée(s), '
        . (int) ($_GET['doublons'] ?? 0) . ' déjà présente(s) ignorée(s).';
}

if (isset($_POST['previsualiser'])) {
    unset($_SESSION['import_bibtex']);

    if (!$campagneOuverte) {
        $erreurBibtex = 'La saisie est fermée : aucune campagne n’est ouverte.';
    } elseif (!$idsPersonnels) {
        $erreurBibtex = $messageAucunPersonnel;
    } elseif (!in_array($idPersonnel, $idsPersonnels, true)) {
        $erreurBibtex = 'Veuillez choisir un personnel.';
    } elseif (!isset($_FILES['fichier']) || $_FILES['fichier']['error'] !== UPLOAD_ERR_OK) {
        $erreurBibtex = 'Le fichier BibTeX n’a pas pu être téléversé.';
    } elseif (strtolower(pathinfo($_FILES['fichier']['name'], PATHINFO_EXTENSION)) !== 'bib') {
        $erreurBibtex = 'Le fichier doit avoir l’extension .bib.';
    } elseif ($_FILES['fichier']['size'] > 5 * 1024 * 1024) {
        $erreurBibtex = 'Le fichier BibTeX ne doit pas dépasser 5 Mo.';
    } else {
        $contenu = file_get_contents($_FILES['fichier']['tmp_name']);
        if ($contenu === false) {
            $erreurBibtex = 'Le fichier BibTeX n’a pas pu être lu.';
        } else {
            try {
                $publications = $bibtexModele->lireFichier($contenu);
                if (!$publications) {
                    $erreurBibtex = 'Le fichier ne contient aucune publication BibTeX prise en charge.';
                } else {
                    [$publicationsApercu, $nbNouvelles] = $bibtexModele->analyser($publications);
                    $_SESSION['import_bibtex'] = [
                        'id_personnel' => $idPersonnel,
                        'publications' => $publications
                    ];
                }
            } catch (InvalidArgumentException $erreur) {
                $erreurBibtex = $erreur->getMessage();
            }
        }
    }
}

if (isset($_POST['importer'])) {
    $importEnSession = $_SESSION['import_bibtex'] ?? null;
    if (!$campagneOuverte) {
        $erreurBibtex = 'La saisie est fermée : aucune campagne n’est ouverte.';
    } elseif (
        !is_array($importEnSession)
        || (int) ($importEnSession['id_personnel'] ?? 0) !== $idPersonnel
        || !in_array($idPersonnel, $idsPersonnels, true)
    ) {
        $erreurBibtex = 'Cet aperçu a expiré ou n’est plus disponible. Veuillez recommencer.';
    } elseif ($campagneModele->ouverte() === null) {
        $campagneOuverte = false;
        $erreurBibtex = 'La saisie est fermée : aucune campagne n’est ouverte.';
    } else {
        $resultat = $bibtexModele->importer($importEnSession['publications'], $idPersonnel);
        unset($_SESSION['import_bibtex']);
        header('Location: index.php?page=importerBibtex&importe=' . $resultat['importees'] . '&doublons=' . $resultat['doublons']);
        exit;
    }
}

require __DIR__ . '/../Vue/importerBibtex.php';
