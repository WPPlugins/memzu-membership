<?php
/**
 * Content restriction: per-post access, global rules, menus and the [memzu_restrict] shortcode.
 *
 * @package Memzu
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Restriction.
 */
class Memzu_Restrict {

	const META = '_memzu_access';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'maybe_redirect' ), 20 );
		add_filter( 'the_content', array( __CLASS__, 'filter_content' ), 999 );
		add_filter( 'get_the_excerpt', array( __CLASS__, 'filter_excerpt' ), 999, 2 );
		add_filter( 'the_content_feed', array( __CLASS__, 'filter_feed' ), 999 );
		add_filter( 'the_excerpt_rss', array( __CLASS__, 'filter_feed' ), 999 );
		add_filter( 'comments_open', array( __CLASS__, 'filter_comments_open' ), 999, 2 );
		add_filter( 'comments_array', array( __CLASS__, 'filter_comments' ), 999, 2 );
		add_filter( 'wp_nav_menu_objects', array( __CLASS__, 'filter_menu' ), 20 );
		add_action( 'rest_api_init', array( __CLASS__, 'rest_filters' ) );
		add_filter( 'post_class', array( __CLASS__, 'post_class' ), 10, 3 );
	}

	/**
	 * Default per-post settings.
	 *
	 * @return array
	 */
	public static function defaults() {
		/**
		 * Default access settings for a post or rule; add-ons add their own keys.
		 *
		 * @param array $defaults Defaults.
		 */
		return (array) apply_filters(
			'memzu_access_defaults',
			array(
				'mode'     => 'inherit',
				'plans'    => array(),
				'roles'    => array(),
				'action'   => 'message',
				'redirect' => '',
				'message'  => '',
			)
		);
	}

	/**
	 * Per-post settings.
	 *
	 * @param int $post_id Post.
	 * @return array
	 */
	public static function post_settings( $post_id ) {
		$saved = get_post_meta( $post_id, self::META, true );
		return array_merge( self::defaults(), is_array( $saved ) ? $saved : array() );
	}

	/**
	 * Sanitizes per-post or rule access settings.
	 *
	 * @param array $data Raw.
	 * @return array
	 */
	public static function sanitize_access( $data ) {
		$data = is_array( $data ) ? $data : array();
		$out  = self::defaults();
		$out['mode']      = isset( $data['mode'] ) && in_array( $data['mode'], array( 'inherit', 'everyone', 'logged_in', 'guests', 'plans', 'roles' ), true ) ? $data['mode'] : 'inherit';
		$out['plans']     = isset( $data['plans'] ) ? memzu_int_list( $data['plans'] ) : array();
		$out['roles']     = isset( $data['roles'] ) && is_array( $data['roles'] ) ? array_values( array_filter( array_map( 'sanitize_key', $data['roles'] ) ) ) : array();
		$out['action']    = isset( $data['action'] ) && 'redirect' === $data['action'] ? 'redirect' : 'message';
		$out['redirect']  = isset( $data['redirect'] ) ? esc_url_raw( $data['redirect'] ) : '';
		$out['message']   = isset( $data['message'] ) ? wp_kses_post( $data['message'] ) : '';

		/**
		 * Cleans the access settings of add-ons.
		 *
		 * @param array $out  Clean settings.
		 * @param array $data Raw settings.
		 */
		return (array) apply_filters( 'memzu_sanitize_access', $out, $data );
	}

	/**
	 * Global rules.
	 *
	 * @return array
	 */
	public static function rules() {
		$rules = get_option( 'memzu_rules', array() );
		return is_array( $rules ) ? $rules : array();
	}

	/**
	 * Saves global rules.
	 *
	 * @param array $rules Raw rules.
	 * @return array
	 */
	public static function save_rules( $rules ) {
		$clean = array();
		foreach ( is_array( $rules ) ? array_slice( $rules, 0, 100 ) : array() as $rule ) {
			if ( ! is_array( $rule ) ) {
				continue;
			}
			$target = isset( $rule['target'] ) && is_array( $rule['target'] ) ? $rule['target'] : array();
			$type   = isset( $target['type'] ) && in_array( $target['type'], array( 'post_type', 'taxonomy', 'url', 'all' ), true ) ? $target['type'] : 'post_type';
			$access = self::sanitize_access( isset( $rule['access'] ) ? $rule['access'] : array() );
			if ( 'inherit' === $access['mode'] || 'everyone' === $access['mode'] ) {
				$access['mode'] = 'logged_in';
			}
			$clean[] = array(
				'id'      => isset( $rule['id'] ) ? preg_replace( '/[^a-z0-9]/', '', strtolower( (string) $rule['id'] ) ) : substr( md5( wp_rand() ), 0, 8 ),
				'name'    => isset( $rule['name'] ) ? sanitize_text_field( $rule['name'] ) : '',
				'enabled' => ! isset( $rule['enabled'] ) || filter_var( $rule['enabled'], FILTER_VALIDATE_BOOLEAN ),
				'target'  => array(
					'type'      => $type,
					'post_type' => isset( $target['post_type'] ) ? sanitize_key( $target['post_type'] ) : 'post',
					'taxonomy'  => isset( $target['taxonomy'] ) ? sanitize_key( $target['taxonomy'] ) : 'category',
					'terms'     => isset( $target['terms'] ) ? memzu_int_list( $target['terms'] ) : array(),
					'url'       => isset( $target['url'] ) ? sanitize_text_field( $target['url'] ) : '',
				),
				'access'  => $access,
			);
		}
		update_option( 'memzu_rules', $clean, false );
		return $clean;
	}

	/**
	 * Access settings that apply to a post (post override first, then the first matching rule).
	 *
	 * @param int $post_id Post.
	 * @return array|null
	 */
	public static function settings_for( $post_id ) {
		$own = self::post_settings( $post_id );
		if ( 'everyone' === $own['mode'] ) {
			return null;
		}
		if ( 'inherit' !== $own['mode'] ) {
			$own['source'] = 'post';
			return $own;
		}

		$post = get_post( $post_id );
		if ( ! $post ) {
			return null;
		}
		foreach ( self::rules() as $rule ) {
			if ( empty( $rule['enabled'] ) || ! self::rule_matches( $rule, $post ) ) {
				continue;
			}
			$access           = $rule['access'];
			$access['source'] = 'rule';
			$access['rule']   = $rule['name'];
			return $access;
		}
		return null;
	}

	/**
	 * Whether a rule targets a post.
	 *
	 * @param array   $rule Rule.
	 * @param WP_Post $post Post.
	 * @return bool
	 */
	private static function rule_matches( $rule, $post ) {
		$t = $rule['target'];
		// Never lock the plugin's own pages.
		$own_pages = array_map( 'absint', (array) memzu_get( 'general.pages', array() ) );
		if ( in_array( $post->ID, $own_pages, true ) ) {
			return false;
		}
		switch ( $t['type'] ) {
			case 'all':
				return 'attachment' !== $post->post_type;
			case 'post_type':
				return $post->post_type === $t['post_type'];
			case 'taxonomy':
				if ( ! taxonomy_exists( $t['taxonomy'] ) ) {
					return false;
				}
				return $t['terms'] ? has_term( $t['terms'], $t['taxonomy'], $post ) : (bool) wp_get_post_terms( $post->ID, $t['taxonomy'], array( 'fields' => 'ids' ) );
			case 'url':
				$path = wp_parse_url( get_permalink( $post ), PHP_URL_PATH );
				return '' !== $t['url'] && false !== strpos( (string) $path, $t['url'] );
		}
		return false;
	}

	/**
	 * Decides access.
	 *
	 * @param int $post_id Post.
	 * @param int $user_id User (defaults to current).
	 * @return array { allowed, reason (login|plan|role|guests, or one an add-on sets), settings, unlock_at }
	 */
	public static function check( $post_id, $user_id = null ) {
		$user_id  = null === $user_id ? get_current_user_id() : (int) $user_id;
		$settings = self::settings_for( $post_id );
		$ok       = array(
			'allowed'  => true,
			'reason'   => '',
			'settings' => $settings,
		);
		if ( ! $settings ) {
			return $ok;
		}
		if ( $user_id && ( user_can( $user_id, 'edit_post', $post_id ) || user_can( $user_id, MEMZU_CAP ) ) ) {
			return $ok;
		}
		return self::evaluate( $settings, $user_id );
	}

	/**
	 * Evaluates access settings for a user.
	 *
	 * @param array $settings Access settings.
	 * @param int   $user_id  User.
	 * @return array
	 */
	public static function evaluate( $settings, $user_id ) {
		$result = array(
			'allowed'   => true,
			'reason'    => '',
			'settings'  => $settings,
			'unlock_at' => 0,
		);
		switch ( $settings['mode'] ) {
			case 'guests':
				if ( $user_id ) {
					$result['allowed'] = false;
					$result['reason']  = 'guests';
				}
				return $result;
			case 'logged_in':
				if ( ! $user_id ) {
					$result['allowed'] = false;
					$result['reason']  = 'login';
				}
				break;
			case 'roles':
				$user = $user_id ? get_userdata( $user_id ) : null;
				if ( ! $user ) {
					$result['allowed'] = false;
					$result['reason']  = 'login';
				} elseif ( $settings['roles'] && ! array_intersect( $settings['roles'], (array) $user->roles ) ) {
					$result['allowed'] = false;
					$result['reason']  = 'role';
				}
				break;
			case 'plans':
				if ( ! $user_id ) {
					$result['allowed'] = false;
					$result['reason']  = 'login';
				} elseif ( ! Memzu_Memberships::has_access( $user_id, $settings['plans'] ) ) {
					$result['allowed'] = false;
					$result['reason']  = 'plan';
				}
				break;
		}

		/**
		 * Final access decision (other plugins can adjust it).
		 *
		 * @param array $result   allowed, reason, settings, unlock_at.
		 * @param array $settings Access settings.
		 * @param int   $user_id  User.
		 */
		return (array) apply_filters( 'memzu_access_result', $result, $settings, $user_id );
	}

	/**
	 * Redirect action for singular views.
	 */
	public static function maybe_redirect() {
		if ( ! is_singular() || is_admin() ) {
			return;
		}
		$post_id = get_queried_object_id();
		$check   = self::check( $post_id );
		if ( $check['allowed'] || 'redirect' !== $check['settings']['action'] ) {
			return;
		}
		$to = $check['settings']['redirect'];
		if ( ! $to ) {
			$to = 'login' === $check['reason'] ? memzu_page_url( 'login', array( 'redirect_to' => rawurlencode( get_permalink( $post_id ) ) ) ) : memzu_page_url( 'plans' );
		}
		wp_safe_redirect( $to );
		exit;
	}

	/**
	 * Replaces locked content with a teaser and lock card.
	 *
	 * @param string $content Content.
	 * @return string
	 */
	public static function filter_content( $content ) {
		$post = get_post();
		if ( ! $post || is_admin() ) {
			return $content;
		}
		$check = self::check( $post->ID );
		if ( $check['allowed'] ) {
			return $content;
		}
		return self::locked_output( $post, $check, $content );
	}

	/**
	 * Locked output.
	 *
	 * @param WP_Post $post    Post.
	 * @param array   $check   Check result.
	 * @param string  $content Full content (for the teaser).
	 * @return string
	 */
	public static function locked_output( $post, $check, $content ) {
		$teaser = '';
		if ( memzu_get( 'restrict.teaser', true ) && 'guests' !== $check['reason'] ) {
			$words  = max( 10, (int) memzu_get( 'restrict.teaser_words', 55 ) );
			$source = has_excerpt( $post ) ? $post->post_excerpt : $content;
			$teaser = wp_trim_words( wp_strip_all_tags( strip_shortcodes( $source ) ), $words, '…' );
		}
		Memzu_Frontend::enqueue();
		return memzu_template(
			'locked',
			array(
				'teaser' => $teaser,
				'check'  => $check,
				'post'   => $post,
			)
		);
	}

	/**
	 * Excerpts of locked posts show only the teaser.
	 *
	 * @param string  $excerpt Excerpt.
	 * @param WP_Post $post    Post.
	 * @return string
	 */
	public static function filter_excerpt( $excerpt, $post = null ) {
		$post = get_post( $post );
		if ( ! $post || is_admin() ) {
			return $excerpt;
		}
		$check = self::check( $post->ID );
		if ( $check['allowed'] ) {
			return $excerpt;
		}
		return has_excerpt( $post ) ? $post->post_excerpt : wp_trim_words( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ), 25, '…' );
	}

	/**
	 * Feeds never include locked content.
	 *
	 * @param string $content Content.
	 * @return string
	 */
	public static function filter_feed( $content ) {
		$post = get_post();
		if ( ! $post || ! memzu_get( 'restrict.hide_in_feeds', true ) ) {
			return $content;
		}
		$check = self::check( $post->ID, 0 );
		return $check['allowed'] ? $content : esc_html__( 'This content is for members. Read it on the website.', 'memzu-membership' );
	}

	/**
	 * Closes comments on locked posts.
	 *
	 * @param bool $open    Open.
	 * @param int  $post_id Post.
	 * @return bool
	 */
	public static function filter_comments_open( $open, $post_id ) {
		if ( ! $open || ! memzu_get( 'restrict.hide_comments', true ) ) {
			return $open;
		}
		$check = self::check( $post_id );
		return $check['allowed'] ? $open : false;
	}

	/**
	 * Hides comments on locked posts.
	 *
	 * @param array $comments Comments.
	 * @param int   $post_id  Post.
	 * @return array
	 */
	public static function filter_comments( $comments, $post_id ) {
		if ( ! memzu_get( 'restrict.hide_comments', true ) ) {
			return $comments;
		}
		$check = self::check( $post_id );
		return $check['allowed'] ? $comments : array();
	}

	/**
	 * Strips locked content from the REST API.
	 */
	public static function rest_filters() {
		foreach ( get_post_types( array( 'show_in_rest' => true ) ) as $type ) {
			add_filter( 'rest_prepare_' . $type, array( __CLASS__, 'rest_prepare' ), 20, 3 );
		}
	}

	/**
	 * REST response filter.
	 *
	 * @param WP_REST_Response $response Response.
	 * @param WP_Post          $post     Post.
	 * @param WP_REST_Request  $request  Request.
	 * @return WP_REST_Response
	 */
	public static function rest_prepare( $response, $post, $request ) {
		if ( 'edit' === $request->get_param( 'context' ) ) {
			return $response;
		}
		$check = self::check( $post->ID );
		if ( $check['allowed'] ) {
			return $response;
		}
		$data = $response->get_data();
		if ( isset( $data['content'] ) ) {
			$data['content'] = array(
				'rendered'  => '',
				'protected' => true,
			);
		}
		if ( isset( $data['excerpt'] ) ) {
			$data['excerpt']['rendered'] = '';
		}
		$response->set_data( $data );
		return $response;
	}

	/**
	 * Adds a class to locked posts.
	 *
	 * @param string[] $classes Classes.
	 * @param string[] $extra   Extra.
	 * @param int      $post_id Post.
	 * @return string[]
	 */
	public static function post_class( $classes, $extra, $post_id ) {
		if ( self::settings_for( $post_id ) ) {
			$classes[] = self::check( $post_id )['allowed'] ? 'memzu-members-only' : 'memzu-locked';
		}
		return $classes;
	}

	/**
	 * Menu item visibility.
	 *
	 * @param array $items Menu items.
	 * @return array
	 */
	public static function filter_menu( $items ) {
		if ( is_admin() ) {
			return $items;
		}
		$user_id = get_current_user_id();
		$removed = array();
		foreach ( $items as $key => $item ) {
			$rule = get_post_meta( $item->ID, '_memzu_menu', true );
			if ( ! is_array( $rule ) || empty( $rule['mode'] ) || 'everyone' === $rule['mode'] || in_array( (int) $item->menu_item_parent, $removed, true ) ) {
				if ( in_array( (int) $item->menu_item_parent, $removed, true ) ) {
					$removed[] = (int) $item->ID;
					unset( $items[ $key ] );
				}
				continue;
			}
			$settings = array_merge( self::defaults(), $rule, array( 'menu' => true ) );
			$result   = self::evaluate( $settings, $user_id );
			if ( ! $result['allowed'] && ! current_user_can( MEMZU_CAP ) ) {
				$removed[] = (int) $item->ID;
				unset( $items[ $key ] );
			}
		}
		return $items;
	}

	/**
	 * [memzu_restrict] shortcode.
	 *
	 * Attributes: plans="1,2" roles="editor" show_to="members|guests|logged_in" message="".
	 *
	 * @param array  $atts    Attributes.
	 * @param string $content Content.
	 * @return string
	 */
	public static function shortcode( $atts, $content = '' ) {
		$atts = shortcode_atts(
			array(
				'plans'   => '',
				'roles'   => '',
				'show_to' => '',
				'message' => '',
				'teaser'  => 'no',
			),
			$atts,
			'memzu_restrict'
		);

		$plans = array();
		foreach ( array_filter( array_map( 'trim', explode( ',', $atts['plans'] ) ) ) as $ref ) {
			$plan = Memzu_Plans::find( $ref );
			if ( $plan ) {
				$plans[] = $plan['id'];
			}
		}
		$roles = array_filter( array_map( 'sanitize_key', explode( ',', $atts['roles'] ) ) );

		$mode = 'logged_in';
		if ( 'guests' === $atts['show_to'] ) {
			$mode = 'guests';
		} elseif ( $plans || 'members' === $atts['show_to'] ) {
			$mode = 'plans';
		} elseif ( $roles ) {
			$mode = 'roles';
		}

		$settings = array_merge(
			self::defaults(),
			array(
				'mode'    => $mode,
				'plans'   => $plans,
				'roles'   => $roles,
				'message' => wp_kses_post( $atts['message'] ),
			)
		);
		$user_id  = get_current_user_id();
		$result   = current_user_can( MEMZU_CAP ) && 'guests' !== $mode ? array( 'allowed' => true ) : self::evaluate( $settings, $user_id );

		if ( $result['allowed'] ) {
			return do_shortcode( $content );
		}
		if ( 'guests' === $mode ) {
			return '';
		}
		Memzu_Frontend::enqueue();
		return memzu_template(
			'locked',
			array(
				'teaser' => 'yes' === $atts['teaser'] ? wp_trim_words( wp_strip_all_tags( $content ), 30, '…' ) : '',
				'check'  => $result,
				'post'   => get_post(),
				'inline' => true,
			)
		);
	}
}
