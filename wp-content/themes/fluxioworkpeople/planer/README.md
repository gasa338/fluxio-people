# Modul PLANER – raspored, kalendari, podsetnici, privatne smene

Sve što se tiče rasporeda je u ovom folderu. Modul je pripremljen da se kasnije poveže sa posebnim alatom (planerom), jer sve ide kroz funkcije i REST API.

```
planer/
├── planer.php                  podešavanja (SMENA_PODSETNIK_SAT…), učitavanje, JS
├── inc/
│   ├── raspored.php            dogovorene smene, mesečna evidencija, zarada
│   ├── kalendar.php            podaci za kalendar radnika i lokala
│   ├── privatne-smene.php      privatne smene (plaćeni „Privatni raspored"), tabela wp_smena_privatne_smene
│   ├── preklapanje.php         zabrana prihvatanja smene koja se preklapa
│   ├── podsetnici.php          imejl veče pred smenu + traka „Danas/Sutra radiš…"
│   └── rest.php                REST API za iskačući prozor
├── views/raspored.php          ekran „Moj raspored" (radnik)
├── views/partials/kalendar-lokal.php   kalendar smena za lokal (Moje smene)
├── assets/planer.js            kalendar + iskačući prozori
└── README.md
```

## 1. Moj raspored (radnik)

- **Kalendar narednih 30 dana** u nedeljama (pon–ned). Prošli dani i dani posle perioda su posivljeni.
- **Oznake u ćeliji:** slobodan (zelena pozadina + vreme), smena dogovorena na Smeni (tamna oznaka: vreme + lokal), privatna smena (svetla oznaka).
- **Klik na dan otvara iskačući prozor** (na mobilnom odozdo, na desktopu na sredini). Nema više skrolovanja kroz listu dana. U prozoru su:
  - dogovorene smene tog dana (lokal, smena, vreme, cena, čet, oglas);
  - **dostupnost**: „Slobodan sam" + od–do (prazno = uobičajeno vreme) + **„Isto za sve subote do kraja perioda"**;
  - **privatne smene** tog dana (dodavanje i brisanje) – uz paket Privatni raspored.
- **Uobičajeno vreme** se podešava dugmetom iznad kalendara.
- Izmene se čuvaju odmah (REST), kalendar se sam osveži.
- **Link na dan:** `/raspored/#dan-2026-12-15` otvara taj dan.
- Ispod kalendara su **Moja evidencija** (po mesecu, zbir smena, sati i zarade), **Dogovorene smene** i ponuda **Privatni raspored**.

## 2. Zaštita od preklapanja

Smena se **ne može prihvatiti** ako se vremenski preklapa sa:
- drugom potvrđenom smenom sa Smene;
- privatnom smenom iz rasporeda radnika.

Pravila:
- Važi i za smene preko ponoći (21–03 h i sutradan 02–06 h se preklapaju).
- Proverava se kada radnik klikne „Prihvatam" i kada lokal potvrđuje, u četu i u Mojim smenama (filter `smena_provera_prihvatanja`).
- **Radnik vidi upozorenje unapred**, u četu: „⚠ Preklapa se sa tvojom smenom: …".
- **Lokal dobija samo** „Radnik je u to vreme već zauzet". Detalji privatnog rasporeda se ne otkrivaju.
- Pri upisu privatne smene koja se preklapa sa smenom sa Smene, radnik dobija upozorenje, ali upis je dozvoljen.

## 3. Podsetnik veče pred smenu

- **WP-Cron svakog sata**, posle **18 h** (`SMENA_PODSETNIK_SAT`), šalje podsetnike za sutrašnje smene:
  - **radniku:** imejl za svaku potvrđenu smenu (lokal, vreme, adresa, cena, link za čet) i za svaku privatnu smenu (ako ima paket);
  - **lokalu:** jedan imejl po oglasu, sa spiskom potvrđenih radnika.
- Svaki podsetnik se šalje **jednom** (meta `podsetnik_poslat` na prijavi i oglasu, kolona `podsetnik` kod privatnih) i upisuje se u istoriju.
- **U aplikaciji:** na vrhu svake strane je traka „🔔 Danas: … · Sutra: …" (radnik), odnosno „Sutra: Konobar – 2 radnika" (lokal).
- Na produkciji je potreban pravi cron (vidi `docs/WOOCOMMERCE-PODESAVANJE.md`, odeljak 9), da bi podsetnici stizali tačno.

## 4. Privatni raspored (plaćena opcija za radnika)

| Paket | Trajanje | Podrazumevana cena |
|---|---|---|
| `raspored-1` | 30 dana | 399 RSD |
| `raspored-3` | 90 dana | 1.197 RSD |
| `raspored-6` | 180 dana | 2.394 RSD |
| `raspored-12` | 365 dana | 4.788 RSD |

- **Cene:** podrazumevane cene su srazmerne (399 × meseci). **Stvarna cena je ona u WooCommerce proizvodu.** Kada je promeniš na proizvodu (npr. popust za godišnji paket), nova cena se odmah prikazuje u aplikaciji i ista se naplaćuje.
- **Šta paket daje:** upis smena van Smene (do 200 unapred), podsetnike za njih i zaštitu od preklapanja sa smenama sa Smene.
- **Promo:** tokom globalnog promo-a za radnike paket je uključen besplatno.
- **Bez WooCommerce-a:** dugme „Zatraži aktivaciju", a administrator upisuje „Privatni raspored aktivan do" na profilu radnika.

## 5. Kalendar za lokal (Moje smene)

Prikazuje oglase u narednih 30 dana, sa vremenom i brojem **potvrđenih / traženih** radnika:
- tamno = popunjeno, svetlo = delimično, žuto = još niko;
- klik otvara prijave za taj oglas;
- ime radnika se vidi na prelazu mišem.

## 6. REST API (`/wp-json/smena/v1/planer`)

Samo prijavljeni radnik, samo svoji podaci, uz `X-WP-Nonce` i najviše 60 izmena u minuti. Svaki odgovor vraća ceo kalendar.

| Ruta | Metod | Parametri |
|---|---|---|
| `/planer` | GET | – |
| `/planer/dan` | POST | `datum`, `slobodan` (0/1), `od`, `do`, `ponovi` (0/1) |
| `/planer/uobicajeno` | POST | `od`, `do` |
| `/planer/privatna` | POST | `datum`, `od`, `do`, `naziv`, `napomena` |
| `/planer/privatna-obrisi` | POST | `id` |

## 7. Funkcije (za integraciju sa budućim planerom)

| Funkcija | Opis |
|---|---|
| `smena_planer_mesec_radnik( $radnik )` | kalendar radnika: dostupnost, smene, privatne smene |
| `smena_planer_mesec_lokal( $lokal )` | kalendar lokala: oglasi i broj potvrđenih |
| `smena_planer_intervali( $radnik, $od, $do )` | svi zauzeti intervali radnika |
| `smena_planer_preklapanje( $radnik, $datum, $od_min, $do_min )` | sa čim se termin preklapa ('' = slobodno) |
| `smena_privatne_smene()`, `smena_privatna_dodaj()`, `smena_privatna_obrisi()` | privatne smene |
| `smena_ima_raspored_plus( $radnik )`, `smena_aktiviraj_raspored( $radnik, $dana )` | paket |
| `smena_dostupnost_postavi_dan()` (inc/dostupnost.php) | dostupnost jednog dana |
| `smena_planer_posalji_podsetnike()` | podsetnici (cron) |

Kuke: `smena_provera_prihvatanja`, `smena_chat_stanje`, `smena_privatna_dodata`, `smena_raspored_aktiviran`.
