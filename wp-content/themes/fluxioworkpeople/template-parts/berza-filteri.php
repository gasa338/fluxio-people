<?php
/**
 * Panel filtera berze (sekcije na rasklapanje + "Primeni filtere").
 *
 * Desktop: bočna kolona. Mobilni: fioka koja sa fade efektom ulazi sleva (86% širine, ne do kraja ekrana);
 * otvara je dugme "Filteri" iznad rezultata (data-fioka-otvori="filteri").
 *
 * Svi filteri sa opcijama su VIŠESTRUKI izbor (čipovi). Termin se bira samo po datumu, bez sati.
 * Lokacija: berza poslova (radniku je bitna) i lista lokala; na berzi radnika je nema (poslodavcu nije potrebna).
 * Pravila i funkcije: inc/filteri.php.
 *
 * @var string $tip     'poslovi' | 'radnici' | 'lokali'
 * @var array  $filters trenutne vrednosti filtera
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

// Podaci iz get_template_part( 'template-parts/berza-filteri', null, array( 'tip' => …, 'filters' => … ) ).
$tip     = $args['tip'] ?? null;
$filters = $args['filters'] ?? null;

$smena_f = function ( $k ) use ( $filters ) {
	return isset( $filters[ $k ] ) && ! is_array( $filters[ $k ] ) ? (string) $filters[ $k ] : '';
};
$smena_l = function ( $k ) use ( $filters ) {
	return isset( $filters[ $k ] ) ? (array) $filters[ $k ] : array();
};

/**
 * Sekcija sa čipovima za višestruki izbor (name="kljuc[]").
 */
$smena_cipovi = function ( $naslov, $kljuc, $opcije, $otvoreno = true ) use ( $smena_l ) {
	$izabrano = $smena_l( $kljuc );
	?>
	<details <?php echo ( $otvoreno || $izabrano ) ? 'open' : ''; ?>>
		<summary><?php echo esc_html( $naslov ); ?><?php echo $izabrano ? ' <span class="smena-filter-broj">' . count( $izabrano ) . '</span>' : ''; ?></summary>
		<fieldset class="smena-chips mt-3">
			<legend class="sr-only"><?php echo esc_html( $naslov ); ?> – može više</legend>
			<?php foreach ( $opcije as $smena_val => $smena_label ) : ?>
				<label class="smena-chip-check"><input type="checkbox" name="<?php echo esc_attr( $kljuc ); ?>[]" value="<?php echo esc_attr( $smena_val ); ?>" <?php checked( in_array( (string) $smena_val, $izabrano, true ) ); ?>><span><?php echo esc_html( $smena_label ); ?></span></label>
			<?php endforeach; ?>
		</fieldset>
	</details>
	<?php
};
?>
<div class="smena-fioka-pozadina lg:hidden" data-fioka-pozadina="filteri"></div>
<aside id="filteri" class="smena-fioka lg-static" data-fioka aria-label="Filteri">
	<div class="mb-3 flex items-center gap-2 lg:mb-4">
		<h2 class="font-display text-xl font-semibold text-foreground lg:text-2xl">Filteri</h2>
		<?php echo smena_pomoc_link( 'pretraga-i-filteri', 'Kako?' ); // phpcs:ignore WordPress.Security.EscapeOutput -- Uputstvo (pomoc/). ?>
		<span class="flex-1"></span>
		<button type="button" class="smena-ikona-dugme lg:hidden" data-fioka-zatvori aria-label="Zatvori filtere"><?php echo smena_icon( 'zatvori', 'size-5' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
	</div>

	<form method="get" class="smena-filteri" action="<?php echo esc_url( smena_lista_osnova() ); ?>">
		<?php if ( 'lokali' !== $tip && $smena_f( 'q' ) ) : ?><input type="hidden" name="q" value="<?php echo esc_attr( $smena_f( 'q' ) ); ?>"><?php endif; ?>
		<?php if ( $smena_f( 'sort' ) ) : ?><input type="hidden" name="sort" value="<?php echo esc_attr( $smena_f( 'sort' ) ); ?>"><?php endif; ?>

		<?php if ( 'radnici' !== $tip ) : ?>
			<details open class="pt-0">
				<summary><?php echo 'lokali' === $tip ? 'Naziv i grad' : 'Lokacija'; ?></summary>
				<div class="mt-3 flex flex-col gap-2">
					<?php if ( 'lokali' === $tip ) : ?>
						<label class="sr-only" for="f-naziv">Naziv lokala</label>
						<input id="f-naziv" type="search" name="q" value="<?php echo esc_attr( $smena_f( 'q' ) ); ?>" placeholder="Naziv lokala" class="smena-input">
					<?php endif; ?>
					<label class="sr-only" for="f-grad">Grad ili opština</label>
					<input id="f-grad" type="search" name="grad" value="<?php echo esc_attr( $smena_f( 'grad' ) ); ?>" placeholder="Grad ili opština, npr. Beograd" class="smena-input">
				</div>
			</details>
		<?php endif; ?>

		<?php if ( 'poslovi' === $tip && 'radnik' === smena_current_role() ) : ?>
			<details open>
				<summary>Za mene</summary>
				<label class="smena-check mt-3 text-sm font-medium">
					<input type="checkbox" name="za_mene" value="1" <?php checked( '' !== $smena_f( 'za_mene' ) ); ?>>
					<span>Samo za mene <span class="block font-normal text-muted-foreground">moja zanimanja i moji slobodni termini</span></span>
				</label>
			</details>
		<?php endif; ?>

		<?php if ( 'radnici' === $tip ) : ?>
			<details open class="pt-0">
				<summary>Stalno zaposlenje</summary>
				<label class="smena-check mt-3 text-sm font-medium">
					<input type="checkbox" name="stalno" value="1" <?php checked( '' !== $smena_f( 'stalno' ) ); ?>>
					<span>Samo dostupni i za stalno zaposlenje</span>
				</label>
			</details>
		<?php endif; ?>

		<?php if ( 'lokali' !== $tip ) : ?>
			<?php /* Datum: polje + iskačući kalendar (više dana), kao u "Moj raspored" – template-parts/datum-izbor.php. */ ?>
			<details open>
				<summary><?php echo 'poslovi' === $tip ? 'Datum smene' : 'Slobodan na dan'; ?><?php echo $smena_l( 'datum' ) ? ' <span class="smena-filter-broj">' . count( $smena_l( 'datum' ) ) . '</span>' : ''; ?></summary>
				<div class="mt-3">
					<?php get_template_part( 'template-parts/datum-izbor', null, array( 'izabrano' => $smena_l( 'datum' ), 'stil' => 'filter' ) ); ?>
				</div>
			</details>
			<?php $smena_cipovi( 'Zanimanje', 'zanimanje', smena_zanimanja() ); ?>

			<?php /* Cena rada: klizač od–do. */ ?>
			<details open>
				<summary><?php echo 'poslovi' === $tip ? 'Naknada' : 'Tražena dnevnica'; ?><?php echo $smena_l( 'cena' ) ? ' <span class="smena-filter-broj">1</span>' : ''; ?></summary>
				<div class="mt-3">
					<?php
					// Klizač od–do: poslovi = naknada preračunata na jednu smenu (mesečne plate nisu u klizaču), radnici = tražena dnevnica.
					// Ceo opseg = bez filtera (polja se ne šalju). Ko ne sme da vidi iznose vidi zaključan klizač sa objašnjenjem.
					// Funkcije: inc/filteri.php (smena_cena_opseg, smena_get_cena). JS: smena.js odeljak 8. CSS: src/izgled.css "Klizač cene".
					$smena_cena_pristup = 'poslovi' === $tip ? smena_vidi_detalje_oglasa() : ( smena_poslodavac_aktivan() || current_user_can( 'manage_options' ) );
					$smena_cena_izbor   = $smena_l( 'cena' );
					list( $smena_min, $smena_max ) = smena_cena_opseg( $tip );
					$smena_od  = ! empty( $smena_cena_izbor[0] ) ? (int) $smena_cena_izbor[0] : $smena_min;
					$smena_do  = ! empty( $smena_cena_izbor[1] ) ? (int) $smena_cena_izbor[1] : $smena_max;
					$smena_rsd = fn( $v ) => number_format( (float) $v, 0, ',', '.' );
					?>
					<div class="smena-cena<?php echo $smena_cena_pristup ? '' : ' is-zakljucano'; ?>" data-cena data-min="<?php echo (int) $smena_min; ?>" data-max="<?php echo (int) $smena_max; ?>">
						<p class="flex items-baseline justify-between gap-2 text-sm font-bold text-foreground">
							<span><span data-cena-od-tekst><?php echo esc_html( $smena_rsd( $smena_od ) ); ?></span> – <span data-cena-do-tekst><?php echo esc_html( $smena_rsd( $smena_do ) ); ?></span> RSD</span>
							<span class="text-xs font-semibold text-muted-foreground"><?php echo 'poslovi' === $tip ? 'po smeni' : 'dnevnica'; ?></span>
						</p>
						<div class="smena-cena-traka" style="--od: <?php echo esc_attr( (string) ( $smena_max > $smena_min ? round( ( $smena_od - $smena_min ) / ( $smena_max - $smena_min ) * 100, 2 ) : 0 ) ); ?>%; --do: <?php echo esc_attr( (string) ( $smena_max > $smena_min ? round( ( $smena_do - $smena_min ) / ( $smena_max - $smena_min ) * 100, 2 ) : 100 ) ); ?>%;">
							<input type="range" name="cena_od" min="<?php echo (int) $smena_min; ?>" max="<?php echo (int) $smena_max; ?>" step="<?php echo (int) SMENA_CENA_KORAK; ?>" value="<?php echo (int) $smena_od; ?>" aria-label="Najmanje (RSD)" data-cena-od<?php disabled( ! $smena_cena_pristup ); ?>>
							<input type="range" name="cena_do" min="<?php echo (int) $smena_min; ?>" max="<?php echo (int) $smena_max; ?>" step="<?php echo (int) SMENA_CENA_KORAK; ?>" value="<?php echo (int) $smena_do; ?>" aria-label="Najviše (RSD)" data-cena-do<?php disabled( ! $smena_cena_pristup ); ?>>
						</div>
						<p class="mt-1 flex justify-between text-[11px] text-muted-foreground"><span><?php echo esc_html( $smena_rsd( $smena_min ) ); ?></span><span><?php echo esc_html( $smena_rsd( $smena_max ) ); ?></span></p>
						<?php if ( ! $smena_cena_pristup ) : ?>
							<p class="smena-help mt-2">🔒
								<?php if ( 'poslovi' === $tip ) : ?>
									<a class="smena-link" href="<?php echo esc_url( smena_page_url( 'prijava' ) ); ?>">Prijavi se</a> da filtriraš po naknadi.
								<?php else : ?>
									Filter po dnevnici je za lokale sa <a class="smena-link" href="<?php echo esc_url( smena_page_url( 'pretplata' ) ); ?>">pretplatom</a>.
								<?php endif; ?>
							</p>
						<?php elseif ( 'poslovi' === $tip ) : ?>
							<p class="smena-help mt-2">Naknada po satu je preračunata na celu smenu. Oglasi sa mesečnom platom nisu u ovom filteru.</p>
						<?php endif; ?>
					</div>
				</div>
			</details>
		<?php endif; ?>

		<?php if ( 'poslovi' === $tip ) : ?>
			<?php $smena_cipovi( 'Vrsta angažovanja', 'vrsta', smena_vrste_angazovanja(), false ); ?>
		<?php endif; ?>

		<?php if ( 'poslovi' !== $tip ) : ?>
			<?php $smena_cipovi( 'lokali' === $tip ? 'Tip lokala' : 'Voli da radi u', 'tip_lokala', smena_tipovi_lokala(), 'lokali' === $tip ); ?>
		<?php endif; ?>

		<?php if ( 'radnici' === $tip ) : ?>
			<?php $smena_cipovi( 'Doba dana', 'doba', smena_doba_dana(), false ); ?>
		<?php endif; ?>

		<button type="submit" class="smena-btn mt-5 rounded-lg">Primeni filtere</button>
		<a href="<?php echo esc_url( smena_lista_osnova() ); ?>" class="smena-link mt-3 self-center">Poništi filtere</a>
	</form>
</aside>
