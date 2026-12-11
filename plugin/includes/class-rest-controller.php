<?php
/**
 * REST controller: GET is public and cached, POST requires a capability and
 * a REST nonce (sent by wp.apiFetch as X-WP-Nonce).
 *
 * @package MM_Framework_Showcase
 */

namespace MMFrameworkShowcase;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Rest_Controller {

	const NAMESPACE_V1 = 'mmfs/v1';
	const CACHE_GROUP  = 'mmfs';
	const CACHE_TTL    = 300;

	public function register_routes(): void {
		register_rest_route(
			self::NAMESPACE_V1,
			'/items',
			array(
				array(
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => array( $this, 'list_items' ),
					'permission_callback' => '__return_true',
					'args'                => array(
						'limit' => array(
							'type'              => 'integer',
							'default'           => 5,
							'minimum'           => 1,
							'maximum'           => 20,
							'sanitize_callback' => 'absint',
						),
					),
				),
				array(
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'create_item' ),
					'permission_callback' => array( $this, 'can_edit' ),
					'args'                => array(
						'title' => array(
							'type'              => 'string',
							'required'          => true,
							'sanitize_callback' => 'sanitize_text_field',
							'validate_callback' => static function ( $value ) {
								return is_string( $value ) && '' !== trim( $value ) && strlen( $value ) <= 200;
							},
						),
						'url'   => array(
							'type'              => 'string',
							'format'            => 'uri',
							'required'          => true,
							'sanitize_callback' => 'esc_url_raw',
						),
					),
				),
			)
		);
	}

	/**
	 * Capability check. The REST API verifies the X-WP-Nonce cookie nonce
	 * automatically for logged-in requests; without it the user is anonymous.
	 */
	public function can_edit(): bool {
		return current_user_can( 'edit_posts' );
	}

	public function list_items( \WP_REST_Request $request ): \WP_REST_Response {
		$limit = (int) $request->get_param( 'limit' );
		$key   = 'items_' . $limit;
		$items = wp_cache_get( $key, self::CACHE_GROUP );
		if ( false === $items ) {
			$items = self::query_items( $limit );
			wp_cache_set( $key, $items, self::CACHE_GROUP, self::CACHE_TTL );
		}
		$response = new \WP_REST_Response( $items, 200 );
		$response->header( 'Cache-Control', 'public, max-age=60' );
		return $response;
	}

	/**
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function create_item( \WP_REST_Request $request ) {
		$post_id = wp_insert_post(
			array(
				'post_type'   => 'post',
				'post_status' => 'draft', // Never publish from the API; a human publishes.
				'post_title'  => $request->get_param( 'title' ),
				'meta_input'  => array( '_mmfs_url' => $request->get_param( 'url' ) ),
			),
			true
		);
		if ( is_wp_error( $post_id ) ) {
			return new \WP_Error( 'mmfs_create_failed', __( 'Could not create item.', 'mm-framework-showcase' ), array( 'status' => 500 ) );
		}
		wp_cache_flush_group( self::CACHE_GROUP );
		return new \WP_REST_Response( array( 'id' => $post_id, 'status' => 'draft' ), 201 );
	}

	/**
	 * @return array<int,array{id:int,title:string,url:string}>
	 */
	public static function query_items( int $limit ): array {
		$query = new \WP_Query(
			array(
				'post_type'           => 'post',
				'post_status'         => 'publish',
				'posts_per_page'      => $limit,
				'meta_key'            => '_mmfs_url', // phpcs:ignore WordPress.DB.SlowDBQuery -- bounded, cached.
				'no_found_rows'       => true,
				'ignore_sticky_posts' => true,
			)
		);
		$out   = array();
		foreach ( $query->posts as $post ) {
			$out[] = array(
				'id'    => (int) $post->ID,
				'title' => get_the_title( $post ),
				'url'   => esc_url_raw( (string) get_post_meta( $post->ID, '_mmfs_url', true ) ),
			);
		}
		return $out;
	}
}
