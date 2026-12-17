============================================================
  ISTRUZIONI PER PUBBLICARE SU ALTERVISTA
============================================================

Questi file sono stati modificati per funzionare su AlterVista
(hosting condiviso). Segui questi passaggi:

1. CARICA I FILE
   Carica tutti i file .php e il .htaccess nella cartella
   principale del tuo sito AlterVista (solitamente htdocs/).

2. CONFIGURA IL DATABASE SU ALTERVISTA
   - Entra nel pannello AlterVista > Gestione Database
   - Crea un nuovo database MySQL (annotati nome, utente e password)
   - Apri config.php e modifica queste costanti con i dati reali:

       define('DB_SERVER',   'localhost');        // di solito localhost su AlterVista
       define('DB_USERNAME', 'tuo_username');
       define('DB_PASSWORD', 'tua_password');
       define('DB_NAME',     'tuo_database');

     Oppure imposta le variabili d'ambiente DB_SERVER, DB_USERNAME,
     DB_PASSWORD, DB_NAME (AlterVista le supporta su alcuni piani).

3. PRIMO ACCESSO
   - Visita il tuo sito: http://tuonome.altervista.org/
   - Poiché non esiste ancora alcun utente, verrai reindirizzato
     a register.php per creare il primo account (admin).
   - Dopo la registrazione, accedi con login.php.

4. TABELLE
   config.php crea automaticamente le tabelle users e employees
   (con prefisso app_) se non esistono.

5. ERRORI
   In produzione gli errori non vengono mostrati a video ma
   scritti in error_log.txt nella stessa cartella.

============================================================
  FILE MODIFICATI
============================================================
- config.php      : credenziali DB, errori off/log su file, prefisso tabelle, creazione tabelle
- auth.php        : tabella users con prefisso
- login.php       : tabella users con prefisso, header Location
- register.php    : tabella users con prefisso
- index.php       : tabella employees con prefisso, header Location
- read.php        : tabella employees con prefisso, header Location
- create.php      : tabella employees con prefisso, header Location
- update.php      : tabella employees con prefisso, header Location
- delete.php      : tabella employees con prefisso, header Location
- .htaccess       : produzione (errori nascosti, charset UTF-8)
============================================================