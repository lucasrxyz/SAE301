<?php
/*
Vue : page de connexion.
Formulaire identifiant / mot de passe, avec le message d'erreur s'il y en a un.
*/

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Connexion | Université Polytechnique Hauts-de-France</title>
    <link rel="stylesheet" href="Vue/style.css">
</head>
<body>

    <?php // Barre simple avec le logo, car personne n'est connecté ?>
    <nav class="navbar">
          <div class="navbar-logo">
              <img src="Vue/images/logo-uphf.png" alt="Université Polytechnique Hauts-de-France">
          </div>
    </nav>

    <main class="page-contenu connexion-page">
        <section class="connexion-panel" aria-labelledby="titre-connexion">
            <p class="connexion-surtitre">Espace personnel</p>
            <h1 id="titre-connexion">Connexion</h1>
            <p>Identifiez-vous pour accéder à la liste du personnel.</p>

            <?php // Message si la connexion a échoué ?>
            <?php if ($erreur !== ''): ?>
                <p class="connexion-erreur" role="alert"><?= htmlspecialchars($erreur) ?></p>
            <?php endif; ?>

            <?php // Formulaire de connexion ?>
            <form class="connexion-form" action="index.php?page=connexion" method="post">
                <label for="identifiant">Identifiant</label>
                <input type="text" name="identifiant" id="identifiant" autocomplete="username" required value="<?= htmlspecialchars($identifiant) ?>">

                <label for="mot_de_passe">Mot de passe</label>
                <input type="password" name="mot_de_passe" id="mot_de_passe" autocomplete="current-password" required>

                <button type="submit">Envoyer</button>
            </form>
        </section>
    </main>

    <?php // Pied de page ?>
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