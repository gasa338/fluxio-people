<?php
/**
 * Deljenje stranice (oglas, profil radnika, profil lokala) kroz kanale komunikacije.
 *
 *  - telefon: dugme "Podeli" otvara meni telefona (Web Share – WhatsApp, Viber, Instagram, SMS… sve što korisnik ima)
 *  - računar / bez Web Share: meni sa kanalima: WhatsApp, Viber, Telegram, Facebook, LinkedIn, X, imejl, SMS, kopiraj link
 *
 * Linkovi rade i bez JavaScript-a (svaki kanal je običan link). smena.js dodaje native meni i "Kopiraj link".
 *
 *   get_template_part( 'template-parts/podeli', null, array( 'url' => get_permalink(), 'naslov' => 'Konobar za vikend', 'tekst' => 'Pogledaj ovaj oglas na Tezgarenju' ) );
 *
 * @var string $url
 * @var string $naslov
 * @var string $tekst  kratka poruka uz link
 * @var string $klasa  dodatne klase
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

// Podaci iz get_template_part( 'template-parts/podeli', null, array( 'url' => …, 'naslov' => …, 'tekst' => …, 'klasa' => … ) ).
$url    = $args['url'] ?? null;
$naslov = $args['naslov'] ?? null;
$tekst  = $args['tekst'] ?? null;
$klasa  = $args['klasa'] ?? null;

$smena_url    = isset( $url ) ? $url : get_permalink();
$smena_naslov = isset( $naslov ) ? $naslov : get_the_title();
$smena_tekst  = isset( $tekst ) ? $tekst : $smena_naslov;
$smena_poruka = $smena_tekst . ' – ' . $smena_url;
$smena_u      = rawurlencode( $smena_url );
$smena_p      = rawurlencode( $smena_poruka );
$smena_kanali = apply_filters(
	'smena_podeli_kanali',
	array(
		'WhatsApp' => 'https://wa.me/?text=' . $smena_p,
		'Viber'    => 'viber://forward?text=' . $smena_p,
		'Telegram' => 'https://t.me/share/url?url=' . $smena_u . '&text=' . rawurlencode( $smena_tekst ),
		'Facebook' => 'https://www.facebook.com/sharer/sharer.php?u=' . $smena_u,
		'LinkedIn' => 'https://www.linkedin.com/sharing/share-offsite/?url=' . $smena_u,
		'X'        => 'https://x.com/intent/post?url=' . $smena_u . '&text=' . rawurlencode( $smena_tekst ),
		'Imejl'    => 'mailto:?subject=' . rawurlencode( $smena_naslov ) . '&body=' . $smena_p,
		'SMS'      => 'sms:?&body=' . $smena_p,
	)
);
?>
<details class="smena-podeli <?php echo esc_attr( isset( $klasa ) ? $klasa : '' ); ?>" data-podeli data-url="<?php echo esc_url( $smena_url ); ?>" data-naslov="<?php echo esc_attr( $smena_naslov ); ?>" data-tekst="<?php echo esc_attr( $smena_tekst ); ?>">
	<summary class="smena-btn-outline smena-btn-sm w-full"><?php echo smena_icon( 'send', 'size-4' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> Podeli</summary>
	<div class="smena-podeli-meni" role="menu">
		<?php foreach ( $smena_kanali as $smena_ime => $smena_link ) : ?>
			<a role="menuitem" href="<?php echo esc_url( $smena_link, array( 'http', 'https', 'mailto', 'sms', 'viber' ) ); ?>" <?php echo 0 === strpos( $smena_link, 'http' ) ? 'target="_blank" rel="noopener"' : ''; ?>><?php echo esc_html( $smena_ime ); ?></a>
		<?php endforeach; ?>
		<button type="button" role="menuitem" data-podeli-kopiraj>Kopiraj link</button>
	</div>
</details>
