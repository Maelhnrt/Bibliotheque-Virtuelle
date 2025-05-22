<?php
require_once 'bibli_generale.php';
require_once 'bibli_bookshop.php';


ob_start();
session_start();

if (!isset($_SESSION['cliID'])) {
    header('Location: connexion.php');
    exit;
}

$bd = bdConnect();
$idClient = $_SESSION['cliID'];

affDebutEnseigneEntete('BookShop | Historique des commandes');

// Récupérer les commandes du client
$reqCommandes = "SELECT coID, coDate FROM commande 
                 WHERE coIDClient = $idClient 
                 ORDER BY coDate DESC";
$resCommandes = mysqli_query($bd, $reqCommandes);

echo '<section><h1>Historique de vos commandes</h1>',
    '<h2></h2>';


if (mysqli_num_rows($resCommandes) === 0) {
    echo '<p>Vous n\'avez pas encore passé de commande.</p>';
} else {
    while ($commande = mysqli_fetch_assoc($resCommandes)) {
        $idCommande = $commande['coID'];
        $timestamp = DateTime::createFromFormat('YmdHi', $commande['coDate'], new DateTimeZone('UTC'));
        $timestamp->setTimezone(new DateTimeZone('Europe/Paris'));
        $date = $timestamp ? $timestamp->format('d/m/Y à H:i') : 'Date invalide';

        echo '<article class="arRecherche">';
        echo '<h3>Commande n°', $idCommande, ' — passée le ', $date, '</h3>';

        $reqDetails = "SELECT liTitre, liPrix, ccQuantite 
                       FROM compo_commande 
                       JOIN livre ON ccIDLivre = liID 
                       WHERE ccIDCommande = $idCommande";
        $resDetails = mysqli_query($bd, $reqDetails);

        $totalCommande = 0;
        echo '<ul>';
        while ($ligne = mysqli_fetch_assoc($resDetails)) {
            $sousTotal = $ligne['liPrix'] * $ligne['ccQuantite'];
            $totalCommande += $sousTotal;
            echo '<li>',
                    htmlspecialchars($ligne['liTitre']), 
                    ' — ', $ligne['ccQuantite'], ' exemplaire', ($ligne['ccQuantite'] > 1 ? 's' : ''), ' à ',
                    number_format($ligne['liPrix'], 2, ',', ' '), ' €',
                    ' → <strong>', number_format($sousTotal, 2, ',', ' '), ' €</strong>',
                 '</li>';
        }
        echo '</ul>';
        echo '<p><strong>Total : ', number_format($totalCommande, 2, ',', ' '), ' €</strong></p>';
        echo '</article>';
    }
}

echo '</section>';

affPiedFin();
ob_end_flush();
