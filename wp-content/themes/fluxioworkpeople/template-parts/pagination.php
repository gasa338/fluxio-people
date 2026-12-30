<?php
/**
 * "Učitaj još" umesto brojeva strana (poslovi, radnici, lokali).
 *
 *  - Dugme je običan link na sledeću stranu (/page/2/, standardna WordPress paginacija) – radi i bez JavaScript-a.
 *  - smena.js (odeljak 10) učitava sledeću stranu u pozadini i DODAJE kartice u listu [data-lista],
 *    pa korisnik ostaje na istom mestu; dugme nestaje kad nema više rezultata.
 *  - "Prikazano 40 od 350" pokazuje koliko je kartica na ekranu.
 *
 * @var WP_Query|null $query   (ili $ukupno + $po_strani + $strana za ručnu podelu)
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

// Podaci iz get_template_part( 'template-parts/pagination', null, array( 'query' => …, 'ukupno' => …, 'po_strani' => …, 'strana' => … ) ).
$query     = $args['query'] ?? null;
$ukupno    = $args['ukupno'] ?? null;
$po_strani = $args['po_strani'] ?? null;
$strana    = $args['strana'] ?? null;

if ( isset( $query ) && $query ) {
	$smena_strana = max( 1, (int) $query->get( 'paged' ) );
	$smena_ukupno = (int) $query->found_posts;
	$smena_po     = max( 1, (int) $query->get( 'posts_per_page' ) );
	$smena_max    = (int) $query->max_num_pages;
} else {
	$smena_strana = max( 1, (int) $strana );
	$smena_ukupno = (int) $ukupno;
	$smena_po     = max( 1, (int) $po_strani );
	$smena_max    = (int) ceil( $smena_ukupno / $smena_po );
}
if ( $smena_ukupno < 1 ) {
	return;
}
$smena_do    = min( $smena_ukupno, $smena_strana * $smena_po );
$smena_od    = ( $smena_strana - 1 ) * $smena_po + 1;
$smena_jos   = $smena_strana < $smena_max ? min( $smena_po, $smena_ukupno - $smena_do ) : 0;
$smena_broj  = fn( $n ) => number_format( (int) $n, 0, ',', '.' );
// Arhiva: standardne strane /page/2/; lista ugrađena van arhive (npr. početna za prijavljene): ?str=2.
$smena_link  = fn( $n ) => smena_arhiva_slug() ? remove_query_arg( 'str', get_pagenum_link( $n ) ) : ( $n > 1 ? add_query_arg( 'str', $n ) : remove_query_arg( 'str' ) );
?>
<nav class="mt-6 flex flex-col items-center gap-3" aria-label="Još rezultata" data-ucitaj-nav data-ukupno="<?php echo (int) $smena_ukupno; ?>">
	<p class="text-sm text-muted-foreground" aria-live="polite">
		Prikazano <strong class="text-foreground" data-ucitaj-prikazano><?php echo esc_html( $smena_od > 1 ? $smena_broj( $smena_od ) . '–' . $smena_broj( $smena_do ) : $smena_broj( $smena_do ) ); ?></strong> od <strong class="text-foreground"><?php echo esc_html( $smena_broj( $smena_ukupno ) ); ?></strong>
	</p>
	<?php if ( $smena_ukupno > 0 && $smena_do > 0 ) : ?>
		<span class="block h-1.5 w-48 overflow-hidden rounded-full bg-muted" aria-hidden="true"><span class="block h-full rounded-full bg-primary transition-all" style="width: <?php echo esc_attr( (string) round( $smena_do / $smena_ukupno * 100 ) ); ?>%" data-ucitaj-traka></span></span>
	<?php endif; ?>
	<?php if ( $smena_jos ) : ?>
		<a class="smena-btn-outline w-auto px-8" href="<?php echo esc_url( $smena_link( $smena_strana + 1 ) ); ?>" data-ucitaj-jos>Učitaj još <?php echo (int) $smena_jos; ?></a>
	<?php endif; ?>
	<?php if ( $smena_strana > 1 ) : ?>
		<a class="smena-link text-sm" href="<?php echo esc_url( $smena_link( 1 ) ); ?>" data-ucitaj-pocetak>← Prikaži od početka</a>
	<?php endif; ?>
</nav>
