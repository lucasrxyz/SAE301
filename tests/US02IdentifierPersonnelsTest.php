<?php
/*
Rôle : tests de l'US-02 « Identifier les personnels ».
Retrouver une personne par son nom, un ancien nom, son ORCID, et repérer les homonymes.
*/

require_once __DIR__ . '/AvecBase.php';
require_once __DIR__ . '/../Model/Droits.php';
require_once __DIR__ . '/../Model/Personnel.php';

class US02IdentifierPersonnelsTest extends AvecBase
{
    const LABORATOIRE = ['type' => 'laboratoire', 'id' => ''];

    // On retrouve Marie Martin avec son ancien nom (Durieux)
    public function testRechercheParAncienNom()
    {
        $resultats = (new Personnel($this->pdo))->lister(self::LABORATOIRE, 'recherche', 'Durieux');

        $this->assertCount(1, $resultats);
        $this->assertSame(2, $resultats[0]['id']);
    }

    // On retrouve une personne avec son ORCID exact
    public function testRechercheParOrcid()
    {
        $resultats = (new Personnel($this->pdo))->lister(self::LABORATOIRE, 'recherche', '0000-0001-4444-4444');

        $this->assertSame('Durand', $resultats[0]['nom']);
    }

    // Deux « Marie Martin » : ce sont des homonymes
    public function testHomonymesReperes()
    {
        $this->assertContains('Martin Marie', (new Personnel($this->pdo))->homonymes());
    }

    // Un mail déjà pris est refusé, même écrit en majuscules
    public function testMailDejaUtilise()
    {
        $personnel = new Personnel($this->pdo);

        $this->assertTrue($personnel->mailUtilise('JEAN.DUPONT@uphf.fr', 99));
        // Pour Jean Dupont lui-même, ce n'est pas un doublon
        $this->assertFalse($personnel->mailUtilise('jean.dupont@uphf.fr', 1));
    }

    // Un ORCID déjà pris par quelqu'un d'autre est repéré
    public function testOrcidDejaPris()
    {
        $autre = (new Personnel($this->pdo))->autreAvecOrcid('0000-0001-1111-1111', 2);
        $this->assertSame('Dupont', $autre['nom']);
    }

    // Un nouveau personnel a son premier statut, avec la quotité en décimal
    public function testAjouterPersonnel()
    {
        $personnel = new Personnel($this->pdo);

        $id = $personnel->ajouter('Nouveau', 'Léa', 'lea.nouveau@uphf.fr', '2026-09-01', 'Doctorant', 80);

        $this->assertSame('Nouveau', $personnel->nomActuel($id));
        $this->assertEquals(0.8, $personnel->historiqueStatuts($id)[0]['quotite_recherche']);
    }
}
