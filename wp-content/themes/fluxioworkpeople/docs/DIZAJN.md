# Dizajn sistem

> **22. decembar 2026 – brend paleta:** teget `#000B50` (zaglavlje, hero, tekst), plava `#1D6AE5` (tasteri, linkovi), žuta `#FFC729` (glavni pozivi na akciju, „Hitno“, zvezdice; tekst na žutoj je teget), svetloplava površina (`--secondary` #E8F0FD), svetlo žuti akcenat (`--accent` #FFF3CC). Kontejner je **1320 px**. Iste boje su u `theme.json` i u HTML šablonu imejlova (`mejlovi/inc/slanje.php`) – menjaju se na svim mestima. Komponente su u [`src/izgled.css`](../src/izgled.css).

Izgled je usklađen sa dizajnom iz `styles.css` / `example.html`: mobile first, zeleni ton, Manrope, zaobljene kartice sa mekom senkom i dugmad kao pilule.

## Gde se šta menja

| Šta | Fajl |
|---|---|
| **Boje, fontovi, radijusi, senke** (tokeni) | [`src/tokeni.css`](../src/tokeni.css) – blok `:root` |
| Komponente aplikacije (`.smena-card`, `.smena-btn`, `.smena-input`…) | [`src/tailwind.css`](../src/tailwind.css) |
| Informativne stranice (sekcije, koraci, CTA traka) | [`src/info.css`](../src/info.css) |
| Redizajn „jobi": hero, filteri/fioka, kartice, donja navigacija, kontrolna tabla | [`src/izgled.css`](../src/izgled.css) |
| Paleta i fontovi za blok editor | `theme.json` |

Posle svake izmene pokreni **`npm run build`**. Pravi `assets/css/smena.css` (sajt) i `assets/css/editor-info.css` (editor).

## Tokeni (iz dizajna)

| Token | Upotreba | Tailwind klasa |
|---|---|---|
| `--background` | pozadina stranice | `bg-background` |
| `--foreground` | osnovni tekst | `text-foreground` |
| `--card` | kartice, polja | `bg-card` |
| `--primary` / `--primary-foreground` | glavna dugmad, linkovi, aktivno | `bg-primary`, `text-primary-foreground` |
| `--secondary` | uvodne sekcije, tagovi, aktivni čip | `bg-secondary` |
| `--muted` / `--muted-foreground` | prigušene površine i tekst | `bg-muted`, `text-muted-foreground` |
| `--accent` | hover na sekundarnom dugmetu, isticanje na tamnom | `bg-accent` |
| `--highlight` | promo traka, bedž nepročitanih, zvezdice | `bg-highlight` |
| `--success` | poruka „sačuvano" | `bg-success` |
| `--warning` / `-foreground` / `-border` | upozorenja, zauzet dan | `bg-warning` |
| `--online` | zelena tačka „online" | `bg-online` |
| `--border`, `--input`, `--ring` | ivice, polja, fokus | `border-border`, `ring-ring` |
| `--radius` (1rem) | osnova svih radijusa | `rounded-2xl` = kartica |
| `shadow-soft`, `shadow-lift` | senka kartice, podizanje na hover | `shadow-soft` |

Fontovi su hostovani u temi (`assets/fonts/manrope`, `assets/fonts/bricolage`, latinica + latinica-ext za č, ć, š, ž, đ):
- **Manrope** je osnovni tekst (`font-sans`);
- **Bricolage Grotesque** je za naslove (`font-display`, automatski za h1–h3).

**Stari nazivi boja** iz prve verzije (`teal-900`, `grey-46`, `lime-200`, `gray-800`, `orange-50`…) preslikani su u `tokeni.css` na nove tokene. Zato svi ekrani koriste nov izgled bez prepisivanja. U novom kodu koristi semantičke nazive (`bg-primary`, `text-muted-foreground`…).

## Komponente

| Klasa | Izgled |
|---|---|
| `.smena-container` | širina do 74rem, razmak 20 px (mobilni) / 32 px |
| `.smena-card` | `rounded-2xl`, ivica, `bg-card`, `shadow-soft` |
| `.smena-btn` / `.smena-btn-outline` | pilula, visina 48 px, bold; `.smena-btn-sm` = 40 px |
| `.smena-input` | visina 48 px, `rounded-xl`, prsten fokusa |
| `.smena-label` | sitan bold natpis iznad polja |
| `.smena-kicker`, `.smena-section-title` | mali zeleni natpis velikim slovima |
| `.smena-h1` | Bricolage, bold, 30–36 px |
| `.smena-tag`, `.smena-pill`, `.smena-chip-check` | oznake i filteri |
| `.smena-logo-mark` | zeleni kvadratić sa priborom, blago zakošen (znak kad logo nije izabran) |
| `.smena-sajt-logo` | logo sajta iz Izgled → Prilagodi → Identitet sajta (`inc/logo.php`): visina 40 px (mobilni) / 48 px (računar), širina sama; otpremiti 2× veću sliku (visina 96 px, npr. 448 × 96) zbog retina ekrana |

## Razmaci (čitljivost)

- Ekrani: `py-8 md:py-12`. Informativne sekcije: `py-12 md:py-16`.
- Kartice: unutra `p-5 sm:p-6`, između kartica `gap-3 sm:gap-4 lg:gap-5`.
- Bočne kolone na desktopu: razmak `lg:gap-12`.
- Tekst: telo 16 px / 1.6, uvodni tekst 18 px / 2.

## Tamni režim

Tokeni su pripremljeni tako da tamni režim može da se doda kasnije: drugi skup vrednosti u bloku `.dark { … }` u `tokeni.css`, po uzoru na `styles.css`.


## Izgled jobi (2026-12)

| Deo | Gde | Napomena |
|---|---|---|
| Zaglavlje (tamno) | `header.php` | Poslovi · Radnici · Lokali + „Više" (Izgled → Meniji → Glavni meni); na mobilnom meni u fioci sleva. U kontrolnoj tabli se ne prikazuje. |
| Hero sa pretragom | `template-parts/hero.php` | naslov (serif), podnaslov, „Šta tražiš?" + zanimanje/tip lokala + „Traži" |
| Filteri | `template-parts/berza-filteri.php` | desktop: bočna kolona; **mobilni: fioka koja sa fade efektom ulazi sleva, 86% širine** (`.smena-fioka`), otvara je dugme „Filteri" |
| Polje za lozinku | `template-parts/polje-lozinka.php`, `.smena-lozinka` | dugme „oko“ desno u polju prikazuje/sakriva lozinku; „Ponovi lozinku“ se proverava odmah (`data-smena-potvrda`, `smena.js` odeljak 13) |
| Traka rezultata, paginacija | `partials/rezultati-traka.php`, `partials/pagination.php` | broj, sortiranje, numerisane strane „Prikazano 1–20 od N" |
| Kartice | `partials/card-oglas.php`, `card-radnik.php`, `card-lokal.php` | logo/fotografija: prava slika, **zamućena slika napravljena na serveru** (radnik bez pretplate – original se ne šalje) ili placeholder krug u boji sa inicijalima (`smena_logo_html()`) |
| Lokali | `archive-poslodavac.php`, stranica `/lokali/` | broj aktivnih oglasa (oznaka sa pulsirajućom tačkom), sortiranje po broju oglasa |
| Oznaka vrste | `partials/vrsta-oznaka.php` | zeleno: više smena, sezona; crveno: jedna smena, događaj, part-time |
| Poziv na akciju + podnožje | `footer.php` | |
| Donja navigacija | `footer.php`, `smena_nav_items()` | po ulozi; aktivna stavka = tamna pilula sa ikonicom u limeti; poslodavac ima „Objavi" u sredini |
| Kontrolna tabla | modul [`dashboard/`](../dashboard/README.md) | bočni meni po ulozi, gornja traka, statistike, tabele |

| Prikaz mreža/lista | `smena_prikaz()`, `smena_prikaz_klase()` (`inc/ui.php`), kartice sa `$prikaz = 'lista'` | izbor se pamti u kolačiću `smena_prikaz`; mobilni: jedna kartica u redu |
| Čet | `chat/views/poruke.php` + `.smena-chat-*`, `.smena-oblacic`, `.smena-razgovor` | sanduče + razgovor, oblačići, razdelnici dana |
| Profil radnika/lokala | `single-radnik.php`, `single-poslodavac.php`, `template-parts/profil-hero.php` | `.smena-okvir` (naslov na ivici), `.smena-vremeplov`, `.smena-profil-panel`, `.smena-skrati` („Prikaži još" na mobilnom), `.smena-slajder` (ocene) |
| Naziv i firma | `SMENA_NAZIV`, `SMENA_FIRMA` u `functions.php` | logo, podnožje, imejlovi |

**Ista navigacija na svim stranicama:** tamno zaglavlje + donji meni se prikazuju svuda, i u kontrolnoj tabli.

**Pažnja:** u PHP ekranima koji idu kroz sadržaj stranice ne koristiti Tailwind klase sa `&` (npr. `[&>a]:…`) – WordPress ih menja (texturize) i kvari HTML. Za takve slučajeve napiši pravilo u `src/izgled.css`.
