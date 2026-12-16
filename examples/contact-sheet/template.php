<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="afgp-gallery afgp-contact-sheet">
	<?php foreach ( $gallery_data['images'] as $image ) : ?>
		<?php
		$label = $image['title'] ?: $image['name'];
		$preview = $image['variants']['small']['url'] ?: $image['url'];
		?>
		<figure>
			<a href="<?php echo esc_url( $image['url'] ); ?>">
				<img src="<?php echo esc_url( $preview ); ?>" alt="<?php echo esc_attr( $label ); ?>" loading="lazy"
					<?php AFGP_Image_Sizes::responsive_attributes( $image, '240px' ); ?> />
			</a>
			<?php if ( $gallery_data['theme_settings']['captions'] ) : ?>
				<figcaption><?php echo esc_html( $label ); ?></figcaption>
			<?php endif; ?>
		</figure>
	<?php endforeach; ?>
</div>
