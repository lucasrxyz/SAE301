<?php
/*
Rôle : tests de l'US-07 « Déclarer une activité collective ».
Un seul porteur, des membres en attente, et un refus ou une attente ne bloque rien.
*/

require_once __DIR__ . '/AvecBase.php';
require_once __DIR__ . '/../Model/Activite.php';
require_once __DIR__ . '/../Model/Personnel.php';

class US07ActiviteCollectiveTest extends AvecBase
{
    // Jean Dupont (1) porte un projet avec Marie Martin (2) et Sophie Durand (5)
    private function declarerProjet()
    {
        (new Activite($this->pdo))->declarerCollective(7, 1, 'Projet X', '', '2026-01-01', '2026-12-31', [2, 5]);
    }

    // Une ligne pour le porteur, confirmée d'office
    public function testLePorteurEstConfirme()
    {
        $this->declarerProjet();

        $this->assertSame('Porteur', $this->valeur("SELECT role FROM Activite WHERE titre = 'Projet X' AND id_personnel = 1"));
        $this->assertTrue($this->valeur("SELECT confirme FROM Activite WHERE titre = 'Projet X' AND id_personnel = 1"));
    }

    // Une ligne par membre, en attente de réponse et reliée au porteur
    public function testLesMembresSontEnAttente()
    {
        $this->declarerProjet();
        $idPorteur = $this->valeur("SELECT id_activite FROM Activite WHERE titre = 'Projet X' AND id_personnel = 1");

        $this->assertSame(2, $this->valeur("SELECT COUNT(*) FROM Activite WHERE titre = 'Projet X' AND confirme IS NULL AND id_activite_principale = ?", [$idPorteur]));
        $this->assertSame(1, (new Activite($this->pdo))->nombreInvitations(2));
    }

    // Retour client : un membre qui refuse ne bloque pas le porteur
    public function testUnRefusNeBloquePas()
    {
        $this->declarerProjet();
        $activite = new Activite($this->pdo);
        $idMembre = $this->valeur("SELECT id_activite FROM Activite WHERE titre = 'Projet X' AND id_personnel = 2");

        $activite->repondre($idMembre, 2, 'false');

        $this->assertContains('Projet X', array_column($activite->mesActivites(1, '', '', '', '', '', 'date', 'DESC'), 'titre'));
    }

    // Retour client : tant que les membres n'ont pas répondu, le porteur voit quand même son activité
    public function testUneAttenteNeBloquePas()
    {
        $this->declarerProjet();
        $activite = new Activite($this->pdo);

        $this->assertContains('Projet X', array_column($activite->mesActivites(1, '', '', '', '', '', 'date', 'DESC'), 'titre'));
        $this->assertArrayHasKey('Contrat', $activite->surPeriodeParCategorie(1, '2026-01-01', '2026-12-31'));
    }

    // On ne peut ajouter que des collaborateurs qui ont un IdHAL et un ORCID
    public function testCollaborateursAvecIdhalEtOrcid()
    {
        $ids = array_column((new Personnel($this->pdo))->collaborateursPossibles(1), 'id');

        $this->assertContains(2, $ids);
        // Lucas Bernard (4) n'a ni IdHAL ni ORCID
        $this->assertNotContains(4, $ids);
        // On ne s'ajoute pas soi-même
        $this->assertNotContains(1, $ids);
    }
}
