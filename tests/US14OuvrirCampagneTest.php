<?php
/*
Rôle : tests de l'US-14 « Définir et ouvrir une campagne de saisie ».
Une seule campagne peut être ouverte à la fois.
*/

require_once __DIR__ . '/AvecBase.php';
require_once __DIR__ . '/../Model/Campagne.php';

class US14OuvrirCampagneTest extends AvecBase
{
    // Une nouvelle campagne est fermée au départ
    public function testNouvelleCampagneFermee()
    {
        $campagne = new Campagne($this->pdo);
        $campagne->creer('Campagne 2026', '2026-01-01', '2026-12-31');

        $this->assertSame(Campagne::FERMEE, $campagne->trouver(1)['statut']);
        $this->assertNull($campagne->ouverte());
    }

    // Ouvrir une campagne
    public function testOuvrirUneCampagne()
    {
        $campagne = new Campagne($this->pdo);
        $campagne->creer('Campagne 2026', '2026-01-01', '2026-12-31');

        $campagne->changerStatut(1, Campagne::OUVERTE);

        $this->assertSame('Campagne 2026', $campagne->ouverte()['nom']);
    }

    // On ne peut pas ouvrir une deuxième campagne
    public function testUneSeuleCampagneOuverte()
    {
        $campagne = new Campagne($this->pdo);
        $campagne->creer('Campagne 2026', '2026-01-01', '2026-12-31');
        $campagne->creer('Campagne 2027', '2027-01-01', '2027-12-31');
        $campagne->changerStatut(1, Campagne::OUVERTE);

        $this->expectException(DomainException::class);
        $campagne->changerStatut(2, Campagne::OUVERTE);
    }

    // Un statut inconnu est refusé
    public function testStatutInconnuRefuse()
    {
        $campagne = new Campagne($this->pdo);
        $campagne->creer('Campagne 2026', '2026-01-01', '2026-12-31');

        $this->expectException(InvalidArgumentException::class);
        $campagne->changerStatut(1, 'gelé');
    }

    // Une campagne qui finit avant de commencer est refusée par la base
    public function testDatesInverseesRefusees()
    {
        $this->expectException(PDOException::class);
        (new Campagne($this->pdo))->creer('Mauvaise', '2026-12-31', '2026-01-01');
    }

    // Les campagnes sont listées de la plus récente à la plus ancienne
    public function testListeDeLaPlusRecente()
    {
        $campagne = new Campagne($this->pdo);
        $campagne->creer('Campagne 2026', '2026-01-01', '2026-12-31');
        $campagne->creer('Campagne 2027', '2027-01-01', '2027-12-31');

        $this->assertSame(['Campagne 2027', 'Campagne 2026'], array_column($campagne->lister(), 'nom'));
    }
}
