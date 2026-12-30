<?php
/**
 * Traka iznad rezultata: "Svih 320 … pronađeno", sortiranje i (na mobilnom) dugme "Filteri".
 *
 * @var int    $ukupno
 * @var string $jedan, $dva, $pet  množina (npr. 'oglas', 'oglasa', 'oglasa')
 * @var array  $filters            trenutni filteri (čuvaju se pri sortiranju)
 * @var array  $sortovi            [ vrednost => naziv ], prvi je podrazumevan
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

// Podaci iz get_template_part( 'template-parts/rezultati-traka', null, array( 'ukupno' => …, 'jedan' => …, 'dva' => …, 'pet' => …, 'filters' => …, 'sortovi' => … ) ).
$ukupno  = $args['ukupno'] ?? null;
$jedan   = $args['jedan'] ?? null;
$dva     = $args['dva'] ?? null;
$pet     = $args['pet'] ?? null;
$filters = $args['filters'] ?? null;
$sortovi = $args['sortovi'] ?? null;

$smena_aktivnih = smena_filter_broj_aktivnih( $filters );
?>
<div class="flex flex-wrap items-center justify-between gap-3">
	<p class="text-sm text-muted-foreground">Ukupno <strong class="font-bold text-foreground"><?php echo esc_html( number_format( (int) $ukupno, 0, ',', '.' ) ); ?></strong> <?php echo esc_html( smena_plural( (int) $ukupno, $jedan, $dva, $pet ) ); ?><?php echo ! empty( $filters['q'] ) ? ' za „' . esc_html( $filters['q'] ) . '"' : ''; ?></p>
	<div class="flex flex-wrap items-center justify-end gap-2">
		<form method="get" class="flex min-w-0 items-center gap-2" action="<?php echo esc_url( smena_lista_osnova() ); ?>">
			<?php foreach ( $filters as $smena_k => $smena_v ) : ?>
				<?php
				if ( in_array( $smena_k, array( 'sort', 'za_radnika', 'prikaz' ), true ) ) {
					continue;
				}
				if ( 'cena' === $smena_k ) { // Klizač cene: cena_od / cena_do.
					if ( 2 === count( (array) $smena_v ) ) {
						echo '<input type="hidden" name="cena_od" value="' . (int) $smena_v[0] . '"><input type="hidden" name="cena_do" value="' . (int) $smena_v[1] . '">';
					}
					continue;
				}
				// Višestruki izbor (zanimanje[], datum[]…) se čuva kao lista.
				foreach ( is_array( $smena_v ) ? $smena_v : array( $smena_v ) as $smena_jedna ) :
					if ( '' === (string) $smena_jedna ) {
						continue;
					}
					?>
					<input type="hidden" name="<?php echo esc_attr( $smena_k . ( is_array( $smena_v ) ? '[]' : '' ) ); ?>" value="<?php echo esc_attr( $smena_jedna ); ?>">
				<?php endforeach; ?>
			<?php endforeach; ?>
			<label for="sort" class="hidden text-sm font-bold text-foreground sm:block">Sortiraj:</label>
			<select id="sort" name="sort" class="smena-sort" data-sort>
				<?php foreach ( $sortovi as $smena_v => $smena_l ) : ?>
					<option value="<?php echo esc_attr( $smena_v ); ?>" <?php selected( isset( $filters['sort'] ) ? $filters['sort'] : '', $smena_v ); ?>><?php echo esc_html( $smena_l ); ?></option>
				<?php endforeach; ?>
			</select>
			<noscript><button type="submit" class="smena-link">OK</button></noscript>
		</form>
		<?php $smena_pr = smena_prikaz(); ?>
		<div class="flex items-center gap-1 rounded-full border border-input bg-card p-0.5" role="group" aria-label="Prikaz">
			<a href="<?php echo esc_url( add_query_arg( 'prikaz', 'grid' ) ); ?>" class="grid size-8 place-items-center rounded-full <?php echo 'grid' === $smena_pr ? 'bg-brand text-white' : 'text-muted-foreground hover:text-foreground'; ?>" data-prikaz="grid" aria-label="Prikaz u mreži"<?php echo 'grid' === $smena_pr ? ' aria-current="true"' : ''; ?>><?php echo smena_icon( 'dash', 'size-4' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
			<a href="<?php echo esc_url( add_query_arg( 'prikaz', 'lista' ) ); ?>" class="grid size-8 place-items-center rounded-full <?php echo 'lista' === $smena_pr ? 'bg-brand text-white' : 'text-muted-foreground hover:text-foreground'; ?>" data-prikaz="lista" aria-label="Prikaz kao lista"<?php echo 'lista' === $smena_pr ? ' aria-current="true"' : ''; ?>><?php echo smena_icon( 'lista', 'size-4' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
		</div>
		<button type="button" class="inline-flex min-h-9 items-center gap-2 rounded-full bg-brand px-4 text-xs font-bold text-white lg:hidden" data-fioka-otvori="filteri" aria-controls="filteri">
			<?php echo smena_icon( 'filter', 'size-4' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> Filteri<?php echo $smena_aktivnih ? ' (' . (int) $smena_aktivnih . ')' : ''; ?>
		</button>
	</div>
</div>
