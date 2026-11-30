<?php
/**
 * Getting-started checklist, shown on the dashboard until the first lead arrives.
 *
 * Included from templates/dashboard.php. It disappears on its own once there is
 * at least one lead, so there is nothing to dismiss and nothing stored.
 *
 * @package DevXpert_Lead_Dashboard
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Variables here live in the scope of the render_dashboard_page() method that
// include()s the dashboard template - not the global scope.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$gs_sources  = DXLEDA_Sources::available();
$gs_forms    = DXLEDA_Leads::get_forms();
$gs_is_admin = DXLEDA_Roles::is_admin();

// Where each form plugin lets you create a form.
$gs_create_urls = array(
	DXLEDA_Sources::FORMINATOR => admin_url( 'admin.php?page=forminator-cform' ),
	DXLEDA_Sources::CF7        => admin_url( 'admin.php?page=wpcf7-new' ),
);

$gs_forms_by_source = array();
foreach ( $gs_forms as $gs_form ) {
	$gs_forms_by_source[ $gs_form['source'] ][] = $gs_form['name'];
}
?>
<section class="fld-getting-started" aria-labelledby="fld-gs-title">
	<h2 id="fld-gs-title"><?php esc_html_e( 'No leads yet. Here is how to get your first one.', 'devxpert-lead-dashboard-for-forminator' ); ?></h2>
	<p class="fld-gs-intro">
		<?php esc_html_e( 'Every submission from the forms below becomes a lead on this page. You don\'t need to set anything up for that part.', 'devxpert-lead-dashboard-for-forminator' ); ?>
	</p>

	<ol class="fld-gs-steps">
		<li class="fld-gs-step">
			<h3><?php esc_html_e( 'Check which forms are tracked', 'devxpert-lead-dashboard-for-forminator' ); ?></h3>
			<?php foreach ( $gs_sources as $gs_slug => $gs_label ) : ?>
				<div class="fld-gs-source">
					<span class="fld-source-badge fld-source-<?php echo esc_attr( $gs_slug ); ?>"><?php echo esc_html( $gs_label ); ?></span>
					<?php if ( ! empty( $gs_forms_by_source[ $gs_slug ] ) ) : ?>
						<span><?php echo esc_html( implode( ', ', $gs_forms_by_source[ $gs_slug ] ) ); ?></span>
					<?php else : ?>
						<span><?php esc_html_e( 'No forms yet.', 'devxpert-lead-dashboard-for-forminator' ); ?></span>
						<?php if ( current_user_can( 'manage_options' ) && isset( $gs_create_urls[ $gs_slug ] ) ) : ?>
							<a href="<?php echo esc_url( $gs_create_urls[ $gs_slug ] ); ?>"><?php esc_html_e( 'Create a form', 'devxpert-lead-dashboard-for-forminator' ); ?></a>
						<?php endif; ?>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
			<?php if ( isset( $gs_sources[ DXLEDA_Sources::CF7 ] ) ) : ?>
				<p class="fld-gs-note"><?php esc_html_e( 'Contact Form 7 does not keep submissions, so only ones sent after this plugin was activated will show up.', 'devxpert-lead-dashboard-for-forminator' ); ?></p>
			<?php endif; ?>
		</li>

		<li class="fld-gs-step">
			<h3><?php esc_html_e( 'Send yourself a test submission', 'devxpert-lead-dashboard-for-forminator' ); ?></h3>
			<p>
				<?php esc_html_e( 'Open a page with one of your forms, fill it in and send it. Then reload this page: the submission appears here as a New lead, and you can open it to change its status or add a note.', 'devxpert-lead-dashboard-for-forminator' ); ?>
			</p>
			<?php if ( $gs_is_admin ) : ?>
				<p class="fld-gs-note">
					<?php esc_html_e( 'When you are done testing, delete the test lead from All Leads so it does not count in your totals.', 'devxpert-lead-dashboard-for-forminator' ); ?>
				</p>
			<?php endif; ?>
		</li>

		<?php if ( $gs_is_admin ) : ?>
			<li class="fld-gs-step">
				<h3><?php esc_html_e( 'Optional extras', 'devxpert-lead-dashboard-for-forminator' ); ?></h3>
				<ul class="fld-gs-extras">
					<li>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=dxleda-settings#dxleda-telegram' ) ); ?>"><?php esc_html_e( 'Get a Telegram message for each new lead', 'devxpert-lead-dashboard-for-forminator' ); ?></a>
					</li>
					<li>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=dxleda-settings#dxleda-sales-admins' ) ); ?>"><?php esc_html_e( 'Let a sales person see leads without the rest of WordPress', 'devxpert-lead-dashboard-for-forminator' ); ?></a>
					</li>
					<li>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=dxleda-settings#dxleda-otp' ) ); ?>"><?php esc_html_e( 'Ask for an email code before a Forminator form is sent, to cut spam', 'devxpert-lead-dashboard-for-forminator' ); ?></a>
					</li>
				</ul>
			</li>
		<?php endif; ?>
	</ol>

	<p class="fld-gs-guide">
		<a href="<?php echo esc_url( DXLEDA_DOCS_URL ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Read the user guide', 'devxpert-lead-dashboard-for-forminator' ); ?></a>
	</p>
</section>
