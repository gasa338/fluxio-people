<?php
/**
 * Hero javnih lista: naslov, podnaslov i BRZA PRETRAGA.
 *
 *  - Poslovi i radnici: "Kada?" (datumi) + "Zanimanje" – oba višestruki izbor, bez traženja po imenu.
 *  - Lokali:            "Tip lokala" (višestruki izbor) + "Grad".
 *
 * Polja su padajući paneli sa čipovima (<details>), rade i bez JavaScript-a; smena.js ispisuje izabrano u naslovu polja
 * i zatvara drugi panel kad se jedan otvori. Pretraga šalje iste parametre kao filteri (inc/filteri.php).
 *
 * @var string $naslov
 * @var string $podnaslov
 * @var string $akcija  URL na koji ide pretraga
 * @var array  $filters trenutni filteri
 * @var string $drugo   'zanimanje' (podrazumevano) | 'tip_lokala'
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

// Podaci iz get_template_part( 'template-parts/hero', null, array( 'naslov' => …, 'podnaslov' => …, 'akcija' => …, 'filters' => …, 'drugo' => … ) ).
$naslov    = $args['naslov'] ?? null;
$podnaslov = $args['podnaslov'] ?? null;
$akcija    = $args['akcija'] ?? null;
$filters   = $args['filters'] ?? null;
$drugo     = $args['drugo'] ?? null;

$smena_lokali = isset( $drugo ) && 'tip_lokala' === $drugo;
$smena_izb    = function ( $k ) use ( $filters ) {
	return isset( $filters[ $k ] ) ? (array) $filters[ $k ] : array();
};

/**
 * Polje sa padajućim panelom čipova.
 */
$smena_polje = function ( $naslov, $kljuc, $opcije, $prazno ) use ( $smena_izb ) {
	$izabrano = $smena_izb( $kljuc );
	$nazivi   = array_values( array_intersect_key( $opcije, array_flip( $izabrano ) ) );
	$tekst    = $nazivi ? ( count( $nazivi ) > 2 ? $nazivi[0] . ', ' . $nazivi[1] . ' +' . ( count( $nazivi ) - 2 ) : implode( ', ', $nazivi ) ) : $prazno;
	?>
	<details class="smena-hero-polje" data-hero-polje>
		<summary>
			<span class="smena-hero-oznaka"><?php echo esc_html( $naslov ); ?></span>
			<span class="smena-hero-vrednost<?php echo $nazivi ? ' is-izabrano' : ''; ?>" data-hero-tekst data-prazno="<?php echo esc_attr( $prazno ); ?>"><?php echo esc_html( $tekst ); ?></span>
		</summary>
		<div class="smena-hero-panel">
			<fieldset class="smena-chips">
				<legend class="sr-only"><?php echo esc_html( $naslov ); ?> – može više</legend>
				<?php foreach ( $opcije as $smena_v => $smena_l ) : ?>
					<label class="smena-chip-check"><input type="checkbox" name="<?php echo esc_attr( $kljuc ); ?>[]" value="<?php echo esc_attr( $smena_v ); ?>" data-naziv="<?php echo esc_attr( $smena_l ); ?>" <?php checked( in_array( (string) $smena_v, $izabrano, true ) ); ?>><span><?php echo esc_html( $smena_l ); ?></span></label>
				<?php endforeach; ?>
			</fieldset>
			<p class="smena-help mt-3">Možeš izabrati više.</p>
		</div>
	</details>
	<?php
};
?>
<section class="smena-hero">
	<div class="smena-container">
		<h1 class="smena-hero-title"><?php echo esc_html( $naslov ); ?></h1>
		<p class="smena-hero-lead"><?php echo esc_html( $podnaslov ); ?></p>
		<form method="get" action="<?php echo esc_url( $akcija ); ?>" class="smena-hero-search" role="search">
			<?php if ( $smena_lokali ) : ?>
				<?php $smena_polje( 'Tip lokala', 'tip_lokala', smena_tipovi_lokala(), 'Svi tipovi' ); ?>
				<label class="smena-hero-polje">
					<span class="smena-hero-oznaka">Grad</span>
					<input type="search" name="grad" value="<?php echo esc_attr( isset( $filters['grad'] ) ? $filters['grad'] : '' ); ?>" placeholder="npr. Beograd">
				</label>
			<?php else : ?>
				<?php get_template_part( 'template-parts/datum-izbor', null, array( 'izabrano' => $smena_izb( 'datum' ), 'stil' => 'hero', 'prazno' => 'Bilo kog dana' ) ); // Iskačući kalendar. ?>
				<?php $smena_polje( 'Zanimanje', 'zanimanje', smena_zanimanja(), 'Sva zanimanja' ); ?>
			<?php endif; ?>
			<button type="submit">Traži</button>
		</form>
	</div>
</section>
