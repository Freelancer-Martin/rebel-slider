( function ( $ ) {
	'use strict';

	$( function () {
		var data    = window.rebelSliderOptions || {};
		var $wrap   = $( '.rs-options-wrap' );
		var $slides = $( '#rs-slides' );
		if ( ! $wrap.length ) {
			return;
		}

		/* Tabs */

		$( '.rs-options-nav-item' ).on( 'click', function () {
			$( '.rs-options-nav-item' ).removeClass( 'active' );
			$( this ).addClass( 'active' );
			$( '.rs-options-panel' ).removeClass( 'active' ).filter( '[data-panel="' + $( this ).data( 'panel' ) + '"]' ).addClass( 'active' );
		} );

		/* Copy buttons */

		$( '.rs-copy' ).on( 'click', function () {
			var $button = $( this );
			var input   = document.getElementById( $button.data( 'target' ) );
			function done() {
				$button.text( data.copied );
				setTimeout( function () {
					$button.text( data.copy );
				}, 1500 );
			}
			if ( navigator.clipboard && window.isSecureContext ) {
				navigator.clipboard.writeText( input.value ).then( done );
			} else {
				input.select();
				document.execCommand( 'copy' );
				done();
			}
		} );

		/* Settings that depend on other settings */

		function toggleFields() {
			$( '[data-rs-hidden-when]' ).each( function () {
				var hidden = false;
				$.each( $( this ).data( 'rs-hidden-when' ), function ( id, value ) {
					hidden = hidden || $( '#' + id ).val() === value;
				} );
				$( this ).toggle( ! hidden );
			} );
			// "More options" without any visible field is only noise.
			$( '.rs-options-panel > .rs-advanced' ).each( function () {
				$( this ).toggle( $( this ).find( '.rs-field' ).filter( function () {
					return 'none' !== this.style.display;
				} ).length > 0 );
			} );
		}
		$wrap.on( 'change', 'select', toggleFields );
		toggleFields();

		/* Slides */

		function initColors( $scope ) {
			$scope.find( '.rs-color-field' ).wpColorPicker( {
				change: function () {
					// Fires before the input's value is updated.
					setTimeout( schedulePreview, 0 );
				},
				clear: function () {
					setTimeout( schedulePreview, 0 );
				}
			} );
		}

		function design( $slide ) {
			return $slide.find( 'input[name$="[slide_text_effect]"]:checked' ).val();
		}

		// Only show the fields used by the selected text design.
		function toggleRows( $slide ) {
			$slide.find( '[data-rs-designs]' ).each( function () {
				$( this ).toggle( String( $( this ).data( 'rs-designs' ) ).split( ' ' ).indexOf( design( $slide ) ) !== -1 );
			} );
		}

		function updateImage( $slide ) {
			var url = $slide.find( '.rs-image-url' ).val();
			$slide.toggleClass( 'has-image', !! url );
			$slide.find( '.rs-slide-thumb, .rs-image-button img' ).attr( 'src', url || null );
			$slide.find( '.rs-image-button span' ).text( url ? data.changeImage : data.chooseImage );
		}

		function setImage( $slide, image ) {
			$slide.find( '.rs-image-url' ).val( image.url );
			$slide.find( '.rs-image-id' ).val( image.id );
			updateImage( $slide );
		}

		function syncEffectPicker( $slide ) {
			var $picker = $slide.find( '.rs-effect-picker' ).val( $slide.find( '.rs-effect-code' ).val() );
			if ( null === $picker.val() ) {
				$picker.val( 'custom' );
			}
		}

		function updateTitles() {
			var $all = $slides.children( '.rs-slide' );
			$all.each( function ( i ) {
				var title = 'none' === design( $( this ) ) ? '' : $( this ).find( 'input[name$="[plugin_slide_title]"]' ).val();
				$( this ).find( '.rs-slide-title' ).text( data.slideTitle.replace( '%d', i + 1 ) + ( title ? ' – ' + title : '' ) );
			} );
			$( '.rs-no-slides' ).toggle( ! $all.length );
		}

		function initSlide( $slide ) {
			initColors( $slide );
			toggleRows( $slide );
			updateImage( $slide );
			syncEffectPicker( $slide );
		}

		$slides.children( '.rs-slide' ).each( function () {
			initSlide( $( this ) );
		} );
		initColors( $wrap.find( '.rs-options-panel' ).not( '[data-panel="slides"]' ) );
		updateTitles();

		// PHP keeps the order of the form fields, so indexes only have to be unique.
		var nextIndex = $slides.children( '.rs-slide' ).length;

		function addSlide( image ) {
			var html   = $( '#rs-slide-template' ).html().replace( /__INDEX__/g, nextIndex++ );
			var $slide = $( $.parseHTML( html.trim() ) );
			$slides.append( $slide );
			initSlide( $slide );
			setImage( $slide, image );
			return $slide;
		}

		function pickImages( multiple, callback ) {
			var frame = wp.media( {
				title: multiple ? data.mediaTitleMany : data.mediaTitle,
				button: { text: multiple ? data.mediaButtonMany : data.mediaButton },
				multiple: multiple ? 'add' : false,
				library: { type: 'image' }
			} );
			frame.on( 'select', function () {
				callback( frame.state().get( 'selection' ).toJSON() );
				updateTitles();
				schedulePreview();
			} );
			frame.open();
		}

		$( '#rs-add-slides' ).on( 'click', function () {
			pickImages( true, function ( images ) {
				var $added = $( images.map( function ( image ) {
					return addSlide( image )[ 0 ];
				} ) );
				// A single new slide is most likely edited next.
				if ( 1 === $added.length ) {
					$added.prop( 'open', true );
				}
			} );
		} );

		$slides.on( 'click', '.rs-select-image', function () {
			var $slide = $( this ).closest( '.rs-slide' );
			pickImages( false, function ( images ) {
				setImage( $slide, images[ 0 ] );
			} );
		} );

		$slides.on( 'click', '.rs-remove-slide', function ( e ) {
			e.preventDefault();
			if ( window.confirm( data.confirmRemove ) ) {
				$( this ).closest( '.rs-slide' ).remove();
				updateTitles();
				schedulePreview();
			}
		} );

		$slides.sortable( {
			items: '> .rs-slide',
			handle: 'summary',
			cancel: 'button',
			axis: 'y',
			tolerance: 'pointer',
			placeholder: 'rs-slide-placeholder',
			forcePlaceholderSize: true,
			update: function () {
				updateTitles();
				schedulePreview();
			}
		} );

		$slides.on( 'change', 'input[name$="[slide_text_effect]"]', function () {
			toggleRows( $( this ).closest( '.rs-slide' ) );
			updateTitles();
		} );

		$slides.on( 'input', 'input[name$="[plugin_slide_title]"]', updateTitles );

		// Loop the chosen effect between this slide's image and the next one.
		function playDemo( $slide ) {
			var $demo  = $slide.find( '.rs-effect-demo' );
			var $next  = $slide.next( '.rs-slide' );
			var image  = $slide.find( '.rs-image-url' ).val() || data.sampleImage;
			var second = ( $next.length ? $next : $slides.children( '.rs-slide' ).first() ).find( '.rs-image-url' ).val();
			var effect = $slide.find( '.rs-effect-code' ).val();
			if ( ! $slide.prop( 'open' ) ) {
				return;
			}
			$.post( data.ajaxUrl, {
				action: data.previewAction,
				rs_preview_nonce: data.previewNonce,
				post_ID: $( '#post_ID' ).val(),
				slider_slide_autoplay: 1,
				slider_slide_idles: 900,
				slider_Pause_On_Hover: 0,
				slider_Fill_Mode: 2,
				plugin_demo: [
					{ plugin_slide_image: image, plugin_effects: effect },
					{ plugin_slide_image: second && second !== image ? second : data.sampleImage2, plugin_effects: effect }
				]
			} ).done( function ( response ) {
				if ( response && response.success ) {
					$demo.attr( 'srcdoc', response.data.html );
				}
			} );
		}

		$slides.on( 'change', '.rs-effect-picker', function () {
			var $slide = $( this ).closest( '.rs-slide' );
			$slide.find( '.rs-effect-code' ).val( this.value );
			playDemo( $slide );
		} );

		$slides.on( 'change', '.rs-effect-code', function () {
			playDemo( $( this ).closest( '.rs-slide' ) );
		} );

		// "toggle" does not bubble, so listen while it is captured. Closed demos stop.
		if ( $slides.length ) {
			$slides[ 0 ].addEventListener( 'toggle', function ( e ) {
				if ( ! $( e.target ).hasClass( 'rs-slide' ) ) {
					return;
				}
				if ( e.target.open ) {
					playDemo( $( e.target ) );
				} else {
					$( e.target ).find( '.rs-effect-demo' ).removeAttr( 'srcdoc' );
				}
			}, true );
		}

		$slides.on( 'click', '.rs-effect-all', function () {
			var code = $( this ).closest( '.rs-slide' ).find( '.rs-effect-code' ).val();
			$slides.children( '.rs-slide' ).each( function () {
				$( this ).find( '.rs-effect-code' ).val( code );
				syncEffectPicker( $( this ) );
			} );
			$( this ).text( data.applied );
			schedulePreview();
		} );

		$slides.on( 'input', '.rs-effect-code', function () {
			syncEffectPicker( $( this ).closest( '.rs-slide' ) );
		} );

		$slides.on( 'input', '.rs-image-url', function () {
			var $slide = $( this ).closest( '.rs-slide' );
			$slide.find( '.rs-image-id' ).val( '' );
			updateImage( $slide );
		} );

		/* Live preview */

		var $preview = $( '.rs-preview' );
		var $status  = $( '.rs-preview-status' );
		var timer    = null;
		var request  = null;

		function loadPreview() {
			if ( request ) {
				request.abort();
			}
			$status.text( '…' );

			// WordPress' own "action" field must not override the preview action.
			var payload = $( '#post' ).serializeArray().filter( function ( field ) {
				return 'action' !== field.name;
			} );
			payload.push( { name: 'action', value: data.previewAction } );
			payload.push( { name: 'rs_preview_nonce', value: data.previewNonce } );

			request = $.post( data.ajaxUrl, $.param( payload ) )
				.done( function ( response ) {
					if ( ! response || ! response.success ) {
						$status.text( data.previewFailed );
						return;
					}
					$status.text( '' );
					$preview.toggleClass( 'is-empty', ! response.data.html );
					$( '#rs-preview-frame' ).attr( 'srcdoc', response.data.html );
				} )
				.fail( function ( xhr, textStatus ) {
					if ( 'abort' !== textStatus ) {
						$status.text( data.previewFailed );
					}
				} );
		}

		function schedulePreview() {
			clearTimeout( timer );
			timer = setTimeout( loadPreview, 500 );
		}

		$wrap.on( 'change input', 'input, select, textarea', schedulePreview );
	} );
} )( jQuery );
