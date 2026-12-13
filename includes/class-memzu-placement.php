<?php
/**
 * Chooses which pages act as the member pages and puts the right shortcode on them.
 *
 * @package Memzu
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Placement.
 */
class Memzu_Placement {

	/**
	 * Page list cache for one request.
	 *
	 * @var array|null
	 */
	private static $pages = null;

	/**
	 * Member page keys. "login" and "register" hold a form.
	 *
	 * @return string[]
	 */
	public static function keys() {
		return array_keys( self::titles() );
	}

	/**
	 * Member pages and the title a new page gets.
	 *
	 * @return array key => title
	 */
	public static function titles() {
		/**
		 * Member pages Memzu manages (key => default page title). The page shows [memzu_{key}].
		 *
		 * @param array $titles Titles.
		 */
		return (array) apply_filters(
			'memzu_page_titles',
			array(
				'login'    => __( 'Log in', 'memzu-membership' ),
				'register' => __( 'Create account', 'memzu-membership' ),
				'account'  => __( 'My account', 'memzu-membership' ),
				'plans'    => __( 'Membership plans', 'memzu-membership' ),
				'checkout' => __( 'Checkout', 'memzu-membership' ),
			)
		);
	}

	/**
	 * Whether a key holds a form.
	 *
	 * @param string $key Key.
	 * @return bool
	 */
	public static function is_form( $key ) {
		return 'login' === $key || 'register' === $key;
	}

	/**
	 * Sanitizes a key.
	 *
	 * @param string $key Key.
	 * @return string
	 */
	public static function key( $key ) {
		return in_array( $key, self::keys(), true ) ? $key : 'register';
	}

	/**
	 * What a page holds: for form keys the form ids, for the others true when present.
	 *
	 * @param int $page_id Page.
	 * @return array
	 */
	public static function forms_on_page( $page_id ) {
		$content = (string) get_post_field( 'post_content', $page_id );
		$found   = array();
		foreach ( self::keys() as $key ) {
			$ids = array();
			if ( preg_match_all( '/\[memzu_' . $key . '(\s[^\]]*)?\]/', $content, $m ) ) {
				foreach ( $m[1] as $attrs ) {
					$id    = preg_match( '/id=["\']?(\d+)/', (string) $attrs, $idm ) ? (int) $idm[1] : 0;
					$ids[] = $id ? $id : Memzu_Forms::default_id( $key );
				}
			}
			if ( preg_match_all( '/<!--\s+wp:memzu\/' . $key . '(\s+(\{[^}]*\}))?\s*\/?-->/', $content, $m ) ) {
				foreach ( $m[2] as $json ) {
					$data  = json_decode( (string) $json, true );
					$ids[] = ! empty( $data['id'] ) ? (int) $data['id'] : Memzu_Forms::default_id( $key );
				}
			}
			$found[ $key ] = self::is_form( $key ) ? $ids : ! empty( $ids );
		}
		return $found;
	}

	/**
	 * Puts the shortcode on a page. Forms swap the one already there; other keys are added only when missing.
	 *
	 * @param int    $page_id Page.
	 * @param string $key     Page key.
	 * @param int    $form_id Form (login / register only).
	 * @return true|WP_Error
	 */
	public static function place( $page_id, $key, $form_id = 0 ) {
		$post = get_post( $page_id );
		if ( ! $post || ! current_user_can( 'edit_post', $page_id ) ) {
			return new WP_Error( 'memzu_page', __( 'You cannot edit this page.', 'memzu-membership' ) );
		}
		$key     = self::key( $key );
		$content = (string) $post->post_content;
		$count   = 0;

		if ( self::is_form( $key ) ) {
			$shortcode = '[memzu_' . $key . ' id="' . absint( $form_id ) . '"]';
			$block     = '<!-- wp:memzu/' . $key . ' {"id":' . absint( $form_id ) . '} /-->';
			$content   = preg_replace( '/\[memzu_' . $key . '(\s[^\]]*)?\]/', $shortcode, $content, 1, $count );
			if ( ! $count ) {
				$content = preg_replace( '/<!--\s+wp:memzu\/' . $key . '(\s+\{[^}]*\})?\s*\/-->/', $block, $content, 1, $count );
			}
		} else {
			$found = self::forms_on_page( $page_id );
			if ( $found[ $key ] ) {
				return true;
			}
			$shortcode = '[memzu_' . $key . ']';
		}
		if ( ! $count ) {
			$content = rtrim( $content ) . "\n\n<!-- wp:shortcode -->" . $shortcode . '<!-- /wp:shortcode -->';
		}

		self::$pages = null;
		$result      = wp_update_post(
			array(
				'ID'           => $page_id,
				'post_content' => $content,
			),
			true
		);
		return is_wp_error( $result ) ? $result : true;
	}

	/**
	 * Creates a page holding the shortcode.
	 *
	 * @param string $title   Title.
	 * @param string $key     Page key.
	 * @param int    $form_id Form.
	 * @return int|WP_Error Page id.
	 */
	public static function create_page( $title, $key, $form_id = 0 ) {
		if ( ! current_user_can( 'publish_pages' ) ) {
			return new WP_Error( 'memzu_page', __( 'You cannot create pages.', 'memzu-membership' ) );
		}
		self::$pages = null;
		$key         = self::key( $key );
		$shortcode   = self::is_form( $key ) ? '[memzu_' . $key . ' id="' . absint( $form_id ) . '"]' : '[memzu_' . $key . ']';
		return wp_insert_post(
			array(
				'post_title'     => sanitize_text_field( $title ),
				'post_content'   => '<!-- wp:shortcode -->' . $shortcode . '<!-- /wp:shortcode -->',
				'post_status'    => 'publish',
				'post_type'      => 'page',
				'comment_status' => 'closed',
			),
			true
		);
	}

	/**
	 * Makes a page the site's member page for a key (and, for forms, its form the default).
	 *
	 * @param string $key     Page key.
	 * @param int    $page_id Page.
	 * @param int    $form_id Form.
	 */
	public static function assign( $key, $page_id, $form_id = 0 ) {
		$key      = self::key( $key );
		$settings = Memzu_Settings::all();
		$settings['general']['pages'][ $key ] = absint( $page_id );
		Memzu_Settings::save( $settings );

		if ( self::is_form( $key ) && $form_id ) {
			$defaults         = get_option( 'memzu_default_forms', array() );
			$defaults         = is_array( $defaults ) ? $defaults : array();
			$defaults[ $key ] = absint( $form_id );
			update_option( 'memzu_default_forms', $defaults, false );
		}
	}

	/**
	 * Every page with what it holds, keyed lookup by page id.
	 *
	 * @return array
	 */
	public static function page_list() {
		if ( null !== self::$pages ) {
			return self::$pages;
		}
		$pages = array();
		foreach ( get_pages( array( 'number' => 500, 'post_status' => 'publish,draft,private' ) ) as $page ) {
			$pages[] = array_merge(
				array(
					'value'  => $page->ID,
					'label'  => $page->post_title ? $page->post_title : '#' . $page->ID,
					'url'    => get_permalink( $page ),
					'status' => $page->post_status,
				),
				self::forms_on_page( $page->ID )
			);
		}
		self::$pages = $pages;
		return $pages;
	}

	/**
	 * Overview for the admin: pages, what they hold and the current member pages.
	 *
	 * @return array
	 */
	public static function overview() {
		$defaults = get_option( 'memzu_default_forms', array() );
		$out      = array(
			'pages'   => self::page_list(),
			'current' => array(),
		);
		foreach ( self::keys() as $key ) {
			$page_id = absint( memzu_get( 'general.pages.' . $key ) );
			$exists  = $page_id && get_post( $page_id ) && 'trash' !== get_post_status( $page_id );
			$item    = array(
				'page'   => $exists ? $page_id : 0,
				'url'    => $exists ? get_permalink( $page_id ) : '',
				'edit'   => $exists ? get_edit_post_link( $page_id, 'raw' ) : '',
				'status' => $exists ? get_post_status( $page_id ) : '',
			);
			if ( self::is_form( $key ) ) {
				$item['form'] = isset( $defaults[ $key ] ) ? absint( $defaults[ $key ] ) : 0;
			}
			$out['current'][ $key ] = $item;
			// Kept for older callers.
			$out[ $key ] = $item;
		}
		return $out;
	}

	/**
	 * Titles of the pages where a form appears.
	 *
	 * @param int    $form_id Form.
	 * @param string $type    login|register.
	 * @return array[] { id, title, url }
	 */
	public static function pages_for_form( $form_id, $type ) {
		$out = array();
		foreach ( self::page_list() as $page ) {
			if ( in_array( (int) $form_id, $page[ $type ], true ) ) {
				$out[] = array(
					'id'    => $page['value'],
					'title' => $page['label'],
					'url'   => $page['url'],
				);
			}
		}
		return $out;
	}
}
