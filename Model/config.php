<?php
// Affiche une date en français, avec l'heure seulement si elle n'est pas minuit
function formaterDate($valeur)
{
    $horodatage = strtotime($valeur);
    return date('H:i', $horodatage) === '00:00' ? date('d/m/Y', $horodatage) : date('d/m/Y H:i', $horodatage);
}

$host = 'iutinfo-sgbd.uphf.fr';
$dbname = 'iutinfo602';
$user = 'iutinfo602';
$password = 'LtDx0FXI';
$port = '5432';

try {
    $pdo = new PDO(
        "pgsql:host=$host;port=$port;dbname=$dbname",
        $user,
        $password
    );

    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Sélection du schéma
    $pdo->exec("SET search_path TO sae_16_02_2026");

} catch (PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}
?>