<?php
/**
 * Front-end output: the scrolling ticker and the fixed bars.
 *
 * @package HorizontalScrollingAnnouncement
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register front-end assets. The ticker assets are enqueued when used.
 */
function hsa_enqueue_front_assets() {
	wp_register_style( 'hsa-front', HSA_URL . 'assets/css/front.css', array(), HSA_VERSION );
	wp_register_script(
		'hsa-front',
		HSA_URL . 'assets/js/front.js',
		array(),
		HSA_VERSION,
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
}

/**
 * Enqueue the front-end assets (safe to call several times).
 */
function hsa_use_front_assets() {
	if ( ! wp_style_is( 'hsa-front', 'registered' ) ) {
		hsa_enqueue_front_assets();
	}
	wp_enqueue_style( 'hsa-front' );
	wp_enqueue_script( 'hsa-front' );
}

/**
 * Convert the classic marquee settings into a speed in pixels per second.
 *
 * A marquee moves "scrollamount" pixels every "scrolldelay" milliseconds,
 * and browsers never go faster than one step every 60 ms.
 *
 * @param int $amount Scroll amount.
 * @param int $delay  Scroll delay in ms.
 * @return int
 */
function hsa_speed( $amount, $delay ) {
	$amount = max( 1, absint( $amount ) );
	$delay  = max( 60, absint( $delay ) );
	return (int) max( 5, round( $amount * 1000 / $delay ) );
}

/**
 * Output one announcement with its optional link.
 *
 * @param object $row    Announcement row.
 * @param string $style  Extra inline style for the link.
 * @return string
 */
function hsa_render_text( $row, $style = '' ) {
	$text = wp_kses_post( wp_unslash( $row->hsa_text ) );
	$link = trim( (string) $row->hsa_link );

	if ( '' === $link || '#' === $link ) {
		return $text;
	}

	$blank = '_blank' === $row->hsa_target;

	return sprintf(
		'<a href="%1$s"%2$s%3$s>%4$s</a>',
		esc_url( $link ),
		$blank ? ' target="_blank" rel="noopener"' : '',
		$style ? ' style="' . esc_attr( $style ) . '"' : '',
		$text
	);
}

/**
 * Shortcode [horizontal-scrolling group="GROUP1" scrollamount="2" scrolldelay="5" direction="left" style=""].
 *
 * Without a group every scrolling group is shown.
 *
 * @param array|string $atts Attributes.
 * @return string
 */
function hsa_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'group'        => '',
			'scrollamount' => '',
			'scrolldelay'  => '',
			'direction'    => '',
			'style'        => '',
		),
		is_array( $atts ) ? $atts : array(),
		'horizontal-scrolling'
	);

	$group = sanitize_text_field( $atts['group'] );
	if ( HSA_FIXED_GROUP === strtolower( $group ) ) {
		return ''; // Fixed bars are printed in the footer, not by the shortcode.
	}

	$rows = hsa_get_active( '' === $group ? null : $group );

	if ( empty( $rows ) ) {
		$none = hsa_setting( 'hsa_noannouncement' );
		return '' === $none ? '' : '<div class="hsa-empty">' . wp_kses_post( $none ) . '</div>';
	}

	$amount    = '' !== $atts['scrollamount'] ? $atts['scrollamount'] : hsa_setting( 'hsa_scrollamount' );
	$delay     = '' !== $atts['scrolldelay'] ? $atts['scrolldelay'] : hsa_setting( 'hsa_scrolldelay' );
	$direction = hsa_pick( '' !== $atts['direction'] ? $atts['direction'] : hsa_setting( 'hsa_direction' ), array( 'left', 'right' ) );
	$style     = hsa_sanitize_inline_css( '' !== $atts['style'] ? $atts['style'] : hsa_setting( 'hsa_style' ) );

	$items = '';
	foreach ( $rows as $row ) {
		$items .= '<span class="hsa-ticker__item">' . hsa_render_text( $row ) . '</span>';
	}

	hsa_use_front_assets();

	return sprintf(
		'<div class="hsa-ticker hsa-ticker--%1$s" data-speed="%2$d" role="marquee" aria-live="off"%3$s><div class="hsa-ticker__track">%4$s</div></div>',
		esc_attr( $direction ),
		hsa_speed( $amount, $delay ),
		$style ? ' style="' . esc_attr( $style ) . '"' : '',
		$items
	);
}

/**
 * Whether a fixed bar should be shown on the current request.
 *
 * @param array<string,mixed> $o Bar options.
 * @return bool
 */
function hsa_fixed_bar_visible( array $o ) {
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
 * Social icon links configured in the settings.
 *
 * @return array<string,string> Icon class => URL.
 */
function hsa_social_links() {
	return array_filter(
		array(
			'facebook'     => hsa_setting( 'hsa_fb_page_url' ),
			'youtube-play' => hsa_setting( 'hsa_youtube_channel_url' ),
			'twitter'      => hsa_setting( 'hsa_twitter_url' ),
		)
	);
}

/**
 * Build the HTML of one fixed bar.
 *
 * @param object              $row Announcement row.
 * @param array<string,mixed> $o   Bar options.
 * @return string
 */
function hsa_fixed_bar_html( $row, array $o ) {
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

	$link_style = $o['text_color'] ? 'color:' . $o['text_color'] : '';

	$button = '';
	if ( '' !== $o['cta_text'] && '' !== $o['cta_link'] ) {
		$button_style = trim(
			( $o['button_color'] ? 'background-color:' . $o['button_color'] . ';' : '' ) .
			( $o['button_text_color'] ? 'color:' . $o['button_text_color'] . ';' : '' )
		);
		$button = sprintf(
			'<a class="hsa-button" href="%1$s"%2$s>%3$s</a>',
			esc_url( $o['cta_link'] ),
			$button_style ? ' style="' . esc_attr( $button_style ) . '"' : '',
			esc_html( $o['cta_text'] )
		);
	}

	$social = '';
	if ( $o['show_social_icons'] ) {
		$links = hsa_social_links();
		if ( $links ) {
			wp_enqueue_style( 'hsa-icons', HSA_URL . 'assets/css/icons.css', array(), HSA_VERSION );
			$social = '<div class="hsa-social hsa-social--' . esc_attr( $o['social_icons_align'] ) . '">';
			foreach ( $links as $icon => $url ) {
				$social .= sprintf(
					'<a class="hsa-social__link" href="%1$s" target="_blank" rel="noopener"><span class="icon-%2$s" aria-hidden="true"></span><span class="screen-reader-text">%3$s</span></a>',
					esc_url( $url ),
					esc_attr( $icon ),
					esc_html( 'youtube-play' === $icon ? 'YouTube' : ucfirst( $icon ) )
				);
			}
			$social .= '</div>';
		}
	}

	$content = hsa_render_text( $row, $link_style );
	$content = 'before' === $o['cta_position'] ? $button . $content : $content . $button;

	return sprintf(
		'<div class="hsa-fixed-bar hsa-fixed-bar--%1$s %2$s" style="%3$s" role="region" aria-label="%4$s">%5$s<div class="hsa-fixed-bar__content">%6$s</div></div>',
		esc_attr( $o['location'] ),
		esc_attr( $o['css_class'] ),
		esc_attr( $style ),
		esc_attr__( 'Announcement', 'horizontal-scrolling-announcement' ),
		$social,
		$content
	);
}

/**
 * Print the fixed bars that apply to the current page (wp_footer).
 */
function hsa_render_fixed_bars() {
	if ( is_admin() || is_feed() ) {
		return;
	}

	$html = '';
	foreach ( hsa_get_active( HSA_FIXED_GROUP ) as $row ) {
		$options = hsa_decode_fixed_options( (string) $row->hsa_options );
		if ( hsa_fixed_bar_visible( $options ) ) {
			$html .= hsa_fixed_bar_html( $row, $options );
		}
	}

	if ( '' !== $html ) {
		// Styles enqueued during wp_footer are printed by WordPress right after.
		hsa_use_front_assets();
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts.
	}
}
