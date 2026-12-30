# Modul AKTIVNOSTI – Prijave i pozivi (administracija)

Administrator na jednom mestu vidi **sve prijave** (radnik → oglas) i **sve pozive** (lokal → radnik): ko se gde prijavio,
ko je koga pozvao, dokle je dogovor stigao i šta se usput dešavalo. Svakom prijavom može da **upravlja** – u bilo kom statusu,
i kada su obe strane već potvrdile (npr. opravdan razlog: bolest, kvar u lokalu, greška u oznaci).

Meni: **Tezgarenje → Prijave i pozivi** (broj pored naziva = koliko čeka odgovor ili je u dogovoru) i vidžet na **Kontrolnoj tabli** WordPress-a.

## Fajlovi

| Fajl | Šta radi |
|---|---|
| `aktivnosti/aktivnosti.php` | učitavanje modula, meni, vidžet, preusmeravanje sa starog ekrana CPT-a `prijava` |
| `aktivnosti/inc/upit.php` | oznake statusa (boje), brojevi po statusu, filteri iz adrese, upit za listu, „tok događaja“, poslednje promene |
| `aktivnosti/inc/upravljanje.php` | `smena_akt_promeni_status()` – izmena od strane administratora (penali, brojači, oglas, obaveštenja, zapis) + obrada forme |
| `aktivnosti/views/lista.php` | lista: kartice sa brojevima, kartice po statusu, filteri, tabela, stranice |
| `aktivnosti/views/detalji.php` | jedna prijava: podaci, tok događaja, poslednje poruke u četu, forma „Upravljanje“ |
| `aktivnosti/views/vidzet.php` | vidžet na Kontrolnoj tabli: brojevi + poslednjih 8 promena |

## Lista

- **Kartice:** čeka odgovor, dogovor u toku, potvrđene predstojeće smene, otkazano + nedolazak.
- **Statusi** (iznad tabele): sve, čeka, dogovor, potvrđeno, završeno, odbijeno, povučeno, otkazano, nedolazak – sa brojem.
- **Filteri:** vrsta (prijava / poziv), datum smene od–do, pretraga po imenu radnika, nazivu lokala, nazivu oglasa ili broju prijave.
- **Tabela:** broj, vrsta, radnik, lokal, smena (datum, vreme, „prošla“), cena, status, kada je poslato i poslednja promena. 30 po strani.

## Detalji prijave (`?page=smena-aktivnosti&prijava=ID`)

- **Podaci:** obe strane (profil, uređivanje, imejl, pouzdanost, oznaka „ograničen nalog“), smena i slobodna mesta, cena (dogovorena ili iz oglasa), poruka uz prijavu, potvrde obe strane, ocene, razlog otkazivanja i upisan penal.
- **Tok događaja:** sve promene iz istorije naloga (`wp_smena_istorija`) + izmene administratora (crvena tačka), po vremenu.
- **Čet:** poslednjih 30 poruka razgovora za tu smenu.

## Upravljanje

Forma traži **novi status** i **razlog** (obavezan). Šta se dešava (`smena_akt_promeni_status()`):

| Novi status | Posledice |
|---|---|
| **Otkazano** | bira se *ko otkazuje*: **administrator** = opravdan razlog, **bez penala**; **radnik** ili **lokal** = penal toj strani (`otkazivanja` +1). Mesto na oglasu se oslobađa, oglas se ponovo otvara. |
| **Nedolazak** | kvačica „Upiši penal radniku“ (`nedolasci` +1); bez kvačice = opravdan nedolazak. |
| **Potvrđeno** | obe potvrde se upisuju, mesto se zauzima; kad se popune sva mesta, ostale otvorene prijave se zatvaraju same. |
| **Završena** | obe potvrde, brojač završenih smena +1 kod obe strane, otvara se ocenjivanje. |
| **Čeka / dogovor / odbijeno / povučeno** | mesto se oslobađa; za „čeka“ se brišu i potvrde obe strane. |

- **Poništi penal:** ako je zbog ove prijave već upisan penal (otkazivanje ili nedolazak), nudi se kvačica (podrazumevano uključena) – brojač se vraća za 1.
- Brojač završenih smena se ispravlja i kad se završena smena vrati u drugi status.
- **Obaveštenje:** sistemska poruka u četu obema stranama („Administrator Tezgarenja: Potvrđeno → Otkazano (smena „…“). Razlog: …“); ko nije u aplikaciji dobija imejl „promena u dogovoru“ (najviše jednom u 15 min).
- **Zapis:** izmena se pamti u polju `admin_izmene` (JSON: vreme, administrator, stari i novi status, razlog, penal) i u **Istoriji** naloga obe strane (vrsta `admin_izmena`, oznaka „!“).
- Kuka za proširenja: `do_action( 'smena_akt_status_promenjen', $id, $stari, $novi, $razlog )`.
- Pravo pristupa: `manage_options`; forma je zaštićena nonce-om `smena_akt_status_{ID}`.

## Stari ekran

Podrazumevani WordPress ekran CPT-a `prijava` je sklonjen iz menija; `edit.php?post_type=prijava` i uređivanje jedne prijave
preusmeravaju na ovaj modul. Stari meta box „Detalji“ (ručna izmena statusa bez penala i obaveštenja) je uklonjen iz `inc/cpt-prijava.php`.
