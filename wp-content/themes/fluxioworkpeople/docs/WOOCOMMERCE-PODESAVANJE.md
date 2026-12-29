# WooCommerce – podešavanje za Smena aplikaciju

Ovaj dokument opisuje **šta treba kliknuti u adminu** da bi naplata radila.
Kako naplata radi iznutra (statusi, obnova, kod) opisano je u [NAPLATA.md](NAPLATA.md).

Tema radi i bez WooCommerce-a (ručni „zahtev za pretplatu"). Čim se WooCommerce aktivira,
tema automatski prelazi na naplatu kroz korpu – nije potrebno ništa menjati u kodu.

---

## 1. Instalacija

1. **Dodaci → Dodaj novi** → potraži „WooCommerce" → **Instaliraj** → **Aktiviraj**.
2. Čarobnjak za podešavanje (Setup wizard) možeš da preskočiš – sve bitno je ispod.
3. **Ne treba nijedan dodatni plugin** za mesečnu pretplatu (objašnjenje u NAPLATA.md, odeljak 6).

## 2. Opšta podešavanja

**WooCommerce → Podešavanja → Opšte**

| Polje | Vrednost |
|---|---|
| Adresa prodavnice | adresa firme, Država: **Srbija** |
| Lokacije prodaje | Prodaja u određene zemlje → **Srbija** |
| Lokacije za dostavu | **Onemogući dostavu i obračun dostave** (sve je virtuelno) |
| Valuta | **Srpski dinar (RSD)** |
| Pozicija valute | Desno sa razmakom |
| Separator hiljada / decimala | `.` / `,` |
| Broj decimala | `0` |
| Porezi | uključi samo ako je firma u PDV sistemu (tada: „Cene su unete sa PDV-om") |

## 3. Proizvodi (prave se sami)

Kada prvi put otvoriš admin posle aktivacije WooCommerce-a, tema sama napravi dva **skrivena virtuelna** proizvoda:

| Proizvod | Paket | Cena (podrazumevano) | Ko kupuje | Trajanje |
|---|---|---|---|---|
| Smena pretplata – 1 mesec | `pretplata` | 2.990 RSD | poslodavac | 30 dana |
| Oznaka „traži posao" – 7 dana | `oznaka` | 490 RSD | radnik | 7 dana |
| Privatni raspored – 1 / 3 / 6 / 12 meseci | `raspored-1` … `raspored-12` | 399 / 1.197 / 2.394 / 4.788 RSD | radnik | 30 / 90 / 180 / 365 dana |
| CV u PDF-u – preuzimanje 30 dana | `cv-pdf` | 99 RSD | radnik | 30 dana (modul `cv/`) |

- **Cenu i naziv menjaš u Proizvodi → izmeni proizvod.** Sajt odmah prikazuje tačno tu cenu (i akcijsku, ako je postavljena), a ista se naplaćuje.
- Kada tema doda nov paket, proizvod koji nedostaje se sam napravi pri sledećem otvaranju admina (`SMENA_WC_PROIZVODI_VERZIJA`).
- Na kartici proizvoda (Podaci o proizvodu → Opšte) postoji polje **„Smena paket"** – ono povezuje proizvod sa aplikacijom. Ne briši ga i ne menjaj ako ne znaš zašto.
- Proizvodi su skriveni iz prodavnice; stranice prodavnice i proizvoda se korisnicima preusmeravaju na `/pretplata/`.
- Ako slučajno obrišeš proizvod: napravi novi virtuelan proizvod („Virtuelno" ✓, „Prodaje se pojedinačno" ✓) i izaberi mu „Smena paket".

## 4. Načini plaćanja

**WooCommerce → Podešavanja → Plaćanja.** Uključi samo ova dva, sve ostalo isključi.

### 4.1 Direktna bankovna uplata (uplata na račun)

| Polje | Vrednost (predlog) |
|---|---|
| Uključeno | ✓ |
| Naslov | Uplata na račun |
| Opis | Podatke za uplatu dobijate posle porudžbine i na imejl. |
| Uputstvo | Uplatu izvršite na račun ispod. U pozivu na broj upišite broj porudžbine. Pretplata se aktivira čim uplata legne na račun (obično 1 radni dan). |
| Podaci o računu | Naziv računa, **broj računa** (npr. 160-0000000000000-00), naziv banke. IBAN/BIC samo za uplate iz inostranstva. |

Porudžbina posle naručivanja dobija status **„Na čekanju"** i aplikacija **ne aktivira** pretplatu dok ti ne potvrdiš uplatu (odeljak 7).

### 4.2 Plaćanje pouzećem

| Polje | Vrednost |
|---|---|
| Uključeno | ✓ |
| Naslov | Plaćanje pouzećem |
| Omogući za načine dostave | **ostavi prazno** |
| **Prihvati za virtuelne porudžbine** | **✓ – obavezno**, inače se pouzeće ne prikazuje (naši proizvodi su virtuelni) |

Podrazumevano pouzeće **aktivira paket odmah** (WooCommerce porudžbinu odmah stavlja u „U obradi").
Ako želiš da i pouzeće čeka tvoju potvrdu, u `wp-config.php` dodaj:

```php
define( 'SMENA_POUZECE_ODMAH', false );
```

Tada se paket aktivira tek kada porudžbinu označiš kao **„Završeno"**.

## 5. Nalozi i privatnost

**WooCommerce → Podešavanja → Nalozi i privatnost**

| Polje | Vrednost |
|---|---|
| Dozvoli kupcima da poruče bez naloga | **isključeno** – pretplata mora biti vezana za nalog |
| Dozvoli pravljenje naloga tokom plaćanja | **isključeno** – nalozi se prave na `/registracija/` |
| Dozvoli pravljenje naloga na stranici „Moj nalog" | **isključeno** |
| Stranica politike privatnosti | izaberi stranicu |

## 6. Imejlovi

**WooCommerce → Podešavanja → Imejlovi**

- Ime pošiljaoca: **Smena**, adresa: zvanična adresa (npr. `naplata@…`).
- Proveri da su uključeni:
  - **Nova porudžbina** (stiže tebi),
  - **Porudžbina na čekanju** (kupcu – sadrži podatke za uplatu na račun),
  - **Porudžbina u obradi** i **Završena porudžbina** (kupcu – potvrda).
- Na produkciji obavezno instaliraj SMTP dodatak (npr. WP Mail SMTP) – bez njega imejlovi često završe u spamu ili se ne pošalju. Laragon lokalno ne šalje imejlove.

## 7. Svakodnevni posao administratora

**Uplata na račun stigla:**
1. WooCommerce → Porudžbine → filter **„Na čekanju"**.
2. Pronađi porudžbinu po broju (poziv na broj u izvodu).
3. Promeni status u **„Završeno"** → Sačuvaj.
4. Pretplata/oznaka je odmah aktivna; u napomenama porudžbine piše „Smena: pretplata aktivna do …".

**Uplata nije stigla** (npr. posle 7 dana): otkaži porudžbinu (status **„Otkazano"**). Ako je paket već bio aktiviran (pouzeće), aplikacija sama oduzima dane.

**Povraćaj novca:** status **„Refundirano"** → dani se oduzimaju automatski.

**Ručno produženje bez porudžbine** (poklon, reklamacija): Poslodavci → izmeni profil → polje „Pretplata aktivna do".

## 8. Stranice

WooCommerce pravi stranice Prodavnica, Korpa, Plaćanje i Moj nalog.

- **Plaćanje** i **Moj nalog** se koriste (Moj nalog → Porudžbine = „Moje uplate i računi" u aplikaciji).
- **Prodavnica** i **Korpa** se ne koriste (dugme „Plati" vodi direktno na Plaćanje). Ne briši ih, samo ih ne stavljaj u meni.
- Polja na plaćanju: **Izgled → Uređivač → Stranice → Plaćanje** → klikni na blok adrese i isključi „Firma" / „Adresa, red 2" ako ti ne trebaju. Telefon je koristan kod pouzeća.

## 9. Posle podešavanja

1. **Podešavanja → Permalinkovi → Sačuvaj** (jednom).
2. **WP-Cron na produkciji:** podsetnici za obnovu idu jednom dnevno preko WP-Cron-a, koji se pokreće samo kad neko poseti sajt. Na serveru je bolje:
   - u `wp-config.php`: `define( 'DISABLE_WP_CRON', true );`
   - u cron-u servera (na 15 min): `wget -q -O - https://DOMEN/wp-cron.php?doing_wp_cron >/dev/null 2>&1`
3. Knjigovodstvo: proveri sa knjigovođom obaveze za **fiskalizaciju / e-fakture (SEF)** – poslodavci su firme, pa je pitanje da li je za njih potrebna e-faktura. Ako zatreba polje **PIB** na plaćanju, lako se dodaje.

## 10. Test pre puštanja u rad

- [ ] Poslodavac → `/pretplata/` → „Plati pretplatu" → otvara se Plaćanje sa jednim proizvodom.
- [ ] Na Plaćanju se vide **oba** načina plaćanja.
- [ ] Uplata na račun → porudžbina „Na čekanju", na `/pretplata/` piše „Porudžbina #… čeka uplatu", stigao je imejl sa podacima za uplatu.
- [ ] Admin označi porudžbinu „Završeno" → poslodavac vidi „Pretplata je aktivna do …", vidi kontakte radnika i može da objavi oglas.
- [ ] Pouzećem → paket aktivan odmah (ili posle „Završeno" ako je `SMENA_POUZECE_ODMAH` = false).
- [ ] Otkaži plaćenu porudžbinu → datum isteka se vraća za 30 dana unazad.
- [ ] Radnik → `/pretplata/` → „Dodaj oznaku" → isti tok.
- [ ] Radnik ne može da kupi pretplatu poslodavca i obrnuto.
- [ ] `/shop/` i stranica proizvoda vraćaju na `/pretplata/`.
