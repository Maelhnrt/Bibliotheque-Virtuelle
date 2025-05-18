<?php
require_once 'bibli_generale.php';
session_start();

// Initialisation du panier s'il n'existe pas
if (!isset($_SESSION['panier'])) {
    $_SESSION['panier'] = [];
}

$idLivre = isset($_POST['idLivre']) ? (int)$_POST['idLivre'] : 0;

if ($idLivre > 0) {
    // Ajouter ou incrémenter
    if (isset($_SESSION['panier'][$idLivre])) {
        $_SESSION['panier'][$idLivre]++;
    } else {
        $_SESSION['panier'][$idLivre] = 1;
    }
}
rediriger($_SERVER['HTTP_REFERER'] ?? '../index.php');
