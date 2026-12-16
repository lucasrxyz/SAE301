<?php
/*
Rôle : base commune des tests qui ont besoin de la base de données.
Avant CHAQUE test, on recrée une base de test propre avec Model/base.sql.
Ce n'est JAMAIS Supabase : c'est la base PostgreSQL locale de Docker (port 5433).
  1. Installer Docker (Docker Desktop sous Windows ou Mac), puis lancer la base :
       cd docker && docker compose up -d base
  2. Installer PHPUnit, depuis la racine du projet :
       composer install
  3. Activer l'extension PostgreSQL de PHP : dans php.ini, enlever le ; devant
       extension=pdo_pgsql
*/

use PHPUnit\Framework\TestCase;

abstract class AvecBase extends TestCase
{
    // Connexion à la base de test, utilisable dans chaque test
    protected $pdo;

    protected function setUp(): void
    {
        $adresse = 'pgsql:host=127.0.0.1;port=5433;dbname=';

        // Sans base locale (ou sans l'extension pdo_pgsql), les tests sont sautés au lieu de planter
        try {
            $serveur = new PDO($adresse . 'postgres', 'postgres', 'sae301');
        } catch (PDOException $erreur) {
            $this->markTestSkipped('Base de test absente (docker compose up -d base) : ' . $erreur->getMessage());
        }

        // La base de test est séparée de celle du site Docker
        $existe = $serveur->query("SELECT COUNT(*) FROM pg_database WHERE datname = 'sae301_test'")->fetchColumn();
        if (!$existe) {
            $serveur->exec('CREATE DATABASE sae301_test');
        }

        $this->pdo = new PDO($adresse . 'sae301_test', 'postgres', 'sae301');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        // base.sql supprime les tables puis les recrée avec les données de départ
        $this->pdo->exec(file_get_contents(__DIR__ . '/../Model/base.sql'));
    }

    // Petit raccourci : exécute une requête et renvoie la première valeur
    protected function valeur($sql, $parametres = [])
    {
        $requete = $this->pdo->prepare($sql);
        $requete->execute($parametres);
        return $requete->fetchColumn();
    }
}
