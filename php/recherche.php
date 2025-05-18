<?php

require_once '../php/bibli_generale.php';
require_once '../php/bibli_bookshop.php';

ob_start();
session_start();

$errs = [];
$recherche = ['type' => 'auteur', 'quoi' => ''];

if ($_GET){
    if (!parametresControle('get', ['type', 'quoi'], ['page'])){
        $errs[] = 'L\'URL doit être de la forme "' . basename($_SERVER['PHP_SELF']) .'?type=xxx&quoi=yyy".';
    } else {
        $oks = ['titre', 'auteur'];
        if (!in_array($_GET['type'], $oks)){
            $errs[] = 'Le "type" doit être "titre" ou "auteur".';
        }
        $recherche['type'] = $_GET['type'];
        $recherche['quoi'] = trim($_GET['quoi']);
        $l1 = mb_strlen($recherche['quoi'], 'UTF-8');
        if ($l1 < LMIN_CRITERE_RECHERCHE){
            $errs[] = 'Le critère de recherche doit contenir au moins '. LMIN_CRITERE_RECHERCHE . ' caractères.';
        }
        if ($l1 != mb_strlen(strip_tags($recherche['quoi']), 'UTF-8')){
            $errs[] = 'Le critère de recherche ne doit pas contenir de tags HTML.';
        }
    }
}

affDebutEnseigneEntete('BookShop | Recherche');
affContenuL($recherche, $errs);
affPiedFin();
ob_end_flush();


/**
 * Affiche le formulaire de recherche et les résultats, s’il y en a.
 *
 * Affiche également les erreurs éventuelles, les résultats paginés,
 * et les liens de navigation. Recherche possible par auteur ou titre.
 *
 * @param array $recherche Tableau contenant les critères de recherche ('type' et 'quoi').
 * @param array $erreurs   Tableau des erreurs à afficher à l'utilisateur.
 *
 * @return void
 */
function affContenuL(array $recherche, array $erreurs) : void {
    echo '<h3>Recherche par une partie du nom d\'un auteur ou du titre</h3>'; 
    echo '<form action="', basename($_SERVER['PHP_SELF']), '" method="get">',
            '<p class="center">Rechercher <input type="text" name="quoi" minlength="2" value="', htmlProtegerSorties($recherche['quoi']), '">',
            ' dans ', 
                '<select name="type">', 
                    '<option value="auteur" ', $recherche['type'] == 'auteur' ? 'selected' : '', '>auteurs</option>', 
                    '<option value="titre" ', $recherche['type'] == 'titre' ? 'selected' : '', '>titre</option>', 
                '</select>', 
            '<input type="submit" value="Rechercher">',
            '</p>', 
          '</form>';

    if ($erreurs) {
        echo '<p class="error"><strong>Erreur(s) détectée(s) :</strong><br>', implode('<br>', $erreurs), '</p>';
        return;
    }

    if ($recherche['quoi']) {
        $bd = bdConnect();
        $q = mysqli_real_escape_string($bd, $recherche['quoi']);

        $critere = $recherche['type'] == 'auteur' 
            ? " WHERE liID IN (SELECT al_IDLivre FROM aut_livre INNER JOIN auteur ON al_IDAuteur = auID WHERE auNom LIKE '%$q%')" 
            : " WHERE liTitre LIKE '%$q%'";

        // Pagination
        $parPage = 5;
        $page = isset($_GET['page']) && ctype_digit($_GET['page']) ? intval($_GET['page']) : 1;
        $offset = ($page - 1) * $parPage;

        $sqlCount = "SELECT COUNT(DISTINCT liID) AS nb FROM livre
                     INNER JOIN aut_livre ON al_IDLivre = liID
                     INNER JOIN auteur ON al_IDAuteur = auID
                     $critere";
        $resCount = bdSendRequest($bd, $sqlCount);
        $total = mysqli_fetch_assoc($resCount)['nb'];
        mysqli_free_result($resCount);

        if ($total == 0) {
            echo '<p>Aucun livre trouvé.</p>';
        } else {
            $sql = "SELECT  liID, liTitre, liPrix, liNbPages, liISBN13, edNom, edWeb,
                            GROUP_CONCAT(CONCAT(auPrenom, '|', auNom) SEPARATOR '@') AS auteurs
                    FROM    ((livre  INNER JOIN editeur ON liIDEditeur = edID)
                                     INNER JOIN aut_livre ON al_IDLivre = liID)
                                     INNER JOIN auteur ON al_IDAuteur = auID
                    $critere
                    GROUP BY liID
                    ORDER BY liID
                    LIMIT $offset, $parPage";

            $res = bdSendRequest($bd, $sql);
            while ($t = mysqli_fetch_assoc($res)) {
                affLivreL($t);
            }
            mysqli_free_result($res);

            // Liens de pagination
            $nbPages = ceil($total / $parPage);
            if ($nbPages > 1) {
                echo '<div>';
                for ($i = 1; $i <= $nbPages; $i++) {
                    if ($i == $page) {
                        echo '<strong>[', $i, ']</strong> ';
                    } else {
                        echo '<a href="?type=', $recherche['type'], '&quoi=', urlencode($recherche['quoi']), '&page=', $i, '">', $i, '</a> ';
                    }
                }
                echo '</div>';
            }
        }
        mysqli_close($bd);
    }
}


/**
 * Affiche un livre dans les résultats de recherche.
 *
 * Affiche le titre, les auteurs avec lien, l’image, le prix, 
 * les infos techniques, et les boutons action (panier, wishlist).
 *
 * @param array $livre Tableau associatif contenant les informations d’un livre,
 *                     avec une chaîne d’auteurs à parser via GROUP_CONCAT().
 *
 * @return void
 */
function affLivreL(array $livre) : void {
    $auteurs = explode('@', $livre['auteurs']);
    unset($livre['auteurs']);
    $livre['edWeb'] = trim($livre['edWeb']);
    $livre = htmlProtegerSorties($livre);

    echo '<article class="arRecherche">',
         '<form method="post" action="ajout_panier.php" style="display:inline">',
            '<input type="hidden" name="idLivre" value="', $livre['liID'], '">',
             '<button type="submit" class="addToCart" title="Ajouter au panier"></button>',
        '</form>',

            '<a class="addToWishlist" href="#" title="Ajouter à la liste de cadeaux"></a>',
            '<a href="details.php?article=', $livre['liID'], '" title="Voir détails"><img src="../images/livres/', $livre['liID'], '_mini.jpg" alt="',
            $livre['liTitre'],'"></a>',
            '<h5>', $livre['liTitre'], '</h5>Écrit par : ';

    foreach ($auteurs as $i => $auteur) {
        list($prenom, $nom) = explode('|', $auteur);
        echo $i > 0 ? ', ' : '', '<a href="', basename($_SERVER['PHP_SELF']),'?type=auteur&amp;quoi=', urlencode($nom), '">', 
             htmlProtegerSorties($prenom), ' ', htmlProtegerSorties($nom), '</a>';
    }

    echo '<br>Éditeur : <a class="lienExterne" href="http://', $livre['edWeb'], '" target="_blank">', $livre['edNom'], '</a><br>',
         'Prix : ', $livre['liPrix'], ' &euro;<br>',
         'Pages : ', $livre['liNbPages'], '<br>',
         'ISBN13 : ', $livre['liISBN13'],
         '</article>';
}
