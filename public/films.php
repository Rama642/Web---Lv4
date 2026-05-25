<?php
require_once '../db.php';
require_once '../auth.php';

// Stranica je zaključana za neprijavljene
provjeriPrijavu();

// LOGIKA ZA BRISANJE FILMA IZ OSOBNE VIDEOTEKE
if (isset($_POST['obrisi_iz_videoteke'])) {
    $id_filma_za_brisanje = $_POST['id_filma_brisi'];
    $id_korisnika = $_SESSION['korisnik_id'];

    try {
        $stmt_brisi = $pdo->prepare("DELETE FROM zeljeni_filmovi WHERE id_korisnika = ? AND id_filma = ?");
        $stmt_brisi->execute([$id_korisnika, $id_filma_za_brisanje]);
        $upozorenje = "<div style='border: 2px solid green; background: #e8fde8; color: green; padding: 15px; margin: 15px 0; border-radius: 5px;'>Film je uspješno uklonjen iz Vaše videoteke.</div>";
    } catch (PDOException $e) {
        $upozorenje = "<div style='border: 2px solid red; background: #fde8e8; color: red; padding: 15px; margin: 15px 0; border-radius: 5px;'>Pogreška prilikom brisanja filma: " . $e->getMessage() . "</div>";
    }
}

$upozorenje = "";

// LOGIKA ZA DODAVANJE U OSOBNU VIDEOTEKU
if (isset($_POST['dodaj_u_zeljene'])) {
    $id_filma = $_POST['id_filma'];
    $id_korisnika = $_SESSION['korisnik_id'];
    $bypass_warning = isset($_POST['bypass_warning']); // provjera da li je korisnik potvrdio upozorenje

    $stmt_provjera = $pdo->prepare("SELECT naslov, prosjecna_ocjena FROM filmovi WHERE id = ?");
    $stmt_provjera->execute([$id_filma]);
    $film = $stmt_provjera->fetch();

    if ($film['prosjecna_ocjena'] < 5.0 && !$bypass_warning) {
        // Obvezno crveno upozorenje ako je ocjena manja od 5.0
        $upozorenje = "<div style='border: 2px solid red; background: #fde8e8; color: red; padding: 15px; margin: 15px 0; font-weight: bold; border-radius: 5px;'>
                        Upozorenje: Film '" . htmlspecialchars($film['naslov']) . "' ima prosječnu ocjenu manju od 5.0 (" . $film['prosjecna_ocjena'] . ")!
                        <br>Jeste li sigurni da ga želite dodati u svoju videoteku?
                        <form action='./films.php' method='POST' style='display:inline;'>
                            <input type='hidden' name='id_filma' value='" . $id_filma . "'>
                            <input type='hidden' name='bypass_warning' value='1'>
                            <button type='submit' name='dodaj_u_zeljene'>Da, dodaj ga</button>
                        </form>
                       </div>";
                       
    } else {
        // Spremi film (bilo jer je ocjena OK, bilo jer je korisnik pottvrdio upozorenje)
        try {
            $stmt_dodaj = $pdo->prepare("INSERT INTO zeljeni_filmovi (id_korisnika, id_filma) VALUES (?, ?)");
            $stmt_dodaj->execute([$id_korisnika, $id_filma]);
            $upozorenje = "<div style='border: 2px solid green; background: #e8fde8; color: green; padding: 15px; margin: 15px 0; border-radius: 5px;'>Film je uspješno dodan u tvoju videoteku!</div>";
        } catch (PDOException $e) {
            $upozorenje = "<div style='border: 2px solid orange; background: #fdfae8; color: orange; padding: 15px; margin: 15px 0; border-radius: 5px;'>Taj film se već nalazi u tvojoj videoteci.</div>";
        }
    }
}

// POPRAVLJENA LOGIKA ZA FILTRIRANJE (SQL serverska strana)
$zanr = isset($_GET['zanr']) ? trim($_GET['zanr']) : '';
$godina = isset($_GET['godina']) ? trim($_GET['godina']) : '';
$zemlja = isset($_GET['zemlja']) ? trim($_GET['zemlja']) : '';

$query = "SELECT * FROM filmovi WHERE 1=1";
$params = [];

if (!empty($zanr)) {
    $query .= " AND zanr LIKE ?";
    $params[] = "%" . $zanr . "%";
}
if (!empty($godina)) {
    $query .= " AND godina = ?";
    $params[] = $godina;
}
if (!empty($zemlja)) {
    $query .= " AND zemlja LIKE ?";
    $params[] = "%" . $zemlja . "%";
}

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$filmovi = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="hr">
<head>
    <meta charset="UTF-8">
    <title>Popis Filmova - Filmovita</title>
    <link rel="stylesheet" href="./styles/style.css">
        <link rel="stylesheet" href="./styles/phpStyle.css">

</head>
<body>
    <header>
        <h1>Dostupni Filmovi</h1>
        <p>Prijavljeni ste kao: <strong><?php echo htmlspecialchars($_SESSION['korisnik_ime']); ?></strong> 
            <?php if ($_SESSION['korisnik_uloga'] === 'admin'): ?>
                <span style="background: red; color: white; padding: 3px 8px; font-weight: bold; border-radius:3px; font-size: 12px;">ADMINISTRATOR</span>
            <?php else: ?>
                <span style="background: #3498db; color: white; padding: 3px 8px; border-radius:3px; font-size: 12px;">KORISNIK</span>
            <?php endif; ?>
        </p>
        <nav>
            <a href="index.php">Početna</a> | 
            <?php if ($_SESSION['korisnik_uloga'] == 'admin'): ?>
                <a href="dashboard.php" style="color: red; font-weight: bold; text-decoration: underline;">Otvori Admin Dashboard</a> |
            <?php endif; ?>
            <a href="index.php?akcija=odjava">Odjava</a>
        </nav>
    </header>

    <main style="padding: 20px;">
        <?php echo $upozorenje; ?>

        <h2>Filtriraj filmove</h2>
        <form method="GET" action="films.php" style="margin-bottom: 20px; display: flex; gap: 10px; flex-wrap: wrap;">
            <input type="text" name="zanr" placeholder="Pretraži po žanru..." value="<?php echo htmlspecialchars($zanr); ?>">
            <input type="number" name="godina" placeholder="Godina (npr. 1999)" value="<?php echo htmlspecialchars($godina); ?>">
            <input type="text" name="zemlja" placeholder="Zemlja podrijetla..." value="<?php echo htmlspecialchars($zemlja); ?>">
            <button type="submit" style="background: #2c3e50; color: white; padding: 5px 15px; border: none; cursor: pointer;">Primijeni filtere</button>
            <a href="films.php" style="padding: 5px 10px; background: #eee; color: #333; text-decoration: none; border: 1px solid #ccc;">Očisti filtere</a>
        </form>

        <h2>Popis svih naslova</h2>
        <table border="1" cellpadding="10" style="width: 100%; border-collapse: collapse; margin-bottom: 30px;">
            <thead>
                <tr style="background-color: #f2f2f2;">
                    <th>Naslov (Klikni za detalje)</th>
                    <th>Žanr</th>
                    <th>Godina</th>
                    <th>Zemlja</th>
                    <th>Trajanje</th>
                    <th>Ocjena</th>
                    <th>Akcija</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($filmovi) > 0): ?>
                    <?php foreach ($filmovi as $f): ?>
                        <tr>
                            <td>
                                <a href="film.php?id=<?php echo $f['id']; ?>" style="color: #2980b9; font-weight: bold; text-decoration: none;">
                                    <?php echo htmlspecialchars($f['naslov']); ?> &rarr;
                                </a>
                            </td>
                            <td><?php echo htmlspecialchars($f['zanr']); ?></td>
                            <td><?php echo $f['godina']; ?>.</td>
                            <td><?php echo htmlspecialchars($f['zemlja']); ?></td>
                            <td><?php echo $f['trajanje']; ?> min</td>
                            <td style="font-weight: bold; color: <?php echo ($f['prosjecna_ocjena'] < 5.0) ? 'red' : 'inherit'; ?>;">
                                <?php echo $f['prosjecna_ocjena']; ?>
                            </td>
                            <td>
                                <form action="./films.php" method="POST">
                                    <input type="hidden" name="id_filma" value="<?php echo $f['id']; ?>">
                                    <button type="submit" name="dodaj_u_zeljene">Dodaj u košaricu</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="7" style="text-align: center; padding: 20px; color: #777;">Nema pronađenih filmova za zadane kriterije. Provjerite jeste li unijeli filmove u bazu preko Admin sučelja.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
        
        <hr>

        <h2>Moja osobna videoteka</h2>
    <ul style="background: #fdfdfd; padding: 15px 30px; border: 1px dashed #ccc; list-style-type: none;">
    <?php
    $stmt_kosarica = $pdo->prepare("SELECT f.id, f.naslov FROM zeljeni_filmovi zf JOIN filmovi f ON zf.id_filma = f.id WHERE zf.id_korisnika = ?");
    $stmt_kosarica->execute([$_SESSION['korisnik_id']]);
    $moje_liste = $stmt_kosarica->fetchAll();
    
    if (count($moje_liste) > 0) {
        foreach ($moje_liste as $ml) {
            ?>
            <li style="margin-bottom: 10px; display: flex; align-items: center; justify-content: space-between; max-width: 400px; border-bottom: 1px solid #eee; padding-bottom: 5px;">
                <a href="film.php?id=<?php echo $ml['id']; ?>" style="color: #2980b9; text-decoration: none; font-weight: bold;">
                    <?php echo htmlspecialchars($ml['naslov']); ?>
                </a>
                
                <form action="films.php" method="POST" style="margin: 0;" onsubmit="return confirm('Jeste li sigurni da želite ukloniti ovaj film iz videoteke?');">
                    <input type="hidden" name="id_filma_brisi" value="<?php echo $ml['id']; ?>">
                    <button type="submit" name="obrisi_iz_videoteke" style="background: #e74c3c; color: white; border: none; padding: 3px 8px; cursor: pointer; border-radius: 3px; font-size: 12px;">
                        Obriši
                    </button>
                </form>
            </li>
            <?php
        }
    } else {
        echo "<p style='color: #999;'>Vaša osobna videoteka je trenutno prazna.</p>";
    }
    ?>
</ul>
    </main>
</body>
</html>