<?php
/**
 * OCENE I POUZDANOST (stranica /ocene/) – pravila ocenjivanja i pouzdanosti; prijavljen korisnik vidi i svoje ocene.
 *  - obavezno ocenjivanje završenih smena (oba smera)
 *  - ocene koje je korisnik dobio
 *  - pravila penala (vidljiva svima)
 *
 * Kratki kod [smena_ocene] – stranica /ocene/ ga ima u sadržaju (Stranice → Uredi), kao WooCommerce stranice.
 * Okvir ekrana (poruke, bočni meni kontrolne table) dodaje inc/shortcodes.php.
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

?>
<?php
$smena_role   = smena_current_role();
$smena_profil = smena_current_profile_id();
$smena_druga  = 'radnik' === $smena_role ? 'poslodavca' : 'radnika';
?>
<div class="smena-container py-8 md:py-12">
	<div class="lg:grid lg:grid-cols-[1fr_400px] lg:gap-10">
		<div class="flex flex-col gap-6">
			<div>
				<h1 class="smena-h1">Ocene i pouzdanost</h1>
				<div class="mt-2 flex flex-wrap gap-2"><?php echo smena_pomoc_link( 'ocenjivanje', 'Kako se ocenjuje?' ); // phpcs:ignore WordPress.Security.EscapeOutput -- Uputstvo (pomoc/). ?><?php echo smena_pomoc_link( 'penali-i-pouzdanost', 'Šta su penali?' ); // phpcs:ignore WordPress.Security.EscapeOutput -- Uputstvo (pomoc/). ?></div>
				<p class="smena-lead mt-2">Ocene nakon stvarno završene smene, sa obe strane.</p>
			</div>

			<?php if ( $smena_role && $smena_profil ) : ?>

				<?php foreach ( smena_neocenjene( $smena_profil, $smena_role ) as $smena_pid ) : ?>
					<?php
					$smena_p     = smena_prijava_data( $smena_pid );
					$smena_drugi = 'radnik' === $smena_role ? $smena_p['poslodavac_id'] : $smena_p['radnik_id'];
					?>
					<?php echo smena_form_open( 'smena_ocena', 'class="smena-card flex flex-col gap-3 p-5 sm:p-6"' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						<input type="hidden" name="prijava_id" value="<?php echo (int) $smena_pid; ?>">
						<p class="smena-kicker">Oceni <?php echo esc_html( $smena_druga ); ?></p>
						<div>
							<p class="text-base font-medium"><?php echo esc_html( get_the_title( $smena_drugi ) ); ?></p>
							<p class="text-sm text-grey-46"><?php echo esc_html( smena_label( smena_zanimanja(), smena_meta( $smena_p['oglas_id'], 'zanimanje' ) ) . ' · završena smena ' . smena_datum_dugo( smena_meta( $smena_p['oglas_id'], 'datum' ) ) ); ?></p>
						</div>

						<fieldset class="smena-stars" aria-label="Ocena od 1 do 5">
							<?php for ( $smena_i = 5; $smena_i >= 1; $smena_i-- ) : ?>
								<input type="radio" id="o<?php echo (int) $smena_pid . '-' . (int) $smena_i; ?>" name="ocena" value="<?php echo (int) $smena_i; ?>" required>
								<label for="o<?php echo (int) $smena_pid . '-' . (int) $smena_i; ?>" title="<?php echo (int) $smena_i; ?> / 5">★</label>
							<?php endfor; ?>
						</fieldset>
						<p class="text-sm text-teal-900">
							<?php echo 'radnik' === $smena_role ? 'Uslovi rada · dogovor · isplata · komunikacija' : 'Tačnost · kvalitet rada · komunikacija'; ?>
						</p>
						<textarea name="komentar" rows="3" class="smena-input" placeholder="<?php echo 'radnik' === $smena_role ? 'Sve je bilo kao u dogovoru. Korektan tim i isplata odmah nakon smene.' : 'Tačan, organizovan i pouzdan. Rado bismo ponovili saradnju.'; ?>"></textarea>
						<button type="submit" class="smena-btn">Pošalji ocenu <?php echo esc_html( $smena_druga ); ?></button>
					</form>
				<?php endforeach; ?>

				<section class="flex flex-col gap-3">
					<h2 class="text-lg font-medium">Tvoje ocene od <?php echo 'radnik' === $smena_role ? 'poslodavaca' : 'radnika'; ?></h2>
					<div class="rounded-xl bg-gray-200 p-4">
						<p class="text-base font-medium"><?php echo esc_html( get_the_title( $smena_profil ) . ' · ' . smena_ocena_text( $smena_profil, true ) ); ?></p>
						<p class="text-sm text-teal-900"><?php echo esc_html( smena_pouzdanost_text( $smena_profil ) ); ?></p>
					</div>
					<?php if ( smena_je_ogranicen( $smena_profil ) ) : ?>
						<p class="rounded-xl bg-orange-50 p-4 text-sm text-amber-800">Nalog je privremeno ograničen zbog ponovljenih prekršaja (<?php echo (int) smena_broj_prekrsaja( $smena_profil ); ?>). <?php echo 'radnik' === $smena_role ? 'Nove prijave' : 'Novi oglasi i pozivi'; ?> nisu mogući do provere. Možeš da uložiš prigovor.</p>
					<?php endif; ?>
					<?php get_template_part( 'template-parts/ocene-lista', null, array( 'profile_id' => $smena_profil, 'limit' => 20 ) ); ?>
					<p class="smena-muted">Svaka strana ostavlja jednu ocenu po završenoj smeni. Neocenjene smene ne ulaze u prosek.</p>
				</section>
			<?php endif; ?>
		</div>

		<aside class="mt-6 flex flex-col gap-4 lg:mt-0">
			<div class="flex flex-col gap-3 rounded-xl bg-orange-50 p-4 text-amber-800">
				<p class="text-base font-medium text-gray-800">Fer pravila za obe strane</p>
				<p class="smena-kicker text-amber-800">Predlog pravila · za potvrdu</p>
				<div>
					<p class="font-medium">Pre potvrde: bez penala</p>
					<p class="text-sm">Radnik može da odbije poziv ili povuče prijavu. Poslodavac može da odbije kandidata.</p>
				</div>
				<div>
					<p class="font-medium">Nedolazak ili neopravdano otkazivanje</p>
					<p class="text-sm">Za obe strane: potvrđen događaj ulazi u evidenciju i smanjuje pokazatelj pouzdanosti.</p>
				</div>
				<div>
					<p class="font-medium">Ponavljanje prekršaja</p>
					<p class="text-sm">Posle <?php echo (int) SMENA_PENAL_LIMIT; ?> prekršaja: privremeno ograničenje novih prijava za radnika ili novih oglasa za poslodavca.</p>
				</div>
				<div>
					<p class="font-medium">Bez automatske kazne na osnovu prijave</p>
					<p class="text-sm">Prvo provera i pravo obe strane na prigovor. Opravdani slučajevi se izuzimaju.</p>
				</div>
				<p class="text-sm">Nema uvedenih novčanih kazni.</p>
			</div>
			<p class="smena-muted">Pouzdanost je odvojena od prosečne ocene. U obe berze redosled ostaje: ocena od najviše ka najnižoj.</p>
			<a class="smena-btn-outline" href="mailto:<?php echo esc_attr( get_option( 'admin_email' ) ); ?>?subject=<?php echo rawurlencode( 'Prigovor – Tezgarenje' ); ?>">Prijavi problem ili uloži prigovor</a>
		</aside>
	</div>
</div>
