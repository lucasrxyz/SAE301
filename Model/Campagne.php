<?php
/*
Rôle : modèle des campagnes de saisie.
Crée et liste les campagnes, contrôle leur ouverture, leur clôture et leur réouverture,
et trace chaque action dans le journal des campagnes.
*/

class Campagne
{
    const OUVERTE = 'ouvert';
    const FERMEE = 'fermé';

    private $pdo;

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }

    // Toutes les campagnes ; deja_cloturee vaut 1 si la campagne a déjà été fermée au moins une fois
    public function lister()
    {
        $requete = $this->pdo->query(
            "SELECT c.id_campagne, c.nom, c.date_debut, c.date_fin, c.statut,
                    (EXISTS (SELECT 1 FROM Campagne_Journal j
                             WHERE j.id_campagne = c.id_campagne AND j.action = 'fermeture'))::int AS deja_cloturee
             FROM Campagne c
             ORDER BY c.date_debut DESC, c.id_campagne DESC"
        );
        return $requete->fetchAll(PDO::FETCH_ASSOC);
    }

    public function ouverte()
    {
        $requete = $this->pdo->prepare("SELECT id_campagne, nom, date_debut, date_fin, statut FROM Campagne WHERE statut = ?");
        $requete->execute([self::OUVERTE]);
        $campagne = $requete->fetch(PDO::FETCH_ASSOC);
        return $campagne === false ? null : $campagne;
    }

    public function trouver($idCampagne)
    {
        $requete = $this->pdo->prepare('SELECT id_campagne, nom, date_debut, date_fin, statut FROM Campagne WHERE id_campagne = ?');
        $requete->execute([$idCampagne]);
        $campagne = $requete->fetch(PDO::FETCH_ASSOC);
        return $campagne === false ? null : $campagne;
    }

    public function creer($nom, $dateDebut, $dateFin)
    {
        $requete = $this->pdo->prepare('INSERT INTO Campagne (nom, date_debut, date_fin) VALUES (?, ?, ?)');
        $requete->execute([$nom, $dateDebut, $dateFin]);
    }

    // Vrai si la campagne a déjà été clôturée au moins une fois
    public function aDejaEteFermee($idCampagne)
    {
        $requete = $this->pdo->prepare("SELECT 1 FROM Campagne_Journal WHERE id_campagne = ? AND action = 'fermeture' LIMIT 1");
        $requete->execute([$idCampagne]);
        return $requete->fetchColumn() !== false;
    }

    // Ouverture (première fois) ou fermeture, tracée dans le journal
    public function changerStatut($idCampagne, $statut, $idCompte)
    {
        if (!in_array($statut, [self::OUVERTE, self::FERMEE], true)) {
            throw new InvalidArgumentException('Statut de campagne invalide.');
        }

        if ($statut === self::OUVERTE) {
            $campagneOuverte = $this->ouverte();
            if ($campagneOuverte && (int) $campagneOuverte['id_campagne'] !== (int) $idCampagne) {
                throw new DomainException('Une autre campagne est déjà ouverte.');
            }
            if ($this->aDejaEteFermee($idCampagne)) {
                throw new DomainException('Cette campagne a été clôturée : seule une réouverture justifiée est possible.');
            }
        }

        $this->modifierStatutEtJournaliser(
            $idCampagne,
            $statut,
            $idCompte,
            $statut === self::OUVERTE ? 'ouverture' : 'fermeture'
        );
    }

    // Réouverture exceptionnelle d'une campagne clôturée, avec motif obligatoire
    public function rouvrir($idCampagne, $idCompte, $motif)
    {
        $campagne = $this->trouver($idCampagne);
        if (!$campagne) {
            throw new DomainException('Cette campagne n’existe pas.');
        }
        if ($campagne['statut'] !== self::FERMEE || !$this->aDejaEteFermee($idCampagne)) {
            throw new DomainException('Seule une campagne clôturée peut être rouverte.');
        }
        if ($this->ouverte()) {
            throw new DomainException('Une autre campagne est déjà ouverte.');
        }

        $this->modifierStatutEtJournaliser($idCampagne, self::OUVERTE, $idCompte, 'reouverture', $motif);
    }

    // Historique des actions d'une campagne, de la plus récente à la plus ancienne
    public function journal($idCampagne)
    {
        $requete = $this->pdo->prepare(
            "SELECT j.action, j.motif, j.date_action, p.nom, p.prenom
             FROM Campagne_Journal j
             JOIN Compte c ON c.id_compte = j.id_compte
             JOIN Personnel p ON p.id = c.id_personnel
             WHERE j.id_campagne = ?
             ORDER BY j.date_action DESC, j.id DESC"
        );
        $requete->execute([$idCampagne]);
        return $requete->fetchAll(PDO::FETCH_ASSOC);
    }

    // Change le statut et écrit la ligne de journal dans une même transaction
    private function modifierStatutEtJournaliser($idCampagne, $statut, $idCompte, $action, $motif = null)
    {
        $this->pdo->beginTransaction();
        try {
            $requete = $this->pdo->prepare('UPDATE Campagne SET statut = ? WHERE id_campagne = ?');
            $requete->execute([$statut, $idCampagne]);

            $requete = $this->pdo->prepare('INSERT INTO Campagne_Journal (id_campagne, id_compte, action, motif) VALUES (?, ?, ?, ?)');
            $requete->execute([$idCampagne, $idCompte, $action, $motif]);

            $this->pdo->commit();
        } catch (Throwable $erreur) {
            $this->pdo->rollBack();
            throw $erreur;
        }
    }
}