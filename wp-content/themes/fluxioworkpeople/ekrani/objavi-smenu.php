<?php
/**
 * OBJAVI SMENU (stranica /objavi-smenu/) – forma poslodavca za novi oglas ili izmenu postojećeg (?oglas=ID).
 *
 * Kratki kod [smena_objavi_smenu] – stranica /objavi-smenu/ ga ima u sadržaju (Stranice → Uredi), kao WooCommerce stranice.
 * Okvir ekrana (poruke, bočni meni kontrolne table) dodaje inc/shortcodes.php.
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

?>
<?php
$smena_profil = smena_current_profile_id();

if ( 'poslodavac' !== smena_current_role() || ! $smena_profil ) : ?>
	<div class="smena-container py-10">
		<div class="smena-card p-6">
			<h1 class="smena-h1">Objavi smenu</h1>
			<p class="smena-lead mt-2">Oglase objavljuju poslodavci. Napravi nalog poslodavca da bi objavio smenu.</p>
			<a class="smena-btn mt-4" href="<?php echo esc_url( smena_page_url( 'registracija', array( 'uloga' => 'poslodavac' ) ) ); ?>">Nastavi kao poslodavac</a>
		</div>
	</div>
	<?php
else :

// Izmena postojećeg oglasa – samo vlasnik.
$smena_oglas = isset( $_GET['oglas_id'] ) ? absint( $_GET['oglas_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
if ( $smena_oglas && (int) smena_meta( $smena_oglas, 'poslodavac_id' ) !== $smena_profil ) {
	$smena_oglas = 0;
}

$smena_fields = smena_fields( 'oglas' );

// Novi oglas preuzima podatke iz profila lokala.
$smena_default = array(
	'broj_radnika' => 1,
	'vrsta'        => 'jedna-smena',
	'naknada_tip'  => 'po-smeni',
	'isplata'      => 'Isplata po završetku smene',
	'adresa'       => smena_meta( $smena_profil, 'adresa' ),
	'grad'         => smena_meta( $smena_profil, 'grad' ),
);

$smena_redosled = array( 'zanimanje', 'broj_radnika', '__naslov', '__opis', 'duznosti', 'poneti', 'vestine', 'vrsta', 'datum', 'trajanje', 'vreme_od', 'vreme_do', 'naknada', 'naknada_tip', 'isplata', 'adresa', 'grad', 'dogadjaj', 'zive_svirke', 'dodatni_uslovi' );
$smena_siroko   = array( '__naslov', '__opis', 'duznosti', 'poneti', 'vestine', 'dodatni_uslovi', 'zive_svirke' );
?>
<div class="smena-container py-8 md:py-12">
	<div class="mx-auto max-w-3xl flex flex-col gap-6">
		<div class="flex flex-col gap-3">
			<h1 class="smena-h1"><?php echo $smena_oglas ? 'Izmeni smenu' : 'Objavi smenu'; ?></h1>
			<?php echo smena_pomoc_link( 'objava-oglasa', 'Kako se objavljuje oglas?' ); // phpcs:ignore WordPress.Security.EscapeOutput -- Uputstvo (pomoc/). ?>
			<p class="smena-lead">Jasni uslovi dovode prave ljude.</p>

			<div class="rounded-xl bg-gray-200 p-4">
				<p class="text-base font-medium text-gray-800"><?php echo esc_html( get_the_title( $smena_profil ) ); ?><?php echo smena_meta( $smena_profil, 'potvrdjen' ) ? ' · potvrđen poslodavac' : ''; ?></p>
				<p class="text-sm text-teal-900"><?php echo esc_html( smena_ocena_text( $smena_profil, true ) ); ?> radnika</p>
				<?php
				// Podaci lokala se ne unose po oglasu – preuzimaju se sa profila (inc/cpt-oglas.php).
				$smena_lokal_podaci = array_filter(
					array(
						'Tip lokala'  => smena_label( smena_tipovi_lokala(), smena_meta( $smena_profil, 'tip_lokala' ) ),
						'Kuhinja'     => smena_meta( $smena_profil, 'tip_kuhinje' ),
						'Šank i pića' => smena_meta( $smena_profil, 'tip_sanka' ),
					)
				);
				?>
				<dl class="mt-2 grid grid-cols-[auto_1fr] gap-x-3 gap-y-1 text-sm">
					<?php foreach ( $smena_lokal_podaci as $smena_dt => $smena_dd ) : ?>
						<dt class="text-grey-46"><?php echo esc_html( $smena_dt ); ?></dt><dd class="font-medium"><?php echo esc_html( $smena_dd ); ?></dd>
					<?php endforeach; ?>
				</dl>
				<p class="mt-2 text-sm text-grey-46">Ovi podaci i ocena lokala automatski prate svaki oglas. <a class="smena-link" href="<?php echo esc_url( smena_page_url( 'profil' ) ); ?>">Izmeni profil lokala →</a></p>
			</div>

			<?php if ( ! smena_ima_pretplatu( $smena_profil ) ) : ?>
				<div class="rounded-xl bg-orange-50 p-4 text-sm text-amber-800">
					Objava oglasa je deo pretplate poslodavca. Možeš da sačuvaš nacrt, a objava je moguća kada se pretplata aktivira.
					<a class="font-medium underline" href="<?php echo esc_url( smena_page_url( 'pretplata' ) ); ?>">Pogledaj pretplatu →</a>
				</div>
			<?php endif; ?>
			<?php if ( 'publish' !== get_post_status( $smena_profil ) ) : ?>
				<div class="rounded-xl bg-orange-50 p-4 text-sm text-amber-800">
					Profil lokala nije kompletan. <a class="font-medium underline" href="<?php echo esc_url( smena_page_url( 'profil' ) ); ?>">Popuni profil →</a>
				</div>
			<?php endif; ?>
		</div>

		<?php echo smena_form_open( 'smena_oglas', 'class="grid gap-4 lg:grid-cols-2"' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<input type="hidden" name="oglas_id" value="<?php echo (int) $smena_oglas; ?>">

			<?php foreach ( $smena_redosled as $smena_key ) : ?>
				<div class="<?php echo in_array( $smena_key, $smena_siroko, true ) ? 'lg:col-span-2' : ''; ?>">
					<?php if ( '__naslov' === $smena_key ) : ?>
						<div class="smena-field">
							<label class="smena-label" for="smena-naslov">Naslov oglasa *</label>
							<input class="smena-input" id="smena-naslov" name="naslov" required value="<?php echo esc_attr( $smena_oglas ? get_the_title( $smena_oglas ) : '' ); ?>" placeholder="Konobar za večernju smenu">
						</div>
					<?php elseif ( '__opis' === $smena_key ) : ?>
						<div class="smena-field">
							<label class="smena-label" for="smena-opis">Opis posla</label>
							<textarea class="smena-input" id="smena-opis" name="opis" rows="4" placeholder="Doček gostiju, posluživanje hrane i pića, priprema sale…"><?php echo esc_textarea( $smena_oglas ? get_post_field( 'post_content', $smena_oglas ) : '' ); ?></textarea>
						</div>
					<?php else : ?>
						<?php
						$smena_value = $smena_oglas
							? smena_field_value( $smena_oglas, $smena_key, $smena_fields[ $smena_key ] )
							: ( isset( $smena_default[ $smena_key ] ) ? $smena_default[ $smena_key ] : '' );
						echo smena_field_html( $smena_key, $smena_fields[ $smena_key ], $smena_value ); // phpcs:ignore WordPress.Security.EscapeOutput
						?>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>

			<p class="smena-muted lg:col-span-2">Kandidati se prijavljuju kroz aplikaciju. Prijave možeš prihvatiti ili odbiti; smena je dogovorena tek posle obostrane potvrde.</p>

			<div class="flex flex-col gap-3 lg:col-span-2 lg:flex-row">
				<button type="submit" class="smena-btn"><?php echo $smena_oglas ? 'Sačuvaj i objavi' : 'Pregledaj i objavi oglas'; ?></button>
				<button type="submit" name="nacrt" value="1" formnovalidate class="smena-btn-outline">Sačuvaj nacrt</button>
			</div>
		</form>
	</div>
</div>
<?php endif; ?>
