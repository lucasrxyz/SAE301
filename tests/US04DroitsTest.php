<?php
/*
Rôle : tests de l'US-04 « Droits pyramidaux » (classe Droits).
Vérifie que chaque rôle a bien les droits prévus.
Lancer : vendor/bin/phpunit tests
*/

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../Model/Droits.php';

class US04DroitsTest extends TestCase
{
    // Simule une personne connectée : ses rôles et son niveau (0 = le plus haut)
    private function connecter($roles, $niveau)
    {
        $_SESSION['roles'] = $roles;
        $_SESSION['niveau'] = $niveau;
    }

    // Sans rôle, on n'a aucun droit
    public function testSansRoleAucunDroit()
    {
        $_SESSION = [];
        $this->assertFalse(Droits::verifier('declarer_activite'));
    }

    // Un personnel peut déclarer une activité
    public function testPersonnelPeutDeclarerUneActivite()
    {
        $this->connecter(['Personnel'], 4);
        $this->assertTrue(Droits::verifier('declarer_activite'));
    }

    // Un personnel ne voit pas la liste du personnel
    public function testPersonnelNeVoitPasLaListeDuPersonnel()
    {
        $this->connecter(['Personnel'], 4);
        $this->assertFalse(Droits::verifier('voir_personnel'));
    }

    // Le RH ne voit jamais le contenu scientifique
    public function testRhNeVoitPasLeContenuScientifique()
    {
        $this->connecter(['Gestionnaire RH'], 3);
        $this->assertFalse(Droits::verifier('voir_contenu_scientifique'));
    }

    // Le RH peut gérer le personnel
    public function testRhPeutGererLePersonnel()
    {
        $this->connecter(['Gestionnaire RH'], 3);
        $this->assertTrue(Droits::verifier('gerer_personnel'));
    }

    // Un responsable de groupe voit le contenu scientifique
    public function testResponsableDeGroupeVoitLeContenuScientifique()
    {
        $this->connecter(['Responsable de groupe'], 3);
        $this->assertTrue(Droits::verifier('voir_contenu_scientifique'));
    }

    // Seul l'administrateur gère les rôles
    public function testSeulAdministrateurGereLesRoles()
    {
        $this->connecter(['Directeur de labo'], 1);
        $this->assertFalse(Droits::verifier('gerer_roles'));

        $this->connecter(['Administrateur'], 0);
        $this->assertTrue(Droits::verifier('gerer_roles'));
    }

    // Une action qui n'existe pas est toujours refusée
    public function testActionInconnueRefusee()
    {
        $this->connecter(['Administrateur'], 0);
        $this->assertFalse(Droits::verifier('action_qui_n_existe_pas'));
    }

    // Après la connexion, un personnel arrive sur le tableau de bord
    public function testPageAccueilPersonnel()
    {
        $this->connecter(['Personnel'], 4);
        $this->assertSame('index.php?page=tableauDeBord', Droits::pageAccueil());
    }

    // Sans rôle, on arrive sur « Accès refusé »
    public function testPageAccueilSansRole()
    {
        $_SESSION = [];
        $this->assertSame('index.php?page=accesRefuse', Droits::pageAccueil());
    }

    // Le directeur voit tout le laboratoire (pas besoin de la base : on passe null)
    public function testPerimetreDirecteur()
    {
        $this->connecter(['Directeur de labo'], 1);
        $this->assertSame('laboratoire', Droits::perimetre(null)['type']);
    }

    // Le RH voit aussi tout le laboratoire
    public function testPerimetreRh()
    {
        $this->connecter(['Gestionnaire RH'], 3);
        $this->assertSame('laboratoire', Droits::perimetre(null)['type']);
    }

    // Un personnel ne voit que lui-même
    public function testPerimetrePersonnel()
    {
        $this->connecter(['Personnel'], 4);
        $_SESSION['id_personnel'] = 7;
        $this->assertSame(['type' => 'personnel', 'id' => 7], Droits::perimetre(null));
    }

    // Pour tout le laboratoire, la requête n'a aucun filtre en plus
    public function testConditionPerimetreLaboratoire()
    {
        $this->assertSame(['', []], Droits::conditionPerimetre(['type' => 'laboratoire', 'id' => '']));
    }

    // Pour un groupe, la requête filtre sur ce groupe
    public function testConditionPerimetreGroupe()
    {
        [$condition, $parametres] = Droits::conditionPerimetre(['type' => 'groupe', 'id' => 2]);
        $this->assertStringContainsString('Rattachement.id_groupe = :perimetre', $condition);
        $this->assertSame(['perimetre' => 2], $parametres);
    }
}
