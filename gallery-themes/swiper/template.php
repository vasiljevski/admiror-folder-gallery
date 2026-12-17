<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

call_user_func(
	static function () use ( $gallery_data ) {
		$breadcrumbs    = isset( $gallery_data['breadcrumbs'] ) && is_array( $gallery_data['breadcrumbs'] ) ? $gallery_data['breadcrumbs'] : array();
		$current_folder = isset( $gallery_data['current_folder'] ) && is_array( $gallery_data['current_folder'] ) ? $gallery_data['current_folder'] : array();
		$folders        = isset( $gallery_data['folders'] ) && is_array( $gallery_data['folders'] ) ? $gallery_data['folders'] : array();
		$images         = isset( $gallery_data['images'] ) && is_array( $gallery_data['images'] ) ? $gallery_data['images'] : array();
		$theme_settings = isset( $gallery_data['theme_settings'] ) && is_array( $gallery_data['theme_settings'] ) ? $gallery_data['theme_settings'] : array();

		$raw_height = isset( $theme_settings['height'] ) ? strtolower( trim( (string) $theme_settings['height'] ) ) : 'auto';
		if ( '' === $raw_height || 'auto' === $raw_height ) {
			$afgp_height = 'auto';
		} elseif ( preg_match( '/^\d+(?:\.\d+)?$/', $raw_height ) ) {
			$afgp_height = $raw_height . 'px';
		} elseif ( preg_match( '/^\d+(?:\.\d+)?(?:px|rem|em|vh|svh|dvh|%)$/', $raw_height ) ) {
			$afgp_height = $raw_height;
		} else {
			$afgp_height = 'auto';
		}

		$afgp_is_fixed_height = ( 'auto' !== $afgp_height );

		if ( array_key_exists( 'showtitle', $theme_settings ) ) {
			$show_title = (bool) $theme_settings['showtitle'];
		} elseif ( array_key_exists( 'showTitle', $theme_settings ) ) {
			$show_title = (bool) $theme_settings['showTitle'];
		} else {
			$show_title = true;
		}

		if ( array_key_exists( 'showdescription', $theme_settings ) ) {
			$show_desc = (bool) $theme_settings['showdescription'];
		} elseif ( array_key_exists( 'showDescription', $theme_settings ) ) {
			$show_desc = (bool) $theme_settings['showDescription'];
		} else {
			$show_desc = true;
		}

		$dots     = isset( $theme_settings['dots'] ) ? (bool) $theme_settings['dots'] : true;
		$autoplay = isset( $theme_settings['autoplay'] ) ? (bool) $theme_settings['autoplay'] : false;

		$allowed_aligns = array( 'left', 'center', 'right', 'justify' );
		$align_keys     = array( 'textalign', 'textAlign', 'text_align', 'captionAlign', 'caption_align', 'align' );
		$raw_align      = 'left';

		foreach ( $align_keys as $key ) {
			if ( isset( $theme_settings[ $key ] ) && '' !== trim( (string) $theme_settings[ $key ] ) ) {
				$raw_align = (string) $theme_settings[ $key ];
				break;
			}
		}

		$normalized_align = strtolower( trim( $raw_align ) );
		$afgp_text_align  = in_array( $normalized_align, $allowed_aligns, true ) ? $normalized_align : 'left';
		$caption_class    = 'afgp-theme-swiper__caption afgp-theme-swiper__caption--' . $afgp_text_align;

		$folder_title = ! empty( $current_folder['title'] ) ? trim( (string) $current_folder['title'] ) : '';
		$folder_desc  = ! empty( $current_folder['description'] ) ? trim( (string) $current_folder['description'] ) : '';
		$has_header   = ( '' !== $folder_title ) || ( '' !== $folder_desc );

		$swiper_config = array(
			'dots'       => $dots,
			'autoplay'   => $autoplay,
			'autoHeight' => ! $afgp_is_fixed_height,
		);

		$wrapper_classes = 'afgp-gallery afgp-theme-swiper afgp-theme-swiper--align-' . $afgp_text_align . ( $afgp_is_fixed_height ? ' afgp-theme-swiper--fixed-height' : '' );
		$total_pages     = count( $images );
		?>
		<div
			class="<?php echo esc_attr( $wrapper_classes ); ?>"
			style="--afgp-swiper-height: <?php echo esc_attr( $afgp_height ); ?>; --afgp-swiper-text-align: <?php echo esc_attr( $afgp_text_align ); ?>;"
		>

			<?php if ( ! empty( $breadcrumbs ) ) : ?>
				<nav class="afgp-theme-swiper__breadcrumbs" aria-label="<?php esc_attr_e( 'Gallery navigation', 'admiror-folder-gallery' ); ?>">
					<ol class="afgp-theme-swiper__breadcrumb-list">
						<?php foreach ( $breadcrumbs as $crumb ) : ?>
							<li class="afgp-theme-swiper__breadcrumb-item">
								<?php if ( ! empty( $crumb['current'] ) ) : ?>
									<span><?php echo esc_html( $crumb['label'] ); ?></span>
								<?php else : ?>
									<a href="<?php echo esc_url( $crumb['url'] ); ?>"><?php echo esc_html( $crumb['label'] ); ?></a>
								<?php endif; ?>
							</li>
						<?php endforeach; ?>
					</ol>
				</nav>
			<?php endif; ?>

			<?php if ( $has_header ) : ?>
				<header class="afgp-theme-swiper__header">
					<?php if ( '' !== $folder_title ) : ?>
						<h2 class="afgp-theme-swiper__heading"><?php echo esc_html( $folder_title ); ?></h2>
					<?php endif; ?>
					<?php if ( '' !== $folder_desc ) : ?>
						<div class="afgp-theme-swiper__description"><?php echo wp_kses_post( $folder_desc ); ?></div>
					<?php endif; ?>
				</header>
			<?php endif; ?>

			<?php if ( ! empty( $folders ) ) : ?>
				<div class="afgp-theme-swiper__folders">
					<?php foreach ( $folders as $folder ) : ?>
						<?php
						$sub_label = ! empty( $folder['title'] ) ? trim( (string) $folder['title'] ) : trim( (string) $folder['name'] );
						$sub_desc  = ! empty( $folder['description'] ) ? trim( (string) $folder['description'] ) : '';
						?>
						<a class="afgp-theme-swiper__folder-chip" href="<?php echo esc_url( $folder['url'] ); ?>">
							<span class="afgp-theme-swiper__folder-title"><?php echo esc_html( $sub_label ); ?></span>
							<?php if ( '' !== $sub_desc ) : ?>
								<span class="afgp-theme-swiper__folder-desc"><?php echo wp_kses_post( $sub_desc ); ?></span>
							<?php endif; ?>
						</a>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<?php if ( ! empty( $images ) ) : ?>
				<div class="swiper afgp-theme-swiper__container" data-afgp-swiper="<?php echo esc_attr( wp_json_encode( $swiper_config ) ); ?>">
					<div class="swiper-wrapper">
						<?php foreach ( $images as $index => $image ) : ?>
							<?php
							$raw_title = isset( $image['title'] ) ? trim( (string) $image['title'] ) : '';
							$raw_desc  = isset( $image['description'] ) ? trim( (string) $image['description'] ) : '';
							$img_url   = isset( $image['url'] ) ? trim( (string) $image['url'] ) : '';
							$img_name  = isset( $image['name'] ) ? trim( (string) $image['name'] ) : '';

							$is_url_or_file = static function ( string $val ) use ( $img_url, $img_name ): bool {
								if ( '' === $val ) {
									return true;
								}
								if ( '' !== $img_url && 0 === strcasecmp( $val, $img_url ) ) {
									return true;
								}
								if ( '' !== $img_name && 0 === strcasecmp( $val, $img_name ) ) {
									return true;
								}
								if ( (bool) filter_var( $val, FILTER_VALIDATE_URL ) ) {
									return true;
								}
								return false;
							};

							$img_title = $is_url_or_file( $raw_title ) ? '' : $raw_title;
							$img_desc  = $is_url_or_file( $raw_desc ) ? '' : $raw_desc;

							$has_title = $show_title && ( '' !== $img_title );
							$has_desc  = $show_desc && ( '' !== $img_desc );
							$img_alt   = isset( $image['alt'] ) && '' !== trim( (string) $image['alt'] )
								? trim( (string) $image['alt'] )
								: ( '' !== $img_title ? $img_title : $img_name );
							?>
							<div class="swiper-slide afgp-theme-swiper__slide">
								<figure class="afgp-theme-swiper__card">
									<div class="afgp-theme-swiper__media">
										<img<?php AFGP_Image_Sizes::responsive_attributes( $image, '100vw' ); ?>
											class="afgp-theme-swiper__img"
											src="<?php echo esc_url( $image['variants']['medium']['url'] ?? $img_url ); ?>"
											alt="<?php echo esc_attr( $img_alt ); ?>"
											<?php echo 0 === $index ? '' : 'loading="lazy"'; ?>
										/>
									</div>
									<?php if ( $has_title || $has_desc ) : ?>
										<figcaption class="<?php echo esc_attr( $caption_class ); ?>">
											<?php if ( $has_title ) : ?>
												<h3 class="afgp-theme-swiper__title"><?php echo esc_html( $img_title ); ?></h3>
											<?php endif; ?>
											<?php if ( $has_desc ) : ?>
												<div class="afgp-theme-swiper__item-desc"><?php echo wp_kses_post( $img_desc ); ?></div>
											<?php endif; ?>
										</figcaption>
									<?php endif; ?>
								</figure>
							</div>
						<?php endforeach; ?>
					</div>

					<?php if ( $dots ) : ?>
						<div class="swiper-pagination"></div>
					<?php endif; ?>

					<button type="button" class="swiper-button-prev" aria-label="<?php esc_attr_e( 'Previous slide', 'admiror-folder-gallery' ); ?>"></button>
					<button type="button" class="swiper-button-next" aria-label="<?php esc_attr_e( 'Next slide', 'admiror-folder-gallery' ); ?>"></button>
				</div>
			<?php elseif ( empty( $folders ) ) : ?>
				<p class="afgp-theme-swiper__empty"><?php esc_html_e( 'This folder is empty.', 'admiror-folder-gallery' ); ?></p>
			<?php endif; ?>
		</div>
		<?php
	}
);