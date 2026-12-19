<?php
/**
 * Station ranking.
 *
 * Copy to yourtheme/mkd-air-quality/rank.php to override.
 *
 * @package MKDAIQ
 * @var array<string, mixed> $view Template data, see MKDAIQ\View\Components\Rank::view().
 */

defined( 'ABSPATH' ) || exit;
?>
<div <?php echo $view['root']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by AbstractComponent. ?>>
	<header class="mkdaiq-head">
		<div>
			<h3 class="mkdaiq-title"><?php echo esc_html( $view['caption'] ); ?></h3>
			<p class="mkdaiq-sub"><?php echo esc_html( $view['note'] . ' · ' . $view['date'] ); ?></p>
		</div>
	</header>
	<?php if ( ! $view['rows'] ) : ?>
		<p class="mkdaiq-empty"><?php esc_html_e( 'No data for this time.', 'wp-mkd-air-quality' ); ?></p>
	<?php else : ?>
		<ol class="mkdaiq-rank-list">
			<?php foreach ( $view['rows'] as $mkdaiq_i => $mkdaiq_row ) : ?>
				<li style="--mkdaiq-lv:<?php echo esc_attr( $mkdaiq_row['level']['color'] ); ?>;--mkdaiq-lv-text:<?php echo esc_attr( $mkdaiq_row['level']['text'] ); ?>">
					<span class="mkdaiq-rank-no"><?php echo (int) $mkdaiq_i + 1; ?></span>
					<span class="mkdaiq-rank-name"><?php echo esc_html( $mkdaiq_row['station']['name'] ); ?></span>
					<span class="mkdaiq-rank-value">
						<?php echo esc_html( $mkdaiq_row['value'] ); ?>
						<small><?php echo esc_html( $mkdaiq_row['unit'] . ( $view['index'] ? ' ' . $mkdaiq_row['pollutant'] : '' ) ); ?></small>
					</span>
					<span class="mkdaiq-rank-bar" role="img" aria-label="<?php echo esc_attr( $mkdaiq_row['level']['label'] ); ?>"><i style="width:<?php echo esc_attr( (string) $mkdaiq_row['width'] ); ?>%"></i></span>
				</li>
			<?php endforeach; ?>
		</ol>
	<?php endif; ?>
	<?php if ( $view['attribution'] ) : ?>
		<p class="mkdaiq-source"><?php esc_html_e( 'Data: Ministry of Environment and Physical Planning', 'wp-mkd-air-quality' ); ?> · <a href="https://air.moepp.gov.mk/" rel="noopener">air.moepp.gov.mk</a></p>
	<?php endif; ?>
</div>
