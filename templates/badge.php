<?php
/**
 * Air quality badge.
 *
 * Copy to yourtheme/mkd-air-quality/badge.php to override.
 *
 * @package MKDAIQ
 * @var array<string, mixed> $view Template data, see MKDAIQ\View\Components\Badge::view().
 */

defined( 'ABSPATH' ) || exit;

if ( ! empty( $view['empty'] ) ) {
	return;
}
$mkdaiq_level = $view['level'];
$mkdaiq_tag   = $view['link'] ? 'a' : 'span';
?>
<<?php echo esc_attr( $mkdaiq_tag ); ?> <?php echo $view['root']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by AbstractComponent. ?><?php echo $view['link'] ? ' href="' . esc_url( $view['link'] ) . '"' : ''; ?> style="--mkdaiq-lv:<?php echo esc_attr( $mkdaiq_level['color'] ); ?>;--mkdaiq-lv-text:<?php echo esc_attr( $mkdaiq_level['text'] ); ?>"<?php echo $view['title'] ? ' title="' . esc_attr( $view['title'] ) . '"' : ''; ?>>
	<i class="mkdaiq-badge-dot" aria-hidden="true"></i>
	<?php
	// Built in one piece: whitespace inside an inline badge shows up as stray spaces in text.
	$mkdaiq_text = '<b>' . esc_html( $view['name'] ) . '</b> <span class="mkdaiq-badge-level">' . esc_html( $mkdaiq_level['label'] ) . '</span>';
	if ( $view['dominant'] ) {
		$mkdaiq_text .= ' <small><abbr title="' . esc_attr( $view['dominant']['name'] ) . '">' . esc_html( $view['dominant']['label'] ) . '</abbr> ' . esc_html( $view['dominant']['value'] . ' ' . $view['dominant']['unit'] ) . '</small>';
	}
	echo '<span class="mkdaiq-badge-text">' . $mkdaiq_text . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
	?>
</<?php echo esc_attr( $mkdaiq_tag ); ?>>
