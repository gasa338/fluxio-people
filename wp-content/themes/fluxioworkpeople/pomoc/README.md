# Modul POMOĆ / BAZA ZNANJA

Uputstva za korišćenje aplikacije. Pored važnih akcija stoji dugme **„Kako?“** koje otvara uputstvo u **iskačućem prozoru**. Sva uputstva su i na stranici **/pomoc/**, sa pretragom i temama.

## Za administratora

- **Baza znanja → Sva uputstva**: uputstva se uređuju kao stranice, u Gutenbergu. Imaju naslov, kratak opis (Izvod), temu i redosled (Atributi → Redosled).
- **Baza znanja → Teme**: Prvi koraci, Za radnike, Za lokale, Smene, dogovor i ocene, Plaćanje i paketi, Nalog i obaveštenja.
- **Baza znanja → Kako se povezuje**:
  - spisak uputstava povezanih iz aplikacije i njihovo stanje;
  - dugme „Vrati početna uputstva koja nedostaju“.
- **Adresa (slug) uputstva je veza iz aplikacije.** Adresu povezanog uputstva ne menjaj, inače dugme „Kako?“ nestaje. Ako se uputstvo obriše ili prebaci u nacrt, dugme se ne prikazuje.

Pri prvom učitavanju modul sam pravi **16 početnih uputstava**, teme i stranicu /pomoc/. Posle toga ih menjaš ti; modul ih više ne dira.

## Gde je dugme „Kako?“

| Ključ | Gde |
|---|---|
| `registracija-i-nalog` | registracija |
| `pretraga-i-filteri` | panel filtera (poslovi, radnici, lokali) |
| `profil-radnika` / `profil-lokala` | Moj profil |
| `moj-raspored` | Moj raspored |
| `prijava-na-oglas` | oglas, forma za prijavu |
| `cv-i-pdf` | Moj CV |
| `obavestenja-o-poslovima` | Obaveštenja o poslovima (uključuje praćenje lokala) |
| `objava-oglasa` | Objavi / izmeni oglas |
| `upravljanje-prijavama` | Prijave za smenu, Moji oglasi |
| `dogovor-u-cetu` | čet, traka dogovora |
| `otkazivanje-smene` | kartica smene (Otkaži potvrđenu smenu, Odustani od dogovora), Prijave i pozivi |
| `ocenjivanje`, `penali-i-pouzdanost` | Ocene i pouzdanost |
| `pretplata-i-placanje` | Pretplata |
| `obavestenja-i-imejlovi` | Podešavanja naloga |

Link „Pomoć i uputstva“ je i u podnožju sajta i u meniju kontrolne table.

## Za programera

```php
<?php echo smena_pomoc_link( 'otkazivanje-smene' ); ?>                         // "Kako?"
<?php echo smena_pomoc_link( 'objava-oglasa', 'Kako se objavljuje oglas?' ); ?> // sopstveni tekst
```

Novo uputstvo: napravi ga u Baza znanja sa željenom adresom i stavi `smena_pomoc_link( 'adresa' )` pored akcije. Ako treba da bude i među početnim uputstvima, dodaj ga u `inc/sadrzaj.php`.

| Fajl | Namena |
|---|---|
| `inc/cpt.php` | tip sadržaja `uputstvo` (`/uputstvo/{adresa}/`), teme `uputstvo_tema`, kolona „Ključ“ |
| `inc/sadrzaj.php` | početna uputstva i teme (`smena_pomoc_upisi_pocetna`, opcija `smena_pomoc_v1`) |
| `inc/prikaz.php` | `smena_pomoc_link()`, iskačući prozor (`wp_footer`), REST `GET /wp-json/smena/v1/pomoc/{ključ}`, stranica /pomoc/, linkovi u podnožju i kontrolnoj tabli, admin stranica |
| `views/pocetna.php`, `views/uputstvo.php` | stranice baze znanja |
| `templates/single-uputstvo.html` | šablon blok teme za jedno uputstvo |

JS: `assets/js/smena.js`, odeljak 9 (fetch, keš, rezerva: stranica uputstva). CSS: `src/izgled.css`, odeljak „Baza znanja“.
