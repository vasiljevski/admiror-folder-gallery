<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

call_user_func(
	static function () {
		$small_height  = AFGP_Image_Sizes::get_small_height();
		$medium_height = AFGP_Image_Sizes::get_medium_height();
		$max_image_mp  = AFGP_Image_Sizes::get_max_image_mp();
		$mp_options    = AFGP_Image_Sizes::get_allowed_max_mp_options();

		$show_breadcrumb = class_exists( 'AFGP_Settings' )
			? AFGP_Settings::get_show_breadcrumb()
			: (bool) get_option( 'afgp_show_breadcrumb', 1 );

		$show_subfolders = class_exists( 'AFGP_Settings' )
			? AFGP_Settings::get_show_subfolders()
			: (bool) get_option( 'afgp_show_subfolders', 1 );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only status notice query parameter after redirect.
		$message = isset( $_GET['afgp_message'] ) ? sanitize_key( wp_unslash( $_GET['afgp_message'] ) ) : '';
		?>
		<div class="wrap afgp-wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

			<?php if ( 'settings_saved' === $message ) : ?>
				<div class="notice notice-success is-dismissible">
					<p><?php esc_html_e( 'Settings saved.', 'admiror-folder-gallery' ); ?></p>
				</div>
			<?php endif; ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="afgp_save_settings">
				<?php wp_nonce_field( 'afgp_save_settings_nonce' ); ?>

				<h2 class="title"><?php esc_html_e( 'Image Sizes', 'admiror-folder-gallery' ); ?></h2>
				<p class="description">
					<?php esc_html_e( 'Configure maximum height in pixels (aspect ratio is preserved; smaller images are not upscaled). Changes apply when images are generated or regenerated in a folder.', 'admiror-folder-gallery' ); ?>
				</p>

				<table class="form-table" role="presentation">
					<tbody>
						<tr>
							<th scope="row">
								<label for="afgp-small-height"><?php esc_html_e( 'Small Image Max Height (px)', 'admiror-folder-gallery' ); ?></label>
							</th>
							<td>
								<input
									type="number"
									id="afgp-small-height"
									name="small_height"
									class="small-text"
									min="50"
									max="4000"
									step="1"
									value="<?php echo esc_attr( (int) $small_height ); ?>"
								>
								<p class="description">
									<?php
									printf(
										/* translators: %d: default height in pixels */
										esc_html__( 'Used for thumbnails and compact views (default: %d px).', 'admiror-folder-gallery' ),
										(int) AFGP_Image_Sizes::DEFAULT_SMALL_HEIGHT
									);
									?>
								</p>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<label for="afgp-medium-height"><?php esc_html_e( 'Medium Image Max Height (px)', 'admiror-folder-gallery' ); ?></label>
							</th>
							<td>
								<input
									type="number"
									id="afgp-medium-height"
									name="medium_height"
									class="small-text"
									min="50"
									max="4000"
									step="1"
									value="<?php echo esc_attr( (int) $medium_height ); ?>"
								>
								<p class="description">
									<?php
									printf(
										/* translators: %d: default height in pixels */
										esc_html__( 'Used for carousels and intermediate previews (default: %d px).', 'admiror-folder-gallery' ),
										(int) AFGP_Image_Sizes::DEFAULT_MEDIUM_HEIGHT
									);
									?>
								</p>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<label for="afgp-max-image-mp"><?php esc_html_e( 'Large Image Limit (MP)', 'admiror-folder-gallery' ); ?></label>
							</th>
							<td>
								<select id="afgp-max-image-mp" name="max_image_mp">
									<?php foreach ( $mp_options as $mp_val ) : ?>
										<option value="<?php echo esc_attr( (int) $mp_val ); ?>" <?php selected( (int) $max_image_mp, (int) $mp_val ); ?>>
											<?php
											printf(
												/* translators: %d: megapixels */
												esc_html__( '%d MP', 'admiror-folder-gallery' ),
												(int) $mp_val
											);
											?>
										</option>
									<?php endforeach; ?>
								</select>
								<p class="description">
									<?php
									printf(
										/* translators: %d: default megapixels */
										esc_html__( 'Images larger than this resolution are skipped when generating small and medium variants to prevent PHP memory exhaustion (default: %d MP).', 'admiror-folder-gallery' ),
										(int) AFGP_Image_Sizes::DEFAULT_MAX_IMAGE_MP
									);
									?>
								</p>
							</td>
						</tr>
					</tbody>
				</table>

				<h2 class="title"><?php esc_html_e( 'Gallery Display', 'admiror-folder-gallery' ); ?></h2>
				<p class="description">
					<?php esc_html_e( 'Configure default frontend display options. Individual shortcodes can override these defaults.', 'admiror-folder-gallery' ); ?>
				</p>

				<table class="form-table" role="presentation">
					<tbody>
						<tr>
							<th scope="row"><?php esc_html_e( 'Breadcrumb Navigation', 'admiror-folder-gallery' ); ?></th>
							<td>
								<div style="display: inline-flex; align-items: center; flex-wrap: wrap; gap: 12px;">
									<label for="afgp-show-breadcrumb">
										<input
											type="checkbox"
											id="afgp-show-breadcrumb"
											name="show_breadcrumb"
											value="1"
											<?php checked( $show_breadcrumb ); ?>
										>
										<?php esc_html_e( 'Show breadcrumbs by default', 'admiror-folder-gallery' ); ?>
									</label>
									<span class="afgp-settings-shortcode-inline" style="display: inline-flex; align-items: center; gap: 6px;">
										<code>breadcrumb="<?php echo $show_breadcrumb ? 'true' : 'false'; ?>"</code>
										<button
											type="button"
											class="button button-secondary button-small afgp-copy-shortcode-btn"
											data-shortcode='breadcrumb="<?php echo $show_breadcrumb ? 'true' : 'false'; ?>"'
										>
											<?php esc_html_e( 'Copy', 'admiror-folder-gallery' ); ?>
										</button>
									</span>
								</div>
								<p class="description">
									<?php esc_html_e( 'Displays the path trail above galleries when not overridden in the shortcode.', 'admiror-folder-gallery' ); ?>
								</p>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Subfolders', 'admiror-folder-gallery' ); ?></th>
							<td>
								<div style="display: inline-flex; align-items: center; flex-wrap: wrap; gap: 12px;">
									<label for="afgp-show-subfolders">
										<input
											type="checkbox"
											id="afgp-show-subfolders"
											name="show_subfolders"
											value="1"
											<?php checked( $show_subfolders ); ?>
										>
										<?php esc_html_e( 'Show subfolders by default', 'admiror-folder-gallery' ); ?>
									</label>
									<span class="afgp-settings-shortcode-inline" style="display: inline-flex; align-items: center; gap: 6px;">
										<code>subfolders="<?php echo $show_subfolders ? 'true' : 'false'; ?>"</code>
										<button
											type="button"
											class="button button-secondary button-small afgp-copy-shortcode-btn"
											data-shortcode='subfolders="<?php echo $show_subfolders ? 'true' : 'false'; ?>"'
										>
											<?php esc_html_e( 'Copy', 'admiror-folder-gallery' ); ?>
										</button>
									</span>
								</div>
								<p class="description">
									<?php esc_html_e( 'Displays subfolder links inside galleries when not overridden in the shortcode.', 'admiror-folder-gallery' ); ?>
								</p>
							</td>
						</tr>
					</tbody>
				</table>

				<?php submit_button( __( 'Save Changes', 'admiror-folder-gallery' ) ); ?>
			</form>
		</div>
		<?php
	}
);