<?php
require_once('bibli_bookshop.php');
require_once('bibli_generale.php');

ob_start();
session_start();

// Vérification authentification
if (!estAuthentifie()) {
    rediriger('../index.php');
}


$bd = bdConnect();
$erreursPerso = null;
$erreursLivraison = null;
$succesPerso = false;
$succesLivraison = false;


// Initialiser les données du formulaire
$donnees = obtenirDonneesClient($bd, (int)$_SESSION['cliID']);

// Si formulaire informations personnelles soumis
if (isset($_POST['btnPerso'])) {
    $erreursPerso = traitementInfosPersoL($bd, $donnees);
    if (count($erreursPerso) === 0) {
        $succesPerso = true;
    }
}

// Si formulaire informations livraison soumis
if (isset($_POST['btnLivraison'])) {
    $erreursLivraison = traitementInfosLivraisonL($bd, $donnees);
    if (count($erreursLivraison) === 0) {
        $succesLivraison = true;
    }
}

affDebutEnseigneEntete('BookShop | Mon Compte');

affContenuL($donnees, $erreursPerso, $erreursLivraison, $succesPerso, $succesLivraison);

affPiedFin();
mysqli_close($bd);
ob_end_flush();


/**
 * Récupère les informations personnelles et de livraison d’un client à partir de son ID.
 *
 * @param mysqli $bd       Connexion à la base de données.
 * @param int    $idClient Identifiant du client à récupérer.
 *
 * @return array Tableau associatif contenant les données du client.
 */
function obtenirDonneesClient(mysqli $bd, int $idClient): array {
    $sql = "SELECT cliNom, cliPrenom, cliTelephone, cliEmail, cliAdresse, cliCP, cliVille, cliPays
            FROM client
            WHERE cliID = $idClient";
    $res = bdSendRequest($bd, $sql);
    $donnees = mysqli_fetch_assoc($res);
    mysqli_free_result($res);
    return $donnees;
}

/**
 * Affiche le contenu principal de la page Mon Compte, incluant
 * les formulaires et messages d’erreur ou de succès.
 *
 * @param array       $donnees          Données actuelles du client.
 * @param array|null  $errsPerso        Tableau des erreurs du formulaire perso, ou null.
 * @param array|null  $errsLivraison    Tableau des erreurs du formulaire livraison, ou null.
 * @param bool        $succesPerso      Indique si la mise à jour des infos perso a réussi.
 * @param bool        $succesLivraison  Indique si la mise à jour des infos livraison a réussi.
 *
 * @return void
 */
function affContenuL(array $donnees, ?array $errsPerso, ?array $errsLivraison, bool $succesPerso, bool $succesLivraison): void {
    echo '<h1>Mon compte</h1>',
    '<h2></h2>',
     '<h3><a href= "historique.php">Historiques de vos commandes</a></h3>';
     
    // Message de succès informations personnelles
    if ($succesPerso) {
        echo '<p class="success"><strong>Vos informations personnelles ont été modifiées avec succès.</strong></p>';
    }

    // Bloc erreurs informations personnelles
    if (is_array($errsPerso) && count($errsPerso) > 0) {
        echo '<p class="error"><strong>Erreurs dans vos informations personnelles :</strong>';
        foreach ($errsPerso as $e) {
            echo '<br>- ', $e;
        }
        echo '</p>';
    }

    // Formulaire Informations personnelles
    echo '<form method="post" action="', basename($_SERVER['PHP_SELF']), '">',
            '<section>',
                '<h2>Informations personnelles</h2>',
                '<table>';
    affLigneInput('Nom :', ['type' => 'text', 'name' => 'nom', 'value' => htmlProtegerSorties($donnees['cliNom']), 'required' => null]);
    affLigneInput('Prénom :', ['type' => 'text', 'name' => 'prenom', 'value' => htmlProtegerSorties($donnees['cliPrenom']), 'required' => null]);
    affLigneInput('Téléphone :', ['type' => 'tel', 'name' => 'telephone', 'value' => htmlProtegerSorties($donnees['cliTelephone']), 'pattern'=>'^(\d{2}\.){4}\d{2}$']);
    affLigneInput('Email :', ['type' => 'email', 'name' => 'email', 'value' => htmlProtegerSorties($donnees['cliEmail']), 'required' => null]);
    affLigneInput('Nouveau mot de passe :', ['type' => 'password', 'name' => 'pass1']);
    affLigneInput('Confirmation mot de passe :', ['type' => 'password', 'name' => 'pass2']);
    echo        '</table>',
                '<p>',
                    '<input type="submit" name="btnPerso" value="Valider modification(s)" style="width:200px;">',
                '</p>',
            '</section>',
        '</form>';

    // Message de succès informations livraison
    if ($succesLivraison) {
        echo '<p class="success"><strong>Vos informations de livraison ont été modifiées avec succès.</strong></p>';
    }

    // Bloc erreurs informations de livraison
    if (is_array($errsLivraison) && count($errsLivraison) > 0) {
        echo '<p class="error"><strong>Erreurs dans vos informations de livraison :</strong>';
        foreach ($errsLivraison as $e) {
            echo '<br>- ', $e;
        }
        echo '</p>';
    }

    // Formulaire Informations de livraison
    echo '<form method="post" action="', basename($_SERVER['PHP_SELF']), '">',
            '<section>',
                '<h2>Informations de livraison</h2>',
                '<table>';
    affLigneInput('Adresse :', ['type' => 'text', 'name' => 'adresse', 'value' => htmlProtegerSorties($donnees['cliAdresse'] ?? '')]);
    affLigneInput('Code postal :', ['type' => 'text', 'name' => 'cp', 'value' => htmlProtegerSorties($donnees['cliCP'] ?? '')]);
    affLigneInput('Ville :', ['type' => 'text', 'name' => 'ville', 'value' => htmlProtegerSorties($donnees['cliVille'] ?? '')]);
    affLigneInput('Pays :', ['type' => 'text', 'name' => 'pays', 'value' => htmlProtegerSorties($donnees['cliPays'] ?? '')]);
    echo        '</table>',
                '<p>',
                    '<input type="submit" name="btnLivraison" value="Valider modification(s)" style="width:200px;">',
                '</p>',
            '</section>',
        '</form>';
}


/**
 * Traite le formulaire de modification des informations personnelles.
 *
 * Vérifie les données envoyées, applique les validations,
 * et met à jour la base si tout est correct.
 *
 * @param mysqli $bd       Connexion à la base de données.
 * @param array  $donnees  Référence vers les données du client à mettre à jour.
 *
 * @return array Tableau des erreurs détectées (vide si aucune erreur).
 */
function traitementInfosPersoL(mysqli $bd, array &$donnees): array {
    if (!parametresControle('post', ['nom', 'prenom', 'telephone', 'email', 'btnPerso'], ['pass1', 'pass2'])) {
        sessionExit();
    }
    $erreurs = [];

    $nom = trim($_POST['nom']);
    $prenom = trim($_POST['prenom']);
    $telephone = trim($_POST['telephone']);
    $email = trim($_POST['email']);
    $pass1 = $_POST['pass1'];
    $pass2 = $_POST['pass2'];

    verifierTexte($nom, 'Le nom', $erreurs, LMAX_NOM);
    verifierTexte($prenom, 'Le prénom', $erreurs, LMAX_PRENOM);
    verifierTexte($telephone, 'Le téléphone', $erreurs, LMAX_TELEPHONE, '/^(\\d{2}\\.){4}\\d{2}$/u');
    verifierTexte($email, 'L\'adresse email', $erreurs, LMAX_EMAIL);

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreurs[] = 'L\'adresse email n\'est pas valide.';
    }

    if (($pass1 !== '') || ($pass2 !== '')) {
        if ($pass1 !== $pass2) {
            $erreurs[] = 'Les mots de passe doivent être identiques.';
        }
        if (mb_strlen($pass1, 'UTF-8') < LMIN_PASSWORD) {
            $erreurs[] = 'Le mot de passe doit contenir au moins ' . LMIN_PASSWORD . ' caractères.';
        }
    }

    if (count($erreurs) === 0) {
        $idClient = (int)$_SESSION['cliID'];

        $nom = mysqli_real_escape_string($bd, $nom);
        $prenom = mysqli_real_escape_string($bd, $prenom);
        $telephone = mysqli_real_escape_string($bd, $telephone);
        $email = mysqli_real_escape_string($bd, $email);

        $sql = "UPDATE client
                SET cliNom='$nom', cliPrenom='$prenom', cliTelephone='$telephone', cliEmail='$email'";

        if ($pass1 !== '') {
            $passHash = mysqli_real_escape_string($bd, password_hash($pass1, PASSWORD_DEFAULT));
            $sql .= ", cliPassword='$passHash'";
        }

        $sql .= " WHERE cliID=$idClient";

        bdSendRequest($bd, $sql);

        $donnees['cliNom'] = $nom;
        $donnees['cliPrenom'] = $prenom;
        $donnees['cliTelephone'] = $telephone;
        $donnees['cliEmail'] = $email;
    }

    return $erreurs;
}


/**
 * Traite le formulaire de modification des informations de livraison.
 *
 * Vérifie les données envoyées, applique les validations,
 * et met à jour la base si tout est correct.
 *
 * @param mysqli $bd       Connexion à la base de données.
 * @param array  $donnees  Référence vers les données du client à mettre à jour.
 *
 * @return array Tableau des erreurs détectées (vide si aucune erreur).
 */
function traitementInfosLivraisonL(mysqli $bd, array &$donnees): array {
    if (!parametresControle('post', ['adresse', 'cp', 'ville', 'pays', 'btnLivraison'])) {
        sessionExit();
    }
    $erreurs = [];

    $adresse = trim($_POST['adresse']);
    $cp = trim($_POST['cp']);
    $ville = trim($_POST['ville']);
    $pays = trim($_POST['pays']);

    // Vérification adresse : doit commencer par numéro + mots
    if (!preg_match('/^\d+[a-zA-Z]?(?:\s+[[:alpha:]\-\' ]+)+$/u', $adresse)) {
        $erreurs[] = 'L\'adresse doit commencer par un numéro suivi du nom de la rue.';
    }

    // Vérification code postal : 5 chiffres
    if (!preg_match('/^\d{5}$/', $cp)) {
        $erreurs[] = 'Le code postal doit contenir exactement 5 chiffres.';
    }

    // Vérification ville
    verifierTexte($ville, 'La ville', $erreurs, 50, '/^[[:alpha:]]([\' -]?[[:alpha:]]+)*$/u');

    // Vérification pays
    verifierTexte($pays, 'Le pays', $erreurs, 50, '/^[[:alpha:]]([\' -]?[[:alpha:]]+)*$/u');

    if (count($erreurs) === 0) {
        $idClient = (int)$_SESSION['cliID'];

        $adresse = mysqli_real_escape_string($bd, $adresse);
        $cp = mysqli_real_escape_string($bd, $cp);
        $ville = mysqli_real_escape_string($bd, $ville);
        $pays = mysqli_real_escape_string($bd, $pays);

        $sql = "UPDATE client
                SET cliAdresse='$adresse', cliCP='$cp', cliVille='$ville', cliPays='$pays'
                WHERE cliID=$idClient";

        bdSendRequest($bd, $sql);

        $donnees['cliAdresse'] = $adresse;
        $donnees['cliCP'] = $cp;
        $donnees['cliVille'] = $ville;
        $donnees['cliPays'] = $pays;
    }

    return $erreurs;
}
