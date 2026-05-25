let sviFilmovi = [];

fetch('movies.csv')
  .then(res => res.text())
  .then(csv => {
    const rezultat = Papa.parse(csv, {
      header: true,
      skipEmptyLines: true
    });

    sviFilmovi = rezultat.data.map(film => ({
      title: film.Naslov,
      year: Number(film.Godina),
      genre: film.Zanr,
      duration: Number(film.Trajanje_min),
      country: film.Zemlja_porijekla?.split(',').map(c => c.trim()) || [],
      total_votes: Number(film.Ocjena) // Ovdje je spremljena ocjena
    }));

    // Inicijalizacija prikaza klizača za ocjenu odmah nakon učitavanja
    const rangeInput = document.getElementById('filter-rating');
    const ratingDisplay = document.getElementById('rating-value');
    if (rangeInput && ratingDisplay) {
      rangeInput.addEventListener('input', () => {
        ratingDisplay.textContent = rangeInput.value;
      });
    }

    const prvih20 = sviFilmovi.slice(0, 150);
    prikaziTablicu(prvih20);

    // Postavljanje listenera na gumb za filtriranje
    document.getElementById('primijeni-filtere').addEventListener('click', filtriraj);
  })
  .catch(err => {
    console.error('Greška pri dohvaćanju CSV-a:', err);
  });

function prikaziTablicu(filmovi) {
  const tbody = document.querySelector('#filmovi-tablica tbody');
  tbody.innerHTML = '';

  for (const film of filmovi) {
    const row = document.createElement('tr');
    row.innerHTML = `
      <td>${film.title}</td>
      <td>${film.year}</td>
      <td>${film.genre}</td>
      <td>${film.duration}</td>
      <td>${film.country.join(', ')}</td>
      <td>${film.total_votes}</td>
      <td><button onclick="dodajUKosaricu(JSON.parse(this.dataset.film))" data-film='${JSON.stringify(film)}'>Dodaj u kosaricu</button></td>
    `;
    tbody.appendChild(row);
  }
}

function filtriraj() {
  const zanr = document.getElementById('filter-genre').value.trim().toLowerCase();
  const godinaOd = parseInt(document.getElementById('filter-year-from').value);
  const drzava = document.getElementById('filter-country').value.trim().toLowerCase();
  const ocjena = parseFloat(document.getElementById('filter-rating').value);

  const filtriraniFilmovi = sviFilmovi.filter(film => {
    const zanrMatch = !zanr || film.genre.toLowerCase().includes(zanr);
    const godinaOdMatch = !godinaOd || film.year >= godinaOd;
    const drzavaMatch = !drzava || film.country.some(c => c.toLowerCase().includes(drzava));
    const ocjenaMatch = !ocjena || film.total_votes >= ocjena; // Popravljeno na total_votes

    return zanrMatch && godinaOdMatch && drzavaMatch && ocjenaMatch;
  });

  prikaziFiltriraneFilmove(filtriraniFilmovi);
}

function prikaziFiltriraneFilmove(filmovi) {
  const tbody = document.querySelector('#filmovi-tablica tbody');
  tbody.innerHTML = '';

  if (filmovi.length === 0) {
    tbody.innerHTML = '<tr><td colspan="7">Nema filmova za odabrane filtre.</td></tr>';
    return;
  }

  for (const film of filmovi) {
    const row = document.createElement('tr');
    row.innerHTML = `
      <td>${film.title}</td>
      <td>${film.year}</td>
      <td>${film.genre}</td>
      <td>${film.duration}</td>
      <td>${film.country.join(', ')}</td>
      <td>${film.total_votes}</td>
      <td><button onclick="dodajUKosaricu(JSON.parse(this.dataset.film))" data-film='${JSON.stringify(film)}'>Dodaj u kosaricu</button></td>
    `;
    tbody.appendChild(row);
  }
}


let kosarica = [];
function dodajUKosaricu(film) {
  const filmPostoji = kosarica.some(f => f.title === film.title);
  
  if (!filmPostoji) {
    kosarica.push(film);
    osvjeziKosaricu();
    alert(`"${film.title}" je dodan u košaricu!`);
  } else {
    alert("Film je već u košarici!");
  }
}
function osvjeziKosaricu() {
  const lista = document.getElementById('lista-kosarice');
  lista.innerHTML = '';
  kosarica.forEach((film, index) => {
    const li = document.createElement('li');
    li.textContent = film.title;
    const ukloniBtn = document.createElement('button');
    ukloniBtn.textContent = 'Ukloni';
    ukloniBtn.addEventListener('click', () => {
      ukloniIzKosarice(index);
    });
    li.appendChild(ukloniBtn);
    lista.appendChild(li);
  });
}
function ukloniIzKosarice(index) {
  kosarica.splice(index, 1);
  osvjeziKosaricu();
}


// Potvrda kosarice
document.getElementById('potvrdi-kosaricu').addEventListener('click', () => {
  if (kosarica.length === 0) {
    alert("Kosarica je prazna!");
  } else {
    alert(`Uspješno ste odabrali ${kosarica.length} filmova za gledanje!`);
    kosarica = [];
    osvjeziKosaricu();
  }
});



// ovo je za lv4 ... funkcija koja sprema sve filmove iz kosarice u bazu podataka
function potvrdiOdabire() {
    // 1. Provjera je li košarica prazna
    if (kosarica.length === 0) {
        alert("Vaša košarica je prazna! Dodajte filmove prije potvrde.");
        return;
    }

    // 2. Slanje podataka prema PHP-u pomoću Fetch API-ja
    fetch('api_spremi_kosaricu.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({ filmovi: kosarica }) // Pretvaramo JS niz u JSON tekst
    })
    .then(response => response.json()) // Očekujemo JSON odgovor od PHP-a
    .then(data => {
        if (data.success) {
            alert(data.message); // Poruka o uspjehu iz PHP-a
            kosarica = [];       // Praznimo lokalnu košaricu nakon što je spremljena u bazu
            osvjeziKosaricu();   // Osvježavamo prikaz košarice na ekranu
        } else {
            alert("Greška: " + data.message); // Prikazujemo grešku ako korisnik npr. nije prijavljen
        }
    })
    .catch(error => {
        console.error('Greška prilikom slanja:', error);
        alert("Došlo je do pogreške u komunikaciji sa serverom.");
    });
}