<?php
session_start();
require_once './bibli_generale.php';
require_once './bibli_bookshop.php';

affDebutEnseigneEntete('BookShop | Inscription', false);


function traitementInscriptionL() {
    $clesObligatoires = ['nom', 'prenom', 'email', 'telephone', 'naissance', 'pass1', 'pass2'];
    $clesFacultatives = ['cbCGU'];
    
    // Vérification de l'existence des champs requis
    foreach ($clesObligatoires as $cle) {
        if (!isset($_POST[$cle])) {
            header("Location: index.php");
            exit();
        }
    }
    
    // Nettoyage des entrées
    $nom = trim($_POST['nom']);
    $prenom = trim($_POST['prenom']);
    $email = trim($_POST['email']);
    $telephone = trim($_POST['telephone']);
    $naissance = trim($_POST['naissance']);
    $pass1 = $_POST['pass1'];
    $pass2 = $_POST['pass2'];
    $acceptCGU = isset($_POST['cbCGU']);
    
    $errs = [];
    $tentativePiratage = false;
    
    // Détection des tentatives de piratage
    foreach ([$nom, $prenom, $email, $telephone, $naissance, $pass1, $pass2] as $val) {
        if (is_array($val)) { 
            $tentativePiratage = true;
            break;
        }
    }
    
    // Vérification des champs
    if (!preg_match('/^[\p{L}\' -]+$/u', $nom)) $errs[] = "Le nom contient des caractères invalides.";
    if (!preg_match('/^[\p{L}\' -]+$/u', $prenom)) $errs[] = "Le prénom contient des caractères invalides.";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errs[] = "L'adresse email n'est pas valide.";
    if (!preg_match('/^(\d{2}\.){4}\d{2}$/', $telephone)) $errs[] = "Le numéro de téléphone n'est pas valide.";
    
    $dobArray = explode('-', $naissance);
    if (count($dobArray) === 3 && checkdate($dobArray[1], $dobArray[2], $dobArray[0])) {
        $dob = DateTime::createFromFormat('Y-m-d', $naissance);
        $age = (new DateTime())->diff($dob)->y;
        if ($age < 15) $errs[] = "Vous devez avoir au moins 15 ans.";
    } else {
        $errs[] = "La date de naissance est invalide.";
    }
    
    if (strlen($pass1) < 4) $errs[] = "Le mot de passe doit contenir au moins 4 caractères.";
    if ($pass1 !== $pass2) $errs[] = "Les mots de passe ne correspondent pas.";
    
    if (strlen($nom) > 50) $errs[] = "Le nom ne doit pas dépasser 50 caractères.";
    if (strlen($prenom) > 50) $errs[] = "Le prénom ne doit pas dépasser 50 caractères.";
    if (strlen($email) > 100) $errs[] = "L'adresse email ne doit pas dépasser 100 caractères.";
    
    if (!$acceptCGU) $errs[] = "Vous devez accepter les conditions générales d'utilisation.";
    
    // Si tentative de piratage détectée, redirection immédiate
    if ($tentativePiratage) {
        header("Location: index.php");
        exit();
    }
    
    $bd = bdConnect();
    
    
    // Vérification de l'unicité de l'email
    if (empty($errs)) {
        $sql = sprintf(
            "SELECT cliEmail FROM client WHERE cliEmail = '%s'",
            mysqli_real_escape_string($bd, $email)
        );
        $res = bdSendRequest($bd, $sql);
        
        if ($res && mysqli_num_rows($res) > 0) {
            $errs[] = "L'adresse email est déjà utilisée.";
        }
    }   
    
    // Si aucune erreur, insertion dans la base de données
    if (empty($errs)) {
        $passwordHash = mysqli_real_escape_string($bd, password_hash($pass1, PASSWORD_DEFAULT));
    
        $sql = sprintf(
            "INSERT INTO client (cliNom, cliPrenom, cliEmail, cliTelephone, cliDateNaissance, cliPassword) 
            VALUES ('%s', '%s', '%s', '%s', '%s', '%s')",
            mysqli_real_escape_string($bd, $nom),
            mysqli_real_escape_string($bd, $prenom),
            mysqli_real_escape_string($bd, $email),
            mysqli_real_escape_string($bd, $telephone),
            mysqli_real_escape_string($bd,  str_replace('-', '', $naissance)),
            $passwordHash
        );
    
        $res = bdSendRequest($bd, $sql);
    
        if ($res) {
            header("Location: protegee.php");
            exit();
        } else {
            $errs[] = "Une erreur est survenue lors de l'inscription.";
        }
    }
   

    return $errs;

}

function affFormulaireL($errs = [], $valeurs = []) {
    extract($valeurs);

    if (!empty($errs)) {
        echo '<div style="border: 2px solid red; padding: 10px; margin-bottom: 15px; color: red;">
        <strong>Les erreurs suivantes ont été relevées lors de votre inscription :</strong>
        <ul>';
        foreach ($errs as $err) {
            echo "<li>$err</li>";
        }
        echo '</ul></div>';
    }
    echo '<h1>Inscription à BookShop</h1>';

echo '<form method="post" action="../php/inscription_4.php">',

    '<section>',
        '<h2>Informations personnelles</h2>',
        '<p>Merci de remplir les informations suivantes (tous les champs sont obligatoires)</p>',
        '<table>',
            '<tr><td>Votre nom :</td><td><input type="text" name="nom" value="', htmlspecialchars($nom ?? ''), '" required></td></tr>',
            '<tr><td>Votre prénom :</td><td><input type="text" name="prenom" value="', htmlspecialchars($prenom ?? ''), '" required></td></tr>',
            '<tr><td>Votre adresse email :</td><td><input type="email" name="email" value="', htmlspecialchars($email ?? ''), '" placeholder="xxx@yyy.zz" required></td></tr>',
            '<tr><td>Votre numéro de téléphone :</td><td><input type="tel" name="telephone" value="', htmlspecialchars($telephone ?? ''), '" placeholder="Format : 03.81.66.64.52" pattern="^(\d{2}\.){4}\d{2}$" required></td></tr>',
            '<tr><td>Votre date de naissance :</td><td><input type="date" name="naissance" value="', htmlspecialchars($naissance ?? ''), '" required></td></tr>',
            '<tr><td>Choisissez un mot de passe :</td><td><input type="password" name="pass1" placeholder="4 caractères minimum" required></td></tr>',
            '<tr><td>Répétez le mot de passe :</td><td><input type="password" name="pass2" required></td></tr>',
        '</table>',
    '</section>',

    '<section>',
        '<h2>Validation</h2>',
        '<p><input type="checkbox" name="cbCGU" value="1" required> J\'ai bien lu et j\'accepte les conditions générales d\'utilisation.</p>',
        '<p><input type="submit" name="btnInscription" value="S\'inscrire"> <input type="reset" value="Réinitialiser"></p>',
    '</section>',

'</form>';

}

$errs = [];
$valeurs = [];
if (isset($_POST['btnInscription'])) {
    $errs = traitementInscriptionL();
    $valeurs = $_POST;
}

affFormulaireL($errs, $valeurs);


affPiedFin();