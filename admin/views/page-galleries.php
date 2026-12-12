<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

call_user_func(
	static function () use ( $storage_status, $scan_result ) {
		$afgp_date_format  = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );
		$afgp_max_image_mp = AFGP_Image_Sizes::get_max_image_mp();
		?>
	<div class="wrap afgp-wrap">
		<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

		<p class="description afgp-upload-limit">
			<?php
			printf(
				/* translators: 1: maximum upload file size, e.g. 64 MB, 2: large image megapixel limit, e.g. 12 */
				esc_html__( 'Maximum upload file size: %1$s | Large image resize limit: %2$d MP', 'admiror-folder-gallery' ),
				esc_html( size_format( wp_max_upload_size() ) ),
				(int) $afgp_max_image_mp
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
			$afgp_folders = $scan_result['folders'];
			$afgp_images  = $scan_result['images'];
			?>

			<input
				type="file"
				id="afgp-image-input"
				accept="<?php echo esc_attr( implode( ',', AFGP_Image_Formats::MIMES ) ); ?>"
				multiple
				hidden
			>
			<input
				type="file"
				id="afgp-zip-input"
				accept=".zip,application/zip"
				hidden
			>

			<div class="afgp-explorer" id="afgp-explorer">

				<!-- Navigation Bar (Back + Breadcrumbs) -->
				<div class="afgp-nav-bar">
					<button type="button" class="button afgp-nav-back" id="afgp-nav-back" title="<?php esc_attr_e( 'Back', 'admiror-folder-gallery' ); ?>" disabled>
						<span class="dashicons dashicons-arrow-left-alt" aria-hidden="true"></span>
					</button>

					<nav class="afgp-breadcrumbs" aria-label="<?php esc_attr_e( 'Current folder path', 'admiror-folder-gallery' ); ?>">
						<span class="dashicons dashicons-admin-home afgp-breadcrumb-root-icon" aria-hidden="true"></span>
						<ol class="afgp-breadcrumb-list" id="afgp-breadcrumb-list">
							<li class="afgp-breadcrumb-item is-current">
								<a href="#" data-path=""><?php esc_html_e( 'galleries', 'admiror-folder-gallery' ); ?></a>
							</li>
						</ol>
					</nav>
					<div class="afgp-nav-shortcode">
						<code id="afgp-nav-shortcode-text" class="afgp-shortcode-code">[admiror_gallery]</code>
						<button type="button" id="afgp-nav-copy-shortcode" class="button button-small afgp-copy-shortcode-btn">
							<?php esc_html_e( 'Copy', 'admiror-folder-gallery' ); ?>
						</button>
					</div>
				</div>

				<!-- Top Toolbar -->
				<div class="afgp-toolbar" role="toolbar" aria-label="<?php esc_attr_e( 'Gallery actions', 'admiror-folder-gallery' ); ?>">
					<button type="button" class="button afgp-toolbar-btn" data-action="upload-image">
						<span class="dashicons dashicons-format-image" aria-hidden="true"></span>
						<span><?php esc_html_e( 'Upload Images', 'admiror-folder-gallery' ); ?></span>
					</button>

					<button type="button" class="button afgp-toolbar-btn" data-action="upload-zip">
						<span class="dashicons dashicons-media-archive" aria-hidden="true"></span>
						<span><?php esc_html_e( 'Upload ZIP', 'admiror-folder-gallery' ); ?></span>
					</button>

					<button type="button" class="button afgp-toolbar-btn" data-action="download-zip" title="<?php esc_attr_e( 'Download current folder as ZIP', 'admiror-folder-gallery' ); ?>">
						<span class="dashicons dashicons-download" aria-hidden="true"></span>
						<span><?php esc_html_e( 'Download ZIP', 'admiror-folder-gallery' ); ?></span>
					</button>

					<span class="afgp-toolbar-separator" aria-hidden="true"></span>

					<button type="button" class="button afgp-toolbar-btn" data-action="new-folder">
						<span class="dashicons dashicons-portfolio" aria-hidden="true"></span>
						<span><?php esc_html_e( 'New Folder', 'admiror-folder-gallery' ); ?></span>
					</button>

					<span class="afgp-toolbar-separator" aria-hidden="true"></span>

					<button type="button" class="button afgp-toolbar-btn" data-action="copy" title="<?php esc_attr_e( 'Copy (Ctrl+C)', 'admiror-folder-gallery' ); ?>" disabled>
						<span class="dashicons dashicons-admin-page" aria-hidden="true"></span>
						<span><?php esc_html_e( 'Copy', 'admiror-folder-gallery' ); ?></span>
					</button>

					<button type="button" class="button afgp-toolbar-btn" data-action="paste" title="<?php esc_attr_e( 'Paste (Ctrl+V)', 'admiror-folder-gallery' ); ?>" disabled>
						<span class="dashicons dashicons-clipboard" aria-hidden="true"></span>
						<span><?php esc_html_e( 'Paste', 'admiror-folder-gallery' ); ?></span>
					</button>

					<button type="button" class="button afgp-toolbar-btn" data-action="rename" title="<?php esc_attr_e( 'Rename (F2)', 'admiror-folder-gallery' ); ?>" disabled>
						<span class="dashicons dashicons-edit" aria-hidden="true"></span>
						<span><?php esc_html_e( 'Rename', 'admiror-folder-gallery' ); ?></span>
					</button>

					<span class="afgp-toolbar-separator" aria-hidden="true"></span>

					<button type="button" class="button afgp-toolbar-btn" data-action="regenerate-sizes" title="<?php esc_attr_e( 'Regenerate small and medium images in current folder', 'admiror-folder-gallery' ); ?>">
						<span class="dashicons dashicons-image-rotate" aria-hidden="true"></span>
						<span><?php esc_html_e( 'Generate Sizes', 'admiror-folder-gallery' ); ?></span>
					</button>

					<span class="afgp-toolbar-separator" aria-hidden="true"></span>

					<button type="button" class="button afgp-toolbar-btn afgp-btn-danger" data-action="delete" disabled>
						<span class="dashicons dashicons-trash" aria-hidden="true"></span>
						<span><?php esc_html_e( 'Delete', 'admiror-folder-gallery' ); ?></span>
					</button>

					<span class="afgp-toolbar-separator" aria-hidden="true"></span>

					<div class="afgp-toolbar-sort afgp-dropdown">
						<button type="button" class="button afgp-toolbar-btn afgp-dropdown-toggle" id="afgp-sort-btn" aria-expanded="false">
							<span id="afgp-sort-icon" class="dashicons dashicons-randomize" aria-hidden="true"></span>
							<span id="afgp-sort-label"><?php esc_html_e( 'Custom', 'admiror-folder-gallery' ); ?></span>
							<span class="dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span>
						</button>
						<ul class="afgp-dropdown-menu" id="afgp-sort-menu" role="menu" hidden>
							<li><button type="button" class="afgp-dropdown-item" data-value="custom"><?php esc_html_e( 'Custom', 'admiror-folder-gallery' ); ?></button></li>
							<li><button type="button" class="afgp-dropdown-item" data-value="name_asc"><?php esc_html_e( 'Name (A–Z)', 'admiror-folder-gallery' ); ?></button></li>
							<li><button type="button" class="afgp-dropdown-item" data-value="name_desc"><?php esc_html_e( 'Name (Z–A)', 'admiror-folder-gallery' ); ?></button></li>
							<li><button type="button" class="afgp-dropdown-item" data-value="date_desc"><?php esc_html_e( 'Date (Newest first)', 'admiror-folder-gallery' ); ?></button></li>
							<li><button type="button" class="afgp-dropdown-item" data-value="date_asc"><?php esc_html_e( 'Date (Oldest first)', 'admiror-folder-gallery' ); ?></button></li>
						</ul>
					</div>

				</div>

				<!-- Workspace: Left Listing Pane, Right Details Pane -->
				<div class="afgp-workspace" id="afgp-workspace">
					<div class="afgp-pane afgp-pane-list" id="afgp-pane-list">
						<?php if ( empty( $afgp_folders ) && empty( $afgp_images ) ) : ?>
							<div class="afgp-pane-placeholder">
								<?php esc_html_e( 'This folder is empty.', 'admiror-folder-gallery' ); ?>
							</div>
						<?php else : ?>
							<table class="afgp-list-table">
								<thead>
									<tr>
										<th class="afgp-col-name"><?php esc_html_e( 'Name', 'admiror-folder-gallery' ); ?></th>
										<th class="afgp-col-date"><?php esc_html_e( 'Date', 'admiror-folder-gallery' ); ?></th>
										<th class="afgp-col-type"><?php esc_html_e( 'Type', 'admiror-folder-gallery' ); ?></th>
										<th class="afgp-col-size"><?php esc_html_e( 'Size', 'admiror-folder-gallery' ); ?></th>
										<th class="afgp-col-variant" title="<?php esc_attr_e( 'Small image variant', 'admiror-folder-gallery' ); ?>"><?php esc_html_e( 'S', 'admiror-folder-gallery' ); ?></th>
										<th class="afgp-col-variant" title="<?php esc_attr_e( 'Medium image variant', 'admiror-folder-gallery' ); ?>"><?php esc_html_e( 'M', 'admiror-folder-gallery' ); ?></th>
									</tr>
								</thead>
								<tbody>
									<?php foreach ( $afgp_folders as $afgp_folder ) : ?>
										<tr
											class="afgp-row afgp-row-folder"
											data-kind="folder"
											data-path="<?php echo esc_attr( $afgp_folder['path'] ); ?>"
											data-title="<?php echo esc_attr( isset( $afgp_folder['title'] ) ? $afgp_folder['title'] : '' ); ?>"
											data-description="<?php echo esc_attr( isset( $afgp_folder['description'] ) ? $afgp_folder['description'] : '' ); ?>"
										>
											<td class="afgp-col-name">
												<span class="afgp-item-name-cell">
													<span class="afgp-folder-icon" aria-hidden="true">
														<span class="dashicons dashicons-portfolio"></span>
													</span>
													<span class="afgp-item-label"><?php echo esc_html( $afgp_folder['name'] ); ?></span>
												</span>
											</td>
											<td class="afgp-col-date">
												<?php echo esc_html( $afgp_folder['mtime'] ? wp_date( $afgp_date_format, $afgp_folder['mtime'] ) : '—' ); ?>
											</td>
											<td class="afgp-col-type">
												<?php echo esc_html( $afgp_folder['type'] ); ?>
											</td>
											<td class="afgp-col-size">
												<?php
												printf(
													/* translators: %d: number of images in folder */
													esc_html( _n( '%d image', '%d images', $afgp_folder['image_count'], 'admiror-folder-gallery' ) ),
													(int) $afgp_folder['image_count']
												);
												?>
											</td>
											<td class="afgp-col-variant">—</td>
											<td class="afgp-col-variant">—</td>
										</tr>
									<?php endforeach; ?>

									<?php
									foreach ( $afgp_images as $afgp_image ) :
										$afgp_small_v   = isset( $afgp_image['variants']['small'] ) ? $afgp_image['variants']['small'] : array( 'exists' => false );
										$afgp_medium_v  = isset( $afgp_image['variants']['medium'] ) ? $afgp_image['variants']['medium'] : array( 'exists' => false );
										$afgp_img_w     = isset( $afgp_image['width'] ) ? (int) $afgp_image['width'] : 0;
										$afgp_img_h     = isset( $afgp_image['height'] ) ? (int) $afgp_image['height'] : 0;
										$afgp_img_mp    = isset( $afgp_image['megapixels'] ) ? (float) $afgp_image['megapixels'] : 0.0;
										$afgp_too_large = ! empty( $afgp_image['too_large'] );
										$afgp_thumb_src = ( ! empty( $afgp_small_v['exists'] ) && ! empty( $afgp_small_v['url'] ) ) ? $afgp_small_v['url'] : $afgp_image['url'];
										?>
										<tr
											class="afgp-row afgp-row-image<?php echo $afgp_too_large ? ' is-too-large' : ''; ?>"
											draggable="true"
											data-kind="image"
											data-name="<?php echo esc_attr( $afgp_image['name'] ); ?>"
											data-path="<?php echo esc_attr( $afgp_image['path'] ); ?>"
											data-title="<?php echo esc_attr( isset( $afgp_image['title'] ) ? $afgp_image['title'] : '' ); ?>"
											data-description="<?php echo esc_attr( isset( $afgp_image['description'] ) ? $afgp_image['description'] : '' ); ?>"
											data-width="<?php echo esc_attr( $afgp_img_w ); ?>"
											data-height="<?php echo esc_attr( $afgp_img_h ); ?>"
											data-megapixels="<?php echo esc_attr( $afgp_img_mp ); ?>"
											data-too-large="<?php echo $afgp_too_large ? '1' : '0'; ?>"
										>
											<td class="afgp-col-name">
												<span class="afgp-item-name-cell">
													<img
														class="afgp-thumb"
														src="<?php echo esc_url( $afgp_thumb_src ); ?>"
														alt="<?php echo esc_attr( $afgp_image['name'] ); ?>"
														loading="lazy"
													>
													<?php if ( $afgp_too_large ) : ?>
														<span class="afgp-warning-badge" title="<?php esc_attr_e( 'Image too large', 'admiror-folder-gallery' ); ?>" aria-label="<?php esc_attr_e( 'Image too large', 'admiror-folder-gallery' ); ?>">
															<span class="dashicons dashicons-warning" aria-hidden="true"></span>
														</span>
													<?php endif; ?>
													<span class="afgp-item-label"><?php echo esc_html( $afgp_image['name'] ); ?></span>
												</span>
											</td>
											<td class="afgp-col-date">
												<?php echo esc_html( $afgp_image['mtime'] ? wp_date( $afgp_date_format, $afgp_image['mtime'] ) : '—' ); ?>
											</td>
											<td class="afgp-col-type">
												<?php echo esc_html( $afgp_image['type'] ); ?>
											</td>
											<td class="afgp-col-size">
												<?php echo esc_html( size_format( $afgp_image['filesize'], 1 ) ); ?>
											</td>
											<td class="afgp-col-variant">
												<?php if ( ! empty( $afgp_small_v['exists'] ) && ! empty( $afgp_small_v['url'] ) ) : ?>
													<img
														class="afgp-variant-thumb"
														src="<?php echo esc_url( $afgp_small_v['url'] ); ?>"
														alt="<?php esc_attr_e( 'Small', 'admiror-folder-gallery' ); ?>"
														title="<?php echo esc_attr( $afgp_small_v['width'] . '×' . $afgp_small_v['height'] ); ?>"
														loading="lazy"
													>
												<?php else : ?>
													<span class="afgp-variant-missing">—</span>
												<?php endif; ?>
											</td>
											<td class="afgp-col-variant">
												<?php if ( ! empty( $afgp_medium_v['exists'] ) && ! empty( $afgp_medium_v['url'] ) ) : ?>
													<img
														class="afgp-variant-thumb"
														src="<?php echo esc_url( $afgp_medium_v['url'] ); ?>"
														alt="<?php esc_attr_e( 'Medium', 'admiror-folder-gallery' ); ?>"
														title="<?php echo esc_attr( $afgp_medium_v['width'] . '×' . $afgp_medium_v['height'] ); ?>"
														loading="lazy"
													>
												<?php else : ?>
													<span class="afgp-variant-missing">—</span>
												<?php endif; ?>
											</td>
										</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						<?php endif; ?>
					</div>

					<div
						class="afgp-resizer"
						id="afgp-resizer"
						role="separator"
						aria-orientation="vertical"
						aria-label="<?php esc_attr_e( 'Resize panels', 'admiror-folder-gallery' ); ?>"
						tabindex="0"
					></div>

					<div class="afgp-pane afgp-pane-details" id="afgp-pane-details">
						<div class="afgp-pane-placeholder" id="afgp-details-placeholder">
							<?php esc_html_e( 'Select a folder or image to view and edit its details.', 'admiror-folder-gallery' ); ?>
						</div>

						<form class="afgp-details-form" id="afgp-details-form" hidden>
							<div class="afgp-details-header">
								<button type="submit" class="button button-primary" id="afgp-details-update-btn" disabled>
									<?php esc_html_e( 'Update', 'admiror-folder-gallery' ); ?>
								</button>
								<span class="afgp-details-status" id="afgp-details-status" aria-live="polite"></span>
							</div>

							<div class="afgp-details-preview" id="afgp-details-preview">
								<div class="afgp-details-folder-icon" id="afgp-details-folder-icon" hidden>
									<span class="dashicons dashicons-portfolio" aria-hidden="true"></span>
								</div>
								<img id="afgp-details-image" src="" alt="" hidden>
							</div>

							<div class="afgp-details-field">
								<span class="afgp-details-meta-label"><?php esc_html_e( 'File / Folder Name', 'admiror-folder-gallery' ); ?></span>
								<div class="afgp-details-filename" id="afgp-details-filename"></div>
							</div>

							<div class="afgp-details-field" id="afgp-details-dimensions-wrap" hidden>
								<span class="afgp-details-meta-label"><?php esc_html_e( 'Dimensions', 'admiror-folder-gallery' ); ?></span>
								<div class="afgp-details-dimensions-row">
									<span class="afgp-details-dimensions" id="afgp-details-dimensions"></span>
									<span class="afgp-details-too-large-badge" id="afgp-details-too-large-badge" hidden>
										<span class="dashicons dashicons-warning" aria-hidden="true"></span>
										<span><?php esc_html_e( 'Image too large', 'admiror-folder-gallery' ); ?></span>
									</span>
								</div>
							</div>

							<div id="afgp-details-shortcode-wrap" class="afgp-details-field afgp-details-shortcode-wrap" hidden>
								<label for="afgp-details-shortcode-input"><?php esc_html_e( 'Shortcode', 'admiror-folder-gallery' ); ?></label>
								<div class="afgp-details-shortcode-row">
									<input type="text" id="afgp-details-shortcode-input" class="regular-text code" readonly value="" />
									<button type="button" id="afgp-details-copy-shortcode" class="button button-secondary afgp-copy-shortcode-btn">
										<?php esc_html_e( 'Copy', 'admiror-folder-gallery' ); ?>
									</button>
								</div>
							</div>

							<div class="afgp-details-field">
								<label for="afgp-details-title"><?php esc_html_e( 'Title', 'admiror-folder-gallery' ); ?></label>
								<input type="text" id="afgp-details-title" class="regular-text" value="">
							</div>

							<div class="afgp-details-field">
								<label for="afgp-details-description"><?php esc_html_e( 'Description', 'admiror-folder-gallery' ); ?></label>
								<div class="wp-editor-wrap html-active" id="afgp-details-editor-wrap">
									<textarea id="afgp-details-description" class="wp-editor-area" rows="8"></textarea>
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
