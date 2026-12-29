# Modul WHATSAPP

Kad korisnik dobije poruku u četu, a **nije u aplikaciji**, osim imejla dobija i **WhatsApp obaveštenje**. Važe ista pravila kao za imejl: najviše jedno obaveštenje u 15 minuta po razgovoru.

Poruke se šalju preko zvaničnog **WhatsApp Business Cloud API-ja (Meta)**.

## Kako radi

1. **Administrator** (Tezgarenje → **WhatsApp**) unese Meta podatke, uključi slanje i pošalje probnu poruku.
2. **Korisnik** (radnik ili lokal) u profilu uključi „Obaveštenja o novim porukama i na WhatsApp“. Polje se vidi tek kad je slanje uključeno, a poruka ide na broj telefona iz profila.
3. Čet pri novoj poruci okida akciju `smena_cet_van_aplikacije` (`chat/inc/obavestenja.php`), a modul tada šalje šablon.

Brojevi se pretvaraju u međunarodni oblik: `064 123 4567` → `381641234567`.

## Podešavanje u Meta Business-u (jednom)

1. business.facebook.com: poslovni nalog firme i potvrda firme (Business verification).
2. developers.facebook.com: aplikacija tipa „Business“, pa proizvod **WhatsApp**.
3. Broj sa kog se šalje (ne sme biti aktivan u običnoj WhatsApp aplikaciji) daje **Phone number ID**.
4. System user, pa **trajni token** sa dozvolama `whatsapp_business_messaging` i `whatsapp_business_management`.
5. Šablon poruke za koji se čeka Meta odobrenje:
   - ime: `nova_poruka`
   - kategorija: **Utility**
   - jezik: **Serbian (sr)**
   - tekst: `Imaš novu poruku na Tezgarenju od {{1}}. Odgovori ovde: {{2}}`
6. Unesi podatke u Tezgarenje → WhatsApp, uključi slanje i pošalji probnu poruku.

**Cena:** Meta naplaćuje šablonske poruke po poruci, po svom cenovniku za zemlju primaoca.

## Fajlovi

| Fajl | Namena |
|---|---|
| `inc/slanje.php` | `smena_wa_posalji()`, `smena_wa_broj()`, dnevnik (poslednjih 200, broj delimično sakriven), veza sa četom, polje u profilu (filter `smena_fields`) |
| `inc/admin.php` | stranica u administraciji: uputstvo, podešavanja, probna poruka, dnevnik |

Opcije: `smena_whatsapp` (podešavanja; token se ne prikazuje ponovo), `smena_wa_dnevnik`. Meta polje profila: `whatsapp` = 1.
