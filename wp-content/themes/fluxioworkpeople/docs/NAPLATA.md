# Naplata – kako radi

Funkcionalni opis naplate u aplikaciji Smena. Podešavanje WooCommerce-a (šta se klikće u adminu)
je u [WOOCOMMERCE-PODESAVANJE.md](WOOCOMMERCE-PODESAVANJE.md).

---

## 1. Šta se plaća

| Paket | Ko | Cena* | Trajanje | Šta otključava |
|---|---|---|---|---|
| **Pretplata** (`pretplata`) | poslodavac | 2.990 RSD | 30 dana **+ 2 dana gratis** | fotografije, kontakt i dnevnica radnika; objava oglasa; pozivi radnicima; čet |
| **Oznaka „traži posao"** (`oznaka`) | radnik | 490 RSD | 7 dana | vidljiva oznaka na profilu (ne menja redosled po oceni) |

| **Privatni raspored** (`raspored-1/3/6/12`) | radnik | 399 / 1.197 / 2.394 / 4.788 RSD | 30 / 90 / 180 / 365 dana | upis smena van Smene, podsetnici, zaštita od preklapanja (vidi `planer/README.md`) |

\* **Prikazana cena = naplaćena cena.** Svuda u aplikaciji cena se čita iz WooCommerce proizvoda: trenutna cena, uključujući akcijsku, u prikazu podešenom u prodavnici (sa ili bez PDV-a, `wc_get_price_to_display`). Kada promeniš cenu na proizvodu, nova cena se odmah prikazuje korisnicima. Nigde nema zakucane cene. Bez WooCommerce-a važe konstante `SMENA_CENA_PRETPLATE`, `SMENA_CENA_OZNAKE` i `SMENA_CENA_RASPORED`.

Za radnike je sve ostalo besplatno.

## 2. Model mesečne pretplate (ceo kod: `inc/pretplata-mesecna.php`)

Pretplata je **unapred plaćeni period**. Novac se nikad ne skida sam (uplata na račun i pouzeće to ne dozvoljavaju), a za pretplatu **nije potreban dodatak** – sve je u jednom fajlu teme.

```
uplata  ──►  pretplata_do = (danas ili trenutni istek, šta je kasnije) + 30 dana + 2 dana gratis
             │                                         imejl „Pretplata je aktivirana"
             │
             ├─ automatska obnova UKLJUČENA (bira lokal):
             │     3 dana pre isteka → porudžbina „Čeka plaćanje" za sledeći mesec
             │                         + imejl „Porudžbina za obnovu" sa linkom za plaćanje
             │     uplata potvrđena  → istek + 32 dana, nova porudžbina tek pred sledeći istek
             │
             ├─ automatska obnova ISKLJUČENA (podrazumevano):
             │     5 dana pre isteka → imejl „Pretplata uskoro ističe" + dugme „Produži pretplatu"
             │
             └─ uplata ne stigne:   dan posle isteka imejl „Pretplata je istekla",
                                    plaćene opcije se same isključe (ništa se ne briše)
```

- **Izbor automatske obnove:** prekidač „Automatska obnova" na `/pretplata/` (Kontrolna tabla → Pretplata), vidi se i pre prve uplate. Čuva se u meta polju `auto_obnova`; administrator ga vidi u meta-kutiji lokala.
- **Gratis dani:** za svaki plaćeni mesec (30 dana) +2 dana – `smena_pretplata_sa_gratisom()`. Kad se plaćena porudžbina otkaže ili refundira, oduzima se isti broj dana (32).
- **Plaćanje unapred:** lokal bez automatske obnove može da plati sledeći mesec ranije – dani se dodaju na postojeći istek.
- **Porudžbina obnove** dobija način plaćanja iz poslednje plaćene porudžbine (račun ili pouzeće) i oznaku `created_via = tezgarenje_obnova`. Pravi se jednom za isti istek (meta `obnova_porudzbina` pamti taj datum isteka).
- **Dnevna provera:** `smena_pretplata_dnevno()` na WP-Cron događaju `smena_dnevni_posao`. Svaki imejl se šalje jednom za isti datum isteka (meta `podsetnik`).
- **Podešavanje brojeva:** konstante na vrhu fajla – `SMENA_DANA_PRETPLATE` (30), `SMENA_PRETPLATA_GRATIS` (2), `SMENA_PODSETNIK_DANA` (5), `SMENA_PRETPLATA_OBNOVA_DANA` (3).
- **Imejlovi** (tekst i uključivanje: Tezgarenje → Imejlovi, grupa „Pretplata"): `pretplata_aktivirana`, `pretplata_obnova`, `pretplata_istice`, `pretplata_istekla`.

Svi uslovi pristupa se proveravaju jednom funkcijom: `smena_ima_pretplatu()` (datum `pretplata_do` ≥ danas).

## 3. Tok kupovine (sa WooCommerce-om)

```
/pretplata/  „Plati pretplatu"
   │  (admin-post.php?action=smena_kupi – provera uloge, prazni korpu, ubacuje paket)
   ▼
WooCommerce Plaćanje  ── kupac bira: Uplata na račun | Pouzećem
   │
   ├─ Uplata na račun → porudžbina „Na čekanju"
   │      kupac dobija imejl sa podacima za uplatu
   │      na /pretplata/ piše „Porudžbina #123 čeka uplatu"
   │      ── novac legne → admin postavi „Završeno" → AKTIVNO
   │
   └─ Pouzećem → porudžbina „U obradi" → AKTIVNO odmah
          (ili tek posle „Završeno" ako je SMENA_POUZECE_ODMAH = false)
```

## 4. Status porudžbine → efekat u aplikaciji

| WooCommerce status | Šta radi aplikacija |
|---|---|
| Čeka plaćanje (`pending`) | ništa; na `/pretplata/` link „Uputstvo za uplatu" |
| Na čekanju (`on-hold`) – uplata na račun | ništa; prikazuje „čeka uplatu" |
| U obradi (`processing`) | **aktivira** paket (osim pouzeća kad je `SMENA_POUZECE_ODMAH` = false) |
| Završeno (`completed`) | **aktivira** paket (ako već nije) |
| Otkazano / Refundirano / Neuspelo | ako je paket bio aktiviran → **oduzima** te dane |

Porudžbina pamti da je aktivirala paket (`_smena_aktivirano`), pa prelaz „U obradi → Završeno" ne produžava dvaput.
U napomenama porudžbine se upisuje novi datum isteka.

## 5. Gde je kod

| Fajl | Šta sadrži |
|---|---|
| `inc/pretplata.php` | cene oznake i rasporeda, `smena_ima_pretplatu()`, `smena_aktiviraj_oznaku()`, `smena_pomeri_istek()`, zakazivanje dnevnog posla, pravila vidljivosti |
| `inc/pretplata-mesecna.php` | **mesečna pretplata lokala**: 30 + 2 dana, `smena_aktiviraj_pretplatu()`, `smena_pretplata_status()`, prekidač automatske obnove, porudžbina obnove, dnevna provera, imejlovi pretplate |
| `inc/naplata-woocommerce.php` | sve vezano za WooCommerce; učitava se **samo** ako je plugin aktivan |
| `inc/forms.php` | `smena_handle_pretplata` (ručni zahtev bez WooCommerce-a), (prekidač automatske obnove je u `inc/pretplata-mesecna.php`) |
| `ekrani/pretplata.php` (`[smena_pretplata]`) | ekran pretplate (stanja: nije aktivna / čeka uplatu / aktivna) + prekidač automatske obnove |
| `ekrani/profil.php` (`[smena_profil]`) | link „Moje uplate i računi" i dodavanje oznake |

### Funkcije u `inc/naplata-woocommerce.php`

| Funkcija / hook | Uloga |
|---|---|
| `smena_wc_paketi()` | lista paketa: naziv, uloga, broj dana, početna cena |
| `smena_wc_proizvod_id( $paket )` | koji proizvod je koji paket (meta `_smena_paket`) |
| `smena_wc_napravi_proizvode()` | jednom pravi dva skrivena virtuelna proizvoda |
| polje „Smena paket" na proizvodu | ručno povezivanje proizvoda sa paketom |
| filter `smena_cena` | cena na sajtu = cena proizvoda |
| `smena_kupi_form()` / `smena_handle_kupi()` | dugme „Plati" → korpa → Plaćanje |
| `woocommerce_add_to_cart_validation` | radnik ne može da kupi pretplatu i obrnuto |
| `smena_wc_porudzbina_placena()` | U obradi / Završeno → produži paket |
| `smena_wc_porudzbina_ponistena()` | Otkazano / Refundirano / Neuspelo → oduzmi dane |
| `smena_wc_porudzbina_ceka( $paket )` | neplaćena porudžbina za prikaz „čeka uplatu" |
| `woocommerce_thankyou` | poruka i link „Nazad u aplikaciju" posle naplate |
| `template_redirect` | prodavnica i proizvodi → `/pretplata/` |

### Konstante (menjaju se na jednom mestu)

| Konstanta | Gde | Podrazumevano |
|---|---|---|
| `SMENA_DANA_PRETPLATE` | inc/pretplata.php | 30 |
| `SMENA_DANA_OZNAKE` | inc/pretplata.php | 7 |
| `SMENA_PODSETNIK_DANA` | inc/pretplata.php | 5 |
| `SMENA_CENA_PRETPLATE` / `SMENA_CENA_OZNAKE` | inc/pretplata.php | 2990 / 490 (samo bez WooCommerce-a) |
| `SMENA_POUZECE_ODMAH` | wp-config.php (opciono) | true |

### Akcije za proširenje

- `do_action( 'smena_pretplata_aktivirana', $poslodavac_id, $do )`
- `do_action( 'smena_oznaka_aktivirana', $radnik_id, $do )`
- `do_action( 'smena_pretplata_zahtev', $poslodavac_id )` – samo ručni režim

### Meta polja

Profili se čuvaju u sopstvenim tabelama (vidi [BAZA-PODATAKA.md](BAZA-PODATAKA.md)), ključevi su bez prefiksa.

| Ključ | Tabela | Značenje |
|---|---|---|
| `pretplata_do` | wp_smena_poslodavac_meta | datum do kog važi pretplata |
| `oznaka_do` | wp_smena_radnik_meta | datum do kog važi oznaka |
| `auto_obnova` | wp_smena_poslodavac_meta | `1` = pred istek napravi porudžbinu obnove (bira lokal) |
| `obnova_porudzbina` | wp_smena_poslodavac_meta | datum isteka za koji je porudžbina obnove već napravljena |
| `podsetnik` | wp_smena_poslodavac_meta | koji podsetnik je poslat (`datum-pre` / `datum-isteklo`) |
| `pretplata_zahtev`, `oznaka_zahtev` | tabela profila | ručni zahtev (bez WooCommerce-a) |
| `_smena_paket` | wp_postmeta (WC proizvod) | `pretplata` / `oznaka` |
| `_smena_aktivirano` | WC porudžbina | porudžbina je već produžila paket |

## 6. Da li je potreban dodatni plugin za mesečnu pretplatu?

**Ne.** Zvanični plugin *WooCommerce Subscriptions* (plaćen, godišnja licenca) ima smisla kada se novac **automatski skida sa kartice** svakog meseca. Sa uplatom na račun i pouzećem automatskog skidanja nema – kupac svakako mora sam da plati svaki mesec, pa bi plugin radio samo ono što tema već radi:

- pamti do kada važi pretplata,
- šalje podsetnik pred istek,
- isključuje plaćene opcije kad uplata ne stigne,
- pravi porudžbinu za sledeći mesec kad lokal uključi automatsku obnovu,
- dodaje 2 dana gratis na svaki plaćeni mesec.

Plugin vredi razmotriti tek ako se kasnije uvede **plaćanje karticom sa automatskom obnovom** – i tada samo uz platni provajder koji podržava pamćenje kartice za WooCommerce Subscriptions (proveriti sa bankom / provajderom).

## 7. Bez WooCommerce-a (ručni režim)

Ako WooCommerce nije aktivan:
- poslodavac klikne „Aktiviraj pretplatu" → u adminu se vidi „Zahtev čeka",
- radnik štiklira oznaku u profilu → „Zahtev",
- administrator ručno upiše „Pretplata aktivna do" / „Oznaka aktivna do".

Podsetnici rade i u ručnom režimu. Porudžbina automatske obnove postoji samo sa WooCommerce-om; bez njega lokal sa uključenom obnovom dobija običan podsetnik.

## 8. Moguća proširenja (nisu urađena)

- **Automatsko otkazivanje neplaćenih porudžbina** posle N dana.
- **Plaćanje karticom** (preko banke) + WooCommerce Subscriptions za automatsku obnovu.
- **PIB i podaci firme** na plaćanju, ako knjigovođa traži.
