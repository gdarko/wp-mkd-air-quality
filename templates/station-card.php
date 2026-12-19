<?php
/**
 * Station card.
 *
 * Copy to yourtheme/mkd-air-quality/station-card.php to override.
 *
 * @package MKDAIQ
 * @var array<string, mixed> $view Template data, see MKDAIQ\View\Components\StationCard::view().
 */

defined( 'ABSPATH' ) || exit;

if ( ! empty( $view['empty'] ) ) {
	return;
}
$mkdaiq_level = $view['level'];
?>
<article <?php echo $view['root']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by AbstractComponent. ?> style="--mkdaiq-lv:<?php echo esc_attr( $mkdaiq_level['color'] ); ?>;--mkdaiq-lv-text:<?php echo esc_attr( $mkdaiq_level['text'] ); ?>">
	<header class="mkdaiq-head">
		<div>
			<h3 class="mkdaiq-title"><?php echo esc_html( $view['station']['name'] ); ?></h3>
			<p class="mkdaiq-sub"><?php echo esc_html( implode( ' · ', array_filter( array( $view['station']['city'], $view['when'] ) ) ) ); ?></p>
		</div>
		<?php if ( $view['live'] ) : ?>
			<span class="mkdaiq-live"><?php esc_html_e( 'Live', 'wp-mkd-air-quality' ); ?></span>
		<?php endif; ?>
	</header>

	<?php if ( ! $view['has_data'] ) : ?>
		<p class="mkdaiq-empty"><?php esc_html_e( 'This station has not reported data for this time.', 'wp-mkd-air-quality' ); ?></p>
	<?php else : ?>
		<div class="mkdaiq-station-body">
		<div class="mkdaiq-hero">
			<?php echo $view['gauge']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG built from numbers by Presenter::gauge(). ?>
			<div class="mkdaiq-verdict">
				<span class="mkdaiq-pill"><?php echo esc_html( $mkdaiq_level['label'] ); ?></span>
				<?php if ( $view['dominant'] ) : ?>
					<p>
						<?php esc_html_e( 'Main pollutant', 'wp-mkd-air-quality' ); ?>:
						<b><?php echo esc_html( $view['dominant']['label'] ); ?></b>
						<?php echo esc_html( $view['dominant']['value'] . ' ' . $view['dominant']['unit'] ); ?>
					</p>
				<?php endif; ?>
			</div>
		</div>

		<?php if ( $view['advice'] ) : ?>
			<div class="mkdaiq-advice">
				<p><b><?php esc_html_e( 'General population', 'wp-mkd-air-quality' ); ?></b><?php echo esc_html( $view['advice']['general'] ); ?></p>
				<p><b><?php esc_html_e( 'Sensitive groups', 'wp-mkd-air-quality' ); ?></b><?php echo esc_html( $view['advice']['sensitive'] ); ?></p>
			</div>
		<?php endif; ?>

		<?php if ( $view['pollutants'] ) : ?>
			<ul class="mkdaiq-pollutants">
				<?php foreach ( $view['pollutants'] as $mkdaiq_pollutant ) : ?>
					<li title="<?php echo esc_attr( $mkdaiq_pollutant['name'] ); ?>">
						<span><?php echo esc_html( $mkdaiq_pollutant['label'] ); ?></span>
						<b><?php echo esc_html( $mkdaiq_pollutant['value'] ); ?> <small><?php echo esc_html( $mkdaiq_pollutant['unit'] ); ?></small></b>
						<span class="mkdaiq-meter" role="img" aria-label="<?php echo esc_attr( $mkdaiq_pollutant['level_t'] ); ?>">
							<?php for ( $mkdaiq_i = 1; $mkdaiq_i <= 6; $mkdaiq_i++ ) : ?>
								<i class="<?php echo $mkdaiq_i === $mkdaiq_pollutant['level'] ? 'is-on mkdaiq-l' . esc_attr( (string) $mkdaiq_i ) : ''; ?>"></i>
							<?php endfor; ?>
						</span>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
		</div>
	<?php endif; ?>

	<?php if ( $view['attribution'] ) : ?>
		<p class="mkdaiq-source"><?php esc_html_e( 'Data: Ministry of Environment and Physical Planning', 'wp-mkd-air-quality' ); ?> · <a href="https://air.moepp.gov.mk/" rel="noopener">air.moepp.gov.mk</a></p>
	<?php endif; ?>
</article>
