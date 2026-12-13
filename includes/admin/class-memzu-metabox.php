<?php
/**
 * "Who can see this?" box on posts, pages and public custom post types.
 *
 * @package Memzu
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Metabox.
 */
class Memzu_Metabox {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'add_meta_boxes', array( __CLASS__, 'add' ) );
		add_action( 'save_post', array( __CLASS__, 'save' ), 10, 2 );
	}

	/**
	 * Registers the box.
	 */
	public static function add() {
		foreach ( get_post_types( array( 'public' => true ) ) as $type ) {
			if ( 'attachment' === $type ) {
				continue;
			}
			add_meta_box( 'memzu-access', __( 'Memzu · Who can see this?', 'memzu-membership' ), array( __CLASS__, 'render' ), $type, 'side', 'default' );
		}
	}

	/**
	 * Box markup.
	 *
	 * @param WP_Post $post Post.
	 */
	public static function render( $post ) {
		$s     = Memzu_Restrict::post_settings( $post->ID );
		$plans = Memzu_Plans::all( array( 'status' => 'active' ) );
		$rule  = 'inherit' === $s['mode'] ? Memzu_Restrict::settings_for( $post->ID ) : null;
		wp_nonce_field( 'memzu_access_' . $post->ID, 'memzu_access_nonce' );
		$modes = array(
			'inherit'   => __( 'Follow content access rules', 'memzu-membership' ),
			'everyone'  => __( 'Everyone', 'memzu-membership' ),
			'logged_in' => __( 'Logged-in members', 'memzu-membership' ),
			'plans'     => __( 'Members of specific plans', 'memzu-membership' ),
			'roles'     => __( 'Specific roles', 'memzu-membership' ),
			'guests'    => __( 'Logged-out visitors only', 'memzu-membership' ),
		);
		?>
		<div class="memzu-box">
			<p>
				<label class="screen-reader-text" for="memzu-mode"><?php esc_html_e( 'Access', 'memzu-membership' ); ?></label>
				<select id="memzu-mode" name="memzu_access[mode]" class="widefat">
					<?php foreach ( $modes as $value => $label ) : ?>
						<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $s['mode'], $value ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</p>
			<?php if ( $rule ) : ?>
				<p class="memzu-box__hint"><?php echo esc_html( sprintf( /* translators: %s: rule name */ __( 'Protected by the rule “%s”.', 'memzu-membership' ), $rule['rule'] ? $rule['rule'] : __( 'Untitled', 'memzu-membership' ) ) ); ?></p>
			<?php endif; ?>

			<div class="memzu-box__when memzu-box__when--plans">
				<?php if ( $plans ) : ?>
					<?php foreach ( $plans as $plan ) : ?>
						<label class="memzu-box__check"><input type="checkbox" name="memzu_access[plans][]" value="<?php echo absint( $plan['id'] ); ?>" <?php checked( in_array( $plan['id'], $s['plans'], true ) ); ?>> <span class="memzu-dot" style="background:<?php echo esc_attr( $plan['color'] ? $plan['color'] : '#4f46e5' ); ?>"></span><?php echo esc_html( $plan['name'] ); ?></label>
					<?php endforeach; ?>
					<p class="memzu-box__hint"><?php esc_html_e( 'Leave all unticked to allow any active plan.', 'memzu-membership' ); ?></p>
				<?php else : ?>
					<p class="memzu-box__hint"><?php esc_html_e( 'Create a plan in Memzu → Plans first.', 'memzu-membership' ); ?></p>
				<?php endif; ?>
			</div>

			<div class="memzu-box__when memzu-box__when--roles">
				<?php foreach ( wp_roles()->get_names() as $key => $name ) : ?>
					<label class="memzu-box__check"><input type="checkbox" name="memzu_access[roles][]" value="<?php echo esc_attr( $key ); ?>" <?php checked( in_array( $key, $s['roles'], true ) ); ?>> <?php echo esc_html( translate_user_role( $name ) ); ?></label>
				<?php endforeach; ?>
			</div>

			<div class="memzu-box__when memzu-box__when--locked">
				<?php
				/**
				 * Prints extra access options in the post box.
				 *
				 * @param array $settings Current settings.
				 */
				do_action( 'memzu_metabox_access_fields', $s );
				?>
				<p>
					<label for="memzu-action"><?php esc_html_e( 'Visitors without access', 'memzu-membership' ); ?></label>
					<select id="memzu-action" name="memzu_access[action]" class="widefat">
						<option value="message" <?php selected( $s['action'], 'message' ); ?>><?php esc_html_e( 'See a teaser and a join box', 'memzu-membership' ); ?></option>
						<option value="redirect" <?php selected( $s['action'], 'redirect' ); ?>><?php esc_html_e( 'Are redirected', 'memzu-membership' ); ?></option>
					</select>
				</p>
				<p>
					<label for="memzu-redirect"><?php esc_html_e( 'Redirect to (optional)', 'memzu-membership' ); ?></label>
					<input type="url" id="memzu-redirect" name="memzu_access[redirect]" value="<?php echo esc_url( $s['redirect'] ); ?>" class="widefat" placeholder="<?php esc_attr_e( 'Login or plans page', 'memzu-membership' ); ?>">
				</p>
				<p>
					<label for="memzu-message"><?php esc_html_e( 'Custom message (optional)', 'memzu-membership' ); ?></label>
					<textarea id="memzu-message" name="memzu_access[message]" rows="3" class="widefat"><?php echo esc_textarea( $s['message'] ); ?></textarea>
				</p>
			</div>
		</div>
		<?php
	}

	/**
	 * Saves the box.
	 *
	 * @param int     $post_id Post.
	 * @param WP_Post $post    Post.
	 */
	public static function save( $post_id, $post ) {
		if ( ! isset( $_POST['memzu_access_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['memzu_access_nonce'] ) ), 'memzu_access_' . $post_id ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$raw   = isset( $_POST['memzu_access'] ) && is_array( $_POST['memzu_access'] ) ? memzu_clean_input( wp_unslash( $_POST['memzu_access'] ) ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- memzu_clean_input() sanitizes every value; sanitize_access() then validates them.
		$clean = Memzu_Restrict::sanitize_access( $raw );
		if ( 'inherit' === $clean['mode'] ) {
			delete_post_meta( $post_id, Memzu_Restrict::META );
			return;
		}
		update_post_meta( $post_id, Memzu_Restrict::META, $clean );
	}
}
