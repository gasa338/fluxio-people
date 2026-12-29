# Bulk uvoz podataka (testiranje)

Uvoz radnika, poslodavaca, oglasa (i po potrebi prijava, ocena, poruka) iz **CSV** ili **JSON** fajla.
Svaki uvoz dobija **oznaku**, a sve što je uvezeno pod oznakom briše se jednim klikom.

Kod: [`inc/uvoz.php`](../inc/uvoz.php) · **Gotovi primeri:** [`primeri-uvoza/`](primeri-uvoza/README.md) (6 lokala, 8 radnika, 8 oglasa, prijave, ocene, poruke)

---

## 1. Kako se pokreće

**Admin:** Alati → **Smena uvoz**
1. Preuzmi CSV šablon (dugmad `radnik.csv`, `poslodavac.csv`, `oglas.csv`) – prazan fajl sa svim kolonama.
2. Popuni ga (Excel / Google Sheets → sačuvaj kao CSV UTF-8).
3. Izaberi fajl i tip, upiši oznaku (npr. `test-beograd`) → **Uvezi**. Prikazuje se izveštaj sa greškama po redovima.
4. U listi „Uvezeni podaci" → **Obriši uvoz**.

**WP-CLI** (za velike fajlove):
```bash
wp smena kolone radnik                                              # ispiši kolone šablona
wp smena uvoz poslodavci.csv --tip=poslodavac --oznaka=test1
wp smena uvoz radnici.csv --tip=radnik --oznaka=test1 --lozinka=Test123!
wp smena uvoz sve.json --oznaka=test1                               # JSON sa više tipova
wp smena obrisi-uvoz test1
```

**PHP:**
```php
$izvestaj = smena_uvoz( 'radnik', $redovi, array( 'oznaka' => 'test1', 'lozinka' => 'Test123!' ) );
// [ 'uvezeno' => 120, 'ids' => [ … ], 'greske' => [ 7 => 'Nedostaje kolona "naslov".' ], 'oznaka' => 'test1' ]
```

## 2. Redosled

Oglas se vezuje za poslodavca, pa **poslodavci moraju biti uvezeni pre oglasa**.
JSON sa više tipova se uvozi sam pravilnim redom: **taksonomije** → poslodavac → radnik → oglas → prijava → ocena → poruka.

### Pojmovi taksonomija (tip `pojam`, JSON ključ `taksonomije`)

Zanimanja, specijalnosti, tipovi lokala, vrste angažovanja i doba dana su **taksonomije** (vidi [BAZA-PODATAKA.md](BAZA-PODATAKA.md#1a-taksonomije-liste-izbora--inctaksonomijephp)). Novi pojmovi se uvoze PRE zapisa koji ih koriste:

| Kolona | Značenje | Primer |
|---|---|---|
| `taksonomija` | `zanimanje`, `specijalnost`, `tip_lokala`, `angazovanje`, `doba_dana` | `zanimanje` |
| `naziv` | naziv na sajtu | `Somelijer` |
| `slug` | ključ (prazno = iz naziva) | `somelijer` |
| `roditelj` | samo specijalnost: grupa (pravi se ako ne postoji) | `Sala` |
| `grupe` | samo zanimanje: grupe specijalnosti koje vidi, odvojeno sa `\|` | `Sala\|Šank i bar` |
| `opis` | opis pojma (nije obavezan) | |

Pojam koji već postoji (isti slug) se preskače i ne menja. Novi pojmovi dobijaju oznaku uvoza i brišu se zajedno sa uvozom.
CSV: `docs/primeri-uvoza/0-taksonomije.csv`, tip u formi **pojam (taksonomije)**, ili `wp smena uvoz 0-taksonomije.csv --tip=pojam`.

## 3. Kolone

### Zajedničke (sve tipove)

| Kolona | Obavezno | Opis |
|---|---|---|
| `naslov` | **da** | ime radnika / naziv lokala / naziv smene |
| `opis` | | tekst (opis lokala, „Šta ćeš raditi" kod oglasa) |
| `status` | | `publish` (podrazumevano) ili `draft`; **kod prijave** = status prijave |
| `datum_objave` | | `2026-12-01 10:00:00` |

### Nalog (radnik, poslodavac)

| Kolona | Opis |
|---|---|
| `nalog_email` | ako postoji → pravi se nalog sa ulogom `radnik`/`poslodavac` i vezuje za profil (može da se prijavi na sajt) |
| `nalog_lozinka` | lozinka; ako je prazna → lozinka iz forme uvoza, inače nasumična |
| `slika_url` | URL slike → preuzima se i postavlja kao fotografija/logo |
| `slika_id` | ID postojeće slike iz Medija |

Bez `nalog_email` profil postoji samo na berzi (dovoljno za test pretrage i sortiranja).

### Veze po nazivu

| Kolona | Upisuje se kao | Primer |
|---|---|---|
| `poslodavac` | `poslodavac_id` | `Restoran Terasa` (tačan naslov) ili ID `36` |
| `radnik` | `radnik_id` | `Ana Petrović` ili ID |
| `oglas` | `oglas_id` | naslov oglasa ili ID |

Ako naziv ne postoji, red se **ne uvozi** i navodi se u izveštaju.

### Polja

Sve ostale kolone su polja iz `smena_fields()` – tačan spisak daje šablon (ili `wp smena kolone {tip}`).
**Nepoznata kolona se takođe upisuje** (kao tekst), pa test podaci mogu da imaju i nova polja.

| Tip polja | Kako se upisuje u fajl | Primer |
|---|---|---|
| izbor (vrsta, zanimanje i tip_lokala kod oglasa…) | ključ **ili** naziv sa sajta | `kuvar` ili `Kuvar` |
| više izbora (**zanimanje radnika**, specijalizacije, tip_lokala kod radnika, doba, angazovanja) | odvojeno sa `\|` (JSON: niz) | `konobar\|barmen`, `riba\|meso` |
| dostupnost (dan + vreme) | kolona `dan`: `datum vreme-vreme`, odvojeno sa `\|`; bez vremena = ceo dan; `18-02` prelazi ponoć | `2026-12-20 16:00-23:00\|2026-12-21 18-02\|2026-12-22` |
| datum | `YYYY-MM-DD` **ili relativno od dana uvoza**: `+3`, `0` (danas), `-2` | `+5` |
| da/ne | `1`, `da`, `yes`, `true`, `x` = da; sve ostalo = ne | `da` |
| broj | srpski ili engleski zapis | `6.000`, `4,8`, `1.250,50`, `4.8` |
| datum / vreme | `YYYY-MM-DD` / `HH:MM` | `2026-12-20` / `16:00` |
| **dnevnica po zanimanju** (radnik, kolona `dnevnice`) | `zanimanje:iznos`, odvojeno sa `\|` (JSON: i objekat); raspon od–do se računa sam | `Barmen:5000\|Konobar:10000` |
| **lista stavki** (oglas: `duznosti`, `poneti`) | stavke odvojene sa `\|` (JSON: niz); duplikati se preskaču | `Sanitarna knjižica\|Bela košulja` |
| više zanimanja na **oglasu** | kao kod radnika – jedna osoba radi sve istovremeno | `sanker\|konobar` |

**Posebne kolone** (obrađuju ih moduli posle upisa reda, akcija `smena_uvezen_red`; spisak: filter `smena_uvoz_posebne_kolone`):
- poslodavac `sabloni` – šabloni lokala: JSON niz `[{"naziv":"…","vrsta":"poneti|duznosti","stavke":["…"]}]` ili tekst `Naziv|vrsta|stavka;stavka||Naziv 2|…`;
- radnik `prati` – nazivi lokala koje prati, odvojeni sa `|` (traži `nalog_email`; lokali se uvoze pre radnika). Nepostojeći lokal je upozorenje.

Nepoznata opcija u polju izbora se ne upisuje (polje ostaje prazno).

**Za test sortiranja:** kolone `prosek` i `broj_ocena` mogu da se zadaju direktno (npr. `4.8`).
Kod oglasa se `prosek` uvek preuzima od poslodavca.

## 4. Formati fajlova

### CSV
- Prvi red = nazivi kolona (redosled nije bitan, kolone koje ti ne trebaju mogu da se izostave).
- Separator `;` (Excel) ili `,` – prepoznaje se sam.
- Kodiranje UTF-8 (sa ili bez BOM) – zbog č, ć, š, ž, đ.

```csv
naslov;nalog_email;zanimanje;grad;telefon;specijalizacije;dan;prosek
Ana Petrović;ana@primer.rs;Kuvar|Pomoćni kuvar;Beograd, Vračar;0601234567;riba|meso;2026-12-20 08:00-16:00|2026-12-21;4,8
```

### JSON – jedan tip (izaberi tip u formi / `--tip=`)
```json
[
  { "naslov": "Ana Petrović", "zanimanje": ["kuvar", "pomocni-kuvar"], "specijalizacije": ["riba", "meso"],
    "dan": [ { "datum": "2026-12-20", "od": "08:00", "do": "16:00" }, "2026-12-21 18-02" ] }
]
```

### JSON – više tipova odjednom
```json
{
  "taksonomije": [ { "taksonomija": "zanimanje", "naziv": "Somelijer", "grupe": "Sala|Šank i bar" } ],
  "poslodavac": [ { "naslov": "Restoran Terasa", "grad": "Beograd, Vračar", "adresa": "…", "tip_lokala": "restoran" } ],
  "radnik":     [ { "naslov": "Ana Petrović", "zanimanje": "kuvar", "grad": "Beograd" } ],
  "oglas":      [ { "naslov": "Kuvar za vikend", "poslodavac": "Restoran Terasa", "zanimanje": "kuvar",
                    "vrsta": "jednokratno", "datum": "2026-12-20", "vreme_od": "16:00", "vreme_do": "23:00",
                    "naknada": 5000, "grad": "Beograd", "adresa": "…", "broj_radnika": 1 } ]
}
```

### Prijave, ocene, poruke

Veze se zadaju **nazivima**: oglas, radnik i lokal po naslovu, a ocena po naslovu prijave. Kolona `naslov` nije obavezna, jer se pravi sama.

| Tip | Kolone | Napomena |
|---|---|---|
| **prijava** | `naslov`, `oglas`, `radnik`, `tip` (`prijava`/`poziv`), `status`, `potvrda_radnik`, `potvrda_poslodavac` (1), `poruka` | **`status` je status prijave**: `ceka`, `dogovor`, `potvrdjena`, `zavrsena`, `otkazana`, `nedolazak`, `odbijena`, `povucena`. Lokal se uzima iz oglasa. `potvrdjena` čini dan radnika zauzetim |
| **ocena** | `prijava` (naslov prijave), `ocenjuje` (`radnik`/`poslodavac`), `ocena` (1–5), `opis` (komentar) | ko ocenjuje koga računa se iz prijave; prosek ocenjenog se preračunava |
| **poruka** | `radnik`, `poslodavac`, opciono `oglas` (razgovor o smeni), `od` (`radnik`/`poslodavac`), `opis` (tekst poruke) | ide u **čet** (tabele `wp_smena_chat_*`, vidi chat/README.md). Tekst se čisti kao u četu (bez HTML-a i fajlova). Brisanje uvoza briše samo razgovore napravljene tim uvozom |

**Veze po nazivu biraju NAJNOVIJI zapis sa tim naslovom.** Ako je primer već uvezen, a uvezeš ga ponovo, nove prijave, ocene i poruke mogu da se vežu za stare zapise. Zato pre ponovnog uvoza obriši stari po oznaci.

Uvoz ne proverava pravila toka (npr. da li je smena prošla pre ocene). To je namerno, da bi test podaci mogli da prikažu bilo koje stanje.

**Greške i upozorenja u izveštaju (od 2026-12):**
- **greška** (red se NE uvozi): nedostaje naslov, veza po nazivu ne postoji, neispravan imejl ili imejl sa nedozvoljenim znakom (npr. ćirilično „о" koje izgleda kao latinično „o"), nalog već ima profil;
- **upozorenje** (red se uvozi, vrednost se preskače): nepoznata vrednost u listi izbora – zanimanje, specijalnost, tip lokala, vrsta… Ranije se ovo preskakalo tiho, pa su npr. oglasi ostajali bez zanimanja.

Dozvoljene vrednosti i veliki proveren skup podataka: `docs/primeri-uvoza/README.md` (`test-podaci.json`).

## 5. Brisanje uvoza

`smena_uvoz_obrisi( $oznaka )` (ili dugme / `wp smena obrisi-uvoz`) trajno briše:
- sve postove sa tom oznakom i njihove redove u meta tabelama,
- **prijave, ocene i poruke** nastale na uvezenim profilima i oglasima tokom testiranja,
- slike preuzete pri uvozu,
- naloge napravljene pri uvozu,
- **pojmove taksonomija** dodate tim uvozom (postojeći pojmovi ostaju).

Podaci koji nisu iz uvoza se ne diraju.

## 6. Funkcije

| Funkcija | Opis |
|---|---|
| `smena_uvoz( $tip, $redovi, $opcije )` | glavna funkcija, vraća izveštaj |
| `smena_uvoz_red( $tip, $red, $opcije, $oznaka )` | jedan red → ID ili `WP_Error` |
| `smena_uvoz_csv( $putanja, $tip, $opcije )` | čitanje CSV + uvoz |
| `smena_uvoz_json( $putanja, $tip, $opcije )` | čitanje JSON + uvoz (jedan ili više tipova) |
| `smena_uvoz_procitaj_csv( $putanja )` | CSV → niz redova |
| `smena_uvoz_kolone( $tip )` | kolone šablona |
| `smena_uvoz_vrednost( $polje, $v )` | pretvaranje vrednosti po tipu polja |
| `smena_uvoz_opcija( $polje, $v )` | ključ opcije po ključu ili nazivu |
| `smena_uvoz_broj( $v )` | broj iz srpskog/engleskog zapisa |
| `smena_uvoz_lista( $v )` | `a\|b\|c` ili JSON niz → niz |
| `smena_uvoz_nadji_po_nazivu( $tip, $naziv )` | ID po tačnom naslovu |
| `smena_uvoz_nalog( … )` | pravljenje naloga za profil |
| `smena_uvoz_lista_oznaka()` | spisak uvoza sa brojem zapisa po tipu |
| `smena_uvoz_obrisi( $oznaka )` | brisanje uvoza |
| akcija `smena_uvezen_red` | `do_action( 'smena_uvezen_red', $id, $tip, $red )` – za dodatnu obradu posle svakog reda |
