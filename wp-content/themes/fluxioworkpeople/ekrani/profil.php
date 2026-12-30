<?php
/**
 * PROFIL (stranica /profil/) – uređivanje sopstvenog profila.
 *  - Radnik: "Napravi besplatan profil" (dosije radnika)
 *  - Poslodavac: "Profil mog lokala"
 *
 * Kratki kod [smena_profil] – stranica /profil/ ga ima u sadržaju (Stranice → Uredi), kao WooCommerce stranice.
 * Okvir ekrana (poruke, bočni meni kontrolne table) dodaje inc/shortcodes.php.
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

?>
<?php
$smena_role   = smena_current_role();
$smena_profil = smena_current_profile_id();

if ( ! $smena_role || ! $smena_profil ) :
	echo '<div class="smena-container py-10"><div class="smena-card p-6"><p class="smena-lead">Administratorski nalog nema profil u aplikaciji.</p><a class="smena-link" href="' . esc_url( admin_url() ) . '">Idi u administraciju →</a></div></div>';
else :

$smena_objavljen = 'publish' === get_post_status( $smena_profil );
$smena_ima_sliku = has_post_thumbnail( $smena_profil );
?>
<div class="smena-container py-8 md:py-12">
	<div class="lg:grid lg:grid-cols-[1fr_340px] lg:gap-10">

		<div class="flex flex-col gap-6">
			<?php if ( 'radnik' === $smena_role ) : ?>
				<div class="flex flex-col gap-3">
					<h1 class="smena-h1">Tvoja sledeća smena<br>počinje ovde.</h1>
					<?php echo smena_pomoc_link( 'profil-radnika', 'Kako da popunim profil?' ); // phpcs:ignore WordPress.Security.EscapeOutput -- Uputstvo (pomoc/). ?>
					<p class="smena-lead">Napravi besplatan profil. Poslodavci pronalaze tebe, a ti biraš angažovanje.</p>
					<p class="flex items-start gap-2 rounded-xl bg-gray-200 p-4 text-sm text-teal-900"><?php echo smena_icon( 'lock', 'size-5 shrink-0' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> Kontakt i zarada vidljivi su samo potvrđenim poslodavcima sa pretplatom.</p>
				</div>
			<?php else : ?>
				<div class="flex flex-col gap-3">
					<h1 class="smena-h1">Profil mog lokala</h1>
					<?php echo smena_pomoc_link( 'profil-lokala', 'Kako da popunim profil?' ); // phpcs:ignore WordPress.Security.EscapeOutput -- Uputstvo (pomoc/). ?>
					<div class="rounded-xl bg-gray-200 p-4">
						<p class="text-base font-medium"><?php echo esc_html( smena_ocena_text( $smena_profil, true ) ); ?> radnika</p>
						<p class="text-sm text-teal-900"><?php echo esc_html( smena_pouzdanost_text( $smena_profil ) ); ?><?php echo smena_meta( $smena_profil, 'potvrdjen' ) ? ' · potvrđen poslodavac' : ''; ?></p>
					</div>
				</div>
			<?php endif; ?>

			<?php if ( ! $smena_objavljen ) : ?>
				<p class="rounded-xl bg-orange-50 p-4 text-sm text-amber-800">Profil još nije javan. Popuni obavezna polja (*) i sačuvaj.</p>
			<?php endif; ?>

			<?php echo smena_form_open( 'smena_profil', 'enctype="multipart/form-data" class="flex flex-col gap-6"' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>

				<?php
				$smena_sekcije = smena_fields_by_section( $smena_role );
				$smena_prva    = true;
				foreach ( $smena_sekcije as $smena_sekcija => $smena_polja ) :
					?>
					<fieldset class="flex flex-col gap-4">
						<?php if ( $smena_sekcija ) : ?>
							<legend class="smena-section-title"><?php echo esc_html( $smena_sekcija ); ?></legend>
						<?php endif; ?>

						<?php if ( $smena_prva ) : ?>
							<?php /* Fotografija / logo + ime / naziv idu na početak prve sekcije. */ ?>
							<div class="smena-card flex items-center gap-4 p-5 sm:p-6">
								<?php echo smena_avatar( $smena_profil, 'size-16 text-xl' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
								<div class="flex min-w-0 flex-1 flex-col gap-1">
									<label class="smena-link cursor-pointer" for="smena-foto"><?php echo 'radnik' === $smena_role ? 'Dodaj fotografiju · opciono' : 'Dodaj ili promeni logo'; ?></label>
									<input id="smena-foto" type="file" name="foto" accept="image/jpeg,image/png,image/webp" class="w-full min-w-0 max-w-full text-sm text-grey-46 file:mr-3 file:rounded-lg file:border-0 file:bg-grey-96 file:px-3 file:py-2 file:text-teal-900">
									<span class="smena-help mt-0">JPG ili PNG · do 5 MB</span>
									<?php if ( $smena_ima_sliku ) : ?>
										<label class="smena-check text-sm"><input type="checkbox" name="ukloni_foto" value="1"> Ukloni trenutnu sliku</label>
									<?php endif; ?>
								</div>
							</div>

							<div class="smena-field">
								<label class="smena-label" for="smena-naziv"><?php echo 'radnik' === $smena_role ? 'Ime i prezime' : 'Naziv lokala'; ?> *</label>
								<input class="smena-input" id="smena-naziv" name="naziv" required value="<?php echo esc_attr( get_the_title( $smena_profil ) ); ?>">
							</div>

							<?php if ( 'poslodavac' === $smena_role ) : ?>
								<div class="smena-field">
									<label class="smena-label" for="smena-opis">Kratak opis mesta</label>
									<textarea class="smena-input" id="smena-opis" name="opis" rows="4" placeholder="Komšijski restoran sa mediteranskim menijem…"><?php echo esc_textarea( get_post_field( 'post_content', $smena_profil ) ); ?></textarea>
								</div>
							<?php endif; ?>
							<?php $smena_prva = false; ?>
						<?php endif; ?>

						<div class="grid gap-4 lg:grid-cols-2">
							<?php foreach ( $smena_polja as $smena_key => $smena_field ) : ?>
								<div class="<?php echo smena_field_is_wide( $smena_field ) ? 'lg:col-span-2' : ''; ?>">
									<?php echo smena_field_html( $smena_key, $smena_field, smena_field_value( $smena_profil, $smena_key, $smena_field ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
								</div>
							<?php endforeach; ?>
						</div>
					</fieldset>
				<?php endforeach; ?>

				<?php if ( 'radnik' === $smena_role ) : ?>
					<div class="smena-card flex flex-col gap-2 p-5 sm:p-6">
						<p class="smena-section-title">03 / Dostupnost</p>
						<p class="text-sm text-grey-46">Slobodne dane i sate planiraš na posebnom ekranu, za narednih 30 dana. Tamo vidiš i sve dogovorene smene.</p>
						<a class="smena-link" href="<?php echo esc_url( smena_page_url( 'raspored' ) ); ?>">Otvori Moj raspored →</a>
					</div>
					<div class="smena-card flex flex-col gap-2 p-5 sm:p-6">
						<p class="smena-section-title">04 / CV</p>
						<p class="text-sm text-grey-46">Radno iskustvo, obrazovanje, veštine, jezici i sertifikati. Poslodavci vide kratak pregled na tvom profilu i mogu da otvore ceo CV.</p>
						<a class="smena-link" href="<?php echo esc_url( smena_page_url( 'cv' ) ); ?>">Moj CV (<?php echo (int) smena_cv_popunjenost( $smena_profil ); ?>% popunjeno) →</a>
					</div>
					<p class="smena-muted">Profil i prijavljivanje za posao ostaju besplatni. Podatke možeš naknadno izmeniti.</p>
				<?php endif; ?>

				<button type="submit" class="smena-btn"><?php echo 'radnik' === $smena_role ? ( $smena_objavljen ? 'Sačuvaj profil' : 'Objavi besplatan profil' ) : 'Sačuvaj profil lokala'; ?></button>
			</form>
		</div>

		<aside class="mt-8 flex flex-col gap-3 lg:mt-0 lg:sticky lg:top-24 lg:self-start">
			<div class="smena-card flex flex-col gap-3 p-5 sm:p-6">
				<p class="smena-kicker">Nalog</p>
				<p class="text-base font-medium"><?php echo esc_html( wp_get_current_user()->user_email ); ?></p>
				<?php if ( $smena_objavljen ) : ?>
					<a class="smena-link" href="<?php echo esc_url( get_permalink( $smena_profil ) ); ?>">Pogledaj javni profil →</a>
				<?php endif; ?>
				<a class="smena-link" href="<?php echo esc_url( smena_page_url( 'ocene' ) ); ?>">Ocene i pouzdanost →</a>
				<a class="smena-link" href="<?php echo esc_url( smena_page_url( 'istorija' ) ); ?>">Istorija i moji podaci →</a>
				<?php if ( 'poslodavac' === $smena_role ) : ?>
					<a class="smena-link" href="<?php echo esc_url( smena_page_url( 'pretplata' ) ); ?>">
						<?php echo esc_html( smena_pretplata_status( $smena_profil )['tekst'] ); ?> →
					</a>
				<?php elseif ( smena_radnik_trazi_posao( $smena_profil ) ) : ?>
					<p class="text-sm text-teal-900">Oznaka „traži posao" aktivna do <?php echo esc_html( smena_datum_dugo( smena_meta( $smena_profil, 'oznaka_do' ) ) ); ?></p>
				<?php elseif ( smena_woo_aktivan() && $smena_objavljen ) : ?>
					<a class="smena-link" href="<?php echo esc_url( smena_page_url( 'pretplata' ) ); ?>">Dodaj oznaku „traži posao" · <?php echo esc_html( smena_rsd( smena_cena( 'oznaka' ) ) ); ?> →</a>
				<?php endif; ?>
				<?php if ( smena_woo_aktivan() ) : ?>
					<a class="smena-link" href="<?php echo esc_url( smena_wc_uplate_url() ); ?>">Moje uplate i računi →</a>
				<?php endif; ?>
				<a class="smena-link text-amber-800 inline-flex items-center gap-1" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>"><?php echo smena_icon( 'logout', 'size-4' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> Odjavi se</a>
			</div>
			<p class="smena-muted">Jedan nalog – jedan uređaj. Prijava na drugom uređaju odjavljuje prethodnu sesiju.</p>
		</aside>
	</div>
</div>
<?php endif; ?>
