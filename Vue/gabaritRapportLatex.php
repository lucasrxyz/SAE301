<?php
/*
Vue : gabarit LaTeX du rapport d'activités (modèle HCERES).
Contenu du fichier .tex produit par la page Générer votre rapport, à compiler avec pdflatex.
Seules les sections choisies sont affichées ($afficherIdentite, $afficherPositions, $sections).
Chaque texte venant de la base passe par echapperLatex().
*/

// Date affichée dans le rapport, ou « En cours » si pas de fin
$dateLatex = function ($date) {
    return $date === null ? 'En cours' : date('d/m/Y', strtotime($date));
};
?>
\documentclass[11pt,a4paper]{article}
\usepackage[utf8]{inputenc}
\usepackage[T1]{fontenc}
\usepackage[french]{babel}
\usepackage[margin=2cm]{geometry}
\usepackage{longtable}
\usepackage{array}

\title{Rapport d'activités individuel}
\author{<?= echapperLatex($personnel['prenom'] . ' ' . $personnel['nom']) ?>}
\date{Période du <?= date('d/m/Y H:i', strtotime($dateDebut)) ?> au <?= date('d/m/Y H:i', strtotime($dateFin)) ?>}

\begin{document}
\maketitle

<?php if ($afficherIdentite): ?>
\section*{1.1 Fiche d'identité}
\begin{tabular}{|>{\bfseries}l|l|}
\hline
Nom & <?= echapperLatex($personnel['nom']) ?> \\ \hline
Prénom & <?= echapperLatex($personnel['prenom']) ?> \\ \hline
Mail & <?= echapperLatex($personnel['mail']) ?> \\ \hline
ORCID & <?= echapperLatex($personnel['id_orcid'] ?? 'Non renseigné') ?> \\ \hline
IdHAL & <?= echapperLatex($personnel['id_idhal'] ?? 'Non renseigné') ?> \\ \hline
Date d'arrivée & <?= date('d/m/Y', strtotime($personnel['date_arrivee'])) ?> \\ \hline
\end{tabular}

<?php endif; ?>
<?php if ($afficherPositions): ?>
\section*{1.2 Positions}
\subsection*{Statuts}
<?php if ($statuts): ?>
\begin{longtable}{|p{6cm}|l|l|l|}
\hline
\textbf{Statut} & \textbf{Quotité recherche} & \textbf{Du} & \textbf{Au} \\ \hline
\endhead
<?php foreach ($statuts as $statut): ?>
<?= echapperLatex($statut['statut']) ?> & <?= round($statut['quotite_recherche'] * 100) ?> \% & <?= $dateLatex($statut['date_debut']) ?> & <?= $dateLatex($statut['date_fin']) ?> \\ \hline
<?php endforeach; ?>
\end{longtable}
<?php else: ?>
\textit{Aucune donnée sur la période.}
<?php endif; ?>

\subsection*{Rattachements}
<?php if ($rattachements): ?>
\begin{longtable}{|p{5.5cm}|p{3cm}|l|l|l|}
\hline
\textbf{Groupe / département} & \textbf{Type} & \textbf{Responsable} & \textbf{Du} & \textbf{Au} \\ \hline
\endhead
<?php foreach ($rattachements as $rattachement): ?>
<?= echapperLatex($rattachement['type_affectation'] . ' - ' . $rattachement['nom_affectation']) ?> & <?= echapperLatex($rattachement['type_rattachement']) ?> & <?= $rattachement['responsable_groupe'] ? 'Oui' : 'Non' ?> & <?= $dateLatex($rattachement['date_debut']) ?> & <?= $dateLatex($rattachement['date_fin']) ?> \\ \hline
<?php endforeach; ?>
\end{longtable}
<?php else: ?>
\textit{Aucune donnée sur la période.}
<?php endif; ?>

<?php endif; ?>
<?php foreach ($sections as $titreSection => $categorie): ?>
\section*{<?= echapperLatex($titreSection) ?>}
<?php if ($categorie !== '' && isset($activitesParCategorie[$categorie])): ?>
\begin{longtable}{|p{3cm}|p{6cm}|p{2cm}|l|l|}
\hline
\textbf{Type} & \textbf{Titre} & \textbf{Rôle} & \textbf{Du} & \textbf{Au} \\ \hline
\endhead
<?php foreach ($activitesParCategorie[$categorie] as $activite): ?>
<?= echapperLatex($activite['nom_type']) ?> & <?= echapperLatex($activite['titre']) ?> & <?= echapperLatex($activite['role'] ?? '—') ?> & <?= $dateLatex($activite['date_debut']) ?> & <?= $dateLatex($activite['date_fin']) ?> \\ \hline
<?php endforeach; ?>
\end{longtable}
<?php else: ?>
\textit{Aucune donnée sur la période.}
<?php endif; ?>

<?php endforeach; ?>
\vfill
\begin{center}
\small Rapport généré le <?= date('d/m/Y') ?> --- document modifiable
\end{center}

\end{document}
