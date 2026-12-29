<?php
/**
 * Klizač za cenu rada (od–do) u panelu filtera.
 *
 *  - Poslovi: naknada preračunata na jednu smenu (po satu × sati smene; mesečne plate nisu u klizaču).
 *  - Radnici: tražena dnevnica.
 *  - Dva klizača na istoj traci (od i do) + iznosi iznad. Ceo opseg = bez filtera (polja se ne šalju).
 *  - Ko ne sme da vidi iznose (gost na poslovima, lokal bez pretplate na radnicima) vidi zaključan klizač sa objašnjenjem.
 *
 * Funkcije: inc/filteri.php (smena_cena_opseg, smena_get_cena). JS: smena.js odeljak 8. CSS: src/izgled.css "Klizač cene".
 *
 * @var string $tip      'poslovi' | 'radnici'
 * @var array  $izabrano [ od, do ] ili prazno
 * @var bool   $pristup  sme li da filtrira po iznosu
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

list( $smena_min, $smena_max ) = smena_cena_opseg( $tip );
$smena_od  = ! empty( $izabrano[0] ) ? (int) $izabrano[0] : $smena_min;
$smena_do  = ! empty( $izabrano[1] ) ? (int) $izabrano[1] : $smena_max;
$smena_rsd = fn( $v ) => number_format( (float) $v, 0, ',', '.' );
?>
<div class="smena-cena<?php echo $pristup ? '' : ' is-zakljucano'; ?>" data-cena data-min="<?php echo (int) $smena_min; ?>" data-max="<?php echo (int) $smena_max; ?>">
	<p class="flex items-baseline justify-between gap-2 text-sm font-bold text-foreground">
		<span><span data-cena-od-tekst><?php echo esc_html( $smena_rsd( $smena_od ) ); ?></span> – <span data-cena-do-tekst><?php echo esc_html( $smena_rsd( $smena_do ) ); ?></span> RSD</span>
		<span class="text-xs font-semibold text-muted-foreground"><?php echo 'poslovi' === $tip ? 'po smeni' : 'dnevnica'; ?></span>
	</p>
	<div class="smena-cena-traka" style="--od: <?php echo esc_attr( (string) ( $smena_max > $smena_min ? round( ( $smena_od - $smena_min ) / ( $smena_max - $smena_min ) * 100, 2 ) : 0 ) ); ?>%; --do: <?php echo esc_attr( (string) ( $smena_max > $smena_min ? round( ( $smena_do - $smena_min ) / ( $smena_max - $smena_min ) * 100, 2 ) : 100 ) ); ?>%;">
		<input type="range" name="cena_od" min="<?php echo (int) $smena_min; ?>" max="<?php echo (int) $smena_max; ?>" step="<?php echo (int) SMENA_CENA_KORAK; ?>" value="<?php echo (int) $smena_od; ?>" aria-label="Najmanje (RSD)" data-cena-od<?php disabled( ! $pristup ); ?>>
		<input type="range" name="cena_do" min="<?php echo (int) $smena_min; ?>" max="<?php echo (int) $smena_max; ?>" step="<?php echo (int) SMENA_CENA_KORAK; ?>" value="<?php echo (int) $smena_do; ?>" aria-label="Najviše (RSD)" data-cena-do<?php disabled( ! $pristup ); ?>>
	</div>
	<p class="mt-1 flex justify-between text-[11px] text-muted-foreground"><span><?php echo esc_html( $smena_rsd( $smena_min ) ); ?></span><span><?php echo esc_html( $smena_rsd( $smena_max ) ); ?></span></p>
	<?php if ( ! $pristup ) : ?>
		<p class="smena-help mt-2">🔒
			<?php if ( 'poslovi' === $tip ) : ?>
				<a class="smena-link" href="<?php echo esc_url( smena_page_url( 'prijava' ) ); ?>">Prijavi se</a> da filtriraš po naknadi.
			<?php else : ?>
				Filter po dnevnici je za lokale sa <a class="smena-link" href="<?php echo esc_url( smena_page_url( 'pretplata' ) ); ?>">pretplatom</a>.
			<?php endif; ?>
		</p>
	<?php elseif ( 'poslovi' === $tip ) : ?>
		<p class="smena-help mt-2">Naknada po satu je preračunata na celu smenu. Oglasi sa mesečnom platom nisu u ovom filteru.</p>
	<?php endif; ?>
</div>
