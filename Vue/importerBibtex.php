<?php
/*
Vue : page d'import des publications BibTeX.
*/

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Importer des publications BibTeX</title>
    <link rel="stylesheet" href="Vue/style.css">
</head>
<body>
    <?php require __DIR__ . '/navbar.php'; ?>

    <main class="page-contenu">
        <h1>Importer des publications depuis un fichier BibTeX</h1>
        <p>Choisissez le personnel et son fichier .bib. Vérifiez l’aperçu avant d’ajouter les nouvelles publications.</p>

        <?php if ($erreurBibtex !== ''): ?>
            <p class="message-erreur"><?= htmlspecialchars($erreurBibtex) ?></p>
        <?php endif; ?>

        <?php if ($messageImport !== ''): ?>
            <p class="message-succes"><?= htmlspecialchars($messageImport) ?></p>
        <?php endif; ?>

        <?php if ($campagneOuverte): ?>
        <form method="post" action="index.php?page=importerBibtex" enctype="multipart/form-data">
            <label for="id_personnel"><?= $peutChoisirPersonnel ? 'Personnel' : 'Votre profil' ?></label>
            <select name="id_personnel" id="id_personnel" required <?= $peutChoisirPersonnel ? '' : 'disabled' ?>>
                <?php if ($peutChoisirPersonnel): ?>
                    <option value="">-- Choisir un personnel --</option>
                <?php endif; ?>
                <?php foreach ($personnels as $personnel): ?>
                    <option value="<?= (int) $personnel['id'] ?>" <?= $idPersonnel === (int) $personnel['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($personnel['prenom'] . ' ' . $personnel['nom']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (!$peutChoisirPersonnel): ?>
                <input type="hidden" name="id_personnel" value="<?= $idPersonnel ?>">
            <?php endif; ?>
            <label for="fichier">Fichier BibTeX (5 Mo maximum)</label>
            <input type="file" name="fichier" id="fichier" accept=".bib" required>
            <button type="submit" name="previsualiser" value="1">Prévisualiser</button>
        </form>
        <?php endif; ?>

        <?php if ($publicationsApercu): ?>
            <h2>Aperçu des publications</h2>
            <p><?= count($publicationsApercu) ?> publication(s) trouvée(s), dont <?= $nbNouvelles ?> nouvelle(s).</p>
            <div class="tableau-defilant">
                <table>
                    <tr>
                        <th>Titre</th>
                        <th>Année</th>
                        <th>Type</th>
                        <th>Revue / conférence</th>
                        <th>Statut</th>
                    </tr>
                    <?php foreach ($publicationsApercu as $publication): ?>
                        <tr>
                            <td><?= htmlspecialchars($publication['titre']) ?></td>
                            <td><?= htmlspecialchars($publication['annee']) ?></td>
                            <td><?= htmlspecialchars($publication['type']) ?></td>
                            <td><?= htmlspecialchars($publication['description'] ?? '—') ?></td>
                            <td><?= $publication['deja_presente'] ? 'Déjà présente' : 'Nouvelle' ?></td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            </div>

            <?php if ($nbNouvelles > 0 && $campagneOuverte): ?>
                <form method="post" action="index.php?page=importerBibtex">
                    <input type="hidden" name="id_personnel" value="<?= $idPersonnel ?>">
                    <button type="submit" name="importer" value="1">Importer les <?= $nbNouvelles ?> nouvelle(s) publication(s)</button>
                </form>
            <?php endif; ?>
        <?php endif; ?>
    </main>
</body>
</html>
