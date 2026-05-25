<?php
require_once '../db.php';
require_once '../auth.php';

$poruka_galerija = "";

// 1. LOGIKA ZA UČITAVANJE (UPLOAD) NOVE SLIKE
if (isset($_POST['upload_slike']) && isset($_SESSION['korisnik_id'])) {
    if (isset($_FILES['nova_slika']) && $_FILES['nova_slika']['error'] == 0) {
        $file = $_FILES['nova_slika'];
        $fileName = $file['name'];
        $fileTmpName = $file['tmp_name'];
        $fileSize = $file['size'];
        $fileType = $file['type'];
        
        $opis = trim($_POST['opis_slike'] ?? '');
        
        $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $allowedExts = ['jpeg', 'jpg', 'png'];
        $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png'];
        
        if (!in_array($fileType, $allowedTypes) || !in_array($fileExt, $allowedExts)) {
            $poruka_galerija = "<div style='background: #fde8e8; color: red; padding: 15px; border: 1px solid red; border-radius: 5px; margin: 20px auto; max-width: 1200px;'>Greška: Dopušteni formati slika su samo JPEG i PNG!</div>";
        } elseif ($fileSize > 5 * 1024 * 1024) {
            $poruka_galerija = "<div style='background: #fde8e8; color: red; padding: 15px; border: 1px solid red; border-radius: 5px; margin: 20px auto; max-width: 1200px;'>Greška: Veličina slike ne smije prelaziti 5MB!</div>";
        } else {
            $newFileName = uniqid('movie_', true) . "." . $fileExt;
            $targetDir = "slike/";
            
            if (!is_dir($targetDir)) {
                mkdir($targetDir, 0777, true);
            }
            
            $targetPath = $targetDir . $newFileName;
            
            if (move_uploaded_file($fileTmpName, $targetPath)) {
                try {
                    $stmt = $pdo->prepare("INSERT INTO slike (naziv_datoteke, opis, putanja, izvor) VALUES (?, ?, ?, 'lokalno')");
                    $stmt->execute([$fileName, $opis, $targetPath]);
                    $poruka_galerija = "<div style='background: #e8fde8; color: green; padding: 15px; border: 1px solid green; border-radius: 5px; margin: 20px auto; max-width: 1200px;'>Slika je uspješno učitana u galeriju!</div>";
                } catch (PDOException $e) {
                    $poruka_galerija = "<div style='background: #fde8e8; color: red; padding: 15px; border: 1px solid red; border-radius: 5px; margin: 20px auto; max-width: 1200px;'>Greška u bazi: " . $e->getMessage() . "</div>";
                }
            } else {
                $poruka_galerija = "<div style='background: #fde8e8; color: red; padding: 15px; border: 1px solid red; border-radius: 5px; margin: 20px auto; max-width: 1200px;'>Došlo je do pogreške prilikom prijenosa datoteke.</div>";
            }
        }
    }
}

// 2. LOGIKA ZA OCJENJIVANJE (1-5 ZVJEZDICA)
if (isset($_POST['ocijeni_sliku']) && isset($_SESSION['korisnik_id'])) {
    $id_slike = (int)$_POST['id_slike'];
    $ocjena = (int)$_POST['ocjena'];
    $id_korisnika = $_SESSION['korisnik_id'];
    
    if ($ocjena >= 1 && $ocjena <= 5) {
        try {
            $stmt_provjera = $pdo->prepare("SELECT * FROM ocjene WHERE id_korisnik = ? AND id_slika = ?");
            $stmt_provjera->execute([$id_korisnika, $id_slike]);
            
            if ($stmt_provjera->fetch()) {
                $stmt_update = $pdo->prepare("UPDATE ocjene SET ocjena = ?, vrijeme_ocjene = CURRENT_TIMESTAMP WHERE id_korisnik = ? AND id_slika = ?");
                $stmt_update->execute([$ocjena, $id_korisnika, $id_slike]);
                $poruka_galerija = "<div style='background: #e8fde8; color: green; padding: 15px; border: 1px solid green; border-radius: 5px; margin: 20px auto; max-width: 1200px;'>Vaša ocjena je uspješno ažurirana!</div>";
            } else {
                $stmt_insert = $pdo->prepare("INSERT INTO ocjene (id_korisnik, id_slika, ocjena) VALUES (?, ?, ?)");
                $stmt_insert->execute([$id_korisnika, $id_slike, $ocjena]);
                $poruka_galerija = "<div style='background: #e8fde8; color: green; padding: 15px; border: 1px solid green; border-radius: 5px; margin: 20px auto; max-width: 1200px;'>Uspješno ste ocijenili sliku!</div>";
            }
        } catch (PDOException $e) {
            $poruka_galerija = "<div style='background: #fde8e8; color: red; padding: 15px; border: 1px solid red; border-radius: 5px; margin: 20px auto; max-width: 1200px;'>Greška: " . $e->getMessage() . "</div>";
        }
    }
}

// 3. DOHVAĆANJE SLIKA S PROSJEČNIM OCJENAMA
$query = "SELECT s.*, COALESCE(AVG(o.ocjena), 0) AS prosjecna_ocjena, COUNT(o.ocjena) AS broj_ocjena 
          FROM slike s 
          LEFT JOIN ocjene o ON s.id = o.id_slika 
          GROUP BY s.id 
          ORDER BY s.id ASC";
$stmt_slike = $pdo->query($query);
$sve_slike = $stmt_slike->fetchAll();
?>

<!DOCTYPE html>
<html lang="hr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="Galerija filmskih slika - pregledajte vizualne prikaze iz svijeta filma">
  <meta name="keywords" content="galerija, slike, filmovi, fotografije, posteri">
  <link rel="stylesheet" href="./styles/style.css">
  <link rel="stylesheet" href="./styles/style-slike.css">
  <title>Galerija - Filmovita</title>
  <style>
    /* Suptilni dodatni stilovi za sekciju ocjenjivanja unutar figure elementa */
    .rating-container {
      margin-top: 8px;
      padding: 5px;
      background: rgba(0, 0, 0, 0.04);
      border-radius: 4px;
      font-size: 14px;
    }
    .rating-stars {
      color: #f39c12;
      font-weight: bold;
    }
    .rating-form {
      margin-top: 5px;
      display: flex;
      gap: 5px;
      justify-content: center;
    }
    .rating-form select {
      padding: 3px;
      border-radius: 3px;
      border: 1px solid #ccc;
    }
    .rating-form button {
      background: #3498db;
      color: white;
      border: none;
      padding: 3px 8px;
      border-radius: 3px;
      cursor: pointer;
      font-size: 12px;
    }
    .upload-section {
      max-width: 1200px;
      margin: 20px auto;
      padding: 20px;
      background: #f9f9f9;
      border: 1px dashed #27ae60;
      border-radius: 8px;
    }
    .upload-section input, .upload-section textarea {
      display: block;
      width: 100%;
      margin: 10px 0;
      padding: 8px;
    }
  </style>
</head>

<body>
  <a href="#main-content" class="skip-link">Preskoči na glavni sadržaj</a>
  
  <header role="banner">
    <h1>Galerija Slika</h1>
    <p class="tagline">Vizualni vodič kroz svijet kultnih filmova</p>
  </header>

  <nav role="navigation" aria-label="Glavna navigacija">
    <input type="checkbox" id="nav-toggle" class="nav-toggle">
    <label for="nav-toggle" class="nav-button" aria-label="Otvori/zatvori izbornik">
      <span class="hamburger"></span>
      <span class="menu-text">Izbornik</span>
    </label>
    
    <ul class="nav-menu">
      <li><a href="index.php">Početna</a></li>
      <li><a href="grafikon.html">Grafikoni</a></li>
      <li><a href="slike.php" aria-current="page">Galerija</a></li>
      <li><a href="index.php#contact">Kontakt</a></li>
    </ul>
  </nav>

  <main id="main-content" role="main">
    
    <?php echo $poruka_galerija; ?>

    <section class="intro-section" aria-labelledby="intro-heading">
      <h2 id="intro-heading">Filmska Galerija</h2>
      <p>Istražite našu pažljivo odabranu kolekciju postera kultnih remek-djela iz svijeta filma. 
         Kliknite na bilo koju sliku za uvećani prikaz. Prijavljeni korisnici mogu ocjenjivati postere.</p>
    </section>

    <?php if (isset($_SESSION['korisnik_id'])): ?>
      <section class="upload-section">
        <h3>Učitaj novu sliku u galeriju</h3>
        <form action="" method="POST" enctype="multipart/form-data">
          <label for="nova_slika">Odaberi datoteku (JPEG/PNG, maks. 5MB):</label>
          <input type="file" id="nova_slika" name="nova_slika" accept="image/png, image/jpeg" required>
          
          <label for="opis_slike">Naziv / Opis filma:</label>
          <textarea id="opis_slike" name="opis_slike" rows="2" placeholder="Npr. Kum (1972)" required></textarea>
          
          <button type="submit" name="upload_slike" style="background: #27ae60; color: white; padding: 8px 16px; border: none; border-radius: 4px; cursor: pointer; font-weight: bold;">
            Spremi sliku
          </button>
        </form>
      </section>
    <?php else: ?>
      <div style="max-width: 1200px; margin: 20px auto; background: #fff3cd; color: #856404; padding: 15px; border-radius: 5px; text-align: center;">
        <strong>Napomena:</strong> Morate biti prijavljeni da biste dodavali nove slike ili ocjenjivali postojeće. <a href="index.php" style="color: #856404; font-weight: bold; text-decoration: underline;">Prijavite se ovdje</a>.
      </div>
    <?php endif; ?>

    <section class="galerija" aria-labelledby="galerija-heading">
      <h2 id="galerija-heading" class="sr-only">Prikaz filmskih postera</h2>

      <?php if (count($sve_slike) === 0): ?>
        <p style="grid-column: 1/-1; text-align: center; color: #666; font-style: italic;">Trenutno nema slika u bazi podataka.</p>
      <?php else: ?>
        <?php foreach ($sve_slike as $slika): 
            $html_id = "slika" . $slika['id'];
            $putanja = htmlspecialchars($slika['putanja']);
            $opis = htmlspecialchars($slika['opis']);
        ?>
          <figure class="galerija_slika">
            <a href="#<?php echo $html_id; ?>" class="image-link" aria-label="Otvori sliku u punoj veličini">
              <img src="<?php echo $putanja; ?>" alt="Poster - <?php echo $opis; ?>" loading="lazy" width="400" height="300">
            </a>
            <figcaption><?php echo $opis; ?></figcaption>
            
            <div class="rating-container">
              <span class="rating-stars">★</span> <strong><?php echo number_format($slika['prosjecna_ocjena'], 1); ?></strong> / 5.0
              <span style="color: #777; font-size: 11px;">(Glasova: <?php echo $slika['broj_ocjena']; ?>)</span>
            </div>

            <?php if (isset($_SESSION['korisnik_id'])): 
                $stmt_ocjena = $pdo->prepare("SELECT ocjena FROM ocjene WHERE id_korisnik = ? AND id_slika = ?");
                $stmt_ocjena->execute([$_SESSION['korisnik_id'], $slika['id']]);
                $korisnikova_ocjena = $stmt_ocjena->fetchColumn();
            ?>
              <form action="" method="POST" class="rating-form">
                <input type="hidden" name="id_slike" value="<?php echo $slika['id']; ?>">
                <select name="ocjena" required aria-label="Odaberi ocjenu">
                  <option value="">Ocjena...</option>
                  <?php for($i = 1; $i <= 5; $i++): ?>
                    <option value="<?php echo $i; ?>" <?php if($korisnikova_ocjena == $i) echo 'selected'; ?>><?php echo $i; ?> ⭐</option>
                  <?php endfor; ?>
                </select>
                <button type="submit" name="ocijeni_sliku">
                  <?php echo $korisnikova_ocjena ? 'Ažuriraj' : 'Ocijeni'; ?>
                </button>
              </form>
            <?php endif; ?>
          </figure>

          <div id="<?php echo $html_id; ?>" class="lightbox" role="dialog" aria-label="Uvećani prikaz">
            <div class="lightbox-content">
              <a href="#" class="lightbox-close" aria-label="Zatvori uvećani prikaz">&times;</a>
              <img src="<?php echo $putanja; ?>" alt="<?php echo $opis; ?> u punoj veličini">
              <p class="lightbox-caption"><?php echo $opis; ?></p>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>

    </section>

    <section class="gallery-info">
      <h2>O Galeriji</h2>
      <p>Naša galerija sadrži pažljivo odabrane postere nekih od najpoznatijih filmskih klasika 
         koji su ostavili neizbrisiv trace u povijesti filmske industrije. Svaka slika predstavlja 
         dio magije kinematografije.</p>
      <a href="index.php" class="back-button">Povratak na Početnu</a>
    </section>
  </main>

  <footer role="contentinfo">
    <div class="footer-content">
      <p>&copy; 2026 Filmovita - Web programiranje. Sva prava pridržana.</p>
      <nav aria-label="Footer navigacija">
        <ul class="footer-links">
          <li><a href="#" aria-label="Politika privatnosti">Privatnost</a></li>
          <li><a href="#" aria-label="Uvjeti korištenja">Uvjeti</a></li>
          <li><a href="index.php#contact" aria-label="Kontakt stranica">Kontakt</a></li>
        </ul>
      </nav>
    </div>
  </footer>
</body>
</html>