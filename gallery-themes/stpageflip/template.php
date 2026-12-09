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

		$page_width = isset( $theme_settings['pageWidth'] ) ? absint( $theme_settings['pageWidth'] ) : ( isset( $theme_settings['pagewidth'] ) ? absint( $theme_settings['pagewidth'] ) : 550 );
		if ( $page_width < 200 ) {
			$page_width = 550;
		}

		$page_height = isset( $theme_settings['pageHeight'] ) ? absint( $theme_settings['pageHeight'] ) : ( isset( $theme_settings['pageheight'] ) ? absint( $theme_settings['pageheight'] ) : 733 );
		if ( $page_height < 200 ) {
			$page_height = 733;
		}

		if ( array_key_exists( 'usecover', $theme_settings ) ) {
			$use_cover = (bool) $theme_settings['usecover'];
		} elseif ( array_key_exists( 'useCover', $theme_settings ) ) {
			$use_cover = (bool) $theme_settings['useCover'];
		} else {
			$use_cover = true;
		}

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

		if ( array_key_exists( 'showpagenumber', $theme_settings ) ) {
			$show_page_number = (bool) $theme_settings['showpagenumber'];
		} elseif ( array_key_exists( 'showPageNumber', $theme_settings ) ) {
			$show_page_number = (bool) $theme_settings['showPageNumber'];
		} else {
			$show_page_number = true;
		}

		if ( array_key_exists( 'shownavigation', $theme_settings ) ) {
			$show_navigation = (bool) $theme_settings['shownavigation'];
		} elseif ( array_key_exists( 'showNavigation', $theme_settings ) ) {
			$show_navigation = (bool) $theme_settings['showNavigation'];
		} else {
			$show_navigation = true;
		}

		$allowed_aligns = array( 'left', 'center', 'right', 'justify' );
		$align_keys     = array( 'textalign', 'textAlign', 'text_align', 'captionAlign', 'caption_align', 'align' );
		$raw_align      = 'left';

		foreach ( $align_keys as $key ) {
			if ( isset( $theme_settings[ $key ] ) && '' !== trim( (string) $theme_settings[ $key ] ) ) {
				$raw_align = (string) $theme_settings[ $key ];
				break;
			}
		}

		$padding_keys = array( 'pagepadding', 'pagePadding', 'page_padding', 'padding' );
		$raw_padding  = '16px';

		foreach ( $padding_keys as $key ) {
			if ( isset( $theme_settings[ $key ] ) && '' !== trim( (string) $theme_settings[ $key ] ) ) {
				$raw_padding = trim( (string) $theme_settings[ $key ] );
				break;
			}
		}

		if ( is_numeric( $raw_padding ) ) {
			$page_padding = max( 0, (float) $raw_padding ) . 'px';
		} else {
			$page_padding = $raw_padding;
		}

		$normalized_align = strtolower( trim( $raw_align ) );
		$afgp_text_align    = in_array( $normalized_align, $allowed_aligns, true ) ? $normalized_align : 'left';

		$folder_title = ! empty( $current_folder['title'] ) ? trim( (string) $current_folder['title'] ) : '';
		$folder_desc  = ! empty( $current_folder['description'] ) ? trim( (string) $current_folder['description'] ) : '';
		$has_header   = ( '' !== $folder_title ) || ( '' !== $folder_desc );

		$flipbook_config = array(
			'width'     => $page_width,
			'height'    => $page_height,
			'showCover' => $use_cover,
		);

		$wrapper_classes = 'afgp-gallery afgp-theme-flipbook afgp-theme-flipbook--align-' . $afgp_text_align;
		$caption_class   = 'afgp-theme-flipbook__caption afgp-theme-flipbook__caption--' . $afgp_text_align;
		$total_pages     = count( $images );
		?>
		<div
			class="<?php echo esc_attr( $wrapper_classes ); ?>"
			style="--afgp-flipbook-text-align: <?php echo esc_attr( $afgp_text_align ); ?>; --afgp-flipbook-page-padding: <?php echo esc_attr( $page_padding ); ?>;"
		>
			<?php if ( ! empty( $breadcrumbs ) ) : ?>
				<nav class="afgp-theme-flipbook__breadcrumbs" aria-label="<?php esc_attr_e( 'Gallery navigation', 'admiror-folder-gallery' ); ?>">
					<ol class="afgp-theme-flipbook__breadcrumb-list">
						<?php foreach ( $breadcrumbs as $crumb ) : ?>
							<li class="afgp-theme-flipbook__breadcrumb-item">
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
				<header class="afgp-theme-flipbook__header">
					<?php if ( '' !== $folder_title ) : ?>
						<h2 class="afgp-theme-flipbook__heading"><?php echo esc_html( $folder_title ); ?></h2>
					<?php endif; ?>
					<?php if ( '' !== $folder_desc ) : ?>
						<div class="afgp-theme-flipbook__description"><?php echo wp_kses_post( $folder_desc ); ?></div>
					<?php endif; ?>
				</header>
			<?php endif; ?>

			<?php if ( ! empty( $folders ) ) : ?>
				<div class="afgp-theme-flipbook__folders">
					<?php foreach ( $folders as $folder ) : ?>
						<?php
						$sub_label = ! empty( $folder['title'] ) ? trim( (string) $folder['title'] ) : trim( (string) $folder['name'] );
						$sub_desc  = ! empty( $folder['description'] ) ? trim( (string) $folder['description'] ) : '';
						?>
						<a class="afgp-theme-flipbook__folder-chip" href="<?php echo esc_url( $folder['url'] ); ?>">
							<span class="afgp-theme-flipbook__folder-title"><?php echo esc_html( $sub_label ); ?></span>
							<?php if ( '' !== $sub_desc ) : ?>
								<span class="afgp-theme-flipbook__folder-desc"><?php echo wp_kses_post( $sub_desc ); ?></span>
							<?php endif; ?>
						</a>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<?php if ( ! empty( $images ) ) : ?>
				<div class="afgp-theme-flipbook__stage" data-afgp-flipbook="<?php echo esc_attr( wp_json_encode( $flipbook_config ) ); ?>">
					<div class="afgp-theme-flipbook__book">
						<?php foreach ( $images as $index => $image ) : ?>
							<?php
							$raw_title = isset( $image['title'] ) ? trim( (string) $image['title'] ) : '';
							$raw_desc  = isset( $image['description'] ) ? trim( (string) $image['description'] ) : '';
							$img_url   = isset( $image['url'] ) ? trim( (string) $image['url'] ) : '';
							$img_name  = isset( $image['name'] ) ? trim( (string) $image['name'] ) : '';

							$medium_url = '';
							foreach ( array( 'medium_url', 'mediumUrl', 'medium', 'thumb_medium', 'thumbnail_medium' ) as $m_key ) {
								if ( ! empty( $image[ $m_key ] ) && is_string( $image[ $m_key ] ) ) {
									$medium_url = trim( $image[ $m_key ] );
									break;
								}
							}
							if ( '' === $medium_url && isset( $image['sizes'] ) && is_array( $image['sizes'] ) ) {
								foreach ( array( 'medium', 'medium_large' ) as $s_key ) {
									if ( ! empty( $image['sizes'][ $s_key ] ) && is_string( $image['sizes'][ $s_key ] ) ) {
										$medium_url = trim( $image['sizes'][ $s_key ] );
										break;
									}
								}
							}
							$display_img_url = '' !== $medium_url ? $medium_url : $img_url;

							$is_url_or_file = static function ( string $val ) use ( $img_url, $display_img_url, $img_name ): bool {
								if ( '' === $val ) {
									return true;
								}
								if ( '' !== $img_url && 0 === strcasecmp( $val, $img_url ) ) {
									return true;
								}
								if ( '' !== $display_img_url && 0 === strcasecmp( $val, $display_img_url ) ) {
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
								: $img_title;

							$is_cover_page = $use_cover && ( 0 === $index || ( $total_pages - 1 ) === $index );
							$density_attr  = $is_cover_page ? 'hard' : 'soft';
							$page_classes  = 'afgp-theme-flipbook__page' . ( $is_cover_page ? ' afgp-theme-flipbook__page--cover' : '' );
							?>
							<div class="<?php echo esc_attr( $page_classes ); ?>" data-density="<?php echo esc_attr( $density_attr ); ?>">
								<div class="afgp-theme-flipbook__page-inner">
									<div class="afgp-theme-flipbook__media">
										<img
											class="afgp-theme-flipbook__img"
											src="<?php echo esc_url( $display_img_url ); ?>"
											alt="<?php echo esc_attr( $img_alt ); ?>"
											<?php echo $index < 2 ? '' : 'loading="lazy"'; ?>
										/>
									</div>

									<?php if ( $has_title || $has_desc ) : ?>
										<div class="<?php echo esc_attr( $caption_class ); ?>">
											<?php if ( $has_title ) : ?>
												<h3 class="afgp-theme-flipbook__title"><?php echo esc_html( $img_title ); ?></h3>
											<?php endif; ?>
											<?php if ( $has_desc ) : ?>
												<div class="afgp-theme-flipbook__item-desc"><?php echo wp_kses_post( $img_desc ); ?></div>
											<?php endif; ?>
										</div>
									<?php endif; ?>

									<?php if ( $show_page_number && ! ( $use_cover && 0 === $index ) ) : ?>
										<div class="afgp-theme-flipbook__page-number">
											<?php echo esc_html( (string) ( $index + 1 ) ); ?>
										</div>
									<?php endif; ?>
								</div>
							</div>
						<?php endforeach; ?>
					</div>

					<?php if ( $show_navigation ) : ?>
						<div class="afgp-theme-flipbook__controls">
							<button type="button" class="afgp-theme-flipbook__btn afgp-theme-flipbook__btn--prev" aria-label="<?php esc_attr_e( 'Previous page', 'admiror-folder-gallery' ); ?>">
								&lsaquo;
							</button>
							<span class="afgp-theme-flipbook__status" aria-live="polite">
								1 / <?php echo esc_html( (string) $total_pages ); ?>
							</span>
							<button type="button" class="afgp-theme-flipbook__btn afgp-theme-flipbook__btn--next" aria-label="<?php esc_attr_e( 'Next page', 'admiror-folder-gallery' ); ?>">
								&rsaquo;
							</button>
						</div>
					<?php endif; ?>
				</div>
			<?php elseif ( empty( $folders ) ) : ?>
				<p class="afgp-theme-flipbook__empty"><?php esc_html_e( 'This folder is empty.', 'admiror-folder-gallery' ); ?></p>
			<?php endif; ?>
		</div>
		<?php
	}
);