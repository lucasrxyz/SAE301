<?php
/*
Rôle : présentateur du rapport d'activités.
Récupère les activités de la personne sur une période et produit le rapport (Word, CSV ou LaTeX)
avec seulement les sections choisies.
*/

// Vérifie que l'utilisateur est connecté
require __DIR__ . '/verifierconnexion.php';
require_once __DIR__ . '/../Model/Personnel.php';
require_once __DIR__ . '/../Model/Rattachement.php';
require_once __DIR__ . '/../Model/Campagne.php';

// Seuls les utilisateurs ayant ce droit peuvent générer leur rapport
Droits::exiger('declarer_activite');

$personnelModele = new Personnel($pdo);
$rattachementModele = new Rattachement($pdo);
$activiteModele = new Activite($pdo);
$campagneModele = new Campagne($pdo);
$campagnes = $campagneModele->lister();

// Sections du rapport : code => titre affiché
$sectionsRapport = [
    'identite' => '1.1 Fiche d\'identité',
    'positions' => '1.2 Positions',
    'enseignement' => '1.3 Enseignement',
    'recherche' => '1.4 Recherche',
    'thematiques' => '2.1 Thématiques',
    'publications' => '2.2 Publications',
    'encadrement' => '2.3 Encadrement doctoral',
    'rayonnement' => '2.4 Rayonnement',
    'evenements' => '2.5 Événements scientifiques',
    'responsabilites' => '2.6 Responsabilités',
    'pedagogie' => '3 Pédagogie',
    'production' => '5 Production scientifique',
    'conditions' => '6 Conditions',
    'titres' => '7 Titres'
];

// Sections d'activités : code => catégorie de TypeActivite ('' si aucune donnée en base)
$categoriesSections = [
    'enseignement' => 'Enseignement',
    'recherche' => 'Contrat',
    'thematiques' => '',
    'publications' => 'Publication',
    'encadrement' => 'Encadrement doctoral',
    'rayonnement' => 'Rayonnement',
    'evenements' => 'Événement',
    'responsabilites' => 'Responsabilité',
    'pedagogie' => '',
    'production' => '',
    'conditions' => '',
    'titres' => ''
];

// Valeurs par défaut : utilisées par la Vue au premier affichage (toutes les sections cochées)
$erreurRapport = '';
$idCampagne = (int) ($_POST['id_campagne'] ?? 0);
$dateDebut = '';
$dateFin = '';
$format = '';
$sectionsChoisies = array_keys($sectionsRapport);

// Protège les caractères spéciaux de LaTeX dans un texte
function echapperLatex($texte)
{
    return strtr((string) $texte, [
        '\\' => '\textbackslash{}',
        '&' => '\&',
        '%' => '\%',
        '$' => '\$',
        '#' => '\#',
        '_' => '\_',
        '{' => '\{',
        '}' => '\}',
        '~' => '\textasciitilde{}',
        '^' => '\textasciicircum{}'
    ]);
}

if (isset($_POST['enregistrer'])) {
    // Données du formulaire
    $idPersonnel = $_SESSION['id_personnel'];
    $format = $_POST['formatRapport'] ?? '';
    $campagne = $campagneModele->trouver($idCampagne);
    if ($campagne) {
        $dateDebut = $campagne['date_debut'];
        $dateFin = $campagne['date_fin'];
    }

    // Garde seulement les sections qui existent
    $sectionsChoisies = array_values(array_intersect(array_keys($sectionsRapport), (array) ($_POST['sections'] ?? [])));

    if (!in_array($format, ['word', 'csv', 'latex'])) {
        $erreurRapport = 'Veuillez choisir un format valide.';
    } elseif (!$campagne) {
        $erreurRapport = 'Veuillez choisir une campagne valide.';
    } elseif ($dateDebut === '' || $dateFin === '' || $dateFin < $dateDebut) {
        $erreurRapport = 'La période de cette campagne est invalide.';
    } elseif (count($sectionsChoisies) === 0) {
        $erreurRapport = 'Veuillez choisir au moins une section du rapport.';
    } else {
        // Un élément est sur la période s'il commence avant la fin de la période
        // et se termine après son début (ou n'est pas terminé)
        $personnel = $personnelModele->identite($idPersonnel);
        $statuts = $personnelModele->statutsSurPeriode($idPersonnel, $dateDebut, $dateFin);
        $rattachements = $rattachementModele->surPeriode($idPersonnel, $dateDebut, $dateFin);

        // Ses propres activités et ses participations non refusées, rangées par catégorie
        $activitesParCategorie = $activiteModele->surPeriodeParCategorie($idPersonnel, $dateDebut, $dateFin);

        // Sections d'activités choisies : titre => catégorie, pour les gabarits
        $sections = [];
        foreach ($categoriesSections as $code => $categorie) {
            if (in_array($code, $sectionsChoisies)) {
                $sections[$sectionsRapport[$code]] = $categorie;
            }
        }
        $afficherIdentite = in_array('identite', $sectionsChoisies);
        $afficherPositions = in_array('positions', $sectionsChoisies);

        // Envoi du fichier selon le format choisi
        if ($format === 'word') {
            // Le gabarit HTML est envoyé avec l'extension .doc,
            // Word et LibreOffice l'ouvrent comme un document modifiable
            header('Content-Type: application/msword; charset=UTF-8');
            header('Content-Disposition: attachment; filename="rapport.doc"');
            // Ligne pour lire les accents
            echo "\xEF\xBB\xBF";

            require __DIR__ . '/../Vue/gabaritRapport.php';
            exit;
        } elseif ($format === 'latex') {
            // Fichier .tex à compiler avec pdflatex (ou Overleaf)
            header('Content-Type: application/x-tex; charset=UTF-8');
            header('Content-Disposition: attachment; filename="rapport.tex"');

            require __DIR__ . '/../Vue/gabaritRapportLatex.php';
            exit;
        } else {
            // CSV : une ligne par activité des sections choisies, lisible dans Excel
            header('Content-Type: text/csv; charset=UTF-8');
            header('Content-Disposition: attachment; filename="rapport.csv"');
            // Ligne pour lire les accents
            echo "\xEF\xBB\xBF";

            // php://output = on écrit directement dans la réponse envoyée au navigateur
            $sortie = fopen('php://output', 'w');

            // Séparateur ';' (Excel français), guillemets '"' et échappement '\\'
            fputcsv($sortie, ['Catégorie', 'Type', 'Titre', 'Rôle', 'Date début', 'Date fin'], ';', '"', '\\');

            $ligneEcrite = false;
            foreach ($sections as $categorie) {
                if ($categorie === '' || !isset($activitesParCategorie[$categorie])) {
                    continue;
                }
                foreach ($activitesParCategorie[$categorie] as $activite) {
                    fputcsv($sortie, [
                        $categorie,
                        $activite['nom_type'],
                        $activite['titre'],
                        $activite['role'] ?? '',
                        date('d/m/Y', strtotime($activite['date_debut'])),
                        $activite['date_fin'] === null ? 'En cours' : date('d/m/Y', strtotime($activite['date_fin']))
                    ], ';', '"', '\\');
                    $ligneEcrite = true;
                }
            }
            if (!$ligneEcrite) {
                fputcsv($sortie, ['Aucune donnée sur la période.'], ';', '"', '\\');
            }

            fclose($sortie);
            exit;
        }
    }
}

require __DIR__ . '/../Vue/genererRapport.php';
