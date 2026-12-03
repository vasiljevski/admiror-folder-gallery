<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

call_user_func(
	static function () use ( $storage_status, $scan_result ) {
		$fg_date_format  = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );
		$fg_max_image_mp = FG_Image_Sizes::get_max_image_mp();
		?>
	<div class="wrap fg-wrap">
		<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

		<p class="description fg-upload-limit">
			<?php
			printf(
				/* translators: 1: maximum upload file size, e.g. 64 MB, 2: large image megapixel limit, e.g. 12 */
				esc_html__( 'Maximum upload file size: %1$s | Large image resize limit: %2$d MP', 'admiror-folder-gallery' ),
				esc_html( size_format( wp_max_upload_size() ) ),
				(int) $fg_max_image_mp
			);
			?>
		</p>

		<?php if ( is_wp_error( $storage_status ) ) : ?>
			<div class="notice notice-error">
				<p><?php echo esc_html( $storage_status->get_error_message() ); ?></p>
			</div>
		<?php elseif ( is_wp_error( $scan_result ) ) : ?>
			<div class="notice notice-error">
				<p><?php echo esc_html( $scan_result->get_error_message() ); ?></p>
			</div>
		<?php else : ?>
			<?php
			$fg_folders = $scan_result['folders'];
			$fg_images  = $scan_result['images'];
			?>

			<input
				type="file"
				id="fg-image-input"
				accept="image/jpeg,image/png,image/webp,image/gif"
				multiple
				hidden
			>
			<input
				type="file"
				id="fg-zip-input"
				accept=".zip,application/zip"
				hidden
			>

			<div class="fg-explorer" id="fg-explorer">

				<!-- Navigation Bar (Back + Breadcrumbs) -->
				<div class="fg-nav-bar">
					<button type="button" class="button fg-nav-back" id="fg-nav-back" title="<?php esc_attr_e( 'Back', 'admiror-folder-gallery' ); ?>" disabled>
						<span class="dashicons dashicons-arrow-left-alt" aria-hidden="true"></span>
					</button>

					<nav class="fg-breadcrumbs" aria-label="<?php esc_attr_e( 'Current folder path', 'admiror-folder-gallery' ); ?>">
						<span class="dashicons dashicons-admin-home fg-breadcrumb-root-icon" aria-hidden="true"></span>
						<ol class="fg-breadcrumb-list" id="fg-breadcrumb-list">
							<li class="fg-breadcrumb-item is-current">
								<a href="#" data-path=""><?php esc_html_e( 'galleries', 'admiror-folder-gallery' ); ?></a>
							</li>
						</ol>
					</nav>
					<div class="fg-nav-shortcode">
						<code id="fg-nav-shortcode-text" class="fg-shortcode-code">[folder_gallery]</code>
						<button type="button" id="fg-nav-copy-shortcode" class="button button-small fg-copy-shortcode-btn">
							<?php esc_html_e( 'Copy', 'admiror-folder-gallery' ); ?>
						</button>
					</div>
				</div>

				<!-- Top Toolbar -->
				<div class="fg-toolbar" role="toolbar" aria-label="<?php esc_attr_e( 'Gallery actions', 'admiror-folder-gallery' ); ?>">
					<button type="button" class="button fg-toolbar-btn" data-action="upload-image">
						<span class="dashicons dashicons-format-image" aria-hidden="true"></span>
						<span><?php esc_html_e( 'Upload Images', 'admiror-folder-gallery' ); ?></span>
					</button>

					<button type="button" class="button fg-toolbar-btn" data-action="upload-zip">
						<span class="dashicons dashicons-media-archive" aria-hidden="true"></span>
						<span><?php esc_html_e( 'Upload ZIP', 'admiror-folder-gallery' ); ?></span>
					</button>

					<button type="button" class="button fg-toolbar-btn" data-action="download-zip" title="<?php esc_attr_e( 'Download current folder as ZIP', 'admiror-folder-gallery' ); ?>">
						<span class="dashicons dashicons-download" aria-hidden="true"></span>
						<span><?php esc_html_e( 'Download ZIP', 'admiror-folder-gallery' ); ?></span>
					</button>

					<span class="fg-toolbar-separator" aria-hidden="true"></span>

					<button type="button" class="button fg-toolbar-btn" data-action="new-folder">
						<span class="dashicons dashicons-portfolio" aria-hidden="true"></span>
						<span><?php esc_html_e( 'New Folder', 'admiror-folder-gallery' ); ?></span>
					</button>

					<span class="fg-toolbar-separator" aria-hidden="true"></span>

					<button type="button" class="button fg-toolbar-btn" data-action="copy" title="<?php esc_attr_e( 'Copy (Ctrl+C)', 'admiror-folder-gallery' ); ?>" disabled>
						<span class="dashicons dashicons-admin-page" aria-hidden="true"></span>
						<span><?php esc_html_e( 'Copy', 'admiror-folder-gallery' ); ?></span>
					</button>

					<button type="button" class="button fg-toolbar-btn" data-action="paste" title="<?php esc_attr_e( 'Paste (Ctrl+V)', 'admiror-folder-gallery' ); ?>" disabled>
						<span class="dashicons dashicons-clipboard" aria-hidden="true"></span>
						<span><?php esc_html_e( 'Paste', 'admiror-folder-gallery' ); ?></span>
					</button>

					<button type="button" class="button fg-toolbar-btn" data-action="rename" title="<?php esc_attr_e( 'Rename (F2)', 'admiror-folder-gallery' ); ?>" disabled>
						<span class="dashicons dashicons-edit" aria-hidden="true"></span>
						<span><?php esc_html_e( 'Rename', 'admiror-folder-gallery' ); ?></span>
					</button>

					<span class="fg-toolbar-separator" aria-hidden="true"></span>

					<button type="button" class="button fg-toolbar-btn" data-action="regenerate-sizes" title="<?php esc_attr_e( 'Regenerate small and medium images in current folder', 'admiror-folder-gallery' ); ?>">
						<span class="dashicons dashicons-image-rotate" aria-hidden="true"></span>
						<span><?php esc_html_e( 'Generate Sizes', 'admiror-folder-gallery' ); ?></span>
					</button>

					<span class="fg-toolbar-separator" aria-hidden="true"></span>

					<button type="button" class="button fg-toolbar-btn fg-btn-danger" data-action="delete" disabled>
						<span class="dashicons dashicons-trash" aria-hidden="true"></span>
						<span><?php esc_html_e( 'Delete', 'admiror-folder-gallery' ); ?></span>
					</button>

					<span class="fg-toolbar-separator" aria-hidden="true"></span>

					<div class="fg-toolbar-sort fg-dropdown">
						<button type="button" class="button fg-toolbar-btn fg-dropdown-toggle" id="fg-sort-btn" aria-expanded="false">
							<span id="fg-sort-icon" class="dashicons dashicons-randomize" aria-hidden="true"></span>
							<span id="fg-sort-label"><?php esc_html_e( 'Custom', 'admiror-folder-gallery' ); ?></span>
							<span class="dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span>
						</button>
						<ul class="fg-dropdown-menu" id="fg-sort-menu" role="menu" hidden>
							<li><button type="button" class="fg-dropdown-item" data-value="custom"><?php esc_html_e( 'Custom', 'admiror-folder-gallery' ); ?></button></li>
							<li><button type="button" class="fg-dropdown-item" data-value="name_asc"><?php esc_html_e( 'Name (A–Z)', 'admiror-folder-gallery' ); ?></button></li>
							<li><button type="button" class="fg-dropdown-item" data-value="name_desc"><?php esc_html_e( 'Name (Z–A)', 'admiror-folder-gallery' ); ?></button></li>
							<li><button type="button" class="fg-dropdown-item" data-value="date_desc"><?php esc_html_e( 'Date (Newest first)', 'admiror-folder-gallery' ); ?></button></li>
							<li><button type="button" class="fg-dropdown-item" data-value="date_asc"><?php esc_html_e( 'Date (Oldest first)', 'admiror-folder-gallery' ); ?></button></li>
						</ul>
					</div>

				</div>

				<!-- Workspace: Left Listing Pane, Right Details Pane -->
				<div class="fg-workspace" id="fg-workspace">
					<div class="fg-pane fg-pane-list" id="fg-pane-list">
						<?php if ( empty( $fg_folders ) && empty( $fg_images ) ) : ?>
							<div class="fg-pane-placeholder">
								<?php esc_html_e( 'This folder is empty.', 'admiror-folder-gallery' ); ?>
							</div>
						<?php else : ?>
							<table class="fg-list-table">
								<thead>
									<tr>
										<th class="fg-col-name"><?php esc_html_e( 'Name', 'admiror-folder-gallery' ); ?></th>
										<th class="fg-col-date"><?php esc_html_e( 'Date', 'admiror-folder-gallery' ); ?></th>
										<th class="fg-col-type"><?php esc_html_e( 'Type', 'admiror-folder-gallery' ); ?></th>
										<th class="fg-col-size"><?php esc_html_e( 'Size', 'admiror-folder-gallery' ); ?></th>
										<th class="fg-col-variant" title="<?php esc_attr_e( 'Small image variant', 'admiror-folder-gallery' ); ?>"><?php esc_html_e( 'S', 'admiror-folder-gallery' ); ?></th>
										<th class="fg-col-variant" title="<?php esc_attr_e( 'Medium image variant', 'admiror-folder-gallery' ); ?>"><?php esc_html_e( 'M', 'admiror-folder-gallery' ); ?></th>
									</tr>
								</thead>
								<tbody>
									<?php foreach ( $fg_folders as $fg_folder ) : ?>
										<tr
											class="fg-row fg-row-folder"
											data-kind="folder"
											data-path="<?php echo esc_attr( $fg_folder['path'] ); ?>"
											data-title="<?php echo esc_attr( isset( $fg_folder['title'] ) ? $fg_folder['title'] : '' ); ?>"
											data-description="<?php echo esc_attr( isset( $fg_folder['description'] ) ? $fg_folder['description'] : '' ); ?>"
										>
											<td class="fg-col-name">
												<span class="fg-item-name-cell">
													<span class="fg-folder-icon" aria-hidden="true">
														<span class="dashicons dashicons-portfolio"></span>
													</span>
													<span class="fg-item-label"><?php echo esc_html( $fg_folder['name'] ); ?></span>
												</span>
											</td>
											<td class="fg-col-date">
												<?php echo esc_html( $fg_folder['mtime'] ? wp_date( $fg_date_format, $fg_folder['mtime'] ) : '—' ); ?>
											</td>
											<td class="fg-col-type">
												<?php echo esc_html( $fg_folder['type'] ); ?>
											</td>
											<td class="fg-col-size">
												<?php
												printf(
													/* translators: %d: number of images in folder */
													esc_html( _n( '%d image', '%d images', $fg_folder['image_count'], 'admiror-folder-gallery' ) ),
													(int) $fg_folder['image_count']
												);
												?>
											</td>
											<td class="fg-col-variant">—</td>
											<td class="fg-col-variant">—</td>
										</tr>
									<?php endforeach; ?>

									<?php
									foreach ( $fg_images as $fg_image ) :
										$fg_small_v   = isset( $fg_image['variants']['small'] ) ? $fg_image['variants']['small'] : array( 'exists' => false );
										$fg_medium_v  = isset( $fg_image['variants']['medium'] ) ? $fg_image['variants']['medium'] : array( 'exists' => false );
										$fg_img_w     = isset( $fg_image['width'] ) ? (int) $fg_image['width'] : 0;
										$fg_img_h     = isset( $fg_image['height'] ) ? (int) $fg_image['height'] : 0;
										$fg_img_mp    = isset( $fg_image['megapixels'] ) ? (float) $fg_image['megapixels'] : 0.0;
										$fg_too_large = ! empty( $fg_image['too_large'] );
										$fg_thumb_src = ( ! empty( $fg_small_v['exists'] ) && ! empty( $fg_small_v['url'] ) ) ? $fg_small_v['url'] : $fg_image['url'];
										?>
										<tr
											class="fg-row fg-row-image<?php echo $fg_too_large ? ' is-too-large' : ''; ?>"
											draggable="true"
											data-kind="image"
											data-name="<?php echo esc_attr( $fg_image['name'] ); ?>"
											data-path="<?php echo esc_attr( $fg_image['path'] ); ?>"
											data-title="<?php echo esc_attr( isset( $fg_image['title'] ) ? $fg_image['title'] : '' ); ?>"
											data-description="<?php echo esc_attr( isset( $fg_image['description'] ) ? $fg_image['description'] : '' ); ?>"
											data-width="<?php echo esc_attr( $fg_img_w ); ?>"
											data-height="<?php echo esc_attr( $fg_img_h ); ?>"
											data-megapixels="<?php echo esc_attr( $fg_img_mp ); ?>"
											data-too-large="<?php echo $fg_too_large ? '1' : '0'; ?>"
										>
											<td class="fg-col-name">
												<span class="fg-item-name-cell">
													<img
														class="fg-thumb"
														src="<?php echo esc_url( $fg_thumb_src ); ?>"
														alt="<?php echo esc_attr( $fg_image['name'] ); ?>"
														loading="lazy"
													>
													<?php if ( $fg_too_large ) : ?>
														<span class="fg-warning-badge" title="<?php esc_attr_e( 'Image too large', 'admiror-folder-gallery' ); ?>" aria-label="<?php esc_attr_e( 'Image too large', 'admiror-folder-gallery' ); ?>">
															<span class="dashicons dashicons-warning" aria-hidden="true"></span>
														</span>
													<?php endif; ?>
													<span class="fg-item-label"><?php echo esc_html( $fg_image['name'] ); ?></span>
												</span>
											</td>
											<td class="fg-col-date">
												<?php echo esc_html( $fg_image['mtime'] ? wp_date( $fg_date_format, $fg_image['mtime'] ) : '—' ); ?>
											</td>
											<td class="fg-col-type">
												<?php echo esc_html( $fg_image['type'] ); ?>
											</td>
											<td class="fg-col-size">
												<?php echo esc_html( size_format( $fg_image['filesize'], 1 ) ); ?>
											</td>
											<td class="fg-col-variant">
												<?php if ( ! empty( $fg_small_v['exists'] ) && ! empty( $fg_small_v['url'] ) ) : ?>
													<img
														class="fg-variant-thumb"
														src="<?php echo esc_url( $fg_small_v['url'] ); ?>"
														alt="<?php esc_attr_e( 'Small', 'admiror-folder-gallery' ); ?>"
														title="<?php echo esc_attr( $fg_small_v['width'] . '×' . $fg_small_v['height'] ); ?>"
														loading="lazy"
													>
												<?php else : ?>
													<span class="fg-variant-missing">—</span>
												<?php endif; ?>
											</td>
											<td class="fg-col-variant">
												<?php if ( ! empty( $fg_medium_v['exists'] ) && ! empty( $fg_medium_v['url'] ) ) : ?>
													<img
														class="fg-variant-thumb"
														src="<?php echo esc_url( $fg_medium_v['url'] ); ?>"
														alt="<?php esc_attr_e( 'Medium', 'admiror-folder-gallery' ); ?>"
														title="<?php echo esc_attr( $fg_medium_v['width'] . '×' . $fg_medium_v['height'] ); ?>"
														loading="lazy"
													>
												<?php else : ?>
													<span class="fg-variant-missing">—</span>
												<?php endif; ?>
											</td>
										</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						<?php endif; ?>
					</div>

					<div
						class="fg-resizer"
						id="fg-resizer"
						role="separator"
						aria-orientation="vertical"
						aria-label="<?php esc_attr_e( 'Resize panels', 'admiror-folder-gallery' ); ?>"
						tabindex="0"
					></div>

					<div class="fg-pane fg-pane-details" id="fg-pane-details">
						<div class="fg-pane-placeholder" id="fg-details-placeholder">
							<?php esc_html_e( 'Select a folder or image to view and edit its details.', 'admiror-folder-gallery' ); ?>
						</div>

						<form class="fg-details-form" id="fg-details-form" hidden>
							<div class="fg-details-header">
								<button type="submit" class="button button-primary" id="fg-details-update-btn" disabled>
									<?php esc_html_e( 'Update', 'admiror-folder-gallery' ); ?>
								</button>
								<span class="fg-details-status" id="fg-details-status" aria-live="polite"></span>
							</div>

							<div class="fg-details-preview" id="fg-details-preview">
								<div class="fg-details-folder-icon" id="fg-details-folder-icon" hidden>
									<span class="dashicons dashicons-portfolio" aria-hidden="true"></span>
								</div>
								<img id="fg-details-image" src="" alt="" hidden>
							</div>

							<div class="fg-details-field">
								<span class="fg-details-meta-label"><?php esc_html_e( 'File / Folder Name', 'admiror-folder-gallery' ); ?></span>
								<div class="fg-details-filename" id="fg-details-filename"></div>
							</div>

							<div class="fg-details-field" id="fg-details-dimensions-wrap" hidden>
								<span class="fg-details-meta-label"><?php esc_html_e( 'Dimensions', 'admiror-folder-gallery' ); ?></span>
								<div class="fg-details-dimensions-row">
									<span class="fg-details-dimensions" id="fg-details-dimensions"></span>
									<span class="fg-details-too-large-badge" id="fg-details-too-large-badge" hidden>
										<span class="dashicons dashicons-warning" aria-hidden="true"></span>
										<span><?php esc_html_e( 'Image too large', 'admiror-folder-gallery' ); ?></span>
									</span>
								</div>
							</div>

							<div id="fg-details-shortcode-wrap" class="fg-details-field fg-details-shortcode-wrap" hidden>
								<label for="fg-details-shortcode-input"><?php esc_html_e( 'Shortcode', 'admiror-folder-gallery' ); ?></label>
								<div class="fg-details-shortcode-row">
									<input type="text" id="fg-details-shortcode-input" class="regular-text code" readonly value="" />
									<button type="button" id="fg-details-copy-shortcode" class="button button-secondary fg-copy-shortcode-btn">
										<?php esc_html_e( 'Copy', 'admiror-folder-gallery' ); ?>
									</button>
								</div>
							</div>

							<div class="fg-details-field">
								<label for="fg-details-title"><?php esc_html_e( 'Title', 'admiror-folder-gallery' ); ?></label>
								<input type="text" id="fg-details-title" class="regular-text" value="">
							</div>

							<div class="fg-details-field">
								<label for="fg-details-description"><?php esc_html_e( 'Description', 'admiror-folder-gallery' ); ?></label>
								<div class="wp-editor-wrap html-active" id="fg-details-editor-wrap">
									<textarea id="fg-details-description" class="wp-editor-area" rows="8"></textarea>
								</div>
							</div>
						</form>
					</div>
				</div>

			</div>
		<?php endif; ?>
	</div>
		<?php
	}
);
