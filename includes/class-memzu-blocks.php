<?php
/**
 * Server-rendered blocks that wrap the shortcodes.
 *
 * @package Memzu
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Blocks.
 */
class Memzu_Blocks {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'editor_data' ) );
	}

	/**
	 * Blocks: name => title, attributes, render (callable receiving the attributes) and editor
	 * hints (form type, per_page, heading).
	 *
	 * @return array
	 */
	public static function blocks() {
		$blocks = array(
			'register' => array(
				'title'       => __( 'Memzu registration', 'memzu-membership' ),
				'form'        => 'register',
				'attributes' => array( 'id' => array( 'type' => 'number', 'default' => 0 ) ),
				'render'     => static function ( $attrs ) {
					return Memzu_Frontend::register_shortcode( array( 'id' => isset( $attrs['id'] ) ? absint( $attrs['id'] ) : 0 ) );
				},
			),
			'login'    => array(
				'title'      => __( 'Memzu login', 'memzu-membership' ),
				'form'       => 'login',
				'attributes' => array( 'id' => array( 'type' => 'number', 'default' => 0 ) ),
				'render'     => static function ( $attrs ) {
					return Memzu_Frontend::login_shortcode( array( 'id' => isset( $attrs['id'] ) ? absint( $attrs['id'] ) : 0 ) );
				},
			),
			'account'  => array(
				'title'      => __( 'Memzu account', 'memzu-membership' ),
				'attributes' => array(),
				'render'     => static function () {
					return Memzu_Frontend::account_shortcode();
				},
			),
			'plans'    => array(
				'title'      => __( 'Memzu pricing plans', 'memzu-membership' ),
				'heading'     => true,
				'attributes' => array( 'heading' => array( 'type' => 'string', 'default' => '' ) ),
				'render'     => static function ( $attrs ) {
					return Memzu_Frontend::plans_shortcode( array( 'heading' => isset( $attrs['heading'] ) ? sanitize_text_field( $attrs['heading'] ) : '' ) );
				},
			),
			'checkout' => array(
				'title'      => __( 'Memzu checkout', 'memzu-membership' ),
				'attributes' => array(),
				'render'     => static function () {
					return Memzu_Frontend::checkout_shortcode( array() );
				},
			),
		);

		/**
		 * Memzu blocks; add-ons add their own.
		 *
		 * @param array $blocks Blocks.
		 */
		return (array) apply_filters( 'memzu_blocks', $blocks );
	}

	/**
	 * Form list for the block inspector.
	 */
	public static function editor_data() {
		$forms = array();
		foreach ( get_posts( array( 'post_type' => Memzu_Forms::POST_TYPE, 'posts_per_page' => 100 ) ) as $post ) {
			$schema  = json_decode( (string) get_post_meta( $post->ID, Memzu_Forms::META, true ), true );
			$forms[] = array(
				'value' => $post->ID,
				'label' => $post->post_title,
				'type'  => isset( $schema['type'] ) ? $schema['type'] : 'register',
			);
		}
		$defs = array();
		foreach ( self::blocks() as $name => $def ) {
			$defs[ $name ] = array(
				'title'        => $def['title'],
				'form'         => isset( $def['form'] ) ? $def['form'] : '',
				'perPage'      => ! empty( $def['per_page'] ),
				'perPageLabel' => isset( $def['per_page_label'] ) ? (string) $def['per_page_label'] : '',
				'heading'      => ! empty( $def['heading'] ),
			);
		}
		wp_localize_script(
			'memzu-blocks',
			'MEMZU_BLOCKS',
			array(
				'forms'  => $forms,
				'blocks' => $defs,
			)
		);
	}

	/**
	 * Registers blocks.
	 */
	public static function register() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}
		wp_register_style( 'memzu-front-editor', MEMZU_URL . 'resources/css/front.css', array(), MEMZU_VERSION );
		wp_register_script( 'memzu-blocks', MEMZU_URL . 'resources/js/blocks.js', array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render', 'wp-i18n' ), MEMZU_VERSION, true );

		foreach ( self::blocks() as $name => $def ) {
			$attributes = $def['attributes'];
			register_block_type(
				'memzu/' . $name,
				array(
					'api_version'     => 3,
					'editor_script'   => 'memzu-blocks',
					'editor_style'    => 'memzu-front-editor',
					'attributes'      => $attributes,
					'render_callback' => static function ( $attrs ) use ( $name ) {
						return self::render( $name, $attrs );
					},
				)
			);
		}
	}

	/**
	 * Renders a block through its shortcode handler.
	 *
	 * @param string $name  Block.
	 * @param array  $attrs Attributes.
	 * @return string
	 */
	public static function render( $name, $attrs ) {
		$attrs = is_array( $attrs ) ? $attrs : array();
		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			$GLOBALS['memzu_builder_preview'] = true;
		}
		$blocks = self::blocks();
		if ( isset( $blocks[ $name ] ) && is_callable( $blocks[ $name ]['render'] ) ) {
			return (string) call_user_func( $blocks[ $name ]['render'], $attrs );
		}
		return '';
	}
}
