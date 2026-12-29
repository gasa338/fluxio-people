# Oglas i profil lokala

Kod: [`inc/cpt-oglas.php`](../inc/cpt-oglas.php) (`smena_oglas_sync_poslodavac`), [`views/partials/lokal-kratko.php`](../views/partials/lokal-kratko.php).

## Podaci lokala se unose jednom

Poslodavac u **profilu lokala** popunjava:
- **tip lokala** (restoran, kafić, bar…);
- **tip kuhinje** (npr. riblja, mediteranska);
- **šank i pića** (npr. koktel bar, craft pivo, vinska karta);
- uobičajene događaje, adresu i opis.

Oglas ih **ne traži ponovo**. Kada se oglas objavi, tip lokala, kuhinja i šank se automatski kopiraju na oglas.
U formi oglasa poslodavac vidi te podatke, uz link „Izmeni profil lokala".

| Šta se desi | Rezultat |
|---|---|
| Nov oglas (dobija poslodavca) | oglas preuzima tip lokala, kuhinju i šank sa profila |
| Poslodavac promeni profil | svi njegovi oglasi (i nacrti) odmah dobijaju nove podatke |
| Neko pošalje drugi tip lokala kroz formu oglasa | ignoriše se, važi profil |

Kopija na oglasu postoji zbog pretrage i filtera na berzi poslova. Polja na oglasu su u adminu označena kao „(sa profila lokala)".
Koja polja se prenose određuje `smena_oglas_polja_lokala()`.

## Na oglasu: kratko o lokalu

Odmah ispod naslova oglasa je kartica **„O lokalu"**:
- logo, naziv, tip lokala i grad;
- ocena radnika (zvezdica, prosek i broj ocena);
- kuhinja, šank i pića, događaji, pouzdanost (završene smene, otkazivanja);
- dva reda opisa;
- link **„Ceo profil lokala i sve ocene →"** za detaljan pregled.

## Pronađi radnike za oglas

Vlasnik oglasa ima dugme **„Pronađi slobodne radnike za ovu smenu"**. Ono otvara berzu radnika filtriranu po zanimanju, datumu, radnom vremenu i gradu oglasa, i ne prikazuje radnike koji su tog dana zauzeti.
