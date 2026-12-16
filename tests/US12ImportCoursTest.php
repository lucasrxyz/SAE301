<?php
/*
Rôle : tests de l'US-12 « Importer les enseignements (ICS) », partie enregistrement (avec la base).
Jean Dupont (1) a déjà 3 cours en septembre 2024 (type Cours = 16).
*/

require_once __DIR__ . '/AvecBase.php';
require_once __DIR__ . '/../Model/Enseignement.php';

class US12ImportCoursTest extends AvecBase
{
    const COURS = 16;

    // Un cours du fichier, comme lireFichier le renvoie
    private function cours($intitule, $debut, $fin)
    {
        return ['intitule' => $intitule, 'date_debut' => $debut, 'date_fin' => $fin];
    }

    // Un cours déjà en base, aux mêmes heures, est un doublon
    public function testDoublonRepere()
    {
        $resultat = (new Enseignement($this->pdo))->analyser(self::COURS, 1, [$this->cours('Programmation web', '2024-09-18 10:15:00', '2024-09-18 12:15:00')]);
        $this->assertSame('Doublon', $resultat[0]['statut']);
    }

    // Le même cours le même jour, à d'autres heures, est une modification
    public function testModificationReperee()
    {
        $resultat = (new Enseignement($this->pdo))->analyser(self::COURS, 1, [$this->cours('Programmation web', '2024-09-18 14:00:00', '2024-09-18 16:00:00')]);
        $this->assertSame('Modifié', $resultat[0]['statut']);
    }

    // Un cours qui n'existe pas encore est nouveau
    public function testNouveauRepere()
    {
        $resultat = (new Enseignement($this->pdo))->analyser(self::COURS, 1, [$this->cours('Algorithmique', '2024-10-01 08:00:00', '2024-10-01 10:00:00')]);
        $this->assertSame('Nouveau', $resultat[0]['statut']);
    }

    // Deux fois le même cours dans le fichier : le second est un doublon
    public function testDoublonDansLeFichier()
    {
        $cours = $this->cours('Algorithmique', '2024-10-01 08:00:00', '2024-10-01 10:00:00');
        $resultat = (new Enseignement($this->pdo))->analyser(self::COURS, 1, [$cours, $cours]);

        $this->assertSame(['Nouveau', 'Doublon'], array_column($resultat, 'statut'));
    }

    // L'import ajoute les nouveaux, met à jour les modifiés et ignore les doublons
    public function testImporter()
    {
        $enseignement = new Enseignement($this->pdo);
        $analyse = $enseignement->analyser(self::COURS, 1, [
            $this->cours('Algorithmique', '2024-10-01 08:00:00', '2024-10-01 10:00:00'),
            $this->cours('Programmation web', '2024-09-18 14:00:00', '2024-09-18 16:00:00'),
            $this->cours('Bases de données', '2024-09-20 14:00:00', '2024-09-20 16:00:00')
        ]);

        $resultat = $enseignement->importer(self::COURS, 1, $analyse);

        $this->assertSame(['importes' => 1, 'modifies' => 1, 'doublons' => 1], $resultat);
        $this->assertSame(4, $this->valeur('SELECT COUNT(*) FROM Activite WHERE id_personnel = 1 AND id_type = 16'));
        $this->assertSame('2024-09-18 14:00:00', $this->valeur('SELECT date_debut FROM Activite WHERE id_activite = 14'));
    }
}
