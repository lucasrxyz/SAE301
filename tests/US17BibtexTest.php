<?php
/*
Rôle : tests de l'US-17 « Importer les publications BibTeX ».
Vérifie la lecture d'un fichier .bib (sans la base).
*/

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../Model/importerBibtex.php';

class US17BibtexTest extends TestCase
{
    // Un article avec titre, année et revue est bien lu
    public function testLireUnArticle()
    {
        $contenu = '@article{dupont2026, title = {Un article}, year = {2026}, journal = {Revue X}}';

        $publications = (new ImporterBibtex(null))->lireFichier($contenu);

        $this->assertCount(1, $publications);
        $this->assertSame('Un article', $publications[0]['titre']);
        $this->assertSame('2026', $publications[0]['annee']);
        $this->assertSame('2026-01-01', $publications[0]['date']);
        $this->assertSame('Article de revue', $publications[0]['type']);
        $this->assertSame('Revue : Revue X', $publications[0]['description']);
    }

    // Deux publications de types différents sont toutes les deux lues
    public function testLireDeuxPublications()
    {
        $contenu = "@article{a, title = {Article}, year = {2025}, journal = {Revue}}\n"
            . "@book{b, title = {Livre}, year = {2024}, publisher = {Éditeur Y}}";

        $publications = (new ImporterBibtex(null))->lireFichier($contenu);

        $this->assertCount(2, $publications);
        $this->assertSame('Ouvrage', $publications[1]['type']);
    }

    // Un type non pris en charge (ici @misc) est ignoré
    public function testTypeInconnuIgnore()
    {
        $contenu = '@misc{m, title = {Divers}, year = {2026}}';
        $this->assertCount(0, (new ImporterBibtex(null))->lireFichier($contenu));
    }

    // Sans lieu (revue, éditeur…), la description est vide
    public function testSansLieuPasDeDescription()
    {
        $contenu = '@article{a, title = {Sans revue}, year = {2026}}';
        $publications = (new ImporterBibtex(null))->lireFichier($contenu);

        $this->assertNull($publications[0]['description']);
    }

    // Une publication sans titre est refusée
    public function testSansTitreRefuse()
    {
        $this->expectException(InvalidArgumentException::class);
        (new ImporterBibtex(null))->lireFichier('@article{a, year = {2026}}');
    }

    // Une année qui n'a pas 4 chiffres est refusée
    public function testAnneeIncorrecteRefusee()
    {
        $this->expectException(InvalidArgumentException::class);
        (new ImporterBibtex(null))->lireFichier('@article{a, title = {Titre}, year = {26}}');
    }
}
