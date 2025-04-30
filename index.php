<?php

require_once './php/bibli_generale.php';
require_once './php/bibli_bookshop.php';

// bufferisation des sorties
ob_start();

// démarrage ou reprise de la session
session_start();
$bd = bdConnect();
$prenomNom = '';


if (isset($_SESSION['cliID'])) {
    $id = (int)$_SESSION['cliID'];
    $req = "SELECT cliPrenom, cliNom FROM client WHERE cliID = $id";
    $res = mysqli_query($bd, $req);
    if ($res && mysqli_num_rows($res) === 1) {
        $user = mysqli_fetch_assoc($res);
        $prenomNom = $user['cliPrenom'] . ' ' . $user['cliNom'];
    }
}



$prenomNom = '';


if (isset($_SESSION['cliID'])) {
    $id = (int)$_SESSION['cliID'];
    $req = "SELECT cliPrenom, cliNom FROM client WHERE cliID = $id";
    $res = mysqli_query($bd, $req);
    if ($res && mysqli_num_rows($res) === 1) {
        $user = mysqli_fetch_assoc($res);
        $prenomNom = $user['cliPrenom'] . ' ' . $user['cliNom'];
    }
}



// Récupérer les 4 derniers livres ajoutés
$reqNouveautes = "SELECT liID, liTitre, liPrix, liResume, edNom, edWeb
                  FROM livre
                  JOIN editeur ON livre.liIDEditeur = editeur.edID
                  ORDER BY liAnnee DESC LIMIT 4";
$resNouveautes = mysqli_query($bd, $reqNouveautes);

// Récupérer les 4 livres les plus vendus
$reqBestSellers = "SELECT liID, liTitre, liPrix, liResume, edNom, edWeb
                   FROM livre
                   JOIN editeur ON livre.liIDEditeur = editeur.edID
                   JOIN compo_commande ON livre.liID = compo_commande.ccIDLivre
                   GROUP BY liID
                   ORDER BY SUM(ccQuantite) DESC LIMIT 4";
$resBestSellers = mysqli_query($bd, $reqBestSellers);

// Traitement des résultats des requêtes
$derniersAjouts = [];
while ($livre = mysqli_fetch_assoc($resNouveautes)) {
    // Récupérer les auteurs de chaque livre
    $reqAuteurs = "SELECT auteur.auPrenom, auteur.auNom
                   FROM auteur
                   JOIN aut_livre ON auteur.auID = aut_livre.al_IDAuteur
                   WHERE aut_livre.al_IDLivre = ?";
    $stmt = mysqli_prepare($bd, $reqAuteurs);
    mysqli_stmt_bind_param($stmt, "i", $livre['liID']);
    mysqli_stmt_execute($stmt);
    $resultAuteurs = mysqli_stmt_get_result($stmt);

    $auteursArray = [];
    while ($auteur = mysqli_fetch_assoc($resultAuteurs)) {
        $auteursArray[] = ['prenom' => $auteur['auPrenom'], 'nom' => $auteur['auNom']];
    }

    $derniersAjouts[] = [
        'id' => $livre['liID'],
        'auteurs' => $auteursArray,
        'titre' => $livre['liTitre']
    ];
}

$meilleuresVentes = [];
while ($livre = mysqli_fetch_assoc($resBestSellers)) {
    // Récupérer les auteurs de chaque livre
    $reqAuteurs = "SELECT auteur.auPrenom, auteur.auNom
                   FROM auteur
                   JOIN aut_livre ON auteur.auID = aut_livre.al_IDAuteur
                   WHERE aut_livre.al_IDLivre = ?";
    $stmt = mysqli_prepare($bd, $reqAuteurs);
    mysqli_stmt_bind_param($stmt, "i", $livre['liID']);
    mysqli_stmt_execute($stmt);
    $resultAuteurs = mysqli_stmt_get_result($stmt);

    $auteursArray = [];
    while ($auteur = mysqli_fetch_assoc($resultAuteurs)) {
        $auteursArray[] = ['prenom' => $auteur['auPrenom'], 'nom' => $auteur['auNom']];
    }

    $meilleuresVentes[] = [
        'id' => $livre['liID'],
        'auteurs' => $auteursArray,
        'titre' => $livre['liTitre']
    ];
}

// Affichage de l'entête
affDebutEnseigneEntete('BookShop | Bienvenue', '.');

// Affichage du contenu
affContenuL($derniersAjouts, $meilleuresVentes);

// Affichage du pied de page
affPiedFin();

// ----------  Fonctions locales au script ----------- //

/**
 *  Affichage du contenu de la page
 *
 * @param  array   $derniersAjouts    tableau avec les livres récents
 * @param  array   $meilleuresVentes  tableau avec les livres les plus vendus
 *
 * @return void
 */
function affContenuL(array $derniersAjouts, array $meilleuresVentes) : void {
    global $prenomNom;
    echo
        '<h1>Bienvenue sur BookShop';
        if ($prenomNom !== '') {
            echo ', ', htmlspecialchars($prenomNom);
        }
        echo ' !</h1>';
        echo '<p>Passez la souris sur le logo et laissez-vous guider pour découvrir les dernières exclusivités de notre site. </p>',
        '<p>Nouveau venu sur BookShop ? Consultez notre <a href="./php/presentation.php">page de présentation</a> !</p>';

    // Affichage des derniers ajouts
    $p = 'Voici les 4 derniers articles ajoutés dans notre boutique en ligne :';
    affSectionLivresL('Dernières nouveautés', $p, $derniersAjouts);

    // Affichage des meilleures ventes
    $p = 'Voici les 4 articles les plus vendus :';
    affSectionLivresL('Top des ventes', $p, $meilleuresVentes);
}

/**
 *  Affichage d'une section de livres
 *
 * @param  string  $h2         titre de la section (contenu de l'élément h2)
 * @param  string  $p          contenu de l'élément p
 * @param  array   $livres     tableau contenant un élément pour chaque livre (tableau associatif avec id, auteurs(nom, prenom), titre)
 *
 * @return void
 */
function affSectionLivresL(string $h2, string $p, array $livres): void {
    echo
        '<section>',
            '<h2>', $h2, '</h2>',
            '<p>', $p, '</p>';

    foreach ($livres as $livre) {
        echo
            '<figure>',
            // Formulaire POST pour ajouter au panier
            '<form method="post" action="php/ajout_panier.php" style="display:inline">',
                '<input type="hidden" name="idLivre" value="', $livre['id'], '">',
                '<button type="submit" class="addToCart" title="Ajouter au panier"></button>',
            '</form>',
            // Icône liste de cadeaux inchangée
            '<a class="addToWishlist" href="#" title="Ajouter à la liste de cadeaux"></a>',
            // Lien vers détails et image
            '<a href="php/details.php?article=', $livre['id'], '" title="Voir détails">',
                '<img src="./images/livres/', $livre['id'], '_mini.jpg" alt="', $livre['titre'], '">',
            '</a>',
            '<figcaption>';
        $auteurs = $livre['auteurs'];
        $i = 0;
        foreach ($livre['auteurs'] as $auteur) {
            if ($i > 0) {
                echo ', ';
            }
            ++$i;
            echo    '<a title="Rechercher l\'auteur" href="php/recherche.php?type=auteur&amp;quoi=', urlencode($auteur['nom']), '">',
                    mb_substr($auteur['prenom'], 0, 1, encoding:'UTF-8'), '. ', $auteur['nom'], '</a>';
        }
        echo        '<br>',
                    '<strong>', $livre['titre'], '</strong>',
                '</figcaption>',
            '</figure>';
    }
    echo
        '</section>';
}

?>
