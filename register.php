<?php
// Include config and auth functions
require_once "auth.php";

$username = $password = "";
$username_err = $password_err = "";
$registered = false;

// Processing form data when form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Validate username
    $input_username = trim($_POST["username"]);
    if (empty($input_username)) {
        $username_err = "Inserisci un nome utente.";
    } elseif (strlen($input_username) < 3) {
        $username_err = "Il nome utente deve contenere almeno 3 caratteri.";
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $input_username)) {
        $username_err = "Il nome utente può contenere solo lettere, numeri e underscore.";
    } else {
        // Check if username already exists (must be unique)
        global $link;
        $sql = "SELECT id FROM `" . DB_PREFIX . "users` WHERE username = ?";
        if ($stmt = mysqli_prepare($link, $sql)) {
            mysqli_stmt_bind_param($stmt, "s", $param_username);
            $param_username = $input_username;
            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_store_result($stmt);
                if (mysqli_stmt_num_rows($stmt) == 1) {
                    $username_err = "Questo nome utente è già registrato. Scegline un altro.";
                }
            } else {
                echo "Oops! Qualcosa è andato storto. Riprova più tardi.";
            }
            mysqli_stmt_close($stmt);
        }
    }

    // Validate password
    $input_password = trim($_POST["password"]);
    if (empty($input_password)) {
        $password_err = "Inserisci una password.";
    } elseif (strlen($input_password) < 6) {
        $password_err = "La password deve contenere almeno 6 caratteri.";
    } else {
        $password = $input_password;
    }

    // Check input errors before inserting in database
    if (empty($username_err) && empty($password_err)) {

        // Hash the password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Prepare an insert statement
        $sql = "INSERT INTO `" . DB_PREFIX . "users` (username, password) VALUES (?, ?)";

        if ($stmt = mysqli_prepare($link, $sql)) {
            mysqli_stmt_bind_param($stmt, "ss", $param_username, $param_password);

            $param_username = $input_username;
            $param_password = $hashed_password;

            // Attempt to execute the prepared statement
            if (mysqli_stmt_execute($stmt)) {
                $registered = true;
                $username = "";
                $password = "";
            } else {
                echo "Oops! Qualcosa è andato storto. Riprova più tardi.";
            }

            mysqli_stmt_close($stmt);
        }
    }

    // Close connection
    mysqli_close($link);
}
?>

<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrazione</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #151922, #252d3a, #303b4c);
            font-family: 'Segoe UI', sans-serif;
            padding: 50px 0;
        }
        .wrapper {
            width: 400px;
            max-width: 95%;
            margin: 0 auto;
        }
    </style>
</head>
<body>

<div class="wrapper">
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-12">
                <div class="mt-5 mb-4 text-center">
                    <h2 class="text-white"><i class="fa fa-user-plus"></i> Registrazione primo accesso</h2>
                    <p class="text-muted">È il primo accesso al sito. Crea il tuo account.</p>
                </div>

                <div class="card bg-light shadow">
                    <div class="card-body p-4">
                        <?php if ($registered): ?>
                            <div class="alert alert-success">
                                <strong>Registrazione effettuata con successo!</strong> Ora puoi <a href="login.php" class="alert-link">accedere</a> con le tue credenziali.
                            </div>
                        <?php endif; ?>

                        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                            <div class="form-group">
                                <label>Scegli un username</label>
                                <input type="text" name="username" class="form-control <?php echo (!empty($username_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $username; ?>" placeholder="es. mario_rossi">
                                <span class="invalid-feedback"><?php echo $username_err; ?></span>
                            </div>
                            <div class="form-group">
                                <label>Scegli una password</label>
                                <input type="password" name="password" class="form-control <?php echo (!empty($password_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $password; ?>" placeholder="almeno 6 caratteri">
                                <span class="invalid-feedback"><?php echo $password_err; ?></span>

                            </div>
                            <input type="submit" class="btn btn-primary btn-block mt-3" value="Registrati">
                        </form>
                    </div>
                </div>

                <div class="text-center mt-3">
                    <p class="text-white">Hai già un account? <a href="login.php" class="text-white">Accedi qui</a></p>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>
