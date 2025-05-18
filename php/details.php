<?php
require_once 'bibli_generale.php';
require_once 'bibli_bookshop.php';

ob_start();
session_start();

$bd = bdConnect();

// Validation du paramètre 'article'
if (!isset($_GET['article']) || !is_numeric($_GET['article'])) {
    affDebutEnseigneEntete('Erreur', '..');
    echo '<p class="error">ID de livre invalide.</p>';
    affPiedFin();
    exit;
}

$idLivre = (int)$_GET['article'];

// Récupération du livre avec éditeur
$livre = getLivreAvecEditeur($bd, $idLivre);
if ($livre === null) {
    affDebutEnseigneEntete('Livre introuvable', '..');
    echo '<p class="error">Ce livre n\'existe pas.</p>';
    affPiedFin();
    exit;
}

// Récupération des auteurs
$auteurs = getAuteursLivre($bd, $idLivre);

// Affichage
affDebutEnseigneEntete($livre['liTitre'], '..');
afficherContenuLivre($livre, $auteurs);
affPiedFin();


/**
 * Affiche les détails d’un livre
 *
 * @param array $livre   Informations du livre (avec éditeur)
 * @param array $auteurs Tableau des auteurs
 * @return void
 */
function afficherContenuLivre(array $livre, array $auteurs): void {
    echo
        '<h1>', $livre['liTitre'], '</h1>',
        '<section style="margin: 20px;">',
            '<img src="../images/livres/', $livre['liID'], '.jpg" alt="', $livre['liTitre'], '" style="float:left; margin-right:20px; height:200px;">',
            '<p><strong>Résumé :</strong><br>', nl2br($livre['liResume']), '</p>',
            '<p><strong>Auteur(s) :</strong> ';

    foreach ($auteurs as $i => $auteur) {
        if ($i > 0) echo ', ';
        echo '<a href="recherche.php?type=auteur&amp;quoi=', urlencode($auteur['auNom']), '" title="Rechercher l\'auteur">',
             htmlspecialchars(mb_substr($auteur['auPrenom'], 0, 1, 'UTF-8')), '. ', htmlspecialchars($auteur['auNom']),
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
}
