# Primeri za uvoz test podataka

Izmišljeni podaci za probu aplikacije: **47 pojmova taksonomija, 7 lokala, 9 radnika, 9 oglasa, 7 prijava, 2 ocene, 6 poruka**.

> **Nova struktura (25. 12. 2026):** zanimanja, specijalnosti, tipovi lokala, vrste angažovanja i doba dana su **WordPress taksonomije**. Svaki JSON počinje odeljkom `"taksonomije"` (ceo rečnik + novi pojmovi), a za CSV postoji `0-taksonomije.csv`. Kolone radnika, lokala i oglasa su iste kao ranije – vrednosti se i dalje pišu kao slug ili naziv (`konobar` ili `Konobar`).
Imejlovi su na domenu `example.test` (ne postoji), telefoni su u formatu `+381 60 000 0xxx`.

## Najbrže: sve odjednom

1. Admin → **Alati → Smena uvoz**.
2. Fajl: `sve-zajedno.json`, Tip: **JSON sa više tipova**, Oznaka: npr. `primer`.
3. **Uvezi**. Tipovi se uvoze pravilnim redom.

## Ili CSV, fajl po fajl (ovim redom)

| # | Fajl | Tip u formi |
|---|---|---|
| 0 | `0-taksonomije.csv` | pojam (taksonomije) |
| 1 | `1-poslodavci.csv` | poslodavac |
| 2 | `2-radnici.csv` | radnik |
| 3 | `3-oglasi.csv` | oglas |
| 4 | `4-prijave.csv` | prijava |
| 5 | `5-ocene.csv` | ocena |
| 6 | `6-poruke.csv` | poruka |

Redosled je bitan jer se kasniji fajlovi vezuju **po nazivu** za ranije: oglas → lokal, prijava → oglas i radnik, ocena → prijava.
Za sve fajlove koristi **istu oznaku**, pa se ceo primer briše jednim klikom.

WP-CLI:
```bash
wp smena uvoz wp-content/themes/fluxioworkpeople/docs/primeri-uvoza/sve-zajedno.json --oznaka=primer
wp smena obrisi-uvoz primer
```

## Nalozi za prijavu (lozinka za sve: `Test1234!`)

| Imejl | Uloga | Šta da probaš |
|---|---|---|
| `lipa@example.test` | poslodavac – Restoran Lipa | 3 oglasa, prijave, čet sa Markom i Jelenom, objava nove smene |
| `ponoc@example.test` | poslodavac – Bar Ponoć | prijava Luke čeka odgovor |
| `marko@example.test` | radnik – Konobar · Barmen | Moj raspored (zauzet dan), evidencija, ocene, čet |
| `jelena@example.test` | radnik – Kuvar | dogovor čeka potvrdu lokala |

Poslodavci vide kontakte radnika i objavljuju oglase samo uz pretplatu: uključi **promo** (Smena → Promo period) ili im u adminu upiši „Pretplata aktivna do".

## Šta primer pokazuje

- **Lokali:** tip lokala, kuhinja, šank i događaji. Na oglasu se vide kao kartica „O lokalu".
- **Radnici:**
  - više zanimanja (Konobar · Barmen, Šanker · Barista, Hostesa · Konobar…);
  - specijalnosti samo iz odgovarajućih grupa;
  - slobodni dani sa vremenom (i preko ponoći: `+2 18:00-02:00`, Luka 20–04 h);
  - ocene različite visine, pa se vidi redosled na berzi.
- **Oglasi:** svi tipovi angažovanja i naknade (po smeni, po satu, dnevnica, mesečno), jedan prošli oglas za probu ocena.
- **Prijave:**
  - čeka (prijava i poziv lokala);
  - dogovor;
  - **potvrđena** (Marko, pa mu je taj dan „zauzet" u rasporedu i nema ga u pretrazi);
  - odbijena;
  - završena.
- **Ocene:** Marko i Restoran Lipa su ocenili jedno drugo posle završene smene. Ocena lokala se odmah vidi na njegovim oglasima.
- **Poruke:** tri razgovora.

## Datumi su relativni

Datumi su zapisani **u odnosu na dan uvoza**: `+2` = prekosutra, `0` = danas, `-3` = pre 3 dana.
Zato su oglasi i slobodni dani uvek aktuelni, kad god uvezeš primer.

Primeri:
- kolona `datum` kod oglasa: `+5`;
- kolona `dan` kod radnika: `0|+1|+2 18:00-02:00|+4`. Dan bez vremena dobija vreme iz `sati_od`/`sati_do`.

## Napomene

- Ocene koje uvezeš u `5-ocene.csv` **preračunavaju prosek** ocenjenog profila iz stvarnih ocena. Zato Marko i Restoran Lipa posle uvoza imaju prosek 5 (1 ocena), a ne vrednost iz kolone `prosek`. Ostali radnici zadržavaju `prosek` iz fajla, što je zgodno za probu sortiranja.
- Ponovni uvoz istog fajla pravi **nove** zapise (duplikate). Pre ponovnog uvoza obriši stari uvoz po oznaci.
- Opis svih kolona: [../UVOZ-PODATAKA.md](../UVOZ-PODATAKA.md).


---

# Veliki skup: `test-podaci-2.json`

Za ozbiljnije testiranje: **23 lokala, 60 radnika, 55 oglasa (od toga 14 prošlih), 137 prijava, 46 ocena, 153 poruke**. Fajl je ispravljena verzija `svi_smene2.json`.

Uvoz: Admin → **Alati → Tezgarenje uvoz** → fajl `test-podaci-2.json`, Tip: **JSON sa više tipova**, Oznaka: npr. `test2`. Traje oko 40 sekundi. Brisanje: dugme „Obriši uvoz" kod oznake `test2`.

Proveren je pravim uvozom (izolovana kopija, odmah obrisana): **474 reda, 0 grešaka, 0 upozorenja**.

## Nalozi za probu (lozinka za sve: `Test1234!`)

| Imejl | Uloga | Šta da probaš |
|---|---|---|
| `lipa2@example.test` | Restoran Lipa 2 | više oglasa i prijava, dogovor sa Jelenom, čet, ocene |
| `ponoc2@example.test` | Bar Ponoć 2 | prijave koje čekaju, dogovor sa Draganom, noćne smene |
| `grill@example.test` | Fast Food Grill House | **bez pretplate** – zaključan čet, kontakti i pozivi |
| `marko2@example.test` | radnik – Konobar · Barmen | potvrđena smena, završene smene sa ocenama, čet |
| `jelena2@example.test` | radnik – Kuvar · Poslastičar | dogovor čeka potvrdu lokala |
| `luka2@example.test` | radnik – Barmen · Šanker | više potvrđenih smena, raspored |
| `natasa@example.test` | radnik – Kuvar | potvrđena smena u Sushi baru |

Bez pretplate (namerno, za probu zaključanih funkcija): **Fast Food Grill House, Kafić Šećer, Ketering Domaći Kutak**. Ostali lokali imaju pretplatu 30 dana od dana uvoza.

## Šta je ispravljeno u odnosu na `svi_smene2.json`

Uvoz je ranije neke greške **tiho preskakao**, pa su podaci ulazili pogrešni. Sada ih prijavljuje kao upozorenja (vidi `docs/UVOZ-PODATAKA.md`).

| Problem | Ispravka |
|---|---|
| Imejl `zrnо@example.test` sa **ćiriličnim „о"** (izgleda isto kao latinično) | `zrno@example.test` |
| Zanimanja kojih nema u aplikaciji: Sushi Majstor, Vinski Sommelier, Pekar, Roštilj Majstor (12 radnika, 4 oglasa – oglasi su ostajali **bez zanimanja**) | najbliže postojeće: Kuvar, Konobar, Pomoćni kuvar, Kuvar |
| Specijalnosti kojih nema: `protokol`, `pica`, `craft-pivo` (18 radnika) | izbačene; veština ostaje opisana u polju „vestine" |
| 10 prošlih oglasa sa 2 završene prijave, a traži se 1 radnik | `broj_radnika` = 2 |
| Isti radnik potvrđen na dve smene u isto vreme (Ivana Pavlović 2, Nikola Živković, Stefan Đorđević) – aplikacija to inače ne dozvoljava | jedna prijava vraćena na „čeka"; u Ribaru i Sunset-u potvrđen drugi radnik (Mila Stojanović, Miloš Jovanović) |
| 3 poruke o oglasu „Barmen za koktel veče 2" bile su sa lokalom „Konoba Stari Mlin 2", a oglas je od „Bar Ponoć 2" | poruke i nazivi te dve prijave prebačeni na Bar Ponoć 2 |
| Lokali bez pretplate nisu mogli da pišu u četu i pozivaju radnike | pretplata 30 dana za 20 lokala (3 namerno bez) |

## Dozvoljene vrednosti

Zanimanje (radnik i oglas): `konobar`, `sanker`, `barmen`, `barista`, `kuvar`, `pomocni-kuvar`, `picer` (Pica majstor), `poslasticar`, `hostesa`, **`pomocni-konobar` (Pomoćni konobar)**, **`pomocni-sanker` (Pomoćni radnik na šanku)**, `pomocni-radnik` (može i naziv: „Pomoćni kuvar").

Specijalnosti: `barmen`, `sanker`, `barista`, `kokteli`, `latte-art`, `restoran`, `proslave`, `riblji-meni`, `vino`, `riba`, `filetiranje`, `meso`, `tartar`, `rostilj`, `hladna-kuhinja`, `topla-kuhinja`, `haccp`.

Tip lokala: `restoran`, `kafic`, `kafiterija`, `bar`, `klub`, `hotel`, `sala`, `ketering`. Vrsta: `jedna-smena`, `vise-smena`, `dogadjaj`, `sezona`, `part-time`. Naknada: `po-smeni`, `po-satu`, `dnevnica`, `mesecno`. Status prijave: `ceka`, `dogovor`, `potvrdjena`, `odbijena`, `povucena`, `otkazana`, `zavrsena`, `nedolazak`.

Nova zanimanja (npr. Sushi majstor) se dodaju **bez koda**: u administraciji (Radnici → Zanimanja) ili u odeljku `taksonomije` fajla za uvoz – vidi primer „Somelijer“ ispod.

---

# Najnovija struktura: `test-podaci.json` (dopunjeno 23. 12. 2026)

Isti skup kao `test-podaci-2.json`, dopunjen svim novinama aplikacije: **23 lokala, 66 radnika, 116 oglasa, 141 prijava, 46 ocena, 159 poruka**. Uvoz: Admin → Alati → Tezgarenje uvoz → `test-podaci.json`, Tip **JSON sa više tipova**, Oznaka npr. `test3`.

Proveren je pravilima uvoza (sve vrednosti, veze po nazivu, specijalnosti po zanimanjima, jedinstveni imejlovi): **0 nalaza**. Pravi uvoz u bazu nije rađen.

## Nove kolone

| Tip | Kolona | Format | Primer |
|---|---|---|---|
| radnik | `dnevnice` | dnevnica po zanimanju, umesto jedne `dnevnica` (stara kolona i dalje radi) | `Barmen:5000\|Konobar:10000` → na kartici „5.000–10.000 RSD“ |
| radnik | `stalno` | `da` = dostupan i za stalno zaposlenje (zelena oznaka, filter) | `da` |
| radnik | `prati` | lokali koje radnik prati (imejl kad objave oglas); traži `nalog_email`, lokali se uvoze pre radnika | `Restoran Lipa 2\|Klub Neon 2` |
| poslodavac | `sabloni` | šabloni „Šta poneti“ / „Dužnosti u smeni“ – u JSON-u niz objekata | `[{"naziv":"Sala – dužnosti","vrsta":"duznosti","stavke":["…","…"]}]` |
| oglas | `zanimanje` | više zanimanja = jedna osoba radi sve istovremeno | `sanker\|konobar` |
| oglas | `duznosti` | dužnosti u smeni | `Pranje i poliranje čaša\|Dopuna šanka` |
| oglas | `poneti` | šta radnik treba da ponese | `Sanitarna knjižica\|Bela košulja` |

U CSV-u šabloni lokala mogu i kao tekst: `Naziv|vrsta|stavka;stavka||Naziv 2|vrsta|stavka`.

## Šta novo možeš da probaš

| Šta | Gde |
|---|---|
| **Pomoćni konobar** i **Pomoćni radnik na šanku** – 6 radnika i 6 oglasa | Nemanja Petković 2, Ivana Stojanović 2, Luka Milenković 2 (sala); Dušan Ristić 2, Teodora Ilić 2, Stefan Kostić 2 (šank). Oglasi: „Pomoćni konobar za svadbu 2“, „Pomoćni radnik na šanku – petak i subota 2“… |
| Raspon dnevnice na kartici | 56 radnika sa različitim dnevnicama po zanimanju; **Marko Jovanović 2**: barmen 5.000, konobar na proslavama 10.000 |
| Klizač dnevnice (preklapanje raspona) | Berza radnika kao lokal sa pretplatom |
| Oznaka „Stalno zaposlenje“ i filter | 18 radnika |
| Praćenje lokala | 18 radnika prati 1–3 lokala (kontrolna tabla → Obaveštenja o poslovima) |
| Šabloni lokala | 16 lokala ima šablone (Kontrolna tabla → Šabloni, forma oglasa, čet); 7 namerno bez, da se vidi prazno stanje |
| Dužnosti i „Šta da poneseš“ na oglasu | 80 oglasa |
| Jedna osoba za šank i salu | 6 oglasa (Šanker + Konobar, Barista + Konobar) |
| Šabloni u četu (poruke u više redova) i dogovor o ceni | razgovor Ivana Stojanović 2 – Sala Bagrem 2, Dušan Ristić 2 – Klub Neon 2 |
| Naknada po satu / mesečno u klizaču | „Pomoćni konobar – vikend ručkovi 2“ (450 RSD/h), „Pomoćni radnik na šanku – sezona 2“ (mesečno – nije u klizaču) |

Novi nalozi (lozinka `Test1234!`): `nemanja.pom1@example.test`, `ivana.pom2@example.test`, `luka.pom3@example.test`, `dusan.pom4@example.test`, `teodora.pom5@example.test`, `stefan.pom6@example.test`.


---

# Taksonomije u podacima (25. 12. 2026)

`test-podaci.json` i `sve-zajedno.json` počinju odeljkom **`taksonomije`** – 47 pojmova, isti u `0-taksonomije.csv`:

| Taksonomija | Pojmova | Novo u primeru |
|---|---|---|
| `zanimanje` | 13 | **Somelijer** (`somelijer`, grupe specijalnosti: Sala i Šank i bar) |
| `specijalnost` | 18 (+3 grupe se prave same) | **Sparivanje vina i hrane** (`sparivanje-vina`, grupa Sala) |
| `tip_lokala` | 9 | **Vinoteka** (`vinoteka`) |
| `angazovanje` | 5 | – |
| `doba_dana` | 2 | – |

Postojeći pojmovi se pri uvozu preskaču (ne menjaju se). Novi pojmovi (Somelijer, Sparivanje vina i hrane, Vinoteka) dobijaju oznaku uvoza i **brišu se zajedno sa uvozom**.

Novi zapisi koji koriste nove pojmove (`test-podaci.json`; u `sve-zajedno.json` po jedan):

| Tip | Zapis | Šta pokazuje |
|---|---|---|
| lokal | **Vinoteka Podrum** (`podrum@example.test`) | tip lokala „Vinoteka“, pretplata 30 dana |
| radnik | **Vuk Radović** (`vuk.somelijer@example.test`) | Somelijer + Konobar, dnevnice 9.000 / 6.000, stalno zaposlenje |
| radnik | **Teodora Ilić – somelijer** (`teodora.somelijer@example.test`) | specijalnosti zadate NAZIVOM („Poznavanje vina“, „Sparivanje vina i hrane“) |
| oglas | **Somelijer za vinsku večer**, **Somelijer i konobar – vikend** | zanimanje „Somelijer“, vrsta zadata nazivom („Više smena“) |
| prijava | Vuk → vinska večer (prijava), Teodora ← vikend (poziv lokala) | |
| poruka | 2 poruke Vuk ↔ Vinoteka Podrum | |

Šta da probaš posle uvoza:
- `/zanimanje/somelijer/` – berza poslova samo za somelijere (stranica pojma, šablon `taxonomy-zanimanje.html`);
- `/tip-lokala/vinoteka/` – lista lokala tipa Vinoteka;
- Radnici → Zanimanja: preimenuj „Somelijer“ u „Sommelier“ – novi naziv se odmah vidi u filterima, karticama i formama;
- profil Vuka: specijalnosti iz grupa Sala i Šank i bar.

Ukupno u `test-podaci.json`: **47 pojmova, 24 lokala, 68 radnika, 118 oglasa, 143 prijave, 46 ocena, 161 poruka**.
Provera pravilima (svaka vrednost postoji kao pojam po slugu ili nazivu, dnevnice po postojećim zanimanjima): **0 nalaza**. Pravi uvoz u bazu nije rađen.
