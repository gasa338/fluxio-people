# Tezgarenje – kompletan pregled aplikacije

> Stanje na dan **14. decembra 2026.** Jedan dokument sa svim detaljima: šta aplikacija radi, kako, za koga i pod kojim pravilima.
> Tehnički detalji pojedinih delova su u posebnim dokumentima (spisak je na kraju, odeljak 27).
> Istorija izmena: [DNEVNIK-RADA.md](DNEVNIK-RADA.md) (unosi 1–18).

**Sadržaj**
1. [Ukratko](#1-ukratko)
2. [Uloge i pristup](#2-uloge-i-pristup)
3. [Ko šta vidi (privatnost)](#3-ko-šta-vidi-privatnost)
4. [Mapa stranica](#4-mapa-stranica)
5. [Navigacija](#5-navigacija)
6. [Javne liste: poslovi, radnici, lokali](#6-javne-liste-poslovi-radnici-lokali)
7. [Oglas (smena)](#7-oglas-smena)
8. [Profil radnika](#8-profil-radnika)
9. [Profil lokala](#9-profil-lokala)
10. [Tok smene: od prijave do ocene](#10-tok-smene-od-prijave-do-ocene)
11. [Čet i pregovor](#11-čet-i-pregovor)
12. [Planer: Moj raspored](#12-planer-moj-raspored)
13. [Ocene, pouzdanost i penali](#13-ocene-pouzdanost-i-penali)
14. [CV radnika](#14-cv-radnika)
15. [Kontrolna tabla](#15-kontrolna-tabla)
16. [Plaćanja i paketi](#16-plaćanja-i-paketi)
17. [Promo period](#17-promo-period)
18. [Istorija i izvoz podataka](#18-istorija-i-izvoz-podataka)
19. [Obaveštenja i imejlovi](#19-obaveštenja-i-imejlovi)
20. [Informativne stranice i SEO](#20-informativne-stranice-i-seo)
21. [Izgled i dizajn](#21-izgled-i-dizajn)
22. [Bezbednost](#22-bezbednost)
23. [Administracija](#23-administracija)
24. [Podaci i baza](#24-podaci-i-baza)
25. [Test podaci i uvoz](#25-test-podaci-i-uvoz)
26. [Tehnička arhitektura i server](#26-tehnička-arhitektura-i-server)
27. [Ograničenja, otvorena pitanja, dokumenti](#27-ograničenja-otvorena-pitanja-dokumenti)

---

## 1. Ukratko

| | |
|---|---|
| **Naziv** | Tezgarenje (u kodu: tema `fluxioworkpeople`, prefiks `smena_`) |
| **Realizacija** | Fluxio Systems |
| **Šta je** | Berza smena za ugostiteljstvo u Srbiji: lokali (restorani, kafići, barovi, hoteli, sale, ketering) brzo nalaze radnike za jednu smenu, više smena, događaj, sezonu ili part-time; radnici biraju poslove po svom rasporedu. |
| **Za koga** | **Radnici** (konobar, šanker, barmen, barista, kuvar, pomoćni kuvar, pica majstor, poslastičar, hostesa, pomoćni radnik) i **poslodavci** (lokali). |
| **Model zarade** | Radnici: osnovno besplatno, plaćaju dodatke (oznaka „traži posao", privatni raspored, CV u PDF-u). Lokali: mesečna pretplata za kontakte, oglase, pozive i čet. |
| **Platforma** | WordPress klasična PHP tema (stranice u blok editoru) + sopstveni moduli; Tailwind CSS v4; WooCommerce za naplatu (pouzeće i uplata na račun). |
| **Uređaji** | Mobile first (telefon je glavni uređaj), pun desktop raspored do 1320 px. |
| **Jezik** | Srpski, latinica (`sr-Latn-RS`). |
| **Okruženje** | Lokalno: `smena.test` (Laragon). Produkcija: `tezgarenje.rs`. |

**Ključna ideja:** smena važi tek kada je **potvrde obe strane**. Posle smene se obavezno **ocenjuju obe strane**, a pouzdanost (dolasci, otkazivanja) je javna. Tako se gradi poverenje.

---

## 2. Uloge i pristup

| Uloga | Kako nastaje | Šta može |
|---|---|---|
| **Gost** | — | Gleda liste poslova, radnika i lokala, oglase i profile lokala; informativne stranice; registracija i prijava. Ne vidi naknade, tačne adrese, kontakte ni fotografije radnika. |
| **Radnik** | Registracija (`/registracija/?uloga=radnik`) | Profil, CV, dostupnost, prijave na oglase, čet, raspored, ocene, sačuvani oglasi, obaveštenja o poslovima, plaćeni dodaci. |
| **Poslodavac (lokal)** | Registracija (`?uloga=poslodavac`) | Profil lokala, objava oglasa, pregled prijava, pozivi radnicima, čet, kalendar smena, ocene, sačuvani radnici, pretplata. |
| **Administrator** | WordPress admin | Sve u adminu: korisnici, profili, oglasi, promo, pitanja u četu, CV liste, uvoz, WooCommerce. |

**Pravila naloga**
- **Jedan nalog – jedan uređaj:** prijava na novom uređaju odjavljuje sve ranije sesije radnika ili lokala (ne važi za administratora).
- Radnici i lokali **nemaju pristup wp-adminu** niti admin traci.
- Jedan WordPress korisnik ↔ jedan profil (radnik ili lokal).
- Prijavljen korisnik koji otvori `/prijava/` ili `/registracija/` vraća se na profil.

**Prijava, registracija i lozinka rade preko WooCommerce-a / WordPress-a (nisu ručno pravljene):**
- `/prijava/` i `/registracija/` u sadržaju imaju **WooCommerce kratki kod `[woocommerce_my_account]`**; WooCommerce za gosta prikazuje šablon `woocommerce/myaccount/form-login.php` (prepisan u temi), koji na `/registracija/` daje formu za registraciju, a na `/prijava/` formu za prijavu – ista polja, nonce i kuke kao original. Zato se **dodaci za prijavu Google / Facebook nalogom** (npr. Nextend Social Login) kače na ove forme bez izmena u temi. Obrađuje ih WooCommerce: `wp_signon()` za prijavu, `wc_create_new_customer()` za registraciju. Zato rade svi dodaci koji se kače na te kuke (captcha, 2FA, zaštita od napada), a novi korisnik dobija WooCommerce imejl „Novi nalog“.
- Tema samo dopunjuje tok zvaničnim kukama:
  - uloga i ime: `woocommerce_new_customer_data`;
  - obavezna polja (ime, uslovi, lozinka od najmanje 8 znakova, ista ponovljena lozinka): `woocommerce_process_registration_errors`;
  - sva polja za lozinku imaju dugme „oko“ za prikaz lozinke (`template-parts/polje-lozinka.php`);
  - profil i promo za nove: `woocommerce_created_customer` → `smena_registrovan`;
  - kuda posle prijave ili registracije: `woocommerce_login_redirect` / `woocommerce_registration_redirect`.
- **Posle prijave:** lokal ide na berzu radnika, radnik na berzu poslova, administrator u admin. Ako je gost krenuo na zaštićenu stranicu, vraća se na nju (`?redirect_to=`).
- **Zaboravljena i nova lozinka:** WooCommerce stranice `/my-account/lost-password/`, sa šablonima prepisanim u temi (`woocommerce/myaccount/`). Gost koji otvori `/my-account/` ide na `/prijava/`.
- **WooCommerce podešavanja koja tema drži uključenim (u kodu):** registracija na „Moj nalog“ je uvek uključena, a lozinku bira korisnik u formi. Korisničko ime se pravi po podešavanju WooCommerce-a; prijava ide imejlom.
- Poruke (greške) su WooCommerce poruke u izgledu aplikacije, prevedene na srpski (sajt je na `en_US`).
- Ekrani kontrolne table su zaštićeni: gost se preusmerava na prijavu. **Javni ostaju** `/pretplata/` (cenovnik) i `/ocene/` (pravila).

---

## 3. Ko šta vidi (privatnost)

| Podatak | Gost | Radnik | Lokal bez pretplate | Lokal sa pretplatom | Vlasnik profila | Admin |
|---|---|---|---|---|---|---|
| Fotografija radnika | zamućena | zamućena | zamućena | ✓ | ✓ | ✓ |
| Telefon, imejl radnika | — | — | — | ✓ | ✓ | ✓ |
| Tražena dnevnica radnika | 🔒 | 🔒 | 🔒 | ✓ | ✓ | ✓ |
| Godine, datum rođenja, link (CV) | — | — | — | ✓ | ✓ | ✓ |
| Ostatak CV-a (iskustvo, škole, veštine) | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| Naknada na oglasu | 🔒 | ✓ | ✓ | ✓ | ✓ | ✓ |
| Tačna adresa oglasa/lokala | grad | ✓ | ✓ | ✓ | ✓ | ✓ |
| Ocene i pouzdanost | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| Lokal kod zauzetog dana radnika | — | — | — | — | ✓ | ✓ |
| Detalji privatnog rasporeda radnika | — | — | — | — | ✓ | — |

- **Zamućena fotografija** se pravi na serveru od sličice od 12 px, pa se original **nikad ne šalje** u pregledač (ne može se „odmutiti").
- **Sortiranje po iznosu** (dnevnica, naknada) dostupno je samo onima koji iznos vide, da se ne bi otkrio redosled zaštićenih iznosa.
- Profili radnika, privatni ekrani, istekli i popunjeni oglasi i filtrirane liste imaju **noindex** (ne pojavljuju se na Google-u).

---

## 4. Mapa stranica

| Adresa | Stranica | Ko |
|---|---|---|
| `/` | Naslovna: gost vidi prodajnu stranicu, prijavljen korisnik listu (radnik poslove, lokal radnike) | svi |
| `/berza-poslova/` | Lista oglasa – **arhiva CPT-a `oglas`** (`archive-oglas.php`, strane `/page/N/`) | svi |
| `/berza-radnika/` | Lista radnika – **arhiva CPT-a `radnik`** (`archive-radnik.php`) | svi |
| `/lokali/` | Lista lokala sa brojem aktivnih oglasa – **arhiva CPT-a `poslodavac`** (`archive-poslodavac.php`) | svi |
| `/smena/{naziv}/` | Oglas | svi |
| `/radnik/{ime}/` | Profil radnika | svi (noindex) |
| `/lokal/{naziv}/` | Profil lokala | svi |
| `/kontrolna-tabla/` | Pregled naloga | radnik, lokal |
| `/profil/` | Forma profila | radnik, lokal |
| `/cv/` | CV u koracima + PDF | radnik |
| `/moje-smene/` | Radnik: prijave i pozivi; lokal: moji oglasi, kalendar, prijave | radnik, lokal |
| `/raspored/` | Moj raspored (kalendar, privatne smene, evidencija) | radnik |
| `/objavi-smenu/` | Forma oglasa (nov ili izmena) | lokal |
| `/poruke/` | Čet | radnik, lokal |
| `/sacuvano/` | Sačuvani oglasi / sačuvani radnici | radnik, lokal |
| `/obavestenja/` | Obaveštenja o poslovima | radnik |
| `/istorija/` | Istorija naloga + izvoz CSV | radnik, lokal |
| `/ocene/` | Ocene, pouzdanost, pravila | svi (ocenjivanje: prijavljeni) |
| `/pretplata/` | Cenovnik i paketi | svi |
| `/podesavanja/` | Imejl i lozinka | radnik, lokal |
| `/obrisi-nalog/` | Brisanje naloga | radnik, lokal |
| `/prijava/`, `/registracija/` | Prijava i registracija | gost |
| Kako funkcioniše, Za radnike, Za poslodavce, O nama, Česta pitanja, Kontakt | Informativne (SEO) stranice | svi |

---

## 5. Navigacija

**Ista navigacija na svim stranicama**, i u kontrolnoj tabli.

**Zaglavlje (tamnozeleno, lepljivo – ostaje na vrhu pri skrolovanju)**
- Logo „tezgarenje" · **Poslovi · Radnici · Lokali** · „Više" (padajući meni sa informativnim stranicama iz Izgled → Meniji → Glavni meni).
- Desno, gost: „Objavi oglas", „Prijava", dugme „Pronađi radnike". Prijavljen: „Objavi oglas" (lokal) ili „Moj CV" (radnik) + dugme „Kontrolna tabla".
- Na mobilnom: logo + dugme ☰, koje otvara meni u fioci sleva.
- Kad je admin prijavljen, zaglavlje stoji ispod WordPress admin trake.

**Donji meni (samo mobilni), po ulozi**

| Gost | Radnik | Lokal |
|---|---|---|
| Poslovi · Radnici · Lokali · Prijava | Poslovi · Smene · Poruke · Nalog | Radnici · Oglasi · **Objavi** (istaknuto dugme u sredini) · Poruke · Nalog |

Aktivna stavka je tamna pilula sa ikonicom u boji limete, a natpis je podebljan. Uz Poruke stoji broj nepročitanih.

**Kontrolna tabla:** bočni meni sa tabovima (odeljak 15); na mobilnom je u fioci, a otvara se trakom „☰ naziv taba". Zvono vodi na poruke.

---

## 6. Javne liste: poslovi, radnici, lokali

Zajednički raspored: tamna traka sa velikim naslovom i **brzom pretragom**, panel filtera levo, rezultati desno, poziv na akciju i podnožje.

**Brza pretraga (hero):** poslovi i radnici – „**Kada?**“ (otvara **iskačući kalendar** za narednih 30 dana, može više dana) + „**Zanimanje**“; lokali – „Tip lokala“ + „Grad“. Polja su padajući paneli sa čipovima, **višestruki izbor**; bez traženja po imenu.

**Pravila filtera** (`inc/filteri.php`): svaki filter sa opcijama je **višestruki izbor** (rezultat ima bar jednu izabranu vrednost); termin se bira **samo po datumu** (bez sati), u polju koje otvara **iskačući kalendar** kao u „Mom rasporedu“ (više dana, „Očisti“, „Primeni“ odmah primenjuje filter); **lokacija** postoji na berzi poslova (radniku je bitna) i u listi lokala, a **na berzi radnika je nema** (poslodavcu nije potrebna). Stari linkovi sa jednom vrednošću i dalje rade.

| Deo | Ponašanje |
|---|---|
| **Pretraga po reči** (`q`) | Samo naziv lokala u filteru liste lokala (u hero pretrazi nema polja za reč) |
| **Filteri** | Desktop: bočna kolona sa sekcijama na rasklapanje. **Mobilni: fioka koja sa fade efektom ulazi sleva (86% širine)**, otvara je dugme „Filteri (broj aktivnih)" |
| **Prikaz** | **Mreža ili lista** (dugmad u traci, izbor se pamti); na mobilnom uvek jedna kartica u redu |
| **Više rezultata** | Dugme **„Učitaj još“** (20 po strani, lokali 18): sledeća strana se dodaje ispod postojećih kartica, bez skoka na vrh; traka pokazuje „Prikazano 40 od 350“. Bez JavaScript-a dugme vodi na sledeću stranu. |

**Filteri i sortiranje po listi**

| Lista | Filteri | Sortiranje |
|---|---|---|
| **Poslovi** | grad, „Samo za mene" (radnik: moja zanimanja + moji slobodni termini), **datum smene** (više dana), **zanimanje** (više), **naknada – klizač od–do** (po smeni; po satu × sati smene; mesečne plate nisu u klizaču; samo prijavljeni), **vrsta angažovanja** (više) | najbolje ocenjeni lokali (podrazumevano) · **najhitnije** · **najveća / najmanja naknada** (prijavljeni) · najnovije |
| **Radnici** | **samo dostupni i za stalno zaposlenje**, **tražena dnevnica – klizač od–do** (preklapanje sa rasponom dnevnica radnika; samo lokal sa pretplatom), **slobodan na dan** (više dana, slobodan bar jednog), **zanimanje** (više; i uža zanimanja), tip lokala u kom voli da radi (više), doba dana (više) – bez lokacije i bez sati | najbolje ocenjeni · **slobodni najranije** (bez dana zauzetih dogovorom) · **najveća / najmanja tražena dnevnica** (lokal sa pretplatom) · najnoviji |
| **Lokali** | naziv, grad, **tip lokala** (više) | **najviše aktivnih oglasa** (podrazumevano) · **najhitniji oglasi** · **najveća ponuđena naknada** (prijavljeni) · najbolje ocenjeni · najnoviji |

**Kartice**
- **Oglas:** logo lokala; oznaka **„Šanker + Konobar“** kad jedna osoba radi više poslova; oznaka vrste (zelena: više smena, sezona; crvena: jedna smena, događaj, part-time); oznaka **„Hitno"** i svetla limeta pozadina za smenu danas ili sutra; naslov, lokal i ocena, naknada (ili 🔒), termin, grad, „Prijavi se", dugme za čuvanje.
- **Radnik:** dnevnica kao **raspon** („5.000–10.000 RSD“); specijalnosti najviše 2 u jednom redu, a ostale u **bedžu „+N“ na kraju reda** (nazivi u oblačiću); fotografija (zamućena bez pretplate), zeleni ugao = „traži posao", **zelena oznaka „Stalno zaposlenje“** (dostupan i za stalni posao), zelena tačka = slobodan ove nedelje, zanimanja, ocena, specijalnosti, dnevnica (ili 🔒), lokacija, prvi slobodan termin, „Profil" i „Poruka", srce za čuvanje.
- **Lokal:** logo, naziv, tip i grad, ocena, **„X aktivnih oglasa" sa pulsirajućom tačkom**, najveća ponuđena naknada, zeleni ugao za najbolje ocenjene (prosek ≥ 4,5 i bar 3 ocene).
- **Logo bez slike:** krug u boji (boja iz naziva) sa inicijalima.

---

## 7. Oglas (smena)

**Liste na oglasu:** „**Dužnosti u smeni**“ (dopuna toalet papira, poliranje pribora, rezervacije…) i „**Šta da poneseš**“ (sanitarna knjižica, bela košulja…), prikazane sa kvačicama. Lokal ih ne kuca svaki put: u **Kontrolna tabla → Šabloni** napravi gotove liste (ili doda predložene za salu, kuhinju i šank), pa ih pri objavi oglasa ubacuje jednim klikom, a u četu ih šalje kao gotov odgovor (dugmad pored brzih pitanja).

**Polja oglasa:** **zanimanje – može više za jednu osobu** (npr. šank i sala istovremeno: „Šanker + Konobar“; za različite ljude na različitim pozicijama objavljuje se poseban oglas po poziciji), broj radnika, potrebne veštine, vrsta angažovanja, datum, trajanje, vreme od–do (može preko ponoći), naknada i tip naknade, način isplate, adresa, grad, događaj, živa svirka, dodatni uslovi, opis („Šta ćeš raditi").

| Vrsta angažovanja | Tip naknade |
|---|---|
| Jedna smena · Više smena · Događaj/žurka · Sezona · Part-time | po smeni · po satu · dnevnica · mesečno |

**Pravila**
- Tip lokala, kuhinje i šanka **oglas preuzima sa profila lokala**. Izmena profila osvežava sve oglase.
- Objava traži aktivnu pretplatu (ili promo). Nacrt može i bez nje.
- **Slobodna mesta:** traženo − potvrđeno. Kada se oglas popuni, ostale otvorene prijave se automatski zatvaraju (uz poruku u četu).
- Oglas sa prošlim datumom ili popunjen ne pojavljuje se u listi i ima noindex.
- **Oglas samo za traženo zanimanje:** radnik se prijavljuje samo na oglas čije je bar jedno zanimanje u njegovom profilu. Kuvar na oglasu za šankera umesto „Prijavi se“ i četa vidi okvir „**Ovaj oglas nije za tebe**“ (traži se: Šanker · u profilu si: Kuvar) sa dugmadima „Pogledaj oglase za: Kuvar“ i „Dodaj zanimanje u profil“; na karticama piše prigušeno „Nije za tebe“. Isto proverava i server (`smena_create_prijava()` → `nije_za_zanimanje`, i u četu). **Poziv lokala nije ograničen** – lokal može da pozove bilo kog radnika. Funkcije: `smena_oglas_za_radnika()`, `smena_oglas_nije_za_mene()` u `inc/filteri.php`.

**Ekran oglasa:** naslov, lokal, ocena, status mesta, **istaknuta naknada odmah ispod naslova na mobilnom** (gost vidi 🔒), kartica „O lokalu" (podaci sa profila + link), detalji (termin, vreme i trajanje, adresa, događaj), opis. Radnik vidi „Prijavi se" (poruka opciono) i „Otvori čet o ovoj smeni"; vlasnik vidi prijave, „Pronađi slobodne radnike za ovu smenu" i „Izmeni oglas".

**SEO:** oglas ima strukturirane podatke **JobPosting** (bez naknade i tačne adrese, zbog pravila vidljivosti).

---

## 8. Profil radnika

**Forma profila (`/profil/`):** ime, fotografija (opciono), telefon, imejl, grad i opština, **zanimanja (više izbora, bar jedno)**, specijalnosti, iskustvo (godine), veštine (tekst), jezici, tražena **dnevnica po zanimanju** (npr. barmen 5.000, konobar na proslavama 10.000 – lokali vide raspon, a na profilu i raspodelu), tip lokala u kom voli da radi, doba dana (dan/noć), žive svirke, vrste angažovanja, **„Dostupan/na i za stalno zaposlenje“** (zelena oznaka na kartici i profilu, filter za poslodavce), uobičajeno vreme od–do. Dostupnost se ne unosi u profilu, nego u planeru.

**Specijalnosti zavise od zanimanja:**

| Zanimanje | Vidi grupu specijalnosti |
|---|---|
| Barmen, šanker, barista | Šank i bar (barmen, šanker, barista, kokteli, latte art) |
| Kuvar, pomoćni kuvar, pica majstor, poslastičar | Kuhinja (riba, filetiranje, meso, tartar, roštilj, hladna i topla kuhinja, HACCP) |
| Konobar, hostesa | Sala (restoranski servis, proslave i banketi, riblji meni, poznavanje vina) |
| Pomoćni radnik | Kuhinja i Sala |

Pri čuvanju se odbacuju specijalnosti koje ne pripadaju izabranim zanimanjima.

**Dostupnost:** uvek **narednih 30 dana**; prošli dani nestaju. Za svaki dan važi vreme od–do (prazno = uobičajeno vreme, bez njega ceo dan; „do" manje od „od" znači preko ponoći). Dan sa potvrđenom smenom je **zauzet** i izlazi iz pretrage.

**Javni profil (`/radnik/…`)**, po uzoru na „Candidate Profile":
- tamna traka „Profil radnika" sa putanjom;
- **bočni mint panel** (na mobilnom je prvi): fotografija, ime, ocena, oznake „Traži posao", „Dostupan i za stalno zaposlenje" i „Dostupan ove nedelje", **istaknuta tražena dnevnica**, podaci (zanimanje, lokacija, godine, iskustvo, obrazovanje, jezici, šta mu najviše odgovara, pouzdanost, telefon, imejl);
- glavna kolona: **Pregled** (sažetak iz CV-a), **Radno iskustvo** i **Obrazovanje** kao vremenska linija, **Veštine** i sertifikati, **Dostupnost** (traka 30 dana, 7 vidljivih), **Ocene** u slajderu;
- dug tekst na mobilnom ima „Prikaži još";
- lokal sa pretplatom: forma „Pozovi na smenu" (izbor oglasa + poruka) i „Poruka" (o smeni ili opšte pitanje);
- vlasnik: „Uredi profil", „Uredi CV (x%)".

**Oznaka „traži posao"** (plaćena, 7 dana): radnik je istaknut zelenim uglom. Ne menja redosled po oceni.

---

## 9. Profil lokala

**Forma:** naziv, logo, tip lokala, tip kuhinje, šank i pića, uobičajeni događaji, adresa, grad, telefon, imejl, opis.

**Javni profil (`/lokal/…`):** tamna traka „Profil lokala", mint panel (logo, ocena, **broj aktivnih oglasa**, tip, kuhinja, lokacija, pouzdanost, „potvrđen poslodavac", događaji, „Otvori u mapama" za prijavljene), **Pregled** (opis, „Prikaži još"), **Trenutni oglasi kao lista** (najbliži termin prvi), **ocene radnika u slajderu**. Radnik vidi „Pošalji poruku lokalu", a vlasnik „Uredi profil lokala" i „Objavi oglas".

---

## 10. Tok smene: od prijave do ocene

```
Prijava radnika  ─┐
                  ├─► Čeka odgovor ─► Dogovor u toku ─► Potvrđeno (obe strane) ─► Završena ─► Ocene (obe strane)
Poziv lokala ─────┘        │                │                    │
                           ▼                ▼                    ├─► Otkazana (razlog obavezan) → penal
                       Odbijena         Povučena                 └─► Nedolazak → penal
```

| Status | Značenje | Penal |
|---|---|---|
| `ceka` | Prijava ili poziv čeka odgovor druge strane | — |
| `dogovor` | Pregovor u toku (jedna strana je prihvatila ili je predložena cena) | — |
| `potvrdjena` | Obe strane prihvatile; dan radnika je zauzet, mesto je popunjeno | — |
| `zavrsena` | Smena je odrađena; otvara se ocenjivanje | — |
| `odbijena`, `povucena` | Kraj pre potvrde | **bez penala** |
| `otkazana` | Otkazivanje potvrđene smene | **penal** (strani koja otkazuje) |
| `nedolazak` | Radnik nije došao | **penal** radniku |

**Pravila**
- Lokal **ne može da potvrdi više radnika nego što je tražio**. Može se voditi više pregovora istovremeno.
- **Zabrana preklapanja:** radnik ne može da prihvati smenu koja se vremenski preklapa sa drugom potvrđenom smenom ili privatnom smenom (radi i preko ponoći). Lokal ne vidi detalje privatne smene.
- **Dogovorena cena** iz četa se pamti i ulazi u evidenciju zarade.
- Dok ne oceni završene smene, korisnik **ne može** da se prijavi na novi oglas, odnosno da objavi novi oglas.
- **Administrator** može da promeni status svake prijave, i potvrđene (opravdan razlog → otkazivanje bez penala, poništavanje penala); razlog je obavezan, obe strane ga vide u četu i u Istoriji. Vidi [23. Administracija](#23-administracija).

---

## 11. Čet i pregovor

**Gde se otvara:** sa oglasa („Otvori čet o ovoj smeni"), sa profila radnika (izbor smene ili opšte pitanje), sa kartice prijave, iz rasporeda, sa profila lokala.

**Izgled (moderan čet):**
- levo sanduče sa pretragom i filterima **Sve / Nepročitane / O smeni**;
- desno razgovor: zaglavlje (avatar, online status, ocena, link na profil, prijava problema);
- **traka dogovora o smeni** koja se rasklapa: oglas, termin, cena, stanje, dugmad;
- oblačići (moje desno tamnozeleno, tuđe levo belo), razdelnici po danima, sistemski događaji kao pilule;
- polje za pisanje sa okruglim dugmetom i brzim pitanjima;
- na mobilnom lista ili razgovor (sa strelicom nazad).

**Pregovor u četu:** „**Prihvatam smenu**", „**Odbijam**", „**Predloži cenu**".
- Nova cena poništava ranija prihvatanja (predlagač je automatski prihvata).
- Kad obe strane prihvate, smena je **potvrđena** i broj slobodnih mesta se umanjuje.
- Svaki događaj je sistemska poruka u razgovoru.
- Prijava ili poziv se pravi pri prvoj akciji, ako ne postoji.

**Uživo i obaveštenja**
- Provera novih poruka na 3 s dok je čet otvoren (15 s kad kartica nije u fokusu); oznake „online" (aktivnost u poslednjih 90 s) i „✓✓ Viđeno".
- Ako primalac **nije online**, dobija **imejl** (najviše jedan na 15 min po razgovoru); u aplikaciji vidi broj nepročitanih.

**Brza pitanja:** do 12 po ulozi (podrazumevano 7 za radnika i 7 za lokal), sa oznakama `{smena}`, `{datum}`, `{vreme}`, `{cena}`, `{lokal}`, `{radnik}` koje se popunjavaju iz smene. Klik upisuje pitanje u polje (ne šalje ga). Upravljanje: admin „Tezgarenje → Pitanja u četu".

**Bezbednost četa:** samo tekst (HTML, PHP, skripte, kontrolni i bidi znaci se uklanjaju; base64/data fajlovi i slike se odbijaju); najviše 2.000 znakova; najviše 15 poruka ili akcija u minuti; provera da je korisnik učesnik i da oglas pripada lokalu; prikaz isključivo kao tekst.

**Pretplata:** lokal bez pretplate (i van promo-a) ne može da piše radnicima.

---

## 12. Planer: Moj raspored

**Za radnika (`/raspored/`)**
- **Kalendar narednih 30 dana** (pon–ned) sa oznakama: slobodan (sa vremenom), dogovorena smena, privatna smena, danas.
- **Klik na dan otvara iskačući prozor** (na mobilnom odozdo, na desktopu na sredini): dogovorene smene tog dana (sa linkom na čet i oglas), dostupnost od–do, „**Isto za svaki … do kraja perioda**" (npr. sve subote), privatne smene.
- Prozor za **uobičajeno vreme**.
- Sve se čuva odmah (bez ponovnog učitavanja strane).
- **Dogovorene smene** od danas i **mesečna evidencija** (smene, sati, zarada; otkazane i nedolasci se vide, ali ne ulaze u zbir).

**Privatni raspored (plaćeni dodatak):** radnik upisuje smene koje radi **van aplikacije**. Za njih dobija podsetnik, a aplikacija ne dozvoljava da prihvati smenu koja se preklapa.

**Podsetnici:** veče pred smenu (od 18 h) imejl radniku i lokalu (lokal dobija spisak radnika po oglasu), jednom po smeni; u aplikaciji traka „🔔 Danas/Sutra radiš…".

**Za lokal:** na „Moji oglasi" je **kalendar smena za 30 dana** (popunjeno / delimično / niko još).

---

## 13. Ocene, pouzdanost i penali

- **Obavezne ocene u oba smera** posle svake završene smene: 1–5 zvezdica + komentar.
- Prosek ocena određuje podrazumevani redosled u listama. Ocena lokala se prikazuje i na njegovim oglasima.
- **Pouzdanost** je javna: broj završenih smena, nedolazaka i otkazivanja.
- **Penali:** posle **3 prekršaja** (nedolasci + otkazivanja) nalog se **privremeno ograničava**: radnik ne može nove prijave, a lokal ne može nove oglase i pozive.
- **Bez novčanih kazni.** Administrator može da ispravi brojače (pravo na prigovor) i tako skine ograničenje.
- Ocena se ne uređuje na profilu. Admin može obrisati ocenu (npr. posle prigovora), pa se prosek preračuna.

---

## 14. CV radnika

**Struktura (lako se menja u jednom fajlu, `cv/polja.php`) – 7 koraka + preuzimanje:**

| Korak | Polja |
|---|---|
| 1. Osnovno | ime*, datum rođenja (privatno), grad*, telefon* (privatno), imejl* (privatno), LinkedIn/portfolio (privatno), vozačka (A/B/BE/C/D), državljanstvo, radna dozvola |
| 2. Sažetak | kratko o sebi* (do 800 znakova), ukupno godina iskustva |
| 3. Iskustvo | do 15 radnih mesta: pozicija*, objekat*, lokacija, od*, do (prazno = i sada), zadaci |
| 4. Obrazovanje | do 6 škola: škola, smer, stepen, godina, diploma |
| 5. Veštine | stručne i meke (liste iz admina + „ostalo") |
| 6. Jezici | jezik + nivo A1–C2 ili maternji |
| 7. Sertifikati | lista iz admina + „ostalo" |
| 8. Preuzmi PDF | izbor šablona i preuzimanje |

- **Veza sa profilom:** ime, grad, telefon, imejl i godine iskustva su isti podatak kao u profilu. Izmena u CV-u menja profil i obrnuto.
- **Forma u koracima:** traka koraka (✓ = popunjeno), „Nazad / Sačuvaj / Dalje"; **svaki prelazak čuva ceo CV**; „Dalje" ne pušta dalje bez obaveznih polja; procenat popunjenosti.
- **Čišćenje unosa:** imejl, link (samo http/https), telefon (samo cifre i znaci), datum (ne u budućnosti, ne pre 1940), opcije samo sa liste, prazni redovi se izbacuju, iskustvo se sortira od najnovijeg.
- **Prikaz:** sažetak, iskustvo, obrazovanje i veštine na javnom profilu radnika; privatna polja samo uz pretplatu.
- **CV u PDF-u – 99 RSD:** posle uplate **30 dana** neograničenog preuzimanja, u svim šablonima i posle izmena; tokom promo-a za radnike besplatno. Četiri šablona: **Klasični, Moderni, Minimalni** (čitljiv i programima za zapošljavanje), **Topli**. Najviše 30 preuzimanja na sat.
- **Admin:** „Tezgarenje → CV liste" (stručne veštine, meke veštine, sertifikati – jedna stavka po redu).

---

## 15. Kontrolna tabla

| Poslodavac | Radnik |
|---|---|
| Kontrolna tabla | Kontrolna tabla |
| Moj profil | Moj profil |
| Moji oglasi | CV |
| Poruke | Poruke |
| Objavi oglas | Obaveštenja o poslovima |
| Sačuvani radnici | Sačuvani oglasi |
| Pretplata | Podešavanja naloga |
| Podešavanja naloga | Obriši nalog |
| Obriši nalog | |

Bočni meni prikazuje i avatar, ime, ulogu, **procenat popunjenosti profila** (kod radnika profil + CV) i „Odjavi se".

**Pregled (Kontrolna tabla)**
- **Lokal:** aktivni oglasi, prijave u toku, potvrđene smene, sačuvani radnici; lista „Moji oglasi" sa statusom; brze veze (Pronađi radnike, Istorija, Ocene, Pretplata).
- **Radnik:** prijave i pozivi, dogovorene smene, sačuvani oglasi, popunjenost CV-a; „Sledeće smene", „Oglasi za mene"; brze veze (Prijave i pozivi, Moj raspored, Istorija, Ocene, Paketi).

**Moji oglasi (lokal):** tabela oglas / termin / prijave (broj novih) / status (Aktivan, Nacrt, Popunjeno, Isteklo) / akcije (Prijave, Izmeni, Pogledaj, Pronađi radnike); na mobilnom se prikazuje kao kartice. Ispod su kalendar smena i prijave po grupama („Čeka tebe", „Poslato", „Potvrđeno", istorija).

**Sačuvano:** radnik čuva oglase (oznaka 🔖), lokal čuva radnike (srce ♥); do 200 stavki; prikaz u redovima.

**Obaveštenja o poslovima (Job Alert):** radnik sačuva pretragu (naziv, zanimanje, grad, vrsta) i bira **dnevno ili nedeljno**. Imejl stiže **samo sa novim oglasima** od prošlog slanja. Najviše 10 obaveštenja; u tabeli se vidi koliko oglasa trenutno odgovara.

**Podešavanja naloga:** promena imejla i/ili lozinke (najmanje 8 znakova), uvek uz trenutnu lozinku; linkovi na profil, izvoz podataka, račune i odjavu.

**Brisanje naloga:** potvrda rečju „OBRIŠI" + lozinka. Brišu se nalog, kontakt, fotografija, CV, sačuvano i obaveštenja. Profil ostaje kao „Obrisan nalog" (da dogovori i ocene drugih ne izgube smisao). Plaćeni paketi se ne vraćaju.

---

## 16. Plaćanja i paketi

| Paket | Kupuje | Cena | Trajanje |
|---|---|---|---|
| **Pretplata** | lokal | 2.990 RSD | 30 dana |
| **Oznaka „traži posao"** | radnik | 490 RSD | 7 dana |
| **Privatni raspored** | radnik | 399 / 1.197 / 2.394 / 4.788 RSD | 1 / 3 / 6 / 12 meseci |
| **CV u PDF-u** | radnik | 99 RSD | 30 dana preuzimanja |

- Cene su podrazumevane. **Važeća cena je uvek cena WooCommerce proizvoda** (i akcijska, sa PDV-om po podešavanju prodavnice): ono što piše na sajtu je ono što se naplaćuje.
- **Načini plaćanja:** pouzeće (paket se aktivira odmah, podesivo) i **uplata na račun** (aktivira se kada admin porudžbinu označi „Završeno").
- **Otkazana, refundirana ili neuspela porudžbina** oduzima dodate dane. Plaćeno istog dana ističe odmah.
- Uzastopne uplate se **nadovezuju** (produžava se od kasnijeg datuma: danas ili trenutni istek).
- **Mesečna pretplata (30 dana + 2 dana gratis), bez automatskog skidanja novca** – ceo kod u `inc/pretplata-mesecna.php`, bez dodatka. Lokal u svom nalogu bira **automatsku obnovu**: uključena → 3 dana pre isteka sama se pravi porudžbina za sledeći mesec i stiže imejl sa linkom za plaćanje; isključena (podrazumevano) → 5 dana pre isteka podsetnik. Imejlovi: aktivirana, porudžbina obnove, ističe, istekla. Detalji: [NAPLATA.md](NAPLATA.md).
- Uloga se proverava: radnik ne može da kupi paket lokala i obrnuto.
- Prodavnica i stranice proizvoda se preusmeravaju na `/pretplata/`; proizvodi su skriveni i virtuelni, a nedostajući se prave sami.
- Bez WooCommerce-a: „zahtev za pretplatu", a admin ručno upisuje datum isteka.

---

## 17. Promo period

| Vrsta | Šta daje |
|---|---|
| **Globalni promo** (lansiranje, kampanje) | Za izabrani period: svi lokali imaju sve opcije pretplate besplatno; radnici besplatno uključuju oznaku, imaju Privatni raspored i CV u PDF-u. Traka sa porukom na sajtu, imejl lokalima 5 dana pre kraja. Uplata tokom promo-a počinje posle njegovog kraja. |
| **Promo za nove korisnike** | Pri registraciji: lokal N dana pretplate (podrazumevano 30, „probni period"), radnik N dana oznake (podrazumevano 7). Opciono samo za registracije u zadatom periodu. |

**Trenutno (14. 12. 2026):** globalni promo je **isključen**; podešen je period 1. 12. 2026 – 31. 1. 2027 za lokale i radnike, sa porukom „Promo period: sve opcije su besplatne“. **Promo za nove korisnike je uključen:** lokal dobija 30 dana, radnik 7 dana oznake, bez ograničenja perioda registracije.
Upravljanje: admin „Tezgarenje → Promo period" + vidžet na kontrolnoj tabli admina (sa statistikom).

---

## 18. Istorija i izvoz podataka

- Svaki nalog ima **istoriju** (`/istorija/`): prijave i pozivi po statusima („PRIHVAĆENA uz cenu"…), predlozi cene, date i dobijene ocene, pretplata, oznaka, privatni raspored, CV PDF, podsetnici, promene naloga.
- **Preuzimanje podataka u CSV:** istorija + dogovorene smene (zaštita od Excel formula).

---

## 19. Obaveštenja i imejlovi

| Događaj | Kome | Kada |
|---|---|---|
| Nova poruka u četu | primaocu | ako nije online; najviše 1 na 15 min po razgovoru |
| Promena u dogovoru (cena, prihvatanje, potvrda) | drugoj strani | isto kao poruka |
| Podsetnik za sutrašnju smenu | radniku i lokalu | veče pre, od 18 h, jednom |
| Pretplata ističe / istekla | lokalu | 5 dana pre / posle isteka, jednom |
| Promo ističe | lokalima bez plaćene pretplate | 5 dana pre kraja |
| Novi oglasi za obaveštenje | radniku | dnevno ili nedeljno, samo ako ima novih |
| **Lokal koji pratiš objavio je oglas** | radnicima koji prate lokal | jednom po novom oglasu (preko WP-Cron-a, oko minut posle objave; ne pri uvozu) |
| Kontakt forma | administratoru | odmah (Reply-To pošiljaoca) |
| Porudžbina (WooCommerce) | kupcu i adminu | po WooCommerce podešavanjima; kupcu na srpskom |
| **Nov nalog** (WooCommerce) | novom korisniku | odmah posle registracije, na srpskom |
| Promena lozinke (WooCommerce) | korisniku | na zahtev, na srpskom |
| **Promotivni imejl** | samo korisnicima koji su pristali | kad ga administrator pošalje; uvek sa linkom za odjavu ([pravno/README.md](../pravno/README.md)) |


**Svi imejlovi aplikacije idu kroz modul `mejlovi/`** (`smena_email()`): HTML šablon u brend bojama, slanje preko `wp_mail()`. Stranica **Tezgarenje → Imejlovi** ima tabove **Imejlovi** (uključi/isključi, naslov i tekst, pregled, probni) i **Poslato** (dnevnik). Način slanja i adresu pošiljaoca podešava **SMTP dodatak** (npr. WP Mail SMTP + Brevo), koji važi i za WooCommerce i WordPress imejlove. Spisak imejlova i uputstvo za Brevo: [mejlovi/README.md](../mejlovi/README.md).

**Praćenje lokala:** radnik klikne „**Prati lokal**“ (profil lokala ili kratak opis lokala na oglasu) i dobija imejl kad lokal objavi nov oglas. Spisak praćenih lokala sa dugmetom za prestanak praćenja je u kontrolnoj tabli → Obaveštenja o poslovima. Na profilu lokala piše koliko ga radnika prati.

**WhatsApp:** kad korisnik dobije poruku u četu, a nije u aplikaciji, dobija i WhatsApp obaveštenje, ako ga je uključio u profilu i administrator je podesio Meta WhatsApp Cloud API (Tezgarenje → **WhatsApp**). Važe ista pravila kao za imejl. Detalji i podešavanje: [whatsapp/README.md](../whatsapp/README.md).

**Pomoć i uputstva (baza znanja):** modul `pomoc/`. Stranica **/pomoc/** ima pretragu i teme, a svako uputstvo ima svoju stranicu (`/uputstvo/…`). Pored važnih akcija (otkazivanje smene, prijava na oglas, objava oglasa, dogovor u četu, raspored, CV, pretplata, ocene, filteri, profil…) stoji dugme **„Kako?“**, koje otvara uputstvo u iskačućem prozoru. Uputstva uređuje administrator (Baza znanja); 16 početnih se upisuje samo. Detalji: [pomoc/README.md](../pomoc/README.md).

**Deljenje:** oglas, profil radnika i profil lokala imaju dugme „**Podeli**“. Na telefonu otvara meni telefona (WhatsApp, Viber, Instagram, SMS…), a na računaru meni sa kanalima WhatsApp, Viber, Telegram, Facebook, LinkedIn, X, imejl, SMS i „Kopiraj link“.

U aplikaciji: broj nepročitanih poruka (zaglavlje, donji meni, zvono), traka „Danas/Sutra radiš", poruke posle akcija.

---

## 20. Informativne stranice i SEO

- **Stranice:** Početna (prodajna), Kako funkcioniše, Za radnike, Za poslodavce, O nama, Česta pitanja, Kontakt. Imaju šablon „Informativna stranica (SEO)" i uređuju se u blok editoru.
- **Zakonske stranice** (modul `pravno/`): Uslovi korišćenja, Politika privatnosti, Politika kolačića, Uslovi pretplate i plaćanja, Podaci o pružaocu usluge – linkovi u donjoj traci podnožja. Podaci o firmi se upisuju jednom u **Tezgarenje → Pravni podaci**. Registracija traži prihvatanje Uslova (pamte se datum i verzija) i nudi neoznačeno polje za promotivne imejlove. Detalji: [pravno/README.md](../pravno/README.md).
- **Naslovna** je stranica „Početna" (Podešavanja → Čitanje → statična stranica, šablon `front-page.php`). Uređuje se blokovima i svi posetioci vide isto.
- **Glavni meni** se ceo vodi iz Izgled → Meniji: prvi nivo u traci zaglavlja (Radnici · Oglasi · Poslodavci · O nama · Kontakt), podstavke u padajućem meniju (Više ▾). Ikonica stavke = CSS klasa `ikona-{ime}`.
- **Slike:** ilustracije u hero delu i ikonice na karticama (`assets/images/smena/`), kao blokovi „Slika" koji se menjaju iz Medijateke.
- **Kontakt forma:** zaštita od botova (skriveno polje), 1 poruka u minutu.
- **SEO radi SEO dodatak** (Yoast SEO ili Rank Math): naslovi, meta opisi, Open Graph, canonical, mapa sajta, WebSite/Organization, FAQ. Tema ne ispisuje meta oznake.
- **Tema dopunjuje** (`inc/pretrazivaci.php`) samo ono što dodatak ne zna o aplikaciji: `lang="sr-Latn-RS"`, **JobPosting** za aktivne oglase (Google for Jobs) i **noindex + izbacivanje iz mape sajta** za privatne ekrane, profile radnika, istekle i popunjene oglase i filtrirane liste. Šta podesiti u dodatku: [STRANICE-I-SEO.md](STRANICE-I-SEO.md#3-seo--radi-seo-dodatak-tema-samo-dopunjuje-incpretrazivaciphp).

---

## 21. Izgled i dizajn

| | |
|---|---|
| **Stil** | Teget zaglavlje i hero, plavi tasteri, žuta za glavne pozive na akciju (Traži, Objavi oglas, „Hitno“, zvezdice), svetloplave površine filtera i kontrolne table, bele kartice sa mekom senkom |
| **Boje** (od 22. 12. 2026) | brend/tekst `#000B50`, primarna `#1D6AE5` (hover `#1756BF`), isticanje/žuta `#FFC729` (hover `#F5B400`, tekst na njoj teget), akcenat/svetlo žuta `#FFF3CC`, sekundarna `#E8F0FD`, siva površina `#F2F4F9`, uspeh/stalno `#DDF4E8`/`#16794A`, upozorenje `#FFF0E9`/`#D65B3E`, greška `#E54848` |
| **Fontovi** | Manrope (tekst), Vollkorn (veliki serifni naslovi u hero delu), hostovani lokalno |
| **Raspored** | Mobile first; kontejner do **1320 px** na desktopu; nijedna strana nema vodoravni skrol (izmereno na 306 kombinacija strana i širina) |
| **Komponente** | kartice, pilule, čipovi, fioke sleva, iskačući prozori, slajder, tabele koje na mobilnom postaju kartice, „Prikaži još" |
| **Pristupačnost** | vidljiv fokus, oznake za čitače ekrana, smanjeno kretanje kad korisnik to traži, kontrast tokena |

Boje i fontovi aplikacije su u `src/tokeni.css` (posle izmene `npm run build`). **Iste boje su i u `theme.json`** (paleta za Gutenberg blokove: `base`, `contrast`, `accent-1…6` + semantičke boje), uz fontove (Manrope, Vollkorn), veličine slova, razmake, širine (sadržaj 760 px, široko 1320 px), senke, gradijente i stil dugmeta, naslova (blok Naslov), citata, tabela i blokova „Detalji“. Kad se boja menja, menja se na **oba mesta**. Stilovi naslova i linkova važe samo za Gutenberg blokove, da ne bi menjali ekrane aplikacije.

**Datumi** se svuda ispisuju po formatu iz **Podešavanja → Opšte → Format datuma** (sada `d.m.Y` → 17.12.2026), sa srpskim nazivima dana i meseci; kratko: „Pet, 19.12.“ (godina samo ako nije tekuća). Vreme po „Format vremena“. Detalji: [DIZAJN.md](DIZAJN.md).

---

## 22. Bezbednost

- **Svaka forma** ima nonce (zaštita od lažnih zahteva) i proveru uloge i vlasništva.
- **Svaki upit** ka bazi ide kroz pripremljene upite (`$wpdb->prepare`).
- **Svaki ispis** je escape-ovan (`esc_html`, `esc_attr`, `esc_url`); u JS-u samo `textContent`.
- **Čet:** samo tekst, ograničenja dužine i brzine, provera učesnika (odeljak 11).
- **REST API** (`smena/v1/…`): kolačić + nonce, 401/403/409/429 odgovori.
- **PDF:** Dompdf bez učitavanja sa interneta i bez PHP/JS; slike samo iz foldera teme i uploads.
- **Privatnost:** zaštićeni podaci samo uz pretplatu ili vlasništvo; zamućena fotografija pravi se na serveru.
- **Nalozi:** prijava i registracija kroz WooCommerce/WordPress (sve bezbednosne kuke i dodaci rade); jedan uređaj po nalogu, promena podataka samo uz trenutnu lozinku, administrator se ne može obrisati iz aplikacije.
- **Uvoz:** samo administrator; imejl sa nedozvoljenim znakom se odbija.

---

## 23. Administracija

| Meni | Šta je tu |
|---|---|
| **Tezgarenje → Prijave i pozivi** | sve prijave i pozivi (ko se gde prijavio, ko je koga pozvao): brojevi, filteri po statusu, vrsti i datumu, pretraga; detalji sa tokom događaja i četom; **upravljanje** u bilo kom statusu, i posle potvrde obe strane – opravdano otkazivanje bez penala, otkazivanje na teret radnika ili lokala, nedolazak, poništavanje penala, obaveštenje obema stranama. Detalji: [aktivnosti/README.md](../aktivnosti/README.md) |
| **Tezgarenje → Promo period** | globalni promo i promo za nove korisnike, statistika |
| **Tezgarenje → Pitanja u četu** | brza pitanja za radnike i lokale |
| **Tezgarenje → CV liste** | stručne veštine, meke veštine, sertifikati |
| **Tezgarenje → Imejlovi** | svi imejlovi aplikacije (uključi/isključi, naslov i tekst, pregled, probni) i dnevnik poslatih; spisak WooCommerce imejlova. Način slanja i pošiljalac: SMTP dodatak |
| **Baza znanja** | uputstva (Gutenberg), teme, „Kako se povezuje“ (spisak uputstava povezanih iz aplikacije, vraćanje početnih) |
| **Tezgarenje → Stanje sistema** | provera servera i podešavanja (slanje imejlova i poslednja greška, adresa pošiljaoca, cron, PHP, mbstring, HTTPS, pretraživači, WooCommerce, spoljne veze) sa uputstvom i oznakom „server“ ili „podešavanja sajta“; obaveštenje na kontrolnoj tabli WordPress-a kad nešto nije u redu |
| **Tezgarenje → WhatsApp** | podešavanje Meta WhatsApp Cloud API-ja, uputstvo, probna poruka, dnevnik poslatih |
| **Alati → Tezgarenje uvoz** | uvoz CSV/JSON, šabloni kolona, lista uvoza sa brisanjem |
| **Radnici / Poslodavci / Oglasi** | svi profili i oglasi sa svim poljima (i administrativnim: pretplata do, oznaka do, brojači penala, potvrđen poslodavac) |
| **WooCommerce → Porudžbine** | potvrda uplata („Završeno"), otkazivanje, refundacija |
| **WooCommerce → Proizvodi** | cene paketa (polje „Smena paket" povezuje proizvod sa aplikacijom) |
| **Izgled → Meniji** | Glavni meni (u „Više") i meni podnožja |
| **Kontrolna tabla (vidžeti)** | stanje promo-a i pretplata; prijave i pozivi (brojevi + poslednje promene) |

Svakodnevni posao: kada uplata na račun legne, porudžbinu označiti kao „Završeno" (paket se aktivira sam). Uputstvo: [WOOCOMMERCE-PODESAVANJE.md](WOOCOMMERCE-PODESAVANJE.md).

---

## 24. Podaci i baza

| Tabela | Sadržaj |
|---|---|
| `wp_posts` | profili (`radnik`, `poslodavac`), oglasi (`oglas`), prijave (`prijava`), ocene (`ocena`) |
| `wp_smena_{tip}_meta` (6 tabela) | sva polja po tipu (ključ/vrednost; novo polje ne menja bazu) |
| `wp_smena_dostupnost` | slobodni termini radnika (datum, od–do u minutima, preko ponoći) |
| `wp_smena_chat_razgovori`, `wp_smena_chat_poruke` | čet |
| `wp_smena_privatne_smene` | smene van aplikacije (Privatni raspored) |
| `wp_smena_istorija` | istorija naloga |
| `wp_smena_cv` | CV podaci (ključ/vrednost; nizovi kao JSON) |
| user meta | sačuvano, obaveštenja o poslovima, izabrani šablon CV-a |

Verzija strukture baze: **5** (`SMENA_DB_VERZIJA`); nadogradnja se pokreće sama. Detalji: [BAZA-PODATAKA.md](BAZA-PODATAKA.md).

---

## 25. Test podaci i uvoz

- **Uvoz:** CSV ili JSON (više tipova odjednom). Veze se zadaju po nazivu, datumi relativno (`+3`, `-2`). Uvoz pravi naloge sa lozinkom i označava sve oznakom, pa se **ceo uvoz briše jednim klikom**.
- **Izveštaj:** greške po redovima (red se ne uvozi) i **upozorenja** (nepoznata vrednost se preskače).
- **Primeri** (`docs/primeri-uvoza/`):
  - mali skup: 6 lokala, 8 radnika;
  - **veliki proveren skup `test-podaci-2.json`:** 23 lokala, 60 radnika, 55 oglasa, 137 prijava, 46 ocena, 153 poruke. Lozinka je `Test1234!`, 3 lokala su namerno bez pretplate.

Detalji: [UVOZ-PODATAKA.md](UVOZ-PODATAKA.md), [primeri-uvoza/README.md](primeri-uvoza/README.md).

---

## 26. Tehnička arhitektura i server

**Moduli** (svaki u svom folderu, sa README-om):

| Folder | Namena |
|---|---|
| `inc/` | jezgro: polja, profili, oglasi, prijave, ocene, penali, pretplata, promo, naplata, auth, forme, pretraživači (noindex, JobPosting), uvoz, istorija, dostupnost, kompatibilnost |
| `chat/` | čet, pregovor, brza pitanja, REST |
| `planer/` | raspored, kalendari, preklapanje, podsetnici, privatne smene, REST |
| `cv/` | CV, forma u koracima, PDF i šabloni (Dompdf u `cv/vendor`) |
| `dashboard/` | kontrolna tabla, tabovi, sačuvano, obaveštenja o poslovima, nalog |
| `mejlovi/` | slanje imejlova, Tezgarenje → Imejlovi, WooCommerce imejlovi kupcu na srpskom |
| `aktivnosti/` | administracija: Tezgarenje → Prijave i pozivi – pregled svih prijava i poziva i upravljanje njima |
| `pravno/` | zakonske stranice, podaci o firmi (Tezgarenje → Pravni podaci), saglasnost za promotivne imejlove |
| koren teme | `header.php`, `footer.php`; šabloni po hijerarhiji: `single-{cpt}.php`, `archive-{cpt}.php`, `taxonomy-{tax}.php`; `index.php`, `page.php`, `front-page.php`, `404.php` |
| `ekrani/` | ekrani naloga kao kratki kodovi, kao WooCommerce stranice: stranica `/profil/` u sadržaju ima `[smena_profil]` (isto objavi smenu, moje smene, istorija, ocene, pretplata); prijava i registracija imaju `[woocommerce_my_account]` |
| `template-parts/` | delovi koji se koriste na 2+ mesta (kartica oglasa, filteri, hero, paginacija, deljenje…) |
| `page-templates/` | šabloni koje urednik bira za stranicu: „Informativna stranica (SEO)", „Tekstualna stranica" |
| `src/` → `assets/css/` | Tailwind izvor → izgrađen CSS |
| `patterns/` | gotovi sadržaji informativnih stranica (blok šabloni u editoru) |

**Kuke za proširenja:** `smena_app_pages`, `smena_shortcodes`, `smena_ekran_html`, `smena_messages`, `smena_dash_tabovi`, `smena_cv_struktura`, `smena_cv_sabloni`, `smena_wc_paketi`, `smena_zanimanje_grupe` i druge.

**Zakazani poslovi (WP-Cron):** dnevni (pretplata, promo podsetnici), satni (podsetnici za smene), dnevni (obaveštenja o poslovima).

**Zahtevi servera**
- PHP 8.1+, MySQL/MariaDB, WordPress 6.x, WooCommerce.
- **mbstring** se preporučuje. Bez njega tema radi preko ugrađene zamene, ali sporije.
- **Pravi cron** (`DISABLE_WP_CRON` + sistemski cron na 15 min), da podsetnici stižu na vreme.
- **SMTP dodatak** (npr. WP Mail SMTP), da imejlovi ne završe u spamu.
- Isključiti „Obeshrabri pretraživače" i prijaviti sitemap u Google Search Console.

**Objava na server:** otpremiti celu temu, uključujući `cv/vendor/` i izgrađen `assets/css/smena.css`. Posle izmene CSS izvora pokrenuti `npm run build`.

---

## 27. Ograničenja, otvorena pitanja, dokumenti

**Ograničenja**
- Udaljenost u km se ne računa: pretraga ide po tekstu grada i opštine.
- Nema potvrde imejla pri registraciji.
- Privatne smene ne isključuju radnika iz pretrage lokala; štite ga samo pri prihvatanju.
- Čet osvežava na 3 s. Za veoma veliki broj istovremenih korisnika kasnije može WebSocket servis.
- Nema mape na profilu lokala (potreban ključ za mape); postoji link „Otvori u mapama".
- Nema grafikona pregleda oglasa (pregledi se ne broje) ni prijave na newsletter.

**Otvoreno (za vlasnika projekta)**
- Popuniti podatke u uglastim zagradama na stranicama O nama i Kontakt (naziv firme, PIB, kontakt).
- Pravni tekstovi (uslovi korišćenja, politika privatnosti na srpskom) – pregled pravnika.
- Sa knjigovođom proveriti fiskalizaciju i e-fakture (SEF) za uplate firmi.
- Na serveru uključiti mbstring, pravi cron i SMTP.
- Odluka o uključivanju globalnog promo-a za lansiranje (podešen je period do 31. 1. 2027, ali je trenutno isključen).
- Plavi čet dodatka „Captain Live Chat" na mobilnom delimično prekriva donji meni (podešava se u tom dodatku).
- Po želji: nova zanimanja (Sommelier, Sushi majstor, Pekar, Roštilj majstor).

**Dokumenti**

| Dokument | Tema |
|---|---|
| [DNEVNIK-RADA.md](DNEVNIK-RADA.md) | istorija svih izmena |
| [NAPLATA.md](NAPLATA.md) | kako radi naplata |
| [WOOCOMMERCE-PODESAVANJE.md](WOOCOMMERCE-PODESAVANJE.md) | podešavanje prodavnice i svakodnevni posao |
| [PROMO-PERIOD.md](PROMO-PERIOD.md) | promo |
| [RADNIK-DOSTUPNOST.md](RADNIK-DOSTUPNOST.md) | dostupnost i pretraga |
| [OGLAS-I-LOKAL.md](OGLAS-I-LOKAL.md) | veza oglasa i lokala |
| [STRANICE-I-SEO.md](STRANICE-I-SEO.md) | informativne stranice, meniji, SEO |
| [DIZAJN.md](DIZAJN.md) | dizajn sistem |
| [BAZA-PODATAKA.md](BAZA-PODATAKA.md) | tabele i funkcije |
| [UVOZ-PODATAKA.md](UVOZ-PODATAKA.md) | uvoz |
| [../chat/README.md](../chat/README.md) | čet |
| [../planer/README.md](../planer/README.md) | planer |
| [../cv/README.md](../cv/README.md) | CV i PDF |
| [../dashboard/README.md](../dashboard/README.md) | kontrolna tabla |

---

## WordPress standardi (arhitektura za dalju nadogradnju)

- **Liste su arhive tipova sadržaja (CPT)**, a ne stranice sa blok-šablonom: `/berza-poslova/` = arhiva `oglas`, `/berza-radnika/` = arhiva `radnik`, `/lokali/` = arhiva `poslodavac` (`has_archive`, šabloni `archive-*.php`). Glavni upit podešava `pre_get_posts` u `inc/arhive.php` (filteri iz adrese, sortiranje, 12/18 po strani, `/page/N/`). Stare stranice sa istim adresama su jednokratno prebačene u nacrt.
- **Baza znanja** je poseban CPT `uputstvo` (modul `pomoc/`), teme su taksonomija `uputstvo_tema` (`/pomoc/tema/…`, šablon `taxonomy-uputstvo_tema.php`; jedno uputstvo `single-uputstvo.php`).
- **Tipovi sadržaja (CPT):** `radnik`, `poslodavac`, `oglas`, `prijava`, `ocena`, `uputstvo`. Šabloni po WordPress hijerarhiji (klasična tema): `single-{tip}.php`, `archive-{tip}.php`, `taxonomy-{taksonomija}.php` – ceo HTML ekrana je u šablonu, pomoćne funkcije u `inc/`, a delovi koji se ponavljaju u `template-parts/`.
- **Taksonomije (liste izbora):** `zanimanje`, `specijalnost` (grupa → specijalnost), `tip_lokala`, `angazovanje`, `doba_dana` – `inc/taksonomije.php`. Uređuju se u administraciji (Radnici → Zanimanja…), bez koda. Javne stranice pojmova: `/zanimanje/konobar/` (poslovi za konobare), `/tip-lokala/restoran/` (lokali). Detalji: [BAZA-PODATAKA.md](BAZA-PODATAKA.md#1a-taksonomije-liste-izbora--inctaksonomijephp).
- **Meta polja** su registrovana sa `register_meta()` (`inc/meta-polja.php`); spisak svih polja: **Tezgarenje → Meta polja**. Vrednosti ostaju u sopstvenim tabelama `wp_smena_{tip}_meta`, da se ne puni `wp_postmeta`.
- **Stil meta polja:** jedan fajl `assets/css/backend-meta.css`, isti u administraciji (meta-kutije) i na sajtu (forme, filteri).
- **Mesečna pretplata:** jedan fajl `inc/pretplata-mesecna.php` (vidi [NAPLATA.md](NAPLATA.md)).
