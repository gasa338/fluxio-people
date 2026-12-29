# Promo period

Upravlja se iz admina: **Smena → Promo period** (meni levo) i sa vidžeta **„Smena – promo i pretplate"** na kontrolnoj tabli.
Kod: [`inc/promo.php`](../inc/promo.php).

---

## 1. Dve vrste promo-a

### Globalni promo (lansiranje, kampanje)

Dok traje:
- **svi poslodavci** imaju sve opcije pretplate besplatno: fotografije, kontakti i dnevnice radnika, objava oglasa, pozivi i čet;
- **radnici** besplatno uključuju oznaku „traži posao" (na 7 dana, ponovo kad istekne).

Kako radi:
- U profile se ne upisuje ništa. Aplikacija proverava da li je promo aktivan, pa se posle isteka sve vraća samo.
- Ako poslodavac **plati tokom promo-a**, plaćeni mesec počinje tek **posle kraja promo-a**, pa ne gubi nijedan dan.
- **5 dana pre kraja** poslodavci bez plaćene pretplate dobijaju imejl da promo ističe (`SMENA_PODSETNIK_DANA`).
- Na vrhu sajta je zelena **traka sa porukom**, npr. „Promo period: sve opcije su besplatne do 31. januar 2027. Detalji". Prazna poruka znači da trake nema.

Podešavanja:

| Polje | Opis |
|---|---|
| Uključen | glavni prekidač |
| Period od–do | prazno „od" = odmah; prazno „do" = dok se ne isključi |
| Važi za | poslodavce i/ili radnike |
| Poruka na sajtu | tekst trake, uz koji se automatski dodaje „do [datum]" |

### Promo za nove korisnike (stalna ponuda)

Svaki **nov nalog** pri registraciji dobija:
- **poslodavac:** N dana pretplate (podrazumevano 30). Na sajtu piše „Probni period do …", a u statistici se vodi kao „probni period";
- **radnik:** N dana oznake „traži posao" (podrazumevano 7).

Opciono se zadaje **period registracija od–do**, npr. samo za registracije u januaru.
Kad probni period istekne, stiže uobičajeni podsetnik za pretplatu.

Probni period dobijaju samo nalozi napravljeni kroz registraciju na sajtu, a ne nalozi iz bulk uvoza.

## 2. Preporuka za lansiranje

1. **Globalni promo: uključen**, period od dana lansiranja do npr. +60 dana, za poslodavce i radnike, sa porukom.
2. **Promo za nove korisnike: uključen**, poslodavac 30 dana, radnik 7 dana. Kada globalni promo istekne, novi korisnici i dalje dobijaju probni period.
3. Prati vidžet na kontrolnoj tabli: broj poslodavaca, radnika, oglasa, plaćenih pretplata i probnih perioda.

## 3. Vidžet na kontrolnoj tabli

- Stanje oba promo-a (🟢 aktivan / 🟡 počinje / ⚪ isključen ili istekao).
- Brojevi: poslodavci, radnici, oglasi, plaćene pretplate, probni periodi, novi profili za 30 dana.
- **Brzi prekidač** „Uključi / Isključi globalni promo". Ako je stari period već istekao, ponovno uključivanje traje do isključenja.
- Link „Sva podešavanja →".

## 4. Pojedinačni korisnik

Poslodavci → izmeni → **„Pretplata aktivna do"**: ručno produženje ili poklon.

## 5. Funkcije i kuke

| Funkcija | Opis |
|---|---|
| `smena_promo()` | sva podešavanja (opcija `smena_promo`) |
| `smena_promo_globalni_aktivan( 'poslodavac' \| 'radnik' )` | da li globalni promo sada važi za ulogu |
| `smena_promo_novi_aktivan()` | da li važi promo za nove korisnike |
| `smena_promo_do_tekst()` | „do 31. januar 2027" ili „do daljeg" |
| `smena_promo_statistika()` | brojevi za admin |
| `smena_pretplata_status( $poslodavac_id )` | tekst za prikaz: promo / probni / plaćena / nije aktivna |
| `smena_aktiviraj_pretplatu( $id, $dana, $izvor )` | `$izvor` = `'uplata'` ili `'promo'` (meta `pretplata_izvor`) |

| Kuka | Kada |
|---|---|
| `smena_registrovan( $user_id, $profile_id, $uloga )` | posle registracije (koristi je promo za nove korisnike) |
| `smena_promo_sacuvan( $novo, $staro )` | posle čuvanja promo podešavanja |

Gde promo utiče na aplikaciju: `smena_ima_pretplatu()` vraća `true` tokom globalnog promo-a. Sve provere pristupa koriste tu funkciju (kontakti radnika, objava oglasa, pozivi, čet), pa ništa drugo nije trebalo menjati.
