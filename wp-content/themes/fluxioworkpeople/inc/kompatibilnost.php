<?php
/**
 * Kompatibilnost sa serverom – učitava se PRVI (functions.php).
 *
 * PHP ekstenzija "mbstring" (rad sa UTF-8 tekstom: č, ć, đ, š, ž) nije uključena na svakom hostingu.
 * Bez nje pucaju mb_strtolower() / mb_strtoupper() (uvoz, CV, čet…) i PDF biblioteka (Dompdf).
 * WordPress sam dopunjava samo mb_substr() i mb_strlen().
 *
 * Rešenje: ako mbstring nedostaje, učitava se zvanični Symfony polyfill (čist PHP, cv/vendor/symfony/polyfill-mbstring).
 * Ako ni njega nema (vendor nije otpremljen), definišu se bar mb_strtolower / mb_strtoupper za srpska slova.
 * Administrator vidi preporuku da uključi mbstring u Tezgarenje → Stanje sistema (sistem/sistem.php).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'mb_strtolower' ) || ! function_exists( 'mb_convert_encoding' ) ) {
	$smena_polyfill = SMENA_DIR . '/cv/vendor/symfony/polyfill-mbstring';
	if ( file_exists( $smena_polyfill . '/bootstrap.php' ) ) {
		require_once $smena_polyfill . '/Mbstring.php';  // Klasa koju funkcije pozivaju (inače je učitava composer).
		require_once $smena_polyfill . '/bootstrap.php'; // Definiše samo funkcije koje ne postoje.
	}
}

/*
 * Rezerva (ako polyfill nije otpremljen): mala i velika slova za ASCII, latinicu sa kvačicama i ćirilicu.
 */
if ( ! function_exists( 'mb_strtolower' ) ) {
	/**
	 * Parovi [ VELIKO => malo ] za srpsku latinicu, ćirilicu i najčešća slova sa akcentima.
	 */
	function smena_mb_parovi() {
		static $parovi = null;
		if ( null === $parovi ) {
			$parovi = array(
				'Č' => 'č', 'Ć' => 'ć', 'Đ' => 'đ', 'Š' => 'š', 'Ž' => 'ž',
				'Ä' => 'ä', 'Ö' => 'ö', 'Ü' => 'ü', 'É' => 'é', 'È' => 'è', 'Á' => 'á', 'Í' => 'í', 'Ó' => 'ó', 'Ú' => 'ú', 'Ñ' => 'ñ', 'Ç' => 'ç',
				'А' => 'а', 'Б' => 'б', 'В' => 'в', 'Г' => 'г', 'Д' => 'д', 'Ђ' => 'ђ', 'Е' => 'е', 'Ж' => 'ж', 'З' => 'з', 'И' => 'и',
				'Ј' => 'ј', 'К' => 'к', 'Л' => 'л', 'Љ' => 'љ', 'М' => 'м', 'Н' => 'н', 'Њ' => 'њ', 'О' => 'о', 'П' => 'п', 'Р' => 'р',
				'С' => 'с', 'Т' => 'т', 'Ћ' => 'ћ', 'У' => 'у', 'Ф' => 'ф', 'Х' => 'х', 'Ц' => 'ц', 'Ч' => 'ч', 'Џ' => 'џ', 'Ш' => 'ш',
			);
		}
		return $parovi;
	}

	function mb_strtolower( $tekst, $encoding = null ) { // phpcs:ignore
		return strtr( strtolower( (string) $tekst ), smena_mb_parovi() );
	}
}

if ( ! function_exists( 'mb_strtoupper' ) ) {
	function mb_strtoupper( $tekst, $encoding = null ) { // phpcs:ignore
		return strtr( strtoupper( (string) $tekst ), function_exists( 'smena_mb_parovi' ) ? array_flip( smena_mb_parovi() ) : array() );
	}
}

/* Obaveštenje administratoru (mbstring nije uključen) je u modulu sistem/ (Tezgarenje → Stanje sistema). */
