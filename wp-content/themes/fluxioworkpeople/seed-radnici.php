<?php
/**
 * Seed skripta: kreira 50 radnika (WP user + radnik CPT) sa jedinstvenim lozinkama.
 *
 * USAGE: /seed-radnici.php?key=promeni-ovaj-kljuc
 * OBAVEZNO OBRISATI FAJL NAKON IZVRSAVANJA!
 */

// ====== ZASTITA ======
define('SEED_KEY', 'promeni-ovaj-kljuc-12345'); // <-- PROMENI OVO
if (!isset($_GET['key']) || $_GET['key'] !== SEED_KEY) {
    http_response_code(403);
    die('Forbidden');
}

// ====== BOOTSTRAP WP ======
require_once __DIR__ . '/wp-load.php';

// Podigni limit za skriptu
@set_time_limit(600);
@ini_set('memory_limit', '512M');

header('Content-Type: text/plain; charset=utf-8');

// ====== POMOCNE FUNKCIJE ======

/**
 * Generise random lozinku (12 karaktera, bez ambiguous znakova).
 */
function seed_random_password($len = 12) {
    $chars = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789!@#$';
    $out = '';
    for ($i = 0; $i < $len; $i++) {
        $out .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return $out;
}

/**
 * Normalizuje ime u slug (bez dijakritika).
 */
function seed_slugify($text) {
    $text = remove_accents($text);
    $text = strtolower($text);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    return trim($text, '-');
}

/**
 * Konvertuje niz u PHP serialized format za array meta.
 */
function seed_serialize_array($arr) {
    return serialize(array_values($arr));
}

// ====== DEFINICIJE 50 RADNIKA ======
// Format: ime, email, telefon, grad, adresa, radius, zanimanje,
// specijalizacije[], iskustvo, vestine, jezici, dnevnica,
// tip_lokala[], doba[], zive_svirke, dani[], sati, angazovanja[],
// prosek, broj_ocena, zavrsene, nedolasci, otkazivanja

$radnici = [

    // 1
    [
        'ime' => 'Dragan Mojsilovic',
        'email' => 'dragan.mojsilovic87@gmail.cmo',
        'telefon' => '+3816695922',
        'grad' => 'Beograd, Bežanijska kosa',
        'adresa' => 'Marka Čelebonovica 1',
        'radius' => 10,
        'zanimanje' => 'barmen',
        'specijalizacije' => ['sanker', 'barista', 'kokteli', 'latte-art'],
        'iskustvo' => 12,
        'vestine' => 'Jedan nalog – jedan uređaj. Prijava na drugom uređaju odjavljuje prethodnu sesiju.',
        'jezici' => 'Srpski, Engleski',
        'dnevnica' => 6000,
        'tip_lokala' => ['restoran', 'kafic', 'klub', 'sala'],
        'doba' => ['dan', 'noc'],
        'zive_svirke' => 'da',
        'dani' => ['2026-12-06', '2026-12-12', '2026-12-13', '2026-12-19', '2026-12-20', '2026-12-26', '2026-12-27', '2027-01-02', '2027-01-03', '2027-01-09'],
        'sati' => '18:00-02:00',
        'angazovanja' => ['dogadjaj', 'smena'],
        'prosek' => 0,
        'broj_ocena' => 0,
        'zavrsene' => 0,
        'nedolasci' => 0,
        'otkazivanja' => 0,
    ],

    // 2
    [
        'ime' => 'Marko Petrović',
        'email' => 'marko.petrovic@example.com',
        'telefon' => '+381641112233',
        'grad' => 'Beograd, Vračar',
        'adresa' => 'Njegoševa 12',
        'radius' => 15,
        'zanimanje' => 'konobar',
        'specijalizacije' => ['posluzivanje', 'vino-knowledge'],
        'iskustvo' => 5,
        'vestine' => 'Posluživanje, poznavanje vina, rad pod pritiskom',
        'jezici' => 'Srpski, Engleski, Nemački',
        'dnevnica' => 5000,
        'tip_lokala' => ['restoran', 'kafic'],
        'doba' => ['dan'],
        'zive_svirke' => 'ne',
        'dani' => ['2026-12-07', '2026-12-08', '2026-12-14', '2026-12-15'],
        'sati' => '10:00-18:00',
        'angazovanja' => ['smena', 'dogadjaj'],
        'prosek' => 4.8, 'broj_ocena' => 12, 'zavrsene' => 15, 'nedolasci' => 0, 'otkazivanja' => 1,
    ],

    // 3
    [
        'ime' => 'Jelena Nikolić',
        'email' => 'jelena.nikolic@example.com',
        'telefon' => '+381652223344',
        'grad' => 'Novi Sad, Centar',
        'adresa' => 'Zmaj Jovina 5',
        'radius' => 20,
        'zanimanje' => 'barista',
        'specijalizacije' => ['barista', 'latte-art', 'espresso'],
        'iskustvo' => 7,
        'vestine' => 'Latte art, espresso, upravljanje kafićem',
        'jezici' => 'Srpski, Engleski, Mađarski',
        'dnevnica' => 4500,
        'tip_lokala' => ['kafic'],
        'doba' => ['dan'],
        'zive_svirke' => 'ne',
        'dani' => ['2026-12-09', '2026-12-10', '2026-12-16'],
        'sati' => '08:00-16:00',
        'angazovanja' => ['smena'],
        'prosek' => 5.0, 'broj_ocena' => 8, 'zavrsene' => 8, 'nedolasci' => 0, 'otkazivanja' => 0,
    ],

    // 4
    [
        'ime' => 'Nikola Jovanović',
        'email' => 'nikola.jovanovic@example.com',
        'telefon' => '+381633334455',
        'grad' => 'Beograd, Novi Beograd',
        'adresa' => 'Bulevar Mihajla Pupina 3',
        'radius' => 25,
        'zanimanje' => 'sanker',
        'specijalizacije' => ['sanker', 'kokteli'],
        'iskustvo' => 10,
        'vestine' => 'Miksologija, kokteli, brzo posluživanje',
        'jezici' => 'Srpski, Engleski, Ruski',
        'dnevnica' => 7000,
        'tip_lokala' => ['klub', 'sala'],
        'doba' => ['noc'],
        'zive_svirke' => 'da',
        'dani' => ['2026-12-11', '2026-12-12', '2026-12-18', '2026-12-19'],
        'sati' => '20:00-04:00',
        'angazovanja' => ['dogadjaj', 'smena'],
        'prosek' => 4.5, 'broj_ocena' => 22, 'zavrsene' => 25, 'nedolasci' => 1, 'otkazivanja' => 2,
    ],

    // 5
    [
        'ime' => 'Milica Stojanović',
        'email' => 'milica.stojanovic@example.com',
        'telefon' => '+381664445566',
        'grad' => 'Niš, Centar',
        'adresa' => 'Obrenovićeva 8',
        'radius' => 12,
        'zanimanje' => 'konobar',
        'specijalizacije' => ['posluzivanje', 'kasa'],
        'iskustvo' => 6,
        'vestine' => 'Posluživanje, rad na kasi, komunikacija',
        'jezici' => 'Srpski, Engleski',
        'dnevnica' => 4800,
        'tip_lokala' => ['restoran', 'kafic'],
        'doba' => ['dan', 'noc'],
        'zive_svirke' => 'ne',
        'dani' => ['2026-12-13', '2026-12-14', '2026-12-20', '2026-12-21'],
        'sati' => '12:00-22:00',
        'angazovanja' => ['smena'],
        'prosek' => 4.9, 'broj_ocena' => 18, 'zavrsene' => 20, 'nedolasci' => 0, 'otkazivanja' => 0,
    ],

    // 6
    [
        'ime' => 'Stefan Đorđević',
        'email' => 'stefan.djordjevic@example.com',
        'telefon' => '+381665556677',
        'grad' => 'Kragujevac, Centar',
        'adresa' => 'Kralja Milana 15',
        'radius' => 8,
        'zanimanje' => 'barmen',
        'specijalizacije' => ['sanker', 'kokteli'],
        'iskustvo' => 4,
        'vestine' => 'Kokteli, priprema pića, brz rad',
        'jezici' => 'Srpski, Engleski',
        'dnevnica' => 5500,
        'tip_lokala' => ['kafic', 'klub'],
        'doba' => ['noc'],
        'zive_svirke' => 'da',
        'dani' => ['2026-12-15', '2026-12-16', '2026-12-22'],
        'sati' => '19:00-03:00',
        'angazovanja' => ['dogadjaj', 'smena'],
        'prosek' => 4.2, 'broj_ocena' => 5, 'zavrsene' => 6, 'nedolasci' => 0, 'otkazivanja' => 1,
    ],

    // 7
    [
        'ime' => 'Ana Ilić',
        'email' => 'ana.ilic@example.com',
        'telefon' => '+381666667788',
        'grad' => 'Beograd, Zemun',
        'adresa' => 'Glavna 22',
        'radius' => 18,
        'zanimanje' => 'barista',
        'specijalizacije' => ['barista', 'latte-art'],
        'iskustvo' => 3,
        'vestine' => 'Priprema kafe, latte art, higijena',
        'jezici' => 'Srpski, Engleski',
        'dnevnica' => 4000,
        'tip_lokala' => ['kafic'],
        'doba' => ['dan'],
        'zive_svirke' => 'ne',
        'dani' => ['2026-12-17', '2026-12-18', '2026-12-24'],
        'sati' => '07:00-15:00',
        'angazovanja' => ['smena'],
        'prosek' => 4.7, 'broj_ocena' => 10, 'zavrsene' => 10, 'nedolasci' => 0, 'otkazivanja' => 0,
    ],

    // 8
    [
        'ime' => 'Vladimir Popović',
        'email' => 'vladimir.popovic@example.com',
        'telefon' => '+381667778899',
        'grad' => 'Subotica, Centar',
        'adresa' => 'Korzo 10',
        'radius' => 30,
        'zanimanje' => 'kuhinja',
        'specijalizacije' => ['kuvanje', 'grill'],
        'iskustvo' => 8,
        'vestine' => 'Kuvanje, roštilj, priprema jela',
        'jezici' => 'Srpski, Mađarski',
        'dnevnica' => 6500,
        'tip_lokala' => ['restoran'],
        'doba' => ['dan', 'noc'],
        'zive_svirke' => 'ne',
        'dani' => ['2026-12-19', '2026-12-20', '2026-12-26'],
        'sati' => '11:00-21:00',
        'angazovanja' => ['smena'],
        'prosek' => 3.9, 'broj_ocena' => 3, 'zavrsene' => 4, 'nedolasci' => 0, 'otkazivanja' => 0,
    ],

    // 9
    [
        'ime' => 'Tamara Kovačević',
        'email' => 'tamara.kovacevic@example.com',
        'telefon' => '+381668889900',
        'grad' => 'Beograd, Dorćol',
        'adresa' => 'Stražilovska 7',
        'radius' => 10,
        'zanimanje' => 'konobar',
        'specijalizacije' => ['posluzivanje', 'vino-knowledge', 'kasa'],
        'iskustvo' => 9,
        'vestine' => 'Posluživanje, somelijerstvo, rad na kasi',
        'jezici' => 'Srpski, Engleski, Francuski',
        'dnevnica' => 5200,
        'tip_lokala' => ['restoran'],
        'doba' => ['dan', 'noc'],
        'zive_svirke' => 'ne',
        'dani' => ['2026-12-21', '2026-12-22', '2026-12-28'],
        'sati' => '17:00-01:00',
        'angazovanja' => ['smena', 'dogadjaj'],
        'prosek' => 4.6, 'broj_ocena' => 14, 'zavrsene' => 16, 'nedolasci' => 0, 'otkazivanja' => 1,
    ],

    // 10
    [
        'ime' => 'Miloš Pavlović',
        'email' => 'milos.pavlovic@example.com',
        'telefon' => '+381661112233',
        'grad' => 'Čačak, Centar',
        'adresa' => 'Gradsko šetalište 3',
        'radius' => 15,
        'zanimanje' => 'sanker',
        'specijalizacije' => ['sanker'],
        'iskustvo' => 2,
        'vestine' => 'Priprema pića, brz rad, timski rad',
        'jezici' => 'Srpski',
        'dnevnica' => 4500,
        'tip_lokala' => ['kafic', 'klub'],
        'doba' => ['noc'],
        'zive_svirke' => 'da',
        'dani' => ['2026-12-23', '2026-12-24', '2026-12-30'],
        'sati' => '21:00-05:00',
        'angazovanja' => ['dogadjaj', 'smena'],
        'prosek' => 4.3, 'broj_ocena' => 7, 'zavrsene' => 8, 'nedolasci' => 1, 'otkazivanja' => 0,
    ],

    // 11
    [
        'ime' => 'Sara Todorović',
        'email' => 'sara.todorovic@example.com',
        'telefon' => '+381662223344',
        'grad' => 'Beograd, Palilula',
        'adresa' => 'Cvijićeva 25',
        'radius' => 12,
        'zanimanje' => 'barista',
        'specijalizacije' => ['barista', 'espresso'],
        'iskustvo' => 4,
        'vestine' => 'Espresso, cappuccino, higijena',
        'jezici' => 'Srpski, Engleski, Španski',
        'dnevnica' => 4200,
        'tip_lokala' => ['kafic'],
        'doba' => ['dan'],
        'zive_svirke' => 'ne',
        'dani' => ['2026-12-25', '2026-12-26', '2027-01-01'],
        'sati' => '09:00-17:00',
        'angazovanja' => ['smena'],
        'prosek' => 5.0, 'broj_ocena' => 6, 'zavrsene' => 6, 'nedolasci' => 0, 'otkazivanja' => 0,
    ],

    // 12
    [
        'ime' => 'Dimitrije Ilić',
        'email' => 'dimitrije.ilic@example.com',
        'telefon' => '+381663334455',
        'grad' => 'Kraljevo, Centar',
        'adresa' => 'Trg Jovana Sarića 2',
        'radius' => 20,
        'zanimanje' => 'konobar',
        'specijalizacije' => ['posluzivanje'],
        'iskustvo' => 3,
        'vestine' => 'Posluživanje, komunikacija, timski rad',
        'jezici' => 'Srpski, Engleski',
        'dnevnica' => 4600,
        'tip_lokala' => ['restoran', 'kafic'],
        'doba' => ['dan'],
        'zive_svirke' => 'ne',
        'dani' => ['2026-12-27', '2026-12-28', '2027-01-03'],
        'sati' => '10:00-18:00',
        'angazovanja' => ['smena'],
        'prosek' => 4.1, 'broj_ocena' => 4, 'zavrsene' => 5, 'nedolasci' => 0, 'otkazivanja' => 0,
    ],

    // 13
    [
        'ime' => 'Isidora Marković',
        'email' => 'isidora.markovic@example.com',
        'telefon' => '+381664445566',
        'grad' => 'Beograd, Savski Venac',
        'adresa' => 'Bulevar kneza Aleksandra 18',
        'radius' => 10,
        'zanimanje' => 'barmen',
        'specijalizacije' => ['sanker', 'barista', 'kokteli'],
        'iskustvo' => 6,
        'vestine' => 'Kokteli, barista, brzo posluživanje',
        'jezici' => 'Srpski, Engleski, Italijanski',
        'dnevnica' => 5800,
        'tip_lokala' => ['kafic', 'klub'],
        'doba' => ['dan', 'noc'],
        'zive_svirke' => 'da',
        'dani' => ['2026-12-29', '2026-12-30', '2027-01-05'],
        'sati' => '16:00-00:00',
        'angazovanja' => ['smena', 'dogadjaj'],
        'prosek' => 4.8, 'broj_ocena' => 9, 'zavrsene' => 9, 'nedolasci' => 0, 'otkazivanja' => 0,
    ],

    // 14
    [
        'ime' => 'Luka Đukić',
        'email' => 'luka.djukic@example.com',
        'telefon' => '+381665556677',
        'grad' => 'Novi Sad, Grbavica',
        'adresa' => 'Radnička 14',
        'radius' => 25,
        'zanimanje' => 'kuhinja',
        'specijalizacije' => ['kuvanje', 'priprema-hrane'],
        'iskustvo' => 7,
        'vestine' => 'Kuvanje, priprema hrane, higijena',
        'jezici' => 'Srpski, Engleski',
        'dnevnica' => 6000,
        'tip_lokala' => ['restoran'],
        'doba' => ['dan', 'noc'],
        'zive_svirke' => 'ne',
        'dani' => ['2026-12-31', '2027-01-01', '2027-01-07'],
        'sati' => '12:00-22:00',
        'angazovanja' => ['smena'],
        'prosek' => 4.4, 'broj_ocena' => 11, 'zavrsene' => 13, 'nedolasci' => 0, 'otkazivanja' => 2,
    ],

    // 15
    [
        'ime' => 'Maja Vasić',
        'email' => 'maja.vasic@example.com',
        'telefon' => '+381666667788',
        'grad' => 'Beograd, Stari Grad',
        'adresa' => 'Knez Mihailova 30',
        'radius' => 8,
        'zanimanje' => 'konobar',
        'specijalizacije' => ['posluzivanje', 'vino-knowledge', 'kasa'],
        'iskustvo' => 11,
        'vestine' => 'Posluživanje, vino, rad na kasi, engleski',
        'jezici' => 'Srpski, Engleski, Španski',
        'dnevnica' => 5500,
        'tip_lokala' => ['restoran', 'kafic'],
        'doba' => ['dan'],
        'zive_svirke' => 'ne',
        'dani' => ['2027-01-02', '2027-01-03', '2027-01-09'],
        'sati' => '11:00-19:00',
        'angazovanja' => ['smena', 'dogadjaj'],
        'prosek' => 4.9, 'broj_ocena' => 15, 'zavrsene' => 18, 'nedolasci' => 0, 'otkazivanja' => 1,
    ],

    // 16
    [
        'ime' => 'Petar Lukić',
        'email' => 'petar.lukic@example.com',
        'telefon' => '+381667778899',
        'grad' => 'Pančevo, Centar',
        'adresa' => 'Vojvode Radomira Putnika 5',
        'radius' => 15,
        'zanimanje' => 'sanker',
        'specijalizacije' => ['sanker'],
        'iskustvo' => 1,
        'vestine' => 'Priprema pića, učenje, timski rad',
        'jezici' => 'Srpski',
        'dnevnica' => 3500,
        'tip_lokala' => ['kafic', 'klub'],
        'doba' => ['noc'],
        'zive_svirke' => 'da',
        'dani' => ['2027-01-04', '2027-01-05', '2027-01-11'],
        'sati' => '20:00-04:00',
        'angazovanja' => ['smena'],
        'prosek' => 4.0, 'broj_ocena' => 2, 'zavrsene' => 2, 'nedolasci' => 0, 'otkazivanja' => 0,
    ],

    // 17
    [
        'ime' => 'Katarina Živković',
        'email' => 'katarina.zivkovic@example.com',
        'telefon' => '+381668889900',
        'grad' => 'Beograd, Voždovac',
        'adresa' => 'Crnotravska 17',
        'radius' => 12,
        'zanimanje' => 'barista',
        'specijalizacije' => ['barista', 'latte-art', 'espresso'],
        'iskustvo' => 8,
        'vestine' => 'Latte art, espresso, upravljanje kafićem',
        'jezici' => 'Srpski, Engleski, Nemački',
        'dnevnica' => 4800,
        'tip_lokala' => ['kafic'],
        'doba' => ['dan'],
        'zive_svirke' => 'ne',
        'dani' => ['2027-01-06', '2027-01-07', '2027-01-13'],
        'sati' => '07:00-15:00',
        'angazovanja' => ['smena'],
        'prosek' => 4.7, 'broj_ocena' => 13, 'zavrsene' => 14, 'nedolasci' => 0, 'otkazivanja' => 0,
    ],

    // 18
    [
        'ime' => 'Đorđe Simić',
        'email' => 'djordje.simic@example.com',
        'telefon' => '+381661112233',
        'grad' => 'Zrenjanin, Centar',
        'adresa' => 'Kralja Aleksandra 22',
        'radius' => 20,
        'zanimanje' => 'kuhinja',
        'specijalizacije' => ['grill'],
        'iskustvo' => 2,
        'vestine' => 'Roštilj, priprema mesa, higijena',
        'jezici' => 'Srpski, Mađarski',
        'dnevnica' => 5000,
        'tip_lokala' => ['restoran'],
        'doba' => ['dan'],
        'zive_svirke' => 'ne',
        'dani' => ['2027-01-08', '2027-01-09', '2027-01-15'],
        'sati' => '10:00-20:00',
        'angazovanja' => ['smena'],
        'prosek' => 3.8, 'broj_ocena' => 5, 'zavrsene' => 6, 'nedolasci' => 1, 'otkazivanja' => 0,
    ],

    // 19
    [
        'ime' => 'Teodora Kostić',
        'email' => 'teodora.kostic@example.com',
        'telefon' => '+381662223344',
        'grad' => 'Beograd, Čukarica',
        'adresa' => 'Požeška 45',
        'radius' => 18,
        'zanimanje' => 'konobar',
        'specijalizacije' => ['posluzivanje', 'kasa'],
        'iskustvo' => 5,
        'vestine' => 'Posluživanje, komunikacija, timski rad',
        'jezici' => 'Srpski, Engleski',
        'dnevnica' => 4700,
        'tip_lokala' => ['restoran', 'kafic'],
        'doba' => ['dan', 'noc'],
        'zive_svirke' => 'ne',
        'dani' => ['2027-01-10', '2027-01-11', '2027-01-17'],
        'sati' => '14:00-22:00',
        'angazovanja' => ['smena'],
        'prosek' => 4.6, 'broj_ocena' => 9, 'zavrsene' => 11, 'nedolasci' => 0, 'otkazivanja' => 0,
    ],

    // 20
    [
        'ime' => 'Filip Radović',
        'email' => 'filip.radovic@example.com',
        'telefon' => '+381663334455',
        'grad' => 'Novi Sad, Podbara',
        'adresa' => 'Dunavska 8',
        'radius' => 22,
        'zanimanje' => 'barmen',
        'specijalizacije' => ['sanker', 'kokteli'],
        'iskustvo' => 7,
        'vestine' => 'Kokteli, miksologija, brzo posluživanje',
        'jezici' => 'Srpski, Engleski',
        'dnevnica' => 6200,
        'tip_lokala' => ['klub', 'sala'],
        'doba' => ['noc'],
        'zive_svirke' => 'da',
        'dani' => ['2027-01-12', '2027-01-13', '2027-01-19'],
        'sati' => '20:00-04:00',
        'angazovanja' => ['dogadjaj', 'smena'],
        'prosek' => 4.3, 'broj_ocena' => 7, 'zavrsene' => 8, 'nedolasci' => 0, 'otkazivanja' => 1,
    ],

    // 21
    [
        'ime' => 'Nađa Janković',
        'email' => 'nadja.jankovic@example.com',
        'telefon' => '+381664445566',
        'grad' => 'Beograd, Zvezdara',
        'adresa' => 'Bulevar kralja Aleksandra 120',
        'radius' => 10,
        'zanimanje' => 'barista',
        'specijalizacije' => ['barista', 'latte-art'],
        'iskustvo' => 5,
        'vestine' => 'Latte art, espresso, priprema kafe',
        'jezici' => 'Srpski, Engleski, Francuski',
        'dnevnica' => 4300,
        'tip_lokala' => ['kafic'],
        'doba' => ['dan'],
        'zive_svirke' => 'ne',
        'dani' => ['2027-01-14', '2027-01-15', '2027-01-21'],
        'sati' => '08:00-16:00',
        'angazovanja' => ['smena'],
        'prosek' => 4.9, 'broj_ocena' => 16, 'zavrsene' => 17, 'nedolasci' => 0, 'otkazivanja' => 0,
    ],

    // 22
    [
        'ime' => 'Vuk Đorđević',
        'email' => 'vuk.djordjevic@example.com',
        'telefon' => '+381665556677',
        'grad' => 'Šabac, Centar',
        'adresa' => 'Gospodarska 12',
        'radius' => 15,
        'zanimanje' => 'sanker',
        'specijalizacije' => ['sanker'],
        'iskustvo' => 3,
        'vestine' => 'Priprema pića, brz rad, higijena',
        'jezici' => 'Srpski, Engleski',
        'dnevnica' => 4200,
        'tip_lokala' => ['kafic', 'klub'],
        'doba' => ['noc'],
        'zive_svirke' => 'ne',
        'dani' => ['2027-01-16', '2027-01-17', '2027-01-23'],
        'sati' => '19:00-03:00',
        'angazovanja' => ['dogadjaj', 'smena'],
        'prosek' => 4.1, 'broj_ocena' => 4, 'zavrsene' => 5, 'nedolasci' => 0, 'otkazivanja' => 0,
    ],

    // 23
    [
        'ime' => 'Lana Đokić',
        'email' => 'lana.djokic@example.com',
        'telefon' => '+381666667788',
        'grad' => 'Beograd, Vračar',
        'adresa' => 'Krunska 50',
        'radius' => 8,
        'zanimanje' => 'konobar',
        'specijalizacije' => ['posluzivanje', 'vino-knowledge'],
        'iskustvo' => 9,
        'vestine' => 'Posluživanje, vino, komunikacija',
        'jezici' => 'Srpski, Engleski, Italijanski',
        'dnevnica' => 5300,
        'tip_lokala' => ['restoran'],
        'doba' => ['dan', 'noc'],
        'zive_svirke' => 'ne',
        'dani' => ['2027-01-18', '2027-01-19', '2027-01-25'],
        'sati' => '16:00-00:00',
        'angazovanja' => ['smena'],
        'prosek' => 4.8, 'broj_ocena' => 12, 'zavrsene' => 13, 'nedolasci' => 0, 'otkazivanja' => 0,
    ],

    // 24
    [
        'ime' => 'Ivan Pešić',
        'email' => 'ivan.pesic@example.com',
        'telefon' => '+381667778899',
        'grad' => 'Leskovac, Centar',
        'adresa' => 'Bulevar oslobođenja 14',
        'radius' => 25,
        'zanimanje' => 'kuhinja',
        'specijalizacije' => ['kuvanje', 'priprema-hrane'],
        'iskustvo' => 6,
        'vestine' => 'Kuvanje, priprema hrane, rad u timu',
        'jezici' => 'Srpski, Engleski',
        'dnevnica' => 5800,
        'tip_lokala' => ['restoran'],
        'doba' => ['dan'],
        'zive_svirke' => 'ne',
        'dani' => ['2027-01-20', '2027-01-21', '2027-01-27'],
        'sati' => '11:00-21:00',
        'angazovanja' => ['smena'],
        'prosek' => 4.4, 'broj_ocena' => 6, 'zavrsene' => 7, 'nedolasci' => 0, 'otkazivanja' => 1,
    ],

    // 25
    [
        'ime' => 'Mina Ristić',
        'email' => 'mina.ristic@example.com',
        'telefon' => '+381668889900',
        'grad' => 'Beograd, Savski Venac',
        'adresa' => 'Nemanjina 28',
        'radius' => 10,
        'zanimanje' => 'barista',
        'specijalizacije' => ['barista', 'espresso'],
        'iskustvo' => 5,
        'vestine' => 'Espresso, cappuccino, priprema kafe',
        'jezici' => 'Srpski, Engleski, Nemački',
        'dnevnica' => 4500,
        'tip_lokala' => ['kafic'],
        'doba' => ['dan'],
        'zive_svirke' => 'ne',
        'dani' => ['2027-01-22', '2027-01-23', '2027-01-29'],
        'sati' => '08:00-16:00',
        'angazovanja' => ['smena'],
        'prosek' => 4.7, 'broj_ocena' => 10, 'zavrsene' => 12, 'nedolasci' => 0, 'otkazivanja' => 0,
    ],

    // 26
    [
        'ime' => 'Ognjen Đukić',
        'email' => 'ognjen.djukic@example.com',
        'telefon' => '+381661112233',
        'grad' => 'Beograd, Rakovica',
        'adresa' => 'Pilota Mihaila Petrovića 12',
        'radius' => 20,
        'zanimanje' => 'sanker',
        'specijalizacije' => ['sanker'],
        'iskustvo' => 2,
        'vestine' => 'Priprema pića, timski rad, higijena',
        'jezici' => 'Srpski',
        'dnevnica' => 3800,
        'tip_lokala' => ['kafic', 'klub'],
        'doba' => ['noc'],
        'zive_svirke' => 'ne',
        'dani' => ['2027-01-24', '2027-01-25', '2027-01-31'],
        'sati' => '21:00-05:00',
        'angazovanja' => ['smena'],
        'prosek' => 4.0, 'broj_ocena' => 3, 'zavrsene' => 3, 'nedolasci' => 0, 'otkazivanja' => 0,
    ],

    // 27
    [
        'ime' => 'Dunja Đokić',
        'email' => 'dunja.djokic@example.com',
        'telefon' => '+381662223344',
        'grad' => 'Novi Sad, Rotkvarija',
        'adresa' => 'Futoška 18',
        'radius' => 12,
        'zanimanje' => 'konobar',
        'specijalizacije' => ['posluzivanje', 'kasa'],
        'iskustvo' => 7,
        'vestine' => 'Posluživanje, rad na kasi, komunikacija',
        'jezici' => 'Srpski, Engleski, Mađarski',
        'dnevnica' => 5000,
        'tip_lokala' => ['restoran', 'kafic'],
        'doba' => ['dan', 'noc'],
        'zive_svirke' => 'ne',
        'dani' => ['2027-01-26', '2027-01-27', '2027-02-02'],
        'sati' => '15:00-23:00',
        'angazovanja' => ['smena'],
        'prosek' => 4.9, 'broj_ocena' => 14, 'zavrsene' => 15, 'nedolasci' => 0, 'otkazivanja' => 0,
    ],

    // 28
    [
        'ime' => 'Bojan Đurić',
        'email' => 'bojan.djuric@example.com',
        'telefon' => '+381663334455',
        'grad' => 'Kruševac, Centar',
        'adresa' => 'Trg mladih 5',
        'radius' => 25,
        'zanimanje' => 'barmen',
        'specijalizacije' => ['sanker', 'kokteli'],
        'iskustvo' => 3,
        'vestine' => 'Kokteli, priprema pića, brz rad',
        'jezici' => 'Srpski, Engleski',
        'dnevnica' => 5000,
        'tip_lokala' => ['klub', 'sala'],
        'doba' => ['noc'],
        'zive_svirke' => 'da',
        'dani' => ['2027-01-28', '2027-01-29', '2027-02-04'],
        'sati' => '21:00-05:00',
        'angazovanja' => ['dogadjaj', 'smena'],
        'prosek' => 4.2, 'broj_ocena' => 4, 'zavrsene' => 5, 'nedolasci' => 0, 'otkazivanja' => 0,
    ],

    // 29
    [
        'ime' => 'Una Simić',
        'email' => 'una.simic@example.com',
        'telefon' => '+381664445566',
        'grad' => 'Beograd, Voždovac',
        'adresa' => 'Jove Ilića 50',
        'radius' => 10,
        'zanimanje' => 'barista',
        'specijalizacije' => ['barista', 'latte-art'],
        'iskustvo' => 4,
        'vestine' => 'Latte art, espresso, higijena',
        'jezici' => 'Srpski, Engleski',
        'dnevnica' => 4200,
        'tip_lokala' => ['kafic'],
        'doba' => ['dan'],
        'zive_svirke' => 'ne',
        'dani' => ['2027-01-30', '2027-01-31', '2027-02-06'],
        'sati' => '09:00-17:00',
        'angazovanja' => ['smena'],
        'prosek' => 4.6, 'broj_ocena' => 8, 'zavrsene' => 9, 'nedolasci' => 0, 'otkazivanja' => 0,
    ],

    // 30
    [
        'ime' => 'Strahinja Đokić',
        'email' => 'strahinja.djokic@example.com',
        'telefon' => '+381665556677',
        'grad' => 'Valjevo, Centar',
        'adresa' => 'Karađorđeva 10',
        'radius' => 20,
        'zanimanje' => 'sanker',
        'specijalizacije' => ['sanker'],
        'iskustvo' => 2,
        'vestine' => 'Priprema pića, timski rad',
        'jezici' => 'Srpski, Engleski',
        'dnevnica' => 4000,
        'tip_lokala' => ['kafic'],
        'doba' => ['dan'],
        'zive_svirke' => 'ne',
        'dani' => ['2027-02-01', '2027-02-02', '2027-02-08'],
        'sati' => '10:00-18:00',
        'angazovanja' => ['smena'],
        'prosek' => 4.1, 'broj_ocena' => 3, 'zavrsene' => 4, 'nedolasci' => 0, 'otkazivanja' => 0,
    ],

    // 31
    [
        'ime' => 'Nevena Đokić',
        'email' => 'nevena.djokic@example.com',
        'telefon' => '+381666667788',
        'grad' => 'Beograd, Novi Beograd',
        'adresa' => 'Gandijeva 100',
        'radius' => 15,
        'zanimanje' => 'konobar',
        'specijalizacije' => ['posluzivanje', 'kasa'],
        'iskustvo' => 5,
        'vestine' => 'Posluživanje, rad na kasi, komunikacija',
        'jezici' => 'Srpski, Engleski',
        'dnevnica' => 4900,
        'tip_lokala' => ['restoran', 'kafic'],
        'doba' => ['dan'],
        'zive_svirke' => 'ne',
        'dani' => ['2027-02-03', '2027-02-04', '2027-02-10'],
        'sati' => '12:00-20:00',
        'angazovanja' => ['smena'],
        'prosek' => 4.5, 'broj_ocena' => 6, 'zavrsene' => 7, 'nedolasci' => 0, 'otkazivanja' => 0,
    ],

    // 32
    [
        'ime' => 'Viktor Đorđević',
        'email' => 'viktor.djordjevic@example.com',
        'telefon' => '+381667778899',
        'grad' => 'Smederevo, Centar',
        'adresa' => 'Kralja Petra I 22',
        'radius' => 20,
        'zanimanje' => 'barmen',
        'specijalizacije' => ['sanker'],
        'iskustvo' => 3,
        'vestine' => 'Priprema pića, brz rad',
        'jezici' => 'Srpski, Engleski',
        'dnevnica' => 4700,
        'tip_lokala' => ['kafic', 'klub'],
        'doba' => ['noc'],
        'zive_svirke' => 'da',
        'dani' => ['2027-02-05', '2027-02-06', '2027-02-12'],
        'sati' => '20:00-04:00',
        'angazovanja' => ['dogadjaj', 'smena'],
        'prosek' => 4.3, 'broj_ocena' => 5, 'zavrsene' => 5, 'nedolasci' => 0, 'otkazivanja' => 0,
    ],

    // 33
    [
        'ime' => 'Anastasija Đokić',
        'email' => 'anastasija.djokic@example.com',
        'telefon' => '+381668889900',
        'grad' => 'Beograd, Stari Grad',
        'adresa' => 'Gospodar Jevremova 15',
        'radius' => 10,
        'zanimanje' => 'konobar',
        'specijalizacije' => ['posluzivanje', 'vino-knowledge'],
        'iskustvo' => 6,
        'vestine' => 'Posluživanje, vino, komunikacija',
        'jezici' => 'Srpski, Engleski, Španski',
        'dnevnica' => 5200,
        'tip_lokala' => ['restoran'],
        'doba' => ['dan', 'noc'],
        'zive_svirke' => 'ne',
        'dani' => ['2027-02-07', '2027-02-08', '2027-02-14'],
        'sati' => '17:00-01:00',
        'angazovanja' => ['smena'],
        'prosek' => 5.0, 'broj_ocena' => 7, 'zavrsene' => 7, 'nedolasci' => 0, 'otkazivanja' => 0,
    ],

    // 34
    [
        'ime' => 'Lazar Đukić',
        'email' => 'lazar.djukic@example.com',
        'telefon' => '+381661112233',
        'grad' => 'Požarevac, Centar',
        'adresa' => 'Trg oslobođenja 3',
        'radius' => 25,
        'zanimanje' => 'kuhinja',
        'specijalizacije' => ['priprema-hrane'],
        'iskustvo' => 1,
        'vestine' => 'Priprema hrane, higijena',
        'jezici' => 'Srpski',
        'dnevnica' => 4000,
        'tip_lokala' => ['restoran'],
        'doba' => ['dan'],
        'zive_svirke' => 'ne',
        'dani' => ['2027-02-09', '2027-02-10', '2027-02-16'],
        'sati' => '09:00-17:00',
        'angazovanja' => ['smena'],
        'prosek' => 3.7, 'broj_ocena' => 2, 'zavrsene' => 3, 'nedolasci' => 0, 'otkazivanja' => 0,
    ],

    // 35
    [
        'ime' => 'Ksenija Đokić',
        'email' => 'ksenija.djokic@example.com',
        'telefon' => '+381662223344',
        'grad' => 'Beograd, Zvezdara',
        'adresa' => 'Mite Ružića 8',
        'radius' => 10,
        'zanimanje' => 'barista',
        'specijalizacije' => ['barista', 'espresso'],
        'iskustvo' => 5,
        'vestine' => 'Espresso, cappuccino, higijena',
        'jezici' => 'Srpski, Engleski, Nemački',
        'dnevnica' => 4400,
        'tip_lokala' => ['kafic'],
        'doba' => ['dan'],
        'zive_svirke' => 'ne',
        'dani' => ['2027-02-11', '2027-02-12', '2027-02-18'],
        'sati' => '07:00-15:00',
        'angazovanja' => ['smena'],
        'prosek' => 4.8, 'broj_ocena' => 9, 'zavrsene' => 10, 'nedolasci' => 0, 'otkazivanja' => 0,
    ],

    // 36
    [
        'ime' => 'Mihajlo Đorđević',
        'email' => 'mihajlo.djordjevic@example.com',
        'telefon' => '+381663334455',
        'grad' => 'Novi Sad, Detelinara',
        'adresa' => 'Bulevar kralja Petra I 50',
        'radius' => 18,
        'zanimanje' => 'sanker',
        'specijalizacije' => ['sanker', 'kokteli'],
        'iskustvo' => 6,
        'vestine' => 'Kokteli, priprema pića, brz rad',
        'jezici' => 'Srpski, Engleski',
        'dnevnica' => 5500,
        'tip_lokala' => ['kafic', 'klub'],
        'doba' => ['noc'],
        'zive_svirke' => 'da',
        'dani' => ['2027-02-13', '2027-02-14', '2027-02-20'],
        'sati' => '21:00-05:00',
        'angazovanja' => ['dogadjaj', 'smena'],
        'prosek' => 4.4, 'broj_ocena' => 8, 'zavrsene' => 9, 'nedolasci' => 0, 'otkazivanja' => 0,
    ],

    // 37
    [
        'ime' => 'Jovana Đokić',
        'email' => 'jovana.djokic@example.com',
        'telefon' => '+381664445566',
        'grad' => 'Beograd, Palilula',
        'adresa' => 'Vojvode Micka Krstića 5',
        'radius' => 10,
        'zanimanje' => 'konobar',
        'specijalizacije' => ['posluzivanje', 'kasa'],
        'iskustvo' => 4,
        'vestine' => 'Posluživanje, rad na kasi, komunikacija',
        'jezici' => 'Srpski, Engleski',
        'dnevnica' => 4600,
        'tip_lokala' => ['restoran', 'kafic'],
        'doba' => ['dan', 'noc'],
        'zive_svirke' => 'ne',
        'dani' => ['2027-02-15', '2027-02-16', '2027-02-22'],
        'sati' => '14:00-22:00',
        'angazovanja' => ['smena'],
        'prosek' => 4.6, 'broj_ocena' => 11, 'zavrsene' => 12, 'nedolasci' => 0, 'otkazivanja' => 0,
    ],

    // 38
    [
        'ime' => 'Veljko Đukić',
        'email' => 'veljko.djukic@example.com',
        'telefon' => '+381665556677',
        'grad' => 'Beograd, Barajevo',
        'adresa' => 'Svetosavska 22',
        'radius' => 30,
        'zanimanje' => 'kuhinja',
        'specijalizacije' => ['kuvanje'],
        'iskustvo' => 4,
        'vestine' => 'Kuvanje, priprema hrane',
        'jezici' => 'Srpski',
        'dnevnica' => 5500,
        'tip_lokala' => ['restoran'],
        'doba' => ['dan'],
        'zive_svirke' => 'ne',
        'dani' => ['2027-02-17', '2027-02-18', '2027-02-24'],
        'sati' => '10:00-20:00',
        'angazovanja' => ['smena'],
        'prosek' => 4.0, 'broj_ocena' => 3, 'zavrsene' => 4, 'nedolasci' => 0, 'otkazivanja' => 0,
    ],

    // 39
    [
        'ime' => 'Iva Đokić',
        'email' => 'iva.djokic@example.com',
        'telefon' => '+381666667788',
        'grad' => 'Subotica, Centar',
        'adresa' => 'Njegoševa 4',
        'radius' => 15,
        'zanimanje' => 'barista',
        'specijalizacije' => ['barista', 'latte-art'],
        'iskustvo' => 6,
        'vestine' => 'Latte art, espresso, priprema kafe',
        'jezici' => 'Srpski, Engleski, Mađarski',
        'dnevnica' => 4300,
        'tip_lokala' => ['kafic'],
        'doba' => ['dan'],
        'zive_svirke' => 'ne',
        'dani' => ['2027-02-19', '2027-02-20', '2027-02-26'],
        'sati' => '08:00-16:00',
        'angazovanja' => ['smena'],
        'prosek' => 4.9, 'broj_ocena' => 13, 'zavrsene' => 14, 'nedolasci' => 0, 'otkazivanja' => 0,
    ],

    // 40
    [
        'ime' => 'Stevan Đorđević',
        'email' => 'stevan.djordjevic@example.com',
        'telefon' => '+381667778899',
        'grad' => 'Beograd, Obrenovac',
        'adresa' => 'Kneza Mihaila 18',
        'radius' => 25,
        'zanimanje' => 'barmen',
        'specijalizacije' => ['sanker'],
        'iskustvo' => 3,
        'vestine' => 'Priprema pića, brz rad',
        'jezici' => 'Srpski, Engleski',
        'dnevnica' => 4500,
        'tip_lokala' => ['kafic', 'klub'],
        'doba' => ['noc'],
        'zive_svirke' => 'da',
        'dani' => ['2027-02-21', '2027-02-22', '2027-02-28'],
        'sati' => '20:00-04:00',
        'angazovanja' => ['dogadjaj', 'smena'],
        'prosek' => 4.2, 'broj_ocena' => 5, 'zavrsene' => 6, 'nedolasci' => 0, 'otkazivanja' => 0,
    ],

    // 41
    [
        'ime' => 'Tijana Đokić',
        'email' => 'tijana.djokic@example.com',
        'telefon' => '+381668889900',
        'grad' => 'Kragujevac, Centar',
        'adresa' => 'Kralja Petra I 30',
        'radius' => 12,
        'zanimanje' => 'konobar',
        'specijalizacije' => ['posluzivanje', 'kasa'],
        'iskustvo' => 5,
        'vestine' => 'Posluživanje, rad na kasi, komunikacija',
        'jezici' => 'Srpski, Engleski',
        'dnevnica' => 4800,
        'tip_lokala' => ['restoran', 'kafic'],
        'doba' => ['dan'],
        'zive_svirke' => 'ne',
        'dani' => ['2027-02-23', '2027-02-24', '2027-03-02'],
        'sati' => '12:00-20:00',
        'angazovanja' => ['smena'],
        'prosek' => 4.7, 'broj_ocena' => 10, 'zavrsene' => 11, 'nedolasci' => 0, 'otkazivanja' => 0,
    ],

    // 42
    [
        'ime' => 'Andrej Đukić',
        'email' => 'andrej.djukic@example.com',
        'telefon' => '+381661112233',
        'grad' => 'Beograd, Lazarevac',
        'adresa' => 'Vojvode Stepe 5',
        'radius' => 30,
        'zanimanje' => 'sanker',
        'specijalizacije' => ['sanker'],
        'iskustvo' => 2,
        'vestine' => 'Priprema pića, timski rad',
        'jezici' => 'Srpski',
        'dnevnica' => 3800,
        'tip_lokala' => ['kafic'],
        'doba' => ['dan'],
        'zive_svirke' => 'ne',
        'dani' => ['2027-02-25', '2027-02-26', '2027-03-04'],
        'sati' => '10:00-18:00',
        'angazovanja' => ['smena'],
        'prosek' => 3.9, 'broj_ocena' => 2, 'zavrsene' => 3, 'nedolasci' => 0, 'otkazivanja' => 0,
    ],

    // 43
    [
        'ime' => 'Maša Đokić',
        'email' => 'masa.djokic@example.com',
        'telefon' => '+381662223344',
        'grad' => 'Beograd, Mladenovac',
        'adresa' => 'Kralja Petra I 8',
        'radius' => 20,
        'zanimanje' => 'barista',
        'specijalizacije' => ['barista'],
        'iskustvo' => 4,
        'vestine' => 'Priprema kafe, higijena',
        'jezici' => 'Srpski, Engleski',
        'dnevnica' => 4100,
        'tip_lokala' => ['kafic'],
        'doba' => ['dan'],
        'zive_svirke' => 'ne',
        'dani' => ['2027-02-27', '2027-02-28', '2027-03-06'],
        'sati' => '09:00-17:00',
        'angazovanja' => ['smena'],
        'prosek' => 4.9, 'broj_ocena' => 8, 'zavrsene' => 9, 'nedolasci' => 0, 'otkazivanja' => 0,
    ],

    // 44
    [
        'ime' => 'Dragan Đokić',
        'email' => 'dragan.djokic@example.com',
        'telefon' => '+381663334455',
        'grad' => 'Beograd, Sopot',
        'adresa' => 'Beogradska 15',
        'radius' => 30,
        'zanimanje' => 'kuhinja',
        'specijalizacije' => ['grill'],
        'iskustvo' => 5,
        'vestine' => 'Roštilj, priprema mesa, higijena',
        'jezici' => 'Srpski',
        'dnevnica' => 5200,
        'tip_lokala' => ['restoran'],
        'doba' => ['dan'],
        'zive_svirke' => 'ne',
        'dani' => ['2027-03-01', '2027-03-02', '2027-03-08'],
        'sati' => '11:00-21:00',
        'angazovanja' => ['smena'],
        'prosek' => 4.3, 'broj_ocena' => 5, 'zavrsene' => 6, 'nedolasci' => 0, 'otkazivanja' => 0,
    ],

    // 45
    [
        'ime' => 'Sofija Đokić',
        'email' => 'sofija.djokic@example.com',
        'telefon' => '+381664445566',
        'grad' => 'Beograd, Grocka',
        'adresa' => 'Smederevska 6',
        'radius' => 25,
        'zanimanje' => 'konobar',
        'specijalizacije' => ['posluzivanje'],
        'iskustvo' => 4,
        'vestine' => 'Posluživanje, komunikacija',
        'jezici' => 'Srpski, Engleski',
        'dnevnica' => 4500,
        'tip_lokala' => ['restoran'],
        'doba' => ['dan'],
        'zive_svirke' => 'ne',
        'dani' => ['2027-03-03', '2027-03-04', '2027-03-10'],
        'sati' => '12:00-20:00',
        'angazovanja' => ['smena'],
        'prosek' => 4.5, 'broj_ocena' => 7, 'zavrsene' => 8, 'nedolasci' => 0, 'otkazivanja' => 0,
    ],

    // 46
    [
        'ime' => 'Aleksa Đokić',
        'email' => 'aleksa.djokic@example.com',
        'telefon' => '+381665556677',
        'grad' => 'Beograd, Surčin',
        'adresa' => 'Aerodromska 10',
        'radius' => 35,
        'zanimanje' => 'sanker',
        'specijalizacije' => ['sanker'],
        'iskustvo' => 1,
        'vestine' => 'Priprema pića, učenje',
        'jezici' => 'Srpski',
        'dnevnica' => 3500,
        'tip_lokala' => ['kafic'],
        'doba' => ['dan'],
        'zive_svirke' => 'ne',
        'dani' => ['2027-03-05', '2027-03-06', '2027-03-12'],
        'sati' => '10:00-18:00',
        'angazovanja' => ['smena'],
        'prosek' => 3.8, 'broj_ocena' => 2, 'zavrsene' => 2, 'nedolasci' => 0, 'otkazivanja' => 0,
    ],

    // 47
    [
        'ime' => 'Vanja Đokić',
        'email' => 'vanja.djokic@example.com',
        'telefon' => '+381666667788',
        'grad' => 'Beograd, Novi Beograd',
        'adresa' => 'Jurija Gagarina 20',
        'radius' => 12,
        'zanimanje' => 'barista',
        'specijalizacije' => ['barista', 'latte-art'],
        'iskustvo' => 6,
        'vestine' => 'Latte art, espresso, upravljanje kafićem',
        'jezici' => 'Srpski, Engleski, Nemački',
        'dnevnica' => 4700,
        'tip_lokala' => ['kafic'],
        'doba' => ['dan'],
        'zive_svirke' => 'ne',
        'dani' => ['2027-03-07', '2027-03-08', '2027-03-14'],
        'sati' => '08:00-16:00',
        'angazovanja' => ['smena'],
        'prosek' => 4.8, 'broj_ocena' => 9, 'zavrsene' => 10, 'nedolasci' => 0, 'otkazivanja' => 0,
    ],

    // 48
    [
        'ime' => 'Petra Đokić',
        'email' => 'petra.djokic@example.com',
        'telefon' => '+381667778899',
        'grad' => 'Beograd, Vračar',
        'adresa' => 'Makenzijeva 40',
        'radius' => 8,
        'zanimanje' => 'konobar',
        'specijalizacije' => ['posluzivanje', 'vino-knowledge', 'kasa'],
        'iskustvo' => 8,
        'vestine' => 'Posluživanje, vino, rad na kasi',
        'jezici' => 'Srpski, Engleski, Francuski',
        'dnevnica' => 5400,
        'tip_lokala' => ['restoran', 'kafic'],
        'doba' => ['dan'],
        'zive_svirke' => 'ne',
        'dani' => ['2027-03-09', '2027-03-10', '2027-03-16'],
        'sati' => '11:00-19:00',
        'angazovanja' => ['smena'],
        'prosek' => 4.9, 'broj_ocena' => 12, 'zavrsene' => 13, 'nedolasci' => 0, 'otkazivanja' => 0,
    ],

    // 49
    [
        'ime' => 'Luka Đokić',
        'email' => 'luka.djokic@example.com',
        'telefon' => '+381668889900',
        'grad' => 'Beograd, Voždovac',
        'adresa' => 'Bulevar oslobođenja 100',
        'radius' => 15,
        'zanimanje' => 'barmen',
        'specijalizacije' => ['sanker', 'kokteli'],
        'iskustvo' => 3,
        'vestine' => 'Kokteli, priprema pića, brz rad',
        'jezici' => 'Srpski, Engleski',
        'dnevnica' => 5000,
        'tip_lokala' => ['klub', 'sala'],
        'doba' => ['noc'],
        'zive_svirke' => 'da',
        'dani' => ['2027-03-11', '2027-03-12', '2027-03-18'],
        'sati' => '21:00-05:00',
        'angazovanja' => ['dogadjaj', 'smena'],
        'prosek' => 4.0, 'broj_ocena' => 3, 'zavrsene' => 4, 'nedolasci' => 0, 'otkazivanja' => 0,
    ],

    // 50
    [
        'ime' => 'Ivana Đokić',
        'email' => 'ivana.djokic@example.com',
        'telefon' => '+381661112233',
        'grad' => 'Beograd, Stari Grad',
        'adresa' => 'Knez Mihailova 50',
        'radius' => 10,
        'zanimanje' => 'konobar',
        'specijalizacije' => ['posluzivanje', 'vino-knowledge'],
        'iskustvo' => 10,
        'vestine' => 'Posluživanje, vino, komunikacija',
        'jezici' => 'Srpski, Engleski, Italijanski',
        'dnevnica' => 5600,
        'tip_lokala' => ['restoran'],
        'doba' => ['dan', 'noc'],
        'zive_svirke' => 'ne',
        'dani' => ['2027-03-13', '2027-03-14', '2027-03-20'],
        'sati' => '16:00-00:00',
        'angazovanja' => ['smena'],
        'prosek' => 5.0, 'broj_ocena' => 15, 'zavrsene' => 16, 'nedolasci' => 0, 'otkazivanja' => 0,
    ],
];

// ====== IZVRSAVANJE ======

$created_users = 0;
$created_posts = 0;
$skipped = 0;
$errors = [];
$credentials = []; // Za finalni ispis

echo "=== SEED RADNIKA: POCETAK ===\n\n";

foreach ($radnici as $index => $r) {
    $num = $index + 1;
    $username = seed_slugify($r['ime']);

    // Provera da li user vec postoji
    if (username_exists($username) || email_exists($r['email'])) {
        echo "[{$num}] PRESKOCEN (user vec postoji): {$r['ime']} / {$r['email']}\n";
        $skipped++;
        continue;
    }

    $password = seed_random_password(12);

    // 1) Kreiraj WP user-a
    $user_id = wp_create_user($username, $password, $r['email']);

    if (is_wp_error($user_id)) {
        $errors[] = "[{$num}] {$r['ime']}: " . $user_id->get_error_message();
        echo "[{$num}] GRESKA user: {$r['ime']} — " . $user_id->get_error_message() . "\n";
        continue;
    }

    // Postavi display name i ulogu
    wp_update_user([
        'ID' => $user_id,
        'display_name' => $r['ime'],
        'first_name' => explode(' ', $r['ime'])[0],
        'last_name' => count(explode(' ', $r['ime'])) > 1 ? explode(' ', $r['ime'])[1] : '',
        'role' => 'subscriber', // <-- promeni u 'radnik' ako imas tu rolu
    ]);

    // Sacuvaj telefon u user meta (korisno za dalje)
    update_user_meta($user_id, 'telefon', $r['telefon']);

    $created_users++;
    echo "[{$num}] USER OK: {$username} (ID: {$user_id})\n";

    // 2) Kreiraj radnik CPT
    $post_id = wp_insert_post([
        'post_type'    => 'radnik',
        'post_title'   => $r['ime'],
        'post_name'    => $username,
        'post_status'  => 'publish',
        'post_author'  => $user_id,
        'post_content' => '',
        'post_excerpt' => '',
    ], true);

    if (is_wp_error($post_id)) {
        $errors[] = "[{$num}] {$r['ime']}: " . $post_id->get_error_message();
        echo "[{$num}] GRESKA post: {$r['ime']} — " . $post_id->get_error_message() . "\n";
        continue;
    }

    // 3) Upisi sve meta podatke
    update_post_meta($post_id, '_smena_prosek', $r['prosek']);
    update_post_meta($post_id, '_smena_broj_ocena', $r['broj_ocena']);
    update_post_meta($post_id, '_smena_zavrsene', $r['zavrsene']);
    update_post_meta($post_id, '_smena_nedolasci', $r['nedolasci']);
    update_post_meta($post_id, '_smena_otkazivanja', $r['otkazivanja']);
    update_post_meta($post_id, '_smena_email', $r['email']);
    update_post_meta($post_id, '_smena_telefon', $r['telefon']);
    update_post_meta($post_id, '_smena_grad', $r['grad']);
    update_post_meta($post_id, '_smena_adresa', $r['adresa']);
    update_post_meta($post_id, '_smena_radius', $r['radius']);
    update_post_meta($post_id, '_smena_zanimanje', $r['zanimanje']);
    update_post_meta($post_id, '_smena_specijalizacije', seed_serialize_array($r['specijalizacije']));
    update_post_meta($post_id, '_smena_iskustvo', $r['iskustvo']);
    update_post_meta($post_id, '_smena_vestine', $r['vestine']);
    update_post_meta($post_id, '_smena_jezici', $r['jezici']);
    update_post_meta($post_id, '_smena_dnevnica', $r['dnevnica']);
    update_post_meta($post_id, '_smena_tip_lokala', seed_serialize_array($r['tip_lokala']));
    update_post_meta($post_id, '_smena_doba', seed_serialize_array($r['doba']));
    update_post_meta($post_id, '_smena_zive_svirke', $r['zive_svirke']);
    update_post_meta($post_id, '_smena_dostupnost_sati', $r['sati']);
    update_post_meta($post_id, '_smena_angazovanja', seed_serialize_array($r['angazovanja']));
    update_post_meta($post_id, '_smena_dan', $r['dani']); // WP automatski cuva array kao serialized

    // Povezi user-a i post
    update_post_meta($post_id, '_radnik_user_id', $user_id);

    // Placeholder thumbnail (ako postoji attachment ID 26 kod tebe — promeni po potrebi)
    update_post_meta($post_id, '_thumbnail_id', 26);

    $created_posts++;
    $credentials[] = [
        'ime' => $r['ime'],
        'username' => $username,
        'email' => $r['email'],
        'password' => $password,
        'user_id' => $user_id,
        'post_id' => $post_id,
    ];

    echo "[{$num}] POST OK: {$r['ime']} (post ID: {$post_id})\n";
}

// ====== FINALNI ISPIS ======

echo "\n=== ZAVRSENO ===\n";
echo "Kreirano usera: {$created_users}\n";
echo "Kreirano postova: {$created_posts}\n";
echo "Preskoceno: {$skipped}\n";
echo "Greske: " . count($errors) . "\n\n";

if (!empty($errors)) {
    echo "--- GRESKE ---\n";
    foreach ($errors as $e) echo $e . "\n";
    echo "\n";
}

if (!empty($credentials)) {
    echo "--- KREDENCIJALI (SAČUVAJ OVO!) ---\n";
    echo "Format: Ime | Username | Email | Password | User ID | Post ID\n";
    echo str_repeat('-', 100) . "\n";
    foreach ($credentials as $c) {
        echo "{$c['ime']} | {$c['username']} | {$c['email']} | {$c['password']} | {$c['user_id']} | {$c['post_id']}\n";
    }
}

echo "\n\n!!! OBAVEZNO OBRISI OVAJ FAJL SA SERVERA !!!\n";