<?php
/*
Rôle : tests de l'US-10 « Tableau de bord ».
Effectifs et activités d'un périmètre sur l'année 2024.
*/

require_once __DIR__ . '/AvecBase.php';
require_once __DIR__ . '/../Model/TableauDeBord.php';

class US10TableauDeBordTest extends AvecBase
{
    // Nombre d'activités d'une catégorie dans le tableau de bord
    private function nombre($activitesParCategorie, $categorie)
    {
        foreach ($activitesParCategorie as $ligne) {
            if ($ligne['categorie'] === $categorie) {
                return $ligne['nombre'];
            }
        }
        return 0;
    }

    // Tout le laboratoire : 11 personnes rattachées en 2024
    public function testEffectifDuLaboratoire()
    {
        $tableau = new TableauDeBord($this->pdo, 'laboratoire', '', '2024-01-01', '2024-12-31');
        $this->assertCount(11, $tableau->personnes());
    }

    // Groupe 1 en 2024 : 5 personnes (Paul Garnier y est arrivé en 2023, mais est parti avant 2024)
    public function testEffectifDUnGroupe()
    {
        $tableau = new TableauDeBord($this->pdo, 'groupe', 1, '2024-01-01', '2024-12-31');
        $this->assertCount(5, $tableau->personnes());
    }

    // Une activité partagée par 3 personnes ne compte qu'une fois
    public function testActivitePartageeCompteUneFois()
    {
        $tableau = new TableauDeBord($this->pdo, 'groupe', 1, '2024-01-01', '2024-12-31');
        $this->assertSame(1, $this->nombre($tableau->activitesParCategorie(), 'Événement'));
    }

    // Les quotités sont rangées par statut
    public function testQuotitesParStatut()
    {
        $tableau = new TableauDeBord($this->pdo, 'groupe', 3, '2024-01-01', '2024-12-31');
        $quotites = $tableau->quotitesParStatut();

        $this->assertArrayHasKey('Directeur de recherche', $quotites);
        $this->assertArrayHasKey('Chargé de recherche', $quotites);
    }
}
