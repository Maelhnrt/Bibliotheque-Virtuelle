<?php
require_once('bibli_bookshop.php');
require_once('bibli_generale.php');

ob_start();
session_start();

affDebutEnseigneEntete('BookShop | Historique');

echo '<h1>Historique de vos commandes</h1>';