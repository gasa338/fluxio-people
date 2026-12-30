# Modul PRAVNO – zakonske stranice i saglasnosti

Zakonske stranice aplikacije i saglasnosti korisnika (uslovi, promotivni imejlovi), po srpskim propisima:
Zakon o zaštiti podataka o ličnosti, Zakon o elektronskoj trgovini, Zakon o zaštiti potrošača, Zakon o oglašavanju
i Zakon o elektronskim komunikacijama (kolačići).

> Tekstovi su pažljivo napisani prema propisima i prema tome kako aplikacija stvarno radi. Ipak, **pre objave na produkciji
> treba da ih pročita pravnik**, posebno granicu od 18 godina, prenos podataka van Evrope (WhatsApp) i odustanak za potrošače.

## Fajlovi

| Fajl | Šta radi |
|---|---|
| `pravno/pravno.php` | učitavanje modula (iz `functions.php`) |
| `pravno/inc/podaci.php` | **Tezgarenje → Pravni podaci**: podaci o firmi, kratki kod `[smena_firma polje="…"]`, provera u Stanju sistema |
| `pravno/inc/stranice.php` | spisak stranica, pravljenje (jednom), veza sa Podešavanja → Privatnost i WooCommerce „Uslovi i odredbe“, linkovi u podnožju, isključeni WooCommerce kolačići za praćenje |
| `pravno/inc/saglasnost.php` | prihvaćeni uslovi pri registraciji, **promotivni imejlovi** (saglasnost, odjava jednim klikom, slanje, CSV, kolona u Korisnicima) |
| `patterns/smena-{slug}.php` | početni tekst svake stranice (blokovi) |

## Stranice

| Stranica | Adresa | Šta sadrži |
|---|---|---|
| Uslovi korišćenja | `/uslovi-koriscenja/` | uloga platforme (nije poslodavac ni agencija), ko može da koristi (18+), nalog, oglasi, prijave (samo za svoje zanimanje), čet, ocene, otkazivanje i penali, zabranjeno ponašanje, odgovornost, gašenje naloga, izmene, merodavno pravo |
| Politika privatnosti | `/politika-privatnosti/` | rukovalac, podaci, svrhe i pravni osnovi, ko šta vidi, obrađivači (hosting, Brevo, WhatsApp), rokovi čuvanja, prava i Poverenik, **promotivni imejlovi** (`#promotivni-imejlovi`), zaštita, maloletnici |
| Politika kolačića | `/politika-kolacica/` | samo neophodni kolačići (prijava, korpa, `smena_prikaz`) – zato **nema banera** |
| Uslovi pretplate i plaćanja | `/uslovi-pretplate/` | usluge, cene (iz WooCommerce-a), plaćanje, trajanje i obnova (bez automatskog skidanja novca), **odustanak u roku od 14 dana + obrazac**, reklamacije (8 / 15 dana), vansudsko rešavanje |
| Podaci o pružaocu usluge | `/podaci-o-pruzaocu/` | naziv, sedište, MB, PIB, registar, kontakt (Zakon o elektronskoj trgovini, čl. 6) |

- Stranice se prave **jednom** (opcija `smena_pravne_v1`; pri aktivaciji teme `smena_napravi_pravne_stranice()`). Postojeće stranice se ne diraju – tekst se posle menja u **Stranice → Uredi**, kao svaka stranica.
- Pri pravljenju: **Podešavanja → Privatnost** pokazuje na Politiku privatnosti (ako izabrana stranica nije objavljena), a **WooCommerce „Uslovi i odredbe“** na Uslove pretplate (ako nije izabrano ništa) – zato na plaćanju postoji polje „Pročitao sam i prihvatam uslove“.
- **Tezgarenje → Pravni podaci** ima tabelu svih zakonskih stranica sa dugmadima **Uredi tekst** (blok editor) i **Pogledaj**, datumom poslednje izmene i dugmetom „Napravi stranice koje nedostaju“ (ako je neka obrisana).
- Linkovi na sve stranice su u donjoj traci podnožja (`smena_pravni_linkovi()`), a Uslovi i Politika privatnosti i u formi registracije.
- Kada bitno promeniš Uslove korišćenja, promeni i datum na vrhu stranice i konstantu `SMENA_USLOVI_VERZIJA` (pamti se uz svakog novog korisnika).

## Podaci o firmi (obavezno pre produkcije)

**Tezgarenje → Pravni podaci**: naziv, sedište, matični broj, PIB, registar, kontakt imejl, imejl za podatke, napomena o PDV-u,
telefon, lice za zaštitu podataka, nadležni sud. U tekstu stranica stoji kratki kod, npr. `[smena_firma polje="pib"]`:

- upisan podatak → prikazuje se (imejl kao link, zaštićen od robota);
- neupisan → administrator vidi žuto „upiši: PIB“ (link na podešavanja), posetilac crticu;
- dok nešto nedostaje, **Stanje sistema** prikazuje upozorenje.

## Promotivni imejlovi

```
Registracija ─ polje „Želim da primam novosti i ponude…“ (NIJE unapred označeno) ─┐
Kontrolna tabla → Podešavanja naloga → prekidač „Promotivni imejlovi“ ────────────┤──► user meta smena_promo_mejl = 1/0
Link „Odjava jednim klikom“ u dnu svakog promotivnog imejla (bez prijave) ────────┘    + evidencija (vreme, saglasnost/odjava, izvor)
```

- **Slanje:** `smena_promo_mejl_posalji( $user_id, $naslov, $tekst, $dugme )` – šalje samo onima koji su pristali, dodaje
  link za odjavu i zaglavlja `List-Unsubscribe` / `List-Unsubscribe-Post` (dugme „Odjavi se“ u Gmail-u i Outlook-u).
  Primaoci: `smena_promo_primaoci()`. Vrsta imejla `promo_novosti` je u Tezgarenje → Imejlovi (grupa „Promocije“).
  ```php
  foreach ( smena_promo_primaoci() as $uid ) {
      smena_promo_mejl_posalji( $uid, 'Tezgarenje: novo za lokale', "Tekst…", array( 'Pogledaj', smena_page_url( 'pretplata' ) ) );
  }
  ```
- **Kampanje iz Brevo-a:** Tezgarenje → Pravni podaci → **Preuzmi CSV** (EMAIL, IME, ULOGA, SAGLASNOST_OD) i uvezi ga neposredno
  pre slanja. Odjave iz Brevo-a ne stižu same u aplikaciju – pre sledeće kampanje ih prenesi (ili šalji kroz temu).
- **Odjava:** `?smena_odjava={ID}&k={ključ}` – ključ je `wp_hash`, ne ističe. GET → poruka na Politici privatnosti; POST (program za poštu) → 200.
- **Evidencija** (dokaz saglasnosti): user meta `smena_promo_mejl_evidencija`, poslednjih 50 zapisa; upisuje se i u istoriju naloga.
- **Prihvaćeni uslovi:** user meta `smena_uslovi_prihvaceni` (vreme) i `smena_uslovi_verzija`.
- Kolona „Promo imejlovi“ u wp-admin → Korisnici.
- Servisni imejlovi (čet, podsetnici, pretplata, računi, lozinka) **nisu promotivni** i ne zavise od ove saglasnosti.

## Kolačići

Tema i WordPress/WooCommerce postavljaju samo neophodne kolačiće. WooCommerce „Order Attribution“ (kolačići `sbjs_*`, izvor posete)
je isključen filterom `wc_order_attribution_allow_tracking` – zato sajtu ne treba baner. **Ako dodaš Google Analytics, Meta piksel
ili sličan alat:** dodaj baner za saglasnost (npr. dodatak Complianz ili CookieYes) i dopuni Politiku kolačića.

## Istorija

- 2026-12-28 – modul napravljen (Unos 35 u `docs/DNEVNIK-RADA.md`).
