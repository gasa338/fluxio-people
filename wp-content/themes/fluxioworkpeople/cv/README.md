# Modul CV – biografija radnika

Sve je u folderu `cv/`. Modul se učitava iz `functions.php` jednim redom (`require_once SMENA_DIR . '/cv/cv.php'`).

| Fajl | Šta radi |
|---|---|
| `cv.php` | učitava delove, poruku „CV je sačuvan", JS |
| **`polja.php`** | **struktura polja – jedino mesto gde se polja dodaju, menjaju i brišu** + podrazumevane liste |
| `inc/baza.php` | tabela `wp_smena_cv`, čitanje (`smena_cv_podaci`), čišćenje (`smena_cv_ocisti`), čuvanje (`smena_cv_sacuvaj`), popunjenost |
| `inc/forma.php` | crta formu iz strukture, obrađuje slanje (`admin-post.php?action=smena_cv`) |
| `inc/prikaz.php` | kratak pregled za profil (`smena_cv_sazetak`), prikazne vrednosti, period „mart 2021 – danas" |
| `inc/admin.php` | admin **Smena → CV liste** (stručne veštine, meke veštine, sertifikati) |
| `views/forma.php` | ekran **Moj CV** (`/cv/`, shortcode `[smena_cv]`) – forma u koracima, samo za radnika |
| `views/preuzmi.php` | poslednji korak: izbor šablona, plaćanje, preuzimanje PDF-a |
| `inc/pdf.php` | paket „CV u PDF-u" (99 RSD), pristup, model za šablon, pravljenje PDF-a, preuzimanje |
| `sabloni/*.php` | HTML šabloni za PDF: klasični, moderni, minimalni, topli |
| `assets/sabloni/*.png` | sličice šablona za izbor |
| `vendor/`, `composer.json` | biblioteka Dompdf (pravi PDF iz HTML-a) |
| `views/sazetak.php` | kartica „CV" na javnom profilu radnika + dugme „Pogledaj ceo CV" |
| `views/pregled.php` | ceo CV (sadržaj iskačućeg prozora) |
| `assets/cv.js` | dodaj/ukloni red (radno mesto, škola, jezik), otvaranje prozora |

## 1. Kako upravljaš poljima

Otvori `cv/polja.php`, funkciju `smena_cv_struktura()`. Svaka sekcija ima `naslov`, `opis` (opciono) i `polja`.

```php
'drzavljanstvo' => array( 'label' => 'Državljanstvo', 'tip' => 'text', 'sirina' => 'pola' ),
```

| Ključ | Značenje |
|---|---|
| `label` | naziv polja |
| `tip` | `text`, `textarea`, `email`, `tel`, `url`, `date`, `month`, `number`, `select`, `checkboxes`, `ponavljanje` |
| `obavezno` | ulazi u procenat popunjenosti (sekcija je kompletna kad su sva obavezna polja popunjena) |
| `profil` | **veza sa profilom**: `naslov` (ime) ili meta ključ profila (`grad`, `telefon`, `email`, `iskustvo`). Čita se iz profila i čuva nazad u profil |
| `privatno` | vide ga samo sam radnik, administrator i poslodavci sa pretplatom |
| `opcije` | niz `kljuc => naziv` ili `'lista:strucne'` (lista iz admina) |
| `ostalo` | uz `checkboxes`: dodatno polje „Ostalo" za slobodan unos |
| `max` | najviše znakova (text/textarea) ili redova (ponavljanje) |
| `pomoc`, `placeholder` | pomoćni tekst i primer |
| `polja` | podpolja za `ponavljanje` (ista pravila) |
| `sirina` | `pola` = pola širine na desktopu |

- **Novo polje** = nov red u strukturi. Baza se ne menja (tabela je ključ/vrednost).
- **Brisanje polja** = brisanje reda. Stari podaci ostaju u tabeli, ali se ne prikazuju.
- **Promena redosleda** = premesti red.
- Iz dodatka/teme bez menjanja fajla: filter `smena_cv_struktura`.
- Liste (stručne, meke, sertifikati) menja administrator u **Smena → CV liste**, jedna stavka po redu. Nova lista: dodaj je u `smena_cv_liste_podrazumevano()` i u `smena_cv_liste_nazivi()` (`inc/admin.php`), pa u strukturi koristi `'opcije' => 'lista:ime'`.

## 1a. Forma u koracima

- **Svaka sekcija iz `polja.php` je jedan korak** (redosled = redosled u strukturi). Poslednji korak je uvek „Preuzmi PDF".
- `'korak' => 'Kratko'` u sekciji = naziv u traci koraka (inače naslov bez broja).
- Svaki prelazak (Dalje, Nazad, klik na korak u traci) **šalje formu i čuva ceo CV** – ništa se ne gubi ako radnik zatvori stranicu. Trenutni korak je u adresi: `/cv/?korak=rad`.
- „Dalje" ne pušta dalje dok obavezna polja (*) trenutnog koraka nisu popunjena (prazan red se ne proverava). Nazad i klik na korak rade uvek.
- U traci: ✓ = sekcija popunjena (`smena_cv_sekcija_gotova`).

## 2. Veza sa profilom radnika

Polja sa `profil` imaju **jedan izvor podatka – profil**: ime, grad, telefon, imejl i godine iskustva. Izmena u CV-u menja profil, izmena profila se odmah vidi u CV-u. Obavezno polje sa profila se ne briše ako u CV-u ostane prazno.
Sva ostala polja pripadaju samo CV-u i čuvaju se u tabeli `wp_smena_cv`.

## 3. Tabela `wp_smena_cv`

| Kolona | Opis |
|---|---|
| `id` | primarni ključ |
| `radnik_id` | ID profila radnika |
| `kljuc` | ključ polja (npr. `iskustva`, `strucne_ostalo`) |
| `vrednost` | tekst; nizovi (izbori, ponavljanja) kao JSON |
| `azurirano` | vreme izmene |

`UNIQUE (radnik_id, kljuc)`. Pravi se pri nadogradnji baze (`SMENA_DB_VERZIJA` 5). Brisanje radnika briše i njegov CV.

## 4. Čišćenje unosa (`smena_cv_ocisti`)

- Tekst bez HTML-a, ograničena dužina. Imejl mora biti ispravan, link samo `http(s)`, telefon samo cifre i `+ ( ) / -`.
- Datum rođenja ne može u budućnosti ni pre 1940. Mesec u obliku `GGGG-MM`. Broj 0–60.
- `select` i `checkboxes` primaju samo ponuđene vrednosti.
- Prazni redovi ponavljanja se izbacuju. Radno iskustvo se sortira od najnovijeg (prazno „do" = i sada radi tamo).

## 5. Prikaz

- **Profil radnika** (`single-radnik.php`): kartica „CV" sa sažetkom, trenutnim/poslednjim radnim mestom, brojem radnih mesta, obrazovanjem, jezicima i sertifikatima. „Pogledaj ceo CV" otvara iskačući prozor (na mobilnom kao list odozdo). Link `…/radnik/ime/#cv` otvara prozor odmah.
- Privatna polja se ne prikazuju bez pristupa (`smena_vidi_kontakt_radnika`).
- Radnik bez CV-a na svom profilu vidi poziv „Napravi CV →", a drugi ne vide ništa.
- **Profil (forma)** ima karticu „04 / CV" sa procentom popunjenosti.

## 5a. Profil radnika (2026-12)

Javni profil (`single-radnik.php`) prikazuje CV direktno: Pregled (sažetak), Radno iskustvo i Obrazovanje kao vremensku liniju, Veštine i Sertifikate. Podaci se uzimaju iz `smena_cv_pdf_model()`; koriste se samo javna polja. Kartica `views/sazetak.php` se više ne koristi na profilu i ostaje za druge ekrane.

## 6. Funkcije

| Funkcija | Opis |
|---|---|
| `smena_cv_struktura()` | sve sekcije i polja |
| `smena_cv_podaci( $radnik_id )` | svi podaci (uključujući polja sa profila) |
| `smena_cv_sacuvaj( $radnik_id, $ulaz )` | očisti i sačuvaj; akcija `smena_cv_sacuvan` |
| `smena_cv_popunjenost( $radnik_id )` | procenat kompletnih sekcija |
| `smena_cv_ima( $radnik_id )` | da li postoji nešto za prikaz |
| `smena_cv_sazetak( $radnik_id )` | redovi za kratak pregled |
| `smena_cv_liste()`, `smena_cv_opcije( $polje )` | liste za izbor |

## 7. PDF (plaćeno)

- Paket `cv-pdf` u WooCommerce-u: proizvod „CV u PDF-u – preuzimanje 30 dana", **99 RSD** (cenu menjaš na proizvodu – sajt prikazuje i naplaćuje tu cenu). Pravi se sam (`SMENA_WC_PROIZVODI_VERZIJA` 3).
- Posle uplate (pouzećem odmah, uplata na račun kad porudžbinu označiš „Završeno") radnik **30 dana** preuzima PDF koliko puta želi, u svim šablonima i posle izmena (meta `cv_pdf_do`). Otkazana/refundirana porudžbina oduzima dane.
- Tokom globalnog promo perioda za radnike preuzimanje je besplatno.
- Konstante u `inc/pdf.php`: `SMENA_CV_PDF_CENA` (bez WooCommerce-a), `SMENA_CV_PDF_DANA`, `SMENA_CV_PDF_LIMIT` (najviše preuzimanja na sat).
- Zaštita: nonce, samo radnik i samo svoj CV, Dompdf bez učitavanja sa interneta i bez PHP/JS, slike samo iz foldera modula i uploads.
- Preuzimanje i uplata se upisuju u istoriju naloga (`cv_pdf`).

### Novi šablon
1. Kopiraj npr. `sabloni/klasicni.php` u `sabloni/moj.php` i promeni izgled. Šablon dobija `$m` (vidi `smena_cv_pdf_model()`): `ime, zanimanje, grad, foto, kontakt[], licno[], sazetak, godine, iskustva[], skole[], strucne[], meke[], sertifikati[], jezici[], dodatno[], naslovi[]`.
2. Dodaj ga u `smena_cv_sabloni()` (`inc/pdf.php`) – naziv i opis.
3. Sličica (opciono): `assets/sabloni/moj.png` (A4 proporcija, npr. 397×561).
4. Dompdf ne podržava flex i grid – koristi tabele, float i `position`. Font: „DejaVu Sans" / „DejaVu Serif" (imaju sva naša slova).
5. Probni PDF sa primer podacima: `smena_cv_pdf_napravi( smena_cv_pdf_html( smena_cv_pdf_primer(), 'moj' ) )`.

Polja dodata kasnije u `polja.php` se u PDF-u pojavljuju sama (u `$m['dodatno']`).

### Ažuriranje biblioteke
U folderu `cv/`: `composer update dompdf/dompdf`.
