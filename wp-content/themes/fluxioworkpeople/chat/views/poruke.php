<?php
/**
 * Poruke – čet radnik ↔ lokal sa pregovorom o smeni (modul chat/: chat/inc/*.php + chat/assets/chat.js).
 *
 * Izgled (2026-12): kao moderni četovi – levo sanduče (pretraga, filteri Sve / Nepročitane / O smeni),
 * desno razgovor (zaglavlje sa statusom, traka dogovora o smeni, oblačići, razdvajanje po danima, polje za pisanje).
 * Na mobilnom: ili lista ili razgovor (sa strelicom nazad); donji meni ostaje isti kao na svim stranicama.
 *
 *  - bez parametra:          lista razgovora
 *  - ?r=ID:                  postojeći razgovor
 *  - ?sa=ID[&oglas_id=ID]:   razgovor sa profilom (o oglasu) – pravi se pri prvoj poruci
 *
 * Sav tekst poruka se ispisuje kao TEKST (esc_html ovde, textContent u JS-u).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

$smena_role   = smena_current_role();
$smena_profil = smena_current_profile_id();

if ( ! $smena_role || ! $smena_profil ) {
	echo '<div class="smena-container py-10"><p class="smena-lead">Čet je dostupan radnicima i poslodavcima.</p></div>';
	return;
}

$smena_druga_uloga = 'radnik' === $smena_role ? 'poslodavac' : 'radnik';

// phpcs:disable WordPress.Security.NonceVerification -- samo čitanje, pristup se proverava ispod.
$smena_razgovor = null;
$smena_par      = null;
if ( ! empty( $_GET['r'] ) ) {
	$smena_razgovor = smena_chat_razgovor_po_id( absint( $_GET['r'] ) );
	if ( ! smena_chat_moja_uloga( $smena_razgovor ) ) {
		$smena_razgovor = null; // Tuđ razgovor – ne prikazujemo ništa.
	}
} elseif ( ! empty( $_GET['sa'] ) ) {
	$smena_par = smena_chat_proveri_par( absint( $_GET['sa'] ), isset( $_GET['oglas_id'] ) ? absint( $_GET['oglas_id'] ) : 0 );
	if ( is_wp_error( $smena_par ) ) {
		$smena_par = null;
	} else {
		$smena_razgovor = smena_chat_razgovor( $smena_par[0], $smena_par[1], $smena_par[2] );
	}
}
// phpcs:enable

$smena_otvoren = $smena_razgovor || $smena_par;
if ( $smena_razgovor ) {
	$smena_radnik     = (int) $smena_razgovor['radnik_id'];
	$smena_poslodavac = (int) $smena_razgovor['poslodavac_id'];
	$smena_oglas      = (int) $smena_razgovor['oglas_id'];
} elseif ( $smena_par ) {
	list( $smena_radnik, $smena_poslodavac, $smena_oglas ) = $smena_par;
}

$smena_razgovori = smena_chat_razgovori( $smena_profil, $smena_role );

/**
 * HTML jedne poruke – ISTI izgled pravi i chat.js (funkcija poruka()).
 */
$smena_poruka_html = function ( $m ) use ( $smena_role ) {
	$m = smena_chat_za_prikaz( $m );
	if ( 'tekst' !== $m['tip'] ) {
		$boja = array(
			'cena'       => 'bg-accent text-accent-foreground',
			'prihvatio'  => 'bg-accent text-accent-foreground',
			'potvrdjeno' => 'bg-brand text-white',
			'odbio'      => 'bg-warning text-warning-foreground',
		);
		$klasa = isset( $boja[ $m['tip'] ] ) ? $boja[ $m['tip'] ] : 'bg-muted text-muted-foreground';
		return '<div class="flex justify-center py-1" data-id="' . (int) $m['id'] . '" data-dan="' . esc_attr( $m['dan'] ) . '"><p class="max-w-[90%] rounded-full px-4 py-1.5 text-center text-xs font-semibold ' . esc_attr( $klasa ) . '">' . esc_html( $m['tekst'] ) . ' <span class="opacity-70">· ' . esc_html( $m['vreme'] ) . '</span></p></div>';
	}
	$moja = $m['od'] === $smena_role;
	return '<div class="smena-poruka ' . ( $moja ? 'is-moja' : '' ) . '" data-id="' . (int) $m['id'] . '" data-od="' . esc_attr( $m['od'] ) . '" data-dan="' . esc_attr( $m['dan'] ) . '">'
		. '<div class="smena-oblacic"><span class="whitespace-pre-line break-words">' . esc_html( $m['tekst'] ) . '</span>'
		. '<span class="smena-oblacic-vreme">' . esc_html( $m['vreme'] ) . '</span></div></div>';
};
$smena_dan_html = function ( $dan ) {
	return '<div class="smena-dan-razdelnik" data-razdelnik="' . esc_attr( $dan ) . '"><span>' . esc_html( $dan ) . '</span></div>';
};
?>
<div class="flex flex-col gap-4 pt-2">
	<h1 class="smena-dash-naslov <?php echo $smena_otvoren ? 'hidden lg:block' : ''; ?>">Poruke</h1>

	<div class="smena-chat-okvir">
		<?php /* ---------------- Sanduče (lista razgovora) ---------------- */ ?>
		<aside class="<?php echo $smena_otvoren ? 'hidden lg:flex' : 'flex'; ?> min-h-0 flex-col border-border lg:border-r" data-sanduce>
			<div class="flex flex-col gap-3 border-b border-border p-4">
				<label class="flex h-11 items-center gap-2 rounded-full bg-secondary px-4">
					<?php echo smena_icon( 'pretraga', 'size-4 text-muted-foreground' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<span class="sr-only">Pretraži razgovore</span>
					<input type="search" class="w-full bg-transparent text-sm focus:outline-none" placeholder="Pretraži razgovore…" data-sanduce-pretraga>
				</label>
				<div class="flex gap-1.5" role="group" aria-label="Filter razgovora">
					<button type="button" class="smena-chat-filter is-active" data-sanduce-filter="sve">Sve</button>
					<button type="button" class="smena-chat-filter" data-sanduce-filter="neprocitano">Nepročitane</button>
					<button type="button" class="smena-chat-filter" data-sanduce-filter="smena">O smeni</button>
				</div>
			</div>

			<div class="min-h-0 flex-1 overflow-y-auto">
				<?php if ( $smena_razgovori ) : ?>
					<?php foreach ( $smena_razgovori as $smena_r ) : ?>
						<?php
						$smena_sa   = (int) $smena_r[ $smena_druga_uloga . '_id' ];
						$smena_akt  = $smena_razgovor && (int) $smena_razgovor['id'] === (int) $smena_r['id'];
						$smena_nepr = (int) $smena_r['neprocitano'];
						$smena_tr   = (int) $smena_r['oglas_id'];
						?>
						<a href="<?php echo esc_url( add_query_arg( 'r', (int) $smena_r['id'], smena_page_url( 'poruke' ) ) ); ?>"
							class="smena-razgovor<?php echo $smena_akt ? ' is-active' : ''; ?>"
							data-razgovor data-neprocitano="<?php echo $smena_nepr ? 1 : 0; ?>" data-smena="<?php echo $smena_tr ? 1 : 0; ?>"
							data-trazi="<?php echo esc_attr( mb_strtolower( get_the_title( $smena_sa ) . ' ' . ( $smena_tr ? get_the_title( $smena_tr ) : '' ) ) ); ?>"
							<?php echo $smena_akt ? 'aria-current="true"' : ''; ?>>
							<span class="relative shrink-0">
								<?php echo smena_logo_html( $smena_sa, 'size-12 text-sm', 'poslodavac' === $smena_druga_uloga || smena_vidi_kontakt_radnika( $smena_sa ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
								<?php if ( smena_chat_online( $smena_sa ) ) : ?>
									<span class="absolute right-0 bottom-0 size-3 rounded-full border-2 border-card bg-online" title="na mreži"></span>
								<?php endif; ?>
							</span>
							<span class="min-w-0 flex-1">
								<span class="flex items-baseline justify-between gap-2">
									<span class="truncate font-semibold text-foreground"><?php echo esc_html( get_the_title( $smena_sa ) ); ?></span>
									<span class="shrink-0 text-xs <?php echo $smena_nepr ? 'font-bold text-primary' : 'text-muted-foreground'; ?>"><?php echo esc_html( ( substr( $smena_r['poslednja_kreirano'], 0, 10 ) === current_time( 'Y-m-d' ) ? mysql2date( get_option( 'time_format' ), $smena_r['poslednja_kreirano'] ) : smena_datum_format( strtotime( substr( $smena_r['poslednja_kreirano'], 0, 10 ) . ' UTC' ), smena_format_bez_godine() ) ) ); ?></span>
								</span>
								<?php if ( $smena_tr ) : ?>
									<span class="block truncate text-xs font-semibold text-primary"><?php echo esc_html( get_the_title( $smena_tr ) ); ?></span>
								<?php endif; ?>
								<span class="flex items-center gap-2">
									<span class="block min-w-0 flex-1 truncate text-sm <?php echo $smena_nepr ? 'font-semibold text-foreground' : 'text-muted-foreground'; ?>"><?php echo esc_html( ( $smena_r['poslednja_od'] === $smena_role ? 'Ti: ' : '' ) . wp_trim_words( $smena_r['poslednja_tekst'], 10 ) ); ?></span>
									<?php if ( $smena_nepr ) : ?><span class="smena-badge"><?php echo (int) $smena_nepr; ?></span><?php endif; ?>
								</span>
							</span>
						</a>
					<?php endforeach; ?>
					<p class="hidden p-6 text-center text-sm text-muted-foreground" data-sanduce-prazno>Nema razgovora za ovaj filter.</p>
				<?php else : ?>
					<div class="p-6 text-center">
						<p class="font-semibold">Još nema razgovora.</p>
						<p class="smena-muted mt-1"><?php echo 'radnik' === $smena_role ? 'Otvori oglas i izaberi „Otvori čet o ovoj smeni".' : 'Otvori profil radnika i izaberi „Otvori čet".'; ?></p>
					</div>
				<?php endif; ?>
			</div>
		</aside>

		<?php /* ---------------- Razgovor ---------------- */ ?>
		<?php if ( ! $smena_otvoren ) : ?>
			<section class="hidden min-h-0 flex-col items-center justify-center gap-3 p-8 text-center lg:flex">
				<span class="grid size-16 place-items-center rounded-full bg-secondary text-primary"><?php echo smena_icon( 'poruke', 'size-8' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
				<p class="font-display text-lg font-semibold">Izaberi razgovor</p>
				<p class="max-w-xs text-sm text-muted-foreground">Ovde dogovaraš smene: pitaj, predloži cenu i potvrdi – sve na jednom mestu.</p>
			</section>
		<?php else : ?>
			<?php
			$smena_druga  = 'radnik' === $smena_role ? $smena_poslodavac : $smena_radnik;
			$smena_ime    = get_the_title( $smena_druga );
			$smena_poruke = $smena_razgovor ? smena_chat_poruke( (int) $smena_razgovor['id'] ) : array();
			$smena_posle  = $smena_poruke ? (int) end( $smena_poruke )['id'] : 0;
			$smena_stanje = $smena_razgovor
				? smena_chat_stanje( $smena_razgovor, $smena_role )
				: smena_chat_stanje( array( 'id' => 0, 'oglas_id' => $smena_oglas, 'prijava_id' => $smena_oglas ? smena_chat_nadji_prijavu( $smena_oglas, $smena_radnik ) : 0, 'radnik_id' => $smena_radnik, 'poslodavac_id' => $smena_poslodavac, 'procitao_radnik' => 0, 'procitao_poslodavac' => 0 ), $smena_role );
			if ( $smena_razgovor ) {
				smena_chat_procitano( $smena_razgovor, $smena_role );
			}
			?>
			<section class="flex min-h-0 min-w-0 flex-col" data-smena-chat
				data-r="<?php echo $smena_razgovor ? (int) $smena_razgovor['id'] : 0; ?>"
				data-sa="<?php echo (int) $smena_druga; ?>"
				data-oglas="<?php echo (int) $smena_oglas; ?>"
				data-posle="<?php echo (int) $smena_posle; ?>"
				data-uloga="<?php echo esc_attr( $smena_role ); ?>"
				data-druga="<?php echo esc_attr( $smena_ime ); ?>">

				<!-- Zaglavlje razgovora -->
				<header class="flex items-center gap-3 border-b border-border px-4 py-3 md:px-6">
					<a href="<?php echo esc_url( smena_page_url( 'poruke' ) ); ?>" class="smena-ikona-dugme lg:hidden" aria-label="Nazad na poruke"><?php echo smena_icon( 'back', 'size-4' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
					<?php echo smena_logo_html( $smena_druga, 'size-11 text-sm', 'poslodavac' === $smena_druga_uloga || smena_vidi_kontakt_radnika( $smena_druga ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<div class="min-w-0 flex-1">
						<a href="<?php echo esc_url( get_permalink( $smena_druga ) ); ?>" class="block truncate font-display text-lg font-semibold text-foreground no-underline hover:text-primary"><?php echo esc_html( $smena_ime ); ?></a>
						<p class="flex items-center gap-1.5 truncate text-xs text-muted-foreground">
							<span data-online-tacka class="inline-block size-2 shrink-0 rounded-full <?php echo $smena_stanje['druga_online'] ? 'bg-online' : 'bg-border'; ?>"></span>
							<span data-online><?php echo esc_html( $smena_stanje['druga_status'] ); ?></span>
							<span>· <?php echo esc_html( smena_ocena_text( $smena_druga ) ); ?></span>
						</p>
					</div>
					<a class="smena-ikona-dugme" href="<?php echo esc_url( get_permalink( $smena_druga ) ); ?>" aria-label="Profil"><?php echo smena_icon( 'profil', 'size-4' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
					<a class="smena-ikona-dugme" href="<?php echo esc_url( add_query_arg( 'tema', 'Prijava problema ili korisnika', home_url( '/kontakt/' ) ) ); ?>" aria-label="Prijavi problem u razgovoru" title="Prijavi problem"><?php echo smena_icon( 'tacke', 'size-4' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
				</header>

				<?php if ( $smena_oglas ) : ?>
					<?php /* ---------- Dogovor o smeni (traka; detalji se rasklapaju) ---------- */ ?>
					<details class="group border-b border-border bg-secondary/60" data-pregovor <?php echo $smena_stanje['moze_pregovor'] && ! $smena_poruke ? 'open' : ''; ?>>
						<summary class="flex cursor-pointer list-none items-center gap-3 px-4 py-2.5 md:px-6">
							<span class="grid size-9 shrink-0 place-items-center rounded-xl bg-card text-primary"><?php echo smena_icon( 'smene', 'size-5' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
							<span class="min-w-0 flex-1">
								<span class="block truncate text-sm font-semibold text-foreground"><?php echo esc_html( get_the_title( $smena_oglas ) ); ?></span>
								<span class="block truncate text-xs text-muted-foreground"><?php echo esc_html( smena_datum_kratko( smena_meta( $smena_oglas, 'datum' ) ) . ' · ' . smena_vreme( smena_meta( $smena_oglas, 'vreme_od' ), smena_meta( $smena_oglas, 'vreme_do' ) ) ); ?></span>
							</span>
							<span class="text-right">
								<span class="block font-display font-bold text-primary" data-cena><?php echo esc_html( $smena_stanje['cena_tekst'] ); ?></span>
								<span class="block text-[11px] font-semibold text-muted-foreground group-open:hidden">Dogovor ▾</span>
							</span>
						</summary>
						<div class="flex flex-col gap-3 px-4 pb-4 md:px-6">
							<p class="rounded-xl bg-card p-3 text-sm text-foreground" data-status-tekst role="status"><?php echo esc_html( $smena_stanje['status_tekst'] ); ?></p>
							<div class="grid grid-cols-2 gap-2 <?php echo $smena_stanje['moze_pregovor'] ? '' : 'hidden'; ?>" data-akcije>
								<button type="button" class="smena-btn smena-btn-sm" data-akcija="prihvati" <?php disabled( $smena_stanje['moja_potvrda'] ); ?>><?php echo $smena_stanje['moja_potvrda'] ? 'Prihvaćeno ✓' : 'Prihvatam smenu'; ?></button>
								<button type="button" class="smena-btn-outline smena-btn-sm" data-akcija="odbij">Odbijam</button>
							</div>
							<form class="flex gap-2 <?php echo $smena_stanje['moze_pregovor'] ? '' : 'hidden'; ?>" data-cena-forma>
								<label class="sr-only" for="smena-nova-cena">Nova cena u dinarima</label>
								<input id="smena-nova-cena" type="number" name="iznos" min="1" max="10000000" step="1" inputmode="numeric" class="smena-input min-h-10 py-2" placeholder="Nova cena (RSD)">
								<button type="submit" class="smena-btn-outline smena-btn-sm w-auto shrink-0 px-4">Predloži</button>
							</form>
							<p class="smena-help m-0">Smena je dogovorena kad oboje kliknete „Prihvatam smenu". <?php echo smena_pomoc_link( 'dogovor-u-cetu', 'Kako?' ); // phpcs:ignore WordPress.Security.EscapeOutput -- Uputstvo (pomoc/). ?>  Nova cena važi kad je obe strane prihvate.</p>
						</div>
					</details>
				<?php endif; ?>

				<!-- Poruke -->
				<div class="smena-chat-poruke" data-poruke aria-live="polite">
					<?php if ( ! $smena_poruke ) : ?>
						<div class="m-auto flex flex-col items-center gap-2 text-center" data-prazno>
							<span class="grid size-14 place-items-center rounded-full bg-card text-primary shadow-soft"><?php echo smena_icon( 'poruke', 'size-7' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
							<p class="text-sm text-muted-foreground">Napiši prvu poruku<?php echo $smena_oglas ? ' o ovoj smeni' : ''; ?> ili izaberi brzo pitanje ispod.</p>
						</div>
					<?php endif; ?>
					<?php
					$smena_dan = '';
					foreach ( $smena_poruke as $smena_m ) {
						$smena_d = smena_datum_kratko( substr( $smena_m['kreirano'], 0, 10 ) );
						if ( $smena_d !== $smena_dan ) {
							echo $smena_dan_html( $smena_d ); // phpcs:ignore WordPress.Security.EscapeOutput
							$smena_dan = $smena_d;
						}
						echo $smena_poruka_html( $smena_m ); // phpcs:ignore WordPress.Security.EscapeOutput -- sav tekst je escape-ovan u funkciji.
					}
					?>
				</div>
				<p class="hidden px-6 pb-1 text-right text-[11px] font-semibold text-muted-foreground" data-vidjeno>✓✓ Viđeno</p>

				<!-- Pisanje -->
				<?php if ( $smena_stanje['moze_pisati'] ) : ?>
					<?php $smena_pitanja = smena_chat_pitanja( $smena_role, $smena_oglas, array( $smena_radnik, $smena_poslodavac ) ); // chat/inc/pitanja.php ?>
					<?php $smena_sabl = 'poslodavac' === $smena_role && function_exists( 'smena_sabloni' ) ? smena_sabloni( $smena_poslodavac ) : array(); // Šabloni lokala (dashboard/inc/sabloni.php) kao gotovi odgovori. ?>
					<form class="flex min-w-0 flex-col gap-2 border-t border-border bg-card p-3 md:px-6" data-pisanje>
						<?php if ( $smena_pitanja || $smena_sabl ) : ?>
							<div class="smena-skrol-x flex items-center gap-2" role="group" aria-label="Brza pitanja i šabloni">
								<?php foreach ( $smena_sabl as $smena_sb ) : ?>
									<button type="button" class="smena-chat-filter shrink-0 whitespace-nowrap border border-primary/40 bg-secondary text-secondary-foreground" data-pitanje="<?php echo esc_attr( smena_sablon_poruka( $smena_sb ) ); ?>" title="Šablon – ubacuje listu u poruku"><?php echo smena_icon( 'lista', '-mt-0.5 inline size-4' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php echo esc_html( $smena_sb['naziv'] ); ?></button>
								<?php endforeach; ?>
								<?php foreach ( $smena_pitanja as $smena_pitanje ) : ?>
									<button type="button" class="smena-chat-filter shrink-0 whitespace-nowrap border border-border bg-card" data-pitanje="<?php echo esc_attr( $smena_pitanje ); ?>"><?php echo esc_html( $smena_pitanje ); ?></button>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>
						<div class="flex items-end gap-2">
							<label for="smena-tekst" class="sr-only">Poruka</label>
							<textarea id="smena-tekst" name="tekst" rows="1" maxlength="<?php echo (int) SMENA_CHAT_MAX_ZNAKOVA; ?>" required class="max-h-40 min-h-11 flex-1 resize-none rounded-3xl bg-secondary px-4 py-2.5 text-base focus:ring-2 focus:ring-ring/30 focus:outline-none" placeholder="Napiši poruku…"></textarea>
							<button type="submit" class="grid size-11 shrink-0 cursor-pointer place-items-center rounded-full bg-brand text-highlight transition-colors hover:bg-primary" aria-label="Pošalji"><?php echo smena_icon( 'send', 'size-5' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
						</div>
						<p class="hidden text-sm text-warning-foreground" data-greska role="alert"></p>
						<p class="hidden text-[11px] text-muted-foreground md:block">Samo tekst – bez fajlova i slika · Enter šalje, Shift+Enter novi red</p>
					</form>
				<?php else : ?>
					<div class="border-t border-border bg-warning p-4 text-sm text-warning-foreground">
						Čet sa radnicima je deo pretplate poslodavca. <a class="font-bold underline" href="<?php echo esc_url( smena_page_url( 'pretplata' ) ); ?>">Aktiviraj pretplatu →</a>
					</div>
				<?php endif; ?>
				<noscript><p class="bg-warning p-4 text-sm text-warning-foreground">Za čet je potreban JavaScript.</p></noscript>
			</section>
		<?php endif; ?>
	</div>
</div>
