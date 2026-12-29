<?php
/**
 * Kartica radnika (po uzoru na "jobi" candidate card).
 *
 * Bez pretplate poslodavca: fotografija je zamućena (pravi se na serveru – original se ne šalje),
 * tražena dnevnica je zaključana. Zeleni ugao = oznaka "traži posao"; zelena tačka = slobodan ove nedelje.
 *
 * @var int    $radnik_id
 * @var string $prikaz    'grid' (kartica) | 'lista' (red)
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

$smena_lista   = isset( $prikaz ) && 'lista' === $prikaz;
$smena_pristup = smena_vidi_kontakt_radnika( $radnik_id );
$smena_broj    = (int) smena_meta( $radnik_id, 'broj_ocena', 0 );
$smena_spec    = (array) smena_meta( $radnik_id, 'specijalizacije', array() );
$smena_sledeci = smena_dostupnost_sledeci( $radnik_id );
$smena_uloga   = smena_current_role();
$smena_grad    = trim( explode( ',', (string) smena_meta( $radnik_id, 'grad' ) )[0] );
// Dnevnica kao raspon "5.000–10.000 RSD" (radnik upisuje dnevnicu po zanimanju – inc/filteri.php).
$smena_dnev    = $smena_pristup ? ( smena_radnik_raspon_tekst( $radnik_id ) ? smena_radnik_raspon_tekst( $radnik_id ) : '–' ) : '🔒 uz pretplatu';
$smena_ocena   = $smena_broj ? '★ ' . number_format( (float) smena_meta( $radnik_id, 'prosek' ), 1, ',', '' ) . ' (' . $smena_broj . ')' : 'Nov profil';
$smena_poruka  = 'poslodavac' === $smena_uloga ? smena_page_url( 'poruke', array( 'sa' => $radnik_id ) ) : ( $smena_uloga ? get_permalink( $radnik_id ) : smena_page_url( 'registracija', array( 'uloga' => 'poslodavac' ) ) );
$smena_slob    = $smena_sledeci ? 'Slobodan ' . $smena_sledeci['tekst'] : 'Nema slobodnih termina';
// Oznaka "Stalno zaposlenje": radnik je dostupan i za stalni posao (polje na profilu, filter na berzi radnika).
$smena_stalno  = smena_radnik_stalno( $radnik_id ) ? '<span class="smena-vrsta is-stalno" title="Dostupan i za stalno zaposlenje">Stalno zaposlenje</span>' : '';

ob_start();
?>
<span class="relative shrink-0">
	<?php echo smena_logo_html( $radnik_id, $smena_lista ? 'size-14 text-lg sm:size-16 sm:text-xl' : 'size-20 text-2xl', $smena_pristup ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
	<?php if ( smena_radnik_dostupan_nedelja( $radnik_id ) ) : ?>
		<span class="absolute top-0.5 right-0.5 size-3 rounded-full border-2 border-card bg-online" title="Slobodan ove nedelje"></span>
	<?php endif; ?>
</span>
<?php
$smena_avatar = ob_get_clean();
?>
<?php if ( $smena_lista ) : ?>
	<article class="smena-kartica flex-row items-center gap-4 p-4 sm:p-5">
		<?php if ( smena_radnik_trazi_posao( $radnik_id ) ) : ?><span class="smena-ugao" title="Traži posao"><?php echo smena_icon( 'star' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span><?php endif; ?>
		<?php echo $smena_avatar; // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<div class="grid min-w-0 flex-1 gap-x-6 gap-y-1 md:grid-cols-[1.4fr_1fr_1fr] md:items-center">
			<div class="min-w-0">
				<a href="<?php echo esc_url( get_permalink( $radnik_id ) ); ?>" class="block truncate font-display text-base font-semibold text-foreground no-underline hover:text-primary sm:text-lg"><?php echo esc_html( get_the_title( $radnik_id ) ); ?></a>
				<p class="truncate text-sm text-muted-foreground"><?php echo esc_html( smena_label( smena_zanimanja(), smena_meta( $radnik_id, 'zanimanje' ) ) . ' · ' . $smena_ocena ); ?></p>
				<?php echo $smena_stalno ? '<span class="mt-1 block">' . $smena_stalno . '</span>' : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</div>
			<p class="text-sm"><span class="text-muted-foreground">Dnevnica:</span> <strong class="font-semibold"><?php echo esc_html( $smena_dnev ); ?></strong></p>
			<p class="text-sm"><span class="font-semibold"><?php echo esc_html( $smena_grad ); ?></span> <span class="block text-xs <?php echo $smena_sledeci ? 'text-success-foreground' : 'text-muted-foreground'; ?>"><?php echo esc_html( $smena_slob ); ?></span></p>
		</div>
		<div class="flex shrink-0 items-center gap-2">
			<?php echo smena_sacuvano_dugme( $radnik_id ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<a href="<?php echo esc_url( get_permalink( $radnik_id ) ); ?>" class="hidden min-h-9 items-center rounded-full bg-primary px-4 text-xs font-bold text-white no-underline hover:bg-brand sm:inline-flex">Profil</a>
		</div>
	</article>
<?php else : ?>
	<article class="smena-kartica items-center p-5 text-center">
		<?php if ( smena_radnik_trazi_posao( $radnik_id ) ) : ?><span class="smena-ugao" title="Traži posao"><?php echo smena_icon( 'star' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span><?php endif; ?>
		<?php echo smena_sacuvano_dugme( $radnik_id, 'absolute top-3 right-3 z-10' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<span class="mt-1"><?php echo $smena_avatar; // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
		<a href="<?php echo esc_url( get_permalink( $radnik_id ) ); ?>" class="mt-3 font-display text-lg leading-tight font-semibold text-foreground no-underline hover:text-primary"><?php echo esc_html( get_the_title( $radnik_id ) ); ?></a>
		<p class="text-sm text-muted-foreground"><?php echo esc_html( smena_label( smena_zanimanja(), smena_meta( $radnik_id, 'zanimanje' ) ) ); ?></p>
		<p class="mt-1 text-xs font-semibold text-foreground"><?php echo esc_html( $smena_ocena ); ?></p>
		<?php echo $smena_stalno ? '<span class="mt-2">' . $smena_stalno . '</span>' : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<?php if ( $smena_spec ) : ?>
			<?php // Najviše 2 specijalnosti u jednom redu; ostale su u bedžu "+N" na kraju reda (nazivi ostalih u title). ?>
			<div class="smena-cipovi mt-3">
				<span class="smena-cipovi-lista">
					<?php foreach ( array_slice( $smena_spec, 0, 2 ) as $smena_s ) : ?>
						<span class="smena-cip"><?php echo esc_html( smena_label( smena_specijalizacije_flat(), $smena_s ) ); ?></span>
					<?php endforeach; ?>
				</span>
				<?php if ( count( $smena_spec ) > 2 ) : ?>
					<span class="smena-cip-bedz" title="<?php echo esc_attr( 'Još: ' . implode( ', ', array_map( fn( $s ) => smena_label( smena_specijalizacije_flat(), $s ), array_slice( $smena_spec, 2 ) ) ) ); ?>">+<?php echo (int) ( count( $smena_spec ) - 2 ); ?></span>
				<?php endif; ?>
			</div>
		<?php endif; ?>
		<div class="mt-4 grid w-full grid-cols-2 gap-2 text-sm">
			<div><p class="text-muted-foreground">Dnevnica</p><p class="font-semibold text-foreground"><?php echo esc_html( $smena_pristup ? $smena_dnev : '🔒' ); ?></p></div>
			<div><p class="text-muted-foreground">Lokacija</p><p class="truncate font-semibold text-foreground"><?php echo esc_html( $smena_grad ); ?></p></div>
		</div>
		<p class="mt-2 text-xs font-semibold <?php echo $smena_sledeci ? 'text-success-foreground' : 'text-muted-foreground'; ?>"><?php echo esc_html( $smena_slob ); ?></p>
		<div class="mt-auto grid w-full grid-cols-2 gap-2 pt-4">
			<a href="<?php echo esc_url( get_permalink( $radnik_id ) ); ?>" class="inline-flex min-h-10 items-center justify-center rounded-full bg-primary px-2 text-sm font-bold text-white no-underline hover:bg-brand">Profil</a>
			<a href="<?php echo esc_url( $smena_poruka ); ?>" class="inline-flex min-h-10 items-center justify-center rounded-full border border-primary px-2 text-sm font-bold text-primary no-underline hover:bg-secondary">Poruka</a>
		</div>
	</article>
<?php endif; ?>
