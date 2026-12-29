# Radnik: dostupnost po satima i više zanimanja

> **Novo:** planiranje se radi u **kalendaru sa iskačućim prozorom** (modul `planer/`, vidi [../planer/README.md](../planer/README.md)). Tamo su i zaštita od preklapanja, podsetnici i privatne smene. Ovaj dokument opisuje tabelu dostupnosti i pretragu.

Kod: [`inc/dostupnost.php`](../inc/dostupnost.php), [`inc/raspored.php`](../inc/raspored.php), ekran [`views/raspored.php`](../views/raspored.php), polja u [`inc/fields.php`](../inc/fields.php) (`zanimanje`, `specijalizacije`, `sati_od`, `sati_do`, `dostupnost` – poslednja tri imaju `'ekran' => 'raspored'`).

---

## 1. Moj raspored (poseban ekran za radnika)

Slobodni dani se **ne unose u profilu**, nego na ekranu **Moj raspored** (`/raspored/`). Do njega se stiže preko prekidača „Prijave i pozivi | Moj raspored" na ekranu Smene, ili sa kartice u profilu. Ekran ima tri dela:

1. **Planiranje – uvek narednih 30 dana** (`SMENA_DOSTUPNOST_DANA`):
   - kalendar počinje od danas, pa prošli dani sami nestaju, a na kraj dolaze novi;
   - **uobičajeno vreme od–do** (npr. 16:00–23:00) upisuje se automatski za svaki označeni dan;
   - traka sa danima: **7 dana je vidljivo, ostali se prevlače levo-desno**. Za svaki označeni dan ispod se pojavi red od–do koji može da se promeni;
   - prazno vreme za dan znači uobičajeno vreme (svako polje posebno), a ako ni ono nije upisano, ceo dan;
   - ako je „do" manje od „od" (npr. **18:00–02:00**), smena prelazi ponoć;
   - **dan sa dogovorenom smenom** je narandžast, piše „zauzet" i ne može da se menja. Njegova ranija dostupnost se čuva.
2. **Dogovorene smene**: sve potvrđene smene od danas, sa datumom, lokalom, vremenom, zanimanjem, adresom, naknadom i linkom za čet.
3. **Moja evidencija po mesecu**:
   - sve dogovorene smene u mesecu (potvrđene, završene, otkazane i nedolasci);
   - zbir **smena, sati i zarade** (procena: po smeni / dnevnica = iznos, po satu = iznos × sati, mesečno se ne računa). Otkazane smene i nedolasci se vide, ali ne ulaze u zbir;
   - prelistava se sa „← Prethodni / Sledeći →". **Vidi je samo radnik.**

## 2. Zauzeti dani

- Kada radnik i lokal **potvrde smenu** (status „potvrđena"), taj dan postaje **zauzet**. Ovo se ne upisuje posebno, nego se računa iz prijava, pa se samo oslobađa ako se smena otkaže.
- Zauzet dan se **ne pojavljuje u pretrazi**: ni na berzi radnika za taj datum, ni u filteru „Samo za mene". Ostali slobodni dani radnika i dalje važe.
- Na javnom profilu radnika zauzet dan je narandžast („zauzet"). Lokal se vidi samo kada radnik gleda svoj profil.
- Koji statusi znače „zauzet" podešava se filterom `smena_zauzet_statusi` (podrazumevano `potvrdjena`).

## 2a. Gde se vidi dostupnost

| Mesto | Prikaz |
|---|---|
| Kartica na berzi radnika | „Slobodan sre, 10. dec · 16–23 h" (prvi sledeći slobodan, nezauzet termin) |
| Profil radnika | traka 30 dana (7 vidljivih + skrol): slobodan sa vremenom / zauzet / prazno |
| Moj raspored | isto, uz mogućnost izmene |
| Admin (Radnici → izmeni) | ista traka i vremena |

## 3. Pretraga i spajanje

**Berza radnika** (poslodavac), filter „Slobodan na dan":
- datum + vreme **od–do**: prikazuje samo radnike koji su slobodni **u celom tom vremenu**. Na primer, smena 18–23 h nalazi radnika slobodnog 16–23 h, ali ne i radnika slobodnog 19–23 h;
- radi i za smene preko ponoći (20:00–01:00);
- bez datuma važe „Ove nedelje" / „Ovog meseca" (bilo koji slobodan dan u periodu).

**Na oglasu** (vlasnik oglasa): dugme **„Pronađi slobodne radnike za ovu smenu"** otvara berzu radnika filtriranu po zanimanju, datumu, radnom vremenu i gradu oglasa.

**Berza poslova** (radnik), prekidač **„Samo za mene"**: prikazuje samo oglase
- za **bilo koje od radnikovih zanimanja**, i
- čiji datum i radno vreme upadaju u radnikove slobodne termine.

## 4. Više zanimanja i specijalnosti

- Polje **Zanimanja** je višestruki izbor, npr. *Konobar + Barmen*. Obavezno je bar jedno.
- Radnik se pojavljuje u pretrazi berze radnika za **svako** izabrano zanimanje, i za specijalnosti kao i do sada.
- Na kartici i profilu zanimanja se prikazuju kao „Konobar · Barmen".
- Radnik može da se prijavi na oglas bilo kog zanimanja, a „Samo za mene" mu prikazuje oglase za sva njegova zanimanja.
- Postojeći radnici su pri nadogradnji prebačeni sa jednog zanimanja na listu sa tim zanimanjem.
- **Specijalnosti zavise od zanimanja.** Barmen, šanker i barista vide samo „Šank i bar"; kuvar, pomoćni kuvar, picer i poslastičar samo „Kuhinja"; konobar i hostesa samo „Sala"; pomoćni radnik „Kuhinja" i „Sala". Dok zanimanje nije izabrano, specijalnosti se ne prikazuju. Pri čuvanju se odbacuju specijalnosti koje ne pripadaju izabranim zanimanjima. Mapa je u `smena_zanimanje_grupe()` (`inc/helpers.php`) i može da se menja filterom `smena_zanimanje_grupe`.

## 5. Tabela `wp_smena_dostupnost`

| Kolona | Tip | Opis |
|---|---|---|
| `id` | bigint | primarni ključ |
| `radnik_id` | bigint | ID radnika (wp_posts) |
| `datum` | DATE | dan |
| `od_min` | smallint | početak u minutima od ponoći (16:00 = 960) |
| `do_min` | smallint | kraj u minutima; preko ponoći +1440 (02:00 sledećeg dana = 1560); ceo dan = 0–1440 |

Indeksi: `UNIQUE (radnik_id, datum)` (jedan termin po danu) i `(datum, od_min, do_min)` za pretragu.

Radnik je slobodan za smenu S–E na dan D ako postoji red: `datum = D AND od_min <= S AND do_min >= E`.

**Zašto posebna tabela?** Dostupnost ima uvek istu strukturu i pretražuje se po opsegu (`<=`, `>=`, `BETWEEN`). U ključ/vrednost meta tabeli to bi bilo sporo i komplikovano, a ovde je to jedan indeksiran upit.

## 6. Funkcije

| Funkcija | Opis |
|---|---|
| `smena_dostupnost_get( $radnik_id, $od_datuma = '', $do_datuma = '' )` | `[ 'YYYY-MM-DD' => [ 'od', 'do', 'od_min', 'do_min' ] ]` (podrazumevano od danas, 35 dana) |
| `smena_dostupnost_sacuvaj( $radnik_id, $termini, $od_datuma = '', $do_datuma = '' )` | zameni termine u prozoru; `$termini = [ datum => [ 'od' => '16:00', 'do' => '23:00' ] ]` |
| `smena_dostupnost_pokriva( $radnik_id, $datum, $od, $do )` | da li je radnik slobodan za smenu |
| `smena_dostupnost_sledeci( $radnik_id )` | prvi sledeći termin (`datum`, `tekst`) |
| `smena_radnik_dostupan_nedelja( $radnik_id )` | ima li slobodan dan u narednih 7 dana |
| `smena_dostupnost_ucitaj( $ids )` | učitaj termine za više radnika jednim upitom (automatski posle upita nad radnicima) |
| `smena_vreme_u_min()`, `smena_min_u_vreme()`, `smena_opseg_min()`, `smena_dostupnost_tekst()` | pretvaranje i prikaz vremena |
| `smena_zauzeti_dani( $radnik_id )` | dani sa potvrđenom smenom: lokal, vreme, prijava |
| `smena_dostupnost_kalendar( $radnik_id )` | 30 dana sa statusom `slobodan` / `zauzet` / `nema` |
| `smena_sql_zauzet( $radnik_sql, $datum_sql )` | SQL uslov „zauzet" za pretrage |
| `smena_raspored_smene( $radnik_id, $od, $do, $statusi )` | dogovorene smene u periodu (inc/raspored.php) |
| `smena_zarada_smene( $oglas_id )`, `smena_raspored_zbir( $smene )` | procena zarade i zbir za evidenciju |

Dodatni argumenti za `smena_upit()`:

```php
// Radnici slobodni 20.12. od 18 do 02 h.
smena_upit( array( 'post_type' => 'radnik', 'dostupnost' => array( 'od_datuma' => '2026-12-20', 'do_datuma' => '2026-12-20', 'od' => '18:00', 'do' => '02:00' ) ) );

// Oglasi u slobodnim terminima radnika 35.
smena_upit( array( 'post_type' => 'oglas', 'za_radnika' => 35 ) );
```

Akcija `smena_dostupnost_sacuvana( $radnik_id )` se pokreće posle svake izmene (npr. za obaveštenja).

## 7. Uvoz

Kolona `dan` u CSV/JSON uvozu: `2026-12-20 16:00-23:00|2026-12-21 18-02|2026-12-22` (bez vremena = ceo dan). U JSON-u može i `[ { "datum": "2026-12-20", "od": "16:00", "do": "23:00" } ]`.
Zanimanja: `Konobar|Barmen`. Vidi [UVOZ-PODATAKA.md](UVOZ-PODATAKA.md).
