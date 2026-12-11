# SAE301

Les enseignements importés depuis un fichier ICS (US-12) sont enregistrés dans la table `Activite`, avec le type d'activité « Cours ». Les heures de début et de fin sont dans `date_debut` et `date_fin` (TIMESTAMP).

Les publications peuvent aussi être importées depuis un fichier BibTeX : les articles, communications, ouvrages et chapitres sont enregistrés dans `Activite`, après vérification des doublons.
