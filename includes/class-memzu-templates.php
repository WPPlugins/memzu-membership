<?php
/**
 * Ready-made, industry-based template sets. Every set holds a matching login form and registration form.
 *
 * @package Memzu
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Templates.
 */
class Memzu_Templates {

	/**
	 * Expands short field lists: array( type, label, extra ) into fields with stable ids.
	 *
	 * @param string $key  Set id + form type.
	 * @param array  $list Short list.
	 * @return array
	 */
	public static function fields( $key, $list ) {
		$out = array();
		foreach ( $list as $i => $row ) {
			$out[] = array_merge(
				array(
					'id'    => 't' . substr( md5( $key . '|' . $i ), 0, 9 ),
					'type'  => $row[0],
					'label' => $row[1],
				),
				isset( $row[2] ) ? $row[2] : array()
			);
		}
		return $out;
	}

	/**
	 * Login fields most sets share.
	 *
	 * @param string $id_label Label of the login field.
	 * @return array
	 */
	private static function login_fields( $id_label = '' ) {
		return array(
			array( 'login_id', $id_label ? $id_label : __( 'Email or username', 'memzu-membership' ), array( 'required' => true ) ),
			array( 'login_password', __( 'Password', 'memzu-membership' ), array( 'required' => true ) ),
		);
	}

	/**
	 * Raw set definitions, one per industry.
	 *
	 * @return array
	 */
	private static function definitions() {
		$req   = array( 'required' => true );
		$hreq  = array(
			'width'    => 'half',
			'required' => true,
		);
		$lines = static function () {
			return implode( "\n", func_get_args() );
		};
		$names = array(
			array( 'first_name', __( 'First name', 'memzu-membership' ), $hreq ),
			array( 'last_name', __( 'Last name', 'memzu-membership' ), $hreq ),
		);

		$k = array();

		/* ---------------- Essential: any website ---------------- */
		$k[] = array(
			'id'          => 'essential',
			'name'        => __( 'Essential', 'memzu-membership' ),
			'industry'    => 'universal',
			'tags'        => array( 'universal', 'minimal', 'card' ),
			'description' => __( 'A calm, neutral card that fits any website and any theme. The safe choice when you are not sure.', 'memzu-membership' ),
			'style'       => array(
				'theme'  => 'clean',
				'accent' => '#111827',
				'radius' => 10,
				'width'  => 420,
			),
			'login'       => array(
				'fields'   => array(
					array( 'login_id', __( 'Email or username', 'memzu-membership' ), $req ),
					array( 'login_password', __( 'Password', 'memzu-membership' ), $req ),
				),
				'settings' => array(
					'title'        => __( 'Sign in to your account', 'memzu-membership' ),
					'subtitle'     => __( 'Welcome back. Please enter your details.', 'memzu-membership' ),
					'submit_label' => __( 'Sign in', 'memzu-membership' ),
				),
			),
			'register'    => array(
				'fields'   => array_merge(
					$names,
					array(
						array( 'user_email', __( 'Email', 'memzu-membership' ), $req ),
						array( 'user_pass', __( 'Password', 'memzu-membership' ), $req ),
					)
				),
				'settings' => array(
					'title'        => __( 'Create your account', 'memzu-membership' ),
					'subtitle'     => __( 'It only takes a minute.', 'memzu-membership' ),
					'submit_label' => __( 'Create account', 'memzu-membership' ),
				),
			),
		);

		/* ---------------- SaaS & software ---------------- */
		$k[] = array(
			'id'          => 'saas',
			'name'        => __( 'Launch', 'memzu-membership' ),
			'industry'    => 'business',
			'tags'        => array( 'business', 'split' ),
			'description' => __( 'For SaaS, apps and software. Work-email trial signup with company and team size, proof numbers and a customer quote.', 'memzu-membership' ),
			'style'       => array(
				'theme'       => 'clean',
				'accent'      => '#4f46e5',
				'panel_color' => '#1e1b4b',
				'panel_style' => 'solid',
				'layout'      => 'split_right',
				'side_icon'   => 'rocket',
				'side_brand'  => true,
				'radius'      => 10,
				'width'       => 440,
			),
			'login'       => array(
				'fields'   => array(
					array( 'login_id', __( 'Work email', 'memzu-membership' ), array( 'required' => true, 'placeholder' => 'name@company.com' ) ),
					array( 'login_password', __( 'Password', 'memzu-membership' ), $req ),
				),
				'settings' => array(
					'title'        => __( 'Log in to your workspace', 'memzu-membership' ),
					'subtitle'     => __( 'Good to see you again.', 'memzu-membership' ),
					'submit_label' => __( 'Log in', 'memzu-membership' ),
				),
				'style'    => array(
					'side_badge' => __( 'Your workspace', 'memzu-membership' ),
					'side_title' => __( 'Pick up right where your team left off.', 'memzu-membership' ),
					'side_text'  => __( 'Projects, reports and conversations stay in sync across every device.', 'memzu-membership' ),
					'side_stats' => $lines( __( '99.99% | Uptime', 'memzu-membership' ), __( '24/7 | Support', 'memzu-membership' ), __( '150+ | Integrations', 'memzu-membership' ) ),
				),
			),
			'register'    => array(
				'fields'   => array_merge(
					$names,
					array(
						array( 'user_email', __( 'Work email', 'memzu-membership' ), array( 'required' => true, 'placeholder' => 'name@company.com' ) ),
						array( 'text', __( 'Company', 'memzu-membership' ), array( 'name' => 'company', 'width' => 'half', 'required' => true ) ),
						array( 'text', __( 'Job title', 'memzu-membership' ), array( 'name' => 'job_title', 'width' => 'half' ) ),
						array( 'user_pass', __( 'Password', 'memzu-membership' ), $req ),
					)
				),
				'settings' => array(
					'title'               => __( 'Start your free trial', 'memzu-membership' ),
					'subtitle'            => __( '14 days free. No credit card required.', 'memzu-membership' ),
					'submit_label'        => __( 'Start free trial', 'memzu-membership' ),
					'show_password_rules' => false,
				),
				'style'    => array(
					'width'       => 460,
					'gap'         => 14,
					'side_badge'  => __( 'Free for 14 days', 'memzu-membership' ),
					'side_title'  => __( 'Ship faster with your whole team.', 'memzu-membership' ),
					'side_points' => $lines( __( 'Unlimited projects during the trial', 'memzu-membership' ), __( 'Invite your teammates in seconds', 'memzu-membership' ), __( 'Import your data in one click', 'memzu-membership' ) ),
					'side_quote'  => __( 'We moved our entire team over in a single afternoon. It just works.', 'memzu-membership' ),
					'side_author' => __( 'Daniel Okafor, CTO at Northwind', 'memzu-membership' ),
				),
			),
		);

		/**
		 * Raw template sets; add-ons add their own.
		 *
		 * @param array $sets Sets.
		 */
		return (array) apply_filters( 'memzu_template_sets', $k );
	}

	/**
	 * Every template set, each with a ready "login" and "register" schema.
	 *
	 * @return array
	 */
	public static function all() {
		static $cache = null;
		if ( null !== $cache ) {
			return $cache;
		}
		$out = array();
		foreach ( self::definitions() as $set ) {
			$forms = array();
			foreach ( array( 'login', 'register' ) as $type ) {
				$part   = $set[ $type ];
				$fields = self::fields( $set['id'] . '-' . $type, $part['fields'] );
				/**
				 * Fields of one form in a template set, before cleaning.
				 *
				 * @param array  $fields Fields.
				 * @param array  $part   The set's login or register part.
				 * @param array  $set    Set.
				 * @param string $type   login|register.
				 */
				$fields = (array) apply_filters( 'memzu_template_fields', $fields, $part, $set, $type );
				$forms[ $type ] = Memzu_Forms::sanitize(
					array(
						'type'     => $type,
						'fields'   => $fields,
						'settings' => $part['settings'],
						'style'    => array_merge( $set['style'], isset( $part['style'] ) ? $part['style'] : array() ),
					)
				);
			}
			$out[] = array(
				'id'          => $set['id'],
				'name'        => $set['name'],
				'industry'    => isset( $set['industry'] ) ? $set['industry'] : 'universal',
				'tags'        => $set['tags'],
				'description' => $set['description'],
				'forms'       => $forms,
			);
		}
		$cache = apply_filters( 'memzu_form_templates', $out );
		return $cache;
	}

	/**
	 * One template set.
	 *
	 * @param string $id Template id.
	 * @return array|null
	 */
	public static function get( $id ) {
		foreach ( self::all() as $tpl ) {
			if ( $tpl['id'] === $id ) {
				return $tpl;
			}
		}
		return null;
	}

	/**
	 * Creates forms from a set: both by default, or only one type.
	 *
	 * @param string $id   Template id.
	 * @param string $only ''|login|register.
	 * @return array|WP_Error { login?: form id, register?: form id }
	 */
	public static function use_set( $id, $only = '' ) {
		$tpl = self::get( $id );
		if ( ! $tpl ) {
			return new WP_Error( 'memzu_template', __( 'Template not found.', 'memzu-membership' ) );
		}
		$names = array(
			/* translators: %s: template name */
			'login'    => __( '%s — Login', 'memzu-membership' ),
			/* translators: %s: template name */
			'register' => __( '%s — Sign up', 'memzu-membership' ),
		);
		$ids   = array();
		foreach ( array( 'login', 'register' ) as $type ) {
			if ( $only && $only !== $type ) {
				continue;
			}
			$ids[ $type ] = Memzu_Forms::create( sprintf( $names[ $type ], $tpl['name'] ), $tpl['forms'][ $type ], 'fresh' );
		}
		if ( ! empty( $ids['login'] ) && ! empty( $ids['register'] ) ) {
			update_post_meta( $ids['login'], '_memzu_pair', $ids['register'] );
			update_post_meta( $ids['register'], '_memzu_pair', $ids['login'] );
		}
		return $ids;
	}
}
