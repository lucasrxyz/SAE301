<?php
/*
Rôle : modèle des campagnes de saisie.
Crée et liste les campagnes, et contrôle leur ouverture ou leur clôture.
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

    public function lister()
    {
        $requete = $this->pdo->query('SELECT id_campagne, nom, date_debut, date_fin, statut FROM Campagne ORDER BY date_debut DESC, id_campagne DESC');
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

    public function changerStatut($idCampagne, $statut)
    {
        if (!in_array($statut, [self::OUVERTE, self::FERMEE], true)) {
            throw new InvalidArgumentException('Statut de campagne invalide.');
        }

        if ($statut === self::OUVERTE) {
            $campagneOuverte = $this->ouverte();
            if ($campagneOuverte && (int) $campagneOuverte['id_campagne'] !== (int) $idCampagne) {
                throw new DomainException('Une autre campagne est déjà ouverte.');
            }
        }

        $requete = $this->pdo->prepare('UPDATE Campagne SET statut = ? WHERE id_campagne = ?');
        $requete->execute([$statut, $idCampagne]);
    }
}
