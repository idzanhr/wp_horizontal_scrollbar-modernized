/* global jQuery, hsaAdmin */
/**
 * Horizontal Scrolling Announcement – admin screens.
 */
jQuery( function ( $ ) {
	'use strict';

	// Confirm before deleting.
	$( document ).on( 'click', '.hsa-delete', function ( event ) {
		if ( ! window.confirm( hsaAdmin.confirmDelete ) ) {
			event.preventDefault();
		}
	} );

	var $preview = $( '#hsa-preview' );
	if ( ! $preview.length ) {
		return;
	}

	function val( name ) {
		return $( '#opt_' + name ).val() || '';
	}

	function checked( name ) {
		return $( '#opt_' + name ).is( ':checked' );
	}

	// Build the preview with DOM methods so typed text is not run as code.
	function render() {
		var $content = $preview.find( '.hsa-fixed-bar__content' ).empty();
		var text = $.trim( $( '#hsa_text' ).val() ) || hsaAdmin.previewText;
		var $text = $( '<span>' ).text( text.replace( /<[^>]*>/g, '' ) );

		if ( $( '#hsa_link' ).val() ) {
			$text = $( '<a href="#">' ).css( 'color', val( 'text_color' ) ).append( $text );
		}

		var $button = null;
		if ( val( 'cta_text' ) ) {
			$button = $( '<a href="#" class="hsa-button">' ).text( val( 'cta_text' ) );
			if ( val( 'button_color' ) ) {
				$button.css( 'background-color', val( 'button_color' ) );
			}
			if ( val( 'button_text_color' ) ) {
				$button.css( 'color', val( 'button_text_color' ) );
			}
		}

		if ( $button && val( 'cta_position' ) === 'before' ) {
			$content.append( $button, $text );
		} else {
			$content.append( $text, $button );
		}

		$preview.attr( 'style', $( '#opt_custom_css' ).val() || '' ).css( {
			'text-align': val( 'text_align' ),
			color: val( 'text_color' ),
			'background-color': val( 'bg_color' ),
			'font-size': ( parseInt( val( 'font_size' ), 10 ) || 16 ) + 'px',
			'font-weight': checked( 'bold' ) ? 600 : ''
		} );
	}

	$( '.hsa-color' ).wpColorPicker( {
		change: function ( event, ui ) {
			$( event.target ).val( ui.color.toString() );
			render();
		},
		clear: function () {
			setTimeout( render, 0 );
		}
	} );

	$( '.hsa-form' ).on( 'input change', 'input, select, textarea', render );
	$preview.on( 'click', 'a', function ( event ) {
		event.preventDefault();
	} );
	render();
} );
