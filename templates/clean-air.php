<?php
/**
 * Where the air is clean.
 *
 * Copy to yourtheme/mkd-air-quality/clean-air.php to override.
 *
 * @package MKDAIQ
 * @var array<string, mixed> $view Template data, see MKDAIQ\View\Components\CleanAirList::view().
 */

defined( 'ABSPATH' ) || exit;
?>
<div <?php echo $view['root']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by AbstractComponent. ?>>
	<?php if ( $view['heading'] || $view['nearest'] ) : ?>
		<header class="mkdaiq-head">
			<div>
				<?php if ( $view['heading'] ) : ?>
					<h3 class="mkdaiq-title"><?php esc_html_e( 'Where the air is clean', 'wp-mkd-air-quality' ); ?></h3>
				<?php endif; ?>
				<p class="mkdaiq-sub"><?php echo esc_html( $view['sub'] ); ?></p>
			</div>
			<?php if ( $view['nearest'] ) : ?>
				<button type="button" class="mkdaiq-near" data-mkdaiq-near aria-pressed="false" hidden>
					<svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><path fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M12 21s-6.5-5.6-6.5-11a6.5 6.5 0 0 1 13 0c0 5.4-6.5 11-6.5 11z"/><circle cx="12" cy="10" r="2.2" fill="currentColor"/></svg>
					<span><?php esc_html_e( 'Nearest first', 'wp-mkd-air-quality' ); ?></span>
				</button>
			<?php endif; ?>
		</header>
	<?php endif; ?>

	<?php if ( ! $view['rows'] ) : ?>
		<p class="mkdaiq-empty"><?php esc_html_e( 'No data for this time.', 'wp-mkd-air-quality' ); ?></p>
	<?php else : ?>
		<?php if ( ! $view['clean'] ) : ?>
			<p class="mkdaiq-notice"><?php esc_html_e( 'No place has clean air right now. These are the least polluted:', 'wp-mkd-air-quality' ); ?></p>
		<?php endif; ?>
		<ol class="mkdaiq-places">
			<?php foreach ( $view['rows'] as $mkdaiq_row ) : ?>
				<li data-lat="<?php echo esc_attr( (string) $mkdaiq_row['lat'] ); ?>" data-lng="<?php echo esc_attr( (string) $mkdaiq_row['lng'] ); ?>" style="--mkdaiq-lv:<?php echo esc_attr( $mkdaiq_row['level']['color'] ); ?>;--mkdaiq-lv-text:<?php echo esc_attr( $mkdaiq_row['level']['text'] ); ?>">
					<span class="mkdaiq-place-name" title="<?php echo esc_attr( $mkdaiq_row['stations'] ); ?>"><?php echo esc_html( $mkdaiq_row['name'] ); ?> <small class="mkdaiq-place-km"></small></span>
					<span class="mkdaiq-pill"><?php echo esc_html( $mkdaiq_row['level']['label'] ); ?></span>
					<span class="mkdaiq-days" role="img" aria-label="<?php echo esc_attr( $mkdaiq_row['note'] ); ?>">
						<?php foreach ( $mkdaiq_row['days'] as $mkdaiq_day ) : ?>
							<i class="<?php echo $mkdaiq_day['empty'] ? 'is-empty' : ''; ?>" style="background:<?php echo esc_attr( $mkdaiq_day['color'] ); ?>" title="<?php echo esc_attr( $mkdaiq_day['label'] ); ?>"></i>
						<?php endforeach; ?>
					</span>
					<span class="mkdaiq-place-note"><?php echo esc_html( $mkdaiq_row['note'] ); ?><?php echo $mkdaiq_row['value'] ? ' · ' . esc_html( $mkdaiq_row['value'] ) : ''; ?></span>
				</li>
			<?php endforeach; ?>
		</ol>
		<p class="mkdaiq-legend-note"><?php echo esc_html( $view['legend'] ); ?> <span class="mkdaiq-status" aria-live="polite"></span></p>
	<?php endif; ?>
	<?php if ( $view['attribution'] ) : ?>
		<p class="mkdaiq-source"><?php esc_html_e( 'Data: Ministry of Environment and Physical Planning', 'wp-mkd-air-quality' ); ?> · <a href="https://air.moepp.gov.mk/" rel="noopener">air.moepp.gov.mk</a></p>
	<?php endif; ?>
</div>
