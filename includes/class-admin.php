<?php
/**
 * Settings > Privacy (GSWD), and the admin warnings.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class GSWD_Privacy_Admin {

	const PAGE = 'gswd-privacy';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notices' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( GSWD_PRIVACY_FILE ), array( __CLASS__, 'action_links' ) );
	}

	public static function menu() {
		add_options_page(
			__( 'Privacy (GSWD)', 'gswd-privacy' ),
			__( 'Privacy (GSWD)', 'gswd-privacy' ),
			'manage_options',
			self::PAGE,
			array( __CLASS__, 'render_page' )
		);
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=' . self::PAGE ) ) . '">' . esc_html__( 'Settings', 'gswd-privacy' ) . '</a>' );
		return $links;
	}

	public static function assets( $hook ) {
		if ( 'settings_page_' . self::PAGE !== $hook ) {
			return;
		}
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wp-color-picker' );
		wp_add_inline_script( 'wp-color-picker', 'jQuery(function($){$(".gswdp-color").wpColorPicker();});' );
	}

	/* ---------- fields ---------- */

	private static function fields() {
		return array(
			'tags'   => array(
				'title'  => __( 'Tracking tags', 'gswd-privacy' ),
				'intro'  => __( 'Enter only the tools this site uses. The plugin loads each one after the visitor agrees, so do not also add these tags with another plugin, the theme or a code field. Leave a field empty if the site does not use that tool.', 'gswd-privacy' ),
				'fields' => array(
					'google_ids'      => array( 'type' => 'text', 'label' => __( 'Google Analytics IDs', 'gswd-privacy' ), 'help' => __( 'The GA4 measurement ID (G-XXXXXXX). If Site Kit set the site up, also add its Google tag ID (GT-XXXXXXX). Separate several with commas.', 'gswd-privacy' ), 'placeholder' => 'G-XXXXXXXXXX, GT-XXXXXXX' ),
					'ads_id'          => array( 'type' => 'text', 'label' => __( 'Google Ads ID', 'gswd-privacy' ), 'help' => __( 'The conversion ID, AW-XXXXXXXXX. Goes in the Advertising category.', 'gswd-privacy' ), 'placeholder' => 'AW-XXXXXXXXX' ),
					'meta_pixel'      => array( 'type' => 'text', 'label' => __( 'Meta Pixel ID', 'gswd-privacy' ), 'help' => __( 'Numbers only. Goes in the Advertising category.', 'gswd-privacy' ), 'placeholder' => '123456789012345' ),
					'extra_analytics' => array( 'type' => 'checkbox', 'label' => __( 'Other analytics tools', 'gswd-privacy' ), 'text' => __( 'Show the Analytics category for other tools on this site (marked with data-gswd-consent="analytics")', 'gswd-privacy' ) ),
					'extra_marketing' => array( 'type' => 'checkbox', 'label' => __( 'Other advertising tools', 'gswd-privacy' ), 'text' => __( 'Show the Advertising category for other tools on this site (marked with data-gswd-consent="marketing")', 'gswd-privacy' ) ),
				),
			),
			'pages'  => array(
				'title'  => __( 'Policy pages', 'gswd-privacy' ),
				'intro'  => __( 'Linked from the banner. Add a "Privacy Settings" link to the footer with the URL #privacy-settings, or use the shortcode [gswd_privacy_settings].', 'gswd-privacy' ),
				'fields' => array(
					'privacy_page' => array( 'type' => 'page', 'label' => __( 'Privacy Policy page', 'gswd-privacy' ), 'help' => __( 'Empty uses the page set in Settings > Privacy.', 'gswd-privacy' ) ),
					'cookie_page'  => array( 'type' => 'page', 'label' => __( 'Cookie Policy page', 'gswd-privacy' ) ),
				),
			),
			'text'   => array(
				'title'  => __( 'Banner text', 'gswd-privacy' ),
				'intro'  => __( 'Leave a field empty to use the default, which names only the tools switched on above. Links are allowed in the message and note.', 'gswd-privacy' ),
				'fields' => array(
					'title'          => array( 'type' => 'text', 'label' => __( 'Title', 'gswd-privacy' ), 'placeholder' => 'title' ),
					'message'        => array( 'type' => 'textarea', 'label' => __( 'Message', 'gswd-privacy' ), 'placeholder' => 'message' ),
					'analytics_desc' => array( 'type' => 'textarea', 'label' => __( 'Analytics description', 'gswd-privacy' ), 'placeholder' => 'analytics_desc' ),
					'marketing_desc' => array( 'type' => 'textarea', 'label' => __( 'Advertising description', 'gswd-privacy' ), 'placeholder' => 'marketing_desc' ),
					'note'           => array( 'type' => 'textarea', 'label' => __( 'Note in Privacy Settings', 'gswd-privacy' ), 'help' => __( 'Optional small print, for example: The typefaces on this website load from Google Fonts, which does not set cookies.', 'gswd-privacy' ) ),
				),
			),
			'look'   => array(
				'title'  => __( 'Look', 'gswd-privacy' ),
				'fields' => array(
					'position'         => array( 'type' => 'select', 'label' => __( 'Position', 'gswd-privacy' ), 'options' => array( 'left' => __( 'Bottom left', 'gswd-privacy' ), 'right' => __( 'Bottom right', 'gswd-privacy' ) ), 'help' => __( 'On phones the banner always runs along the bottom.', 'gswd-privacy' ) ),
					'shape'            => array( 'type' => 'select', 'label' => __( 'Button shape', 'gswd-privacy' ), 'options' => array( 'rounded' => __( 'Rounded corners', 'gswd-privacy' ), 'pill' => __( 'Pill', 'gswd-privacy' ) ) ),
					'show_fab'         => array( 'type' => 'checkbox', 'label' => __( 'Privacy Settings button', 'gswd-privacy' ), 'text' => __( 'Show the small shield button after a visitor chooses, so they can change their mind', 'gswd-privacy' ) ),
					'color_accent'     => array( 'type' => 'color', 'label' => __( 'Brand color', 'gswd-privacy' ), 'help' => __( 'Buttons, links, switches and the shield button.', 'gswd-privacy' ) ),
					'color_accent_ink' => array( 'type' => 'color', 'label' => __( 'Text on brand color', 'gswd-privacy' ) ),
					'color_bg'         => array( 'type' => 'color', 'label' => __( 'Background', 'gswd-privacy' ) ),
					'color_ink'        => array( 'type' => 'color', 'label' => __( 'Text', 'gswd-privacy' ) ),
				),
			),
			'adv'    => array(
				'title'  => __( 'Advanced', 'gswd-privacy' ),
				'fields' => array(
					'enabled'       => array( 'type' => 'checkbox', 'label' => __( 'Banner', 'gswd-privacy' ), 'text' => __( 'Turned on', 'gswd-privacy' ) ),
					'gpc'           => array( 'type' => 'checkbox', 'label' => __( 'Global Privacy Control', 'gswd-privacy' ), 'text' => __( 'Treat browsers that send Global Privacy Control as a Deny, with no banner', 'gswd-privacy' ) ),
					'consent_mode'  => array( 'type' => 'checkbox', 'label' => __( 'Google Consent Mode v2', 'gswd-privacy' ), 'text' => __( 'Send consent signals to Google tags (needed for Google Ads)', 'gswd-privacy' ) ),
					'cookie_name'   => array( 'type' => 'text', 'label' => __( 'Consent cookie name', 'gswd-privacy' ), 'help' => __( 'Letters, numbers and underscores. When replacing a hand-built GSWD banner, use its cookie name (for example oldsite_consent) so visitors keep their choice.', 'gswd-privacy' ) ),
					'duration_days' => array( 'type' => 'number', 'label' => __( 'Remember the choice for (days)', 'gswd-privacy' ), 'min' => 30, 'max' => 730 ),
				),
			),
		);
	}

	public static function register() {
		register_setting(
			self::PAGE,
			GSWD_Privacy_Options::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => GSWD_Privacy_Options::defaults(),
			)
		);

		foreach ( self::fields() as $section_id => $section ) {
			add_settings_section(
				'gswdp_' . $section_id,
				$section['title'],
				function () use ( $section ) {
					if ( ! empty( $section['intro'] ) ) {
						echo '<p>' . esc_html( $section['intro'] ) . '</p>';
					}
				},
				self::PAGE
			);
			foreach ( $section['fields'] as $key => $field ) {
				add_settings_field(
					'gswdp_' . $key,
					$field['label'],
					array( __CLASS__, 'render_field' ),
					self::PAGE,
					'gswdp_' . $section_id,
					array_merge( $field, array( 'key' => $key, 'label_for' => 'gswdp_' . $key ) )
				);
			}
		}
	}

	public static function render_field( $f ) {
		$o    = GSWD_Privacy_Options::get();
		$key  = $f['key'];
		$name = GSWD_Privacy_Options::OPTION . '[' . $key . ']';
		$id   = 'gswdp_' . $key;
		$val  = isset( $o[ $key ] ) ? $o[ $key ] : '';

		$placeholder = isset( $f['placeholder'] ) ? $f['placeholder'] : '';
		// Text fields show the current default as their placeholder.
		if ( in_array( $placeholder, array( 'title', 'message', 'analytics_desc', 'marketing_desc' ), true ) ) {
			$placeholder = GSWD_Privacy_Options::default_text( $key );
		}

		switch ( $f['type'] ) {
			case 'checkbox':
				printf(
					'<label><input type="hidden" name="%1$s" value="0"><input type="checkbox" id="%2$s" name="%1$s" value="1" %3$s> %4$s</label>',
					esc_attr( $name ),
					esc_attr( $id ),
					checked( 1, (int) $val, false ),
					esc_html( $f['text'] )
				);
				break;
			case 'textarea':
				printf( '<textarea id="%1$s" name="%2$s" rows="3" class="large-text" placeholder="%3$s">%4$s</textarea>', esc_attr( $id ), esc_attr( $name ), esc_attr( $placeholder ), esc_textarea( $val ) );
				break;
			case 'select':
				printf( '<select id="%1$s" name="%2$s">', esc_attr( $id ), esc_attr( $name ) );
				foreach ( $f['options'] as $v => $label ) {
					printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $v ), selected( $val, $v, false ), esc_html( $label ) );
				}
				echo '</select>';
				break;
			case 'page':
				wp_dropdown_pages(
					array(
						'name'              => esc_attr( $name ),
						'id'                => esc_attr( $id ),
						'selected'          => (int) $val,
						'show_option_none'  => esc_html__( '(none)', 'gswd-privacy' ),
						'option_none_value' => '0',
						'post_status'       => array( 'publish' ),
					)
				);
				break;
			case 'color':
				printf( '<input type="text" id="%1$s" name="%2$s" value="%3$s" class="gswdp-color" data-default-color="%4$s">', esc_attr( $id ), esc_attr( $name ), esc_attr( $val ), esc_attr( GSWD_Privacy_Options::defaults()[ $key ] ) );
				break;
			case 'number':
				printf( '<input type="number" id="%1$s" name="%2$s" value="%3$s" min="%4$d" max="%5$d" class="small-text">', esc_attr( $id ), esc_attr( $name ), esc_attr( $val ), (int) $f['min'], (int) $f['max'] );
				break;
			default:
				printf( '<input type="text" id="%1$s" name="%2$s" value="%3$s" class="regular-text" placeholder="%4$s">', esc_attr( $id ), esc_attr( $name ), esc_attr( $val ), esc_attr( $placeholder ) );
		}

		if ( ! empty( $f['help'] ) ) {
			echo '<p class="description">' . esc_html( $f['help'] ) . '</p>';
		}
	}

	public static function sanitize( $input ) {
		$d   = GSWD_Privacy_Options::defaults();
		$in  = is_array( $input ) ? $input : array();
		$out = array();

		foreach ( array( 'enabled', 'extra_analytics', 'extra_marketing', 'show_fab', 'gpc', 'consent_mode' ) as $k ) {
			$out[ $k ] = empty( $in[ $k ] ) ? 0 : 1;
		}

		// Google IDs: keep the valid ones, report the rest.
		$ids  = GSWD_Privacy_Options::split_ids( isset( $in['google_ids'] ) ? $in['google_ids'] : '' );
		$good = array();
		foreach ( $ids as $id ) {
			if ( preg_match( '/^(G|GT)-[A-Z0-9]{4,}$/', $id ) ) {
				$good[] = $id;
			} else {
				/* translators: %s: the ID that was typed. */
				add_settings_error( self::PAGE, 'gswdp_gid', sprintf( __( '"%s" is not a Google Analytics ID (G-... or GT-...), so it was left out.', 'gswd-privacy' ), $id ) );
			}
		}
		$out['google_ids'] = implode( ', ', $good );

		$ads = strtoupper( trim( isset( $in['ads_id'] ) ? (string) $in['ads_id'] : '' ) );
		if ( '' !== $ads && ! preg_match( '/^AW-\d{6,}$/', $ads ) ) {
			add_settings_error( self::PAGE, 'gswdp_ads', __( 'The Google Ads ID should look like AW-123456789, so it was left out.', 'gswd-privacy' ) );
			$ads = '';
		}
		$out['ads_id'] = $ads;

		$pixel = preg_replace( '/\s+/', '', isset( $in['meta_pixel'] ) ? (string) $in['meta_pixel'] : '' );
		if ( '' !== $pixel && ! preg_match( '/^\d{10,20}$/', $pixel ) ) {
			add_settings_error( self::PAGE, 'gswdp_pixel', __( 'The Meta Pixel ID should be numbers only, so it was left out.', 'gswd-privacy' ) );
			$pixel = '';
		}
		$out['meta_pixel'] = $pixel;

		$allowed = array(
			'a'      => array( 'href' => true, 'target' => true, 'rel' => true ),
			'strong' => array(),
			'em'     => array(),
		);
		$out['title'] = sanitize_text_field( isset( $in['title'] ) ? $in['title'] : '' );
		foreach ( array( 'message', 'note' ) as $k ) {
			$out[ $k ] = wp_kses( trim( isset( $in[ $k ] ) ? (string) $in[ $k ] : '' ), $allowed );
		}
		foreach ( array( 'analytics_desc', 'marketing_desc' ) as $k ) {
			$out[ $k ] = sanitize_textarea_field( isset( $in[ $k ] ) ? $in[ $k ] : '' );
		}

		$out['privacy_page'] = absint( isset( $in['privacy_page'] ) ? $in['privacy_page'] : 0 );
		$out['cookie_page']  = absint( isset( $in['cookie_page'] ) ? $in['cookie_page'] : 0 );

		$out['position'] = ( isset( $in['position'] ) && 'right' === $in['position'] ) ? 'right' : 'left';
		$out['shape']    = ( isset( $in['shape'] ) && 'pill' === $in['shape'] ) ? 'pill' : 'rounded';
		foreach ( array( 'color_accent', 'color_accent_ink', 'color_bg', 'color_ink' ) as $k ) {
			$c         = sanitize_hex_color( isset( $in[ $k ] ) ? $in[ $k ] : '' );
			$out[ $k ] = $c ? $c : $d[ $k ];
		}

		$cookie             = preg_replace( '/[^A-Za-z0-9_]/', '', isset( $in['cookie_name'] ) ? (string) $in['cookie_name'] : '' );
		$out['cookie_name'] = '' !== $cookie ? $cookie : $d['cookie_name'];
		$days               = absint( isset( $in['duration_days'] ) ? $in['duration_days'] : $d['duration_days'] );
		$out['duration_days'] = max( 30, min( 730, $days ? $days : $d['duration_days'] ) );

		GSWD_Privacy_Options::flush();
		return $out;
	}

	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Privacy (GSWD)', 'gswd-privacy' ); ?></h1>
			<p><?php esc_html_e( 'Cookie consent for this site. Google Analytics, Google Ads and the Meta Pixel load only after a visitor agrees.', 'gswd-privacy' ); ?></p>
			<form action="options.php" method="post">
				<?php
				settings_fields( self::PAGE );
				do_settings_sections( self::PAGE );
				submit_button();
				?>
			</form>
			<p class="description">
				<?php
				/* translators: %s: plugin version. */
				printf( esc_html__( 'GSWD Privacy %s by Gulf Shore Web Design.', 'gswd-privacy' ), esc_html( GSWD_PRIVACY_VERSION ) );
				?>
			</p>
		</div>
		<?php
	}

	/* ---------- warnings ---------- */

	/**
	 * True when Site Kit is placing its own Google Analytics tag, which runs
	 * outside the banner.
	 */
	public static function sitekit_places_ga() {
		if ( ! defined( 'GOOGLESITEKIT_VERSION' ) ) {
			return false;
		}
		$s = get_option( 'googlesitekit_analytics-4_settings' );
		return is_array( $s ) && ! empty( $s['useSnippet'] );
	}

	/**
	 * Active plugins that run their own cookie banner.
	 */
	public static function other_banners() {
		$found = array();
		$known = array( 'termageddon', 'usercentrics', 'cookie-law-info', 'cookieyes', 'complianz', 'cookie-notice', 'gdpr-cookie-compliance', 'cookiebot', 'iubenda', 'borlabs', 'real-cookie-banner', 'moove' );
		foreach ( (array) get_option( 'active_plugins', array() ) as $plugin ) {
			foreach ( $known as $k ) {
				if ( false !== stripos( $plugin, $k ) ) {
					$found[] = $plugin;
					break;
				}
			}
		}
		return $found;
	}

	public static function notices() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$screen  = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$ours    = $screen && 'settings_page_' . self::PAGE === $screen->id;
		$plugins = $screen && 'plugins' === $screen->id;
		$o       = GSWD_Privacy_Options::get();

		if ( empty( $o['enabled'] ) ) {
			return;
		}

		// These two mean tracking runs before consent, so they show on every admin page.
		if ( self::sitekit_places_ga() ) {
			printf(
				'<div class="notice notice-error"><p><strong>%1$s</strong> %2$s <a href="%3$s">%4$s</a></p></div>',
				esc_html__( 'GSWD Privacy:', 'gswd-privacy' ),
				esc_html__( 'Site Kit is placing the Google Analytics code itself, so it loads outside the cookie banner. The banner holds it back for now, but turn this off so nothing loads before consent: Site Kit > Settings > Connected Services > Analytics > Edit, then turn off "Place Google Analytics code". Reporting in Site Kit keeps working. Add the same IDs under Tracking tags here.', 'gswd-privacy' ),
				esc_url( admin_url( 'admin.php?page=googlesitekit-settings' ) ),
				esc_html__( 'Open Site Kit settings', 'gswd-privacy' )
			);
		}
		$others = self::other_banners();
		if ( $others ) {
			printf(
				'<div class="notice notice-error"><p><strong>%1$s</strong> %2$s <code>%3$s</code></p></div>',
				esc_html__( 'GSWD Privacy:', 'gswd-privacy' ),
				esc_html__( 'Another cookie banner plugin is active. Visitors would see two banners. Deactivate and delete:', 'gswd-privacy' ),
				esc_html( implode( ', ', $others ) )
			);
		}

		if ( ! $ours && ! $plugins ) {
			return;
		}
		if ( ! GSWD_Privacy_Options::has_any_category() ) {
			printf(
				'<div class="notice notice-info"><p><strong>%1$s</strong> %2$s <a href="%3$s">%4$s</a></p></div>',
				esc_html__( 'GSWD Privacy:', 'gswd-privacy' ),
				esc_html__( 'No tracking tags are set up yet, so no banner is showing.', 'gswd-privacy' ),
				esc_url( admin_url( 'options-general.php?page=' . self::PAGE ) ),
				esc_html__( 'Add them', 'gswd-privacy' )
			);
		} elseif ( ! GSWD_Privacy_Options::privacy_url() ) {
			printf(
				'<div class="notice notice-warning"><p><strong>%1$s</strong> %2$s</p></div>',
				esc_html__( 'GSWD Privacy:', 'gswd-privacy' ),
				esc_html__( 'No Privacy Policy page is set, so the banner has no policy link. Pick one under Policy pages.', 'gswd-privacy' )
			);
		}
	}
}
