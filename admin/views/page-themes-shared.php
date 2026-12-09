<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render master-detail theme manager page for gallery or lightbox themes.
 *
 * @param array $args Page configuration.
 */
function afgp_render_theme_manager_page( array $args ) {
	$themes        = isset( $args['themes'] ) && is_array( $args['themes'] ) ? $args['themes'] : array();
	$active_slug   = isset( $args['active_slug'] ) ? (string) $args['active_slug'] : '';
	$selected_slug = isset( $args['selected_slug'] ) ? (string) $args['selected_slug'] : '';
	$prefix        = isset( $args['prefix'] ) ? (string) $args['prefix'] : 'afgp-gt';
	$wrap_class    = isset( $args['wrap_class'] ) ? (string) $args['wrap_class'] : 'afgp-gallery-themes-wrap';
	$folder_prefix = isset( $args['folder_prefix'] ) ? (string) $args['folder_prefix'] : 'gallery-themes/';
	$shortcode_attr= isset( $args['shortcode_attr'] ) ? (string) $args['shortcode_attr'] : 'gallery';
	$save_action   = isset( $args['save_action'] ) ? (string) $args['save_action'] : 'afgp_save_gallery_theme_settings';
	$settings_cb   = isset( $args['settings_getter'] ) && is_callable( $args['settings_getter'] ) ? $args['settings_getter'] : null;
	$i18n          = isset( $args['i18n'] ) && is_array( $args['i18n'] ) ? $args['i18n'] : array();

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only status notice query parameter after redirect.
	$afgp_message = isset( $_GET['afgp_message'] ) ? sanitize_key( wp_unslash( $_GET['afgp_message'] ) ) : '';

	$themes_payload = array();
	foreach ( $themes as $slug => $theme ) {
		$screenshot_url = '';
		$theme_dir      = isset( $theme['dir'] ) ? (string) $theme['dir'] : '';
		$theme_url      = isset( $theme['url'] ) ? (string) $theme['url'] : '';

		if ( '' !== $theme_dir && '' !== $theme_url ) {
			foreach ( array( 'screenshot.png', 'screenshot.jpg', 'screenshot.webp' ) as $shot_file ) {
				if ( is_file( trailingslashit( $theme_dir ) . $shot_file ) ) {
					$screenshot_url = trailingslashit( $theme_url ) . $shot_file;
					break;
				}
			}
		}

		$schema = isset( $theme['settings_schema'] ) && is_array( $theme['settings_schema'] )
			? $theme['settings_schema']
			: array();

		$values = $settings_cb ? call_user_func( $settings_cb, $slug ) : array();
		if ( ! is_array( $values ) ) {
			$values = array();
		}

		$themes_payload[ $slug ] = array(
			'slug'           => isset( $theme['slug'] ) ? (string) $theme['slug'] : (string) $slug,
			'name'           => isset( $theme['name'] ) ? (string) $theme['name'] : (string) $slug,
			'description'    => isset( $theme['description'] ) ? (string) $theme['description'] : '',
			'version'        => isset( $theme['version'] ) ? (string) $theme['version'] : '1.0.0',
			'author'         => isset( $theme['author'] ) ? (string) $theme['author'] : '',
			'screenshotUrl'  => $screenshot_url,
			'hasSettings'    => ! empty( $theme['has_settings'] ),
			'settingsSchema' => $schema,
			'settingsValues' => $values,
		);
	}

	$selected_theme = ( '' !== $selected_slug && isset( $themes_payload[ $selected_slug ] ) )
		? $themes_payload[ $selected_slug ]
		: null;

	$messages = isset( $i18n['messages'] ) && is_array( $i18n['messages'] ) ? $i18n['messages'] : array();
	?>
	<div class="wrap afgp-wrap <?php echo esc_attr( $wrap_class ); ?>">
		<h1 class="wp-heading-inline">
			<?php echo esc_html( get_admin_page_title() ); ?>
			<span class="title-count theme-count" id="<?php echo esc_attr( $prefix ); ?>-count"><?php echo esc_html( (string) count( $themes ) ); ?></span>
		</h1>
		<hr class="wp-header-end">

		<?php if ( ! empty( $i18n['upload_help'] ) ) : ?>
			<p class="description afgp-upload-limit">
				<?php
				printf(
					esc_html( $i18n['upload_help'] ),
					esc_html( size_format( wp_max_upload_size() ) )
				);
				?>
			</p>
		<?php endif; ?>

		<?php if ( '' !== $afgp_message && isset( $messages[ $afgp_message ] ) ) : ?>
			<?php $notice_info = $messages[ $afgp_message ]; ?>
			<div class="notice notice-<?php echo esc_attr( $notice_info['type'] ); ?> is-dismissible">
				<p><?php echo esc_html( $notice_info['text'] ); ?></p>
			</div>
		<?php endif; ?>

		<input
			type="file"
			id="<?php echo esc_attr( $prefix ); ?>-zip-input"
			accept=".zip,application/zip"
			hidden
		>

		<div class="afgp-explorer <?php echo esc_attr( $prefix ); ?>-explorer" id="<?php echo esc_attr( $prefix ); ?>-explorer">
			<div class="afgp-toolbar" role="toolbar" aria-label="<?php echo esc_attr( $i18n['toolbar_label'] ?? __( 'Theme actions', 'admiror-folder-gallery' ) ); ?>">
				<button type="button" class="button afgp-toolbar-btn" data-action="add-theme">
					<span class="dashicons dashicons-upload" aria-hidden="true"></span>
					<span><?php esc_html_e( 'Add Theme', 'admiror-folder-gallery' ); ?></span>
				</button>

				<span class="afgp-toolbar-separator" aria-hidden="true"></span>

				<button
					type="button"
					class="button afgp-toolbar-btn afgp-btn-danger"
					data-action="delete-theme"
					title="<?php echo esc_attr( $i18n['delete_title'] ?? __( 'Delete selected theme (Delete)', 'admiror-folder-gallery' ) ); ?>"
					<?php disabled( null === $selected_theme || $selected_theme['slug'] === $active_slug ); ?>
				>
					<span class="dashicons dashicons-trash" aria-hidden="true"></span>
					<span><?php esc_html_e( 'Delete', 'admiror-folder-gallery' ); ?></span>
				</button>
			</div>

			<div class="afgp-workspace <?php echo esc_attr( $prefix ); ?>-workspace" id="<?php echo esc_attr( $prefix ); ?>-workspace" data-afgp-workspace="<?php echo esc_attr( $shortcode_attr ); ?>">
				<div class="afgp-pane afgp-pane-list <?php echo esc_attr( $prefix ); ?>-pane-list" id="<?php echo esc_attr( $prefix ); ?>-pane-list">
					<?php if ( empty( $themes_payload ) ) : ?>
						<div class="afgp-pane-placeholder">
							<?php echo esc_html( $i18n['empty_list'] ?? __( 'No themes found.', 'admiror-folder-gallery' ) ); ?>
						</div>
					<?php else : ?>
						<table class="afgp-list-table <?php echo esc_attr( $prefix ); ?>-table">
							<thead>
								<tr>
									<th class="<?php echo esc_attr( $prefix ); ?>-col-active" title="<?php echo esc_attr( $i18n['active_col_title'] ?? __( 'Active theme', 'admiror-folder-gallery' ) ); ?>">
										<?php esc_html_e( 'Active', 'admiror-folder-gallery' ); ?>
									</th>
									<th class="<?php echo esc_attr( $prefix ); ?>-col-name"><?php esc_html_e( 'Theme', 'admiror-folder-gallery' ); ?></th>
									<th class="<?php echo esc_attr( $prefix ); ?>-col-version"><?php esc_html_e( 'Version', 'admiror-folder-gallery' ); ?></th>
								</tr>
							</thead>
							<tbody id="<?php echo esc_attr( $prefix ); ?>-list-body">
								<?php
								foreach ( $themes_payload as $slug => $item ) :
									$is_active   = ( $slug === $active_slug );
									$is_selected = ( $slug === $selected_slug );
									?>
									<tr
										class="afgp-row <?php echo esc_attr( $prefix ); ?>-row <?php echo $is_selected ? 'is-selected' : ''; ?> <?php echo $is_active ? 'is-active-theme' : ''; ?>"
										data-slug="<?php echo esc_attr( $slug ); ?>"
										tabindex="0"
									>
										<td class="<?php echo esc_attr( $prefix ); ?>-col-active">
											<input
												type="radio"
												name="<?php echo esc_attr( str_replace( '-', '_', $prefix ) ); ?>_active_radio"
												class="<?php echo esc_attr( $prefix ); ?>-active-radio"
												value="<?php echo esc_attr( $slug ); ?>"
												aria-label="<?php echo esc_attr( sprintf( /* translators: %s: theme name */ __( 'Activate %s', 'admiror-folder-gallery' ), $item['name'] ) ); ?>"
												<?php checked( $is_active ); ?>
											>
										</td>
										<td class="<?php echo esc_attr( $prefix ); ?>-col-name">
											<div class="<?php echo esc_attr( $prefix ); ?>-name-wrap">
												<span class="afgp-item-label"><?php echo esc_html( $item['name'] ); ?></span>
												<code class="<?php echo esc_attr( $prefix ); ?>-slug-badge"><?php echo esc_html( $slug ); ?></code>
											</div>
										</td>
										<td class="<?php echo esc_attr( $prefix ); ?>-col-version">
											<?php echo esc_html( 'v' . $item['version'] ); ?>
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					<?php endif; ?>
				</div>

				<div
					class="afgp-resizer"
					id="<?php echo esc_attr( $prefix ); ?>-resizer"
					role="separator"
					aria-orientation="vertical"
					aria-label="<?php esc_attr_e( 'Resize panels', 'admiror-folder-gallery' ); ?>"
					tabindex="0"
				></div>

				<div class="afgp-pane afgp-pane-details <?php echo esc_attr( $prefix ); ?>-pane-details" id="<?php echo esc_attr( $prefix ); ?>-pane-details">
					<div class="afgp-pane-placeholder" id="<?php echo esc_attr( $prefix ); ?>-details-placeholder" <?php echo null !== $selected_theme ? 'hidden' : ''; ?>>
						<?php echo esc_html( $i18n['select_placeholder'] ?? __( 'Select a theme to view its details and settings.', 'admiror-folder-gallery' ) ); ?>
					</div>

					<form
						class="afgp-details-form <?php echo esc_attr( $prefix ); ?>-details-form"
						id="<?php echo esc_attr( $prefix ); ?>-details-form"
						method="post"
						action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"
						data-afgp-detail-form="<?php echo esc_attr( $shortcode_attr ); ?>"
						<?php echo null === $selected_theme ? 'hidden' : ''; ?>
					>
						<input type="hidden" name="action" value="<?php echo esc_attr( $save_action ); ?>">
						<input type="hidden" name="theme" id="<?php echo esc_attr( $prefix ); ?>-form-slug" value="<?php echo esc_attr( $selected_theme ? $selected_theme['slug'] : '' ); ?>">
						<?php wp_nonce_field( $save_action . '_' . ( $selected_theme ? $selected_theme['slug'] : '' ), '_wpnonce', true, true ); ?>

						<div class="afgp-details-header">
							<button type="submit" class="button button-primary" id="<?php echo esc_attr( $prefix ); ?>-update-btn" data-afgp-save disabled>
								<?php esc_html_e( 'Update', 'admiror-folder-gallery' ); ?>
							</button>
							<span class="afgp-dirty-badge" id="<?php echo esc_attr( $prefix ); ?>-dirty-badge">
								<?php esc_html_e( 'Unsaved changes', 'admiror-folder-gallery' ); ?>
							</span>
							<span class="afgp-details-status" id="<?php echo esc_attr( $prefix ); ?>-details-status" aria-live="polite"></span>
						</div>

						<div class="afgp-details-preview <?php echo esc_attr( $prefix ); ?>-preview" id="<?php echo esc_attr( $prefix ); ?>-preview-wrap" <?php echo ( ! $selected_theme || '' === $selected_theme['screenshotUrl'] ) ? 'hidden' : ''; ?>>
							<img
								id="<?php echo esc_attr( $prefix ); ?>-preview-img"
								src="<?php echo esc_url( $selected_theme ? $selected_theme['screenshotUrl'] : '' ); ?>"
								alt="<?php echo esc_attr( $selected_theme ? $selected_theme['name'] : '' ); ?>"
							>
						</div>

						<div class="<?php echo esc_attr( $prefix ); ?>-meta-block">
							<div class="<?php echo esc_attr( $prefix ); ?>-title-row">
								<h2 class="<?php echo esc_attr( $prefix ); ?>-detail-name" id="<?php echo esc_attr( $prefix ); ?>-detail-name">
									<?php echo esc_html( $selected_theme ? $selected_theme['name'] : '' ); ?>
								</h2>
								<span class="<?php echo esc_attr( $prefix ); ?>-active-pill" id="<?php echo esc_attr( $prefix ); ?>-active-pill" <?php echo ( ! $selected_theme || $selected_theme['slug'] !== $active_slug ) ? 'hidden' : ''; ?>>
									<?php esc_html_e( 'Active', 'admiror-folder-gallery' ); ?>
								</span>
							</div>

							<p class="<?php echo esc_attr( $prefix ); ?>-detail-desc" id="<?php echo esc_attr( $prefix ); ?>-detail-desc" <?php echo ( ! $selected_theme || '' === $selected_theme['description'] ) ? 'hidden' : ''; ?>>
								<?php echo esc_html( $selected_theme ? $selected_theme['description'] : '' ); ?>
							</p>

							<div class="<?php echo esc_attr( $prefix ); ?>-meta-grid">
								<div class="<?php echo esc_attr( $prefix ); ?>-meta-item">
									<span class="afgp-details-meta-label"><?php esc_html_e( 'Version', 'admiror-folder-gallery' ); ?></span>
									<span id="<?php echo esc_attr( $prefix ); ?>-detail-version"><?php echo esc_html( $selected_theme ? 'v' . $selected_theme['version'] : '—' ); ?></span>
								</div>
								<div class="<?php echo esc_attr( $prefix ); ?>-meta-item">
									<span class="afgp-details-meta-label"><?php esc_html_e( 'Author', 'admiror-folder-gallery' ); ?></span>
									<span id="<?php echo esc_attr( $prefix ); ?>-detail-author"><?php echo esc_html( ( $selected_theme && '' !== $selected_theme['author'] ) ? $selected_theme['author'] : '—' ); ?></span>
								</div>
								<div class="<?php echo esc_attr( $prefix ); ?>-meta-item">
									<span class="afgp-details-meta-label"><?php esc_html_e( 'Folder', 'admiror-folder-gallery' ); ?></span>
									<code id="<?php echo esc_attr( $prefix ); ?>-detail-slug"><?php echo esc_html( $selected_theme ? $folder_prefix . $selected_theme['slug'] : '—' ); ?></code>
								</div>
							</div>

							<div class="afgp-details-field afgp-details-shortcode-wrap">
								<label for="<?php echo esc_attr( $prefix ); ?>-shortcode-input"><?php esc_html_e( 'Shortcode Attribute Override', 'admiror-folder-gallery' ); ?></label>
								<div class="afgp-details-shortcode-row">
									<input
										type="text"
										id="<?php echo esc_attr( $prefix ); ?>-shortcode-input"
										class="regular-text code"
										readonly
										value="<?php echo esc_attr( $selected_theme ? $shortcode_attr . '="' . $selected_theme['slug'] . '"' : '' ); ?>"
									>
									<button type="button" id="<?php echo esc_attr( $prefix ); ?>-copy-shortcode" class="button button-secondary afgp-copy-shortcode-btn">
										<?php esc_html_e( 'Copy', 'admiror-folder-gallery' ); ?>
									</button>
								</div>
							</div>
						</div>

						<div class="<?php echo esc_attr( $prefix ); ?>-settings-section" id="<?php echo esc_attr( $prefix ); ?>-settings-section">
							<h3 class="<?php echo esc_attr( $prefix ); ?>-section-title"><?php esc_html_e( 'Theme Settings', 'admiror-folder-gallery' ); ?></h3>
							<div id="<?php echo esc_attr( $prefix ); ?>-settings-fields">
								<?php if ( $selected_theme && ! empty( $selected_theme['settingsSchema'] ) ) : ?>
									<?php
									foreach ( $selected_theme['settingsSchema'] as $key => $field ) :
										if ( ! is_array( $field ) ) {
											continue;
										}
										$field_id = $prefix . '-setting-' . $key;
										$default  = $field['default'] ?? '';
										$val      = array_key_exists( $key, $selected_theme['settingsValues'] ) ? $selected_theme['settingsValues'][ $key ] : $default;
										$type     = $field['type'] ?? 'text';
										$label    = $field['label'] ?? (string) $key;
										$desc     = $field['description'] ?? '';
										?>
										<div class="afgp-details-field <?php echo esc_attr( $prefix ); ?>-setting-row">
											<?php if ( 'boolean' === $type ) : ?>
												<label class="<?php echo esc_attr( $prefix ); ?>-checkbox-label" for="<?php echo esc_attr( $field_id ); ?>">
													<input
														id="<?php echo esc_attr( $field_id ); ?>"
														name="settings[<?php echo esc_attr( $key ); ?>]"
														data-setting-key="<?php echo esc_attr( $key ); ?>"
														type="checkbox"
														value="1"
														<?php checked( ! empty( $val ) ); ?>
													>
													<span><?php echo esc_html( $label ); ?></span>
												</label>
											<?php else : ?>
												<label for="<?php echo esc_attr( $field_id ); ?>"><?php echo esc_html( $label ); ?></label>
												<?php if ( 'select' === $type && ! empty( $field['options'] ) && is_array( $field['options'] ) ) : ?>
													<select
														id="<?php echo esc_attr( $field_id ); ?>"
														name="settings[<?php echo esc_attr( $key ); ?>]"
														data-setting-key="<?php echo esc_attr( $key ); ?>"
													>
														<?php foreach ( $field['options'] as $opt_val => $opt_label ) : ?>
															<option value="<?php echo esc_attr( (string) $opt_val ); ?>" <?php selected( (string) $val, (string) $opt_val ); ?>>
																<?php echo esc_html( (string) $opt_label ); ?>
															</option>
														<?php endforeach; ?>
													</select>
												<?php elseif ( in_array( $type, array( 'number', 'integer' ), true ) ) : ?>
													<input
														id="<?php echo esc_attr( $field_id ); ?>"
														name="settings[<?php echo esc_attr( $key ); ?>]"
														data-setting-key="<?php echo esc_attr( $key ); ?>"
														type="number"
														class="small-text"
														value="<?php echo esc_attr( is_scalar( $val ) ? (string) $val : '0' ); ?>"
														<?php if ( isset( $field['min'] ) ) : ?>min="<?php echo esc_attr( (string) $field['min'] ); ?>"<?php endif; ?>
														<?php if ( isset( $field['max'] ) ) : ?>max="<?php echo esc_attr( (string) $field['max'] ); ?>"<?php endif; ?>
														step="<?php echo esc_attr( isset( $field['step'] ) ? (string) $field['step'] : ( 'integer' === $type ? '1' : 'any' ) ); ?>"
													>
												<?php else : ?>
													<input
														id="<?php echo esc_attr( $field_id ); ?>"
														name="settings[<?php echo esc_attr( $key ); ?>]"
														data-setting-key="<?php echo esc_attr( $key ); ?>"
														type="text"
														class="regular-text"
														value="<?php echo esc_attr( is_scalar( $val ) ? (string) $val : '' ); ?>"
													>
												<?php endif; ?>
											<?php endif; ?>

											<?php if ( '' !== $desc ) : ?>
												<p class="description"><?php echo esc_html( $desc ); ?></p>
											<?php endif; ?>
										</div>
									<?php endforeach; ?>
								<?php else : ?>
									<p class="description <?php echo esc_attr( $prefix ); ?>-no-settings">
										<?php echo esc_html( $i18n['no_settings'] ?? __( 'This theme does not define configurable settings.', 'admiror-folder-gallery' ) ); ?>
									</p>
								<?php endif; ?>
							</div>
						</div>
					</form>
				</div>
			</div>
		</div>

		<script type="application/json" id="<?php echo esc_attr( $prefix ); ?>-initial-data"><?php echo wp_json_encode( array( 'activeSlug' => $active_slug, 'selectedSlug' => $selected_slug, 'themes' => $themes_payload ) ); ?></script>
	</div>
	<?php
}