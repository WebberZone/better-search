<?php
/**
 * Main plugin class.
 *
 * @package WebberZone\Better_Search
 */

namespace WebberZone\Better_Search;

use WebberZone\Better_Search\Util\Hook_Registry;

if ( ! defined( 'WPINC' ) ) {
	exit;
}
/**
 * Main plugin class.
 *
 * @since 3.3.0
 */
final class Main {
	/**
	 * The single instance of the class.
	 *
	 * @var Main
	 */
	private static ?self $instance = null;

	/**
	 * Admin.
	 *
	 * @since 3.3.0
	 *
	 * @var Admin\Admin|null
	 */
	public ?Admin\Admin $admin = null;

	/**
	 * Network Admin class object.
	 *
	 * @since 4.2.0
	 *
	 * @var Admin\Network\Admin|null
	 */
	public ?Admin\Network\Admin $network_admin = null;

	/**
	 * Shortcodes.
	 *
	 * @since 3.3.0
	 *
	 * @var Frontend\Shortcodes
	 */
	public Frontend\Shortcodes $shortcodes;

	/**
	 * Tracker.
	 *
	 * @since 3.3.0
	 *
	 * @var Tracker
	 */
	public Tracker $tracker;

	/**
	 * Styles.
	 *
	 * @since 3.3.0
	 *
	 * @var Frontend\Styles_Handler
	 */
	public Frontend\Styles_Handler $styles;

	/**
	 * Language Handler.
	 *
	 * @since 3.3.0
	 *
	 * @var Frontend\Language_Handler
	 */
	public Frontend\Language_Handler $language;

	/**
	 * Display.
	 *
	 * @since 3.3.0
	 *
	 * @var Frontend\Display
	 */
	public Frontend\Display $display;

	/**
	 * Live Search.
	 *
	 * @since 4.0.0
	 *
	 * @var Frontend\Live_Search
	 */
	public Frontend\Live_Search $live_search;

	/**
	 * Template Handler.
	 *
	 * @since 4.0.0
	 *
	 * @var Frontend\Template_Handler
	 */
	public Frontend\Template_Handler $template_handler;

	/**
	 * Abilities API.
	 *
	 * @since 4.5.0
	 *
	 * @var Abilities
	 */
	public ?Abilities $abilities = null;

	/**
	 * Pro modules.
	 *
	 * @since 4.0.0
	 *
	 * @var Pro\Pro|null
	 */
	public ?Pro\Pro $pro = null;

	/**
	 * Gets the instance of the class.
	 *
	 * @since 3.3.0
	 *
	 * @return Main
	 */
	public static function get_instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->init();
		}

		return self::$instance;
	}

	/**
	 * A dummy constructor.
	 *
	 * @since 3.3.0
	 */
	private function __construct() {
		// Do nothing.
	}

	/**
	 * Initializes the plugin.
	 *
	 * @since 3.3.0
	 */
	private function init(): void {
		if ( ! Hosted_Mode::enabled() ) {
			// Initialize components.
			$this->language         = new Frontend\Language_Handler();
			$this->styles           = new Frontend\Styles_Handler();
			$this->tracker          = new Tracker();
			$this->shortcodes       = new Frontend\Shortcodes();
			$this->display          = new Frontend\Display();
			$this->live_search      = new Frontend\Live_Search();
			$this->template_handler = new Frontend\Template_Handler();
			if ( Feature_Manager::is_enabled( 'abilities_api' ) ) {
				$this->abilities = new Abilities();
			}

			new No_Results();

			if ( Feature_Manager::is_enabled( 'content_gaps' ) ) {
				Hook_Registry::add_filter( 'wpai_stats_providers', array( $this, 'register_wordpress_ai_stats_provider' ) );
				Hook_Registry::add_action( 'admin_init', array( $this, 'add_wordpress_ai_privacy_policy_content' ) );
			}

			// Load all hooks.
			new Hook_Loader();
		}

		// Initialize admin on init action to ensure translations are loaded.
		if ( ! Hosted_Mode::enabled() ) {
			Hook_Registry::add_action( 'init', array( $this, 'init_admin' ) );
		}
	}

	/**
	 * Registers Better Search ahead of Jetpack Stats for WordPress AI.
	 *
	 * @since 4.7.0
	 *
	 * @param array $providers Stats provider class names.
	 * @return array
	 */
	public function register_wordpress_ai_stats_provider( array $providers ): array {
		if ( ! Feature_Manager::is_enabled( 'content_gaps' ) || ! \bsearch_get_option( 'wpai_content_gap_stats' ) || ! interface_exists( \WordPress\AI\Stats\Stats_Provider_Interface::class ) ) {
			return $providers;
		}

		$jetpack_index = array_search( 'WordPress\AI\Stats\Providers\Jetpack_Stats_Provider', array_values( $providers ), true );
		array_splice( $providers, false === $jetpack_index ? count( $providers ) : $jetpack_index, 0, array( Integrations\WordPress_AI_Stats_Provider::class ) );

		return $providers;
	}

	/**
	 * Suggests privacy policy text for sites that opt in to WordPress AI.
	 *
	 * @since 4.7.0
	 */
	public function add_wordpress_ai_privacy_policy_content(): void {
		if ( ! \bsearch_get_option( 'wpai_content_gap_stats' ) || ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}

		wp_add_privacy_policy_content(
			__( 'Better Search and WordPress AI', 'better-search' ),
			'<p>' . esc_html__( 'When an administrator generates content ideas with WordPress AI, selected on-site search terms and their aggregate counts may be sent to the configured AI provider.', 'better-search' ) . '</p>'
		);
	}

	/**
	 * Initialize admin components.
	 *
	 * @since 4.2.0
	 */
	public function init_admin(): void {
		if ( is_admin() ) {
			$this->admin = new Admin\Admin();
			if ( is_multisite() ) {
				$this->network_admin = new Admin\Network\Admin();
			}
		}
	}
}
