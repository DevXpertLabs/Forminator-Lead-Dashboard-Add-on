<?php
/**
 * Tests for DXLEDA_Feedback CRUD and permissions.
 *
 * @package DevXpert_Lead_Dashboard
 */

/**
 * Smoke tests for DXLEDA_Feedback.
 */
class Test_DXLEDA_Feedback extends WP_UnitTestCase {

	/**
	 * Set up.
	 */
	public function set_up() {
		parent::set_up();
		DXLEDA_Database::create_tables();
	}

	/**
	 * Test that add and count feedback.
	 */
	public function test_add_and_count_feedback() {
		$id = DXLEDA_Feedback::add_feedback(
			array(
				'entry_id' => 10,
				'user_id'  => 1,
				'feedback' => 'Looks promising',
				'rating'   => 'positive',
			)
		);

		$this->assertNotFalse( $id );
		$this->assertSame( 1, DXLEDA_Feedback::get_feedback_count( 10 ) );
	}

	/**
	 * Test that bulk counts group by entry.
	 */
	public function test_bulk_counts_group_by_entry() {
		DXLEDA_Feedback::add_feedback(
			array(
				'entry_id' => 20,
				'user_id'  => 1,
				'feedback' => 'a',
				'rating'   => 'neutral',
			)
		);
		DXLEDA_Feedback::add_feedback(
			array(
				'entry_id' => 20,
				'user_id'  => 1,
				'feedback' => 'b',
				'rating'   => 'neutral',
			)
		);
		DXLEDA_Feedback::add_feedback(
			array(
				'entry_id' => 21,
				'user_id'  => 1,
				'feedback' => 'c',
				'rating'   => 'neutral',
			)
		);

		$counts = DXLEDA_Feedback::get_feedback_counts( array( 20, 21, 22 ) );
		$this->assertSame( 2, $counts[20] );
		$this->assertSame( 1, $counts[21] );
		$this->assertArrayNotHasKey( 22, $counts ); // no feedback => absent.
	}

	/**
	 * Test that bulk counts empty input.
	 */
	public function test_bulk_counts_empty_input() {
		$this->assertSame( array(), DXLEDA_Feedback::get_feedback_counts( array() ) );
	}

	/**
	 * The returned ID must be the feedback row, not the activity-log row
	 * that add_feedback() inserts right after it.
	 */
	public function test_add_feedback_returns_feedback_row_id() {
		global $wpdb;

		// Push the activity-log auto-increment ahead so the two IDs differ.
		for ( $i = 0; $i < 5; $i++ ) {
			DXLEDA_Leads::log_activity( 99, 'status_change', array() );
		}

		$id = DXLEDA_Feedback::add_feedback(
			array(
				'entry_id' => 30,
				'user_id'  => 1,
				'feedback' => 'Called back',
				'rating'   => 'positive',
			)
		);

		$row = $wpdb->get_row( $wpdb->prepare( "SELECT entry_id, feedback FROM {$wpdb->prefix}dxleda_feedback WHERE id = %d", $id ) );

		$this->assertNotNull( $row );
		$this->assertSame( 'Called back', $row->feedback );
	}

	/**
	 * Unknown ratings fall back to neutral.
	 */
	public function test_invalid_rating_falls_back_to_neutral() {
		global $wpdb;

		$id = DXLEDA_Feedback::add_feedback(
			array(
				'entry_id' => 31,
				'user_id'  => 1,
				'feedback' => 'x',
				'rating'   => 'evil',
			)
		);

		$this->assertSame( 'neutral', $wpdb->get_var( $wpdb->prepare( "SELECT rating FROM {$wpdb->prefix}dxleda_feedback WHERE id = %d", $id ) ) );
	}
}
