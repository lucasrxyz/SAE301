# SAE301

Les enseignements importés depuis un fichier ICS (US-12) sont enregistrés dans la table `Activite`, avec le type d'activité « Cours ». Les heures de début et de fin sont dans `date_debut` et `date_fin` (TIMESTAMP).

Les publications peuvent aussi être importées depuis un fichier BibTeX : les articles, communications, ouvrages et chapitres sont enregistrés dans `Activite`, après vérification des doublons.

Les campagnes de saisie sont créées et ouvertes par les gestionnaires RH ou l'administrateur fonctionnel. Une seule campagne peut être ouverte à la fois ; sa période de référence est utilisée pour générer les rapports.
