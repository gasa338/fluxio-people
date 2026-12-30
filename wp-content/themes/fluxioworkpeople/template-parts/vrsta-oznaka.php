<?php
/**
 * Mala oznaka vrste angažovanja na oglasu: zeleno za duže angažovanje (više smena, sezona), crveno za kratko (jedna smena, događaj, part-time).
 *
 * @var int $oglas_id
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

// Podaci iz get_template_part( 'template-parts/vrsta-oznaka', null, array( 'oglas_id' => … ) ).
$oglas_id = $args['oglas_id'] ?? null;

$smena_vrsta = (string) smena_meta( $oglas_id, 'vrsta' );
$smena_klasa = in_array( $smena_vrsta, apply_filters( 'smena_vrste_stalno', array( 'vise-smena', 'sezona' ) ), true ) ? 'is-stalno' : 'is-smena';
?>
<span class="smena-vrsta <?php echo esc_attr( $smena_klasa ); ?>"><?php echo esc_html( smena_label( smena_vrste_angazovanja(), $smena_vrsta ) ); ?></span>
