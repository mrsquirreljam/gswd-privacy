<?php
/**
 * Everything visitors see: the early consent defaults in <head>, the banner,
 * the Privacy Settings dialog and the [gswd_privacy_settings] shortcode.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class GSWD_Privacy_Frontend {

	const HANDLE = 'gswd-privacy';

	public static function init() {
		add_action( 'wp_head', array( __CLASS__, 'print_defaults' ), 1 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'wp_footer', array( __CLASS__, 'print_banner' ), 5 );
		add_shortcode( 'gswd_privacy_settings', array( __CLASS__, 'shortcode' ) );

		// Keep page speed plugins from combining, deferring or rewriting the
		// consent scripts. The defaults must run before any Google tag.
		add_filter( 'sgo_javascript_combine_exclude', array( __CLASS__, 'exclude_handle' ) );
		add_filter( 'sgo_js_minify_exclude', array( __CLASS__, 'exclude_handle' ) );
		add_filter( 'sgo_js_async_exclude', array( __CLASS__, 'exclude_handle' ) );
		add_filter( 'sgo_javascript_combine_excluded_inline_content', array( __CLASS__, 'exclude_inline' ) );
	}

	/**
	 * True when the banner should load on this request.
	 */
	public static function active() {
		$o = GSWD_Privacy_Options::get();
		if ( empty( $o['enabled'] ) || is_admin() || is_feed() || wp_doing_ajax() ) {
			return false;
		}
		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return false;
		}
		if ( self::in_page_builder() ) {
			return false;
		}
		return (bool) apply_filters( 'gswd_privacy_active', true );
	}

	/**
	 * Page builder editors and previews, where a banner only gets in the way.
	 */
	private static function in_page_builder() {
		if ( function_exists( 'bricks_is_builder' ) && ( bricks_is_builder() || ( function_exists( 'bricks_is_builder_iframe' ) && bricks_is_builder_iframe() ) ) ) {
			return true;
		}
		if ( function_exists( 'et_core_is_fb_enabled' ) && et_core_is_fb_enabled() ) {
			return true;
		}
		if ( function_exists( 'fusion_is_preview_frame' ) && fusion_is_preview_frame() ) {
			return true;
		}
		if ( function_exists( 'fusion_is_builder_frame' ) && fusion_is_builder_frame() ) {
			return true;
		}
		if ( class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->preview ) && \Elementor\Plugin::$instance->preview->is_preview_mode() ) {
			return true;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['fl_builder'] ) || isset( $_GET['ct_builder'] ) || isset( $_GET['elementor-preview'] ) ) {
			return true;
		}
		return false;
	}

	private static function g_ids_only( $ids ) {
		return array_values(
			array_filter(
				$ids,
				function ( $id ) {
					return 0 === strpos( $id, 'G-' );
				}
			)
		);
	}

	/**
	 * Runs first in <head>. Sets every Google consent signal to denied, then
	 * applies a choice the visitor already saved, and blocks GA measurement
	 * IDs outright until analytics is allowed. This also covers a Google tag
	 * placed by another plugin, such as Site Kit.
	 */
	public static function print_defaults() {
		if ( ! self::active() ) {
			return;
		}
		$o      = GSWD_Privacy_Options::get();
		$cookie = GSWD_Privacy_Options::cookie_name();
		$gids   = self::g_ids_only( GSWD_Privacy_Options::google_ids() );
		$cm     = ! empty( $o['consent_mode'] );

		$js  = '(function(w,d){';
		$js .= 'var N=' . wp_json_encode( $cookie ) . ',G=' . wp_json_encode( $gids ) . ',s=null;';
		$js .= 'try{var m=d.cookie.match(new RegExp("(?:^|; )"+N+"=([^;]*)"));if(m){var o=JSON.parse(decodeURIComponent(m[1]));';
		$js .= 'if(o&&o.v===2){s={a:o.a===1,m:o.m===1};}else if(o&&o.v===1){s={a:o.m===1,m:o.m===1};}}}catch(e){}';
		$js .= 'w.dataLayer=w.dataLayer||[];if(typeof w.gtag!=="function"){w.gtag=function(){w.dataLayer.push(arguments);};}';
		if ( $cm ) {
			$js .= 'w.gtag("consent","default",{ad_storage:"denied",ad_user_data:"denied",ad_personalization:"denied",analytics_storage:"denied",functionality_storage:"granted",security_storage:"granted",wait_for_update:500});';
			$js .= 'w.gtag("set","ads_data_redaction",true);';
			$js .= 'if(s){var A=s.a?"granted":"denied",M=s.m?"granted":"denied";w.gtag("consent","update",{analytics_storage:A,ad_storage:M,ad_user_data:M,ad_personalization:M});}';
		}
		$js .= 'var a=!!(s&&s.a);for(var i=0;i<G.length;i++){w["ga-disable-"+G[i]]=!a;}';
		$js .= 'w.gswdPrivacyEarly=s;';
		$js .= '})(window,document);';

		wp_print_inline_script_tag(
			$js,
			array(
				'id'               => 'gswd-privacy-defaults',
				'data-cfasync'     => 'false',
				'data-no-optimize' => '1',
				'data-no-defer'    => '1',
				'data-no-minify'   => '1',
			)
		);
	}

	public static function enqueue() {
		if ( ! self::active() || ! GSWD_Privacy_Options::has_any_category() ) {
			return;
		}
		$o = GSWD_Privacy_Options::get();

		wp_enqueue_style( self::HANDLE, GSWD_PRIVACY_URL . 'assets/gswd-privacy.css', array(), GSWD_PRIVACY_VERSION );

		$vars = sprintf(
			'.gswdp{--gswdp-accent:%1$s;--gswdp-accent-ink:%2$s;--gswdp-bg:%3$s;--gswdp-ink:%4$s}',
			self::color( $o['color_accent'], '#1b365c' ),
			self::color( $o['color_accent_ink'], '#ffffff' ),
			self::color( $o['color_bg'], '#ffffff' ),
			self::color( $o['color_ink'], '#1f2933' )
		);
		wp_add_inline_style( self::HANDLE, $vars );

		wp_enqueue_script( self::HANDLE, GSWD_PRIVACY_URL . 'assets/gswd-privacy.js', array(), GSWD_PRIVACY_VERSION, true );

		$cats   = GSWD_Privacy_Options::categories();
		$config = array(
			'cookie'      => GSWD_Privacy_Options::cookie_name(),
			'days'        => max( 1, min( 730, (int) $o['duration_days'] ) ),
			'gpc'         => ! empty( $o['gpc'] ),
			'consentMode' => ! empty( $o['consent_mode'] ),
			'cats'        => array(
				'analytics' => $cats['analytics'],
				'marketing' => $cats['marketing'],
			),
			'google'      => GSWD_Privacy_Options::google_ids(),
			'ads'         => (string) $o['ads_id'],
			'pixel'       => (string) $o['meta_pixel'],
		);
		wp_add_inline_script( self::HANDLE, 'window.gswdPrivacyConfig=' . wp_json_encode( $config ) . ';', 'before' );
	}

	private static function color( $value, $fallback ) {
		$c = sanitize_hex_color( $value );
		return $c ? $c : $fallback;
	}

	public static function exclude_handle( $handles ) {
		$handles   = is_array( $handles ) ? $handles : array();
		$handles[] = self::HANDLE;
		return $handles;
	}

	public static function exclude_inline( $content ) {
		$content   = is_array( $content ) ? $content : array();
		$content[] = 'gswdPrivacy';
		return $content;
	}

	public static function shortcode( $atts ) {
		$atts = shortcode_atts( array( 'text' => __( 'Privacy Settings', 'gswd-privacy' ) ), $atts, 'gswd_privacy_settings' );
		return '<a href="#privacy-settings" class="gswdp-settings-link">' . esc_html( $atts['text'] ) . '</a>';
	}

	/**
	 * One category row in the dialog: name, switch (or "Always active"),
	 * description, and a "Show cookies" list that opens with the chevron.
	 */
	private static function category_row( $cat, $name, $desc, $rows, $always = false ) {
		$id = 'gswdp-' . $cat;
		ob_start();
		?>
<div class="gswdp-cat">
<div class="gswdp-cat-row">
<button type="button" class="gswdp-chev" data-gswdp="expand" aria-expanded="false" aria-controls="<?php echo esc_attr( $id ); ?>-more"><svg class="gswdp-chev-icon" viewBox="0 0 16 16" aria-hidden="true" focusable="false"><path d="M6 3l5 5-5 5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span class="gswdp-cat-name"><?php echo esc_html( $name ); ?></span></button>
		<?php if ( $always ) : ?>
<span class="gswdp-always"><?php esc_html_e( 'Always active', 'gswd-privacy' ); ?></span>
		<?php else : ?>
<span class="gswdp-switch"><input type="checkbox" id="<?php echo esc_attr( $id ); ?>" class="gswdp-toggle" data-cat="<?php echo esc_attr( $cat ); ?>" role="switch" aria-label="<?php echo esc_attr( $name ); ?>"><span class="gswdp-slider" aria-hidden="true"></span></span>
		<?php endif; ?>
</div>
<p class="gswdp-cat-desc"><?php echo esc_html( $desc ); ?></p>
<div class="gswdp-more" id="<?php echo esc_attr( $id ); ?>-more" hidden>
		<?php if ( $rows ) : ?>
<table class="gswdp-table"><thead><tr><th scope="col"><?php esc_html_e( 'Provider', 'gswd-privacy' ); ?></th><th scope="col"><?php esc_html_e( 'Cookies', 'gswd-privacy' ); ?></th><th scope="col"><?php esc_html_e( 'Kept for', 'gswd-privacy' ); ?></th></tr></thead><tbody>
			<?php foreach ( $rows as $r ) : ?>
<tr><td><?php echo esc_html( $r[0] ); ?></td><td><code><?php echo esc_html( $r[1] ); ?></code></td><td><?php echo esc_html( $r[2] ); ?></td></tr>
			<?php endforeach; ?>
</tbody></table>
		<?php else : ?>
<p class="gswdp-cat-desc"><?php esc_html_e( 'The tools in this category are listed in our Cookie Policy.', 'gswd-privacy' ); ?></p>
		<?php endif; ?>
</div>
</div>
		<?php
		return ob_get_clean();
	}

	public static function print_banner() {
		if ( ! self::active() || ! GSWD_Privacy_Options::has_any_category() ) {
			return;
		}
		$o       = GSWD_Privacy_Options::get();
		$cats    = GSWD_Privacy_Options::categories();
		$details = GSWD_Privacy_Options::cookie_details();
		$privacy = GSWD_Privacy_Options::privacy_url();
		$cookies = GSWD_Privacy_Options::cookie_url();
		$classes = 'gswdp' . ( 'right' === $o['position'] ? ' gswdp--right' : '' ) . ( 'pill' === $o['shape'] ? ' gswdp--pill' : '' );
		$days    = max( 1, min( 730, (int) $o['duration_days'] ) );
		$months  = max( 1, (int) round( $days / 30.4 ) );

		$links = '';
		if ( $privacy ) {
			$links .= '<a href="' . esc_url( $privacy ) . '">' . esc_html__( 'Privacy Policy', 'gswd-privacy' ) . '</a>';
		}
		if ( $cookies ) {
			$links .= '<a href="' . esc_url( $cookies ) . '">' . esc_html__( 'Cookie Policy', 'gswd-privacy' ) . '</a>';
		}

		$allowed = array(
			'a'      => array( 'href' => true, 'target' => true, 'rel' => true ),
			'strong' => array(),
			'em'     => array(),
		);
		?>
<div class="<?php echo esc_attr( $classes ); ?>" id="gswd-privacy" data-nosnippet>
<div class="gswdp-banner" role="region" aria-label="<?php esc_attr_e( 'Cookie consent', 'gswd-privacy' ); ?>" hidden>
<p class="gswdp-title"><?php echo esc_html( GSWD_Privacy_Options::title() ); ?></p>
<p class="gswdp-text"><?php echo wp_kses( GSWD_Privacy_Options::message(), $allowed ); ?></p>
		<?php if ( $links ) : ?>
<p class="gswdp-links"><?php echo $links; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?></p>
		<?php endif; ?>
<div class="gswdp-actions"><button type="button" class="gswdp-btn gswdp-primary" data-gswdp="accept"><?php esc_html_e( 'Accept all', 'gswd-privacy' ); ?></button><button type="button" class="gswdp-btn" data-gswdp="deny"><?php esc_html_e( 'Reject all', 'gswd-privacy' ); ?></button><button type="button" class="gswdp-btn" data-gswdp="settings"><?php esc_html_e( 'Customize', 'gswd-privacy' ); ?></button></div>
</div>
<div class="gswdp-overlay" data-gswdp="close" hidden></div>
<div class="gswdp-dialog" role="dialog" aria-modal="true" aria-labelledby="gswdp-dialog-title" hidden>
<div class="gswdp-head"><p class="gswdp-dtitle" id="gswdp-dialog-title"><?php esc_html_e( 'Customize your cookie preferences', 'gswd-privacy' ); ?></p><button type="button" class="gswdp-x" data-gswdp="close" aria-label="<?php esc_attr_e( 'Close', 'gswd-privacy' ); ?>">&times;</button></div>
<div class="gswdp-body">
<p class="gswdp-text"><?php esc_html_e( 'Cookies are small files a website saves in your browser. We use them to keep this site working and, only if you allow it, to learn how the site is used and how our advertising performs. Each category below explains what its cookies do.', 'gswd-privacy' ); ?> <button type="button" class="gswdp-showmore" data-gswdp="showmore" aria-expanded="false" aria-controls="gswdp-intro-more"><?php esc_html_e( 'Show more', 'gswd-privacy' ); ?></button></p>
<p class="gswdp-text" id="gswdp-intro-more" hidden>
		<?php
		/* translators: %d: number of months the choice is remembered. */
		printf( esc_html( _n( 'Necessary cookies are always on, because the site cannot work without them. Every other category stays off until you turn it on. Your choice is saved in this browser for %d month, and you can change it at any time with the Privacy Settings button.', 'Necessary cookies are always on, because the site cannot work without them. Every other category stays off until you turn it on. Your choice is saved in this browser for %d months, and you can change it at any time with the Privacy Settings button.', $months, 'gswd-privacy' ) ), (int) $months );
		if ( $links ) {
			echo ' ' . esc_html__( 'More detail is in our', 'gswd-privacy' ) . ' ';
			$parts = array();
			if ( $privacy ) {
				$parts[] = '<a href="' . esc_url( $privacy ) . '">' . esc_html__( 'Privacy Policy', 'gswd-privacy' ) . '</a>';
			}
			if ( $cookies ) {
				$parts[] = '<a href="' . esc_url( $cookies ) . '">' . esc_html__( 'Cookie Policy', 'gswd-privacy' ) . '</a>';
			}
			echo implode( ' ' . esc_html__( 'and', 'gswd-privacy' ) . ' ', $parts ) . '.'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
		}
		?>
</p>
		<?php
		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- category_row escapes its own output.
		echo self::category_row( 'necessary', __( 'Necessary', 'gswd-privacy' ), __( 'Necessary cookies make the basic features of the site work, like security, page loading and remembering the choices you make here. They are not used to follow you around the web.', 'gswd-privacy' ), $details['necessary'], true );
		if ( $cats['analytics'] ) {
			echo self::category_row( 'analytics', __( 'Analytics', 'gswd-privacy' ), GSWD_Privacy_Options::analytics_desc(), $details['analytics'] );
		}
		if ( $cats['marketing'] ) {
			echo self::category_row( 'marketing', __( 'Advertising', 'gswd-privacy' ), GSWD_Privacy_Options::marketing_desc(), $details['marketing'] );
		}
		// phpcs:enable
		?>
		<?php if ( '' !== trim( (string) $o['note'] ) ) : ?>
<p class="gswdp-note"><?php echo wp_kses( $o['note'], $allowed ); ?></p>
		<?php endif; ?>
</div>
<div class="gswdp-actions gswdp-dactions"><button type="button" class="gswdp-btn" data-gswdp="deny"><?php esc_html_e( 'Reject all', 'gswd-privacy' ); ?></button><button type="button" class="gswdp-btn gswdp-primary" data-gswdp="save"><?php esc_html_e( 'Save my preferences', 'gswd-privacy' ); ?></button><button type="button" class="gswdp-btn gswdp-primary" data-gswdp="accept"><?php esc_html_e( 'Accept all', 'gswd-privacy' ); ?></button></div>
</div>
		<?php if ( ! empty( $o['show_fab'] ) ) : ?>
<button type="button" class="gswdp-fab" data-gswdp="settings" aria-label="<?php esc_attr_e( 'Privacy Settings', 'gswd-privacy' ); ?>" title="<?php esc_attr_e( 'Privacy Settings', 'gswd-privacy' ); ?>" hidden><svg class="gswdp-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 3l7 3v5c0 4.5-3 8.4-7 10-4-1.6-7-5.5-7-10V6l7-3z"/><path d="M9 12l2 2 4-4"/></svg></button>
		<?php endif; ?>
</div>
		<?php
	}
}
