# Modul ČET – čet i pregovor o smeni

Ceo čet je u ovom folderu, pa se unapređuje na jednom mestu:

```
chat/
├── chat.php              ulazna tačka: podešavanja (konstante), učitavanje delova, JS
├── inc/
│   ├── baza.php          tabele wp_smena_chat_*, instalacija, prenos starih poruka, brisanje
│   ├── razgovori.php     razgovori i poruke, čišćenje teksta, pročitano, ograničenje brzine
│   ├── obavestenja.php   online status, imejl kad korisnik nije online
│   ├── pregovor.php      Prihvatam / Odbijam / Nova cena, slobodna mesta, veza sa prijavama
│   ├── rest.php          REST API /wp-json/smena/v1/chat
│   └── pitanja.php       brza pitanja + admin "Smena → Pitanja u četu"
├── views/poruke.php      ekran Poruke (shortcode [smena_poruke])
├── assets/chat.js        uživo osvežavanje, slanje, pregovor, brza pitanja
└── README.md             ovaj dokument
```

Tema učitava modul jednom linijom u `functions.php`: `require_once SMENA_DIR . '/chat/chat.php';`.
Tailwind skenira i ovaj folder (`@source "../chat"` u `src/tailwind.css`). Posle izmene klasa pokreni `npm run build`.

---

## 1. Kako se otvara čet

| Ko | Gde | Šta se otvara |
|---|---|---|
| Radnik | oglas → **„Otvori čet o ovoj smeni"** | razgovor sa lokalom o toj smeni, sa pregovorom |
| Lokal | profil radnika → **„Čet sa radnikom"** (izbor: o kojoj smeni ili opšte pitanje) | razgovor o izabranoj smeni ili opšti |
| Oba | kartica prijave (Moje smene), Moj raspored | čet o toj smeni |
| Radnik | profil lokala → „Pošalji poruku lokalu" | opšti razgovor |

- Razgovor = **radnik + lokal + (opciono) oglas**. Ista dva korisnika mogu da vode više razgovora istovremeno, za svaku smenu po jedan, plus opšti.
- Razgovor se upisuje u bazu tek pri **prvoj poruci ili akciji**. Samo otvaranje linka ne pravi ništa.
- Lista razgovora (Poruke) prikazuje sagovornika, smenu, poslednju poruku, vreme, broj nepročitanih i zelenu tačku ako je sagovornik online.

## 2. Uživo, online i obaveštenja

- Dok je čet otvoren, stranica proverava nove poruke **na 3 sekunde** (na 15 s kad kartica nije u fokusu). Kada su oboje u aplikaciji, dopisivanje je praktično uživo.
- **Online** = korisnik je bio aktivan u aplikaciji u poslednjih 90 s. Inače piše „aktivan pre X".
- **„Viđeno"** se pojavi ispod tvoje poslednje poruke kada je druga strana pročita.
- **Obaveštenje u aplikaciji:** broj nepročitanih u navigaciji (Poruke) i u listi razgovora.
- **Imejl:** ako primalac **nije online**, odmah dobija imejl sa početkom poruke i linkom na razgovor. Najviše **jedan imejl na 15 minuta po razgovoru**, da ne bude spama. Važi i za promene u dogovoru (nova cena, prihvatanje, potvrda).

Podešava se u `chat/chat.php`: `SMENA_CHAT_ONLINE` (90 s), `SMENA_CHAT_MEJL_PAUZA` (15 min), `SMENA_CHAT_OSVEZAVANJE` (3000 ms), `SMENA_CHAT_MAX_ZNAKOVA` (2000), `SMENA_CHAT_LIMIT` (15/min).

## 3. Pregovor o smeni (samo u razgovoru o oglasu)

Iznad poruka je kartica smene sa trenutnom cenom, brojem slobodnih mesta i stanjem dogovora.

| Dugme | Šta radi |
|---|---|
| **Prihvatam smenu** | tvoja saglasnost sa trenutnim uslovima i cenom. Kada je da i druga strana, **smena je dogovorena** |
| **Odbijam** | završava pregovor bez penala (pre potvrde) |
| **Predloži cenu** | nova cena za OVAJ dogovor. Predlagač je automatski prihvata, a druga strana mora ponovo da prihvati |

Pravila:
- Prijava (ili poziv) se pravi automatski kod prvog „Prihvatam" ili predloga cene. Ako radnik prvi reaguje, to je prijava, a ako lokal, poziv.
- Svako prihvatanje važi za trenutnu cenu. **Nova cena poništava ranija prihvatanja.**
- **Dogovorena cena** se pamti na prijavi (`naknada_dogovor`). Vidi se u četu, u Mojim smenama, u Mom rasporedu i u ličnoj evidenciji, gde je osnova za zbir zarade. Cena u samom oglasu ostaje ista za ostale radnike.
- **Broj mesta:** kada se smena potvrdi, „Traži se još X od Y" se smanjuje za jedan (na oglasu, kartici i u četu).
- **Lokal ne može da potvrdi više radnika nego što je tražio.** Kada se popune sva mesta:
  - oglas nestaje sa berze;
  - **ostali otvoreni pregovori za tu smenu se automatski zatvaraju**, a radnici dobijaju poruku u četu („Sva mesta su popunjena");
  - dugmad za pregovor se više ne prikazuju.
- Pregovor nije moguć za prošlu smenu, za ograničen nalog (penali) ni dok postoje neocenjene završene smene.
- Potvrđena smena čini taj dan radnika **zauzetim** (vidi RADNIK-DOSTUPNOST.md). Otkazivanje potvrđene smene ide preko Moje smene, uz razlog i penal.
- Svaki događaj (predlog cene, prihvatanje, odbijanje, potvrda) upisuje se u čet kao sistemska poruka, pa ostaje trag dogovora.

## 3a. Brza pitanja

Iznad polja za pisanje je niz gotovih pitanja, koji se prevlači levo-desno. **Klik upisuje pitanje u poruku**, a korisnik može da ga izmeni ili dopuni pre slanja, pa se ništa ne šalje samo.

- **Posebna lista za radnika i za lokal.** Radnik vidi pitanja koja radnici postavljaju (uniforma, obrok, isplata…), a lokal svoja (iskustvo, sanitarna knjižica, „Da li ti odgovara cena…").
- **Upravljanje:** admin → **Smena → Pitanja u četu**:
  - jedno pitanje po redu (najviše 12 po ulozi, do 200 znakova);
  - prekidač za prikaz;
  - dugme „Vrati podrazumevana pitanja".
- **Oznake** koje se popunjavaju podacima smene: `{smena}` `{datum}` `{vreme}` `{cena}` `{lokal}` `{radnik}`. Na primer, „Da li si slobodan za smenu {datum}, {vreme}?" postaje „Da li si slobodan za smenu Ned, 13. dec, 21–03 h?".
- U opštem razgovoru (bez smene) pitanja sa oznakama se ne prikazuju.
- Unos iz admina se čisti: bez HTML-a, duplikata i predugih pitanja. Poslata poruka ionako prolazi isto čišćenje kao svaka druga.

Funkcije: `smena_chat_pitanja( $uloga, $oglas_id, [ $radnik, $lokal ] )`, `smena_chat_pitanja_podesavanja()`, `smena_chat_pitanja_ocisti()`. Opcija u bazi: `smena_chat_pitanja`.

## 4. Bezbednost

| Pretnja | Zaštita |
|---|---|
| Ubacivanje koda (XSS, `<script>`, `<img onerror>`, PHP) | tekst se čisti pre upisa (`wp_strip_all_tags`), a prikazuje se samo kao tekst: `esc_html` u PHP-u, `textContent` u JS-u, **nikad** `innerHTML` |
| Fajlovi i slike | nema slanja fajlova (zahtev sa fajlom se odbija, 400). Nalepljen fajl (`data:…;base64,` ili dug base64 niz) se odbija |
| Skriveni i kontrolni znakovi | uklanjaju se, uključujući znakove za obrtanje smera teksta (U+202E i slične) |
| CSRF / tuđi zahtevi | REST API traži **WordPress nonce** (`X-WP-Nonce`) uz prijavljenog korisnika. Bez nonce-a odgovor je 401 |
| Čitanje tuđeg razgovora | svaki zahtev proverava da je korisnik učesnik razgovora (403) |
| Lažni oglas / lokal u zahtevu | oglas mora pripadati lokalu iz razgovora, a profil mora biti objavljen |
| Spam / flood | najviše **15 poruka (i akcija) u minuti** po korisniku (429) i najviše **2.000 znakova** po poruci |
| SQL injection | svi upiti preko `$wpdb->prepare` / `insert` / `update`; imena tabela i kolona su iz koda |
| Pretplata | lokal bez pretplate čita, ali ne piše i ne pregovara (402). Tokom globalnog promo-a je sve besplatno |

Na ekranu je i link **„Prijavi problem u razgovoru"** koji otvara kontakt formu sa izabranom temom.

## 5. Baza (nezavisne tabele)

**`wp_smena_chat_razgovori`**

| Kolona | Opis |
|---|---|
| `id` | razgovor |
| `radnik_id`, `poslodavac_id`, `oglas_id` | učesnici i smena (0 = opšti), UNIQUE zajedno |
| `prijava_id` | prijava/poziv u pregovoru |
| `poslednja_id` | poslednja poruka (za listu i sortiranje) |
| `procitao_radnik`, `procitao_poslodavac` | do koje poruke je ko pročitao (nepročitano i „Viđeno") |
| `mejl_radnik`, `mejl_poslodavac` | kada je poslat poslednji imejl (pauza 15 min) |
| `kreirano`, `azurirano` | vreme |
| `uvoz` | oznaka test uvoza (samo za razgovore napravljene uvozom) |

**`wp_smena_chat_poruke`**

| Kolona | Opis |
|---|---|
| `id`, `razgovor_id` | |
| `od` | `radnik` / `poslodavac` / `sistem` |
| `tip` | `tekst` / `cena` / `prihvatio` / `odbio` / `potvrdjeno` |
| `tekst` | čist tekst |
| `iznos` | cena kod predloga |
| `kreirano` | vreme |

Brisanje radnika, lokala ili oglasa briše i njihove razgovore i poruke. Stare poruke (nekadašnji CPT `poruka`) prenete su pri nadogradnji baze (verzija 3).

## 6. REST API

Sve rute traže prijavljenog radnika ili lokal i `X-WP-Nonce` (`wp_rest`). Razgovor se zadaje sa `r` (ID) ili sa `sa` (profil druge strane) + `oglas_id`.

| Ruta | Metod | Parametri | Vraća |
|---|---|---|---|
| `/wp-json/smena/v1/chat` | GET | `r` ili `sa`+`oglas_id`, `posle` (ID poslednje poruke) | `r`, nove `poruke`, `stanje` (cena, mesta, potvrde, online, viđeno) |
| `/wp-json/smena/v1/chat/poruka` | POST | isto + `tekst` | isto (pravi razgovor ako ne postoji) |
| `/wp-json/smena/v1/chat/pregovor` | POST | isto + `akcija` (`prihvati`/`odbij`/`cena`), `iznos` | isto |

## 7. Funkcije

| Funkcija | Opis |
|---|---|
| `smena_chat_razgovor( $radnik, $lokal, $oglas, $napravi )` | nađi ili napravi razgovor |
| `smena_chat_razgovori( $profil, $uloga )` | lista razgovora sa nepročitanim |
| `smena_broj_neprocitanih( $profil, $uloga )` | ukupno nepročitanih (bedž) |
| `smena_chat_ocisti( $tekst )` | čišćenje teksta (ili WP_Error) |
| `smena_chat_upisi( $razgovor, $od, $tip, $tekst, $iznos )` | upis poruke + obaveštenje |
| `smena_chat_stanje( $razgovor, $uloga )` | stanje pregovora za prikaz |
| `smena_chat_pregovor( $razgovor, $uloga, $akcija, $iznos )` | prihvati / odbij / cena |
| `smena_chat_online( $profil )`, `smena_chat_status_tekst( $profil )` | online status |
| `smena_prijava_cena( $prijava )` | dogovorena → predložena → cena iz oglasa |
| `smena_oglas_slobodna_mesta( $oglas )` | traženo − potvrđeno |

Kuke: `smena_chat_poruka( $id, $razgovor, $od, $tip )`, `smena_chat_dogovoreno( $prijava, $razgovor )`, `smena_prijava_zatvorena_popunjeno( $prijava, $oglas )`.

## 8. Napomene

- Na sajtu je instaliran i dodatak **Captain Live Chat** (plavo dugme dole desno). To je poseban čet za podršku i nema veze sa četom aplikacije. Ako zbunjuje korisnike, može da se sakrije na stranicama aplikacije ili isključi.
- Osvežavanje na 3 s radi na svakom hostingu. Za stotine istovremenih razgovora kasnije može da se pređe na WebSocket servis (npr. Pusher/Ably), uz isti API za slanje.
