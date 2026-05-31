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
				var competitorsSyncInput = document.querySelector( '.tm-competitors-sync-input' );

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

					if ( competitorsSyncInput ) {
						competitorsSyncInput.value = names.join( '\n' );
					}

					document.dispatchEvent( new CustomEvent( 'tmTeamsChanged' ) );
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
				var preview = config.querySelector( '.tm-round-preview' );
				var preset = config.querySelector( '.tm-round-preset' );
				var presetSelect = config.querySelector( '.tm-round-preset-select' );
				var presetNote = config.querySelector( '.tm-round-preset-note' );
				var presetButton = config.querySelector( '.tm-apply-round-preset' );

				function formatText( templateText, value ) {
					return String( templateText || '' ).replace( '%d', value );
				}

				function getTeams() {
					var teams = [];
					var competitorsInput;

					Array.prototype.forEach.call(
						document.querySelectorAll( '.tm-team-name' ),
						function ( input ) {
							var name = input.value.trim();

							if ( name ) {
								teams.push( name );
							}
						}
					);

					if ( teams.length ) {
						return teams;
					}

					competitorsInput = document.querySelector( '.tm-competitors-input, .tm-competitors-sync-input' );
					if ( competitorsInput ) {
						teams = competitorsInput.value.split( /\r?\n/ ).map( function ( name ) {
							return name.trim();
						} ).filter( Boolean );
					}

					return teams;
				}

				function getRounds() {
					return Array.prototype.map.call(
						config.querySelectorAll( '.tm-round-config-row' ),
						function ( row, index ) {
							var labelInput = row.querySelector( 'input[name^="round_labels"]' );
							var typeSelect = row.querySelector( 'select[name^="round_types"]' );
							var cutSelect = row.querySelector( 'select[name^="round_cut_counts"]' );

							return {
								label: labelInput && labelInput.value.trim() ? labelInput.value.trim() : ( labelInput && labelInput.placeholder ? labelInput.placeholder : 'Round ' + ( index + 1 ) ),
								type: typeSelect ? typeSelect.value : 'single_match',
								cutCount: cutSelect ? parseInt( cutSelect.value || '2', 10 ) : 2,
								typeLabel: typeSelect && typeSelect.selectedOptions.length ? typeSelect.selectedOptions[0].textContent : '',
							};
						}
					);
				}

				function getRecommendedPreset( teamCount ) {
					if ( 3 === teamCount ) {
						return 'complete_league';
					}

					if ( 5 === teamCount || 7 === teamCount ) {
						return 'swiss_final';
					}

					return 'complete_league';
				}

				function getPresetRounds( selectedPreset, teamCount ) {
					var presetName = 'auto' === selectedPreset ? getRecommendedPreset( teamCount ) : selectedPreset;
					var rounds = [];
					var matchdayLabel = preset ? preset.dataset.matchdayLabel : 'Matchday %d';
					var roundRobinLabel = preset ? preset.dataset.roundRobinLabel : 'Round Robin';
					var swissLabel = preset ? preset.dataset.swissLabel : 'Swiss Round %d';
					var tableCutLabel = preset ? preset.dataset.tableCutLabel : 'Table Selection';
					var finalLabel = preset ? preset.dataset.finalLabel : 'Final';
					var roundCount;
					var index;

					if ( 'complete_league' === presetName ) {
						if ( 3 === teamCount ) {
							rounds.push( { label: roundRobinLabel, type: 'round_robin' } );
						} else {
							roundCount = Math.max( 1, teamCount % 2 ? teamCount : teamCount - 1 );
							for ( index = 1; index <= roundCount; index++ ) {
								rounds.push( { label: formatText( matchdayLabel, index ), type: 'league_round' } );
							}
						}
					} else if ( 'swiss_final' === presetName ) {
						if ( 3 === teamCount ) {
							rounds.push( { label: roundRobinLabel, type: 'round_robin' } );
						} else {
							roundCount = 7 <= teamCount ? 4 : 3;
							for ( index = 1; index <= roundCount; index++ ) {
								rounds.push( { label: formatText( swissLabel, index ), type: 'swiss' } );
							}
						}
						rounds.push( { label: tableCutLabel, type: 'table_cut', cutCount: 2 } );
						rounds.push( { label: finalLabel, type: 'single_match' } );
					} else if ( 'short_league_final' === presetName ) {
						if ( 3 === teamCount ) {
							rounds.push( { label: roundRobinLabel, type: 'round_robin' } );
						} else {
							roundCount = Math.max( 2, Math.min( teamCount, 7 <= teamCount ? 4 : 3 ) );
							for ( index = 1; index <= roundCount; index++ ) {
								rounds.push( { label: formatText( matchdayLabel, index ), type: 'league_round' } );
							}
						}
						rounds.push( { label: tableCutLabel, type: 'table_cut', cutCount: 2 } );
						rounds.push( { label: finalLabel, type: 'single_match' } );
					}

					return rounds;
				}

				function updatePresetNote() {
					var teams = getTeams();
					var selectedPreset;
					var note;

					if ( ! preset || ! presetSelect || ! presetNote ) {
						return;
					}

					selectedPreset = presetSelect.value;
					if ( 'auto' === selectedPreset ) {
						if ( 3 === teams.length ) {
							note = preset.dataset.auto3;
						} else if ( 5 === teams.length ) {
							note = preset.dataset.auto5;
						} else if ( 7 === teams.length ) {
							note = preset.dataset.auto7;
						} else {
							note = preset.dataset.autoOther;
						}
					} else if ( 'complete_league' === selectedPreset ) {
						note = preset.dataset.completeLeagueTitle + ' ' + preset.dataset.leagueHint;
					} else if ( 'swiss_final' === selectedPreset ) {
						note = preset.dataset.swissFinalTitle + ' ' + preset.dataset.swissHint;
					} else {
						note = preset.dataset.shortLeagueFinalTitle + ' ' + preset.dataset.shortHint;
					}

					presetNote.textContent = note || '';
				}

				function setRounds( rounds ) {
					list.innerHTML = '';
					rounds.forEach( function ( round, index ) {
						var html = template.innerHTML.replace( /__INDEX__/g, index );
						var container = document.createElement( 'div' );
						var row;
						var labelInput;
						var typeSelect;
						var cutSelect;

						container.innerHTML = html.trim();
						row = container.firstElementChild;
						labelInput = row.querySelector( 'input[name^="round_labels"]' );
						typeSelect = row.querySelector( 'select[name^="round_types"]' );
						cutSelect = row.querySelector( 'select[name^="round_cut_counts"]' );

						if ( labelInput ) {
							labelInput.value = round.label;
						}

						if ( typeSelect ) {
							typeSelect.value = round.type;
						}

						if ( cutSelect ) {
							cutSelect.value = String( round.cutCount || 2 );
						}

						list.appendChild( row );
					} );
					config.dataset.nextIndex = rounds.length;
					updateCutControls();
					renderPreview();
				}

				function updateCutControls() {
					Array.prototype.forEach.call(
						config.querySelectorAll( '.tm-round-config-row' ),
						function ( row ) {
							var typeSelect = row.querySelector( '.tm-round-type-select' );
							row.classList.toggle( 'is-table-cut', typeSelect && 'table_cut' === typeSelect.value );
						}
					);
				}

				function rotatingPairings( teams, roundIndex ) {
					var participants = teams.slice();
					var pairings = { matches: [], bye: null };
					var slotCount;
					var rotationCount;
					var offset;
					var fixed;
					var rotating;
					var positions;
					var i;
					var spot;
					var one;
					var two;

					if ( participants.length % 2 ) {
						participants.push( null );
					}

					slotCount = participants.length;
					if ( slotCount < 2 ) {
						return pairings;
					}

					rotationCount = slotCount - 1;
					offset = rotationCount > 0 ? roundIndex % rotationCount : 0;
					fixed = participants[0];
					rotating = participants.slice( 1 );

					for ( i = 0; i < offset; i++ ) {
						rotating.unshift( rotating.pop() );
					}

					positions = [ fixed ].concat( rotating );

					for ( spot = 0; spot < slotCount / 2; spot++ ) {
						one = positions[ spot ];
						two = positions[ slotCount - 1 - spot ];

						if ( null === one || null === two ) {
							pairings.bye = null === one ? two : one;
						} else {
							pairings.matches.push( [ one, two ] );
						}
					}

					return pairings;
				}

				function sequentialPairings( teams ) {
					var pairings = { matches: [], bye: null };
					var index;

					for ( index = 0; index < Math.floor( teams.length / 2 ); index++ ) {
						pairings.matches.push( [ teams[ index * 2 ], teams[ ( index * 2 ) + 1 ] ] );
					}

					if ( teams.length % 2 ) {
						pairings.bye = teams[ teams.length - 1 ];
					}

					return pairings;
				}

				function roundRobinPairings( teams ) {
					var pairings = { matches: [], bye: null };
					var one;
					var two;

					for ( one = 0; one < teams.length; one++ ) {
						for ( two = one + 1; two < teams.length; two++ ) {
							pairings.matches.push( [ teams[ one ], teams[ two ] ] );
						}
					}

					return pairings;
				}

				function escapeHtml( value ) {
					return String( value ).replace( /[&<>"']/g, function ( character ) {
						return {
							'&': '&amp;',
							'<': '&lt;',
							'>': '&gt;',
							'"': '&quot;',
							"'": '&#039;',
						}[ character ];
					} );
				}

				function renderPreview() {
					var teams;
					var rounds;
					var activeTeams;
					var title;
					var teamsAfterLabel;
					var matchLabel;
					var byeLabel;
					var winnerLabel;
					var rankLabel;
					var progressLabel;
					var startLabel;
					var teamsLabel;
					var warningLabel;
					var tooFewTeamsTemplate;
					var tableCutWithoutTable;
					var tableCutTooMany;
					var qualifiesLabel;
					var progressSteps;
					var renderedRounds;
					var warnings;
					var rotatingRoundIndex;
					var hasTableRounds;
					var html;

					if ( ! preview ) {
						return;
					}

					teams = getTeams();
					rounds = getRounds();
					activeTeams = teams.slice();
					title = preview.dataset.previewTitle || 'Preview';
					teamsAfterLabel = preview.dataset.teamsAfter || 'Teams after this round';
					matchLabel = preview.dataset.matchLabel || 'Match';
					byeLabel = preview.dataset.byeLabel || 'Bye';
					winnerLabel = preview.dataset.winnerLabel || 'Winner';
					rankLabel = preview.dataset.rankLabel || 'Rank';
					progressLabel = preview.dataset.progressLabel || 'Tournament progress';
					startLabel = preview.dataset.startLabel || 'Start';
					teamsLabel = preview.dataset.teamsLabel || 'Teams';
					warningLabel = preview.dataset.warningLabel || 'Warning';
					tooFewTeamsTemplate = preview.dataset.tooFewTeams || 'The next round needs at least %1$s teams, but only %2$s would be available.';
					tableCutWithoutTable = preview.dataset.tableCutWithoutTable || 'Table selection needs at least one table round before it.';
					tableCutTooMany = preview.dataset.tableCutTooMany || 'Table selection can qualify at most %1$s teams, but %2$s are selected.';
					qualifiesLabel = preview.dataset.qualifiesLabel || 'Top %d qualify';
					progressSteps = [ { label: startLabel, count: teams.length } ];
					renderedRounds = [];
					warnings = [];
					rotatingRoundIndex = 0;
					hasTableRounds = false;

					if ( ! teams.length ) {
						preview.innerHTML = '<div class="tm-round-preview-empty">' + escapeHtml( preview.dataset.noTeams || '' ) + '</div>';
						return;
					}

					rounds.forEach( function ( round, roundIndex ) {
						var pairings;
						var remainingCount;
						var advances;
						var canConnect;
						var nextMinimum;
						var isRankFinal;

						if ( 'round_robin' === round.type ) {
							pairings = roundRobinPairings( activeTeams );
							remainingCount = activeTeams.length;
							advances = false;
							hasTableRounds = true;
						} else if ( 'swiss' === round.type || 'league_round' === round.type ) {
							pairings = rotatingPairings( activeTeams, rotatingRoundIndex );
							rotatingRoundIndex++;
							remainingCount = activeTeams.length;
							advances = false;
							hasTableRounds = true;
						} else if ( 'table_cut' === round.type ) {
							pairings = { matches: [], bye: null };
							if ( ! hasTableRounds ) {
								warnings.push( tableCutWithoutTable );
							}
							if ( round.cutCount > activeTeams.length ) {
								warnings.push(
									tableCutTooMany
										.replace( '%1$s', activeTeams.length )
										.replace( '%2$s', round.cutCount )
								);
							}
							activeTeams = activeTeams.slice( 0, Math.min( round.cutCount, activeTeams.length ) ).map( function ( team, index ) {
								return rankLabel + ' ' + ( index + 1 );
							} );
							pairings.selection = activeTeams.slice();
							remainingCount = activeTeams.length;
							advances = false;
						} else if ( 'single_match' === round.type ) {
							isRankFinal = activeTeams.length > 0 && 0 === activeTeams[0].indexOf( rankLabel + ' ' );
							pairings = sequentialPairings( activeTeams.slice( 0, 2 ) );
							pairings.bye = null;
							if ( ! isRankFinal && activeTeams.length > 2 ) {
								pairings.extraByes = activeTeams.slice( 2 );
							}
							remainingCount = isRankFinal ? 1 : Math.max( 1, activeTeams.length - pairings.matches.length );
							advances = true;
							activeTeams = pairings.matches.map( function ( pairing, matchIndex ) {
								return winnerLabel + ' ' + ( matchIndex + 1 );
							} ).concat( pairings.extraByes || [] );
						} else {
							pairings = sequentialPairings( activeTeams );
							remainingCount = Math.max( 1, Math.ceil( activeTeams.length / 2 ) );
							advances = true;
							activeTeams = pairings.matches.map( function ( pairing, matchIndex ) {
								return winnerLabel + ' ' + ( matchIndex + 1 );
							} );

							if ( pairings.bye ) {
								activeTeams.push( pairings.bye );
							}
						}

						canConnect = advances && roundIndex < rounds.length - 1 && pairings.matches.length > 0;
						progressSteps.push( { label: round.label, count: remainingCount } );

						if ( rounds[ roundIndex + 1 ] ) {
							nextMinimum = 'knockout' === rounds[ roundIndex + 1 ].type ? 4 : 2;

							if ( remainingCount < nextMinimum ) {
								warnings.push(
									tooFewTeamsTemplate
										.replace( '%1$s', nextMinimum )
										.replace( '%2$s', remainingCount )
								);
							}
						}

						renderedRounds.push( {
							round: round,
							pairings: pairings,
							remainingCount: remainingCount,
							selectionLabel: formatText( qualifiesLabel, round.cutCount || 2 ),
							canConnect: canConnect,
						} );
					} );

					html = '<h3>' + escapeHtml( title ) + '</h3>';
					html += '<div class="tm-round-preview-progress"><strong>' + escapeHtml( progressLabel ) + '</strong><div class="tm-round-preview-progress-track">';

					progressSteps.forEach( function ( step ) {
						html += '<span><em>' + escapeHtml( step.label ) + '</em><b>' + step.count + ' ' + escapeHtml( teamsLabel ) + '</b></span>';
					} );

					html += '</div></div>';

					if ( warnings.length ) {
						html += '<div class="tm-round-preview-warnings">';
						html += '<strong>' + escapeHtml( warningLabel ) + '</strong>';
						html += '<ul>';
						warnings.forEach( function ( warning ) {
							html += '<li>' + escapeHtml( warning ) + '</li>';
						} );
						html += '</ul></div>';
					}

					html += '<div class="tm-round-preview-board">';

					renderedRounds.forEach( function ( rendered, renderedIndex ) {
						var columnClass = '';

						if ( renderedIndex > 0 && renderedRounds[ renderedIndex - 1 ].canConnect && renderedRounds[ renderedIndex - 1 ].pairings.matches.length > 1 ) {
							columnClass = ' has-incoming-offset';
						}

						html += '<section class="tm-round-preview-column' + columnClass + '">';
						html += '<div class="tm-round-preview-head"><strong>' + escapeHtml( rendered.round.label ) + '</strong><span>' + escapeHtml( rendered.round.typeLabel ) + '</span></div>';
						html += '<div class="tm-round-preview-count">' + escapeHtml( teamsAfterLabel ) + ': <strong>' + rendered.remainingCount + '</strong></div>';
						html += '<div class="tm-round-preview-matches">';

						rendered.pairings.matches.forEach( function ( pairing, matchIndex ) {
							var connectorClass = '';

							if ( rendered.canConnect ) {
								connectorClass = ' has-connector ' + ( matchIndex % 2 ? 'connect-bottom' : 'connect-top' );
							}

							html += '<article class="tm-round-preview-match' + connectorClass + '"><em>' + escapeHtml( matchLabel ) + ' ' + ( matchIndex + 1 ) + '</em><span>' + escapeHtml( pairing[0] ) + '</span><span>' + escapeHtml( pairing[1] ) + '</span></article>';
						} );

						if ( rendered.pairings.selection ) {
							html += '<article class="tm-round-preview-match is-selection"><em>' + escapeHtml( rendered.selectionLabel ) + '</em>';
							rendered.pairings.selection.forEach( function ( team ) {
								html += '<span>' + escapeHtml( team ) + '</span>';
							} );
							html += '</article>';
						}

						if ( rendered.pairings.bye ) {
							html += '<article class="tm-round-preview-match is-bye"><em>' + escapeHtml( byeLabel ) + '</em><span>' + escapeHtml( rendered.pairings.bye ) + '</span></article>';
						}

						if ( rendered.pairings.extraByes ) {
							rendered.pairings.extraByes.forEach( function ( byeTeam ) {
								html += '<article class="tm-round-preview-match is-bye"><em>' + escapeHtml( byeLabel ) + '</em><span>' + escapeHtml( byeTeam ) + '</span></article>';
							} );
						}

						html += '</div></section>';
					} );

					html += '</div>';
					preview.innerHTML = html;
				}

				config.addEventListener( 'click', function ( event ) {
					var removeButton = event.target.closest( '.tm-remove-round' );

					if ( ! removeButton ) {
						return;
					}

					event.preventDefault();
					removeButton.closest( '.tm-round-config-row' ).remove();
					renderPreview();
				} );

				config.addEventListener( 'input', renderPreview );
				config.addEventListener( 'change', function () {
					updateCutControls();
					updatePresetNote();
					renderPreview();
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
						updateCutControls();
						renderPreview();
					} );
				}

				document.addEventListener( 'input', function ( event ) {
					if ( event.target.classList.contains( 'tm-team-name' ) || event.target.classList.contains( 'tm-competitors-input' ) || event.target.classList.contains( 'tm-competitors-sync-input' ) ) {
						updatePresetNote();
						renderPreview();
					}
				} );
				document.addEventListener( 'tmTeamsChanged', function () {
					updatePresetNote();
					renderPreview();
				} );

				if ( presetButton ) {
					presetButton.addEventListener( 'click', function ( event ) {
						event.preventDefault();
						setRounds( getPresetRounds( presetSelect ? presetSelect.value : 'auto', getTeams().length ) );
						updatePresetNote();
					} );
				}

				updatePresetNote();
				updateCutControls();
				renderPreview();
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
