<?php
/**
 * @var string $screen       'dashboard' | 'settings' | 'onboarding'
 * @var bool   $build_exists Whether admin/build/index.js has been compiled.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap wp3d-admin-wrap">
	<?php if ( ! $build_exists ) : ?>
		<div class="notice notice-warning" style="padding:16px;">
			<h2 style="margin-top:0;"><?php esc_html_e( 'Admin app not built yet', WP3D_TEXT_DOMAIN ); ?></h2>
			<p><?php esc_html_e( 'The React Dashboard/Settings app source is in admin/src but hasn\'t been compiled. Run the following from the plugin root:', WP3D_TEXT_DOMAIN ); ?></p>
			<pre style="background:#12172B;color:#fff;padding:12px 16px;border-radius:6px;overflow:auto;">npm install
npm run build</pre>
			<p><?php esc_html_e( 'Then reload this page. Use "npm run start" during development for live rebuilds.', WP3D_TEXT_DOMAIN ); ?></p>
		</div>
	<?php endif; ?>

	<div
		id="wp3d-admin-root"
		data-screen="<?php echo esc_attr( $screen ); ?>"
	>
		<?php if ( $build_exists ) : ?>
			<div class="wp3d-loading-shell">
				<div class="wp3d-loading-spinner" aria-hidden="true"></div>
				<p><?php esc_html_e( 'Loading WP 3D Product Viewer…', WP3D_TEXT_DOMAIN ); ?></p>
			</div>
		<?php endif; ?>
	</div>
</div>
