<?php
require_once('bibli_bookshop.php'); // Inclusion de la bibliothèque générale

session_start();

// Détermination de la page de retour (referer ou index par défaut)
$pageRetour = !empty($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '../index.php';

// Suppression propre de la session et redirection
sessionExit($pageRetour);
