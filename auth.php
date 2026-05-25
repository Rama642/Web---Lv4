<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start(); // Pokreće sesiju ako već nije pokrenuta [cite: 40, 114]
}

// Funkcija koja provjerava je li korisnik prijavljen
function provjeriPrijavu() {
    if (!isset($_SESSION['korisnik_id'])) {
        header("Location: index.php?error=Molimo prijavite se.");
        exit();
    }
}

// Funkcija koja provjerava je li prijavljeni korisnik administrator
function provjeriAdmina() {
    provjeriPrijavu();
    if ($_SESSION['korisnik_uloga'] !== 'admin') {
        header("Location: index.php?error=Nemate pravo pristupa ovoj stranici.");
        exit();
    }
}
?>