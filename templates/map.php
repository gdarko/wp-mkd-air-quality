<?php
/**
 * Station map. The frontend bundle draws the map from the JSON data; the
 * list is shown until then and when scripts are off.
 *
 * Copy to yourtheme/mkd-air-quality/map.php to override.
 *
 * @package MKDAIQ
 * @var array<string, mixed> $view Template data, see MKDAIQ\View\Components\Map::view().
 */

defined( 'ABSPATH' ) || exit;
?>
<div <?php echo $view['root']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by AbstractComponent. ?> style="--mkdaiq-map-h:<?php echo (int) $view['height']; ?>px">
	<script type="application/json" class="mkdaiq-data"><?php echo $view['data']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON with HEX_TAG, see Presenter::json(). ?></script>
	<div class="mkdaiq-stage">
		<ul class="mkdaiq-fallback">
			<?php foreach ( $view['list'] as $mkdaiq_row ) : ?>
				<li style="--mkdaiq-lv:<?php echo esc_attr( $mkdaiq_row['level']['color'] ); ?>"><i aria-hidden="true"></i><?php echo esc_html( $mkdaiq_row['station']['name'] ); ?>: <?php echo esc_html( $mkdaiq_row['level']['label'] ); ?></li>
			<?php endforeach; ?>
		</ul>
	</div>
	<?php if ( $view['attribution'] ) : ?>
		<p class="mkdaiq-source"><?php esc_html_e( 'Data: Ministry of Environment and Physical Planning', 'wp-mkd-air-quality' ); ?> · <a href="https://air.moepp.gov.mk/" rel="noopener">air.moepp.gov.mk</a></p>
	<?php endif; ?>
</div>
