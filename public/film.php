<?php
require_once '../db.php';
require_once '../auth.php';

// Stranica je zaključana za neprijavljene korisnike
provjeriPrijavu();

// Provjera je li proslijeđen ispravan ID filma putem URL-a
if (!isset($_GET['id']) || !filter_var($_GET['id'], FILTER_VALIDATE_INT)) {
    header("Location: films.php");
    exit();
}

$id_filma = $_GET['id'];

// Dohvat detalja o tom specifičnom filmu
$stmt = $pdo->prepare("SELECT * FROM filmovi WHERE id = ?");
$stmt->execute([$id_filma]);
$film = $stmt->fetch();

// Ako film s tim ID-em ne postoji u bazi
if (!$film) {
    die("Žao nam je, traženi film ne postoji u bazi podataka. <a href='films.php'>Povratak na popis</a>");
}
?>

<!DOCTYPE html>
<html lang="hr">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($film['naslov']); ?> - Detalji</title>
    <link rel="stylesheet" href="./styles/style.css">
</head>
<body>
    <header>
        <h1>Detalji o filmu</h1>
        <p>Korisnik: <strong><?php echo htmlspecialchars($_SESSION['korisnik_ime']); ?></strong> 
           <?php echo ($_SESSION['korisnik_uloga'] === 'admin') ? "<span style='color:gold; background:black; padding:2px 6px; border-radius:3px; font-size:12px;'>ADMIN</span>" : "<span style='color:green;'>[Korisnik]</span>"; ?>
        </p>
        <nav>
            <a href="index.php">Početna</a> | 
            <a href="films.php">Svi filmovi</a> | 
            <?php if ($_SESSION['korisnik_uloga'] === 'admin'): ?>
                <a href="dashboard.php" style="color: red; font-weight: bold;">Admin Sučelje</a> |
            <?php endif; ?>
            <a href="index.php?akcija=odjava">Odjava</a>
        </nav>
    </header>

    <main style="padding: 20px; max-width: 800px; margin: 0 auto;">
        <div style="background: #f9f9f9; padding: 20px; border: 1px solid #ddd; border-radius: 8px; display: flex; gap: 30px; align-items: flex-start; flex-wrap: wrap;">
            
            <div class="poster-container" style="flex: 1; min-width: 250px; text-align: center;">
                <?php if (!empty($film['slika_postera']) && file_exists('uploads/' . $film['slika_postera'])): ?>
                    <img src="uploads/<?php echo htmlspecialchars($film['slika_postera']); ?>" alt="Poster za <?php echo htmlspecialchars($film['naslov']); ?>" style="max-width: 100%; height: auto; border-radius: 4px; box-shadow: 0 4px 8px rgba(0,0,0,0.2);">
                <?php else: ?>
                    <div style="width: 100%; height: 350px; background: #e0e0e0; display: flex; align-items: center; justify-content: center; border-radius: 4px; border: 1px dashed #bbb; color: #666;">
                        Nema dostupnog postera
                    </div>
                <?php endif; ?>
            </div>

            <div class="details-container" style="flex: 2; min-width: 300px;">
                <h2 style="margin-top: 0;"><?php echo htmlspecialchars($film['naslov']); ?> (<?php echo $film['godina']; ?>.)</h2>
                
                <p><strong>Žanr:</strong> <?php echo htmlspecialchars($film['zanr']); ?></p>
                <p><strong>Zemlja podrijetla:</strong> <?php echo htmlspecialchars($film['zemlja']); ?></p>
                <p><strong>Trajanje filma:</strong> <?php echo $film['trajanje']; ?> minuta</p>
                <p><strong>Prosječna ocjena:</strong> <span style="font-size: 18px; font-weight: bold; color: #e67e22;"><?php echo $film['prosjecna_ocjena']; ?></span> / 10</p>
                
                <br>
                <form action="films.php" method="POST">
                    <input type="hidden" name="id_filma" value="<?php echo $film['id']; ?>">
                    <button type="submit" name="dodaj_u_zeljene" style="padding: 10px 20px; background: #3498db; color: white; border: none; cursor: pointer; border-radius: 4px; font-weight: bold;">
                        Dodaj ovaj film u moju videoteku
                    </button>
                </form>
                
                <br><br>
                <a href="films.php" style="text-decoration: none; color: #777;">&larr; Povratak na popis svih filmova</a>
            </div>
            
        </div>
    </main>
</body>
</html>