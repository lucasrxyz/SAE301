<?php
/*
Rôle : tests de l'US-06 « Déclarer une activité individuelle ».
*/

require_once __DIR__ . '/AvecBase.php';
require_once __DIR__ . '/../Model/Activite.php';

class US06ActiviteIndividuelleTest extends AvecBase
{
    // Lucas Bernard (4) déclare une relecture d'article : elle apparaît dans ses activités
    public function testDeclarerUneActivite()
    {
        $activite = new Activite($this->pdo);
        $idRelecture = $activite->idType('Relecture d\'article');

        $activite->declarerIndividuelle($idRelecture, 4, 'Relecture JSS', 'Une revue', '2026-03-01', '2026-03-05');

        $titres = array_column($activite->mesActivites(4, '', '', '', '', '', 'date', 'DESC'), 'titre');
        $this->assertContains('Relecture JSS', $titres);
    }

    // Une description vide est enregistrée comme « rien » (NULL)
    public function testDescriptionVideDevientNull()
    {
        (new Activite($this->pdo))->declarerIndividuelle(9, 4, 'Sans description', '', '2026-03-01', '2026-03-01');

        $this->assertNull($this->valeur("SELECT description FROM Activite WHERE titre = 'Sans description'"));
    }

    // Une activité qui finit avant de commencer est refusée par la base
    public function testFinAvantDebutRefusee()
    {
        $this->expectException(PDOException::class);
        (new Activite($this->pdo))->declarerIndividuelle(9, 4, 'Dates inversées', '', '2026-03-05', '2026-03-01');
    }

    // Le formulaire propose tous les types d'activité
    public function testTypesProposes()
    {
        $this->assertCount(16, (new Activite($this->pdo))->types());
    }
}
