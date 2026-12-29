# Modul IMEJLOVI

**Tezgarenje → Imejlovi** (kao WooCommerce → Imejlovi) ima dva taba:

| Tab | Šta radi |
|---|---|
| **Imejlovi** | spisak svih imejlova aplikacije; za svaki: uključi/isključi, naslov, zaglavlje i tekst (oznake `{ime}`, `{sadrzaj}`, `{sajt}`, `{url}` + posebne, npr. `{od}`, `{lokal}`), **pregled** i **probni imejl**; ispod spisak WooCommerce imejlova |
| **Poslato** | dnevnik poslednjih 300 imejlova aplikacije (status „poslat“ sa SMTP dodatkom, „predat serveru“ bez njega, „greška: …“) |

**Način slanja** (SMTP / API) i **adresu pošiljaoca** tema ne podešava – to radi **SMTP dodatak** (uputstvo ispod). Tabovi „Slanje“ i „Podešavanja“ su uklonjeni 27. 12. 2026.

```
mejlovi/
  mejlovi.php      – učitavanje
  inc/tipovi.php   – spisak svih imejlova (naziv, primalac, kada, primer) + stalna opšta podešavanja
  inc/slanje.php   – smena_email(): HTML šablon, wp_mail(), dnevnik
  inc/admin.php    – Tezgarenje → Imejlovi
  README.md        – ovaj fajl
```

## Kako radi

```
smena_email( 'pretplata_istice', $za, $naslov, $tekst, [ 'dugme' => [ 'Produži', $url ] ] )
        │  HTML šablon (teget zaglavlje, žuto dugme, podnožje)
        ▼
wp_mail()            ← standardna WordPress funkcija (isto koriste WooCommerce i WordPress)
        │
        ▼
SMTP dodatak         ← WP Mail SMTP / FluentSMTP / Brevo … (ako nije instaliran: PHP mail() servera)
        ▼
Brevo / poslovna pošta → primalac
```

- Ime pošiljaoca „WordPress“ se zamenjuje sa „Tezgarenje“. Adresu pošiljaoca podešava dodatak (opcija *Force From*).
- Imejl se isključuje na Tezgarenje → Imejlovi (klik na naziv → „Uključen“).
- Podnožje i ime pošiljaoca su stalni (`smena_mejl_podesavanja()` u `inc/tipovi.php`). Boje šablona su u `smena_mejl_html()` (iste kao u `theme.json`).

## Podešavanje SMTP-a (npr. Brevo) – jednom, na produkciji

1. **Brevo nalog** (brevo.com): *Senders, Domains & Dedicated IPs* → **Domains** → dodaj `tezgarenje.rs` i u DNS upiši zapise koje Brevo da (DKIM, DMARC, Brevo kod). Zatim **Senders** → dodaj pošiljaoca, npr. `obavestenja@tezgarenje.rs`.
2. **SMTP podaci**: Brevo → *SMTP & API* → **SMTP**: server `smtp-relay.brevo.com`, port `587` (TLS), login (oblika `xxxx@smtp-brevo.com`) i **SMTP ključ** (napravi nov ključ).
3. **WordPress dodatak** – jedan od ova dva:
   - **WP Mail SMTP** (ili FluentSMTP): Dodaci → Dodaj nov → instaliraj i aktiviraj → u čarobnjaku izaberi **Brevo** (API ključ, preporučeno – radi i kad hosting blokira SMTP portove) ili **Other SMTP** (podaci iz koraka 2).
   - ili zvanični **Brevo** dodatak.
4. U dodatku: **From Email** = `obavestenja@tezgarenje.rs`, **From Name** = `Tezgarenje`, uključi *Force From Email* i *Force From Name*.
5. **Probni imejl** iz dodatka (WP Mail SMTP → Tools → Email Test), pa i iz Tezgarenje → Imejlovi (klik na imejl → „Sačuvaj i pošalji probni“). U tabu „Poslato“ status treba da bude „poslat“.
6. Lozinku/ključ drži van baze ako dodatak to podržava (WP Mail SMTP: konstante u `wp-config.php`, npr. `define( 'WPMS_ON', true ); define( 'WPMS_MAILER', 'sendinblue' ); define( 'WPMS_SENDINBLUE_API_KEY', '…' );`).

Posle ovoga **svi** imejlovi sajta idu preko Brevo-a: aplikacija (tabela ispod), WooCommerce (porudžbine) i WordPress (nalog, lozinka). U temi se ništa ne menja.

**Stanje sistema** (Tezgarenje → Stanje sistema) pokazuje da li je SMTP dodatak aktivan.

**Lokalno (Laragon):** bez dodatka imejlovi idu kroz PHP mail() koji Laragon hvata (ne šalje ih stvarno).

## Svi imejlovi aplikacije

| Ključ (`smena_email`) | Imejl | Prima | Kada se šalje |
|---|---|---|---|
| `cet_poruka` | Nova poruka u četu | Radnik i lokal | Nova poruka u četu |
| `cet_dogovor` | Promena u dogovoru o smeni | Radnik i lokal | Akcija u pregovoru (Prihvatam / Odbijam / Predloži cenu) |
| `podsetnik_radnik` | Podsetnik radniku: sutra radiš | Radnik | Veče pred potvrđenu smenu (od 18 h) |
| `podsetnik_lokal` | Podsetnik lokalu: sutra dolaze radnici | Lokal | Veče pred smenu (od 18 h) |
| `podsetnik_privatna` | Podsetnik za privatnu smenu | Radnik | Veče pred privatnu smenu |
| `pracenje_oglas` | Lokal koji pratiš objavio je oglas | Radnik | Lokal objavi novi oglas |
| `posao_obavestenje` | Novi oglasi za sačuvanu pretragu | Radnik | Dnevno ili nedeljno, po izboru radnika |
| `pretplata_istice` | Pretplata uskoro ističe | Lokal | 5 dana pre isteka pretplate |
| `pretplata_istekla` | Pretplata je istekla | Lokal | Dan posle isteka pretplate |
| `promo_istice` | Promo period uskoro ističe | Lokal | 5 dana pre kraja globalnog promo-a |
| `kontakt` | Poruka sa kontakt forme | Administrator | Posetilac pošalje kontakt formu |
| `pretplata_aktivirana` | Pretplata je aktivirana | Lokal | Uplata za pretplatu je potvrđena |
| `pretplata_obnova` | Porudžbina za obnovu pretplate | Lokal | 3 dana pre isteka, ako je lokal uključio automatsku obnovu |
| `promo_novosti` | Promotivni imejl (novosti i ponude) | Radnik i lokal **samo uz saglasnost** | Kad administrator pokrene slanje – `smena_promo_mejl_posalji()` (modul [pravno/](../pravno/README.md)); uvek sa linkom za odjavu |

## WooCommerce imejlovi (nov nalog, lozinka, porudžbine)

Registraciju obrađuje WooCommerce, pa **imejl posle registracije šalje WooCommerce** („Account created“ – WooCommerce → Podešavanja → Imejlovi). Isto važi za promenu lozinke i porudžbine pretplate (na čekanju / u obradi / završena). Ti imejlovi idu preko istog SMTP dodatka.

Sajt je na engleskom (`en_US`), pa `mejlovi/inc/woocommerce.php` prevodi podrazumevane tekstove tih imejlova na srpski – **samo dok WooCommerce pravi imejl za kupca** (kuke `woocommerce_allow_switching_email_locale` / `woocommerce_allow_restoring_email_locale`), da se ne menjaju WooCommerce podešavanja ni imejlovi administratoru:

| Imejl | Naslov | Prevedeno |
|---|---|---|
| Nov nalog | „Tezgarenje: tvoj nalog je napravljen“ | zaglavlje, pozdrav, korisničko ime, sledeći korak (popuni profil), dodatni sadržaj |
| Promena lozinke | „Tezgarenje: promena lozinke“ | ceo tekst i dugme |
| Porudžbina na čekanju / u obradi / završena | „Tezgarenje: porudžbina čeka uplatu / primili smo tvoju porudžbinu / uplata je potvrđena“ | tekst, tabela (Usluga, Količina, Cena, Međuzbir, Ukupno, Način plaćanja), podaci za uplatu |

- Tekst koji administrator sam upiše u WooCommerce podešavanjima imejla ima prednost.
- Ime pošiljaoca: ako je u WooCommerce-u prazno → „Tezgarenje“. Oznaka valute je „RSD“ (WooCommerce podrazumevano piše „рсд“).
- Nov tekst za prevod: dodaj red u `smena_wc_mejl_prevodi()`.
- **Na produkciji:** WooCommerce → Podešavanja → Imejlovi → „From address“ = adresa na domenu (ista kao u SMTP dodatku), a WooCommerce → Podešavanja → Opšte → adresa prodavnice (prikazuje se u dnu imejla).

## Nov imejl

```php
smena_email( 'moj_novi_tip', $user->user_email, 'Tezgarenje: naslov', "Tekst.\n\nLink: " . $url, array( 'dugme' => array( 'Otvori', $url ) ) );
```

i dodaj ga u `smena_mejl_tipovi()` (`inc/tipovi.php`) ili filterom `smena_mejl_tipovi` – tada se pojavljuje na Tezgarenje → Imejlovi. Dodaj red i u tabelu iznad.

## Istorija

28. 12. 2026: WooCommerce imejlovi kupcu na srpskom (`inc/woocommerce.php`), nov imejl `promo_novosti` (saglasnost i odjava – modul `pravno/`).


Do 27. 12. 2026 stranica je imala i tabove „Slanje (server / SMTP / API)“ i „Podešavanja“ (format, pošiljalac, podnožje). Uklonjeni su – način slanja i pošiljaoca podešava SMTP dodatak.
