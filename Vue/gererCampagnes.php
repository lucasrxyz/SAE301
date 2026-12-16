<?php
/*
Vue : création et gestion des campagnes de saisie.
*/

$libellesAction = [
    'ouverture' => 'Ouverture',
    'fermeture' => 'Fermeture',
    'reouverture' => 'Réouverture'
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gérer les campagnes</title>
    <link rel="stylesheet" href="Vue/style.css">
</head>
<body>
    <?php require __DIR__ . '/navbar.php'; ?>

    <main class="page-contenu formulaire-page">
        <section class="formulaire-carte">
            <p class="formulaire-surtitre">Saisie des activités</p>
            <h1>Gérer les campagnes</h1>

            <?php if ($erreurCampagne !== ''): ?>
                <p class="message-erreur"><?= htmlspecialchars($erreurCampagne) ?></p>
            <?php endif; ?>
            <?php if ($messageCampagne !== ''): ?>
                <p class="message-succes"><?= htmlspecialchars($messageCampagne) ?></p>
            <?php endif; ?>

            <h2>Créer une campagne</h2>
            <form action="index.php?page=gererCampagnes" method="post" class="formulaire-vertical">
                <label for="nom">Nom de la campagne</label>
                <input type="text" name="nom" id="nom" maxlength="100" value="<?= htmlspecialchars($nom) ?>" required>

                <label for="date_debut">Début de la période de référence</label>
                <input type="date" name="date_debut" id="date_debut" value="<?= htmlspecialchars($dateDebut) ?>" required>

                <label for="date_fin">Fin de la période de référence</label>
                <input type="date" name="date_fin" id="date_fin" value="<?= htmlspecialchars($dateFin) ?>" required>

                <button type="submit" name="creer" value="1">Créer la campagne</button>
            </form>
        </section>

        <section class="liste-activites">
            <h2>Campagnes existantes</h2>
            <?php if ($campagnes): ?>
                <div class="tableau-defilant">
                    <table>
                        <tr>
                            <th>Nom</th>
                            <th>Période de référence</th>
                            <th>Statut</th>
                            <th>Action</th>
                            <th>Historique</th>
                        </tr>
                        <?php foreach ($campagnes as $campagne): ?>
                            <?php
                            $estOuverte = $campagne['statut'] === Campagne::OUVERTE;
                            $estCloturee = !$estOuverte && (int) $campagne['deja_cloturee'] === 1;
                            $journal = $journaux[$campagne['id_campagne']] ?? [];
                            ?>
                            <tr>
                                <td><?= htmlspecialchars($campagne['nom']) ?></td>
                                <td><?= date('d/m/Y', strtotime($campagne['date_debut'])) ?> – <?= date('d/m/Y', strtotime($campagne['date_fin'])) ?></td>
                                <td><?= $estOuverte ? 'Ouverte' : ($estCloturee ? 'Clôturée' : 'Fermée') ?></td>
                                <td>
                                    <?php if ($estOuverte): ?>
                                        <form action="index.php?page=gererCampagnes" method="post">
                                            <input type="hidden" name="id_campagne" value="<?= (int) $campagne['id_campagne'] ?>">
                                            <input type="hidden" name="statut" value="<?= Campagne::FERMEE ?>">
                                            <button type="submit" name="changer_statut" value="1">Fermer</button>
                                        </form>
                                    <?php elseif (!$estCloturee): ?>
                                        <form action="index.php?page=gererCampagnes" method="post">
                                            <input type="hidden" name="id_campagne" value="<?= (int) $campagne['id_campagne'] ?>">
                                            <input type="hidden" name="statut" value="<?= Campagne::OUVERTE ?>">
                                            <button type="submit" name="changer_statut" value="1">Ouvrir</button>
                                        </form>
                                    <?php elseif ($peutRouvrir): ?>
                                        <form action="index.php?page=gererCampagnes" method="post">
                                            <input type="hidden" name="id_campagne" value="<?= (int) $campagne['id_campagne'] ?>">
                                            <textarea name="motif" maxlength="500" rows="2" required
                                                      placeholder="Motif de la réouverture (ex. correction exceptionnelle)"></textarea>
                                            <button type="submit" name="rouvrir" value="1"
                                                    onclick="return confirm('Rouvrir cette campagne clôturée ?');">Rouvrir</button>
                                        </form>
                                    <?php else: ?>
                                        –
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($journal): ?>
                                        <details>
                                            <summary><?= count($journal) ?> action(s)</summary>
                                            <ul>
                                                <?php foreach ($journal as $ligne): ?>
                                                    <li>
                                                        <?= date('d/m/Y H:i', strtotime($ligne['date_action'])) ?>
                                                        – <?= htmlspecialchars($libellesAction[$ligne['action']] ?? $ligne['action']) ?>
                                                        par <?= htmlspecialchars($ligne['prenom'] . ' ' . $ligne['nom']) ?>
                                                        <?php if ($ligne['motif'] !== null && $ligne['motif'] !== ''): ?>
                                                            (motif : <?= htmlspecialchars($ligne['motif']) ?>)
                                                        <?php endif; ?>
                                                    </li>
                                                <?php endforeach; ?>
                                            </ul>
                                        </details>
                                    <?php else: ?>
                                        –
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                </div>
            <?php else: ?>
                <p>Aucune campagne n’a encore été créée.</p>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>