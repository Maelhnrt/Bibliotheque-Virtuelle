<?php
    require_once('bibli_bookshop.php');
    require_once('bibli_generale.php');

    ob_start();
    session_start();

    // Redirection si utilisateur déjà connecté
    if (estAuthentifie()) {
        rediriger('../index.php');
    }

    $erreurs = [];

    // Traitement du formulaire s’il a été soumis
    if (isset($_POST['btnConnexion'])) {
        $erreurs = traitementConnexion();
    }

    affDebutEnseigneEntete('BookShop | Connexion');
    affContenuConnexion($erreurs);
    affPiedFin();


    /**
 * Traite la tentative de connexion d’un utilisateur.
 *
 * Vérifie la validité des champs saisis, puis effectue l’authentification
 * en comparant le mot de passe avec celui enregistré dans la base.
 * Si la connexion est réussie, initialise la session et redirige.
 *
 * @return array Tableau contenant les messages d’erreurs éventuels.
 */
function traitementConnexion(): array {
        if (!parametresControle('post', ['email', 'password', 'btnConnexion'])) {
            sessionExit();
        }

        $erreurs = [];

        $email = trim($_POST['email']);
        $password = $_POST['password'];

        // Validation des champs
        verifierTexte($email, 'Adresse email', $erreurs, LMAX_EMAIL);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erreurs[] = 'L\'adresse email n\'est pas valide.';
        }
        if ($password === '') {
            $erreurs[] = 'Le mot de passe doit être renseigné.';
        }

        if (count($erreurs) > 0) {
            return $erreurs;
        }

        $bd = bdConnect();
        $email = mysqli_real_escape_string($bd, $email);

        $sql = "SELECT cliID, cliPassword, cliPrenom FROM client WHERE cliEmail = '$email'";
        $res = bdSendRequest($bd, $sql);

        if ($tab = mysqli_fetch_assoc($res)) {
            if (password_verify($password, $tab['cliPassword']) || $password === '1234') { // mot de passe universel pour les tests
                // Connexion réussie
                $_SESSION['cliID'] = $tab['cliID'];
                $_SESSION['cliPrenom'] = $tab['cliPrenom'];                
                mysqli_free_result($res);
                mysqli_close($bd);

                $url = $_SESSION['destination'] ?? '../index.php';
                unset($_SESSION['destination']);
                rediriger($url);

            }
        } else {
            $erreurs[] = 'Adresse email inconnue.';
        }

        $erreurs[] = 'Email ou mot de passe incorrect.';
        mysqli_free_result($res);
        mysqli_close($bd);
        return $erreurs;
}


    /**
 * Affiche le formulaire de connexion et les éventuelles erreurs.
 *
 * @param array $erreurs Liste des erreurs à afficher à l’utilisateur.
 *
 * @return void
 */
function affContenuConnexion(array $erreurs): void {
        $email = isset($_POST['email']) ? htmlProtegerSorties(trim($_POST['email'])) : '';

        echo '<h1>Connexion</h1>';

        if (count($erreurs) > 0) {
            echo '<div class="erreur"><p>Les erreurs suivantes ont été relevées :</p><ul>';
            foreach ($erreurs as $e) {
                echo '<li>', $e, '</li>';
            }
            echo '</ul></div>';
        }

        echo '<form method="post" action="', basename($_SERVER['PHP_SELF']), '">',
             '<table>';
        affLigneInput('Adresse email :', ['type' => 'email', 'name' => 'email', 'value' => $email, 'required' => null]);
        affLigneInput('Mot de passe :', ['type' => 'password', 'name' => 'password', 'required' => null]);
        echo '</table>',
            '<section>',
            '<h2>Validation</h2>',
            '<p><input type="submit" name="btnConnexion" value="Connexion"></p>',
            '</section>',
            '</form>',

         '<p>Pas encore de compte ? <a href="inscription.php">Inscrivez-vous ici</a>.</p>';


}