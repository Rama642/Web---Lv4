<?php
require_once '../db.php';
require_once '../auth.php';

$poruka = "";

// LOGIKA ZA REGISTRACIJU
if (isset($_POST['registracija'])) {
    $user = trim($_POST['reg_korisnik']);
    $email = trim($_POST['reg_email']);
    $pass = $_POST['reg_lozinka'];
    
    if (!empty($user) && !empty($email) && !empty($pass)) {
        // Hashiranje lozinke
        $hashed_pass = password_hash($pass, PASSWORD_BCRYPT);
        // Prvi korisnik može biti admin, ili ručno u bazi prebaci ulogu
        $uloga = 'korisnik'; 

        try {
            $stmt = $pdo->prepare("INSERT INTO korisnici (korisnicko_ime, email, lozinka, uloga) VALUES (?, ?, ?, ?)");
            $stmt->execute([$user, $email, $hashed_pass, $uloga]);
            // Korištenje novih CSS klasa za obavijesti
            $poruka = "<div class='obavijest uspjeh'>Uspješna registracija! Sada se možete prijaviti.</div>";
        } catch (PDOException $e) {
            $poruka = "<div class='obavijest greska'>Korisničko ime ili email već postoje.</div>";
        }
    }
}
// LOGIKA ZA PRIJAVU
if (isset($_POST['prijava'])) {
    $user = trim($_POST['login_korisnik']);
    $pass = $_POST['login_lozinka'];

    $stmt = $pdo->prepare("SELECT * FROM korisnici WHERE korisnicko_ime = ?");
    $stmt->execute([$user]);
    $korisnik = $stmt->fetch();

    if ($korisnik && password_verify($pass, $korisnik['lozinka'])) {
        $_SESSION['korisnik_id'] = $korisnik['id'];
        $_SESSION['korisnik_ime'] = $korisnik['korisnicko_ime'];
        $_SESSION['korisnik_uloga'] = $korisnik['uloga'];
        header("Location: films.php");
        exit();
    } else {
        $poruka = "<div class='obavijest greska'>Neispravno korisničko ime ili lozinka.</div>";
    }
}

// LOGIKA ZA ODJAVU
if (isset($_GET['akcija']) && $_GET['akcija'] == 'odjava') {
    session_destroy();
    header("Location: index.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="hr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Prijava i Registracija - Filmovita</title>
  <link rel="stylesheet" href="./styles/style.css">
  <link rel="stylesheet" href="./styles/style-index.css">
</head>
<body>
	<a href="#main-content" class="skip-link">Preskoči na glavni sadržaj</a>

	<header role="banner">
		<h1>Dobrodošli na Filmovitu</h1>
		<p class="tagline">Vaš vodič kroz svijet filma</p>
	</header>

	<nav role="navigation" aria-label="Glavna navigacija">
		<input type="checkbox" id="nav-toggle" class="nav-toggle">
		<label for="nav-toggle" class="nav-button" aria-label="Otvori/zatvori izbornik">
			<span class="hamburger"></span>
			<span class="menu-text">Izbornik</span>
		</label>
		
		<ul class="nav-menu">
			<li><a href="index.php" aria-current="page">Početna</a></li>
			<li><a href="grafikon.html">Grafikoni</a></li>
			<li><a href="slike.php">Galerija</a></li>
            <li><a href="index.php#contact">Kontakt</a></li>

			<?php if (isset($_SESSION['korisnik_id'])): ?>
				<li><a href="films.php">Moja Videoteka</a></li>
			<?php if (isset($_SESSION['korisnik_uloga']) && $_SESSION['korisnik_uloga'] === 'admin'): ?>
					<li><a href="dashboard.php">Admin Panel</a></li>
				<?php endif; ?>
			<?php endif; ?>
		</ul>
	</nav>

    	<?php echo $poruka; ?>

<?php if (!isset($_SESSION['korisnik_id'])): ?>
    <section class="auth-section" style="display: flex; gap: 20px; padding: 20px;">
        <div class="form-container">
            <h2>Prijava</h2>
            <form action="index.php" method="POST">
                <input type="text" name="login_korisnik" placeholder="Korisničko ime" required><br><br>
                <input type="password" name="login_lozinka" placeholder="Lozinka" required><br><br>
                <button type="submit" name="prijava">Prijavi se</button>
            </form>
        </div>

        <div class="form-container">
            <h2>Registracija</h2>
            <form action="index.php" method="POST">
                <input type="text" name="reg_korisnik" placeholder="Korisničko ime" required><br><br>
                <input type="email" name="reg_email" placeholder="E-mail" required><br><br>
                <input type="password" name="reg_lozinka" placeholder="Lozinka" required><br><br>
                <button type="submit" name="registracija">Registriraj se</button>
            </form>
        </div>
    </section>
<?php else: ?>
    <div class="form-container" style="padding: 20px;">
        <p>Prijavljeni ste kao: <strong><?php echo htmlspecialchars($_SESSION['korisnik_ime']); ?></strong> (<?php echo $_SESSION['korisnik_uloga']; ?>)</p>
				<br> 
        <a href="films.php" style="background: #222; color: #fff; padding: 10px; text-decoration: none;">Idi na Popis Filmova</a>
        <a href="index.php?akcija=odjava" style="color: red; margin-left: 15px;">Odjava</a>
    </div>
<?php endif; ?>

	<footer role="contentinfo">
		<div class="footer-content">
			<p>&copy; 2026 Filmovita - Web programiranje. Sva prava pridržana.</p>
		</div>
	</footer>
</body>
</html>