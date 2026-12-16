<?php
/*
Rôle : tests de l'US-17 « Importer les publications BibTeX », partie enregistrement (avec la base).
*/

require_once __DIR__ . '/AvecBase.php';
require_once __DIR__ . '/../Model/importerBibtex.php';

class US17ImportBibtexEnBaseTest extends AvecBase
{
    // Une publication déjà en base (même titre, même année) est repérée
    public function testDejaPresente()
    {
        $bibtex = new ImporterBibtex($this->pdo);
        $publications = $bibtex->lireFichier('@article{a, title = {Interfaces adaptatives pour la gestion de crise}, year = {2024}}');

        [$analyse, $nbNouvelles] = $bibtex->analyser($publications);

        $this->assertTrue($analyse[0]['deja_presente']);
        $this->assertSame(0, $nbNouvelles);
    }

    // L'import ajoute les nouvelles et ignore celles déjà présentes
    public function testImporter()
    {
        $bibtex = new ImporterBibtex($this->pdo);
        $publications = $bibtex->lireFichier(
            "@article{a, title = {Nouvel article}, year = {2025}, journal = {Revue X}}\n"
            . "@article{b, title = {Interfaces adaptatives pour la gestion de crise}, year = {2024}}"
        );

        $resultat = $bibtex->importer($publications, 1);

        $this->assertSame(['importees' => 1, 'doublons' => 1], $resultat);
        $this->assertSame('Revue : Revue X', $this->valeur("SELECT description FROM Activite WHERE titre = 'Nouvel article'"));
    }
}
