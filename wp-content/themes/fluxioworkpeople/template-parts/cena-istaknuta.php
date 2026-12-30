<?php
/**
 * Istaknuta cena: naknada na oglasu ili tražena dnevnica radnika.
 *
 * Na mobilnom se prikazuje odmah ispod naslova (vidi se bez skrolovanja), na desktopu u bočnoj koloni.
 *
 * Promenljive:
 *   $oglas_id  ILI  $radnik_id
 *   $pristup   – da li korisnik sme da vidi iznos (oglas: prijavljen; radnik: pretplata / svoj profil)
 *   $klasa     – dodatne klase (npr. 'lg:hidden' ili 'hidden lg:flex')
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

// Podaci iz get_template_part( 'template-parts/cena-istaknuta', null, array( 'oglas_id' => …, 'radnik_id' => …, 'pristup' => …, 'klasa' => … ) ).
$oglas_id  = $args['oglas_id'] ?? null;
$radnik_id = $args['radnik_id'] ?? null;
$pristup   = $args['pristup'] ?? null;
$klasa     = $args['klasa'] ?? null;

$smena_klasa = isset( $klasa ) ? $klasa : '';
$smena_oglas = ! empty( $oglas_id );

if ( $smena_oglas ) {
	$smena_iznos = (float) smena_meta( $oglas_id, 'naknada', 0 );
	$smena_po    = smena_label( smena_naknada_tipovi(), smena_meta( $oglas_id, 'naknada_tip', 'po-smeni' ) );
	$smena_nasl  = 'Naknada';
	$smena_ispod = smena_meta( $oglas_id, 'isplata', 'Isplata po dogovoru' );
	$smena_zakl  = 'Iznos vide prijavljeni radnici';
	$smena_link  = array( smena_page_url( 'registracija', array( 'uloga' => 'radnik' ) ), 'Besplatan profil →' );
} else {
	$smena_iznos = (float) smena_meta( $radnik_id, 'dnevnica', 0 );
	$smena_tekst = smena_radnik_raspon_tekst( $radnik_id ); // "5.000–10.000 RSD"
	$smena_dnev  = smena_radnik_dnevnice( $radnik_id );     // po zanimanju
	$smena_po    = 'dan';
	$smena_nasl  = 'Tražena dnevnica';
	$smena_ispod = '';
	$smena_zakl  = 'Iznos vide poslodavci sa pretplatom';
	$smena_link  = array( smena_page_url( 'pretplata' ), 'Pretplata →' );
	if ( $pristup && ! $smena_iznos ) {
		return; // Radnik nije upisao dnevnicu.
	}
}
?>
<div class="<?php echo esc_attr( trim( 'flex flex-col gap-1 rounded-2xl border border-primary/30 bg-secondary px-4 py-3 ' . $smena_klasa ) ); ?>">
	<p class="text-xs font-bold tracking-wide text-secondary-foreground uppercase"><?php echo esc_html( $smena_nasl ); ?></p>
	<?php if ( $pristup ) : ?>
		<p class="font-display text-3xl leading-tight font-bold text-primary"><?php echo esc_html( $smena_oglas ? smena_rsd( $smena_iznos ) : $smena_tekst ); ?> <span class="font-sans text-base font-normal text-muted-foreground">/ <?php echo esc_html( mb_strtolower( $smena_po ) ); ?></span></p>
		<?php if ( ! $smena_oglas && count( $smena_dnev ) > 1 ) : ?>
			<ul class="mt-1 flex flex-col gap-0.5 text-sm text-secondary-foreground">
				<?php foreach ( $smena_dnev as $smena_z => $smena_v ) : ?>
					<li class="flex justify-between gap-3"><span><?php echo esc_html( smena_label( smena_zanimanja(), $smena_z ) ); ?></span><strong><?php echo esc_html( smena_rsd( $smena_v ) ); ?></strong></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
		<?php if ( $smena_ispod ) : ?>
			<p class="text-sm text-secondary-foreground"><?php echo esc_html( $smena_ispod ); ?></p>
		<?php endif; ?>
	<?php else : ?>
		<p class="flex flex-wrap items-center gap-x-2 text-base font-bold"><?php echo smena_icon( 'lock', 'size-4' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php echo esc_html( $smena_zakl ); ?>
			<a class="smena-link text-sm font-medium" href="<?php echo esc_url( $smena_link[0] ); ?>"><?php echo esc_html( $smena_link[1] ); ?></a>
		</p>
	<?php endif; ?>
</div>
