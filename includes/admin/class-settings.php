<?php
/**
 * Register Settings.
 *
 * @since 3.3.0
 *
 * @package WebberZone\Better_Search\Admin
 */

namespace WebberZone\Better_Search\Admin;

use WebberZone\Better_Search\Feature_Manager;
use WebberZone\Better_Search\Util\Helpers;
use WebberZone\Better_Search\Util\Hook_Registry;

use function WebberZone\Better_Search\bsearch_freemius;

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Class to register the settings.
 *
 * @since 3.3.0
 */
class Settings {




	/**
	 * Settings API.
	 *
	 * @since 3.3.0
	 *
	 * @var object Settings API.
	 */
	public $settings_api;

	/**
	 * Prefix which is used for creating the unique filters and actions.
	 *
	 * @since 3.3.0
	 *
	 * @var string Prefix.
	 */
	public static $prefix = 'bsearch';

	/**
	 * Settings Key.
	 *
	 * @since 3.3.0
	 *
	 * @var string Settings Key.
	 */
	public $settings_key = 'bsearch_settings';

	/**
	 * The slug name to refer to this menu by (should be unique for this menu).
	 *
	 * @since 3.3.0
	 *
	 * @var string Menu slug.
	 */
	public $menu_slug = 'bsearch_options_page';

	/**
	 * Main constructor class.
	 *
	 * @since 3.3.0
	 */
	public function __construct() {
		Hook_Registry::add_action( 'admin_menu', array( $this, 'initialise_settings' ) );
		Hook_Registry::add_filter( 'plugin_row_meta', array( $this, 'plugin_row_meta' ), 11, 2 );
		Hook_Registry::add_filter( 'plugin_action_links_' . plugin_basename( BETTER_SEARCH_PLUGIN_FILE ), array( $this, 'plugin_actions_links' ) );
		Hook_Registry::add_filter( 'admin_enqueue_scripts', array( $this, 'admin_enqueue_scripts' ), 99 );

		Hook_Registry::add_filter( self::$prefix . '_settings_sanitize', array( $this, 'change_settings_on_save' ), 99 );
		Hook_Registry::add_filter( self::$prefix . '_after_setting_output', array( $this, 'after_setting_output' ), 10, 2 );
		Hook_Registry::add_action( self::$prefix . '_settings_form_buttons', array( $this, 'add_wizard_button' ) );

		Hook_Registry::add_action( 'wp_ajax_' . self::$prefix . '_taxonomy_search_tom_select', array( __CLASS__, 'taxonomy_search_tom_select' ) );
	}

	/**
	 * Initialise the settings API.
	 *
	 * @since 3.3.0
	 */
	public function initialise_settings() {
		$props = array(
			'default_tab'       => 'general',
			'help_sidebar'      => $this->get_help_sidebar(),
			'help_tabs'         => $this->get_help_tabs(),
			'admin_footer_text' => $this->get_admin_footer_text(),
			'menus'             => $this->get_menus(),
			'version'           => BETTER_SEARCH_VERSION,
		);

		$args = array(
			'props'               => $props,
			'translation_strings' => $this->get_translation_strings(),
			'settings_sections'   => $this->get_settings_sections(),
			'registered_settings' => $this->get_registered_settings(),
			'upgraded_settings'   => array(),
		);

		$this->settings_api = new Settings\Settings_API( $this->settings_key, self::$prefix, $args );
	}

	/**
	 * Array containing the translation strings.
	 *
	 * @since 1.8.0
	 *
	 * @return array Translation strings.
	 */
	public function get_translation_strings() {
		$strings = array(
			'page_header'           => esc_html__( 'Better Search Settings', 'better-search' ),
			'reset_message'         => esc_html__( 'Settings have been reset to their default values. Reload this page to view the updated settings.', 'better-search' ),
			'success_message'       => esc_html__( 'Settings updated.', 'better-search' ),
			'save_changes'          => esc_html__( 'Save Changes', 'better-search' ),
			'reset_settings'        => esc_html__( 'Reset all settings', 'better-search' ),
			'reset_button_confirm'  => esc_html__( 'Do you really want to reset all these settings to their default values?', 'better-search' ),
			'reset_button_title'    => __( 'Reset settings?', 'better-search' ),
			'reset_confirm_label'   => __( 'Reset all settings', 'better-search' ),
			'cancel_label'          => __( 'Cancel' ),
			'modified_field'        => esc_html__( 'Modified from default setting', 'better-search' ),
			'modified_legend'       => esc_html__( 'Setting modified from its default value', 'better-search' ),
			'default_label'         => esc_html__( 'Default', 'better-search' ),
			'default_none'          => esc_html__( 'None', 'better-search' ),
			'repeater_move_up'      => esc_html__( 'Move item up', 'better-search' ),
			'repeater_move_down'    => esc_html__( 'Move item down', 'better-search' ),
			'repeater_remove_item'  => esc_html__( 'Remove item', 'better-search' ),
			'button_label'          => esc_html__( 'Choose File', 'better-search' ),
			'previous_saved'        => esc_html__( 'Previously saved', 'better-search' ),
			'repeater_new_item'     => esc_html__( 'New Item', 'better-search' ),
			'required_label'        => esc_html__( 'Required', 'better-search' ),
			/* translators: %s: Search query. */
			'tom_select_no_results' => __( 'No results found for "%s"', 'better-search' ),
			'search_placeholder'    => esc_attr__( 'Search settings', 'better-search' ),
			'search_no_results'     => esc_html__( 'No settings found. Try a different search term.', 'better-search' ),
			'search_clear'          => esc_attr__( 'Clear search', 'better-search' ),
			/* translators: %d: Number of settings. */
			'search_results_single' => esc_html__( '%d setting found.', 'better-search' ),
			/* translators: %d: Number of settings. */
			'search_results_plural' => esc_html__( '%d settings found.', 'better-search' ),
			'search_matches_label'  => esc_html__( 'matching settings', 'better-search' ),
		);

		/**
		 * Filter the array containing the settings' sections.
		 *
		 * @since 1.8.0
		 *
		 * @param array $strings Translation strings.
		 */
		return apply_filters( self::$prefix . '_translation_strings', $strings );
	}

	/**
	 * Get the admin menus.
	 *
	 * @return array Admin menus.
	 */
	public function get_menus() {
		$menus = array();

		// Settings menu.
		$menus[] = array(
			'settings_page' => true,
			'type'          => 'submenu',
			'parent_slug'   => 'bsearch_dashboard',
			'page_title'    => esc_html__( 'Better Search Settings', 'better-search' ),
			'menu_title'    => esc_html__( 'Settings', 'better-search' ),
			'menu_slug'     => $this->menu_slug,
		);

		return $menus;
	}

	/**
	 * Array containing the settings' sections.
	 *
	 * @since 3.3.0
	 *
	 * @return array Settings array
	 */
	public static function get_settings_sections() {
		$settings_sections = array(
			'features'    => __( 'Features', 'better-search' ),
			'general'     => __( 'General', 'better-search' ),
			'performance' => __( 'Performance', 'better-search' ),
			'search'      => __( 'Search', 'better-search' ),
			'redirects'   => __( 'Redirects', 'better-search' ),
			'output'      => __( 'Output', 'better-search' ),
			'heatmap'     => __( 'Heatmap', 'better-search' ),
		);

		/**
		 * Filter the array containing the settings' sections.
		 *
		 * @since 3.3.0
		 *
		 * @param array $settings_sections Settings array
		 */
		return apply_filters( self::$prefix . '_settings_sections', $settings_sections );
	}


	/**
	 * Raw defaults for every registered setting, keyed by option ID.
	 *
	 * Must exactly match what `bsearch_settings_defaults()` computes from
	 * {@see self::get_registered_settings()}, but without building the full
	 * (translated) field definitions. Values are pre-normalized: checkboxes are
	 * `1`/`0`, not `true`/`false`.
	 *
	 * @since 4.4.4
	 *
	 * @return array<string, mixed> Default value for every option ID.
	 */
	public static function get_defaults() {
		return array(
			'features_header'           => '',
			'enable_widgets'            => 1,
			'enable_shortcodes'         => 1,
			'enable_block_patterns'     => 1,
			'enable_live_search'        => 0,
			'features_api_header'       => '',
			'enable_abilities_api'      => 1,
			'pro_features_header'       => '',
			'enable_fuzzy_search'       => 1,
			'enable_did_you_mean'       => 0,
			'enable_search_redirects'   => 1,
			'enable_custom_tables'      => 1,
			'enable_multisite_search'   => 1,
			'enable_network_admin'      => 1,
			'enable_chart_drilldown'    => 1,
			'enable_content_gaps'       => 1,
			'enable_cli'                => 1,
			'seamless'                  => 1,
			'enable_rest_api'           => 0,
			'track_popular'             => 1,
			'wpai_content_gap_stats'    => 0,
			'tracker_limit'             => 20,
			'no_bots'                   => 1,
			'track_admins'              => 1,
			'track_editors'             => 1,
			'meta_noindex'              => 1,
			'number_format_count'       => 1,
			'show_credit'               => 0,
			'custom_tables_header'      => '',
			'use_custom_tables'         => 0,
			'optimization_header'       => '',
			'cache'                     => 1,
			'cache_time'                => 3600,
			'max_execution_time'        => 3000,
			'search_config_header'      => '',
			'limit'                     => '10',
			'post_types'                => 'post,page',
			'use_fulltext'              => 1,
			'min_char'                  => '4',
			'boolean_mode'              => 0,
			'enable_like_fallback'      => 0,
			'min_relevance'             => '0',
			'fuzzy_header'              => '',
			'fuzzy_search_level'        => 'off',
			'did_you_mean_min_searches' => '3',
			'did_you_mean_mode'         => 'suggest',
			'did_you_mean_use_enchant'  => 0,
			'weighting_header'          => '',
			'weight_title'              => '10',
			'weight_content'            => '1',
			'weight_excerpt'            => 0,
			'weight_taxonomy_category'  => 0,
			'weight_taxonomy_post_tag'  => 0,
			'weight_taxonomy_default'   => 0,
			'weight_slug'               => 0,
			'weight_meta'               => 0,
			'weight_authors'            => 0,
			'weight_comments'           => 0,
			'weight_recency'            => 0,
			'recency_halflife'          => 180,
			'use_precomputed_tax_score' => 0,
			'inclusion_header'          => '',
			'search_slug'               => 0,
			'search_excerpt'            => 1,
			'search_taxonomies'         => 0,
			'search_meta'               => 0,
			'search_authors'            => 0,
			'search_comments'           => 0,
			'include_header'            => '',
			'include_cat_slugs'         => '',
			'exclude_header'            => '',
			'exclude_protected_posts'   => 1,
			'exclude_front_page'        => 0,
			'exclude_posts_page'        => 0,
			'exclude_post_ids'          => '',
			'exclude_cat_slugs'         => '',
			'banned_header'             => '',
			'badwords'                  => 'anal,anus,bastard,beastiality,bestiality,bewb,bitch,blow,blumpkin,boob,cawk,cock,choad,cooter,cornhole,cum,cunt,dick,dildo,dong,dyke,douche,fag,faggot,fart,foreskin,fuck,fuk,gangbang,gook,handjob,homo,honkey,humping,jiz,jizz,kike,kunt,labia,muff,nigger,nutsack,pen1s,penis,piss,poon,poop,porn,punani,pussy,queef,quim,rimjob,rape,rectal,rectum,semen,shit,slut,spick,spoo,spooge,taint,titty,titties,twat,vagina,vulva,wank,whore',
			'banned_whole_words'        => 1,
			'banned_stop_search'        => 0,
			'search_redirects_header'   => '',
			'search_redirects'          => array(),
			'display_header'            => '',
			'highlight'                 => 1,
			'highlight_followed_links'  => 1,
			'include_thumb'             => 1,
			'display_relevance'         => 1,
			'display_post_type'         => 1,
			'display_author'            => 1,
			'display_date'              => 1,
			'display_taxonomies'        => 1,
			'styles_header'             => '',
			'excerpt_length'            => '100',
			'include_styles'            => 1,
			'search_hint'               => '',
			'custom_css'                => '',
			'include_heatmap'           => 0,
			'title'                     => '<h3>Popular searches:</h3>',
			'title_daily'               => '<h3>Currently trending searches:</h3>',
			'daily_range'               => '7',
			'heatmap_limit'             => '20',
			'heatmap_smallest'          => '10',
			'heatmap_largest'           => '20',
			'heatmap_cold'              => '#cccccc',
			'heatmap_hot'               => '#000000',
			'heatmap_before'            => '',
			'heatmap_after'             => '&nbsp;',
			'link_new_window'           => 0,
			'link_nofollow'             => 1,
		);
	}

	/**
	 * Retrieve the array of plugin settings
	 *
	 * @since 3.3.0
	 *
	 * @return array Settings array
	 */
	public static function get_registered_settings() {
		$settings = array();
		$sections = self::get_settings_sections();

		foreach ( $sections as $section => $value ) {
			$method_name = 'settings_' . $section;
			if ( method_exists( __CLASS__, $method_name ) ) {
				$settings[ $section ] = self::$method_name();
			}
		}

		/**
		 * Filters the settings array
		 *
		 * @since 1.2.0
		 *
		 * @param array $bsearch_setings Settings array
		 */
		return apply_filters( self::$prefix . '_registered_settings', $settings );
	}

	/**
	 * Note on a setting field when its governing feature is turned off on the Features tab.
	 *
	 * The field is left fully interactive and its stored value untouched - the actual gating
	 * happens where the setting is consulted at runtime. This is just an explanatory note so the
	 * setting isn't confusing to find still switched on while its feature is off.
	 *
	 * @since 4.4.0
	 *
	 * @param  array  $field   Field arguments.
	 * @param  string $feature Feature ID, see Feature_Manager::get_features().
	 * @return array Field arguments.
	 */
	private static function gate_field_to_feature( array $field, string $feature ) {
		if ( Feature_Manager::is_enabled( $feature ) ) {
			return $field;
		}

		$field['desc'] = trim( $field['desc'] ?? '', " \t\n\r\0\x0B" ) . ' <strong>' . esc_html__( 'This has no effect while the feature is turned off on the Features tab.', 'better-search' ) . '</strong>';

		return $field;
	}

	/**
	 * Append an availability note to the recency settings when the database cannot support them.
	 *
	 * @since 4.5.0
	 *
	 * @param  string $desc Field description.
	 * @return string Field description.
	 */
	private static function recency_field_desc( string $desc ): string {
		if ( ! Helpers::is_sqlite() ) {
			return $desc;
		}

		return $desc . ' <strong>' . esc_html__( 'Unavailable on SQLite: the date calculation this uses is not supported, so the setting is ignored.', 'better-search' ) . '</strong>';
	}

	/**
	 * Retrieve the array of General settings
	 *
	 * @since 3.3.0
	 *
	 * @return array General settings array
	 */
	public static function settings_general() {
		$settings = array(
			'seamless'               => array(
				'id'      => 'seamless',
				'name'    => esc_html__( 'Enable seamless integration', 'better-search' ),
				'desc'    => esc_html__( "Use your theme's native search template instead of the plugin's own layout, while still sorting results by relevance.", 'better-search' ),
				'type'    => 'checkbox',
				'default' => true,
			),
			'track_popular'          => array(
				'id'      => 'track_popular',
				'name'    => esc_html__( 'Enable search tracking', 'better-search' ),
				'desc'    => esc_html__( 'If you turn this off, then the plugin will no longer track and display the popular search terms.', 'better-search' ),
				'type'    => 'checkbox',
				'default' => true,
			),
			'wpai_content_gap_stats' => self::gate_field_to_feature(
				array(
					'id'      => 'wpai_content_gap_stats',
					'name'    => esc_html__( 'Share search statistics with WordPress AI', 'better-search' ),
					'desc'    => esc_html__( 'Allow the WordPress AI plugin to use tracked search terms and counts for Content Gap Suggestions. When you generate suggestions, WordPress AI can send those terms and counts to its configured AI provider. Requires search tracking.', 'better-search' ),
					'type'    => 'checkbox',
					'default' => false,
				),
				'content_gaps'
			),
			'tracker_limit'          => array(
				'id'      => 'tracker_limit',
				'name'    => esc_html__( 'Search tracking limit per minute', 'better-search' ),
				'desc'    => esc_html__( 'Maximum search terms added to the popular-search log per minute across this site. Searches still work after the limit is reached, but are not logged until the next minute. Increase this value on high-traffic sites.', 'better-search' ),
				'type'    => 'number',
				'default' => 20,
				'min'     => 1,
				'max'     => 1000000,
				'step'    => 1,
				'size'    => 'small',
			),
			'no_bots'                => array(
				'id'      => 'no_bots',
				'name'    => esc_html__( 'Exclude bots from search tracking', 'better-search' ),
				'desc'    => esc_html__( 'Do not add searches from known crawler and script user agents, or vulnerability scanner payloads, to popular searches.', 'better-search' ),
				'type'    => 'checkbox',
				'default' => true,
			),
			'track_admins'           => array(
				'id'      => 'track_admins',
				'name'    => esc_html__( 'Track admin searches', 'better-search' ),
				'desc'    => esc_html__( 'Disabling this option will stop searches made by admins from being tracked.', 'better-search' ),
				'type'    => 'checkbox',
				'default' => true,
			),
			'track_editors'          => array(
				'id'      => 'track_editors',
				'name'    => esc_html__( 'Track editor user group searches', 'better-search' ),
				'desc'    => esc_html__( 'Disabling this option will stop searches made by editors from being tracked.', 'better-search' ),
				'type'    => 'checkbox',
				'default' => true,
			),
			'meta_noindex'           => array(
				'id'      => 'meta_noindex',
				'name'    => esc_html__( 'Stop search engines from indexing search results pages', 'better-search' ),
				'desc'    => esc_html__( 'This is a recommended option to turn ON. Adds noindex,follow meta tag to the head of the page', 'better-search' ),
				'type'    => 'checkbox',
				'default' => true,
			),
			'number_format_count'    => array(
				'id'      => 'number_format_count',
				'name'    => esc_html__( 'Number format count', 'better-search' ),
				'desc'    => esc_html__( 'Activating this option will convert the search counts into a number format based on the locale', 'better-search' ),
				'type'    => 'checkbox',
				'default' => true,
			),
			'show_credit'            => array(
				'id'      => 'show_credit',
				'name'    => esc_html__( 'Link to Better Search plugin page', 'better-search' ),
				'desc'    => esc_html__( 'Adds a nofollow link to the Better Search plugin page at the bottom of the popular searches list.', 'better-search' ),
				'type'    => 'checkbox',
				'default' => false,
			),
		);

		/**
		 * Filters the General settings array
		 *
		 * @since 2.5.0
		 *
		 * @param array $settings General settings array
		 */
		return apply_filters( self::$prefix . '_settings_general', $settings );
	}

	/**
	 * Retrieve the array of Features settings
	 *
	 * All features are enabled by default. Disabling a feature stops its
	 * classes from being loaded on any request.
	 *
	 * @since 4.4.0
	 *
	 * @return array Features settings array
	 */
	public static function settings_features() {
		$settings = array(
			'features_header'         => array(
				'id'   => 'features_header',
				'name' => '<h3>' . esc_html__( 'Features', 'better-search' ) . '</h3>',
				'desc' => esc_html__( 'Turn off any features you do not use and the plugin will not load their code.', 'better-search' ),
				'type' => 'header',
			),
			'enable_widgets'          => array(
				'id'      => 'enable_widgets',
				'name'    => esc_html__( 'Classic widgets', 'better-search' ),
				'desc'    => esc_html__( 'Registers the classic Search Box and Search Heatmap widgets.', 'better-search' ),
				'type'    => 'checkbox',
				'default' => 1,
			),
			'enable_shortcodes'       => array(
				'id'      => 'enable_shortcodes',
				'name'    => esc_html__( 'Shortcodes', 'better-search' ),
				'desc'    => esc_html__( 'Registers the [bsearch_form] and [bsearch_heatmap] shortcodes.', 'better-search' ),
				'type'    => 'checkbox',
				'default' => 1,
			),
			'enable_block_patterns'   => array(
				'id'      => 'enable_block_patterns',
				'name'    => esc_html__( 'Block patterns', 'better-search' ),
				'desc'    => esc_html__( 'Registers the Better Search block patterns (search form, search results, query loop) for the block editor.', 'better-search' ),
				'type'    => 'checkbox',
				'default' => 1,
			),
			'enable_live_search'      => array(
				'id'      => 'enable_live_search',
				'name'    => esc_html__( 'Live search', 'better-search' ),
				'desc'    => esc_html__( 'Enables the live search feature on the search form, including its AJAX endpoint.', 'better-search' ),
				'type'    => 'checkbox',
				'default' => false,
			),
			'enable_content_gaps'     => array(
				'id'      => 'enable_content_gaps',
				'name'    => esc_html__( 'Content gaps', 'better-search' ),
				'desc'    => esc_html__( 'Loads the WordPress AI integration and, in Pro, the Content gaps report and Ask AI question logging.', 'better-search' ),
				'type'    => 'checkbox',
				'default' => 1,
			),
			'features_api_header'     => array(
				'id'   => 'features_api_header',
				'name' => '<h3>' . esc_html__( 'API integrations', 'better-search' ) . '</h3>',
				'desc' => esc_html__( 'Control Better Search integrations exposed through WordPress APIs.', 'better-search' ),
				'type' => 'header',
			),
			'enable_rest_api'         => array(
				'id'      => 'enable_rest_api',
				'name'    => esc_html__( 'REST API search integration', 'better-search' ),
				'desc'    => esc_html__( 'Uses Better Search relevance for WordPress REST API search requests.', 'better-search' ),
				'type'    => 'checkbox',
				'default' => false,
				'pro'     => true,
			),
			'enable_abilities_api'    => array(
				'id'      => 'enable_abilities_api',
				'name'    => esc_html__( 'WordPress Abilities API', 'better-search' ),
				'desc'    => esc_html__( 'Registers Better Search abilities with WordPress when the Abilities API is available.', 'better-search' ),
				'type'    => 'checkbox',
				'default' => 1,
			),
			'pro_features_header'     => array(
				'id'   => 'pro_features_header',
				'name' => '<h3>' . esc_html__( 'Pro Features', 'better-search' ) . '</h3>',
				'desc' => '',
				'type' => 'header',
			),
			'enable_fuzzy_search'     => array(
				'id'      => 'enable_fuzzy_search',
				'name'    => esc_html__( 'Fuzzy search', 'better-search' ),
				'desc'    => esc_html__( 'Loads the fuzzy search subsystem (MySQL functions, index tools and admin notices). Use the Fuzzy search level setting on the Search tab to control how loosely it matches.', 'better-search' ),
				'type'    => 'checkbox',
				'default' => 1,
				'pro'     => true,
			),
			'enable_did_you_mean'     => array(
				'id'      => 'enable_did_you_mean',
				'name'    => esc_html__( '"Did you mean" suggestions', 'better-search' ),
				'desc'    => esc_html__( 'Suggest a corrected search term, drawn from your own search log, when a search returns zero results. Configure the mode and thresholds on the Search tab.', 'better-search' ),
				'type'    => 'checkbox',
				'default' => false,
				'pro'     => true,
			),
			'enable_search_redirects' => array(
				'id'      => 'enable_search_redirects',
				'name'    => esc_html__( 'Search redirects', 'better-search' ),
				'desc'    => esc_html__( 'Lets you send searches for chosen keywords straight to a specific post, page or URL. Configure the rules on the Redirects tab.', 'better-search' ),
				'type'    => 'checkbox',
				'default' => 1,
				'pro'     => true,
			),
			'enable_custom_tables'    => array(
				'id'      => 'enable_custom_tables',
				'name'    => esc_html__( 'Custom index tables (ECSI)', 'better-search' ),
				'desc'    => esc_html__( 'Enables the dedicated search index table subsystem, including the Tools tab reindexing and InnoDB conversion tools.', 'better-search' ),
				'type'    => 'checkbox',
				'default' => 1,
				'pro'     => true,
			),
			'enable_multisite_search' => array(
				'id'      => 'enable_multisite_search',
				'name'    => esc_html__( 'Multisite search', 'better-search' ),
				'desc'    => esc_html__( 'Enables cross-site search across multiple blogs in a WordPress Multisite network.', 'better-search' ),
				'type'    => 'checkbox',
				'default' => 1,
				'pro'     => true,
			),
			'enable_network_admin'    => array(
				'id'      => 'enable_network_admin',
				'name'    => esc_html__( 'Network admin dashboard & stats', 'better-search' ),
				'desc'    => esc_html__( 'Adds the network admin dashboard and statistics pages on Multisite installs.', 'better-search' ),
				'type'    => 'checkbox',
				'default' => 1,
				'pro'     => true,
			),
			'enable_chart_drilldown'  => array(
				'id'      => 'enable_chart_drilldown',
				'name'    => esc_html__( 'Dashboard chart drill-down', 'better-search' ),
				'desc'    => esc_html__( 'Lets you click a bar in the daily searches chart to view the top searches for that day.', 'better-search' ),
				'type'    => 'checkbox',
				'default' => 1,
				'pro'     => true,
			),
			'enable_cli'              => array(
				'id'      => 'enable_cli',
				'name'    => esc_html__( 'WP-CLI commands', 'better-search' ),
				'desc'    => esc_html__( 'Registers the bsearch WP-CLI commands.', 'better-search' ),
				'type'    => 'checkbox',
				'default' => 1,
				'pro'     => true,
			),
		);

		/**
		 * Filters the Features settings array
		 *
		 * @since 4.4.0
		 *
		 * @param array $settings Features settings array
		 */
		return apply_filters( self::$prefix . '_settings_features', $settings );
	}

	/**
	 * Retrieve the array of Performance settings
	 *
	 * @since 4.2.0
	 *
	 * @return array Performance settings array
	 */
	public static function settings_performance() {
		$custom_tables_desc = sprintf(
		/* translators: 1: Opening a tag, 2: Closing a tag */
			esc_html__( 'Efficient Content Storage and Indexing (ECSI) creates a dedicated database table optimized for related content queries. This enhances performance, particularly on sites with a large number of posts or high traffic. To create the ECSI tables, visit the %1$sTools tab%2$s.', 'better-search' ),
			'<a href="' . esc_url( admin_url( 'admin.php?page=bsearch_tools_page#bsearch-reindex-custom-tables' ) ) . '" target="_blank">',
			'</a>'
		);

		if ( is_admin() ) {
			$mysql_message = Helpers::get_database_compatibility_message();

			if ( $mysql_message ) {
				$custom_tables_desc .= '<br /><br /><span style="color: #9B0800;">' . $mysql_message . '</span>';
			}
		}

		$settings = array(
			'custom_tables_header' => array(
				'id'   => 'custom_tables_header',
				'name' => '<h3>' . esc_html__( 'Efficient Content Storage and Indexing (ECSI)', 'better-search' ) . '</h3>',
				'desc' => $custom_tables_desc,
				'type' => 'header',
			),
			'use_custom_tables'    => self::gate_field_to_feature(
				array(
					'id'      => 'use_custom_tables',
					'name'    => esc_html__( 'Use Custom Tables', 'better-search' ),
					'desc'    => esc_html__( 'Use dedicated custom tables for related posts queries. This can significantly improve performance on large sites with many posts.', 'better-search' ),
					'type'    => 'checkbox',
					'default' => false,
					'pro'     => true,
				),
				'custom_tables'
			),
			'optimization_header'  => array(
				'id'   => 'optimization_header',
				'name' => '<h3>' . esc_html__( 'Optimization', 'better-search' ) . '</h3>',
				'desc' => esc_html__( 'Settings for optimizing performance', 'better-search' ),
				'type' => 'header',
			),
			'cache'                => array(
				'id'      => 'cache',
				'name'    => esc_html__( 'Enable cache', 'better-search' ),
				'desc'    => esc_html__( 'If activated, Better Search will use the Transients API to cache the search results for 1 hour.', 'better-search' ),
				'type'    => 'checkbox',
				'default' => true,
			),
			'cache_time'           => array(
				'id'      => 'cache_time',
				'name'    => esc_html__( 'Time to cache', 'better-search' ),
				'desc'    => esc_html__( 'Enter the number of seconds to cache the output.', 'better-search' ),
				'type'    => 'text',
				'default' => HOUR_IN_SECONDS,
			),
			'max_execution_time'   => array(
				'id'      => 'max_execution_time',
				'name'    => esc_html__( 'Max Execution Time', 'better-search' ),
				'desc'    => esc_html__( 'Maximum time (in milliseconds) allowed for MySQL queries to execute. Setting to 0 disables this limit. If a query exceeds this time, Better Search will terminate it and display no results. Setting this value too low may prevent legitimate searches from completing.', 'better-search' ),
				'type'    => 'number',
				'default' => 3000,
				'min'     => 0,
				'step'    => 100,
				'pro'     => true,
			),
		);

		/**
		 * Filters the Performance settings array
		 *
		 * @since 4.0.0
		 *
		 * @param array $settings Performance settings array
		 */
		return apply_filters( self::$prefix . '_settings_performance', $settings );
	}

	/**
	 * Retrieve the array of Search settings
	 *
	 * @since 3.3.0
	 *
	 * @return array Search settings array
	 */
	public static function settings_search() {
		$settings = array(
			'search_config_header'      => array(
				'id'   => 'search_config_header',
				'name' => '<h3>' . esc_html__( 'Search Configuration', 'better-search' ) . '</h3>',
				'desc' => '',
				'type' => 'header',
			),
			'limit'                     => array(
				'id'      => 'limit',
				'name'    => esc_html__( 'Number of Search Results per page', 'better-search' ),
				'desc'    => esc_html__( 'Set the maximum number of search results displayed per page.', 'better-search' ),
				'type'    => 'number',
				'default' => '10',
				'size'    => 'small',
			),
			'post_types'                => array(
				'id'      => 'post_types',
				'name'    => esc_html__( 'Post types to include', 'better-search' ),
				'desc'    => esc_html__( 'Select which post types you want to include in the search results.', 'better-search' ),
				'type'    => 'posttypes',
				'default' => 'post,page',
			),
			'use_fulltext'              => array(
				'id'      => 'use_fulltext',
				'name'    => esc_html__( 'Enable MySQL FULLTEXT searching', 'better-search' ),
				'desc'    => esc_html__( 'Disabling this option will no longer give relevancy-based results.', 'better-search' ),
				'type'    => 'checkbox',
				'default' => true,
			),
			'min_char'                  => array(
				'id'      => 'min_char',
				'name'    => esc_html__( 'Minimum characters', 'better-search' ),
				'desc'    => esc_html__( 'Minimum characters required for a fulltext search. If the search term has fewer characters, a LIKE search will be performed instead. Live search also waits for this many characters before it sends a request.', 'better-search' ),
				'type'    => 'number',
				'default' => '4',
				'size'    => 'small',
				'min'     => 4,
				'pro'     => true,
			),
			'boolean_mode'              => array(
				'id'      => 'boolean_mode',
				'name'    => esc_html__( 'Activate BOOLEAN mode', 'better-search' ),
				/* translators: 1: Opening anchor tag, 2: Closing anchor tag, */
				'desc'    => sprintf( esc_html__( 'Limits relevancy matches but removes several limitations of NATURAL LANGUAGE mode. %1$sCheck the mySQL docs for further information on BOOLEAN indices%2$s', 'better-search' ), '<a href="https://dev.mysql.com/doc/refman/8.0/en/fulltext-boolean.html" target="_blank">', '</a>' ),
				'type'    => 'checkbox',
				'default' => false,
			),
			'enable_like_fallback'      => array(
				'id'      => 'enable_like_fallback',
				'name'    => esc_html__( 'Enable LIKE fallback', 'better-search' ),
				'desc'    => esc_html__( 'Enabling this option will perform a LIKE search when FULLTEXT returns zero results. This does not work with custom tables.', 'better-search' ),
				'type'    => 'checkbox',
				'default' => false,
				'pro'     => true,
			),
			'min_relevance'             => array(
				'id'      => 'min_relevance',
				'name'    => esc_html__( 'Minimum relevance percentage', 'better-search' ),
				'desc'    => esc_html__( 'The minimum relevance percentage required for a post to be included in the search results. This is a number between 0 and 100.', 'better-search' ),
				'type'    => 'number',
				'default' => '0',
				'size'    => 'small',
				'pro'     => true,
				'max'     => 100,
				'min'     => 0,
			),
			'fuzzy_header'              => array(
				'id'   => 'fuzzy_header',
				'name' => '<h3>' . esc_html__( 'Fuzzy search', 'better-search' ) . '</h3>',
				'desc' => '',
				'type' => 'header',
			),
			'fuzzy_search_level'        => self::gate_field_to_feature(
				array(
					'id'      => 'fuzzy_search_level',
					'name'    => esc_html__( 'Fuzzy search level', 'better-search' ),
					'desc'    => esc_html__( 'How loosely to match misspelled search terms; higher levels catch more typos but cost more to compute, so enable caching on high-traffic sites. Automatically disabled for queries using boolean operators (+, -, ~, >, <, *).', 'better-search' ),
					'type'    => 'select',
					'options' => array(
						'off'    => esc_html__( 'Off', 'better-search' ),
						'low'    => esc_html__( 'Low', 'better-search' ),
						'medium' => esc_html__( 'Medium', 'better-search' ),
						'high'   => esc_html__( 'High', 'better-search' ),
					),
					'default' => 'off',
					'pro'     => true,
				),
				'fuzzy_search'
			),
			'did_you_mean_min_searches' => self::gate_field_to_feature(
				array(
					'id'      => 'did_you_mean_min_searches',
					'name'    => esc_html__( 'Minimum searches to qualify as a suggestion', 'better-search' ),
					'desc'    => esc_html__( 'A term must have been searched at least this many times before it can be suggested as a correction.', 'better-search' ),
					'type'    => 'number',
					'default' => '3',
					'size'    => 'small',
					'min'     => 1,
					'pro'     => true,
				),
				'did_you_mean'
			),
			'did_you_mean_mode'         => self::gate_field_to_feature(
				array(
					'id'      => 'did_you_mean_mode',
					'name'    => esc_html__( '"Did you mean" mode', 'better-search' ),
					'desc'    => esc_html__( 'Suggest shows a "Did you mean" link but still displays the original (empty) results. Auto-correct transparently re-runs the search with the corrected term when it actually returns results, showing a link back to the original query.', 'better-search' ),
					'type'    => 'select',
					'options' => array(
						'suggest'     => esc_html__( 'Suggest ("Did you mean")', 'better-search' ),
						'autocorrect' => esc_html__( 'Auto-correct', 'better-search' ),
					),
					'default' => 'suggest',
					'pro'     => true,
				),
				'did_you_mean'
			),
			'did_you_mean_use_enchant'  => self::gate_field_to_feature(
				array(
					'id'       => 'did_you_mean_use_enchant',
					'name'     => esc_html__( 'Use enchant as a fallback', 'better-search' ),
					'desc'     => esc_html__( "Falls back to the server's enchant spellchecker if your search log and site content have no close match.", 'better-search' ),
					'type'     => 'checkbox',
					'default'  => false,
					'pro'      => true,
					'disabled' => ! function_exists( 'enchant_broker_init' ),
				),
				'did_you_mean'
			),
			'weighting_header'          => array(
				'id'   => 'weighting_header',
				'name' => '<h3>' . esc_html__( 'Weighting', 'better-search' ) . '</h3>',
				'desc' => '',
				'type' => 'header',
			),
			'weight_title'              => array(
				'id'      => 'weight_title',
				'name'    => esc_html__( 'Post title', 'better-search' ),
				'desc'    => esc_html__( 'Weight given to the post title in the relevance calculation. Set higher than Post content to prioritize title matches.', 'better-search' ),
				'type'    => 'number',
				'default' => '10',
				'size'    => 'small',
			),
			'weight_content'            => array(
				'id'      => 'weight_content',
				'name'    => esc_html__( 'Post content', 'better-search' ),
				'desc'    => esc_html__( 'The weight to give to the post content when calculating the relevance of the post.', 'better-search' ),
				'type'    => 'number',
				'default' => '1',
				'size'    => 'small',
			),
			'weight_excerpt'            => array(
				'id'      => 'weight_excerpt',
				'name'    => esc_html__( 'Post excerpt', 'better-search' ),
				'desc'    => esc_html__( 'The weight to give to the post excerpt when calculating the relevance of the post.', 'better-search' ),
				'type'    => 'number',
				'default' => 0,
				'min'     => '0',
				'size'    => 'small',
				'pro'     => true,
			),
			'weight_taxonomy_category'  => array(
				'id'      => 'weight_taxonomy_category',
				'name'    => esc_html__( 'Categories', 'better-search' ),
				'desc'    => esc_html__( 'Weight to give category matches when calculating relevance.', 'better-search' ),
				'type'    => 'number',
				'default' => 0,
				'min'     => '0',
				'size'    => 'small',
				'pro'     => true,
			),
			'weight_taxonomy_post_tag'  => array(
				'id'      => 'weight_taxonomy_post_tag',
				'name'    => esc_html__( 'Tags', 'better-search' ),
				'desc'    => esc_html__( 'Weight to give tag matches when calculating relevance.', 'better-search' ),
				'type'    => 'number',
				'default' => 0,
				'min'     => '0',
				'size'    => 'small',
				'pro'     => true,
			),
			'weight_taxonomy_default'   => array(
				'id'      => 'weight_taxonomy_default',
				'name'    => esc_html__( 'Default taxonomy weight', 'better-search' ),
				'desc'    => esc_html__( 'Weight to give other taxonomy matches when calculating relevance.', 'better-search' ),
				'type'    => 'number',
				'default' => 0,
				'min'     => '0',
				'size'    => 'small',
				'pro'     => true,
			),
			'weight_slug'               => array(
				'id'      => 'weight_slug',
				'name'    => esc_html__( 'Post slug', 'better-search' ),
				'desc'    => esc_html__( 'Score added when the post slug matches. Requires Search Post slug below. Unlike the title and content weights, this adds a flat score to any post whose slug matches.', 'better-search' ),
				'type'    => 'number',
				'default' => 0,
				'min'     => '0',
				'size'    => 'small',
				'pro'     => true,
			),
			'weight_meta'               => array(
				'id'      => 'weight_meta',
				'name'    => esc_html__( 'Meta fields', 'better-search' ),
				'desc'    => esc_html__( 'Score added when a meta value matches. Requires Search Meta below. Scoring meta matches adds a subquery for every candidate post, so leave this at 0 on sites with a large postmeta table.', 'better-search' ),
				'type'    => 'number',
				'default' => 0,
				'min'     => '0',
				'size'    => 'small',
				'pro'     => true,
			),
			'weight_authors'            => array(
				'id'      => 'weight_authors',
				'name'    => esc_html__( 'Authors', 'better-search' ),
				'desc'    => esc_html__( 'Score added when the author name matches. Requires Search Authors below.', 'better-search' ),
				'type'    => 'number',
				'default' => 0,
				'min'     => '0',
				'size'    => 'small',
				'pro'     => true,
			),
			'weight_comments'           => array(
				'id'      => 'weight_comments',
				'name'    => esc_html__( 'Comments', 'better-search' ),
				'desc'    => esc_html__( 'Score added when a comment matches. Requires Search Comments below. Scoring comment matches adds a subquery for every candidate post, so leave this at 0 on sites with a large comments table.', 'better-search' ),
				'type'    => 'number',
				'default' => 0,
				'min'     => '0',
				'size'    => 'small',
				'pro'     => true,
			),
			'weight_recency'            => array(
				'id'       => 'weight_recency',
				'name'     => esc_html__( 'Recency boost (%)', 'better-search' ),
				'desc'     => self::recency_field_desc( esc_html__( 'Blend post age into the ranking. 0 ranks purely by relevance. Raise it to favor fresher content: at a high enough boost a newer result with lower relevance will outrank an older, more relevant one. A strongly relevant old result can still outrank a weakly relevant new one, so raise the boost to favor freshness and raise the half-life below to keep older content competitive for longer. Relevance percentages and the minimum relevance filter keep using the unboosted score.', 'better-search' ) ),
				'type'     => 'number',
				'default'  => 0,
				'min'      => '0',
				'max'      => '200',
				'size'     => 'small',
				'pro'      => true,
				'disabled' => Helpers::is_sqlite(),
			),
			'recency_halflife'          => array(
				'id'       => 'recency_halflife',
				'name'     => esc_html__( 'Recency half-life (days)', 'better-search' ),
				'desc'     => self::recency_field_desc( esc_html__( 'Post age at which half of the recency boost has decayed. Larger values keep older content competitive for longer. Minimum 1 day. Values below 7 days recalculate hourly instead of daily.', 'better-search' ) ),
				'type'     => 'number',
				'default'  => 180,
				'min'      => '1',
				'max'      => '36500',
				'size'     => 'small',
				'pro'      => true,
				'disabled' => Helpers::is_sqlite(),
			),
			'use_precomputed_tax_score' => self::gate_field_to_feature(
				array(
					'id'      => 'use_precomputed_tax_score',
					'name'    => esc_html__( 'Use precomputed taxonomy score', 'better-search' ),
					'desc'    => esc_html__( 'Enable to use precomputed taxonomy score for relevance calculation. This can improve performance but will ignore the above weights for taxonomies when running live queries.', 'better-search' ),
					'type'    => 'checkbox',
					'default' => false,
					'pro'     => true,
				),
				'custom_tables'
			),
			'inclusion_header'          => array(
				'id'   => 'inclusion_header',
				'name' => '<h3>' . esc_html__( 'Inclusion options', 'better-search' ) . '</h3>',
				'desc' => esc_html__( 'These options control which parts of posts are searched explicitly irrespective of the weight settings above.', 'better-search' ),
				'type' => 'header',
			),
			'search_slug'               => array(
				'id'      => 'search_slug',
				'name'    => esc_html__( 'Search Post slug', 'better-search' ),
				'desc'    => esc_html__( 'Select to search the post slug.', 'better-search' ),
				'type'    => 'checkbox',
				'default' => false,
				'pro'     => true,
			),
			'search_excerpt'            => array(
				'id'      => 'search_excerpt',
				'name'    => esc_html__( 'Search Excerpt', 'better-search' ),
				'desc'    => esc_html__( 'Select to search the post excerpt.', 'better-search' ),
				'type'    => 'checkbox',
				'default' => true,
			),
			'search_taxonomies'         => array(
				'id'      => 'search_taxonomies',
				'name'    => esc_html__( 'Search Taxonomies', 'better-search' ),
				'desc'    => esc_html__( 'Select to include posts where all taxonomies match the search term(s). This includes categories, tags and custom post types.', 'better-search' ),
				'type'    => 'checkbox',
				'default' => false,
			),
			'search_meta'               => array(
				'id'      => 'search_meta',
				'name'    => esc_html__( 'Search Meta', 'better-search' ),
				'desc'    => esc_html__( 'Select to include posts where meta values match the search term(s).', 'better-search' ),
				'type'    => 'checkbox',
				'default' => false,
			),
			'search_authors'            => array(
				'id'      => 'search_authors',
				'name'    => esc_html__( 'Search Authors', 'better-search' ),
				'desc'    => esc_html__( 'Select to include posts from authors that match the search term(s).', 'better-search' ),
				'type'    => 'checkbox',
				'default' => false,
			),
			'search_comments'           => array(
				'id'      => 'search_comments',
				'name'    => esc_html__( 'Search Comments', 'better-search' ),
				'desc'    => esc_html__( 'Select to include posts where comments include the search term(s).', 'better-search' ),
				'type'    => 'checkbox',
				'default' => false,
			),
			'include_header'            => array(
				'id'   => 'include_header',
				'name' => '<h3>' . esc_html__( 'Inclusion options', 'better-search' ) . '</h3>',
				'desc' => esc_html__( 'These options restrict search results to the selected terms. Leave blank to search everything.', 'better-search' ),
				'type' => 'header',
			),
			'include_cat_slugs'         => array(
				'id'               => 'include_cat_slugs',
				'name'             => esc_html__( 'Only include Categories', 'better-search' ),
				'desc'             => esc_html__( 'The field above has an autocomplete. Start typing in the starting letters, and it will prompt you with options. This field requires a specific format as displayed by the autocomplete.', 'better-search' ),
				'type'             => 'csv',
				'default'          => '',
				'size'             => 'large',
				'field_class'      => 'ts_autocomplete',
				'field_attributes' => self::get_taxonomy_search_field_attributes( 'category' ),
			),
			'exclude_header'            => array(
				'id'   => 'exclude_header',
				'name' => '<h3>' . esc_html__( 'Exclusion options', 'better-search' ) . '</h3>',
				'desc' => esc_html__( 'These options control which posts are excluded from search results.', 'better-search' ),
				'type' => 'header',
			),
			'exclude_protected_posts'   => array(
				'id'      => 'exclude_protected_posts',
				'name'    => esc_html__( 'Exclude password protected posts', 'better-search' ),
				'desc'    => esc_html__( 'Enabling this option will remove password protected posts from the search results', 'better-search' ),
				'type'    => 'checkbox',
				'default' => true,
			),
			'exclude_front_page'        => array(
				'id'      => 'exclude_front_page',
				'name'    => esc_html__( 'Exclude Front page', 'better-search' ),
				'desc'    => esc_html__( 'If you have designated a specific page for your Front page via Settings > Reading, enable this option to exclude it from appearing in the search results.', 'better-search' ),
				'type'    => 'checkbox',
				'default' => false,
				'pro'     => true,
			),
			'exclude_posts_page'        => array(
				'id'      => 'exclude_posts_page',
				'name'    => esc_html__( 'Exclude Posts page', 'better-search' ),
				'desc'    => esc_html__( 'If you have designated a specific page for your Posts page via Settings > Reading, enable this option to exclude it from appearing in the search results.', 'better-search' ),
				'type'    => 'checkbox',
				'default' => false,
				'pro'     => true,
			),
			'exclude_post_ids'          => array(
				'id'      => 'exclude_post_ids',
				'name'    => esc_html__( 'Exclude post IDs', 'better-search' ),
				'desc'    => esc_html__( 'Enter a comma separated list of post/page/custom post type IDs e.g. 188,1024,50', 'better-search' ),
				'type'    => 'numbercsv',
				'default' => '',
			),
			'exclude_cat_slugs'         => array(
				'id'               => 'exclude_cat_slugs',
				'name'             => esc_html__( 'Exclude Categories', 'better-search' ),
				'desc'             => esc_html__( 'The field above has an autocomplete. Start typing in the starting letters, and it will prompt you with options. This field requires a specific format as displayed by the autocomplete.', 'better-search' ),
				'type'             => 'csv',
				'default'          => '',
				'size'             => 'large',
				'field_class'      => 'ts_autocomplete',
				'field_attributes' => self::get_taxonomy_search_field_attributes( 'category' ),
			),
			'banned_header'             => array(
				'id'   => 'banned_header',
				'name' => '<h3>' . esc_html__( 'Banned words options', 'better-search' ) . '</h3>',
				'desc' => esc_html__( 'These options control which words are filtered out of search results.', 'better-search' ),
				'type' => 'header',
			),
			'badwords'                  => array(
				'id'      => 'badwords',
				'name'    => esc_html__( 'Filter these words', 'better-search' ),
				'desc'    => esc_html__( 'Words in this list will be stripped out of the search results. Enter these as a comma-separated list. Use * as a wildcard for any run of letters or digits, e.g. spam* also matches spammer.', 'better-search' ),
				'type'    => 'textarea',
				'default' => implode( ',', self::get_badwords() ),
			),
			'banned_whole_words'        => array(
				'id'      => 'banned_whole_words',
				'name'    => esc_html__( 'Match whole words only', 'better-search' ),
				'desc'    => esc_html__( 'When enabled, banned words must match as complete words (e.g. blocks "grow" but not "grown"). When disabled, they can also match inside longer words.', 'better-search' ),
				'type'    => 'checkbox',
				'default' => true,
			),
			'banned_stop_search'        => array(
				'id'      => 'banned_stop_search',
				'name'    => esc_html__( 'Block searches containing banned words', 'better-search' ),
				'desc'    => esc_html__( 'When enabled, if the search query contains any banned words, Better Search will stop and return no results.', 'better-search' ),
				'type'    => 'checkbox',
				'default' => false,
			),
		);

		/**
		 * Filters the Counter settings array
		 *
		 * @since 2.5.0
		 *
		 * @param array $settings Counter settings array
		 */
		return apply_filters( self::$prefix . '_settings_counter', $settings );
	}


	/**
	 * Retrieve the array of Redirects settings
	 *
	 * @since 4.4.0
	 *
	 * @return array Redirects settings array
	 */
	public static function settings_redirects() {
		$settings = array(
			'search_redirects_header' => array(
				'id'   => 'search_redirects_header',
				'name' => '<h3>' . esc_html__( 'Search Redirects', 'better-search' ) . '</h3>',
				'desc' => esc_html__( 'Send searches for specific keywords straight to a post, page or URL instead of showing the results page. Redirected searches are still recorded in your search statistics.', 'better-search' ),
				'type' => 'header',
			),
			'search_redirects'        => self::gate_field_to_feature(
				array(
					'id'                => 'search_redirects',
					'name'              => esc_html__( 'Redirect rules', 'better-search' ),
					'desc'              => esc_html__( 'Rules are checked in order, with exact matches taking priority over wildcard matches, and wildcard matches over "contains" matches. Matching ignores case, leading and trailing spaces, and repeated spaces. The same keyword may appear in more than one rule; the first rule that matches wins, so put the rule you want to take precedence higher up the list. Add bsearch_no_redirect=1 to a search URL to see the results page instead; this works for administrators only.', 'better-search' ),
					'type'              => 'repeater',
					'default'           => array(),
					'pro'               => true,
					'live_update_field' => 'keywords',
					'new_item_text'     => esc_html__( 'New redirect', 'better-search' ),
					'add_button_text'   => esc_html__( 'Add redirect', 'better-search' ),
					'required_one_of'   => array( 'destination_post', 'destination_url' ),
					'fields'            => array(
						'keywords'         => array(
							'id'       => 'keywords',
							'name'     => esc_html__( 'Keywords', 'better-search' ),
							'desc'     => esc_html__( 'Comma-separated list of search terms that trigger this redirect. e.g. support, help, contact us', 'better-search' ) . '. ' . esc_html__( 'With the wildcard match type, * stands for any characters, so help* matches "help me" and *help* matches "please help me".', 'better-search' ),
							'type'     => 'csv',
							'required' => true,
							'default'  => '',
							'size'     => 'large',
						),
						'destination_post' => array(
							'id'      => 'destination_post',
							'name'    => esc_html__( 'Send visitors to this post or page', 'better-search' ),
							'desc'    => esc_html__( 'Enter the ID of the post or page. You can see it in the address bar while editing it, as post=123. The post must be published and not password protected. Leave this blank to use the URL below instead.', 'better-search' ),
							'type'    => 'postids',
							'default' => '',
							'size'    => 'small',
						),
						'destination_url'  => array(
							'id'      => 'destination_url',
							'name'    => esc_html__( 'Or send them to this URL', 'better-search' ),
							'desc'    => esc_html__( 'Only used when the post or page above is blank. Enter a full address such as https://example.com/help/, or a path on this site such as /contact/.', 'better-search' ),
							'type'    => 'url',
							'default' => '',
							'size'    => 'large',
						),
						'match_type'       => array(
							'id'      => 'match_type',
							'name'    => esc_html__( 'Match type', 'better-search' ),
							'desc'    => esc_html__( 'Exact matches the whole search phrase. Wildcard matches the whole search phrase with * standing for any characters. Contains matches when the keyword appears anywhere in the search phrase.', 'better-search' ),
							'type'    => 'select',
							'default' => 'exact',
							'options' => array(
								'exact'    => esc_html__( 'Exact match', 'better-search' ),
								'wildcard' => esc_html__( 'Wildcard (*)', 'better-search' ),
								'contains' => esc_html__( 'Contains', 'better-search' ),
							),
						),
						'redirect_type'    => array(
							'id'      => 'redirect_type',
							'name'    => esc_html__( 'Redirect type', 'better-search' ),
							'desc'    => esc_html__( 'Use a temporary redirect unless you are certain the rule is permanent, because browsers cache permanent redirects aggressively.', 'better-search' ),
							'type'    => 'select',
							'default' => '302',
							'options' => array(
								'302' => esc_html__( '302 - Temporary', 'better-search' ),
								'301' => esc_html__( '301 - Permanent', 'better-search' ),
							),
						),
						'enabled'          => array(
							'id'      => 'enabled',
							'name'    => esc_html__( 'Enabled', 'better-search' ),
							'desc'    => esc_html__( 'Uncheck to switch this rule off without deleting it.', 'better-search' ),
							'type'    => 'checkbox',
							'default' => 1,
						),
					),
				),
				'search_redirects'
			),
		);

		/**
		 * Filters the Redirects settings array
		 *
		 * @since 4.4.0
		 *
		 * @param array $settings Redirects settings array
		 */
		return apply_filters( self::$prefix . '_settings_redirects', $settings );
	}


	/**
	 * Retrieve the array of Heatmap settings
	 *
	 * @since 3.3.0
	 *
	 * @return array Heatmap settings array
	 */
	public static function settings_heatmap() {
		$settings = array(
			'include_heatmap'  => array(
				'id'      => 'include_heatmap',
				'name'    => esc_html__( 'Include heatmap on the search results', 'better-search' ),
				'desc'    => esc_html__( 'This option will display the heatmaps at the bottom of the search results page. Display popular searches to your visitors. Does not apply when Seamless mode is enabled.', 'better-search' ),
				'type'    => 'checkbox',
				'default' => false,
			),
			'title'            => array(
				'id'      => 'title',
				'name'    => esc_html__( 'Heading of Overall Popular Searches', 'better-search' ),
				'desc'    => esc_html__( 'Displayed before the list of the searches as a the master heading', 'better-search' ),
				'type'    => 'text',
				'default' => '<h3>' . esc_html__( 'Popular searches:', 'better-search' ) . '</h3>',
				'size'    => 'large',
			),
			'title_daily'      => array(
				'id'      => 'title_daily',
				'name'    => esc_html__( 'Heading of Daily Popular Searches', 'better-search' ),
				'desc'    => esc_html__( 'Displayed before the list of the searches as a the master heading', 'better-search' ),
				'type'    => 'text',
				'default' => '<h3>' . esc_html__( 'Currently trending searches:', 'better-search' ) . '</h3>',
				'size'    => 'large',
			),
			'daily_range'      => array(
				'id'      => 'daily_range',
				'name'    => esc_html__( 'Currently trending should contain searches of how many days?', 'better-search' ),
				'desc'    => esc_html__( 'This settings allows you to change the number of days for the currently trending heatmap. This used to be called Daily popular in previous versions.', 'better-search' ),
				'type'    => 'number',
				'default' => '7',
				'size'    => 'small',
			),
			'heatmap_limit'    => array(
				'id'      => 'heatmap_limit',
				'name'    => esc_html__( 'Number of search terms to display', 'better-search' ),
				'desc'    => '',
				'type'    => 'number',
				'default' => '20',
				'size'    => 'small',
			),
			'heatmap_smallest' => array(
				'id'      => 'heatmap_smallest',
				'name'    => esc_html__( 'Font size of least popular search term', 'better-search' ),
				'desc'    => '',
				'type'    => 'number',
				'default' => '10',
				'size'    => 'small',
			),
			'heatmap_largest'  => array(
				'id'      => 'heatmap_largest',
				'name'    => esc_html__( 'Font size of most popular search term', 'better-search' ),
				'desc'    => '',
				'type'    => 'number',
				'default' => '20',
				'size'    => 'small',
			),
			'heatmap_cold'     => array(
				'id'               => 'heatmap_cold',
				'name'             => esc_html__( 'Color of least popular search term', 'better-search' ),
				'desc'             => '',
				'type'             => 'color',
				'default'          => '#cccccc',
				'field_class'      => 'color-field',
				'field_attributes' => array(
					'data-default-color' => '#cccccc',
				),
			),
			'heatmap_hot'      => array(
				'id'               => 'heatmap_hot',
				'name'             => esc_html__( 'Color of most popular search term', 'better-search' ),
				'desc'             => '',
				'type'             => 'color',
				'default'          => '#000000',
				'field_class'      => 'color-field',
				'field_attributes' => array(
					'data-default-color' => '#000000',
				),
			),
			'heatmap_before'   => array(
				'id'      => 'heatmap_before',
				'name'    => esc_html__( 'Text to include before each search term', 'better-search' ),
				'desc'    => '',
				'type'    => 'text',
				'default' => '',
			),
			'heatmap_after'    => array(
				'id'      => 'heatmap_after',
				'name'    => esc_html__( 'Text to include after each search term', 'better-search' ),
				'desc'    => '',
				'type'    => 'text',
				'default' => '&nbsp;',
			),
			'link_new_window'  => array(
				'id'      => 'link_new_window',
				'name'    => esc_html__( 'Open links in new window', 'better-search' ),
				'desc'    => '',
				'type'    => 'checkbox',
				'default' => false,
			),
			'link_nofollow'    => array(
				'id'      => 'link_nofollow',
				'name'    => esc_html__( 'Add nofollow to links', 'better-search' ),
				'desc'    => '',
				'type'    => 'checkbox',
				'default' => true,
			),
		);

		/**
		 * Filters the List settings array
		 *
		 * @since 2.5.0
		 *
		 * @param array $settings List settings array
		 */
		return apply_filters( self::$prefix . '_settings_list', $settings );
	}


	/**
	 * Retrieve the array of Output settings
	 *
	 * @since 3.3.0
	 *
	 * @return array Output settings array
	 */
	public static function settings_output() {
		$settings = array(
			'display_header'           => array(
				'id'   => 'display_header',
				'name' => '<h3>' . esc_html__( 'Display options', 'better-search' ) . '</h3>',
				'desc' => esc_html__( 'These settings allow you to customize the output of the search results page. Except for the highlight setting, these only apply when Seamless mode is off.', 'better-search' ),
				'type' => 'header',
			),
			'highlight'                => array(
				'id'      => 'highlight',
				'name'    => esc_html__( 'Highlight search terms', 'better-search' ),
				'desc'    => esc_html__( 'If enabled, the search terms are wrapped with the class "bsearch_highlight" on the search results page. The default stylesheet includes CSS to add some colour.', 'better-search' ),
				'type'    => 'checkbox',
				'default' => true,
			),
			'highlight_followed_links' => array(
				'id'      => 'highlight_followed_links',
				'name'    => esc_html__( 'Highlight followed links', 'better-search' ),
				'desc'    => esc_html__( 'If enabled, search terms are highlighted on posts/pages visited from the search results page. A JavaScript fallback ensures highlighting works even when the page is served from a full-page cache (e.g. LiteSpeed Cache).', 'better-search' ),
				'type'    => 'checkbox',
				'default' => true,
			),
			'include_thumb'            => array(
				'id'      => 'include_thumb',
				'name'    => esc_html__( 'Display thumbnail', 'better-search' ),
				'desc'    => '',
				'type'    => 'checkbox',
				'default' => true,
			),
			'display_relevance'        => array(
				'id'      => 'display_relevance',
				'name'    => esc_html__( 'Display relevance', 'better-search' ),
				'desc'    => '',
				'type'    => 'checkbox',
				'default' => true,
			),
			'display_post_type'        => array(
				'id'      => 'display_post_type',
				'name'    => esc_html__( 'Display post type', 'better-search' ),
				'desc'    => '',
				'type'    => 'checkbox',
				'default' => true,
			),
			'display_author'           => array(
				'id'      => 'display_author',
				'name'    => esc_html__( 'Display author', 'better-search' ),
				'desc'    => '',
				'type'    => 'checkbox',
				'default' => true,
			),
			'display_date'             => array(
				'id'      => 'display_date',
				'name'    => esc_html__( 'Display date', 'better-search' ),
				'desc'    => '',
				'type'    => 'checkbox',
				'default' => true,
			),
			'display_taxonomies'       => array(
				'id'      => 'display_taxonomies',
				'name'    => esc_html__( 'Display taxonomies', 'better-search' ),
				'desc'    => '',
				'type'    => 'checkbox',
				'default' => true,
			),
			'search_hint'              => array(
				'id'                => 'search_hint',
				'name'              => esc_html__( 'Search hint', 'better-search' ),
				'desc'              => esc_html__( 'Optional plain text shown below Better Search shortcode and widget forms. Try searching by title, name, or topic.', 'better-search' ),
				'type'              => 'text',
				'sanitize_callback' => static function ( $value ) {
					return is_scalar( $value ) ? sanitize_text_field( wp_unslash( (string) $value ) ) : '';
				},
				'default'           => '',
			),
			'styles_header'            => array(
				'id'   => 'styles_header',
				'name' => '<h3>' . esc_html__( 'Styles options', 'better-search' ) . '</h3>',
				'desc' => esc_html__( 'These settings only apply when Seamless mode is off.', 'better-search' ),
				'type' => 'header',
			),
			'excerpt_length'           => array(
				'id'      => 'excerpt_length',
				'name'    => esc_html__( 'Length of excerpt (in words)', 'better-search' ),
				'desc'    => '',
				'type'    => 'number',
				'default' => '100',
				'size'    => 'small',
			),
			'include_styles'           => array(
				'id'      => 'include_styles',
				'name'    => esc_html__( 'Include inbuilt styles', 'better-search' ),
				'desc'    => esc_html__( 'Uncheck this to disable this plugin from adding the inbuilt styles. You will need to add your own CSS styles if you disable this option', 'better-search' ),
				'type'    => 'checkbox',
				'default' => true,
			),
			'custom_css'               => array(
				'id'          => 'custom_css',
				'name'        => esc_html__( 'Custom CSS', 'better-search' ),
				/* translators: 1: Opening a tag, 2: Closing a tag, 3: Opening code tag, 4: Closing code tag. */
				'desc'        => sprintf( esc_html__( 'Do not include %3$sstyle%4$s tags. Check out the %1$sFAQ%2$s for available CSS classes to style.', 'better-search' ), '<a href="' . esc_url( 'https://wordpress.org/plugins/better-search/faq/' ) . '" target="_blank">', '</a>', '<code>', '</code>' ),
				'type'        => 'css',
				'default'     => '',
				'field_class' => 'codemirror_css',
			),
		);

		/**
		 * Filters the Output settings array
		 *
		 * @since 2.5.0
		 *
		 * @param array $settings Output settings array
		 */
		return apply_filters( self::$prefix . '_settings_output', $settings );
	}


	/**
	 * Get badwords to filter.
	 *
	 * @since 2.2.0
	 *
	 * @return array Array containing bad words to filter
	 */
	public static function get_badwords() {

		$badwords = array(
			'anal',
			'anus',
			'bastard',
			'beastiality',
			'bestiality',
			'bewb',
			'bitch',
			'blow',
			'blumpkin',
			'boob',
			'cawk',
			'cock',
			'choad',
			'cooter',
			'cornhole',
			'cum',
			'cunt',
			'dick',
			'dildo',
			'dong',
			'dyke',
			'douche',
			'fag',
			'faggot',
			'fart',
			'foreskin',
			'fuck',
			'fuk',
			'gangbang',
			'gook',
			'handjob',
			'homo',
			'honkey',
			'humping',
			'jiz',
			'jizz',
			'kike',
			'kunt',
			'labia',
			'muff',
			'nigger',
			'nutsack',
			'pen1s',
			'penis',
			'piss',
			'poon',
			'poop',
			'porn',
			'punani',
			'pussy',
			'queef',
			'quim',
			'rimjob',
			'rape',
			'rectal',
			'rectum',
			'semen',
			'shit',
			'slut',
			'spick',
			'spoo',
			'spooge',
			'taint',
			'titty',
			'titties',
			'twat',
			'vagina',
			'vulva',
			'wank',
			'whore',
		);

		/**
		 * Filters bad words array.
		 *
		 * @since 2.2.0
		 *
		 * @param array $badwords Array containing bad words to filter.
		 */
		return apply_filters( self::$prefix . '_get_badwords', $badwords );
	}


	/**
	 * Adding WordPress plugin action links.
	 *
	 * @since 3.3.0
	 *
	 * @param  array $links Array of links.
	 * @return array
	 */
	public function plugin_actions_links( $links ) {

		return array_merge(
			array(
				'settings' => '<a href="' . admin_url( 'admin.php?page=' . $this->menu_slug ) . '">' . esc_html__( 'Settings', 'better-search' ) . '</a>',
			),
			$links
		);
	}

	/**
	 * Add meta links on Plugins page.
	 *
	 * @since 3.3.0
	 *
	 * @param  array  $links Array of Links.
	 * @param  string $file  Current file.
	 * @return array
	 */
	public function plugin_row_meta( $links, $file ) {

		if ( false !== strpos( $file, 'better-search.php' ) ) {
			$new_links = array(
				'support'    => '<a href = "https://wordpress.org/support/plugin/better-search">' . esc_html__( 'Support', 'better-search' ) . '</a>',
				'donate'     => '<a href = "https://wzn.io/donate-wz">' . esc_html__( 'Donate', 'better-search' ) . '</a>',
				'contribute' => '<a href = "https://github.com/WebberZone/better-search">' . esc_html__( 'Contribute', 'better-search' ) . '</a>',
			);

			$links = array_merge( $links, $new_links );
		}
		return $links;
	}

	/**
	 * Get the help sidebar content to display on the plugin settings page.
	 *
	 * @since 1.8.0
	 */
	public function get_help_sidebar() {
		$help_sidebar =
		/* translators: 1: Plugin support site link. */
		'<p>' . sprintf( __( 'For more information or how to get support visit the <a href="%s">support site</a>.', 'better-search' ), esc_url( 'https://webberzone.com/support/' ) ) . '</p>' .
		/* translators: 1: WordPress.org support forums link. */
		'<p>' . sprintf( __( 'Support queries should be posted in the <a href="%s">WordPress.org support forums</a>.', 'better-search' ), esc_url( 'https://wordpress.org/support/plugin/better-search' ) ) . '</p>' .
		'<p>' . sprintf(
		/* translators: 1: Github issues link, 2: Github plugin page link. */
			__( '<a href="%1$s">Post an issue</a> on <a href="%2$s">GitHub</a> (bug reports only).', 'better-search' ),
			esc_url( 'https://github.com/WebberZone/better-search/issues' ),
			esc_url( 'https://github.com/WebberZone/better-search' )
		) . '</p>';

		/**
		 * Filter to modify the help sidebar content.
		 *
		 * @since 3.3.0
		 *
		 * @param string $help_sidebar Help sidebar content.
		 */
		return apply_filters( self::$prefix . '_settings_help', $help_sidebar );
	}

	/**
	 * Get the help tabs to display on the plugin settings page.
	 *
	 * @since 3.3.0
	 */
	public function get_help_tabs() {
		$help_tabs = array(
			array(
				'id'      => 'bsearch-settings-general-help',
				'title'   => esc_html__( 'General', 'better-search' ),
				'content' =>
				'<p>' . __( 'This screen provides the basic settings for configuring Better Search.', 'better-search' ) . '</p>' .
				'<p>' . __( 'Enable tracking, seamless mode and the cache, configure basic tracker and uninstall settings.', 'better-search' ) . '</p>',
			),
			array(
				'id'      => 'bsearch-settings-search',
				'title'   => __( 'Search', 'better-search' ),
				'content' =>
				'<p>' . __( 'This screen provides settings to tweak the search algorithm.', 'better-search' ) . '</p>' .
									'<p>' . __( 'Configure number of search results, enable FULLTEXT and BOOLEAN mode, tweak the weight of title and content and block words.', 'better-search' ) . '</p>',
			),
			array(
				'id'      => 'bsearch-settings-heatmap',
				'title'   => __( 'Heatmap', 'better-search' ),
				'content' =>
				'<p>' . __( 'This screen provides settings to tweak the output of the search heatmap to display popular searches.', 'better-search' ) . '</p>' .
									'<p>' . __( 'Configure title of the searches, period of trending searches, color and font sizes of the heatmap.', 'better-search' ) . '</p>',
			),
			array(
				'id'      => 'bsearch-settings-styles',
				'title'   => __( 'Styles', 'better-search' ),
				'content' =>
				'<p>' . __( 'This screen provides options to control the look and feel of the search page.', 'better-search' ) . '</p>' .
									'<p>' . __( 'Choose for default set of styles or add your own custom CSS to tweak the display of the search results page.', 'better-search' ) . '</p>',
			),
		);

		/**
		 * Filter to add more help tabs.
		 *
		 * @since 3.3.0
		 *
		 * @param array $help_tabs Associative array of help tabs.
		 */
		return apply_filters( self::$prefix . '_settings_help', $help_tabs );
	}


	/**
	 * Add footer text on the plugin page.
	 *
	 * @since 2.0.0
	 */
	public static function get_admin_footer_text() {
		return sprintf(
		/* translators: 1: Opening achor tag with Plugin page link, 2: Closing anchor tag, 3: Opening anchor tag with review link. */
			__( 'Thank you for using %1$sWebberZone Better_Search%2$s! Please %3$srate us%2$s on %3$sWordPress.org%2$s', 'better-search' ),
			'<a href="https://webberzone.com/plugins/better-search/" target="_blank">',
			'</a>',
			'<a href="https://wordpress.org/support/plugin/better-search/reviews/#new-post" target="_blank">'
		);
	}

	/**
	 * Enqueue scripts and styles.
	 *
	 * @since 4.0.0
	 *
	 * @param string $hook Current hook.
	 */
	public function admin_enqueue_scripts( $hook ) {

		if ( ! isset( $this->settings_api->settings_page ) || $hook !== $this->settings_api->settings_page ) {
			return;
		}

		wp_enqueue_script( 'better-search-admin-js' );
		wp_enqueue_style( 'better-search-admin-ui-css' );
		wp_enqueue_style( 'wp-spinner' );
		wp_localize_script(
			'better-search-admin-js',
			'bsearch_admin_data',
			array(
				'security' => wp_create_nonce( 'bsearch-admin' ),
				'strings'  => array(
					'confirm_message'      => esc_html__( 'Are you sure you want to clear the cache?', 'better-search' ),
					'fail_message'         => esc_html__( 'Failed to clear cache. Please try again.', 'better-search' ),
					'request_fail_message' => esc_html__( 'Request failed: ', 'better-search' ),
				),
			)
		);
	}

	/**
	 * Modify settings when they are being saved.
	 *
	 * @since 3.3.0
	 *
	 * @param  array $settings Settings array.
	 * @return array Sanitized settings array.
	 */
	public function change_settings_on_save( $settings ) {

		// Sanitize exclude_cat_slugs to save a new entry of exclude_categories.
		Settings\Settings_Sanitize::sanitize_tax_slugs( $settings, 'exclude_cat_slugs', 'exclude_categories' );

		// Sanitize include_cat_slugs to save a new entry of include_cat_ids.
		Settings\Settings_Sanitize::sanitize_tax_slugs( $settings, 'include_cat_slugs', 'include_cat_ids' );

		self::flag_incomplete_repeater_rows( $settings );

		// Both scopes: the custom-table path caches as site transients, the ordinary path as blog ones.
		\WebberZone\Better_Search\Util\Cache::delete_all();

		return $settings;
	}

	/**
	 * Warn about repeater rows that fail their own required-field rules.
	 *
	 * Runs across every registered repeater field (found via `type => 'repeater'` in
	 * get_registered_settings()), not just Search Redirects, so a repeater added later
	 * gets this validation for free - no per-field wiring needed. The rows are kept: a
	 * half-finished row is inert wherever it's consumed, and deleting the admin's
	 * typing to enforce that would be worse.
	 *
	 * @since 4.4.0
	 *
	 * @param  array $settings Sanitized settings.
	 * @return void
	 */
	public static function flag_incomplete_repeater_rows( $settings ) {
		foreach ( self::get_registered_settings() as $section_settings ) {
			foreach ( $section_settings as $field ) {
				if ( ! isset( $field['type'], $field['id'] ) || 'repeater' !== $field['type'] ) {
					continue;
				}

				if ( empty( $settings[ $field['id'] ] ) || ! is_array( $settings[ $field['id'] ] ) ) {
					continue;
				}

				$incomplete_rows = Settings\Settings_Sanitize::get_incomplete_repeater_rows( $settings[ $field['id'] ], $field );

				foreach ( $incomplete_rows as $index => $issue ) {
					add_settings_error( self::$prefix . '-notices', '', self::get_incomplete_repeater_row_message( $field, $index, $issue ), 'error' );
				}
			}
		}
	}

	/**
	 * Build the admin notice for one incomplete repeater row.
	 *
	 * @since 4.4.0
	 *
	 * @param  array $field Repeater field configuration.
	 * @param  int   $index Row position, zero-based.
	 * @param  array $issue Issue data from Settings_Sanitize::get_incomplete_repeater_rows().
	 * @return string Message.
	 */
	private static function get_incomplete_repeater_row_message( array $field, $index, array $issue ) {
		$subfields  = ! empty( $field['fields'] ) && is_array( $field['fields'] ) ? $field['fields'] : array();
		$field_name = wp_strip_all_tags( (string) ( $field['name'] ?? '' ) );

		$labels = array();
		foreach ( $subfields as $subfield_id => $subfield ) {
			$labels[ $subfield['id'] ?? $subfield_id ] = wp_strip_all_tags( (string) ( $subfield['name'] ?? '' ) );
		}

		$label_of_id = static function ( $subfield_id ) use ( $labels ) {
			return empty( $labels[ $subfield_id ] ) ? $subfield_id : $labels[ $subfield_id ];
		};

		if ( ! empty( $issue['missing'] ) ) {
			return sprintf(
			/* translators: 1: repeater field name, 2: row position, 3: comma-separated list of missing subfield names. */
				__( '%1$s row %2$d is missing %3$s, so it will be ignored.', 'better-search' ),
				$field_name,
				$index + 1,
				implode( ', ', array_map( $label_of_id, $issue['missing'] ) )
			);
		}

		return sprintf(
		/* translators: 1: repeater field name, 2: row position, 3: comma/or-separated list of alternative subfield names. */
			__( '%1$s row %2$d needs at least one of %3$s, so it will be ignored.', 'better-search' ),
			$field_name,
			$index + 1,
			implode( ' or ', array_map( $label_of_id, $issue['missing_one_of'] ) )
		);
	}

	/**
	 * Updated the settings fields to display a pro version link.
	 *
	 * @param  string $output Settings field HTML.
	 * @param  array  $args   Settings field arguments.
	 * @return string Updated HTML.
	 */
	public static function after_setting_output( $output, $args ) {
		if ( isset( $args['pro'] ) && $args['pro'] ) {
			$output .= sprintf(
				'<a class="bsearch_button bsearch_button_gold" target="_blank" href="%s" title="%s">%s</a>',
				esc_url( bsearch_freemius()->get_upgrade_url() ),
				esc_attr__( 'Upgrade to Pro', 'better-search' ),
				esc_html__( 'Upgrade to Pro', 'better-search' )
			);
		}

		return $output;
	}

	/**
	 * Add a button to the settings page to start the settings wizard.
	 *
	 * @since 4.2.0
	 */
	public function add_wizard_button() {
		printf(
			'<br /><a aria-label="%s" class="button button-secondary" href="%s" title="%s" style="margin-top: 10px;">%s</a>',
			esc_attr__( 'Start Settings Wizard', 'better-search' ),
			esc_url( admin_url( 'admin.php?page=bsearch_wizard' ) ),
			esc_attr__( 'Start Settings Wizard', 'better-search' ),
			esc_html__( 'Start Settings Wizard', 'better-search' )
		);
	}

	/**
	 * AJAX handler for Tom Select taxonomy search.
	 *
	 * @since 4.2.0
	 *
	 * @return void
	 */
	public static function taxonomy_search_tom_select() {
		// Verify nonce.
		if ( ! isset( $_REQUEST['nonce'] ) ) {
			wp_send_json_error( array( 'message' => 'Missing nonce' ) );
		}

		$nonce_valid = wp_verify_nonce( sanitize_key( $_REQUEST['nonce'] ), self::$prefix . '_taxonomy_search_tom_select' );

		if ( ! $nonce_valid ) {
			wp_send_json_error(
				array(
					'message'         => 'Invalid nonce',
					'received_nonce'  => sanitize_key( $_REQUEST['nonce'] ),
					'expected_action' => self::$prefix . '_taxonomy_search_tom_select',
				)
			);
		}

		if ( ! isset( $_REQUEST['endpoint'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			wp_send_json_error( 'Missing endpoint' );
		}

		$endpoint = sanitize_key( $_REQUEST['endpoint'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$search_term = isset( $_REQUEST['q'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['q'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$comma = _x( ',', 'tag delimiter', 'better-search' );
		if ( ',' !== $comma ) {
			$search_term = str_replace( $comma, ',', $search_term );
		}
		if ( false !== strpos( $search_term, ',' ) ) {
			$search_term = explode( ',', $search_term );
			$search_term = $search_term[ count( $search_term ) - 1 ];
		}
		$search_term = trim( $search_term, " \t\n\r\0\x0B" );

		if ( 'public_taxonomies' === $endpoint ) {
			$taxonomies = (array) get_taxonomies( array( 'public' => true ), 'objects' );
			$taxonomy   = array();
			$tax        = null;

			foreach ( $taxonomies as $taxonomy_object ) {
				if ( empty( $taxonomy_object->cap->assign_terms ) ) {
					continue;
				}

				if ( ! current_user_can( $taxonomy_object->cap->assign_terms ) ) {
					continue;
				}

				$taxonomy[] = $taxonomy_object->name;
			}

			if ( empty( $taxonomy ) ) {
				wp_send_json_success( array() );
			}

			$tax = get_taxonomy( $taxonomy[0] );
		} else {
			$taxonomy = $endpoint;
			$tax      = get_taxonomy( $taxonomy );

			if ( ! $tax ) {
				wp_send_json_error( 'Invalid taxonomy' );
			}

			if ( ! current_user_can( $tax->cap->assign_terms ) ) {
				wp_send_json_error( 'Insufficient permissions' );
			}
		}

		/**
		* This filter has been defined in /wp-admin/includes/ajax-actions.php
*/
		$term_search_min_chars = (int) apply_filters( 'term_search_min_chars', 2, $tax, $search_term );

		/*
		* Require $term_search_min_chars chars for matching (default: 2)
		* ensure it's a non-negative, non-zero integer.
		*/
		if ( ( 0 === $term_search_min_chars ) || ( strlen( $search_term ) < $term_search_min_chars ) ) {
			wp_send_json_success( array() );
		}

		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'name__like' => $search_term,
				'orderby'    => 'name',
				'order'      => 'ASC',
				'number'     => 20,
				'hide_empty' => false,
			)
		);

		$results = array();
		foreach ( (array) $terms as $term ) {
			$formatted_string = "{$term->name} ({$term->taxonomy}:{$term->term_taxonomy_id})";
			$results[]        = array(
				'value' => $formatted_string,
				'text'  => $term->name,
			);
		}

		wp_send_json_success( $results );
	}

	/**
	 * Get field attributes for Tom Select taxonomy search fields.
	 *
	 * @since 4.2.0
	 * @since 4.5.0 Made public so Pro can swap the endpoint to all public taxonomies.
	 *
	 * @param  string $taxonomy  The taxonomy to search.
	 * @param  array  $ts_config Optional Tom Select configuration.
	 * @return array Field attributes array.
	 */
	public static function get_taxonomy_search_field_attributes( $taxonomy, $ts_config = array() ) {
		$attributes = array(
			'data-wp-prefix'   => strtoupper( (string) self::$prefix ),
			'data-wp-action'   => self::$prefix . '_taxonomy_search_tom_select',
			'data-wp-nonce'    => wp_create_nonce( self::$prefix . '_taxonomy_search_tom_select' ),
			'data-wp-endpoint' => $taxonomy,
		);

		if ( ! empty( $ts_config ) ) {
			$attributes['data-wp-ts-config'] = wp_json_encode( $ts_config );
		}

		return $attributes;
	}

	/**
	 * Get field attributes for Tom Select meta key search fields.
	 *
	 * @since 4.2.0
	 *
	 * @param  array $ts_config Optional Tom Select configuration.
	 * @return array Field attributes array.
	 */
	private static function get_meta_keys_search_field_attributes( $ts_config = array() ) {
		$attributes = array(
			'data-wp-prefix'   => strtoupper( (string) self::$prefix ),
			'data-wp-action'   => self::$prefix . '_taxonomy_search_tom_select',
			'data-wp-nonce'    => wp_create_nonce( self::$prefix . '_taxonomy_search_tom_select' ),
			'data-wp-endpoint' => 'meta_keys',
		);

		if ( ! empty( $ts_config ) ) {
			$attributes['data-ts-config'] = wp_json_encode( $ts_config );
		}

		return $attributes;
	}
}
