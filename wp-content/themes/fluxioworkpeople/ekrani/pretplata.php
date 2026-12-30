<?php
/**
 * PRETPLATA (stranica /pretplata/) – pretplata za poslodavce (+ informacija o oznaci "traži posao" za radnike).
 *
 * Kratki kod [smena_pretplata] – stranica /pretplata/ ga ima u sadržaju (Stranice → Uredi), kao WooCommerce stranice.
 * Okvir ekrana (poruke, bočni meni kontrolne table) dodaje inc/shortcodes.php.
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

?>
<?php
$smena_role   = smena_current_role();
$smena_profil = smena_current_profile_id();
$smena_woo    = smena_woo_aktivan();
$smena_ceka   = ( $smena_woo && 'poslodavac' === $smena_role ) ? smena_wc_porudzbina_ceka( 'pretplata' ) : null;
$smena_ceka_o = ( $smena_woo && 'radnik' === $smena_role ) ? smena_wc_porudzbina_ceka( 'oznaka' ) : null;
$smena_stavke = array(
	'Detaljni profili dostupnih radnika',
	'Fotografije, kontakt i tražena dnevnica',
	'Čet i dogovor unutar aplikacije',
	'Objava oglasa i pozivi radnicima',
	'Ocene, dostupnost i potvrde smena',
);
?>
<div class="smena-container py-8 md:py-12">
	<div class="lg:grid lg:grid-cols-2 lg:gap-12 lg:items-start">
		<div class="flex flex-col gap-4">
			<p class="smena-kicker">Za poslodavce</p>
			<h1 class="smena-h1 lg:text-5xl lg:leading-tight">Manje traženja.<br>Više dobrih smena.</h1>
			<?php echo smena_pomoc_link( 'pretplata-i-placanje', 'Kako funkcioniše plaćanje?' ); // phpcs:ignore WordPress.Security.EscapeOutput -- Uputstvo (pomoc/). ?>
			<p class="smena-lead">Objavi smenu, pozovi dostupne radnike i dogovori sve kroz aplikaciju.</p>

			<div class="smena-card flex flex-col gap-4 p-5">
				<div>
					<p class="text-base font-medium text-teal-900">Tezgarenje Poslodavac</p>
					<p class="text-3xl font-medium"><?php echo esc_html( smena_rsd( smena_cena( 'pretplata' ) ) ); ?> <span class="text-base font-normal text-grey-46">/ mesec</span></p>
					<p class="smena-muted">Svaki mesec = 30 dana + 2 dana gratis. Plaćanje pouzećem ili uplatom na račun – novac se nikad ne skida sam. Automatsku obnovu biraš sam.</p>
				</div>
				<ul class="flex flex-col gap-2">
					<?php foreach ( $smena_stavke as $smena_stavka ) : ?>
						<li class="flex items-center gap-2 text-base"><span class="text-teal-900"><?php echo smena_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span> <?php echo esc_html( $smena_stavka ); ?></li>
					<?php endforeach; ?>
				</ul>

				<?php if ( ! is_user_logged_in() ) : ?>
					<a class="smena-btn" href="<?php echo esc_url( smena_page_url( 'registracija', array( 'uloga' => 'poslodavac' ) ) ); ?>">Nastavi kao poslodavac</a>

				<?php elseif ( 'poslodavac' === $smena_role && smena_ima_pretplatu( $smena_profil ) ) : ?>
					<p class="rounded-xl bg-lime-200 p-4 font-medium text-teal-900"><?php echo esc_html( smena_pretplata_status( $smena_profil )['tekst'] ); ?></p>
					<?php if ( smena_promo_globalni_aktivan( 'poslodavac' ) ) : ?>
						<p class="smena-muted">Tokom promo perioda sve opcije su besplatne. Ako platiš sada, plaćeni mesec počinje da teče tek posle promo perioda.</p>
					<?php endif; ?>
					<?php if ( $smena_ceka ) : ?>
						<p class="rounded-xl bg-gray-200 p-4 text-teal-900">Porudžbina #<?php echo esc_html( $smena_ceka->get_order_number() ); ?> za sledeći mesec čeka uplatu.
							<a class="smena-link block" href="<?php echo esc_url( $smena_ceka->has_status( 'pending' ) ? $smena_ceka->get_checkout_payment_url() : $smena_ceka->get_view_order_url() ); ?>">Plati / uputstvo za uplatu →</a></p>
					<?php elseif ( $smena_woo && ! smena_auto_obnova( $smena_profil ) ) : ?>
						<?php echo smena_kupi_form( 'pretplata', 'Plati sledeći mesec unapred', 'smena-btn-outline' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<?php endif; ?>
					<?php echo smena_pretplata_obnova_html( $smena_profil ); // phpcs:ignore WordPress.Security.EscapeOutput -- Prekidač automatske obnove (inc/pretplata-mesecna.php). ?>

				<?php elseif ( 'poslodavac' === $smena_role && $smena_ceka ) : ?>
					<div class="rounded-xl bg-gray-200 p-4 text-teal-900">
						<p class="font-medium">Porudžbina #<?php echo esc_html( $smena_ceka->get_order_number() ); ?> čeka uplatu.</p>
						<p class="text-sm">Pretplata se aktivira čim uplata legne na račun.</p>
						<a class="smena-link mt-2 inline-block" href="<?php echo esc_url( $smena_ceka->has_status( 'pending' ) ? $smena_ceka->get_checkout_payment_url() : $smena_ceka->get_view_order_url() ); ?>">Uputstvo za uplatu →</a>
					</div>

				<?php elseif ( 'poslodavac' === $smena_role && $smena_woo ) : ?>
					<?php echo smena_kupi_form( 'pretplata', 'Plati pretplatu · ' . smena_rsd( smena_cena( 'pretplata' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<?php echo smena_pretplata_obnova_html( $smena_profil ); // phpcs:ignore WordPress.Security.EscapeOutput -- Izbor automatske obnove pre prve uplate. ?>

				<?php elseif ( 'poslodavac' === $smena_role && smena_meta( $smena_profil, 'pretplata_zahtev' ) ) : ?>
					<p class="rounded-xl bg-gray-200 p-4 text-teal-900">Zahtev je poslat. Pretplata se aktivira čim se potvrdi plaćanje.</p>

				<?php elseif ( 'poslodavac' === $smena_role ) : ?>
					<?php echo smena_form_open( 'smena_pretplata' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						<button type="submit" class="smena-btn">Aktiviraj pretplatu</button>
					</form>
				<?php endif; ?>

				<?php if ( $smena_woo && is_user_logged_in() ) : ?>
					<a class="smena-link" href="<?php echo esc_url( smena_wc_uplate_url() ); ?>">Moje uplate i računi →</a>
				<?php endif; ?>
				<p class="smena-muted">Najpre prijava i potvrda poslodavca, zatim plaćanje i otključavanje podataka.</p>
			</div>
		</div>

		<div class="mt-6 flex flex-col gap-3 lg:mt-0">
			<div class="rounded-xl bg-gray-200 p-4">
				<p class="text-base font-medium">Privatnost na prvom mestu</p>
				<p class="text-sm text-teal-900">Podaci nisu dostupni javnosti ni radničkim nalozima. Pristup ima samo potvrđen poslodavac sa aktivnom pretplatom.</p>
			</div>
			<div class="rounded-xl bg-gray-200 p-4">
				<p class="text-base font-medium">Jedan nalog. Jedan uređaj.</p>
				<p class="text-sm text-teal-900">Prijava na drugom uređaju odjavljuje prethodnu sesiju. Deljenje naloga nije dozvoljeno.</p>
			</div>
			<div class="rounded-xl bg-gray-200 p-4">
				<p class="text-base font-medium">Ocena određuje redosled</p>
				<p class="text-sm text-teal-900">Pretplata i plaćena oznaka dostupnosti ne podižu profil ili oglas iznad bolje ocenjenih.</p>
			</div>
			<div class="smena-card p-5 sm:p-6">
				<p class="text-base font-medium">Za radnike – besplatno</p>
				<p class="smena-muted">Radnici besplatno prate oglase, šalju prijave i koriste čet. Kad je hitno, mogu da dodaju oznaku „traži posao" na <?php echo (int) SMENA_DANA_OZNAKE; ?> dana za <?php echo esc_html( smena_rsd( smena_cena( 'oznaka' ) ) ); ?>.</p>
				<?php if ( 'radnik' === $smena_role && smena_radnik_trazi_posao( $smena_profil ) ) : ?>
					<p class="mt-2 text-sm font-medium text-teal-900">Oznaka je aktivna do <?php echo esc_html( smena_datum_dugo( smena_meta( $smena_profil, 'oznaka_do' ) ) ); ?></p>
				<?php elseif ( 'radnik' === $smena_role && $smena_ceka_o ) : ?>
					<p class="mt-2 text-sm text-teal-900">Porudžbina #<?php echo esc_html( $smena_ceka_o->get_order_number() ); ?> čeka uplatu. <a class="font-medium underline" href="<?php echo esc_url( $smena_ceka_o->get_view_order_url() ); ?>">Uputstvo →</a></p>
				<?php elseif ( 'radnik' === $smena_role && smena_promo_globalni_aktivan( 'radnik' ) ) : ?>
					<div class="mt-3">
						<?php echo smena_form_open( 'smena_promo_oznaka' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
							<button type="submit" class="smena-btn smena-btn-sm">Uključi oznaku besplatno · promo</button>
						</form>
					</div>
				<?php elseif ( 'radnik' === $smena_role && $smena_woo ) : ?>
					<div class="mt-3"><?php echo smena_kupi_form( 'oznaka', 'Dodaj oznaku · ' . smena_rsd( smena_cena( 'oznaka' ) ), 'smena-btn-outline smena-btn-sm' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
				<?php elseif ( 'radnik' === $smena_role ) : ?>
					<a class="smena-link mt-1 inline-block" href="<?php echo esc_url( smena_page_url( 'profil' ) . '#smena-oznaka_zahtev' ); ?>">Dodaj oznaku u profilu →</a>
				<?php endif; ?>
			</div>
		</div>
	</div>
</div>
