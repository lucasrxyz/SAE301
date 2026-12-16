--liquibase formatted sql

-- Changelog Liquibase de la base du laboratoire
-- Chaque changeset est appliqué une seule fois : Liquibase retient ceux déjà faits
-- Pour un nouveau changement : ajouter un nouveau changeset à la fin, ne jamais modifier un ancien

--changeset aissa:1
-- Table des personnels du laboratoire
CREATE TABLE Personnel (
    id serial PRIMARY KEY,
    nom varchar(50) NOT NULL,
    prenom varchar(50) NOT NULL,
    mail varchar(60) NOT NULL,
    id_orcid varchar(19),
    id_idhal varchar(100) UNIQUE,
    actif BOOLEAN NOT NULL DEFAULT TRUE,
    date_arrivee DATE NOT NULL,
    date_depart DATE,
    CHECK (date_depart IS NULL OR date_depart >= date_arrivee)
);
--rollback DROP TABLE Personnel;

--changeset aissa:2
-- Historique des statuts d'un personnel
CREATE TABLE Personnel_Statut_Historique (
    id serial PRIMARY KEY,
    id_personnel INT NOT NULL REFERENCES Personnel(id),
    statut varchar(50) NOT NULL,
    quotite_recherche DECIMAL NOT NULL,
    date_debut DATE NOT NULL,
    date_fin DATE,
    CHECK (date_fin IS NULL OR date_fin >= date_debut)
);
--rollback DROP TABLE Personnel_Statut_Historique;

--changeset aissa:3
-- Historique des noms d'un personnel
CREATE TABLE Personnel_Nom_Historique (
    id serial PRIMARY KEY,
    id_personnel INT NOT NULL REFERENCES Personnel(id),
    ancien_nom varchar(50) NOT NULL,
    date_changement DATE NOT NULL
);
--rollback DROP TABLE Personnel_Nom_Historique;

--changeset aissa:4
-- Rôles du site (0 = le plus de droits)
CREATE TABLE Role (
    id_role serial PRIMARY KEY,
    nom_role TEXT NOT NULL,
    niveau_pyramidal INT NOT NULL
);
--rollback DROP TABLE Role;

--changeset aissa:5
-- Comptes de connexion
CREATE TABLE Compte (
    id_compte serial PRIMARY KEY,
    id_personnel INT NOT NULL REFERENCES Personnel(id),
    identifiant varchar(100) NOT NULL UNIQUE,
    mot_de_passe_hash varchar(255) NOT NULL,
    actif BOOLEAN NOT NULL DEFAULT TRUE,
    date_activation DATE NOT NULL,
    date_desactivation DATE,
    CHECK (date_desactivation IS NULL OR date_desactivation >= date_activation)
);
--rollback DROP TABLE Compte;

--changeset aissa:6
-- Rôles attribués à chaque compte
CREATE TABLE Compte_Role (
    id_compte INT NOT NULL REFERENCES Compte(id_compte),
    id_role INT NOT NULL REFERENCES Role(id_role),
    PRIMARY KEY (id_compte, id_role)
);
--rollback DROP TABLE Compte_Role;

--changeset kieran:7
-- Départements du laboratoire
CREATE TABLE Departement (
    id_departement serial PRIMARY KEY,
    nom varchar(50) NOT NULL,
    date_debut DATE NOT NULL,
    date_fin DATE,
    CHECK (date_fin IS NULL OR date_fin >= date_debut)
);
--rollback DROP TABLE Departement;

--changeset kieran:8
-- Groupes, chacun dans un département
CREATE TABLE Groupe (
    id_groupe serial PRIMARY KEY,
    id_departement INT NOT NULL REFERENCES Departement(id_departement),
    nom varchar(255) NOT NULL,
    date_debut DATE NOT NULL,
    date_fin DATE,
    CHECK (date_fin IS NULL OR date_fin >= date_debut)
);
--rollback DROP TABLE Groupe;

--changeset kieran:9
-- Rattachement d'un personnel à un groupe ou un département
CREATE TABLE Rattachement (
    id serial PRIMARY KEY,
    id_personnel INT NOT NULL REFERENCES Personnel(id),
    id_departement INT REFERENCES Departement(id_departement),
    id_groupe INT REFERENCES Groupe(id_groupe),
    type_rattachement varchar(20) NOT NULL DEFAULT 'principal'
        CHECK (type_rattachement IN ('principal', 'secondaire')),
    responsable_groupe BOOLEAN NOT NULL DEFAULT FALSE,
    date_debut DATE NOT NULL,
    date_fin DATE,
    CHECK (id_departement IS NOT NULL OR id_groupe IS NOT NULL),
    CHECK (date_fin IS NULL OR date_fin >= date_debut)
);
--rollback DROP TABLE Rattachement;

--changeset kieran:10
-- Types d'activité, rangés par catégorie
CREATE TABLE TypeActivite (
    id_type serial PRIMARY KEY,
    categorie varchar(100) NOT NULL,
    nom_type varchar(100) NOT NULL UNIQUE
);
--rollback DROP TABLE TypeActivite;

--changeset kieran:11
-- Activités (individuelles, ou collectives avec un porteur et des membres)
CREATE TABLE Activite (
    id_activite serial PRIMARY KEY,
    id_type INT NOT NULL REFERENCES TypeActivite(id_type),
    id_personnel INT NOT NULL REFERENCES Personnel(id),
    titre varchar(255) NOT NULL,
    est_collective BOOLEAN NOT NULL DEFAULT FALSE,
    description TEXT,
    id_activite_principale INT REFERENCES Activite(id_activite),
    role varchar(100),
    confirme BOOLEAN,
    date_debut TIMESTAMP NOT NULL,
    date_fin TIMESTAMP,
    CHECK (date_fin IS NULL OR date_fin >= date_debut)
);
--rollback DROP TABLE Activite;

--changeset brahim:12
-- Campagnes de saisie avec une seule campagne ouverte à la fois
CREATE TABLE Campagne (
    id_campagne serial PRIMARY KEY,
    nom varchar(100) NOT NULL,
    date_debut DATE NOT NULL,
    date_fin DATE NOT NULL,
    statut varchar(10) NOT NULL DEFAULT 'fermé'
        CHECK (statut IN ('ouvert', 'fermé')),
    CHECK (date_fin >= date_debut)
);
CREATE UNIQUE INDEX campagne_une_ouverte
    ON Campagne (statut)
    WHERE statut = 'ouvert';
--rollback DROP INDEX campagne_une_ouverte;
--rollback DROP TABLE Campagne;
