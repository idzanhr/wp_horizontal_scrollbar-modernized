<?php
/**
 * Front-end output: the scrolling ticker, automatic placement and fixed bars.
 *
 * @package HSAM
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register front-end assets; they are enqueued only when something is shown.
 */
function hsam_register_front_assets() {
	wp_register_style( 'hsam-front', HSAM_URL . 'assets/css/front.css', array(), HSAM_VERSION );
	wp_register_style( 'hsam-icons', HSAM_URL . 'assets/css/icons.css', array(), HSAM_VERSION );
	wp_register_script(
		'hsam-front',
		HSAM_URL . 'assets/js/front.js',
		array(),
		HSAM_VERSION,
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
}

/**
 * Enqueue the front-end assets (safe to call several times).
 */
function hsam_use_front_assets() {
	if ( ! wp_style_is( 'hsam-front', 'registered' ) ) {
		hsam_register_front_assets();
	}
	wp_enqueue_style( 'hsam-front' );
	wp_enqueue_script( 'hsam-front' );
}

/**
 * Convert the classic marquee settings into a speed in pixels per second.
 * A marquee moves "amount" px every "delay" ms, never faster than every 60 ms.
 *
 * @param int $amount Scroll amount.
 * @param int $delay  Scroll delay in ms.
 * @return int
 */
function hsam_speed( $amount, $delay ) {
	$amount = max( 1, absint( $amount ) );
	$delay  = max( 60, absint( $delay ) );
	return (int) max( 5, round( $amount * 1000 / $delay ) );
}

/**
 * One announcement with its optional link.
 *
 * @param object $row   Announcement row.
 * @param string $style Extra inline style for the link.
 * @return string
 */
function hsam_render_text( $row, $style = '' ) {
	$text = wp_kses_post( $row->content );
	$link = trim( (string) $row->link );

	if ( '' === $link ) {
		return $text;
	}

	return sprintf(
		'<a href="%1$s"%2$s%3$s>%4$s</a>',
		esc_url( $link ),
		$row->new_tab ? ' target="_blank" rel="noopener"' : '',
		$style ? ' style="' . esc_attr( $style ) . '"' : '',
		$text
	);
}

/**
 * Shortcode [hsa-ticker group="GROUP1" scrollamount="2" scrolldelay="5" direction="left" style=""].
 * Without a group every group is shown.
 *
 * @param array|string $atts Attributes.
 * @return string
 */
function hsam_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'group'        => '',
			'scrollamount' => '',
			'scrolldelay'  => '',
			'direction'    => '',
			'style'        => '',
		),
		is_array( $atts ) ? $atts : array(),
		'hsa-ticker'
	);

	$rows = hsam_get_active( 'scroll', sanitize_text_field( $atts['group'] ) );

	if ( empty( $rows ) ) {
		$none = hsam_setting( 'empty_text' );
		return '' === $none ? '' : '<div class="hsam-empty">' . wp_kses_post( $none ) . '</div>';
	}

	$amount    = '' !== $atts['scrollamount'] ? $atts['scrollamount'] : hsam_setting( 'scroll_amount' );
	$delay     = '' !== $atts['scrolldelay'] ? $atts['scrolldelay'] : hsam_setting( 'scroll_delay' );
	$direction = hsam_pick( '' !== $atts['direction'] ? $atts['direction'] : hsam_setting( 'direction' ), array( 'left', 'right' ) );
	$style     = hsam_sanitize_inline_css( '' !== $atts['style'] ? $atts['style'] : hsam_setting( 'style' ) );

	$items = '';
	foreach ( $rows as $row ) {
		$items .= '<span class="hsam-ticker__item">' . hsam_render_text( $row ) . '</span>';
	}

	hsam_use_front_assets();

	return sprintf(
		'<div class="hsam-ticker hsam-ticker--%1$s" data-speed="%2$d" role="marquee" aria-live="off"%3$s><div class="hsam-ticker__track">%4$s</div></div>',
		esc_attr( $direction ),
		hsam_speed( $amount, $delay ),
		$style ? ' style="' . esc_attr( $style ) . '"' : '',
		$items
	);
}

/*
 * ---------------------------------------------------------------------------
 * Automatic placement (Settings → "Where the ticker appears")
 * ---------------------------------------------------------------------------
 */

/**
 * Hook the ticker into the theme according to the settings.
 */
function hsam_register_auto_display() {
	switch ( hsam_setting( 'auto_mode' ) ) {
		case 'top':
			add_action( 'wp_body_open', 'hsam_auto_print', 5 );
			break;
		case 'footer':
			add_action( 'wp_footer', 'hsam_auto_print', 5 );
			break;
		case 'before_content':
		case 'after_content':
			add_filter( 'the_content', 'hsam_auto_content', 20 );
			break;
	}
}

/**
 * Whether the automatic ticker applies to the current page.
 *
 * @return bool
 */
function hsam_auto_applies() {
	if ( is_admin() || is_feed() || wp_doing_ajax() ) {
		return false;
	}
	$where = hsam_setting( 'auto_where' );
	if ( 'home' === $where ) {
		return is_front_page();
	}
	if ( 'singular' === $where ) {
		return is_singular();
	}
	return true;
}

/**
 * The automatic ticker's HTML.
 *
 * @return string
 */
function hsam_auto_html() {
	$html = hsam_shortcode( array( 'group' => hsam_setting( 'auto_group' ) ) );
	return '' === $html ? '' : '<div class="hsam-auto hsam-auto--' . esc_attr( hsam_setting( 'auto_mode' ) ) . '">' . $html . '</div>';
}

/**
 * Print the ticker (top / footer placement).
 */
function hsam_auto_print() {
	if ( hsam_auto_applies() ) {
		echo hsam_auto_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in hsam_shortcode().
	}
}

/**
 * Add the ticker above or below the main post content.
 *
 * @param string $content Post content.
 * @return string
 */
function hsam_auto_content( $content ) {
	if ( ! is_singular() || ! in_the_loop() || ! is_main_query() || ! hsam_auto_applies() ) {
		return $content;
	}
	$html = hsam_auto_html();
	return 'before_content' === hsam_setting( 'auto_mode' ) ? $html . $content : $content . $html;
}

/*
 * ---------------------------------------------------------------------------
 * Fixed bars
 * ---------------------------------------------------------------------------
 */

/**
 * Whether a fixed bar should be shown on the current request.
 *
 * @param array<string,mixed> $o Bar options.
 * @return bool
 */
function hsam_fixed_bar_visible( array $o ) {
	if ( 'home' === $o['display_on'] && ! is_front_page() ) {
		return false;
	}
	if ( 'ids' === $o['display_on'] ) {
		$ids = array_map( 'absint', explode( ',', $o['post_ids'] ) );
		if ( ! is_singular() || ! in_array( (int) get_queried_object_id(), $ids, true ) ) {
			return false;
		}
	}
	if ( $o['show_only_mobile'] && ! wp_is_mobile() ) {
		return false;
	}
	if ( $o['hide_on_mobile'] && wp_is_mobile() ) {
		return false;
	}
	if ( $o['show_only_google'] ) {
		$referer = isset( $_SERVER['HTTP_REFERER'] ) ? (string) wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ) ), PHP_URL_HOST ) : '';
		if ( ! preg_match( '/(^|\.)google\.[a-z.]+$/i', $referer ) ) {
			return false;
		}
	}
	return true;
}

/**
 * Social icon links from the settings.
 *
 * @return array<string,string> Icon name => URL.
 */
function hsam_social_links() {
	return array_filter(
		array(
			'facebook'     => hsam_setting( 'facebook_url' ),
			'youtube-play' => hsam_setting( 'youtube_url' ),
			'twitter'      => hsam_setting( 'x_url' ),
		)
	);
}

/**
 * HTML of one fixed bar.
 *
 * @param object              $row Announcement row.
 * @param array<string,mixed> $o   Bar options.
 * @return string
 */
function hsam_fixed_bar_html( $row, array $o ) {
	$style = array(
		'position:' . $o['position'],
		$o['location'] . ':0',
		'text-align:' . $o['text_align'],
		'font-size:' . (int) $o['font_size'] . 'px',
	);
	if ( $o['bold'] ) {
		$style[] = 'font-weight:600';
	}
	if ( $o['text_color'] ) {
		$style[] = 'color:' . $o['text_color'];
	}
	if ( $o['bg_color'] ) {
		$style[] = 'background-color:' . $o['bg_color'];
	}
	$style = implode( ';', $style ) . ';' . $o['custom_css'];

	$button = '';
	if ( '' !== $o['cta_text'] && '' !== $o['cta_link'] ) {
		$button_style = ( $o['button_color'] ? 'background-color:' . $o['button_color'] . ';' : '' ) .
			( $o['button_text_color'] ? 'color:' . $o['button_text_color'] . ';' : '' );
		$button       = sprintf(
			'<a class="hsam-button" href="%1$s"%2$s>%3$s</a>',
			esc_url( $o['cta_link'] ),
			$button_style ? ' style="' . esc_attr( $button_style ) . '"' : '',
			esc_html( $o['cta_text'] )
		);
	}

	$social = '';
	$links  = $o['show_social_icons'] ? hsam_social_links() : array();
	if ( $links ) {
		wp_enqueue_style( 'hsam-icons' );
		$names  = array(
			'facebook'     => 'Facebook',
			'youtube-play' => 'YouTube',
			'twitter'      => 'X',
		);
		$social = '<div class="hsam-social hsam-social--' . esc_attr( $o['social_icons_align'] ) . '">';
		foreach ( $links as $icon => $url ) {
			$social .= sprintf(
				'<a class="hsam-social__link" href="%1$s" target="_blank" rel="noopener"><span class="hsam-icon-%2$s" aria-hidden="true"></span><span class="screen-reader-text">%3$s</span></a>',
				esc_url( $url ),
				esc_attr( $icon ),
				esc_html( $names[ $icon ] )
			);
		}
		$social .= '</div>';
	}

	$content = hsam_render_text( $row, $o['text_color'] ? 'color:' . $o['text_color'] : '' );
	$content = 'before' === $o['cta_position'] ? $button . $content : $content . $button;

	return sprintf(
		'<div class="hsam-fixed-bar hsam-fixed-bar--%1$s %2$s" style="%3$s" role="region" aria-label="%4$s">%5$s<div class="hsam-fixed-bar__content">%6$s</div></div>',
		esc_attr( $o['location'] ),
		esc_attr( $o['css_class'] ),
		esc_attr( $style ),
		esc_attr__( 'Announcement', 'horizontal-scrolling-announcement-modernized' ),
		$social,
		$content
	);
}

/**
 * Print the fixed bars that apply to the current page (wp_footer).
 */
function hsam_render_fixed_bars() {
	if ( is_admin() || is_feed() ) {
		return;
	}

	$html = '';
	foreach ( hsam_get_active( 'fixed' ) as $row ) {
		$options = hsam_decode_fixed_options( $row->options );
		if ( hsam_fixed_bar_visible( $options ) ) {
			$html .= hsam_fixed_bar_html( $row, $options );
		}
	}

	if ( '' !== $html ) {
		// Styles enqueued during wp_footer are printed by WordPress right after.
		hsam_use_front_assets();
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts.
	}
}
