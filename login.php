<?php
// Include config and auth functions
require_once "auth.php";

$username = $password = "";
$login_err = "";
$no_users = (countUsers() === 0);

// Processing form data when form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $input_username = trim($_POST["username"]);
    $input_password = trim($_POST["password"]);

    if (empty($input_username)) {
        $login_err = "Inserisci il nome utente.";
    } elseif (empty($input_password)) {
        $login_err = "Inserisci la password.";
    } else {
        global $link;
        // Prepare a select statement
        $sql = "SELECT id, username, password FROM `" . DB_PREFIX . "users` WHERE username = ?";

        if ($stmt = mysqli_prepare($link, $sql)) {
            mysqli_stmt_bind_param($stmt, "s", $param_username);
            $param_username = $input_username;

            if (mysqli_stmt_execute($stmt)) {
                $result = mysqli_stmt_get_result($stmt);

                if (mysqli_num_rows($result) == 1) {
                    $row = mysqli_fetch_array($result, MYSQLI_ASSOC);

                    // Verify the hashed password
                    if (password_verify($input_password, $row["password"])) {
                        // Password is correct, start a new session
                        doLogin((int) $row["id"], $row["username"]);
                        header("Location: index.php");
                        exit();
                    } else {
                        // Password is not valid
                        $login_err = "Username o password non validi.";
                    }
                } else {
                    // Username doesn't exist
                    $login_err = "Username o password non validi.";
                }
            } else {
                $login_err = "Oops! Qualcosa è andato storto. Riprova più tardi.";
            }

            mysqli_stmt_close($stmt);
        }

        mysqli_close($link);
    }
}
?>

<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css">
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
                    <h2 class="text-white"><i class="fa fa-sign-in"></i> Accesso</h2>
                    <p class="text-muted">Inserisci le tue credenziali per entrare.</p>
                    <?php if ($no_users): ?>
                        <div class="alert alert-info mt-3">
                            Nessun account registrato ancora. <a href="register.php" class="alert-link">Registrati qui</a> per creare il tuo account.
                        </div>
                    <?php endif; ?>
                </div>

                <div class="card bg-light shadow">
                    <div class="card-body p-4">
                        <?php
                        if (!empty($login_err)) {
                            echo '<div class="alert alert-danger">' . $login_err . '</div>';
                        }
                        ?>
                        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                            <div class="form-group">
                                <label>Username</label>
                                <input type="text" name="username" class="form-control" value="<?php echo $username; ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Password</label>
                                <input type="password" name="password" class="form-control" required>
                            </div>
                            <input type="submit" class="btn btn-primary btn-block mt-3" value="Accedi">
                        </form>
                    </div>
                </div>

                <div class="text-center mt-3">
                    <p class="text-white">Non hai un account? <a href="register.php" class="text-white">Registrati qui</a></p>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>
