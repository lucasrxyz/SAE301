<?php
/*
Rôle : tests de l'US-08 « Confirmer sa participation ».
Emma Leroy (7) est invitée aux Journées IHM 2024 (ligne 12), portées par Jean Dupont (1).
*/

require_once __DIR__ . '/AvecBase.php';
require_once __DIR__ . '/../Model/Activite.php';

class US08ConfirmerParticipationTest extends AvecBase
{
    // L'invitation apparaît avec le nom du porteur
    public function testInvitationVisible()
    {
        $participations = (new Activite($this->pdo))->participations(7);

        $this->assertSame('Journées IHM 2024', $participations[0]['titre']);
        $this->assertSame('Dupont', $participations[0]['nom']);
        $this->assertNull($participations[0]['confirme']);
    }

    // Confirmer enregistre la réponse
    public function testConfirmer()
    {
        (new Activite($this->pdo))->repondre(12, 7, 'true');
        $this->assertTrue($this->valeur('SELECT confirme FROM Activite WHERE id_activite = 12'));
    }

    // On ne peut répondre qu'une fois
    public function testOnNeRepondQuUneFois()
    {
        $activite = new Activite($this->pdo);
        $activite->repondre(12, 7, 'true');
        $activite->repondre(12, 7, 'false');

        $this->assertTrue($this->valeur('SELECT confirme FROM Activite WHERE id_activite = 12'));
    }

    // On ne peut pas répondre à la place de quelqu'un d'autre
    public function testPasDeReponsePourUnAutre()
    {
        (new Activite($this->pdo))->repondre(12, 3, 'true');
        $this->assertNull($this->valeur('SELECT confirme FROM Activite WHERE id_activite = 12'));
    }

    // Une participation refusée disparaît des activités de la personne
    public function testRefusRetireLActivite()
    {
        $activite = new Activite($this->pdo);
        $activite->repondre(12, 7, 'false');

        $this->assertNotContains('Journées IHM 2024', array_column($activite->mesActivites(7, '', '', '', '', '', 'date', 'DESC'), 'titre'));
    }

    // Le porteur voit les réponses de ses participants
    public function testLePorteurVoitLesReponses()
    {
        $this->assertCount(2, (new Activite($this->pdo))->reponsesParticipants(1));
    }
}
