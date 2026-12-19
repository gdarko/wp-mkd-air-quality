<?php
/**
 * Pollutant chart. The frontend bundle draws the chart from the JSON data;
 * the summary table is shown until then and when scripts are off.
 *
 * Copy to yourtheme/mkd-air-quality/chart.php to override.
 *
 * @package MKDAIQ
 * @var array<string, mixed> $view Template data, see MKDAIQ\View\Components\Chart::view().
 */

defined( 'ABSPATH' ) || exit;
?>
<div <?php echo $view['root']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by AbstractComponent. ?> style="--mkdaiq-chart-h:<?php echo (int) $view['height']; ?>px">
	<script type="application/json" class="mkdaiq-data"><?php echo $view['data']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON with HEX_TAG, see Presenter::json(). ?></script>
	<div class="mkdaiq-plot">
		<table class="mkdaiq-fallback">
			<caption><?php echo esc_html( $view['pollutant']['label'] . ' (' . $view['pollutant']['unit'] . ') · ' . $view['period'] ); ?></caption>
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Station', 'wp-mkd-air-quality' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Latest', 'wp-mkd-air-quality' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Average', 'wp-mkd-air-quality' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $view['summary'] as $mkdaiq_row ) : ?>
					<tr>
						<th scope="row"><?php echo esc_html( $mkdaiq_row['station']['name'] ); ?></th>
						<td><?php echo esc_html( $mkdaiq_row['last'] ); ?></td>
						<td><?php echo esc_html( $mkdaiq_row['average'] ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php if ( $view['attribution'] ) : ?>
		<p class="mkdaiq-source"><?php esc_html_e( 'Data: Ministry of Environment and Physical Planning', 'wp-mkd-air-quality' ); ?> · <a href="https://air.moepp.gov.mk/" rel="noopener">air.moepp.gov.mk</a></p>
	<?php endif; ?>
</div>
