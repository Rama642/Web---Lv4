<?php
$host = 'localhost';
$db   = 'videoteka'; // Ime baze koju smo kreirali u phpMyAdminu
$user = 'root';      // Zadano korisničko ime u XAMPP-u
$pass = '';          // Zadana lozinka u XAMPP-u je prazna

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    // Postavljanje PDO-a da baca iznimke u slučaju greške
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // Postavljanje zadane strukture za dohvat podataka (asocijativni niz)
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Greška u povezivanju s bazom: " . $e->getMessage());
}
?>