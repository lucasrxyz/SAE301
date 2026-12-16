<?php
/*
Rôle : tests de l'US-03 « Se connecter ».
Seul un compte actif peut se connecter, et le mot de passe est crypté.
*/

require_once __DIR__ . '/AvecBase.php';
require_once __DIR__ . '/../Model/Compte.php';

class US03ConnexionTest extends AvecBase
{
    // Un compte actif est trouvé
    public function testCompteActifTrouve()
    {
        $compte = (new Compte($this->pdo))->trouverActif('jdupont');
        $this->assertSame(1, $compte['id_personnel']);
    }

    // Un compte désactivé (personne partie) ne peut pas se connecter
    public function testCompteDesactiveRefuse()
    {
        $this->assertFalse((new Compte($this->pdo))->trouverActif('pgarnier'));
    }

    // Un identifiant inconnu est refusé
    public function testIdentifiantInconnuRefuse()
    {
        $this->assertFalse((new Compte($this->pdo))->trouverActif('personne'));
    }

    // Le mot de passe est crypté : seul le bon mot de passe marche
    public function testMotDePasseCrypte()
    {
        $comptes = new Compte($this->pdo);
        $comptes->creer(4, 'lbernard', 'Secret123!', 6);

        $compte = $comptes->trouverActif('lbernard');

        $this->assertNotSame('Secret123!', $compte['mot_de_passe_hash']);
        $this->assertTrue(password_verify('Secret123!', $compte['mot_de_passe_hash']));
        $this->assertFalse(password_verify('mauvais', $compte['mot_de_passe_hash']));
    }

    // Un identifiant déjà pris est repéré
    public function testIdentifiantDejaPris()
    {
        $this->assertTrue((new Compte($this->pdo))->identifiantPris('admin'));
    }

    // Les rôles arrivent du plus haut au plus bas
    public function testRolesDuPlusHautAuPlusBas()
    {
        $roles = (new Compte($this->pdo))->roles(3);
        $this->assertSame('Directeur de laboratoire', $roles[0]['nom_role']);
        $this->assertSame('Personnel', $roles[1]['nom_role']);
    }

    // Seul un administrateur peut donner le rôle d'administrateur
    public function testRoleAdministrateurReserve()
    {
        $noms = array_column((new Compte($this->pdo))->rolesAttribuables(false), 'nom_role');
        $this->assertNotContains('Administrateur fonctionnel', $noms);
    }
}
