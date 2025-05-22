<?php
session_start();
require_once 'bibli_bookshop.php';
require_once 'bibli_generale.php';

affDebutEnseigneEntete('BookShop | Panier');

$bd = bdConnect();
$panier = $_SESSION['panier'] ?? [];

// ===== TRAITEMENTS FORMULAIRES =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['quantites'])) {
        foreach ($_POST['quantites'] as $id => $qte) {
            $_SESSION['panier'][(int)$id] = max(1, (int)$qte);
        }
    }

    if (isset($_POST['supprimer'])) {
        foreach ($_POST['supprimer'] as $id) {
            unset($_SESSION['panier'][(int)$id]);
        }
    }

    if (isset($_POST['commander'])) {
        echo '<section>';
        if (!isset($_SESSION['cliID'])) {
            echo '<p class="error">Vous devez être connecté pour commander.</p>';
        } else {
            $idClient = $_SESSION['cliID'];
            $r = mysqli_query($bd, "SELECT cliAdresse FROM client WHERE cliID=$idClient");
            $c = mysqli_fetch_assoc($r);

            if (empty($c['cliAdresse'])) {
                echo '<p class="error">Veuillez compléter votre adresse dans votre compte avant de commander.</p>';
            } elseif (!empty($_SESSION['panier'])) {
                $date = date('YmdHi');
                mysqli_query($bd, "INSERT INTO commande (coIDClient, coDate) VALUES ($idClient, '$date')");
                $idCommande = mysqli_insert_id($bd);

                foreach ($_SESSION['panier'] as $idLivre => $quantite) {
                    mysqli_query($bd, "INSERT INTO compo_commande (ccIDLivre, ccIDCommande, ccQuantite) 
                                       VALUES ($idLivre, $idCommande, $quantite)");
                }

                $_SESSION['panier'] = [];
                echo '<p style="color: green; font-weight: bold;">Commande enregistrée avec succès !</p>';
            }
        }
        echo '</section>';
    }
}

// ===== AFFICHAGE PANIER =====
echo '<section>',
     '<h1>Votre panier</h1>',
     '<h2></h2>',
     '<h3><a href= "historique.php">Historiques de vos commandes</a></h3>',
    '<h2></h2>';

if (empty($_SESSION['panier'])) {
    echo '<p>Votre panier est vide.</p>';
} else {
    $ids = implode(',', array_keys($_SESSION['panier']));
    $sql = "SELECT liID, liTitre, liPrix FROM livre WHERE liID IN ($ids)";
    $res = mysqli_query($bd, $sql);

    echo '<form method="post" action="panier.php">';

    $total = 0;

    while ($livre = mysqli_fetch_assoc($res)) {
        $id = $livre['liID'];
        $titre = htmlProtegerSorties($livre['liTitre']);
        $prix = number_format($livre['liPrix'], 2);
        $qte = $_SESSION['panier'][$id];
        $ligneTotal = $qte * $livre['liPrix'];
        $total += $ligneTotal;

        echo '<article class="arRecherche">',
            '<img src="../images/livres/' . $id . '_mini.jpg" alt="' . $titre . '">',
            '<h3>' . $titre . '</h3>',
            '<p>Prix unitaire : <strong>' . $prix . ' €</strong></p>',
            '<p>Quantité : <input type="number" name="quantites[' . $id . ']" value="' . $qte . '" min="1" style="width: 60px;"></p>',
            '<p>Total : <strong>' . number_format($ligneTotal, 2) . ' €</strong></p>',
            '<p><label><input type="checkbox" name="supprimer[]" value="' . $id . '"> Supprimer cet article</label></p>',
            '</article>';
    }

    echo '<div style="text-align:center; font-weight: bold; margin-top:20px;">',
         'Total du panier : ' . number_format($total, 2) . ' €',
         '</div><br>',

         '<div style="text-align:center;">',
         '<input type="submit" value="Mettre à jour le panier" style="margin:10px;">',
         '<button type="submit" name="commander" style="margin:10px;">Valider la commande</button>',
         '</div>',

         '</form>';
}

echo '</section>';

affPiedFin();
?>
