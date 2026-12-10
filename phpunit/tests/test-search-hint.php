<?php

declare( strict_types=1 );

class SearchHintTest extends WP_UnitTestCase {

	public function test_forms_add_unique_hints_and_preserve_existing_descriptions(): void {
		update_option(
			'bsearch_settings',
			array_merge( (array) get_option( 'bsearch_settings', array() ), array( 'search_hint' => 'Search by title, name, or topic.' ) )
		);

		$first  = get_bsearch_form( '', array( 'show_search_hint' => true, 'aria_describedby' => 'existing-description' ) );
		$second = get_bsearch_form( '', array( 'show_search_hint' => true ) );

		preg_match( '/id="(bsearch-search-hint-[^"]+)"/', $first, $first_match );
		preg_match( '/id="(bsearch-search-hint-[^"]+)"/', $second, $second_match );

		$this->assertNotEmpty( $first_match[1] ?? '' );
		$this->assertNotEmpty( $second_match[1] ?? '' );
		$this->assertNotSame( $first_match[1], $second_match[1] );
		$this->assertStringContainsString( 'aria-describedby="existing-description ' . $first_match[1] . '"', $first );
		$this->assertStringContainsString( '<p class="bsearch-search-hint" id="' . $first_match[1] . '">Search by title, name, or topic.</p>', $first );
		$zero_description_form = get_bsearch_form( '', array( 'show_search_hint' => true, 'aria_describedby' => '0' ) );
		$this->assertSame( 1, preg_match( '/aria-describedby="0 bsearch-search-hint-[^"]+"/', $zero_description_form ) );
		$this->assertStringNotContainsString( 'bsearch-search-hint', get_bsearch_form() );
	}

	public function test_settings_sanitizer_stores_search_hint_as_plain_text(): void {
		$settings = new \WebberZone\Better_Search\Admin\Settings\Settings_API(
			'bsearch_search_hint_test',
			'bsearch_search_hint_test',
			array(
				'props'               => array( 'default_tab' => 'output' ),
				'registered_settings' => array( 'output' => array( \WebberZone\Better_Search\Admin\Settings::settings_output()['search_hint'] ) ),
			)
		);

		$sanitized = $settings->settings_sanitize( array( 'search_hint' => 'Try <b>title</b> & topic.' ) );

		$this->assertSame( 'Try title & topic.', $sanitized['search_hint'] );
	}
}
