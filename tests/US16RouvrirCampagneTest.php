<?php
/*
Rôle : tests de l'US-16 « Rouvrir une campagne clôturée ».
*/

require_once __DIR__ . '/AvecBase.php';
require_once __DIR__ . '/../Model/Campagne.php';

class US16RouvrirCampagneTest extends AvecBase
{
    // Une campagne fermée peut être rouverte
    public function testRouvrirUneCampagneFermee()
    {
        $campagne = new Campagne($this->pdo);
        $campagne->creer('Campagne 2026', '2026-01-01', '2026-12-31');
        $campagne->changerStatut(1, Campagne::OUVERTE);
        $campagne->changerStatut(1, Campagne::FERMEE);
        $this->assertNull($campagne->ouverte());

        $campagne->changerStatut(1, Campagne::OUVERTE);

        $this->assertSame('Campagne 2026', $campagne->ouverte()['nom']);
    }

    // On ne peut pas rouvrir une campagne si une autre est déjà ouverte
    public function testPasDeReouvertureSiUneAutreEstOuverte()
    {
        $campagne = new Campagne($this->pdo);
        $campagne->creer('Campagne 2026', '2026-01-01', '2026-12-31');
        $campagne->creer('Campagne 2027', '2027-01-01', '2027-12-31');
        $campagne->changerStatut(2, Campagne::OUVERTE);

        $this->expectException(DomainException::class);
        $campagne->changerStatut(1, Campagne::OUVERTE);
    }
}
