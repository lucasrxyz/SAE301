<?php
/*
Vue : page Générer votre rapport.
Choix de la période, du format (Word, CSV ou LaTeX) et des sections du rapport d'activités.
*/

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Générer votre rapport</title>
    <link rel="stylesheet" href="Vue/style.css">
</head>
<body>

    <?php require __DIR__ . '/navbar.php'; ?>

    <main class="page-contenu formulaire-page">
        <section class="formulaire-carte">
            <p class="formulaire-surtitre">Rapports d'activitées</p>
            <h1>Générer Rapport</h1>

            <!-- Message d'erreur (ex. format invalide), rempli par le Model -->
            <?php if ($erreurRapport !== ''): ?>
                <p class="message-erreur"><?= htmlspecialchars($erreurRapport) ?></p>
            <?php endif; ?>

            <!-- Formulaire : format + période du rapport -->
            <form action="index.php?page=genererRapport" method="post" class="formulaire-vertical">

                <!-- Format de sortie : les valeurs doivent correspondre aux tests du Présentateur
                 ('csv', 'word' et 'latex') -->
                <label for="formatRapport">Selectionnez le format désiré</label>
                <select id="formatRapport" name="formatRapport" required>
                    <option value="">-- Choisir un format --</option>
                    <option value="csv" <?= $format === 'csv' ? 'selected' : '' ?>>Format CSV</option>
                    <option value="word" <?= $format === 'word' ? 'selected' : '' ?>>Format WORD (.doc)</option>
                    <option value="latex" <?= $format === 'latex' ? 'selected' : '' ?>>Format LaTeX (.tex)</option>
                </select>

                <!-- Sections à mettre dans le rapport : toutes cochées par défaut -->
                <fieldset>
                    <legend>Sections du rapport</legend>
                    <?php foreach ($sectionsRapport as $code => $titreSection): ?>
                        <label class="case-a-cocher">
                            <input type="checkbox" name="sections[]" value="<?= htmlspecialchars($code) ?>" <?= in_array($code, $sectionsChoisies) ? 'checked' : '' ?>>
                            <?= htmlspecialchars($titreSection) ?>
                        </label>
                    <?php endforeach; ?>
                </fieldset>

                <label for="id_campagne">Campagne de référence</label>
                <select id="id_campagne" name="id_campagne" required>
                    <option value="">-- Choisir une campagne --</option>
                    <?php foreach ($campagnes as $campagne): ?>
                        <option value="<?= (int) $campagne['id_campagne'] ?>" <?= $idCampagne === (int) $campagne['id_campagne'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($campagne['nom'] . ' (' . date('d/m/Y', strtotime($campagne['date_debut'])) . ' – ' . date('d/m/Y', strtotime($campagne['date_fin'])) . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (!$campagnes): ?>
                    <p class="aide">Aucune campagne n’est disponible pour générer un rapport.</p>
                <?php endif; ?>
                    
                    <!-- name="enregistrer" : c'est ce que le Model teste avec isset() -->
                <button type="submit" name="enregistrer">Générer mon rapport</button>
            </form>
        </section>
    </main>

    <footer class="footer">
        <p>&copy; <?= date('Y') ?> Université Polytechnique Hauts-de-France - Tous droits réservés</p>
        <ul class="footer-liens">
            <li><a href="#">Mentions légales</a></li>
            <li><a href="#">Contact</a></li>
            <li><a href="#">Accessibilité</a></li>
        </ul>
    </footer>
</body>
</html>