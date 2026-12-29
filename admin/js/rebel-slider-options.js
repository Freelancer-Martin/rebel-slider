( function ( $ ) {
	'use strict';

	$( function () {
		var data    = window.rebelSliderOptions || {};
		var $wrap   = $( '.rs-options-wrap' );
		var $slides = $( '#rs-slides' );
		if ( ! $wrap.length ) {
			return;
		}

		/* Reopen the same tab and slide after saving. */

		var storeKey = 'rebelSlider' + $( '#post_ID' ).val();
		var state    = {};
		try {
			state = JSON.parse( window.sessionStorage.getItem( storeKey ) ) || {};
		} catch ( e ) {} // eslint-disable-line no-empty

		function remember( key, value ) {
			state[ key ] = value;
			try {
				window.sessionStorage.setItem( storeKey, JSON.stringify( state ) );
			} catch ( e ) {} // eslint-disable-line no-empty
		}

		/* Tabs */

		var panel   = 'slides';
		var playing = false;

		function openPanel( id ) {
			panel = id;
			$( '.rs-options-nav-item' ).each( function () {
				var active = $( this ).data( 'panel' ) === id;
				$( this ).toggleClass( 'active', active ).attr( 'aria-pressed', String( active ) );
			} );
			$( '.rs-options-panel' ).removeClass( 'active' ).filter( '[data-panel="' + id + '"]' ).addClass( 'active' );
			remember( 'panel', id );
		}

		$( '.rs-options-nav-item' ).on( 'click', function () {
			openPanel( $( this ).data( 'panel' ) );
			playing = false;
			loadPreview();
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

		function control( name ) {
			return $wrap.find( '[name="' + name + '"]' );
		}

		function getValue( name ) {
			var $control = control( name );
			return $control.is( ':radio' ) ? $control.filter( ':checked' ).val() : $control.val();
		}

		function setValue( name, value ) {
			var $control = control( name );
			if ( $control.is( ':radio' ) ) {
				$control.prop( 'checked', false ).filter( '[value="' + value + '"]' ).prop( 'checked', true );
			} else {
				$control.val( value );
			}
		}

		function toggleFields() {
			$( '[data-rs-hidden-when]' ).each( function () {
				var hidden = false;
				$.each( $( this ).data( 'rs-hidden-when' ), function ( name, value ) {
					hidden = hidden || getValue( name ) === value;
				} );
				$( this ).toggle( ! hidden );
			} );
			// "More options" without any visible field is only noise.
			$( '.rs-section > .rs-advanced' ).each( function () {
				$( this ).toggle( $( this ).find( '.rs-field' ).filter( function () {
					return 'none' !== this.style.display;
				} ).length > 0 );
			} );
			$( '.rs-note' ).prop( 'hidden', ! (
				'1' === getValue( 'slider_Bullet_Orientation' ) && '0' !== getValue( 'slider_Bullet_Chance_To_Shows' ) &&
				'1' === getValue( 'slider_Thumbnail_Orientation' ) && '0' !== getValue( 'slider_Thumbnail_Chance_To_Shows' )
			) );
		}

		// A switch sets its field to the "off" value and hides it.
		$( '.rs-switch input' ).each( function () {
			var $switch = $( this );
			var name    = $switch.data( 'target' );
			var off     = String( $switch.data( 'off' ) );
			var last    = $switch.prop( 'checked' ) ? getValue( name ) : String( $switch.data( 'on' ) );
			var $body   = $switch.closest( '.rs-field' ).find( '.rs-switch-body' );

			$body.find( 'option[value="' + off + '"]' ).prop( 'hidden', true );
			$body.find( 'input[type="radio"][value="' + off + '"]' ).closest( 'label' ).hide();
			$body.toggle( $switch.prop( 'checked' ) );

			$switch.on( 'change', function () {
				if ( ! this.checked ) {
					last = getValue( name );
				}
				setValue( name, this.checked ? last : off );
				$body.toggle( this.checked );
			} );
		} );

		$wrap.on( 'input', '.rs-range input', function () {
			var unit = $( this ).data( 'unit' );
			$( this ).next( 'output' ).text( ( 's' === unit ? this.value / 1000 : this.value ) + ' ' + unit );
		} );

		$wrap.on( 'change', 'select, input', toggleFields );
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
			$slide.find( '.rs-image-button img' ).add( $slide.data( 'tile' ).find( 'img' ) ).attr( 'src', url || null );
			$slide.find( '.rs-image-button span' ).text( url ? data.changeImage : data.chooseImage );
		}

		function setImage( $slide, image ) {
			$slide.find( '.rs-image-url' ).val( image.url );
			$slide.find( '.rs-image-id' ).val( image.id );
			updateImage( $slide );
		}

		// Mark the card or list entry that matches the slide's transition code.
		function syncEffect( $slide ) {
			var code    = $slide.find( '.rs-effect-code' ).val();
			var $picker = $slide.find( '.rs-effect-picker' ).val( code );
			var found   = false;
			$slide.find( '.rs-effect' ).each( function () {
				var match = this.getAttribute( 'data-code' ) === code;
				found = found || match;
				this.setAttribute( 'aria-pressed', String( match ) );
			} );
			if ( null === $picker.val() ) {
				$picker.val( 'choose' );
			}
			if ( ! found ) {
				$slide.find( '.rs-effect-more' ).prop( 'open', true );
			}
		}

		var $strip   = $( '#rs-strip' );
		var $add     = $( '#rs-add-slides' );
		var $current = $();

		function all() {
			return $slides.children( '.rs-slide' );
		}

		function updateTitles() {
			var $all = all();
			$all.each( function ( i ) {
				var name  = data.slideTitle.replace( '%d', i + 1 );
				var title = 'none' === design( $( this ) ) ? '' : $( this ).find( 'input[name$="[plugin_slide_title]"]' ).val();
				$( this ).find( '.rs-slide-title' ).text( name );
				$( this ).data( 'tile' ).attr( 'aria-label', name + ( title ? ': ' + title : '' ) ).find( 'span' ).text( i + 1 );
				$( this ).find( '.rs-move-prev' ).prop( 'disabled', 0 === i );
				$( this ).find( '.rs-move-next' ).prop( 'disabled', $all.length - 1 === i );
			} );
			$wrap.toggleClass( 'has-slides', $all.length > 0 );
			remember( 'slide', $all.index( $current ) );
		}

		function initSlide( $slide ) {
			$slide.data( 'tile', $( '<div class="rs-tile" role="button" tabindex="0"><img alt="" /><span></span></div>' ).data( 'slide', $slide ) );
			initColors( $slide );
			toggleRows( $slide );
			updateImage( $slide );
			syncEffect( $slide );
		}

		// Show one slide in the editor. Only its transition demo runs.
		function selectSlide( $slide ) {
			$current.prop( 'hidden', true ).find( '.rs-effect-demo' ).removeAttr( 'srcdoc' );
			$strip.children( '.rs-tile' ).removeClass( 'active' ).attr( 'aria-pressed', 'false' );
			$current = $slide.prop( 'hidden', false );
			if ( $slide.length ) {
				$slide.data( 'tile' ).addClass( 'active' ).attr( 'aria-pressed', 'true' );
				playDemo( $slide );
			}
			remember( 'slide', all().index( $slide ) );
			playing = false;
		}

		all().each( function () {
			initSlide( $( this ) );
			$add.before( $( this ).data( 'tile' ) );
		} );
		initColors( $wrap.find( '.rs-options-panel' ).not( '[data-panel="slides"]' ) );
		updateTitles();

		$strip.on( 'click', '.rs-tile', function () {
			selectSlide( $( this ).data( 'slide' ) );
			loadPreview();
		} );

		$strip.on( 'keydown', '.rs-tile', function ( e ) {
			if ( 'Enter' === e.key || ' ' === e.key ) {
				e.preventDefault();
				$( this ).trigger( 'click' );
			}
		} );

		// PHP keeps the order of the form fields, so indexes only have to be unique.
		var nextIndex = all().length;

		function addSlide( $source ) {
			var html   = $( '#rs-slide-template' ).html().replace( /__INDEX__/g, nextIndex++ );
			var $slide = $( $.parseHTML( html.trim() ) );
			if ( $source ) {
				$slide.find( '[name]' ).each( function () {
					var key   = this.name.replace( /^.*(\[\w+\])$/, '$1' );
					var $from = $source.find( '[name$="' + key + '"]' );
					if ( 'radio' === this.type ) {
						this.checked = $from.filter( ':checked' ).val() === this.value;
					} else {
						$( this ).val( $from.val() );
					}
				} );
				$source.after( $slide );
			} else {
				$slides.append( $slide );
			}
			initSlide( $slide );
			if ( $source ) {
				$source.data( 'tile' ).after( $slide.data( 'tile' ) );
			} else {
				$add.before( $slide.data( 'tile' ) );
			}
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
				playDemo( $current );
				schedulePreview();
			} );
			frame.open();
		}

		$add.on( 'click', function () {
			pickImages( true, function ( images ) {
				var $added = images.map( function ( image ) {
					var $slide = addSlide();
					setImage( $slide, image );
					return $slide;
				} );
				if ( $added.length ) {
					selectSlide( $added[ 0 ] );
				}
			} );
		} );

		$slides.on( 'click', '.rs-select-image', function () {
			var $slide = $( this ).closest( '.rs-slide' );
			pickImages( false, function ( images ) {
				setImage( $slide, images[ 0 ] );
			} );
		} );

		$slides.on( 'click', '.rs-remove-slide', function () {
			var $slide = $( this ).closest( '.rs-slide' );
			var $next  = $slide.next( '.rs-slide' );
			if ( ! window.confirm( data.confirmRemove ) ) {
				return;
			}
			$next = $next.length ? $next : $slide.prev( '.rs-slide' );
			$slide.data( 'tile' ).remove();
			$slide.remove();
			$current = $();
			selectSlide( $next );
			updateTitles();
			schedulePreview();
		} );

		$slides.on( 'click', '.rs-duplicate-slide', function () {
			selectSlide( addSlide( $( this ).closest( '.rs-slide' ) ) );
			updateTitles();
			schedulePreview();
		} );

		// The order of the tiles is the order of the slides.
		function applyOrder() {
			// Move the other slides around the open one: moving that would make the page jump.
			var $tile = $current.data( 'tile' );
			$tile.prevAll( '.rs-tile' ).each( function () {
				$slides.prepend( $( this ).data( 'slide' ) );
			} );
			$tile.nextAll( '.rs-tile' ).each( function () {
				$slides.append( $( this ).data( 'slide' ) );
			} );
			updateTitles();
			playDemo( $current );
			schedulePreview();
		}

		$slides.on( 'click', '.rs-move-prev, .rs-move-next', function () {
			var $tile = $( this ).closest( '.rs-slide' ).data( 'tile' );
			if ( $( this ).hasClass( 'rs-move-prev' ) ) {
				$tile.prev().before( $tile );
			} else {
				$tile.next().after( $tile );
			}
			applyOrder();
		} );

		$strip.sortable( {
			items: '> .rs-tile',
			tolerance: 'pointer',
			placeholder: 'rs-tile rs-tile-placeholder',
			distance: 5,
			update: applyOrder
		} );
		// Sortable does not recognize a flex row as side by side.
		$strip.sortable( 'instance' )._isFloating = function () {
			return true;
		};

		$slides.on( 'change', 'input[name$="[slide_text_effect]"]', function () {
			toggleRows( $( this ).closest( '.rs-slide' ) );
			updateTitles();
		} );

		$slides.on( 'input', 'input[name$="[plugin_slide_title]"]', updateTitles );

		// Loop the chosen effect between this slide's image and the next one.
		var demo = null;
		function playDemo( $slide ) {
			var $demo  = $slide.find( '.rs-effect-demo' );
			var $next  = $slide.next( '.rs-slide' );
			var image  = $slide.find( '.rs-image-url' ).val() || data.sampleImage;
			var second = ( $next.length ? $next : $slides.children( '.rs-slide' ).first() ).find( '.rs-image-url' ).val();
			var effect = $slide.find( '.rs-effect-code' ).val();
			if ( ! $slide.length ) {
				return;
			}
			if ( demo ) {
				demo.abort();
			}
			demo = $.post( data.ajaxUrl, {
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
				if ( response && response.success && $slide.is( $current ) ) {
					$demo.attr( 'srcdoc', response.data.html );
				}
			} );
		}

		$slides.on( 'click', '.rs-effect', function () {
			$( this ).closest( '.rs-slide' ).find( '.rs-effect-code' ).val( this.getAttribute( 'data-code' ) ).trigger( 'change' );
		} );

		$slides.on( 'change', '.rs-effect-picker', function () {
			$( this ).closest( '.rs-slide' ).find( '.rs-effect-code' ).val( this.value ).trigger( 'change' );
		} );

		$slides.on( 'change', '.rs-effect-code', function () {
			var $slide = $( this ).closest( '.rs-slide' );
			syncEffect( $slide );
			playDemo( $slide );
		} );

		$slides.on( 'click', '.rs-effect-all', function () {
			var $button = $( this );
			var label   = $button.text();
			var code    = $button.closest( '.rs-slide' ).find( '.rs-effect-code' ).val();
			all().each( function () {
				$( this ).find( '.rs-effect-code' ).val( code );
				syncEffect( $( this ) );
			} );
			$button.text( data.applied ).prop( 'disabled', true );
			setTimeout( function () {
				$button.text( label ).prop( 'disabled', false );
			}, 1500 );
			schedulePreview();
		} );

		$slides.on( 'input', '.rs-image-url', function () {
			var $slide = $( this ).closest( '.rs-slide' );
			$slide.find( '.rs-image-id' ).val( '' );
			updateImage( $slide );
		} );

		/* Live preview */

		var $preview = $( '.rs-preview' );
		var $status  = $( '.rs-preview-status' );
		var $play    = $( '.rs-preview-play' );
		var timer    = null;
		var request  = null;
		var dirty    = false;

		function loadPreview() {
			var editing = 'slides' === panel;
			if ( request ) {
				request.abort();
			}
			clearTimeout( timer );
			$status.text( '…' );
			$play.toggle( editing ).text( playing ? data.showSlide : data.play );

			// WordPress' own "action" field must not override the preview action.
			var payload = $( '#post' ).serializeArray().filter( function ( field ) {
				return 'action' !== field.name;
			} );
			payload.push( { name: 'action', value: data.previewAction } );
			payload.push( { name: 'rs_preview_nonce', value: data.previewNonce } );
			if ( editing && ! playing ) {
				payload.push( { name: 'rs_preview_slide', value: Math.max( 0, all().index( $current ) ) } );
			}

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

		// Called after every change made by the user.
		function schedulePreview() {
			dirty   = true;
			playing = false;
			clearTimeout( timer );
			timer = setTimeout( loadPreview, 500 );
		}

		$play.on( 'click', function () {
			playing = ! playing;
			loadPreview();
		} );

		$( '.rs-preview-size button' ).on( 'click', function () {
			$( this ).attr( 'aria-pressed', 'true' ).siblings().attr( 'aria-pressed', 'false' );
			$( '#rs-preview-frame' ).css( 'width', $( this ).data( 'width' ) ? $( this ).data( 'width' ) + 'px' : '' );
		} );

		$wrap.on( 'change input', 'input, select, textarea', schedulePreview );

		/* Ask before leaving with unsaved changes. */

		$( '#post' ).on( 'submit', function () {
			dirty = false;
		} );
		$( window ).on( 'beforeunload', function ( e ) {
			if ( dirty ) {
				e.preventDefault();
				return '';
			}
		} );

		/* Start */

		var $first = all().eq( Math.max( 0, state.slide || 0 ) );
		selectSlide( $first.length ? $first : all().first() );
		if ( $( '.rs-options-nav-item[data-panel="' + state.panel + '"]' ).length ) {
			openPanel( state.panel );
		}
		loadPreview();
	} );
} )( jQuery );
