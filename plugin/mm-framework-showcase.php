<?php
/**
 * Plugin Name:       Framework Showcase (Reference)
 * Description:       Sanitized reference plugin showing an OOP structure with a REST controller, a shortcode renderer, nonces, capability checks and output escaping.
 * Version:           0.1.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            William Worthy
 * License:           MIT
 * License URI:       https://opensource.org/licenses/MIT
 * Text Domain:       mm-framework-showcase
 *
 * @package MM_Framework_Showcase
 */

namespace MMFrameworkShowcase;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // No direct access.
}

const VERSION     = '0.1.0';
const OPTION_KEY  = 'mmfs_settings';
const TEXT_DOMAIN = 'mm-framework-showcase';
const CAPABILITY  = 'manage_options';

define( 'MMFS_PLUGIN_FILE', __FILE__ );
define( 'MMFS_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );

require_once MMFS_PLUGIN_DIR . 'includes/class-rest-controller.php';
require_once MMFS_PLUGIN_DIR . 'includes/class-shortcode-renderer.php';

/**
 * Composition root: wires services to WordPress hooks. No logic lives here.
 */
final class Plugin {

	/** @var Plugin|null */
	private static $instance = null;

	/** @var Rest_Controller */
	private $rest;

	/** @var Shortcode_Renderer */
	private $shortcodes;

	public static function instance(): Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		$this->rest       = new Rest_Controller();
		$this->shortcodes = new Shortcode_Renderer();
	}

	public function boot(): void {
		add_action( 'init', array( $this, 'load_textdomain' ) );
		add_action( 'init', array( $this->shortcodes, 'register' ) );
		add_action( 'rest_api_init', array( $this->rest, 'register_routes' ) );
		add_action( 'admin_menu', array( $this, 'register_settings_page' ) );
		add_action( 'admin_post_mmfs_save_settings', array( $this, 'handle_settings_post' ) );
	}

	public function load_textdomain(): void {
		load_plugin_textdomain( TEXT_DOMAIN, false, dirname( plugin_basename( MMFS_PLUGIN_FILE ) ) . '/languages' );
	}

	/**
	 * Default settings merged with stored values.
	 *
	 * @return array{headline:string,show_badge:bool,max_items:int}
	 */
	public static function settings(): array {
		$defaults = array(
			'headline'   => __( 'Featured resources', 'mm-framework-showcase' ),
			'show_badge' => true,
			'max_items'  => 5,
		);
		$stored   = get_option( OPTION_KEY, array() );
		return wp_parse_args( is_array( $stored ) ? $stored : array(), $defaults );
	}

	/**
	 * Validate and normalize untrusted settings input.
	 *
	 * @param array $input Raw input.
	 * @return array
	 */
	public static function sanitize_settings( array $input ): array {
		return array(
			'headline'   => sanitize_text_field( wp_unslash( $input['headline'] ?? '' ) ),
			'show_badge' => ! empty( $input['show_badge'] ),
			'max_items'  => max( 1, min( 20, absint( $input['max_items'] ?? 5 ) ) ),
		);
	}

	public function register_settings_page(): void {
		add_options_page(
			__( 'Framework Showcase', 'mm-framework-showcase' ),
			__( 'Framework Showcase', 'mm-framework-showcase' ),
			CAPABILITY,
			'mmfs-settings',
			array( $this, 'render_settings_page' )
		);
	}

	public function render_settings_page(): void {
		if ( ! current_user_can( CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to view this page.', 'mm-framework-showcase' ), 403 );
		}
		$s = self::settings();
		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="mmfs_save_settings" />
				<?php wp_nonce_field( 'mmfs_save_settings', 'mmfs_nonce' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="mmfs-headline"><?php esc_html_e( 'Headline', 'mm-framework-showcase' ); ?></label></th>
						<td><input id="mmfs-headline" name="mmfs[headline]" type="text" class="regular-text" value="<?php echo esc_attr( $s['headline'] ); ?>" /></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Show badge', 'mm-framework-showcase' ); ?></th>
						<td><label><input name="mmfs[show_badge]" type="checkbox" value="1" <?php checked( $s['show_badge'] ); ?> /> <?php esc_html_e( 'Enabled', 'mm-framework-showcase' ); ?></label></td>
					</tr>
					<tr>
						<th scope="row"><label for="mmfs-max"><?php esc_html_e( 'Max items', 'mm-framework-showcase' ); ?></label></th>
						<td><input id="mmfs-max" name="mmfs[max_items]" type="number" min="1" max="20" value="<?php echo esc_attr( (string) $s['max_items'] ); ?>" /></td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}

	public function handle_settings_post(): void {
		if ( ! current_user_can( CAPABILITY ) ) {
			wp_die( esc_html__( 'Insufficient permissions.', 'mm-framework-showcase' ), 403 );
		}
		check_admin_referer( 'mmfs_save_settings', 'mmfs_nonce' );
		$raw = isset( $_POST['mmfs'] ) && is_array( $_POST['mmfs'] ) ? $_POST['mmfs'] : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized below.
		update_option( OPTION_KEY, self::sanitize_settings( $raw ), false );
		wp_safe_redirect( add_query_arg( 'updated', '1', admin_url( 'options-general.php?page=mmfs-settings' ) ) );
		exit;
	}
}

register_activation_hook(
	__FILE__,
	static function (): void {
		add_option( OPTION_KEY, array(), '', false );
	}
);

Plugin::instance()->boot();
