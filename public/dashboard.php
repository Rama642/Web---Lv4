<?php
require_once '../db.php';
require_once '../auth.php';

// Zaključaj stranicu tako da samo admin može unutra
provjeriAdmina();

$greska = "";
$uspjeh = "";

// LOGIKA ZA DODAVANJE NOVOG FILMA + VALIDACIJA + UPLOAD SLIKE
if (isset($_POST['dodaj_film'])) {
    $naslov = trim($_POST['naslov']);
    $zanr = trim($_POST['zanr']);
    $godina = $_POST['godina'];
    $zemlja = trim($_POST['zemlja']);
    $trajanje = $_POST['trajanje'];
    $ocjena = $_POST['ocjena'];
    
    $ime_slike_baza = null; // Zadano je NULL ako se slika ne učita

    // SERVER-SIDE VALIDACIJA TEKSTUALNIH PODATAKA
    if (empty($naslov) || empty($zanr) || empty($zemlja)) {
        $greska = "Sva tekstualna polja su obavezna.";
    } elseif (!filter_var($godina, FILTER_VALIDATE_INT) || $godina < 1888 || $godina > 2026) {
        $greska = "Godina mora biti ispravan cijeli broj (između 1888. i 2026.).";
    } elseif (!filter_var($trajanje, FILTER_VALIDATE_INT) || $trajanje <= 0) {
        $greska = "Trajanje filma mora biti pozitivan broj u minutama.";
    } elseif (!is_numeric($ocjena) || $ocjena < 1.0 || $ocjena > 10.0) {
        $greska = "Prosječna ocjena mora biti broj u rasponu od 1.0 do 10.0.";
    } else {
        
        // LOGIKA ZA UPLOAD SLIKE (ako je datoteka odabrana)
        if (isset($_FILES['slika_postera']) && $_FILES['slika_postera']['error'] === UPLOAD_ERR_OK) {
            $fileTmpPath = $_FILES['slika_postera']['tmp_name'];
            $fileName = $_FILES['slika_postera']['name'];
            $fileSize = $_FILES['slika_postera']['size'];
            $fileType = $_FILES['slika_postera']['type'];
            
            $fileNameCmps = explode(".", $fileName);
            $fileExtension = strtolower(end($fileNameCmps));
            
            // Dopuštene ekstenzije
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            
            if (in_array($fileExtension, $allowedExtensions)) {
                // Provjera veličine (npr. max 2MB)
                if ($fileSize < 2097152) {
                    // Kreiranje jedinstvenog imena datoteke da se izbjegne prebrisivanje (npr. film_65f8a123.jpg)
                    $newFileName = 'film_' . md5(time() . $fileName) . '.' . $fileExtension;
                    
                    // Putanja kamo spremamo na serveru
                    $uploadFileDir = 'uploads/';
                    $dest_path = $uploadFileDir . $newFileName;
                    
                    if(move_uploaded_file($fileTmpPath, $dest_path)) {
                        $ime_slike_baza = $newFileName; // Spremit ćemo ovo ime u bazu
                    } else {
                        $greska = "Došlo je do pogreške prilikom premještanja datoteke na server.";
                    }
                } else {
                    $greska = "Slika je prevelika. Maksimalna veličina je 2 MB.";
                }
            } else {
                $greska = "Nedopušten format slike. Dopušteni formati su: JPG, JPEG, PNG, GIF, WEBP.";
            }
        }

        // Ako nema grešaka od uploada, unesi podatke u bazu podataka
        if (empty($greska)) {
            $stmt = $pdo->prepare("INSERT INTO filmovi (naslov, zanr, godina, zemlja, trajanje, prosjecna_ocjena, slika_postera) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$naslov, $zanr, $godina, $zemlja, $trajanje, $ocjena, $ime_slike_baza]);
            $uspjeh = "Film '" . htmlspecialchars($naslov) . "' je uspješno dodan u bazu podataka zajedno s posterom!";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="hr">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard - Filmovita</title>
    <link rel="stylesheet" href="./styles/style.css">
    <link rel="stylesheet" href="./styles/phpStyle.css">
</head>
<body>
    <header>
        <h1>Administratorsko Sučelje</h1>
        <nav>
            <a href="index.php">Početna</a> | 
            <a href="films.php">Pogledaj filmove</a> | 
            <a href="index.php?akcija=odjava">Odjava</a>
        </nav>
    </header>

    <main style="padding: 20px; max-width: 600px; display:center;">
        <h2>Dodaj novi film u ponudu</h2>
        
        <?php if (!empty($greska)): ?>
            <div style="background-color: #f8d7da; color: #721c24; padding: 10px; margin-bottom: 15px; border: 1px solid #f5c6cb;">
                <strong>Greška:</strong> <?php echo $greska; ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($uspjeh)): ?>
            <div style="background-color: #d4edda; color: #155724; padding: 10px; margin-bottom: 15px; border: 1px solid #c3e6cb;">
                <?php echo $uspjeh; ?>
            </div>
        <?php endif; ?>

        <form action="dashboard.php" method="POST" enctype="multipart/form-data" style="display: flex; flex-direction: column; gap: 10px;">
            <label>Naslov filma:</label>
            <input type="text" name="naslov" required>

            <label>Žanr:</label>
            <input type="text" name="zanr" placeholder="npr. Drama, Action" required>

            <label>Godina proizvodnje:</label>
            <input type="number" name="godina" min="1888" max="2026" required>

            <label>Zemlja podrijetla:</label>
            <input type="text" name="zemlja" required>

            <label>Trajanje (u minutama):</label>
            <input type="number" name="trajanje" min="1" required>

            <label>Prosječna ocjena (1.0 - 10.0):</label>
            <input type="number" step="0.1" name="ocjena" min="1.0" max="10.0" required>

            <label>Slika postera (opcionalno):</label>
            <input type="file" name="slika_postera" accept="image/*">

            <br>
            <button type="submit" name="dodaj_film" style="padding: 10px; background: #28a745; color: white; border: none; cursor: pointer;">Spremi film u bazu</button>
        </form>
    </main>
</body>
</html>