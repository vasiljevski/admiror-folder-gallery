<?php
/**
 * Plain Table theme template for Folder Gallery (reference custom theme example).
 *
 * Available variables in template scope:
 * - $gallery_data (array):
 *   - 'group_id'    (string): unique gallery group identifier
 *   - 'lightbox'    (string): active lightbox theme slug or empty string
 *   - 'breadcrumbs' (array[]): list of ['label' => string, 'url' => string, 'current' => bool]
 *   - 'folders'     (array[]): list of ['name' => string, 'title' => string, 'description' => string, 'url' => string]
 *   - 'images'      (array[]): list of [
 *       'name'        => string,
 *       'title'       => string,
 *       'description' => string,
 *       'url'         => string, // Full-size image URL
 *       'variants'    => array,  // Optional ['small' => ['exists' => bool, 'url' => string, ...], 'medium' => [...]]
 *     ]
 *
 * Variant usage pattern:
 * Prefer $image['variants']['small']['url'] when available, and always fall back to $image['url'].
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

call_user_func(
	static function () use ( $gallery_data ) {
	$breadcrumbs    = isset( $gallery_data['breadcrumbs'] ) && is_array( $gallery_data['breadcrumbs'] ) ? $gallery_data['breadcrumbs'] : array();
	$folders        = isset( $gallery_data['folders'] ) && is_array( $gallery_data['folders'] ) ? $gallery_data['folders'] : array();
	$images         = isset( $gallery_data['images'] ) && is_array( $gallery_data['images'] ) ? $gallery_data['images'] : array();
	$lightbox_slug  = isset( $gallery_data['lightbox'] ) ? sanitize_key( (string) $gallery_data['lightbox'] ) : '';
	$group_id       = isset( $gallery_data['group_id'] ) ? sanitize_key( (string) $gallery_data['group_id'] ) : '';
	$has_lightbox   = '' !== $lightbox_slug && class_exists( 'AFGP_Lightbox_Theme_Manager' );
	?>
	<div
		class="afgp-gallery afgp-theme-simple"
		<?php if ( '' !== $group_id ) : ?>data-afgp-gallery-id="<?php echo esc_attr( $group_id ); ?>"<?php endif; ?>
		<?php if ( '' !== $lightbox_slug ) : ?>data-afgp-lightbox="<?php echo esc_attr( $lightbox_slug ); ?>"<?php endif; ?>
	>
		<?php if ( ! empty( $breadcrumbs ) ) : ?>
			<nav class="afgp-theme-simple__breadcrumbs" aria-label="<?php esc_attr_e( 'Gallery navigation', 'admiror-folder-gallery' ); ?>">
				<ol class="afgp-theme-simple__breadcrumb-list">
					<?php foreach ( $breadcrumbs as $crumb ) : ?>
						<li class="afgp-theme-simple__breadcrumb-item">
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

		<?php if ( empty( $folders ) && empty( $images ) ) : ?>
			<p class="afgp-theme-simple__empty"><?php esc_html_e( 'This gallery folder is empty.', 'admiror-folder-gallery' ); ?></p>
		<?php else : ?>
			<table class="afgp-theme-simple__table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Thumbnail', 'admiror-folder-gallery' ); ?></th>
						<th><?php esc_html_e( 'Name', 'admiror-folder-gallery' ); ?></th>
						<th><?php esc_html_e( 'Title', 'admiror-folder-gallery' ); ?></th>
						<th><?php esc_html_e( 'Description', 'admiror-folder-gallery' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $folders as $folder ) : ?>
						<tr>
							<td>
								<span class="afgp-theme-simple__folder-badge"><?php esc_html_e( 'Folder', 'admiror-folder-gallery' ); ?></span>
							</td>
							<td>
								<a href="<?php echo esc_url( $folder['url'] ); ?>">
									<?php echo esc_html( $folder['name'] ); ?>
								</a>
							</td>
							<td><?php echo esc_html( $folder['title'] ); ?></td>
							<td><?php echo wp_kses_post( $folder['description'] ); ?></td>
						</tr>
					<?php endforeach; ?>

					<?php foreach ( $images as $image ) : ?>
						<?php
						$full_url  = isset( $image['url'] ) ? $image['url'] : '';
						$small_url = $full_url;

						if (
							isset( $image['variants']['small'] ) &&
							is_array( $image['variants']['small'] ) &&
							! empty( $image['variants']['small']['url'] ) &&
							( ! isset( $image['variants']['small']['exists'] ) || ! empty( $image['variants']['small']['exists'] ) )
						) {
							$small_url = $image['variants']['small']['url'];
						}

						$alt_text     = '' !== $image['title'] ? $image['title'] : $image['name'];
						$raw_lb_attrs = $has_lightbox
							? AFGP_Lightbox_Theme_Manager::get_link_attributes( $image, $gallery_data )
							: '';

						$parsed_lb_attrs = array();
						if ( is_array( $raw_lb_attrs ) ) {
							$parsed_lb_attrs = $raw_lb_attrs;
						} elseif ( is_string( $raw_lb_attrs ) && '' !== trim( $raw_lb_attrs ) ) {
							if ( preg_match_all( '/([a-zA-Z0-9_-]+)\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/', $raw_lb_attrs, $matches, PREG_SET_ORDER ) ) {
								foreach ( $matches as $match ) {
									$attr_key = sanitize_key( $match[1] );
									if ( '' !== $attr_key ) {
										$parsed_lb_attrs[ $attr_key ] = isset( $match[2] ) && '' !== $match[2] ? $match[2] : ( isset( $match[3] ) ? $match[3] : '' );
									}
								}
							}
						}
						?>
						<tr>
							<td>
								<a
									href="<?php echo esc_url( $full_url ); ?>"
									target="_blank"
									rel="noopener noreferrer"
									<?php
									foreach ( $parsed_lb_attrs as $attr_name => $attr_val ) :
										printf( ' %s="%s"', esc_attr( (string) $attr_name ), esc_attr( (string) $attr_val ) );
									endforeach;
									?>
								>
									<img<?php AFGP_Image_Sizes::responsive_attributes( $image, '96px' ); ?>
										class="afgp-theme-simple__thumb"
										src="<?php echo esc_url( $small_url ); ?>"
										alt="<?php echo esc_attr( $alt_text ); ?>"
										loading="lazy"
									/>
								</a>
							</td>
							<td>
								<a
									href="<?php echo esc_url( $full_url ); ?>"
									target="_blank"
									rel="noopener noreferrer"
									<?php
									foreach ( $parsed_lb_attrs as $attr_name => $attr_val ) :
										printf( ' %s="%s"', esc_attr( (string) $attr_name ), esc_attr( (string) $attr_val ) );
									endforeach;
									?>
								>
									<?php echo esc_html( $image['name'] ); ?>
								</a>
							</td>
							<td><?php echo esc_html( $image['title'] ); ?></td>
							<td><?php echo wp_kses_post( $image['description'] ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</div>
		<?php
	}
);
