<?php
/**
 * Stored search terms and Contributor-authored shortcode attributes must not render active markup.
 *
 * @group security
 */
class Test_Better_Search_Output_XSS extends WP_UnitTestCase {

	/**
	 * Assert the markup parses to no script, style or iframe element, no event-handler attribute and no javascript: URL.
	 *
	 * @param string $html Rendered HTML.
	 */
	private function assert_inert( string $html ): void {
		$document = new DOMDocument();
		$previous = libxml_use_internal_errors( true );
		try {
			$document->loadHTML( '<body>' . $html . '</body>' );
		} finally {
			libxml_clear_errors();
			libxml_use_internal_errors( $previous );
		}
		$xpath = new DOMXPath( $document );
		$this->assertSame( 0, $xpath->query( '//script | //style | //iframe' )->length, $html );
		foreach ( $xpath->query( '//*/@*' ) as $attribute ) {
			$this->assertStringStartsNotWith( 'on', strtolower( $attribute->nodeName ), $html );
			$this->assertDoesNotMatchRegularExpression( '/^\s*javascript:/i', $attribute->nodeValue, $html );
		}
	}

	public function tear_down() {
		global $wpdb;
		$wpdb->query( "DELETE FROM {$wpdb->prefix}bsearch WHERE searchvar LIKE '%phpunit_xss%'" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery
		unset( $_GET['s'] );
		parent::tear_down();
	}

	public function test_stored_search_terms_are_escaped_in_the_heatmap() {
		global $wpdb;
		$term = 'phpunit_xss <img src=x onerror=alert(1)><script>alert(2)</script>';
		$wpdb->query( $wpdb->prepare( "INSERT INTO {$wpdb->prefix}bsearch (searchvar, cntaccess) VALUES (%s, 5)", $term ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery

		$html = get_bsearch_heatmap( array( 'daily' => false ) );

		$this->assertStringContainsString( 'phpunit_xss', $html, 'The heatmap must render the term for the test to mean anything.' );
		$this->assert_inert( $html );
	}

	public function test_reflected_query_is_escaped_in_the_form() {
		$_GET['s'] = '"><script>alert(1)</script><input onfocus="alert(2)" x="';

		$html = get_bsearch_form();

		$this->assertStringContainsString( '<form', $html );
		$this->assert_inert( $html );
	}

	/**
	 * @dataProvider contributor_payloads
	 */
	public function test_contributor_shortcode_attributes_are_inert( $content, $marker ) {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( "INSERT INTO {$wpdb->prefix}bsearch (searchvar, cntaccess) VALUES (%s, 5)", 'phpunit_xss term' ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery
		$user = self::factory()->user->create( array( 'role' => 'contributor' ) );
		wp_set_current_user( $user );
		kses_init();
		$id = wp_insert_post(
			wp_slash(
				array(
					'post_title'   => 'Contributor draft',
					'post_status'  => 'draft',
					'post_author'  => $user,
					'post_content' => $content,
				)
			)
		);
		wp_set_current_user( 0 );
		kses_init();

		$html = do_shortcode( get_post( $id )->post_content );

		$this->assertStringContainsString( $marker, $html, 'The shortcode must render for the test to mean anything.' );
		$this->assert_inert( $html );
	}

	public static function contributor_payloads() {
		return array(
			'form aria and wrappers' => array( "[bsearch_form aria_label='x\" onfocus=\"alert(1)' aria_describedby='y\" onclick=\"alert(2)' before='<script>alert(3)</script>' after='<img src=x onerror=alert(4)>']", '<form' ),
			'heatmap wrappers'       => array( "[bsearch_heatmap before_term='<img src=x onerror=alert(1)>' after_term='<script>alert(2)</script>' number=5]", 'phpunit_xss' ),
		);
	}
}
