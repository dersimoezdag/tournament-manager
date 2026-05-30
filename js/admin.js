( function () {
	'use strict';

	function copyText( text ) {
		if ( window.isSecureContext && navigator.clipboard ) {
			navigator.clipboard.writeText( text );
			return;
		}

		var textarea = document.createElement( 'textarea' );
		textarea.value = text;
		document.body.appendChild( textarea );
		textarea.focus();
		textarea.select();

		try {
			document.execCommand( 'copy' );
		} catch ( error ) {
			console.error( 'Unable to copy to clipboard', error );
		}

		document.body.removeChild( textarea );
	}

	function setupShortcodeCopy() {
		Array.prototype.forEach.call(
			document.getElementsByClassName( 'stb-shortcode' ),
			function ( shortcode ) {
				shortcode.addEventListener( 'click', function () {
					copyText( shortcode.innerText );
					shortcode.classList.add( 'show' );
					setTimeout(
						function () {
							shortcode.classList.remove( 'show' );
						},
						1500
					);
				} );
			}
		);
	}

	function setupTabs() {
		var tabs = document.getElementsByClassName( 'nav-tab' );
		var panes = document.getElementsByClassName( 'tab-pane' );

		if ( ! tabs.length || ! panes.length ) {
			return;
		}

		function activateTab( tab ) {
			Array.prototype.forEach.call(
				tabs,
				function ( item ) {
					item.className = 'nav-tab';
				}
			);
			Array.prototype.forEach.call(
				panes,
				function ( pane ) {
					pane.className = 'tab-pane';
				}
			);

			tab.className = 'nav-tab nav-tab-active';
			document.getElementById( tab.dataset.tab ).className = 'tab-pane active';
		}

		Array.prototype.forEach.call(
			tabs,
			function ( tab ) {
				tab.addEventListener( 'click', function ( event ) {
					activateTab( tab );
					history.replaceState( void 0, void 0, '#' + tab.dataset.tab );
					event.preventDefault();
				} );
			}
		);

		if ( location.hash ) {
			var tabId = location.hash.substr( 1 );
			var hashTab = document.querySelector( 'a[href="#' + tabId + '"].nav-tab' );

			if ( hashTab && hashTab.dataset && hashTab.dataset.tab ) {
				activateTab( hashTab );
				return;
			}
		}

		activateTab( tabs[0] );
	}

	function setupTeamLogos() {
		if ( ! window.wp || ! wp.media ) {
			return;
		}

		Array.prototype.forEach.call(
			document.querySelectorAll( '.stb-team-logo-control' ),
			function ( control ) {
				var input = control.querySelector( '.stb-team-logo-id' );
				var preview = control.querySelector( '.stb-team-logo-preview' );
				var select = control.querySelector( '.stb-select-team-logo' );
				var remove = control.querySelector( '.stb-remove-team-logo' );

				if ( select ) {
					select.addEventListener( 'click', function ( event ) {
						event.preventDefault();

						var frame = wp.media(
							{
								title: 'Select team logo',
								button: {
									text: 'Use this logo',
								},
								multiple: false,
								library: {
									type: 'image',
								},
							}
						);

						frame.on( 'select', function () {
							var attachment = frame.state().get( 'selection' ).first().toJSON();
							var thumbnail = attachment.sizes && attachment.sizes.thumbnail ? attachment.sizes.thumbnail.url : attachment.url;

							input.value = attachment.id;
							preview.innerHTML = '<img src="' + thumbnail.replace( /"/g, '&quot;' ) + '" alt="">';
						} );

						frame.open();
					} );
				}

				if ( remove ) {
					remove.addEventListener( 'click', function ( event ) {
						event.preventDefault();
						input.value = '';
						preview.innerHTML = '';
					} );
				}
			}
		);
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		setupShortcodeCopy();
		setupTabs();
		setupTeamLogos();
	} );
}() );
