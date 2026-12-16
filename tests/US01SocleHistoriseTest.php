<?php
/*
Rôle : tests de l'US-01 « Socle de données historisé ».
On ne perd jamais l'historique : anciens noms, anciens statuts, anciens rattachements.
*/

require_once __DIR__ . '/AvecBase.php';
require_once __DIR__ . '/../Model/Droits.php';
require_once __DIR__ . '/../Model/Personnel.php';
require_once __DIR__ . '/../Model/Rattachement.php';

class US01SocleHistoriseTest extends AvecBase
{
    // Quand le nom change, l'ancien est gardé dans l'historique
    public function testChangerNomGardeLAncien()
    {
        $personnel = new Personnel($this->pdo);

        $personnel->changerNom(4, 'Bernard', 'Bernard-Petit', '2026-06-01');

        $this->assertSame('Bernard-Petit', $personnel->nomActuel(4));
        $this->assertSame('Bernard', $personnel->anciensNoms(4)[0]['ancien_nom']);
    }

    // Un nouveau statut ferme l'ancien la veille
    public function testChangerStatutFermeLAncien()
    {
        $personnel = new Personnel($this->pdo);

        $personnel->changerStatut(4, 'Professeur des universités', 50, '2026-09-01');

        $statuts = $personnel->historiqueStatuts(4);
        $this->assertCount(2, $statuts);
        $this->assertNull($statuts[0]['date_fin']);
        $this->assertSame('2026-08-31', $statuts[1]['date_fin']);
    }

    // Un départ ne supprime rien : tout est fermé à la date de départ
    public function testDepartNeSupprimeRien()
    {
        (new Personnel($this->pdo))->desactiver(1, '2026-06-30');

        $this->assertFalse($this->valeur('SELECT actif FROM Personnel WHERE id = 1'));
        $this->assertFalse($this->valeur('SELECT actif FROM Compte WHERE id_personnel = 1'));
        $this->assertSame(0, $this->valeur('SELECT COUNT(*) FROM Rattachement WHERE id_personnel = 1 AND date_fin IS NULL'));
        $this->assertSame(3, $this->valeur('SELECT COUNT(*) FROM Rattachement WHERE id_personnel = 1'));
    }

    // L'historique des rattachements garde aussi les anciens
    public function testHistoriqueDesRattachements()
    {
        $this->assertCount(3, (new Rattachement($this->pdo))->historique(1));
    }

    // Nommer un responsable ferme l'ancien rattachement et en crée un nouveau
    public function testNommerResponsable()
    {
        $rattachement = new Rattachement($this->pdo);
        $ancien = $rattachement->enCoursSansResponsable(6, 4);

        $rattachement->nommerResponsable($ancien, 4, '2026-09-01');

        $this->assertSame('2026-08-31', $this->valeur('SELECT date_fin FROM Rattachement WHERE id = 6'));
        $this->assertTrue($this->valeur('SELECT responsable_groupe FROM Rattachement WHERE id_personnel = 4 AND date_fin IS NULL'));
    }
}
