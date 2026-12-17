<?php
// Include config file
require_once "config.php";

// Require login before accessing the page
require_once "auth.php";
requireLogin();

// Define variables and initialize with empty values
$name = $address = $salary = $image = "";
$name_err = $address_err = $salary_err = $image_err = "";

// Processing form data when form is submitted
if($_SERVER["REQUEST_METHOD"] == "POST"){

    // Validate name
    $input_name = trim($_POST["name"]);
    if(empty($input_name)){
        $name_err = "Please enter a name.";
    } elseif(!filter_var($input_name, FILTER_VALIDATE_REGEXP, array("options"=>array("regexp"=>"/^[a-zA-Z\s]+$/")))){
        $name_err = "Please enter a valid name.";
    } else{
        $name = $input_name;
    }
    
    // Validate address
    $input_address = trim($_POST["address"]);
    if(empty($input_address)){
        $address_err = "Please enter an address.";     
    } else{
        $address = $input_address;
    }

    // Validate salary
    $input_salary = trim($_POST["salary"]);
    if(empty($input_salary)){
        $salary_err = "Please enter the salary amount.";     
    } elseif(!ctype_digit($input_salary)){
        $salary_err = "Please enter a positive integer value.";
    } else{
        $salary = $input_salary;
    }

    // Validate image: accept online URL, uploaded file, or random default
    $input_image = trim($_POST["image_url"] ?? '');
    $upload_dir = __DIR__ . '/uploads/';

    if(!empty($input_image)){
        // L'utente ha fornito un link online
        $image = $input_image;
    } elseif(isset($_FILES["image_file"]) && $_FILES["image_file"]["error"] == UPLOAD_ERR_OK){
        // L'utente ha caricato un file
        $file = $_FILES["image_file"];
        $ext = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        
        if(in_array($ext, $allowed)){
            $filename = uniqid('img_', true) . '.' . $ext;
            $destination = $upload_dir . $filename;
            
            if(move_uploaded_file($file["tmp_name"], $destination)){
                $image = 'uploads/' . $filename;
            } else {
                $image_err = "Errore durante il caricamento del file.";
            }
        } else {
            $image_err = "Formato immagine non valido. Usa jpg, jpeg, png, gif o webp.";
        }
    }

    // Se l'immagine è ancora vuota, genera un'immagine casuale da picsum.photos
    if(empty($image)){
        $image = 'https://picsum.photos/200/300?random=' . rand(1, 99999);
    }

    // Check input errors before inserting in database
    if(empty($name_err) && empty($address_err) && empty($salary_err) && empty($image_err)){
        // Prepare an insert statement
        $sql = "INSERT INTO `" . DB_PREFIX . "employees` (name, address, salary, image) VALUES (?, ?, ?, ?)";
         
        if($stmt = mysqli_prepare($link, $sql)){
            // Bind variables to the prepared statement as parameters
            mysqli_stmt_bind_param($stmt, "ssss", $param_name, $param_address, $param_salary, $param_image);
            
            // Set parameters
            $param_name = $name;
            $param_address = $address;
            $param_salary = $salary;
            $param_image = $image;
            
            // Attempt to execute the prepared statement
            if(mysqli_stmt_execute($stmt)){
                // Records created successfully. Redirect to landing page
                header("Location: index.php");
                exit();
            } else{
                echo "Oops! Something went wrong. Please try again later.";
            }
        }
         
        // Close statement
        mysqli_stmt_close($stmt);
    }
     
    // Close connection
    mysqli_close($link);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Create Record</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        .wrapper{
            width: 600px;
            margin: 0 auto;
        }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="container-fluid">
            <div class="row">
                <div class="col-md-12">
                    <h2 class="mt-5">Crea Nuovo Dipendente</h2>
                    <p>Compila il modulo qui sotto e invia per aggiungere un nuovo dipendente al database.</p>
                    <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" enctype="multipart/form-data">
                        <div class="form-group">
                            <label>Name</label>
                            <input type="text" name="name" class="form-control <?php echo (!empty($name_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $name; ?>">
                            <span class="invalid-feedback"><?php echo $name_err;?></span>
                        </div>
                        <div class="form-group">
                            <label>Address</label>
                            <textarea name="address" class="form-control <?php echo (!empty($address_err)) ? 'is-invalid' : ''; ?>"><?php echo $address; ?></textarea>
                            <span class="invalid-feedback"><?php echo $address_err;?></span>
                        </div>
                        <div class="form-group">
                            <label>Salary</label>
                            <input type="text" name="salary" class="form-control <?php echo (!empty($salary_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $salary; ?>">
                            <span class="invalid-feedback"><?php echo $salary_err;?></span>
                        </div>
                        <div class="form-group">
                            <label>Immagine (link online)</label>
                            <input type="text" name="image_url" class="form-control <?php echo (!empty($image_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $image; ?>" placeholder="https://esempio.com/immagine.jpg">
                            <span class="invalid-feedback"><?php echo $image_err;?></span>
                        </div>
                        <div class="form-group">
                            <label>Oppure carica un file immagine</label>
                            <input type="file" name="image_file" class="form-control-file" accept="image/*">
                            <small class="form-text text-muted">Se lasci tutto vuoto, verrà assegnata un'immagine casuale.</small>
                        </div>
                        <input type="submit" class="btn btn-primary" value="Submit">
                        <a href="index.php" class="btn btn-secondary ml-2">Annulla</a>
                    </form>
                </div>
            </div>        
        </div>
    </div>
</body>
</html>
