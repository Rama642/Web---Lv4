<?php
// Postavljamo zaglavlje tako da preglednik zna da vraćamo JSON odgovor
header('Content-Type: application/json');

require_once '../db.php';
require_once '../auth.php';

// 1. Provjera je li korisnik uopće prijavljen preko sesije
if (!isset($_SESSION['korisnik_id'])) {
    echo json_encode(['success' => false, 'message' => 'Niste prijavljeni! Molimo prijavite se kako biste spremili košaricu.']);
    exit();
}

$id_korisnika = $_SESSION['korisnik_id'];

// 2. Dohvaćanje "raw" JSON podataka poslanih iz script.js
$json_podaci = file_get_contents('php://input');
$podaci = json_decode($json_podaci, true);

if (!isset($podaci['filmovi']) || empty($podaci['filmovi'])) {
    echo json_encode(['success' => false, 'message' => 'Nisu primljeni podaci o filmovima.']);
    exit();
}

try {
    // Pokrećemo transakciju - ako jedan unos padne, poništavaju se svi (sigurnost podataka)
    $pdo->beginTransaction(); 

    foreach ($podaci['filmovi'] as $film) {
        // Izvlačimo atribute točno onako kako su definirani u tvom script.js mapiranju
        $naslov = trim($film['title']);
        $godina = isset($film['year']) ? intval($film['year']) : 2000;
        $zanr = isset($film['genre']) ? trim($film['genre']) : 'Nepoznato';
        $trajanje = isset($film['duration']) ? intval($film['duration']) : 120;
        $ocjena = isset($film['total_votes']) ? floatval($film['total_votes']) : 5.0; // total_votes je tvoja ocjena u script.js
        
        // Polje 'country' je u JS-u niz (array), pa ga spajamo u tekst odvojen zarezom za bazu
        $zemlja = 'Nepoznato';
        if (isset($film['country'])) {
            $zemlja = is_array($film['country']) ? implode(', ', $film['country']) : trim($film['country']);
        }

        /* * PROBLEM: Filmovi u košarici dolaze iz CSV datoteke i možda još ne postoje u tvojoj bazi u tablici `filmovi`.
         * RJEŠENJE: Provjeravamo postoji li film po naslovu. Ako ne postoji, automatski ga dodajemo u tablicu `filmovi` 
         * kako bismo dobili njegov ID i uspješno povezali tablicu `zeljeni_filmovi`.
         */
        $stmt_provjera_filma = $pdo->prepare("SELECT id FROM filmovi WHERE naslov = ?");
        $stmt_provjera_filma->execute([$naslov]);
        $postojeci_film = $stmt_provjera_filma->fetch();

        if ($postojeci_film) {
            $id_filma = $postojeci_film['id'];
        } else {
            // Ako ga nema u bazi, unesi ga iz CSV podataka
            $stmt_unesi_film = $pdo->prepare("INSERT INTO filmovi (naslov, zanr, godina, zemlja, trajanje, prosjecna_ocjena) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt_unesi_film->execute([$naslov, $zanr, $godina, $zemlja, $trajanje, $ocjena]);
            $id_filma = $pdo->lastInsertId(); // Uzimamo ID koji mu je baza upravo dodijelila
        }

        // 3. Provjeri je li korisnik već ranije dodao taj isti film u svoju videoteku (da izbjegnemo duplikate)
        $stmt_provjera_veze = $pdo->prepare("SELECT * FROM zeljeni_filmovi WHERE id_korisnika = ? AND id_filma = ?");
        $stmt_provjera_veze->execute([$id_korisnika, $id_filma]);

        if (!$stmt_provjera_veze->fetch()) {
            // Ako film već nije spremljen za tog korisnika, unesi ga u zeljeni_filmovi
            $stmt_dodaj_zelju = $pdo->prepare("INSERT INTO zeljeni_filmovi (id_korisnika, id_filma) VALUES (?, ?)");
            $stmt_dodaj_zelju->execute([$id_korisnika, $id_filma]);
        }
    }

    // Ako je sve prošlo u redu, potvrđujemo transakciju
    $pdo->commit();

    // Vraćamo pozitivan odgovor JavaScriptu
    echo json_encode(['success' => true, 'message' => 'Vaš odabir filmova je uspješno trajno spremljen u bazu podataka!']);

} catch (Exception $e) {
    // U slučaju bilo kakve greške (npr. problem s bazom), poništi sve unose iz ove petlje
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => 'Pogreška na serveru: ' . $e->getMessage()]);
}