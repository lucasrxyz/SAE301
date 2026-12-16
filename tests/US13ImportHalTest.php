<?php
/*
Rôle : tests de l'US-13 « Importer les publications (HAL) ».
On n'appelle pas le vrai site HAL : on lui donne une fausse réponse XML.
*/

require_once __DIR__ . '/AvecBase.php';
require_once __DIR__ . '/../Model/Publication.php';

class US13ImportHalTest extends AvecBase
{
    // Fabrique une réponse de HAL avec les documents donnés : [titre, date, type]
    private function reponseHal($documents)
    {
        $xml = '<response><result>';
        foreach ($documents as [$titre, $date, $type]) {
            $xml .= '<doc><arr name="title_s"><str>' . $titre . '</str></arr>'
                . '<str name="producedDate_s">' . $date . '</str>'
                . '<str name="docType_s">' . $type . '</str></doc>';
        }
        return simplexml_load_string($xml . '</result></response>');
    }

    // Un article est lu avec son type
    public function testLireUnArticle()
    {
        [$publications, $nbNouvelles] = (new Publication($this->pdo))->lireReponse($this->reponseHal([['Mon article', '2025-03-12', 'ART']]));

        $this->assertSame('Article de revue', $publications[0]['type']);
        $this->assertSame(1, $nbNouvelles);
    }

    // HAL donne parfois seulement l'année et le mois : on complète au 1er
    public function testDateIncompleteCompletee()
    {
        [$publications] = (new Publication($this->pdo))->lireReponse($this->reponseHal([['Article', '2025-03', 'ART']]));
        $this->assertSame('2025-03-01', $publications[0]['date']);
    }

    // Un type que l'on ne gère pas (une thèse) est compté et ignoré
    public function testTypeNonGereIgnore()
    {
        [$publications, , $nbAutresTypes] = (new Publication($this->pdo))->lireReponse($this->reponseHal([['Ma thèse', '2025', 'THESE']]));

        $this->assertCount(0, $publications);
        $this->assertSame(1, $nbAutresTypes);
    }

    // Une publication déjà en base (même titre, même date) est repérée
    public function testDejaPresente()
    {
        [$publications, $nbNouvelles] = (new Publication($this->pdo))->lireReponse($this->reponseHal([['Interfaces adaptatives pour la gestion de crise', '2024-03-10', 'ART']]));

        $this->assertTrue($publications[0]['deja_presente']);
        $this->assertSame(0, $nbNouvelles);
    }

    // L'import n'ajoute que les nouvelles publications
    public function testImporterSeulementLesNouvelles()
    {
        $publication = new Publication($this->pdo);
        [$publications] = $publication->lireReponse($this->reponseHal([
            ['Nouvel article', '2025-03-12', 'ART'],
            ['Interfaces adaptatives pour la gestion de crise', '2024-03-10', 'ART']
        ]));

        $this->assertSame(1, $publication->importer($publications, 1));
        $this->assertTrue($publication->existe('Nouvel article', '2025-03-12'));
    }
}
