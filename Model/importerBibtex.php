<?php
/*
Rôle : modèle d'import des publications BibTeX.
Lit un fichier .bib, repère les publications prises en charge et les enregistre comme activités.
*/

class ImporterBibtex
{
    const TYPES = [
        'article' => ['Article de revue', 'Revue', 'journal'],
        'inproceedings' => ['Communication en conférence avec actes', 'Conférence', 'booktitle'],
        'book' => ['Ouvrage', 'Éditeur', 'publisher'],
        'incollection' => ['Chapitre d\'ouvrage', 'Ouvrage', 'booktitle']
    ];

    private $pdo;

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }

    // Lit les entrées BibTeX prises en charge et prépare leurs informations.
    public function lireFichier($contenu)
    {
        $publications = [];
        $position = 0;

        while (preg_match('/@([a-zA-Z]+)\s*([({])/', $contenu, $correspondance, PREG_OFFSET_CAPTURE, $position)) {
            $typeEntree = strtolower($correspondance[1][0]);
            $delimiteur = $correspondance[2][0];
            $debutCorps = $correspondance[0][1] + strlen($correspondance[0][0]);
            [$corps, $position] = $this->lireCorpsEntree($contenu, $debutCorps, $delimiteur);

            if (!isset(self::TYPES[$typeEntree])) {
                continue;
            }

            $champs = $this->lireChamps($corps);
            $titre = trim($champs['title'] ?? '');
            $annee = trim($champs['year'] ?? '');

            if ($titre === '' || !preg_match('/^\d{4}$/', $annee)) {
                throw new InvalidArgumentException('Une publication BibTeX doit contenir un titre et une année sur quatre chiffres.');
            }
            if ($this->longueurTexte($titre) > 255) {
                throw new InvalidArgumentException('Le titre d’une publication ne peut pas dépasser 255 caractères.');
            }

            [$nomType, $libelleLieu, $champLieu] = self::TYPES[$typeEntree];
            $lieu = trim($champs[$champLieu] ?? '');
            $publications[] = [
                'titre' => $titre,
                'annee' => $annee,
                'date' => $annee . '-01-01',
                'type' => $nomType,
                'description' => $lieu === '' ? null : $libelleLieu . ' : ' . $lieu
            ];
        }

        return $publications;
    }

    // Ajoute un statut « nouvelle » ou « déjà présente » à chaque entrée.
    public function analyser($publications)
    {
        $publicationsAnalysees = [];
        $clesVues = [];
        $nbNouvelles = 0;

        foreach ($publications as $publication) {
            $cle = strtolower($publication['titre']) . '|' . $publication['annee'];
            $dejaPresente = $this->existe($publication['titre'], $publication['date']) || isset($clesVues[$cle]);
            $clesVues[$cle] = true;
            $publication['deja_presente'] = $dejaPresente;
            if (!$dejaPresente) {
                $nbNouvelles++;
            }
            $publicationsAnalysees[] = $publication;
        }

        return [$publicationsAnalysees, $nbNouvelles];
    }

    // Enregistre uniquement les nouvelles publications et renvoie le nombre de doublons ignorés.
    public function importer($publications, $idPersonnel)
    {
        $resultat = ['importees' => 0, 'doublons' => 0];
        $idTypes = $this->idTypes($publications);

        $this->pdo->beginTransaction();
        try {
            foreach ($publications as $publication) {
                if ($this->existe($publication['titre'], $publication['date'])) {
                    $resultat['doublons']++;
                    continue;
                }

                $requete = $this->pdo->prepare('INSERT INTO Activite (id_type, id_personnel, titre, description, date_debut, date_fin) VALUES (?, ?, ?, ?, ?, ?)');
                $requete->execute([
                    $idTypes[$publication['type']],
                    $idPersonnel,
                    $publication['titre'],
                    $publication['description'],
                    $publication['date'],
                    $publication['date']
                ]);
                $resultat['importees']++;
            }
            $this->pdo->commit();
        } catch (Throwable $erreur) {
            $this->pdo->rollBack();
            throw $erreur;
        }

        return $resultat;
    }

    // Vrai si une activité porte déjà le même titre et la même année.
    private function existe($titre, $date)
    {
        $annee = (int) substr($date, 0, 4);
        $requete = $this->pdo->prepare("SELECT COUNT(*) FROM Activite
            JOIN TypeActivite ON TypeActivite.id_type = Activite.id_type
            WHERE TypeActivite.categorie = 'Publication'
            AND LOWER(Activite.titre) = LOWER(?)
            AND Activite.date_debut::date >= ?::date
            AND Activite.date_debut::date < ?::date");
        $requete->execute([$titre, $annee . '-01-01', ($annee + 1) . '-01-01']);
        return $requete->fetchColumn() > 0;
    }

    private function idTypes($publications)
    {
        $requete = $this->pdo->prepare('SELECT id_type FROM TypeActivite WHERE nom_type = ?');
        $idTypes = [];
        $nomsTypes = array_unique(array_column($publications, 'type'));
        foreach ($nomsTypes as $nomType) {
            $requete->execute([$nomType]);
            $idType = $requete->fetchColumn();
            if ($idType === false) {
                throw new RuntimeException('Le type d’activité « ' . $nomType . ' » est absent de la base de données.');
            }
            $idTypes[$nomType] = $idType;
        }
        return $idTypes;
    }

    private function lireCorpsEntree($contenu, $debut, $delimiteur)
    {
        $profondeur = 1;
        $profondeurAccolades = 0;
        $dansGuillemets = false;
        $echappe = false;
        $longueur = strlen($contenu);

        for ($i = $debut; $i < $longueur; $i++) {
            $caractere = $contenu[$i];
            if ($echappe) {
                $echappe = false;
                continue;
            }
            if ($caractere === '\\') {
                $echappe = true;
                continue;
            }
            if ($caractere === '"' && ($delimiteur !== '{' || $profondeur === 1) && ($delimiteur !== '(' || $profondeurAccolades === 0)) {
                $dansGuillemets = !$dansGuillemets;
                continue;
            }
            if ($dansGuillemets) {
                continue;
            }

            if ($delimiteur === '{') {
                if ($caractere === '{') {
                    $profondeur++;
                } elseif ($caractere === '}' && --$profondeur === 0) {
                    return [substr($contenu, $debut, $i - $debut), $i + 1];
                }
            } else {
                if ($caractere === '{') {
                    $profondeurAccolades++;
                } elseif ($caractere === '}' && $profondeurAccolades > 0) {
                    $profondeurAccolades--;
                } elseif ($profondeurAccolades === 0 && $caractere === '(') {
                    $profondeur++;
                } elseif ($profondeurAccolades === 0 && $caractere === ')' && --$profondeur === 0) {
                    return [substr($contenu, $debut, $i - $debut), $i + 1];
                }
            }
        }

        throw new InvalidArgumentException('Le fichier BibTeX contient une entrée incomplète.');
    }

    private function lireChamps($corps)
    {
        $segments = $this->separerAuNiveauPrincipal($corps);
        array_shift($segments);
        $champs = [];

        foreach ($segments as $segment) {
            $separateur = strpos($segment, '=');
            if ($separateur === false) {
                continue;
            }
            $nom = strtolower(trim(substr($segment, 0, $separateur)));
            if ($nom === '') {
                continue;
            }
            $valeur = trim(substr($segment, $separateur + 1));
            $valeur = preg_replace('/\s*#\s*/u', ' ', $valeur);
            if (strlen($valeur) >= 2 && $valeur[0] === '{' && substr($valeur, -1) === '}') {
                $valeur = substr($valeur, 1, -1);
            } elseif (strlen($valeur) >= 2 && $valeur[0] === '"' && substr($valeur, -1) === '"') {
                $valeur = substr($valeur, 1, -1);
            }
            $valeur = str_replace(['\\%', '\\&', '\\_', '\\{', '\\}'], ['%', '&', '_', '{', '}'], $valeur);
            $champs[$nom] = trim(str_replace(['{', '}'], '', $valeur));
        }

        return $champs;
    }

    private function separerAuNiveauPrincipal($texte)
    {
        $segments = [];
        $debut = 0;
        $profondeur = 0;
        $dansGuillemets = false;
        $echappe = false;

        for ($i = 0, $longueur = strlen($texte); $i < $longueur; $i++) {
            $caractere = $texte[$i];
            if ($echappe) {
                $echappe = false;
                continue;
            }
            if ($caractere === '\\') {
                $echappe = true;
                continue;
            }
            if ($caractere === '"' && $profondeur === 0) {
                $dansGuillemets = !$dansGuillemets;
            } elseif (!$dansGuillemets && $caractere === '{') {
                $profondeur++;
            } elseif (!$dansGuillemets && $caractere === '}') {
                $profondeur--;
            } elseif (!$dansGuillemets && $profondeur === 0 && $caractere === ',') {
                $segments[] = substr($texte, $debut, $i - $debut);
                $debut = $i + 1;
            }
        }
        $segments[] = substr($texte, $debut);
        return $segments;
    }

    private function longueurTexte($texte)
    {
        if (function_exists('mb_strlen')) {
            return mb_strlen($texte, 'UTF-8');
        }
        $longueur = preg_match_all('/./us', $texte);
        if ($longueur === false) {
            throw new InvalidArgumentException('Le fichier BibTeX doit être encodé en UTF-8.');
        }
        return $longueur;
    }
}
