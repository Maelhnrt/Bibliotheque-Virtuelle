<?php

require_once './php/bibli_generale.php';
require_once './php/bibli_bookshop.php';

ob_start();
session_start();

$bd = bdConnect();
$prenomNom = '';

// Récupération prénom/nom si connecté
if (isset($_SESSION['cliID'])) {
    $id = (int)$_SESSION['cliID'];
    $req = "SELECT cliPrenom, cliNom FROM client WHERE cliID = $id";
    $res = mysqli_query($bd, $req);
    if ($res && mysqli_num_rows($res) === 1) {
        $user = mysqli_fetch_assoc($res);
        $prenomNom = $user['cliPrenom'] . ' ' . $user['cliNom'];
    }
}

// Récupérer les 4 derniers livres
$reqNouveautes = "SELECT liID, liTitre, liPrix, liResume, edNom, edWeb
                  FROM livre
                  JOIN editeur ON livre.liIDEditeur = editeur.edID
                  ORDER BY liAnnee DESC LIMIT 4";
$resNouveautes = mysqli_query($bd, $reqNouveautes);

// Récupérer les 4 best-sellers
$reqBestSellers = "SELECT liID, liTitre, liPrix, liResume, edNom, edWeb
                   FROM livre
                   JOIN editeur ON livre.liIDEditeur = editeur.edID
                   JOIN compo_commande ON livre.liID = compo_commande.ccIDLivre
                   GROUP BY liID
                   ORDER BY SUM(ccQuantite) DESC LIMIT 4";
$resBestSellers = mysqli_query($bd, $reqBestSellers);

// Traitement des résultats
$derniersAjouts = chargerLivresAvecAuteurs($bd, $resNouveautes);
$meilleuresVentes = chargerLivresAvecAuteurs($bd, $resBestSellers);

// Affichage
affDebutEnseigneEntete('BookShop | Bienvenue', '.');
affContenuL($derniersAjouts, $meilleuresVentes);
affPiedFin();


/**
 * Charge les livres depuis un résultat SQL en y associant leurs auteurs.
 *
 * @param mysqli         $bd   Connexion active à la base de données.
 * @param mysqli_result  $res  Résultat SQL contenant les livres à enrichir.
 *
 * @return array Tableau associatif contenant les livres avec leurs auteurs.
 */
function chargerLivresAvecAuteurs(mysqli $bd, mysqli_result $res): array {
    $livres = [];
    while ($livre = mysqli_fetch_assoc($res)) {
        $auteurs = getAuteursLivre($bd, $livre['liID']);
        $livres[] = [
            'id' => $livre['liID'],
            'titre' => $livre['liTitre'],
            'auteurs' => array_map(function($a) {
                return ['prenom' => $a['auPrenom'], 'nom' => $a['auNom']];
            }, $auteurs),
        ];
    }
    return $livres;
}

/**
 * Affiche le contenu principal de la page d'accueil.
 *
 * Inclut les messages de bienvenue, les nouveautés et les best-sellers.
 *
 * @param array $derniersAjouts    Tableau des livres récemment ajoutés.
 * @param array $meilleuresVentes  Tableau des livres les plus vendus.
 *
 * @return void
 */
function affContenuL(array $derniersAjouts, array $meilleuresVentes): void {
    global $prenomNom;
    echo '<h1>Bienvenue sur BookShop';
    if ($prenomNom !== '') {
        echo ', ', htmlspecialchars($prenomNom);
    }
    echo ' !</h1>',
         '<p>Passez la souris sur le logo et laissez-vous guider pour découvrir les dernières exclusivités de notre site. </p>',
         '<p>Nouveau venu sur BookShop ? Consultez notre <a href="./php/presentation.php">page de présentation</a> !</p>';

    affSectionLivresL('Dernières nouveautés', 'Voici les 4 derniers articles ajoutés dans notre boutique en ligne :', $derniersAjouts);
    affSectionLivresL('Top des ventes', 'Voici les 4 articles les plus vendus :', $meilleuresVentes);
}


/**
 * Affiche une section de livres avec leur titre, image, lien et actions.
 *
 * @param string $h2     Titre de la section (balise h2).
 * @param string $p      Description ou sous-titre de la section.
 * @param array  $livres Tableau contenant les livres à afficher.
 *
 * @return void
 */
function affSectionLivresL(string $h2, string $p, array $livres): void {
    echo '<section><h2>', $h2, '</h2><p>', $p, '</p>';
    foreach ($livres as $livre) {
        echo '<figure>',
                '<form method="post" action="php/ajout_panier.php" style="display:inline">',
                    '<input type="hidden" name="idLivre" value="', $livre['id'], '">',
                    '<button type="submit" class="addToCart" title="Ajouter au panier"></button>',
                '</form>',
                '<a class="addToWishlist" href="#" title="Ajouter à la liste de cadeaux"></a>',
                '<a href="php/details.php?article=', $livre['id'], '" title="Voir détails">',
                    '<img src="./images/livres/', $livre['id'], '_mini.jpg" alt="', $livre['titre'], '">',
                '</a>',
                '<figcaption>';
        foreach ($livre['auteurs'] as $i => $auteur) {
            if ($i > 0) echo ', ';
            echo '<a title="Rechercher l\'auteur" href="php/recherche.php?type=auteur&amp;quoi=', urlencode($auteur['nom']), '">',
                 mb_substr($auteur['prenom'], 0, 1, 'UTF-8'), '. ', $auteur['nom'], '</a>';
        }
        echo '<br><strong>', $livre['titre'], '</strong></figcaption></figure>';
    }
    echo '</section>';
}
