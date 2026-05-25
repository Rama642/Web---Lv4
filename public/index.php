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
            $poruka = "<p style='color: green;'>Uspješna registracija! Sada se možete prijaviti.</p>";
        } catch (PDOException $e) {
            $poruka = "<p style='color: red;'>Korisničko ime ili email već postoje.</p>";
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
        $poruka = "<p style='color: red;'>Neispravno korisničko ime ili lozinka.</p>";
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
	<!-- SEO meta tagovi -->
	<meta name="description"
		content="Filmovita - Otkrijte najbolje filmove svih žanrova. Pregledajte našu bazu filmova s ocjenama, trajanjima i detaljnim informacijama.">
	<meta name="keywords" content="filmovi, Netflix, Hollywood, kino, recenzije filmova, žanrovi">
	<meta name="author" content="Nikola Ramcic">
	<!-- Open Graph za društvene mreže -->

	<link rel="stylesheet" href="./styles/style.css">
	<link rel="stylesheet" href="./styles/style-index.css">


	<!-- Ovo je za PApaParse za lv3 skripta -->
	<script src="https://cdnjs.cloudflare.com/ajax/libs/PapaParse/5.4.1/papaparse.min.js"></script>


	<title>Filmovita - Portal za ljubitelje filma</title>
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
			<li><a href="./index.php" aria-current="page">Početna</a></li>
			<li><a href="grafikon.html">Grafikoni</a></li>
			<li><a href="./slike.php">Galerija</a></li>
			<li><a href="#contact">Kontakt</a></li>
			<li><a href="prijava.php">Prijava/Registracija</a></li>
		</ul>
	</nav>





	<main id="main-content" role="main">
		<section class="intro-section" aria-labelledby="intro-heading">
			<h2 id="intro-heading">Otkrijte Svijet Filma</h2>
			<p>Dobrodošli na Filmovitu, vašu destinaciju za otkrivanje najboljih filmova iz cijelog svijeta.
				Pregledajte našu pažljivo odabranu kolekciju filmova različitih žanrova, od klasičnih
				komedija do uzbudljivih akcijskih trilera.</p>
		</section>

		<div class="content-wrapper">
			<section class="table-section" aria-labelledby="table-heading">
				<h2 id="table-heading">Popis Filmova</h2>

				<div class="table-filters" role="group" aria-label="Filteri za tablicu">
					<label for="filter-genre">Filtriraj po žanru:</label>
					<select id="filter-genre" aria-label="Odaberi žanr">
						<option value="">Svi žanrovi</option>
						<option value="drama">Drama</option>
						<option value="komedija">Komedija</option>
						<option value="akcija">Akcija</option>
						<option value="horor">Horor</option>
					</select>
				</div>

				<!--      SSSSSSSSSSSSSSSSSSSSSSssssss                                      -->
				<div class="table-filters" role="group" aria-label="Filteri za tablicu">


					<div class="filter-group">
						<label for="filter-year-from">Godina od:</label>
						<input type="number" id="filter-year-from" placeholder="Npr. 1980">
					</div>

					<div class="filter-group">
						<label for="filter-country">Država:</label>
						<input type="text" id="filter-country" placeholder="Npr. SAD">
					</div>

					<div class="filter-group">
						<label for="filter-rating">Minimalna ocjena (<span id="rating-value">0</span>):</label>
						<input type="range" id="filter-rating" min="0" max="10" step="0.1" value="0">
					</div>

					<button type="button" id="primijeni-filtere" class="submit-button">Primijeni filtere</button>
				</div>


				<!--      SSSSSSSSSSSSSSSSSSSSSSssssss                                      -->



				<div>
					<table role="table" aria-label="Tablica filmova s detaljima" id="filmovi-tablica">
						<caption>DINAMIČKI pregled filmova s osnovnim informacijama - ocjenama, trajanjem i zemljom podrijetla
						</caption>
						<thead>
							<tr>
								<th scope="col">Naslov</th>
								<th scope="col">Godina</th>
								<th scope="col">Žanr</th>
								<th scope="col">Trajanje (min)</th>
								<th scope="col">Država</th>
								<th scope="col">Ocjena</th>
							  <th scope="col">Dodaj u kosaricu</th>
							</tr>
						</thead>
						<tbody>
						</tbody>
					</table>


				</div>

				<div class="table-container">
					<table role="table" aria-label="Tablica filmova s detaljima">
						<caption>Pregled filmova s osnovnim informacijama - ocjenama, trajanjem i zemljom podrijetla</caption>
						<thead>
							<tr>
								<th scope="col">ID</th>
								<th scope="col">Naslov</th>
								<th scope="col">Godina</th>
								<th scope="col">Žanr</th>
								<th scope="col">Trajanje (min)</th>
								<th scope="col">Država</th>
								<th scope="col">Ocjena</th>
							</tr>
						</thead>
						<tbody>
							<tr>
								<td data-label="ID">2</td>
								<td data-label="Naslov">Bugs Bunny's Third Movie</td>
								<td data-label="Godina">1982</td>
								<td data-label="Žanr"><span class="genre-tag">Animacija</span></td>
								<td data-label="Trajanje">76</td>
								<td data-label="Država">SAD</td>
								<td data-label="Ocjena"><strong>7.7</strong></td>
							</tr>
							<tr>
								<td data-label="ID">3</td>
								<td data-label="Naslov">18 anni tra una settimana</td>
								<td data-label="Godina">1991</td>
								<td data-label="Žanr"><span class="genre-tag">Drama</span></td>
								<td data-label="Trajanje">98</td>
								<td data-label="Država">Italija</td>
								<td data-label="Ocjena"><strong>6.5</strong></td>
							</tr>
							<tr>
								<td data-label="ID">17</td>
								<td data-label="Naslov">Ride a Wild Pony</td>
								<td data-label="Godina">1976</td>
								<td data-label="Žanr"><span class="genre-tag">Romantični</span></td>
								<td data-label="Trajanje">91</td>
								<td data-label="Država">SAD</td>
								<td data-label="Ocjena"><strong>5.7</strong></td>
							</tr>
							<tr>
								<td data-label="ID">18</td>
								<td data-label="Naslov">Diner</td>
								<td data-label="Godina">1982</td>
								<td data-label="Žanr"><span class="genre-tag">Komedija</span></td>
								<td data-label="Trajanje">95</td>
								<td data-label="Država">SAD</td>
								<td data-label="Ocjena"><strong>7.0</strong></td>
							</tr>
							<tr>
								<td data-label="ID">20</td>
								<td data-label="Naslov">A che servono questi quattrini?</td>
								<td data-label="Godina">1942</td>
								<td data-label="Žanr"><span class="genre-tag">Komedija</span></td>
								<td data-label="Trajanje">85</td>
								<td data-label="Država">Italija</td>
								<td data-label="Ocjena"><strong>5.9</strong></td>
							</tr>
							<tr>
								<td data-label="ID">22</td>
								<td data-label="Naslov">A ciascuno il suo</td>
								<td data-label="Godina">1967</td>
								<td data-label="Žanr"><span class="genre-tag">Drama</span></td>
								<td data-label="Trajanje">93</td>
								<td data-label="Država">Italija</td>
								<td data-label="Ocjena"><strong>7.6</strong></td>
							</tr>
							<tr>
								<td data-label="ID">23</td>
								<td data-label="Naslov">Dead-Bang</td>
								<td data-label="Godina">1989</td>
								<td data-label="Žanr"><span class="genre-tag">Krimić</span></td>
								<td data-label="Trajanje">109</td>
								<td data-label="Država">SAD</td>
								<td data-label="Ocjena"><strong>6.0</strong></td>
							</tr>
							<tr>
								<td data-label="ID">24</td>
								<td data-label="Naslov">A... come assassino</td>
								<td data-label="Godina">1966</td>
								<td data-label="Žanr"><span class="genre-tag">Triler</span></td>
								<td data-label="Trajanje">80</td>
								<td data-label="Država">Italija</td>
								<td data-label="Ocjena"><strong>5.2</strong></td>
							</tr>
							<tr>
								<td data-label="ID">26</td>
								<td data-label="Naslov">At Close Range</td>
								<td data-label="Godina">1986</td>
								<td data-label="Žanr"><span class="genre-tag">Drama</span></td>
								<td data-label="Trajanje">115</td>
								<td data-label="Država">SAD</td>
								<td data-label="Ocjena"><strong>7.5</strong></td>
							</tr>
							<tr>
								<td data-label="ID">30</td>
								<td data-label="Naslov">A Ghentar si muore facile</td>
								<td data-label="Godina">1968</td>
								<td data-label="Žanr"><span class="genre-tag">Avantura</span></td>
								<td data-label="Trajanje">101</td>
								<td data-label="Država">Italija</td>
								<td data-label="Ocjena"><strong>4.8</strong></td>
							</tr>
							<tr>
								<td data-label="ID">32</td>
								<td data-label="Naslov">Sleeping with the Enemy</td>
								<td data-label="Godina">1990</td>
								<td data-label="Žanr"><span class="genre-tag">Drama</span></td>
								<td data-label="Trajanje">96</td>
								<td data-label="Država">SAD</td>
								<td data-label="Ocjena"><strong>5.0</strong></td>
							</tr>
							<tr>
								<td data-label="ID">34</td>
								<td data-label="Naslov">In Bed With Madonna</td>
								<td data-label="Godina">1990</td>
								<td data-label="Žanr"><span class="genre-tag">Dokumentarni</span></td>
								<td data-label="Trajanje">111</td>
								<td data-label="Država">SAD</td>
								<td data-label="Ocjena"><strong>5.3</strong></td>
							</tr>
							<tr>
								<td data-label="ID">36</td>
								<td data-label="Naslov">Bowery at Midnight</td>
								<td data-label="Godina">1942</td>
								<td data-label="Žanr"><span class="genre-tag">Horor</span></td>
								<td data-label="Trajanje">62</td>
								<td data-label="Država">SAD</td>
								<td data-label="Ocjena"><strong>5.1</strong></td>
							</tr>
							<tr>
								<td data-label="ID">37</td>
								<td data-label="Naslov">A mezzanotte va la ronda del piacere</td>
								<td data-label="Godina">1975</td>
								<td data-label="Žanr"><span class="genre-tag">Komedija</span></td>
								<td data-label="Trajanje">100</td>
								<td data-label="Država">Italija</td>
								<td data-label="Ocjena"><strong>5.8</strong></td>
							</tr>
							<tr>
								<td data-label="ID">38</td>
								<td data-label="Naslov">Mr. Majestyk</td>
								<td data-label="Godina">1974</td>
								<td data-label="Žanr"><span class="genre-tag">Akcija</span></td>
								<td data-label="Trajanje">105</td>
								<td data-label="Država">SAD</td>
								<td data-label="Ocjena"><strong>6.2</strong></td>
							</tr>
							<tr>
								<td data-label="ID">45</td>
								<td data-label="Naslov">Warning Sign</td>
								<td data-label="Godina">1985</td>
								<td data-label="Žanr"><span class="genre-tag">Akcija</span></td>
								<td data-label="Trajanje">99</td>
								<td data-label="Država">SAD</td>
								<td data-label="Ocjena"><strong>4.8</strong></td>
							</tr>
							<tr>
								<td data-label="ID">47</td>
								<td data-label="Naslov">About Last Night</td>
								<td data-label="Godina">1986</td>
								<td data-label="Žanr"><span class="genre-tag">Komedija</span></td>
								<td data-label="Trajanje">113</td>
								<td data-label="Država">SAD</td>
								<td data-label="Ocjena"><strong>5.9</strong></td>
							</tr>
							<tr>
								<td data-label="ID">49</td>
								<td data-label="Naslov">Fail-Safe</td>
								<td data-label="Godina">1964</td>
								<td data-label="Žanr"><span class="genre-tag">Drama</span></td>
								<td data-label="Trajanje">110</td>
								<td data-label="Država">SAD</td>
								<td data-label="Ocjena"><strong>8.2</strong></td>
							</tr>
							<tr>
								<td data-label="ID">51</td>
								<td data-label="Naslov">Some Like It Hot</td>
								<td data-label="Godina">1959</td>
								<td data-label="Žanr"><span class="genre-tag">Komedija</span></td>
								<td data-label="Trajanje">120</td>
								<td data-label="Država">SAD</td>
								<td data-label="Ocjena"><strong>9.1</strong></td>
							</tr>
						</tbody>
					</table>
				</div>
			</section>

			<aside  class="movie-posters" role="complementary" aria-labelledby="posters-heading">
				<div id="kosarica">
					
					<h2>Moja kosarica</h2>
						<ul id="lista-kosarice">
							<!-- Dinamicki popunjeno -->
						</ul>
						<button id="potvrdi-kosaricu" onclick="potvrdiOdabire()">Potvrdi odabir</button>
				</div>	

				<h3 id="posters-heading">Izdvojeni Filmovi</h3>

				<figure class="poster-figure">
					<picture>
						<!-- Desktop verzija (velika slika) -->
						<source media="(min-width: 1024px)"
							srcset="https://images.unsplash.com/photo-1536440136628-849c177e76a1?w=400&h=600&fit=crop" width="400"
							height="600">
						<!-- Tablet verzija (srednja slika) -->
						<source media="(min-width: 768px)"
							srcset="https://images.unsplash.com/photo-1574267432644-f610c622e08f?w=350&h=500&fit=crop" width="350"
							height="500">
						<!-- Mobile verzija (mala slika) -->
						<a href="https://www.youtube.com/watch?v=67rXrioVVmM">


							<img
								src="https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcTdOMqXFq6EsAuUkpdIWpFf5Pgmhdgy8h8MG8HxOIJP4Dj9Yz-BeCWdh_n5sC_UbRvVYWWUEeFgiB-sAe5eZ5nP-fuJU_Gf5IAZykwBgRU&s=10"
								alt="Zekoslav mrkva" loading="lazy" width="300" height="400" class="poster-image">

						</a>
					</picture>
					<figcaption>Zekoslav mrkva</figcaption>
				</figure>

				<figure class="poster-figure">
					<picture>
						<source media="(min-width: 1024px)"
							srcset="https://static.wikia.nocookie.net/dubs/images/6/64/Potraga_za_nemom.jpg/revision/latest?cb=20170119073729&path-prefix=hr"
							width="400" height="600">
						<source media="(min-width: 768px)"
							srcset="https://static.wikia.nocookie.net/dubs/images/6/64/Potraga_za_nemom.jpg/revision/latest?cb=20170119073729&path-prefix=hr"
							width="350" height="500">

						<a href="https://www.youtube.com/watch?v=SPHfeNgogVs">

							<img src="https://resizing.flixster.com/-XZAfHZM39UwaGJIFWKAE8fS0ak=/v3/t/assets/p31890_p_v10_bb.jpg"
								alt="Potraga za Nemom" loading="lazy" width="300" height="400" class="poster-image">
						</a>
					</picture>
					<figcaption>Potraga za Nemom</figcaption>
				</figure>

				<div class="cta-box">
					<h4>Želite vidjeti više?</h4>
					<p>Posjetite našu stranicu s grafikonima za detaljnu analizu filmova po žanrovima.</p>
					<a href="grafikon.html" class="cta-button" aria-label="Pregledaj grafikone filmova">Pogledaj Grafikone</a>
				</div>
			</aside>
		</div>

		<!-- Dodatna sekcija s informacijama -->
		<section class="info-section" aria-labelledby="info-heading">
			<h2 id="info-heading">Zašto Filmovita?</h2>
			<div class="info-grid">
				<article class="info-card">
					<h3>🎬 Raznolika Kolekcija</h3>
					<p>Od klasičnih filmova do modernih hitova, naša baza sadrži filmove svih žanrova i epoha.</p>
				</article>
				<article class="info-card">
					<h3>⭐ Provjerene Ocjene</h3>
					<p>Sve ocjene filmova su temeljene na provjerenim izvorima i recenzijama publike.</p>
				</article>
				<article class="info-card">
					<h3>📊 Detaljne Statistike</h3>
					<p>Pristupite grafikonima i analizama koje vam pomažu otkriti najbolje filmove.</p>
				</article>
			</div>
		</section>

		<!-- Kontakt sekcija -->
		<section id="contact" class="contact-section" aria-labelledby="contact-heading">
			<h2 id="contact-heading">Kontaktirajte Nas</h2>
			<form class="contact-form" aria-label="Kontakt forma">
				<div class="form-group">
					<label for="name">Ime i prezime:</label>
					<input type="text" id="name" name="name" required aria-required="true">
				</div>
				<div class="form-group">
					<label for="email">E-mail:</label>
					<input type="email" id="email" name="email" required aria-required="true">
				</div>
				<div class="form-group">
					<label for="message">Poruka:</label>
					<textarea id="message" name="message" rows="5" required aria-required="true"></textarea>
				</div>
				<button type="submit" class="submit-button">Pošalji Poruku</button>
			</form>
		</section>
	</main>

	<footer role="contentinfo">
		<div class="footer-content">
			<p>&copy; 2026 Filmovita - Web programiranje. Sva prava pridržana.</p>
			<nav aria-label="Footer navigacija">
				<ul class="footer-links">
					<li><a href="#" aria-label="Politika privatnosti">Privatnost</a></li>
					<li><a href="#" aria-label="Uvjeti korištenja">Uvjeti</a></li>
					<li><a href="#contact" aria-label="Kontakt stranica">Kontakt</a></li>
				</ul>
			</nav>
		</div>
	</footer>

	<script src="./script.js"></script>

</body>

</html>