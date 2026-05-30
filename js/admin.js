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
			document.getElementsByClassName( 'tm-shortcode' ),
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

		document.addEventListener( 'click', function ( event ) {
			var select = event.target.closest( '.tm-select-team-logo' );
			var remove = event.target.closest( '.tm-remove-team-logo' );

			if ( ! select && ! remove ) {
				return;
			}

			var control = event.target.closest( '.tm-team-logo-control' );
			if ( ! control ) {
				return;
			}

			var input = control.querySelector( '.tm-team-logo-id' );
			var preview = control.querySelector( '.tm-team-logo-preview' );

			event.preventDefault();

			if ( remove ) {
				input.value = '';
				preview.innerHTML = '';
				return;
			}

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

	function setupTeamBuilder() {
		Array.prototype.forEach.call(
			document.querySelectorAll( '.tm-team-builder' ),
			function ( builder ) {
				var grid = builder.querySelector( '.tm-team-editor-grid' );
				var template = builder.querySelector( '.tm-team-template' );
				var addButton = builder.querySelector( '.tm-add-team' );
				var competitorsInput = builder.parentNode.querySelector( '.tm-competitors-input' );
				var legacyCompetitorsInput = document.querySelector( '.tm-legacy-competitors-input' );

				function syncCompetitors() {
					var names = [];

					Array.prototype.forEach.call(
						builder.querySelectorAll( '.tm-team-name' ),
						function ( input ) {
							var name = input.value.trim();

							if ( name ) {
								names.push( name );
							}
						}
					);

					if ( competitorsInput ) {
						competitorsInput.value = names.join( '\n' );
					}

					if ( legacyCompetitorsInput ) {
						legacyCompetitorsInput.value = names.join( '\n' );
					}
				}

				builder.addEventListener( 'input', function ( event ) {
					if ( event.target.classList.contains( 'tm-team-name' ) ) {
						syncCompetitors();
					}
				} );

				builder.addEventListener( 'click', function ( event ) {
					var removeButton = event.target.closest( '.tm-remove-team' );

					if ( ! removeButton ) {
						return;
					}

					event.preventDefault();
					removeButton.closest( '.tm-team-card' ).remove();
					syncCompetitors();
				} );

				if ( addButton && template ) {
					addButton.addEventListener( 'click', function ( event ) {
						var index = parseInt( builder.dataset.nextIndex || '0', 10 );
						var html = template.innerHTML.replace( /__INDEX__/g, index );
						var container = document.createElement( 'div' );

						event.preventDefault();
						builder.dataset.nextIndex = index + 1;
						container.innerHTML = html.trim();
						grid.appendChild( container.firstElementChild );
						syncCompetitors();
					} );
				}

				if ( builder.closest( 'form' ) ) {
					builder.closest( 'form' ).addEventListener( 'submit', syncCompetitors );
				}

				syncCompetitors();
			}
		);
	}

	function setupRoundConfig() {
		Array.prototype.forEach.call(
			document.querySelectorAll( '.tm-round-config' ),
			function ( config ) {
				var list = config.querySelector( '.tm-round-config-list' );
				var template = config.querySelector( '.tm-round-template' );
				var addButton = config.querySelector( '.tm-add-round' );

				config.addEventListener( 'click', function ( event ) {
					var removeButton = event.target.closest( '.tm-remove-round' );

					if ( ! removeButton ) {
						return;
					}

					event.preventDefault();
					removeButton.closest( '.tm-round-config-row' ).remove();
				} );

				if ( addButton && template ) {
					addButton.addEventListener( 'click', function ( event ) {
						var index = parseInt( config.dataset.nextIndex || '0', 10 );
						var html = template.innerHTML.replace( /__INDEX__/g, index );
						var container = document.createElement( 'div' );

						event.preventDefault();
						config.dataset.nextIndex = index + 1;
						container.innerHTML = html.trim();
						list.appendChild( container.firstElementChild );
					} );
				}
			}
		);
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		setupShortcodeCopy();
		setupTabs();
		setupTeamBuilder();
		setupRoundConfig();
		setupTeamLogos();
	} );
}() );
