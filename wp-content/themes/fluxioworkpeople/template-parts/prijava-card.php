<?php
/**
 * Kartica prijave/poziva sa dugmićima koji zavise od statusa i uloge.
 *
 * @var int    $prijava_id
 * @var string $role 'radnik' | 'poslodavac' (ko gleda)
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

// Podaci iz get_template_part( 'template-parts/prijava-card', null, array( 'prijava_id' => …, 'role' => … ) ).
$prijava_id = $args['prijava_id'] ?? null;
$role       = $args['role'] ?? null;

$smena_p        = smena_prijava_data( $prijava_id );
$smena_oglas    = $smena_p['oglas_id'];
$smena_primalac = smena_prijava_primalac( $smena_p );
$smena_druga    = 'radnik' === $role ? $smena_p['poslodavac_id'] : $smena_p['radnik_id'];
$smena_status   = $smena_p['status'];
$smena_danas    = current_time( 'Y-m-d' );
$smena_prosla   = smena_meta( $smena_oglas, 'datum' ) <= $smena_danas;
$smena_chat     = smena_page_url( 'poruke', array( 'sa' => $smena_druga, 'oglas_id' => $smena_oglas ) ); // Čet o ovoj smeni (pregovor).

// Naslov kartice (kicker).
if ( 'ceka' === $smena_status ) {
	if ( $role === $smena_primalac ) {
		$smena_kicker = 'poziv' === $smena_p['tip'] ? 'Nov poziv · čeka tvoj odgovor' : 'Nova prijava';
	} else {
		$smena_kicker = 'poziv' === $smena_p['tip'] ? 'Poziv poslat · čeka odgovor' : 'Prijava poslata · čeka odgovor';
	}
} elseif ( 'dogovor' === $smena_status ) {
	$smena_kicker = $smena_p[ 'potvrda_' . $role ] ? 'Dogovor · čeka se potvrda druge strane' : 'Dogovor · čeka tvoju potvrdu';
} else {
	$smena_kicker = smena_label( smena_prijava_statusi(), $smena_status );
}

$smena_akcija_potrebna = ( 'ceka' === $smena_status && $role === $smena_primalac ) || ( 'dogovor' === $smena_status && ! $smena_p[ 'potvrda_' . $role ] );
?>
<article class="smena-card flex flex-col gap-3 p-5 sm:p-6 <?php echo $smena_akcija_potrebna ? 'border-teal-900' : ''; ?>">
	<p class="smena-kicker <?php echo in_array( $smena_status, array( 'otkazana', 'nedolazak' ), true ) ? 'text-amber-800' : ''; ?>"><?php echo esc_html( $smena_kicker ); ?></p>

	<?php if ( 'radnik' === $role ) : ?>
		<div>
			<a href="<?php echo esc_url( get_permalink( $smena_oglas ) ); ?>" class="text-base font-medium text-gray-800 no-underline hover:underline">
				<?php echo esc_html( smena_label( smena_zanimanja(), smena_meta( $smena_oglas, 'zanimanje' ) ) . ' · ' . get_the_title( $smena_druga ) ); ?>
			</a>
			<p class="text-sm text-teal-900"><?php echo esc_html( smena_ocena_text( $smena_druga ) ); ?> · ocene radnika</p>
		</div>
	<?php else : ?>
		<div class="flex items-center gap-3">
			<?php echo smena_avatar( $smena_druga, 'size-11', smena_vidi_kontakt_radnika( $smena_druga ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<div>
				<a href="<?php echo esc_url( get_permalink( $smena_druga ) ); ?>" class="text-base font-medium text-gray-800 no-underline hover:underline"><?php echo esc_html( get_the_title( $smena_druga ) ); ?></a>
				<p class="text-sm text-teal-900"><?php echo esc_html( smena_ocena_text( $smena_druga ) ); ?> · ocene poslodavaca</p>
			</div>
		</div>
		<p class="text-sm text-gray-800">
			<?php
			$smena_isk = (float) smena_meta( $smena_druga, 'iskustvo', 0 );
			echo esc_html( ( $smena_isk ? str_replace( '.', ',', $smena_isk ) . ' god. iskustva · ' : '' ) . smena_meta( $smena_druga, 'grad' ) );
			?>
			<br><span class="text-grey-46"><?php echo esc_html( get_the_title( $smena_oglas ) ); ?></span>
		</p>
	<?php endif; ?>

	<p class="text-sm text-gray-800">
		<?php echo esc_html( smena_datum_kratko( smena_meta( $smena_oglas, 'datum' ) ) . ' · ' . smena_vreme( smena_meta( $smena_oglas, 'vreme_od' ), smena_meta( $smena_oglas, 'vreme_do' ) ) ); ?><br>
		<?php echo esc_html( smena_rsd( smena_meta( $smena_oglas, 'naknada', 0 ) ) . ' · ' . smena_meta( $smena_oglas, 'grad' ) ); ?>
	</p>

	<?php if ( $smena_p['poruka'] ) : ?>
		<p class="rounded-xl bg-grey-96 p-3 text-sm text-gray-800">„<?php echo esc_html( $smena_p['poruka'] ); ?>“</p>
	<?php endif; ?>

	<?php if ( $smena_p['razlog'] ) : ?>
		<p class="text-sm text-amber-800">Razlog: <?php echo esc_html( $smena_p['razlog'] ); ?></p>
	<?php endif; ?>

	<?php /* ------------------------- Akcije ------------------------- */ ?>

	<?php if ( 'ceka' === $smena_status && $role === $smena_primalac ) : ?>
		<div class="grid gap-2 sm:grid-cols-2">
			<?php echo smena_akcija_form( $prijava_id, 'prihvati', 'poziv' === $smena_p['tip'] ? 'Prihvati poziv' : 'Prihvati prijavu' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<?php echo smena_akcija_form( $prijava_id, 'odbij', 'poziv' === $smena_p['tip'] ? 'Odbij poziv' : 'Odbij prijavu', 'smena-btn-outline' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		</div>
		<a class="smena-link" href="<?php echo esc_url( $smena_chat ); ?>"><?php echo 'radnik' === $role ? 'Pitaj poslodavca u četu →' : 'Pošalji poruku pre odluke →'; ?></a>
		<p class="smena-muted">Prihvatanje otvara dogovor. Odbijanje pre obostrane potvrde je bez penala.</p>

	<?php elseif ( 'ceka' === $smena_status ) : ?>
		<?php echo smena_akcija_form( $prijava_id, 'povuci', 'radnik' === $role ? 'Povuci prijavu bez penala →' : 'Povuci poziv bez penala →', 'smena-link text-left' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>

	<?php elseif ( 'dogovor' === $smena_status ) : ?>
		<?php if ( ! $smena_p[ 'potvrda_' . $role ] ) : ?>
			<p class="smena-muted">Potvrdom prihvataš termin, adresu i naknadu iz oglasa. Posle obostrane potvrde važe pravila otkazivanja.</p>
			<div class="grid gap-2 sm:grid-cols-2">
				<?php echo smena_akcija_form( $prijava_id, 'potvrdi', 'Potvrdi smenu' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<?php echo smena_akcija_form( $prijava_id, 'odbij', 'Odbij dogovor', 'smena-btn-outline' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</div>
		<?php else : ?>
			<p class="text-sm text-teal-900">Ti si potvrdio ✓ · čeka se potvrda druge strane</p>
			<?php echo smena_pomoc_link( 'otkazivanje-smene', 'Kako da odustanem?' ); // phpcs:ignore WordPress.Security.EscapeOutput -- Uputstvo (pomoc/). ?>
			<?php echo smena_akcija_form( $prijava_id, 'odbij', 'Odustani od dogovora bez penala →', 'smena-link text-left' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<?php endif; ?>
		<a class="smena-btn-outline" href="<?php echo esc_url( $smena_chat ); ?>">Otvori dogovor u četu</a>

	<?php elseif ( 'potvrdjena' === $smena_status ) : ?>
		<a class="smena-btn" href="<?php echo esc_url( $smena_chat ); ?>">Otvori dogovor u četu</a>
		<?php if ( $smena_prosla ) : ?>
			<div class="grid gap-2 sm:grid-cols-2">
				<?php echo smena_akcija_form( $prijava_id, 'zavrsi', 'Smena je završena', 'smena-btn-outline' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<?php if ( 'poslodavac' === $role ) : ?>
					<details>
						<summary class="smena-link cursor-pointer text-amber-800">Prijavi nedolazak →</summary>
						<div class="mt-2"><?php echo smena_akcija_form( $prijava_id, 'nedolazak', 'Potvrdi nedolazak', 'smena-btn-outline', 'Kratko opiši šta se desilo' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
					</details>
				<?php endif; ?>
			</div>
		<?php else : ?>
			<details>
				<summary class="smena-link cursor-pointer text-amber-800">Otkaži potvrđenu smenu →</summary>
				<div class="mt-2 flex flex-col gap-2">
					<p class="rounded-xl bg-orange-50 p-3 text-sm text-amber-800">Otkazivanje potvrđene smene ulazi u evidenciju i smanjuje pokazatelj pouzdanosti. Navedi razlog – opravdani slučajevi se izuzimaju posle provere.</p>
					<?php echo smena_pomoc_link( 'otkazivanje-smene', 'Kako se otkazuje smena?' ); // phpcs:ignore WordPress.Security.EscapeOutput -- Uputstvo (pomoc/). ?>
					<?php echo smena_akcija_form( $prijava_id, 'otkazi', 'Otkaži smenu', 'smena-btn-outline', 'Razlog otkazivanja' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				</div>
			</details>
		<?php endif; ?>

	<?php elseif ( 'zavrsena' === $smena_status && ! $smena_p[ 'ocenio_' . $role ] ) : ?>
		<a class="smena-btn" href="<?php echo esc_url( smena_page_url( 'ocene' ) ); ?>">Oceni <?php echo 'radnik' === $role ? 'poslodavca' : 'radnika'; ?></a>
	<?php endif; ?>
</article>
