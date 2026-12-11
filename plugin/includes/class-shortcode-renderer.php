<?php
/**
 * Shortcode renderer: [mmfs_items limit="3" title="..."]
 *
 * Attributes are whitelisted and sanitized; every value is escaped at output
 * for its context (HTML text, attribute, URL).
 *
 * @package MM_Framework_Showcase
 */

namespace MMFrameworkShowcase;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Shortcode_Renderer {

	const TAG = 'mmfs_items';

	public function register(): void {
		add_shortcode( self::TAG, array( $this, 'render' ) );
	}

	/**
	 * @param array|string $atts Raw shortcode attributes.
	 */
	public function render( $atts ): string {
		$settings = Plugin::settings();
		$atts     = shortcode_atts(
			array(
				'limit' => $settings['max_items'],
				'title' => $settings['headline'],
				'class' => '',
			),
			is_array( $atts ) ? $atts : array(),
			self::TAG
		);

		$limit = max( 1, min( 20, absint( $atts['limit'] ) ) );
		$title = sanitize_text_field( $atts['title'] );
		$class = implode( ' ', array_map( 'sanitize_html_class', preg_split( '/\s+/', (string) $atts['class'], -1, PREG_SPLIT_NO_EMPTY ) ) );
		$items = Rest_Controller::query_items( $limit );

		if ( empty( $items ) ) {
			return '';
		}

		ob_start();
		?>
		<section class="mmfs-items <?php echo esc_attr( $class ); ?>" aria-label="<?php echo esc_attr( $title ); ?>">
			<h2 class="mmfs-items__title"><?php echo esc_html( $title ); ?></h2>
			<?php if ( $settings['show_badge'] ) : ?>
				<span class="mmfs-items__badge"><?php esc_html_e( 'Curated', 'mm-framework-showcase' ); ?></span>
			<?php endif; ?>
			<ul class="mmfs-items__list">
				<?php foreach ( $items as $item ) : ?>
					<li>
						<a href="<?php echo esc_url( $item['url'] ); ?>" rel="noopener"><?php echo esc_html( $item['title'] ); ?></a>
					</li>
				<?php endforeach; ?>
			</ul>
		</section>
		<?php
		return (string) ob_get_clean();
	}
}
