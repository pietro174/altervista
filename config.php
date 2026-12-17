<?php
/*
 * Configurazione per AlterVista (produzione)
 *
 * MODIFICA qui sotto le credenziali del database che trovi
 * nel pannello di controllo AlterVista > Database.
 */

/* Ambiente: metti false in produzione per nascondere gli errori agli utenti */
define('APP_DEBUG', false);

/* Errori: mostra solo in debug, altrimenti registra in file */
error_reporting(APP_DEBUG ? E_ALL : 0);
ini_set('display_errors', APP_DEBUG ? 1 : 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error_log.txt');

/* Prefisso tabelle (utile su hosting condiviso come AlterVista per evitare conflitti) */
define('DB_PREFIX', 'app_');

/* Credenziali database AlterVista */
define('DB_SERVER',   'localhost');
define('DB_USERNAME', 'burinburen');
define('DB_PASSWORD', '');
define('DB_NAME',     'my_burinburen');

/* Connessione al database */
$link = mysqli_connect(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

if (!$link) {
    die("Errore di connessione al database: " . mysqli_connect_error());
}

mysqli_set_charset($link, "utf8mb4");

/* Avvio sessione in modo sicuro */
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    session_start();
}

/* Crea tabella users se non esiste (primo accesso) */
$create_users_table = "CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "users` (
    id INT(11) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

if (!mysqli_query($link, $create_users_table)) {
    die("Errore: impossibile creare la tabella utenti. " . mysqli_error($link));
}

/* Crea tabella employees se non esiste (con colonna immagine) */
$create_employees_table = "CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "employees` (
    id INT(11) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    address VARCHAR(255) NOT NULL,
    salary VARCHAR(50) NOT NULL,
    image VARCHAR(500) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

if (!mysqli_query($link, $create_employees_table)) {
    die("Errore: impossibile creare la tabella dipendenti. " . mysqli_error($link));
}

/* Aggiungi colonna image se manca (aggiornamento database già esistenti) */
$checkImage = mysqli_query($link, "SHOW COLUMNS FROM `" . DB_PREFIX . "employees` LIKE 'image'");
if ($checkImage && mysqli_num_rows($checkImage) === 0) {
    mysqli_query($link, "ALTER TABLE `" . DB_PREFIX . "employees` ADD COLUMN image VARCHAR(500) NULL AFTER salary");
}
?>
