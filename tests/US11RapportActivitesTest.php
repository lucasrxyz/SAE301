<?php
/*
Rôle : tests de l'US-11 « Générer son rapport d'activités ».
On teste les données mises dans le rapport (le fichier Word lui-même se vérifie à la main).
*/

require_once __DIR__ . '/AvecBase.php';
require_once __DIR__ . '/../Model/Activite.php';
require_once __DIR__ . '/../Model/Droits.php';
require_once __DIR__ . '/../Model/Personnel.php';
require_once __DIR__ . '/../Model/Rattachement.php';

class US11RapportActivitesTest extends AvecBase
{
    // Les activités de 2024 sont rangées par catégorie
    public function testActivitesRangeesParCategorie()
    {
        $categories = (new Activite($this->pdo))->surPeriodeParCategorie(1, '2024-01-01', '2024-12-31');

        $this->assertArrayHasKey('Publication', $categories);
        $this->assertArrayHasKey('Événement', $categories);
        $this->assertCount(3, $categories['Enseignement']);
    }

    // Une période sans activité donne un rapport vide
    public function testPeriodeSansActivite()
    {
        $this->assertSame([], (new Activite($this->pdo))->surPeriodeParCategorie(1, '2010-01-01', '2010-12-31'));
    }

    // Une participation en attente est dans le rapport, une refusée n'y est pas
    public function testParticipationEnAttenteOuRefusee()
    {
        $activite = new Activite($this->pdo);
        $this->assertArrayHasKey('Événement', $activite->surPeriodeParCategorie(7, '2024-01-01', '2024-12-31'));

        $activite->repondre(12, 7, 'false');
        $this->assertArrayNotHasKey('Événement', $activite->surPeriodeParCategorie(7, '2024-01-01', '2024-12-31'));
    }

    // Seuls les rattachements de la période sont dans le rapport
    public function testRattachementsDeLaPeriode()
    {
        $this->assertCount(2, (new Rattachement($this->pdo))->surPeriode(1, '2024-01-01', '2024-12-31'));
    }

    // Marie Martin a changé de statut en 2023 : les deux sont dans le rapport 2023
    public function testStatutsDeLaPeriode()
    {
        $statuts = (new Personnel($this->pdo))->statutsSurPeriode(2, '2023-01-01', '2023-12-31');

        $this->assertSame(['Doctorant', 'Post-doctorant'], array_column($statuts, 'statut'));
    }

    // La fiche d'identité contient ORCID et IdHAL
    public function testIdentite()
    {
        $identite = (new Personnel($this->pdo))->identite(1);

        $this->assertSame('0000-0001-1111-1111', $identite['id_orcid']);
        $this->assertSame('jean-dupont', $identite['id_idhal']);
    }
}
