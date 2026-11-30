<?php
/**
 * Tests for the dashboard's getting-started checklist trigger.
 *
 * @package DevXpert_Lead_Dashboard
 */

/**
 * DXLEDA_Leads::has_no_leads() decides whether the checklist replaces the charts.
 */
class Test_DXLEDA_Getting_Started extends WP_UnitTestCase {

	/**
	 * Set up.
	 */
	public function set_up() {
		parent::set_up();
		DXLEDA_Database::create_tables();

		// Make the CF7 source count as active. CF7 entries live in the plugin's
		// own tables, so no form plugin needs to be installed for this.
		if ( ! defined( 'WPCF7_VERSION' ) ) {
			define( 'WPCF7_VERSION', 'test' );
		}
	}

	/**
	 * With no entries anywhere, the checklist shows.
	 */
	public function test_true_when_there_are_no_leads() {
		$this->assertTrue( DXLEDA_Leads::has_no_leads() );
	}

	/**
	 * As soon as one submission exists, the checklist goes away.
	 */
	public function test_false_once_a_lead_exists() {
		global $wpdb;

		$wpdb->insert(
			DXLEDA_Sources::entries_table( DXLEDA_Sources::CF7 ),
			array(
				'form_id'      => 7,
				'date_created' => current_time( 'mysql' ),
			)
		);

		$this->assertFalse( DXLEDA_Leads::has_no_leads() );
	}
}
