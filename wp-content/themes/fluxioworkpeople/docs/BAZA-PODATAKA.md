# Baza podataka – meta tabele i funkcije za rad

Podaci aplikacije se **ne čuvaju u `wp_postmeta`**. Svaki tip podataka ima svoju tabelu
iste strukture kao `wp_postmeta` (ključ/vrednost), pa se nova polja dodaju bez menjanja baze.

Kod: [`inc/meta-tabele.php`](../inc/meta-tabele.php)

---

## 1. Tabele

| Tabela | Kolona ID | Podaci |
|---|---|---|
| `wp_smena_radnik_meta` | `radnik_id` | dosije radnika: telefon, grad, zanimanje, specijalizacije, dani dostupnosti, prosek… |
| `wp_smena_poslodavac_meta` | `poslodavac_id` | profil lokala: tip lokala, adresa, pretplata_do, prosek… |
| `wp_smena_oglas_meta` | `oglas_id` | oglas/smena: datum, vreme, naknada, poslodavac_id, prosek (kopija ocene lokala)… |
| `wp_smena_prijava_meta` | `prijava_id` | prijava/poziv: status, radnik_id, poslodavac_id, oglas_id, potvrde… |
| `wp_smena_ocena_meta` | `ocena_id` | ocena: od_id, za_id, ocena, prijava_id |
| `wp_smena_poruka_meta` | `poruka_id` | poruka u četu: radnik_id, poslodavac_id, od, procitano |

Struktura svake tabele (isto kao `wp_postmeta`):

```sql
meta_id     bigint unsigned  AUTO_INCREMENT  PRIMARY KEY
{tip}_id    bigint unsigned  – ID posta iz wp_posts           INDEX
meta_key    varchar(255)     – naziv polja, npr. "grad"       INDEX(191)
meta_value  longtext         – vrednost (nizovi serijalizovani) INDEX kljuc_vrednost(meta_key, meta_value(32))
```

**Šta ostaje u `wp_posts`:** naslov (ime radnika / naziv lokala / naziv smene), opis, status (objavljen/nacrt),
autor (nalog korisnika), datum, istaknuta slika (`_thumbnail_id` ostaje u wp_postmeta – to je WordPress jezgro).

**Šta ostaje u drugim tabelama:**
- `wp_usermeta`: `smena_profile_id` (veza korisnik → profil), `smena_uvoz`.
- `wp_postmeta`: samo `_smena_paket` na WooCommerce proizvodima (proizvodi nisu tip aplikacije).
- WooCommerce porudžbine: `_smena_aktivirano`.
- **`wp_smena_dostupnost`**: slobodni termini radnika (datum + vreme od–do). To je obična tabela sa kolonama, a ne ključ/vrednost, jer se pretražuje po opsegu vremena. Opis je u [RADNIK-DOSTUPNOST.md](RADNIK-DOSTUPNOST.md).

### Pravila čuvanja

- Ključevi su **bez prefiksa**: `grad`, ne `_smena_grad`.
- **Liste izbora su TAKSONOMIJE** (WordPress pojmovi), a ne meta vrednosti – vidi odeljak 1a.
- Ostale liste (npr. `dnevnice`, `duznosti`) = **jedan red**, serijalizovan niz.
- Dostupnost radnika više nije u meta tabeli (stari ključ `dan`), nego u tabeli `wp_smena_dostupnost`.
- Datumi: `YYYY-MM-DD`, vreme: `HH:MM`, brojevi kao brojevi.

## 1a. Taksonomije (liste izbora) – `inc/taksonomije.php`

| Taksonomija | Tipovi sadržaja | Polje u formi | Javna adresa |
|---|---|---|---|
| `zanimanje` | radnik, oglas | `zanimanje` (više) | `/zanimanje/{slug}/` – berza poslova za to zanimanje |
| `specijalnost` (hijerarhijska: grupa → specijalnost) | radnik | `specijalizacije` (više) | – |
| `tip_lokala` | poslodavac, oglas, radnik | `tip_lokala` (lokal i oglas: jedan; radnik: više) | `/tip-lokala/{slug}/` – lista lokala |
| `angazovanje` | oglas, radnik | oglas `vrsta` (jedan), radnik `angazovanja` (više) | – |
| `doba_dana` | radnik | `doba` (više) | – |

- Veze post ↔ pojam su u standardnim tabelama `wp_term_relationships` / `wp_term_taxonomy` / `wp_terms` (indeksirane – podnose veliki broj zapisa).
- **Kod se ne menja:** `smena_meta( $id, 'zanimanje' )` vraća slugove pojmova, a `smena_update_meta( $id, 'zanimanje', [ 'konobar' ] )` postavlja pojmove (`wp_set_object_terms`). Upisuju se samo **postojeći** pojmovi.
- **Opcije** u formama i filterima (`smena_zanimanja()`, `smena_tipovi_lokala()`…) se čitaju iz pojmova → novo zanimanje se dodaje u administraciji (Radnici → Zanimanja), bez koda.
- **Ključ = slug pojma.** Naziv se menja slobodno; slug ne menjaj (po njemu su vezane dnevnice po zanimanju i linkovi filtera).
- Zanimanje ima term meta **`grupe`** (slugovi grupa specijalnosti) – polje „Grupe specijalnosti“ na ekranu zanimanja.
- Pretraga: `tax_query` (`smena_tax_uslov( 'zanimanje', [ 'konobar', 'sanker' ] )`), ne meta upit.
- Jednokratni prenos (opcija `smena_taksonomije_v1`): podrazumevani pojmovi + postojeće vrednosti iz meta tabela u pojmove; stari meta redovi tih polja se brišu.

## 2. Instalacija i prenos podataka

Automatski, pri prvom učitavanju teme (`after_setup_theme` → `smena_meta_instaliraj()`):
1. `smena_meta_napravi_tabele()` – pravi tabele (dbDelta, bezbedno za ponavljanje).
2. `smena_meta_migriraj()` – prebacuje stare `_smena_*` redove iz `wp_postmeta` u nove tabele i briše ih iz `wp_postmeta`.
3. Upisuje opciju `smena_db_verzija`.

**Promena strukture tabele:** izmeni SQL u `smena_meta_napravi_tabele()` i povećaj `SMENA_DB_VERZIJA` – sve se pokreće samo.

**Novi tip podataka** (npr. `faktura`): registruj CPT i dodaj ga u `smena_meta_tipovi()`. Tabela `wp_smena_faktura_meta` se pravi sama posle povećanja `SMENA_DB_VERZIJA`.

**Brisanje posta** briše i sve njegove redove iz meta tabele (hook `deleted_post`).

## 3. Funkcije za čitanje i upis

Koristi **samo** ove funkcije – one same biraju pravu tabelu po tipu posta.
Za postove koji nisu deo aplikacije (strane, proizvodi) koriste `wp_postmeta` sa prefiksom `_smena_`.

| Funkcija | Šta radi | Primer |
|---|---|---|
| `smena_meta( $id, $kljuc, $default = '' )` | jedna vrednost (ili `$default` ako je prazno) | `smena_meta( $radnik_id, 'grad' )` |
| `smena_update_meta( $id, $kljuc, $vrednost )` | upiši/zameni vrednost (niz se serijalizuje) | `smena_update_meta( $oglas_id, 'popunjen', 1 )` |
| `smena_add_meta( $id, $kljuc, $vrednost )` | dodaj još jedan red sa istim ključem | `smena_add_meta( $radnik_id, 'dan', '2026-12-20' )` |
| `smena_meta_lista( $id, $kljuc )` | sve vrednosti ključa kao niz | `smena_meta_lista( $radnik_id, 'dan' )` |
| `smena_delete_meta( $id, $kljuc, $vrednost = '' )` | obriši ključ ili samo jedan red | `smena_delete_meta( $radnik_id, 'dan', '2026-12-20' )` |
| `smena_meta_sve( $id )` | svi podaci posta kao niz `kljuc => vrednost` | `smena_meta_sve( $oglas_id )` |
| `smena_meta_ucitaj( $tip, $ids )` | učitaj podatke za više postova jednim upitom | `smena_meta_ucitaj( 'radnik', $ids )` |

Pomoćne:

| Funkcija | Vraća |
|---|---|
| `smena_meta_tipovi()` | `[ 'radnik', 'poslodavac', 'oglas', 'prijava', 'ocena', 'poruka' ]` |
| `smena_meta_tip( $id_ili_tip )` | meta tip posta ili `''` ako post nije deo aplikacije |
| `smena_meta_tabela( $tip )` | `wp_smena_{tip}_meta` |
| `smena_meta_kolona( $tip )` | `{tip}_id` |

Keširanje radi automatski (WordPress object cache, grupa `{tip}_meta`). Posle svakog upita nad postovima
aplikacije svi njihovi meta podaci se učitavaju **jednim** upitom (filter `the_posts`) – berza sa 20 kartica = 2 SQL upita.

## 4. Pretraga: `smena_upit()`

`WP_Query` sam po sebi pretražuje samo `wp_postmeta`. Zato se za pretragu po našim tabelama koristi:

```php
smena_upit( $args )      // vraća WP_Query
smena_upit_ids( $args )  // vraća niz ID-jeva (bez straničenja, ako nije zadato posts_per_page)
```

Argumenti su isti kao za `WP_Query`, plus:

- **`meta`** – uslovi u `WP_Meta_Query` formatu (ključevi bez prefiksa). Podržano sve: `compare` (`=`, `!=`, `LIKE`, `IN`, `BETWEEN`, `EXISTS`, `NOT EXISTS`…), `type` (`DATE`, `NUMERIC`, `DECIMAL(3,2)`…), `relation` (`AND`/`OR`), ugnježdeni uslovi i **imenovani uslovi**.
- **`orderby`** (niz) – imena uslova iz `meta` i `date`, `title`, `ID`.

```php
// Berza radnika: kuvari iz Beograda, dostupni ove nedelje, sortirani po oceni.
$q = smena_upit( array(
	'post_type'      => 'radnik',
	'post_status'    => 'publish',
	'posts_per_page' => 20,
	'paged'          => 1,
	'meta'           => array(
		'relation' => 'AND',
		'ocena'    => array( 'key' => 'prosek', 'type' => 'DECIMAL(3,2)' ),          // imenovan → za sortiranje
		array( 'key' => 'grad', 'value' => 'Beograd', 'compare' => 'LIKE' ),
		array( 'key' => 'dan', 'value' => smena_period_dates( 'nedelja' ), 'compare' => 'IN' ),
	),
	'tax_query'      => array( smena_tax_uslov( 'zanimanje', array( 'kuvar' ) ) ), // Zanimanje je taksonomija.
	'orderby'        => array( 'ocena' => 'DESC', 'date' => 'DESC' ),
) );
foreach ( $q->posts as $post ) { … }   // $q->found_posts, $q->max_num_pages za straničenje

// Svi ID-jevi oglasa jednog poslodavca.
$ids = smena_upit_ids( array(
	'post_type' => 'oglas',
	'post_status' => 'any',
	'meta' => array( array( 'key' => 'poslodavac_id', 'value' => $poslodavac_id ) ),
) );
```

Kako radi: `smena_upit()` uključuje filter `posts_clauses`, koji pravi `JOIN` na pravu meta tabelu
(`WP_Meta_Query::get_sql()` sa našim meta tipom), dodaje `WHERE`, `GROUP BY ID` (da više redova `dan` ne duplira post)
i `ORDER BY CAST(… AS tip)` za imenovane uslove.

### Gotove funkcije za upite (koriste `smena_upit`)

| Funkcija | Fajl |
|---|---|
| `smena_berza_radnika_query( $filteri, $strana )` | inc/cpt-radnik.php |
| `smena_berza_poslova_query( $filteri, $strana )` | inc/cpt-oglas.php |
| `smena_oglasi_poslodavca( $poslodavac_id, $status )` | inc/cpt-oglas.php |
| `smena_get_prijave( [ oglas_id, radnik_id, poslodavac_id, tip, status ] )` | inc/cpt-prijava.php |
| `smena_ocene_za( $profil_id, $limit )` | inc/cpt-ocena.php |
| `smena_get_poruke( $radnik_id, $poslodavac_id )`, `smena_get_razgovori( $profil_id, $uloga )` | inc/cpt-poruka.php |

## 5. Dodavanje novog polja

1. Dodaj red u `smena_fields()` u `inc/fields.php` (npr. `'vozacka' => array( 'label' => 'Vozačka dozvola', 'type' => 'checkbox' )`).
2. Gotovo – polje se pojavljuje u adminu i formi, čuva se kao `meta_key = 'vozacka'` u tabeli tog tipa i može da se koristi u `smena_upit()`.

Struktura baze se **ne menja**.

Nova **lista izbora** (npr. „Jezici“ kao čipovi): dodaj taksonomiju u `smena_taksonomije()` i polje u `smena_tax_polja()` (`inc/taksonomije.php`), pa polje tipa `checkboxes` sa `'options' => smena_tax_opcije( 'jezik' )` u `smena_fields()`.

## 6. Direktan SQL (za izveštaje)

```sql
-- Broj radnika po zanimanju
SELECT t.slug AS zanimanje, COUNT(*) AS radnika
FROM wp_term_relationships tr
JOIN wp_term_taxonomy tt ON tt.term_taxonomy_id = tr.term_taxonomy_id AND tt.taxonomy = 'zanimanje'
JOIN wp_terms t ON t.term_id = tt.term_id
JOIN wp_posts p ON p.ID = tr.object_id AND p.post_type = 'radnik'
GROUP BY t.slug;

-- Poslodavci sa aktivnom pretplatom
SELECT p.ID, p.post_title, m.meta_value AS do
FROM wp_posts p JOIN wp_smena_poslodavac_meta m ON m.poslodavac_id = p.ID AND m.meta_key = 'pretplata_do'
WHERE m.meta_value >= CURDATE();
```
