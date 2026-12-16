<?php
/*
Rôle : tests de l'US-09 « Rechercher, filtrer et trier ses activités ».
Jean Dupont (1) a 5 activités : 1 publication, 1 événement et 3 cours, toutes en 2024.
*/

require_once __DIR__ . '/AvecBase.php';
require_once __DIR__ . '/../Model/Activite.php';

class US09RechercherActivitesTest extends AvecBase
{
    // Raccourci : les titres des activités de Jean Dupont avec ces filtres
    private function titres($recherche, $type, $etat, $tri, $ordre)
    {
        $activites = (new Activite($this->pdo))->mesActivites(1, $recherche, $type, $etat, '', '', $tri, $ordre);
        return array_column($activites, 'titre');
    }

    // Sans filtre, on voit tout
    public function testSansFiltre()
    {
        $this->assertCount(5, $this->titres('', '', '', 'date', 'DESC'));
    }

    // La recherche ne tient pas compte des majuscules
    public function testRechercheSansMajuscules()
    {
        $this->assertSame(['Journées IHM 2024'], $this->titres('ihm', '', '', 'date', 'DESC'));
    }

    // Filtre sur le type « Cours » (type 16)
    public function testFiltreParType()
    {
        $this->assertCount(3, $this->titres('', '16', '', 'date', 'DESC'));
    }

    // Filtre sur l'état : tout est fini (2024)
    public function testFiltreParEtat()
    {
        $this->assertCount(5, $this->titres('', '', 'terminee', 'date', 'DESC'));
        $this->assertCount(0, $this->titres('', '', 'en_cours', 'date', 'DESC'));
    }

    // Tri par titre, de A à Z
    public function testTriParTitre()
    {
        $this->assertSame('Bases de données', $this->titres('', '', '', 'titre', 'ASC')[0]);
    }

    // Filtre sur une période
    public function testFiltreParPeriode()
    {
        $activites = (new Activite($this->pdo))->mesActivites(1, '', '', '', '2024-09-01', '2024-09-30', 'date', 'ASC');
        $this->assertCount(3, $activites);
    }
}
