<?php
/**
 * ZAGLAVLJE SAJTA – učitava ga svaki šablon sa get_header().
 *
 *  - <head> (wp_head: CSS, JS, naslov i meta oznake SEO dodatka),
 *  - promo traka i podsetnik planera iznad trake,
 *  - tamnozelena traka: logo (Izgled → Prilagodi → Identitet sajta, inc/logo.php) ·
 *    meni sajta iz Izgled → Meniji (lokacija "Glavni meni") · prijava / kontrolna tabla,
 *  - na mobilnom: logo + dugme koje otvara meni u fioci sleva.
 *
 * Stavke menija prvog nivoa su u traci; stavka sa podstavkama je padajući meni. Ikonica stavke = CSS klasa "ikona-{ime}".
 * Ako meni nije dodeljen, prikazuju se samo Radnici / Oglasi / Poslodavci.
 * Zaglavlje je ISTO na svim stranicama (i u kontrolnoj tabli – tamo je ispod njega bočni meni naloga).
 *
 * Zatvara se u footer.php (</div class="smena-sajt">, wp_footer).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="smena-preskoci" href="#sadrzaj">Preskoči na sadržaj</a>
<div class="smena-sajt">
<header class="smena-site-header">
<?php
$smena_role   = smena_current_role();
$smena_stablo = smena_meni_stablo( 'smena_glavni' ); // Izgled → Meniji → lokacija "Glavni meni" (podmeniji = padajući meni).
if ( ! $smena_stablo ) {
	// Meni nije dodeljen lokaciji: samo osnovne liste aplikacije.
	foreach ( array( 'radnik' => 'Radnici', 'oglas' => 'Oglasi', 'poslodavac' => 'Poslodavci' ) as $smena_tip => $smena_naziv ) {
		$smena_stablo[] = array(
			'naslov'  => $smena_naziv,
			'url'     => get_post_type_archive_link( $smena_tip ),
			'aktivna' => is_post_type_archive( $smena_tip ) || is_singular( $smena_tip ),
			'novi'    => false,
			'ikona'   => '',
			'deca'    => array(),
		);
	}
}

/**
 * Jedan link menija (traka, padajući meni ili fioka).
 */
$smena_link = function ( $stavka, $klasa, $sa_ikonom ) {
	$ikona = ( $sa_ikonom && $stavka['ikona'] ) ? smena_icon( $stavka['ikona'], 'size-5 shrink-0 opacity-80' ) : '';
	return '<a href="' . esc_url( $stavka['url'] ) . '" class="' . esc_attr( $klasa . ( $stavka['aktivna'] ? ' is-active' : '' ) ) . '"'
		. ( $stavka['aktivna'] ? ' aria-current="page"' : '' )
		. ( $stavka['novi'] ? ' target="_blank" rel="noopener"' : '' ) . '>'
		. $ikona . '<span>' . esc_html( $stavka['naslov'] ) . '</span></a>';
};
$smena_pravi_url = function ( $url ) {
	return $url && '#' !== $url;
};

// Desktop: prvi nivo u traci; stavka sa podstavkama = padajući meni.
ob_start();
foreach ( $smena_stablo as $smena_stavka ) {
	if ( ! $smena_stavka['deca'] ) {
		echo $smena_link( $smena_stavka, 'smena-brandnav whitespace-nowrap', false ); // phpcs:ignore WordPress.Security.EscapeOutput
		continue;
	}
	echo '<details class="smena-meni relative"><summary class="smena-brandnav flex cursor-pointer list-none items-center gap-1 whitespace-nowrap' . ( $smena_stavka['aktivna'] ? ' is-active' : '' ) . '">' . esc_html( $smena_stavka['naslov'] ) . ' ' . smena_icon( 'down', 'size-4' ) . '</summary>'; // phpcs:ignore WordPress.Security.EscapeOutput
	echo '<div class="smena-card absolute top-full left-0 z-50 mt-3 flex w-64 flex-col p-2">';
	$smena_deca = $smena_pravi_url( $smena_stavka['url'] ) ? array_merge( array( array_merge( $smena_stavka, array( 'deca' => array() ) ) ), $smena_stavka['deca'] ) : $smena_stavka['deca'];
	foreach ( $smena_deca as $smena_dete ) {
		echo $smena_link( $smena_dete, 'smena-podmeni-link', true ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
	echo '</div></details>';
}
$smena_traka = ob_get_clean();

// Mobilni (fioka): sve stavke, podstavke uvučene ispod naslova grupe.
ob_start();
foreach ( $smena_stablo as $smena_stavka ) {
	if ( ! $smena_stavka['deca'] || $smena_pravi_url( $smena_stavka['url'] ) ) {
		echo $smena_link( array_merge( $smena_stavka, array( 'aktivna' => $smena_stavka['aktivna'] && ! $smena_stavka['deca'] ) ), 'smena-brandnav flex items-center gap-3', true ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
	if ( $smena_stavka['deca'] ) {
		if ( ! $smena_pravi_url( $smena_stavka['url'] ) ) {
			echo '<p class="smena-fioka-grupa">' . esc_html( $smena_stavka['naslov'] ) . '</p>';
		}
		foreach ( $smena_stavka['deca'] as $smena_dete ) {
			echo $smena_link( $smena_dete, 'smena-brandnav smena-fioka-dete flex items-center gap-3', true ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
	}
}
$smena_linkovi = ob_get_clean();
?>
<?php echo smena_promo_traka_html(); // phpcs:ignore WordPress.Security.EscapeOutput -- Promo poruka (Smena → Promo period). ?>
<?php echo smena_planer_traka_html(); // phpcs:ignore WordPress.Security.EscapeOutput -- "Danas/Sutra radiš…" (planer/inc/podsetnici.php). ?>
<div class="smena-zaglavlje sticky top-0 z-40 bg-brand text-white">
	<div class="smena-container flex h-16 items-center gap-4 md:h-20">
		<?php echo smena_sajt_logo_html( 'zaglavlje', 'text-white' ); // phpcs:ignore WordPress.Security.EscapeOutput -- Logo: Izgled → Prilagodi → Identitet sajta (inc/logo.php). ?>

		<nav class="ml-6 hidden items-center gap-1 lg:flex" aria-label="Glavna navigacija">
			<?php echo $smena_traka; // phpcs:ignore WordPress.Security.EscapeOutput ?>
		</nav>

		<div class="ml-auto flex items-center gap-2 sm:gap-4">
			<?php if ( $smena_role ) : ?>
				<?php if ( 'poslodavac' === $smena_role ) : ?>
					<a href="<?php echo esc_url( smena_page_url( 'objavi-smenu' ) ); ?>" class="hidden text-sm font-bold whitespace-nowrap text-white no-underline hover:text-highlight xl:inline">Objavi oglas</a>
				<?php else : ?>
					<a href="<?php echo esc_url( smena_page_url( 'cv' ) ); ?>" class="hidden text-sm font-bold whitespace-nowrap text-white no-underline hover:text-highlight xl:inline">Moj CV</a>
				<?php endif; ?>
				<a href="<?php echo esc_url( smena_page_url( 'kontrolna-tabla' ) ); ?>" class="smena-btn-lime min-h-10 px-4 sm:px-5"><?php echo smena_icon( 'dash', 'size-4' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <span class="hidden whitespace-nowrap sm:inline lg:hidden xl:inline">Kontrolna tabla</span></a>
			<?php elseif ( is_user_logged_in() ) : ?>
				<a href="<?php echo esc_url( admin_url() ); ?>" class="text-sm font-bold text-highlight no-underline">Administracija</a>
			<?php else : ?>
				<a href="<?php echo esc_url( smena_page_url( 'registracija', array( 'uloga' => 'poslodavac' ) ) ); ?>" class="hidden text-sm font-bold text-white no-underline hover:text-highlight xl:inline">Objavi oglas</a>
				<span class="hidden h-4 w-px bg-white/30 xl:block" aria-hidden="true"></span>
				<a href="<?php echo esc_url( smena_page_url( 'prijava' ) ); ?>" class="text-sm font-bold text-highlight no-underline">Prijava</a>
				<a href="<?php echo esc_url( smena_page_url( 'berza-radnika' ) ); ?>" class="smena-btn-lime hidden min-h-10 sm:inline-flex lg:hidden xl:inline-flex">Pronađi radnike</a>
			<?php endif; ?>
			<button type="button" class="grid size-10 place-items-center rounded-full bg-white/10 text-white lg:hidden" data-fioka-otvori="sajt-meni" aria-controls="sajt-meni" aria-label="Meni"><?php echo smena_icon( 'meni', 'size-6' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
		</div>
	</div>
</div>

<!-- Mobilni meni: fioka sleva -->
<div class="smena-fioka-pozadina lg:hidden" data-fioka-pozadina="sajt-meni"></div>
<nav id="sajt-meni" class="smena-fioka flex flex-col gap-1 bg-brand p-5 lg:hidden" data-fioka aria-label="Meni sajta">
	<div class="mb-4 flex items-center justify-between">
		<?php echo smena_sajt_logo_html( 'zaglavlje', 'text-white' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<button type="button" class="grid size-10 place-items-center rounded-full bg-white/10 text-white" data-fioka-zatvori aria-label="Zatvori meni"><?php echo smena_icon( 'zatvori', 'size-5' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
	</div>
	<div class="smena-fioka-linkovi flex flex-col gap-1"><?php echo $smena_linkovi; // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
	<div class="mt-auto flex flex-col gap-2 pt-6">
		<?php if ( $smena_role ) : ?>
			<a href="<?php echo esc_url( smena_page_url( 'kontrolna-tabla' ) ); ?>" class="smena-btn-lime">Kontrolna tabla</a>
		<?php elseif ( ! is_user_logged_in() ) : ?>
			<a href="<?php echo esc_url( smena_page_url( 'registracija' ) ); ?>" class="smena-btn-lime">Napravi besplatan nalog</a>
			<a href="<?php echo esc_url( smena_page_url( 'prijava' ) ); ?>" class="inline-flex min-h-11 items-center justify-center rounded-full border border-white/30 text-sm font-bold text-white no-underline">Prijava</a>
		<?php endif; ?>
	</div>
</nav>
</header>
