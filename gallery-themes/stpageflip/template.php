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

		$use_hardcover    = isset( $theme_settings['usehardcover'] ) ? (bool) $theme_settings['usehardcover'] : false;
		$start_from_right = isset( $theme_settings['startfromright'] ) ? (bool) $theme_settings['startfromright'] : true;
		$show_title       = isset( $theme_settings['showtitle'] ) ? (bool) $theme_settings['showtitle'] : true;
		$show_desc        = isset( $theme_settings['showdescription'] ) ? (bool) $theme_settings['showdescription'] : true;
		$show_page_number = isset( $theme_settings['showpagenumber'] ) ? (bool) $theme_settings['showpagenumber'] : true;
		$show_navigation  = isset( $theme_settings['shownavigation'] ) ? (bool) $theme_settings['shownavigation'] : true;

		$allowed_aligns  = array( 'left', 'center', 'right', 'justify' );
		$raw_align       = isset( $theme_settings['textalign'] ) ? strtolower( trim( (string) $theme_settings['textalign'] ) ) : 'left';
		$afgp_text_align = in_array( $raw_align, $allowed_aligns, true ) ? $raw_align : 'left';

		$raw_height = isset( $theme_settings['height'] ) ? trim( (string) $theme_settings['height'] ) : '';
		$has_height = ( '' !== $raw_height && 'auto' !== strtolower( $raw_height ) );

		$raw_page_color = isset( $theme_settings['pagecolor'] ) ? trim( (string) $theme_settings['pagecolor'] ) : '';
		$page_color     = '';
		if ( '' !== $raw_page_color ) {
			if ( preg_match( '/^#[0-9a-fA-F]{3,8}$/', $raw_page_color ) ) {
				$page_color = $raw_page_color;
			} elseif ( preg_match( '/^(?:rgb|rgba|hsl|hsla)\(\s*[0-9.%\s,\/]+\s*\)$/i', $raw_page_color ) ) {
				$page_color = $raw_page_color;
			} elseif ( preg_match( '/^[a-zA-Z]{2,24}$/', $raw_page_color ) ) {
				$page_color = strtolower( $raw_page_color );
			}
		}

		$raw_page_padding = isset( $theme_settings['pagepadding'] ) ? trim( (string) $theme_settings['pagepadding'] ) : '';
		$page_padding     = '';
		if ( '' !== $raw_page_padding ) {
			if ( preg_match( '/^\d+(?:\.\d+)?$/', $raw_page_padding ) ) {
				$page_padding = $raw_page_padding . 'px';
			} elseif ( preg_match( '/^\d+(?:\.\d+)?(?:px|rem|em|%)$/i', $raw_page_padding ) ) {
				$page_padding = $raw_page_padding;
			}
		}

		$folder_title = ! empty( $current_folder['title'] ) ? trim( (string) $current_folder['title'] ) : '';
		$folder_desc  = ! empty( $current_folder['description'] ) ? trim( (string) $current_folder['description'] ) : '';
		$has_header   = ( '' !== $folder_title ) || ( '' !== $folder_desc );

		$flipbook_config = array(
			'useHardcover'   => $use_hardcover,
			'startFromRight' => $start_from_right,
		);
		if ( $has_height ) {
			$flipbook_config['height'] = $raw_height;
		}

		$stage_style = '';
		if ( '' !== $page_color ) {
			$stage_style .= '--afgp-page-bg:' . $page_color . ';';
		}

		$wrapper_classes = 'afgp-gallery afgp-theme-flipbook afgp-theme-flipbook--align-' . $afgp_text_align;
		$total_pages     = count( $images );
		?>
		<div class="<?php echo esc_attr( $wrapper_classes ); ?>">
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
				<div class="afgp-theme-flipbook__stage" data-afgp-flipbook="<?php echo esc_attr( wp_json_encode( $flipbook_config ) ); ?>"<?php echo '' !== $stage_style ? ' style="' . esc_attr( $stage_style ) . '"' : ''; ?>>
					<div class="afgp-theme-flipbook__viewport"<?php echo $has_height ? ' style="height:' . esc_attr( $raw_height ) . ';"' : ''; ?>>
						<div class="afgp-theme-flipbook__book">
							<?php foreach ( $images as $index => $image ) : ?>
								<?php
								$img_title = $show_title && ! empty( $image['title'] ) ? trim( (string) $image['title'] ) : '';
								$img_desc  = $show_desc && ! empty( $image['description'] ) ? trim( (string) $image['description'] ) : '';
								$img_url   = isset( $image['url'] ) ? trim( (string) $image['url'] ) : '';
								$img_name  = isset( $image['name'] ) ? trim( (string) $image['name'] ) : '';
								$img_alt   = ! empty( $image['alt'] ) ? trim( (string) $image['alt'] ) : ( '' !== $img_title ? $img_title : $img_name );

								$is_hardcover_page = $use_hardcover && ( 0 === $index || ( $total_pages - 1 ) === $index );
								$page_classes      = 'afgp-theme-flipbook__page' . ( $is_hardcover_page ? ' afgp-theme-flipbook__page--cover' : '' );

								$page_style = '';
								if ( '' !== $page_color ) {
									$page_style .= '--afgp-page-bg:' . $page_color . ';background-color:' . $page_color . ';';
								}

								$inner_style = '';
								if ( '' !== $page_padding ) {
									$inner_style .= 'padding:' . $page_padding . ';';
								}
								?>
								<div class="<?php echo esc_attr( $page_classes ); ?>" data-density="<?php echo esc_attr( $is_hardcover_page ? 'hard' : 'soft' ); ?>"<?php echo '' !== $page_style ? ' style="' . esc_attr( $page_style ) . '"' : ''; ?>>
									<div class="afgp-theme-flipbook__page-inner"<?php echo '' !== $inner_style ? ' style="' . esc_attr( $inner_style ) . '"' : ''; ?>>
										<div class="afgp-theme-flipbook__media">
											<img<?php AFGP_Image_Sizes::responsive_attributes( $image, '(max-width: 768px) 100vw, 50vw' ); ?>
												class="afgp-theme-flipbook__img"
												src="<?php echo esc_url( $img_url ); ?>"
												alt="<?php echo esc_attr( $img_alt ); ?>"
											/>
										</div>

										<?php if ( '' !== $img_title || '' !== $img_desc ) : ?>
											<div class="afgp-theme-flipbook__caption">
												<?php if ( '' !== $img_title ) : ?>
													<h3 class="afgp-theme-flipbook__title"><?php echo esc_html( $img_title ); ?></h3>
												<?php endif; ?>
												<?php if ( '' !== $img_desc ) : ?>
													<div class="afgp-theme-flipbook__item-desc"><?php echo wp_kses_post( $img_desc ); ?></div>
												<?php endif; ?>
											</div>
										<?php endif; ?>

										<?php if ( $show_page_number && ! ( $use_hardcover && 0 === $index ) ) : ?>
											<div class="afgp-theme-flipbook__page-number">
												<?php echo esc_html( (string) ( $index + 1 ) ); ?>
											</div>
										<?php endif; ?>
									</div>
								</div>
							<?php endforeach; ?>
						</div>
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

