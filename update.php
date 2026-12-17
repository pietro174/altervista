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

    // Validate image: keep existing or update with URL or uploaded file
    $input_image = trim($_POST["image_url"] ?? '');
    $upload_dir = __DIR__ . '/uploads/';

    if(!empty($input_image)){
        // User provided a new link online
        $image = $input_image;
    } elseif(isset($_FILES["image_file"]) && $_FILES["image_file"]["error"] == UPLOAD_ERR_OK){
        // User uploaded a new file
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

    // If image field left empty in form, keep the existing one from DB
    if(empty($image) && isset($row_image)){
        $image = $row_image;
    }

    // Check input errors before updating in database
    if(empty($name_err) && empty($address_err) && empty($salary_err) && empty($image_err)){
        // Prepare an update statement
        $sql = "UPDATE `" . DB_PREFIX . "employees` SET name = ?, address = ?, salary = ?, image = ? WHERE id = ?";
         
        if($stmt = mysqli_prepare($link, $sql)){
            // Bind variables to the prepared statement as parameters
            mysqli_stmt_bind_param($stmt, "ssssi", $param_name, $param_address, $param_salary, $param_image, $param_id);
            
            // Set parameters
            $param_name = $name;
            $param_address = $address;
            $param_salary = $salary;
            $param_image = $image;
            
            // Get the employee id from URL
            if(isset($_GET["id"]) && is_numeric($_GET["id"])){
                $param_id = $_GET["id"];
            } else{
                header("location: error.php");
                exit();
            }
            
            // Attempt to execute the prepared statement
            if(mysqli_stmt_execute($stmt)){
                // Records updated successfully. Redirect to landing page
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
    <title>Update Record</title>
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
                    <h2 class="mt-5">Modifica Dipendente</h2>
                    <p>Modifica i dati del dipendente selezionato.</p>
                    <?php 
                    // Get employee record based on id
                    $row_image = '';
                    if(isset($_GET["id"]) && !empty($_GET["id"])){
                        $id = $_GET["id"];
                        $sql = "SELECT id, name, address, salary, image FROM `" . DB_PREFIX . "employees` WHERE id = ?";
                        if($stmt = mysqli_prepare($link, $sql)){
                            mysqli_stmt_bind_param($stmt, "i", $id);
                            if(mysqli_stmt_execute($stmt)){
                                $result = mysqli_stmt_get_result($stmt);
                                if(mysqli_num_rows($result) == 1){
                                    $row = mysqli_fetch_array($result, MYSQLI_ASSOC);
                                    $name = $row["name"];
                                    $address = $row["address"];
                                    $salary = $row["salary"];
                                    $row_image = $row["image"];  // store existing image for form logic
                                    $image = $row_image;           // pre-fill form with current image
                                } else{
                                    header("location: error.php");
                                    exit();
                                }
                            }
                            mysqli_stmt_close($stmt);
                        }
                    } else{
                        // Redirect if no id specified
                        header("location: error.php");
                        exit();
                    }
                    ?>
                    <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]) . "?id=" . $id; ?>" method="post" enctype="multipart/form-data">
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
                            <label>Oppure carica un nuovo file immagine</label>
                            <input type="file" name="image_file" class="form-control-file" accept="image/*">
                            <small class="form-text text-muted">Lascia vuoto per mantenere l'immagine corrente.</small>
                        </div>
                        <input type="submit" class="btn btn-primary" value="Salva Modifiche">
                        <a href="index.php" class="btn btn-secondary ml-2">Annulla</a>
                    </form>
                </div>
            </div>        
        </div>
    </div>
</body>
</html>
