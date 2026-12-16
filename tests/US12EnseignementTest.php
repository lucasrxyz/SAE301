<?php
/*
Rôle : tests de l'US-12 « Importer les enseignements (ICS) ».
Vérifie la lecture d'un fichier .ics et le contrôle des cours (sans la base).
*/

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../Model/Enseignement.php';

class US12EnseignementTest extends TestCase
{
    // Écrit un petit fichier .ics temporaire et renvoie son chemin
    private function fichierIcs($contenu)
    {
        $chemin = tempnam(sys_get_temp_dir(), 'ics');
        file_put_contents($chemin, $contenu);
        return $chemin;
    }

    // Le fichier contient deux cours : on doit les retrouver tous les deux
    public function testLireDeuxCours()
    {
        $chemin = $this->fichierIcs("BEGIN:VCALENDAR\nBEGIN:VEVENT\nSUMMARY:Base de données\nDTSTART:20261014T080000\nDTEND:20261014T100000\nEND:VEVENT\nBEGIN:VEVENT\nSUMMARY:PHP\nDTSTART:20261015T140000\nDTEND:20261015T160000\nEND:VEVENT\nEND:VCALENDAR\n");

        $cours = (new Enseignement(null))->lireFichier($chemin);

        $this->assertCount(2, $cours);
        $this->assertSame('Base de données', $cours[0]['intitule']);
        $this->assertSame('2026-10-14 08:00:00', $cours[0]['date_debut']);
        $this->assertSame('2026-10-14 10:00:00', $cours[0]['date_fin']);
    }

    // Dans un fichier ICS, une virgule s'écrit \, : on doit la remettre normalement
    public function testVirguleDansLeTitre()
    {
        $chemin = $this->fichierIcs("BEGIN:VEVENT\nSUMMARY:TD 1\\, groupe A\nDTSTART:20261014T080000\nDTEND:20261014T100000\nEND:VEVENT\n");
        $cours = (new Enseignement(null))->lireFichier($chemin);

        $this->assertSame('TD 1, groupe A', $cours[0]['intitule']);
    }

    // Une ligne trop longue continue sur la suivante (qui commence par un espace)
    public function testLigneCoupeeEnDeux()
    {
        $chemin = $this->fichierIcs("BEGIN:VEVENT\nSUMMARY:Programmation\n  web\nDTSTART:20261014T080000\nDTEND:20261014T100000\nEND:VEVENT\n");
        $cours = (new Enseignement(null))->lireFichier($chemin);

        $this->assertSame('Programmation web', $cours[0]['intitule']);
    }

    // Un fichier sans cours n'est pas valide
    public function testFichierVideRefuse()
    {
        $this->assertFalse((new Enseignement(null))->evenementsValides([]));
    }

    // Des cours complets et dans le bon ordre sont valides
    public function testCoursValides()
    {
        $cours = [['intitule' => 'PHP', 'date_debut' => '2026-10-14 08:00:00', 'date_fin' => '2026-10-14 10:00:00']];
        $this->assertTrue((new Enseignement(null))->evenementsValides($cours));
    }

    // Un cours sans titre est refusé
    public function testCoursSansTitreRefuse()
    {
        $cours = [['intitule' => '', 'date_debut' => '2026-10-14 08:00:00', 'date_fin' => '2026-10-14 10:00:00']];
        $this->assertFalse((new Enseignement(null))->evenementsValides($cours));
    }

    // Un cours qui finit avant de commencer est refusé
    public function testCoursFinAvantDebutRefuse()
    {
        $cours = [['intitule' => 'PHP', 'date_debut' => '2026-10-14 10:00:00', 'date_fin' => '2026-10-14 08:00:00']];
        $this->assertFalse((new Enseignement(null))->evenementsValides($cours));
    }
}
