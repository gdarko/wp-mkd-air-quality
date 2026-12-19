<?php
/**
 * Air quality bulletin.
 *
 * Copy to yourtheme/mkd-air-quality/bulletin.php to override.
 *
 * @package MKDAIQ
 * @var array<string, mixed> $view Template data, see MKDAIQ\View\Components\BulletinCard::view().
 */

defined( 'ABSPATH' ) || exit;

if ( ! $view['paragraphs'] ) {
	return;
}
?>
<section <?php echo $view['root']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by AbstractComponent. ?>>
	<?php if ( $view['heading'] ) : ?>
		<h3 class="mkdaiq-title"><?php echo esc_html( $view['title'] ); ?></h3>
	<?php endif; ?>
	<?php foreach ( $view['paragraphs'] as $mkdaiq_paragraph ) : ?>
		<p><?php echo esc_html( $mkdaiq_paragraph ); ?></p>
	<?php endforeach; ?>
	<p class="mkdaiq-source">
		<?php echo esc_html( $view['when'] ); ?>
		<?php if ( $view['ai'] ) : ?>
			· <?php esc_html_e( 'Written by AI from the measurements', 'wp-mkd-air-quality' ); ?>
		<?php endif; ?>
		<?php if ( $view['attribution'] ) : ?>
			· <a href="https://air.moepp.gov.mk/" rel="noopener">air.moepp.gov.mk</a>
		<?php endif; ?>
	</p>
</section>
