<?php
/**
 * Izbor datuma za filtere i brzu pretragu: polje "Izaberi datum" → klik otvara iskačući KALENDAR
 * (isti izgled kao iskačući prozor u "Moj raspored": na mobilnom odozdo, na desktopu na sredini).
 *
 *  - može više dana (klik na dan ga uključuje/isključuje), "Očisti" i "Primeni";
 *  - u formi su skrivena polja datum[] (inc/filteri.php → smena_get_datumi);
 *  - u panelu filtera "Primeni" odmah šalje formu; u hero pretrazi se šalje dugmetom "Traži";
 *  - bez JavaScript-a: obično polje za datum.
 *
 * JS: assets/js/smena.js (odeljak 6). CSS: src/izgled.css ("Izbor datuma").
 *
 * @var array  $izabrano izabrani datumi (Y-m-d)
 * @var string $stil     'filter' (panel filtera) | 'hero' (brza pretraga)
 * @var string $prazno   tekst kad ništa nije izabrano
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

// Podaci iz get_template_part( 'template-parts/datum-izbor', null, array( 'izabrano' => …, 'stil' => …, 'prazno' => … ) ).
$izabrano = $args['izabrano'] ?? null;
$stil     = $args['stil'] ?? null;
$prazno   = $args['prazno'] ?? null;

$smena_izabrano = isset( $izabrano ) ? (array) $izabrano : array();
$smena_stil     = isset( $stil ) ? $stil : 'filter';
$smena_prazno   = isset( $prazno ) ? $prazno : 'Izaberi datum';
$smena_dani     = smena_next_dates( defined( 'SMENA_DOSTUPNOST_DANA' ) ? SMENA_DOSTUPNOST_DANA : 30 );
$smena_ponuda   = array();
foreach ( $smena_dani as $smena_i => $smena_d ) {
	$smena_ponuda[ $smena_d ] = 0 === $smena_i ? 'Danas' : ( 1 === $smena_i ? 'Sutra' : smena_datum_kratko( $smena_d ) );
}
$smena_nazivi = array_values( array_intersect_key( $smena_ponuda, array_flip( $smena_izabrano ) ) );
$smena_tekst  = $smena_nazivi ? ( count( $smena_nazivi ) > 2 ? $smena_nazivi[0] . ' +' . ( count( $smena_nazivi ) - 1 ) : implode( ', ', $smena_nazivi ) ) : $smena_prazno;
$smena_id     = 'datum-' . wp_unique_id();
$smena_prvi   = (int) gmdate( 'N', strtotime( $smena_dani[0] ) ) - 1; // Prazna polja pre prvog dana (nedelja počinje ponedeljkom).
?>
<div class="smena-datum-izbor<?php echo 'hero' === $smena_stil ? ' smena-hero-polje' : ''; ?>" data-datum-izbor<?php echo 'filter' === $smena_stil ? ' data-datum-posalji' : ''; ?>>
	<span data-datum-inputi>
		<?php foreach ( $smena_izabrano as $smena_d ) : ?>
			<input type="hidden" name="datum[]" value="<?php echo esc_attr( $smena_d ); ?>">
		<?php endforeach; ?>
	</span>

	<?php if ( 'hero' === $smena_stil ) : ?>
		<button type="button" class="smena-hero-dugme" data-datum-otvori aria-haspopup="dialog" aria-controls="<?php echo esc_attr( $smena_id ); ?>">
			<span class="smena-hero-oznaka">Kada?</span>
			<span class="smena-hero-vrednost smena-hero-kalendar<?php echo $smena_nazivi ? ' is-izabrano' : ''; ?>" data-datum-tekst data-prazno="<?php echo esc_attr( $smena_prazno ); ?>"><?php echo esc_html( $smena_tekst ); ?></span>
		</button>
	<?php else : ?>
		<button type="button" class="smena-datum-polje<?php echo $smena_nazivi ? ' is-izabrano' : ''; ?>" data-datum-otvori aria-haspopup="dialog" aria-controls="<?php echo esc_attr( $smena_id ); ?>">
			<?php echo smena_icon( 'smene', 'size-5 shrink-0 text-primary' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<span class="min-w-0 flex-1 truncate" data-datum-tekst data-prazno="<?php echo esc_attr( $smena_prazno ); ?>"><?php echo esc_html( $smena_tekst ); ?></span>
			<?php echo smena_icon( 'down', 'size-4 shrink-0 opacity-60' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		</button>
	<?php endif; ?>

	<noscript><input type="date" name="datum[]" class="smena-input mt-2" min="<?php echo esc_attr( $smena_dani[0] ); ?>" aria-label="Datum"></noscript>

	<dialog id="<?php echo esc_attr( $smena_id ); ?>" class="smena-dialog" data-datum-dialog aria-labelledby="<?php echo esc_attr( $smena_id ); ?>-naslov">
		<div class="flex items-start justify-between gap-4">
			<div>
				<h2 id="<?php echo esc_attr( $smena_id ); ?>-naslov" class="font-display text-2xl font-bold text-foreground">Izaberi datum</h2>
				<p class="mt-1 text-sm text-muted-foreground">Klikni na jedan ili više dana · narednih <?php echo (int) count( $smena_dani ); ?> dana</p>
			</div>
			<button type="button" class="smena-ikona-dugme" data-datum-zatvori aria-label="Zatvori"><?php echo smena_icon( 'zatvori', 'size-5' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
		</div>
		<div class="mt-5 grid grid-cols-7 gap-1.5 text-center text-[11px] font-bold text-muted-foreground" aria-hidden="true">
			<span>Pon</span><span>Uto</span><span>Sre</span><span>Čet</span><span>Pet</span><span>Sub</span><span>Ned</span>
		</div>
		<div class="mt-2 grid grid-cols-7 gap-1.5" role="group" aria-label="Dani">
			<?php for ( $smena_p = 0; $smena_p < $smena_prvi; $smena_p++ ) : ?>
				<span aria-hidden="true"></span>
			<?php endfor; ?>
			<?php foreach ( $smena_dani as $smena_i => $smena_d ) : ?>
				<?php
				$smena_ts  = strtotime( $smena_d . ' UTC' );
				$smena_mes = ( 0 === $smena_i || '1' === gmdate( 'j', $smena_ts ) ) ? mb_substr( smena_meseci()[ (int) gmdate( 'n', $smena_ts ) ], 0, 3 ) : '';
				$smena_da  = in_array( $smena_d, $smena_izabrano, true );
				?>
				<button type="button" class="smena-mini-dan<?php echo 0 === $smena_i ? ' is-danas' : ''; ?><?php echo $smena_da ? ' is-izabran' : ''; ?>" data-datum="<?php echo esc_attr( $smena_d ); ?>" data-naziv="<?php echo esc_attr( $smena_ponuda[ $smena_d ] ); ?>" aria-pressed="<?php echo $smena_da ? 'true' : 'false'; ?>" aria-label="<?php echo esc_attr( smena_datum_kratko( $smena_d ) ); ?>">
					<span class="text-base leading-5 font-bold"><?php echo esc_html( gmdate( 'j', $smena_ts ) ); ?></span>
					<span class="text-[10px] leading-3"><?php echo esc_html( $smena_mes ); ?></span>
				</button>
			<?php endforeach; ?>
		</div>
		<div class="mt-5 flex items-center justify-between gap-3">
			<button type="button" class="smena-link" data-datum-ocisti>Očisti</button>
			<button type="button" class="smena-btn w-auto px-8" data-datum-primeni><?php echo 'filter' === $smena_stil ? 'Primeni' : 'Izaberi'; ?></button>
		</div>
	</dialog>
</div>
