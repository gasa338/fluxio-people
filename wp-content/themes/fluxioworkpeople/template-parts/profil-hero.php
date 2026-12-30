<?php
/**
 * Tamna traka na vrhu profila (kao "Candidate Profile" u dizajnu): naslov + putanja (Početna › … › Ime).
 *
 * @var string $naslov
 * @var array  $mrvice [ [ naziv, url ], …, [ naziv ] ] – poslednja bez linka
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

// Podaci iz get_template_part( 'template-parts/profil-hero', null, array( 'naslov' => …, 'mrvice' => … ) ).
$naslov = $args['naslov'] ?? null;
$mrvice = $args['mrvice'] ?? null;
?>
<section class="smena-hero pb-12 md:pb-16">
	<div class="smena-container text-center">
		<p class="smena-hero-title text-3xl sm:text-4xl md:text-5xl"><?php echo esc_html( $naslov ); ?></p>
		<nav aria-label="Putanja" class="mt-3">
			<ol class="flex flex-wrap items-center justify-center gap-1.5 text-sm text-white/85">
				<?php foreach ( $mrvice as $smena_i => $smena_m ) : ?>
					<?php if ( $smena_i ) : ?><li aria-hidden="true">›</li><?php endif; ?>
					<li class="max-w-[16rem] truncate">
						<?php if ( ! empty( $smena_m[1] ) ) : ?>
							<a class="text-white/85 no-underline hover:text-highlight" href="<?php echo esc_url( $smena_m[1] ); ?>"><?php echo esc_html( $smena_m[0] ); ?></a>
						<?php else : ?>
							<span class="text-highlight" aria-current="page"><?php echo esc_html( $smena_m[0] ); ?></span>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ol>
		</nav>
	</div>
</section>
