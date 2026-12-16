<?php
/*
Rôle : tests de l'US-04 « Droits pyramidaux », partie périmètre (avec la base).
Un responsable voit son groupe ou son département, pas plus.
*/

require_once __DIR__ . '/AvecBase.php';
require_once __DIR__ . '/../Model/Droits.php';
require_once __DIR__ . '/../Model/Personnel.php';

class US04PerimetreTest extends AvecBase
{
    // Jean Dupont est responsable du groupe 1 : il voit ce groupe
    public function testResponsableDeGroupe()
    {
        $_SESSION = ['roles' => ['Responsable de groupe', 'Personnel'], 'niveau' => 3, 'id_personnel' => 1];
        $this->assertEquals(['type' => 'groupe', 'id' => 1], Droits::perimetre($this->pdo));
    }

    // Hugo Moreau est responsable du département 1 : il voit ce département
    public function testResponsableDeDepartement()
    {
        $_SESSION = ['roles' => ['Responsable de département', 'Personnel'], 'niveau' => 2, 'id_personnel' => 8];
        $this->assertEquals(['type' => 'departement', 'id' => 1], Droits::perimetre($this->pdo));
    }

    // Un responsable de groupe ne trouve pas une personne d'un autre groupe
    public function testPersonneHorsPerimetreInvisible()
    {
        $personnel = new Personnel($this->pdo);
        $groupe1 = ['type' => 'groupe', 'id' => 1];

        // Lucas Bernard (4) est dans le groupe 1, Sophie Durand (5) dans le groupe 3
        $this->assertNotFalse($personnel->trouverDansPerimetre(4, $groupe1));
        $this->assertFalse($personnel->trouverDansPerimetre(5, $groupe1));
    }
}
