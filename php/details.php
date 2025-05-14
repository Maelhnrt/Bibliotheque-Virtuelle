<?php
require_once 'bibli_generale.php';
require_once 'bibli_bookshop.php';

ob_start();
session_start();

$bd = bdConnect();

if (!isset($_GET['article']) || !is_numeric($_GET['article'])) {
    affDebutEnseigneEntete('Erreur', '..');
    echo '<p class="error">ID de livre invalide.</p>';
    affPiedFin();
    exit;
}

$idLivre = (int)$_GET['article'];

$reqLivre = "SELECT l.*, e.edNom, e.edWeb 
             FROM livre l 
             JOIN editeur e ON l.liIDEditeur = e.edID 
             WHERE l.liID = $idLivre";
$resLivre = mysqli_query($bd, $reqLivre);
if (mysqli_num_rows($resLivre) !== 1) {
    affDebutEnseigneEntete('Livre introuvable', '..');
    echo '<p class="error">Ce livre n\'existe pas.</p>';
    affPiedFin();
    exit;
}
$livre = htmlProtegerSorties(mysqli_fetch_assoc($resLivre));

$reqAuteurs = "SELECT auPrenom, auNom 
               FROM auteur a 
               JOIN aut_livre al ON a.auID = al.al_IDAuteur 
               WHERE al.al_IDLivre = $idLivre";
$resAuteurs = mysqli_query($bd, $reqAuteurs);
$auteurs = [];
while ($a = mysqli_fetch_assoc($resAuteurs)) {
    $auteurs[] = $a;
}

affDebutEnseigneEntete($livre['liTitre'], '..');

echo
    '<h1>', $livre['liTitre'], '</h1>',
    '<section style="margin: 20px;">',
        '<img src="../images/livres/', $livre['liID'], '.jpg" alt="', $livre['liTitre'], '" style="float:left; margin-right:20px; height:200px;">',
        '<p><strong>Résumé :</strong><br>', nl2br($livre['liResume']), '</p>',
        '<p><strong>Auteur(s) :</strong> ';

for ($i = 0; $i < count($auteurs); $i++) {
    if ($i > 0) {
        echo ', ';
    }
    echo '<a href="recherche.php?type=auteur&amp;quoi=', urlencode($auteurs[$i]['auNom']), '" title="Rechercher l\'auteur">',
     htmlspecialchars(mb_substr($auteurs[$i]['auPrenom'], 0, 1, 'UTF-8')), '. ', htmlspecialchars($auteurs[$i]['auNom']),
     '</a>';
}

echo    '</p>',
        '<p><strong>Éditeur :</strong>  <a class="lienExterne" href="http://', $livre['edWeb'], '" target="_blank">', $livre['edNom'],  '</a></p>',
        '<p><strong>Prix :</strong> ', number_format($livre['liPrix'], 2, ',', ' '), ' €</p>',
        '<p><strong>Langue :</strong> ', $livre['liLangue'], '</p>',
        '<p><strong>Pages :</strong> ', $livre['liNbPages'], '</p>',
        '<p><strong>ISBN13 :</strong> ', $livre['liISBN13'], '</p>',
        '<p><strong>Année :</strong> ', $livre['liAnnee'], '</p>',

        '<form action="ajout_panier.php" method="post" style="margin-top: 20px;">',
            '<input type="hidden" name="idLivre" value="', $livre['liID'], '">',
            '<label for="quantite">Quantité : </label>',
            '<input type="number" name="quantite" id="quantite" min="1" value="1">',
            '<input type="submit" value="Ajouter au panier" style="width:160px;">',
        '</form>',
    '</section>';

affPiedFin();
?>
