( function () {
	'use strict';

	function getTeamIds( card ) {
		return Array.prototype.map.call(
			card.querySelectorAll( '.turnamentmanager-match-team[data-team-id]' ),
			function ( team ) {
				return team.dataset.teamId;
			}
		);
	}

	function getSharedTeamIds( source, target ) {
		var sourceIds = getTeamIds( source );
		var targetIds = getTeamIds( target );
		var shared = sourceIds.filter( function ( id ) {
			return -1 !== targetIds.indexOf( id );
		} );

		return shared.length ? shared : sourceIds;
	}

	function getPoint( board, card, side ) {
		var boardRect = board.getBoundingClientRect();
		var cardRect = card.getBoundingClientRect();

		return {
			x: ( 'right' === side ? cardRect.right : cardRect.left ) - boardRect.left + board.scrollLeft,
			y: cardRect.top + ( cardRect.height / 2 ) - boardRect.top + board.scrollTop,
		};
	}

	function drawConnectors( board ) {
		var existing = board.querySelector( '.turnamentmanager-match-connectors' );
		var rounds = Array.prototype.slice.call( board.querySelectorAll( '.turnamentmanager-match-round' ) );
		var svg = document.createElementNS( 'http://www.w3.org/2000/svg', 'svg' );

		if ( existing ) {
			existing.remove();
		}

		svg.setAttribute( 'class', 'turnamentmanager-match-connectors' );
		svg.setAttribute( 'width', board.scrollWidth );
		svg.setAttribute( 'height', board.scrollHeight );
		svg.setAttribute( 'viewBox', '0 0 ' + board.scrollWidth + ' ' + board.scrollHeight );

		rounds.forEach( function ( round, roundIndex ) {
			var nextRound = rounds[ roundIndex + 1 ];
			var sourceCards;
			var targetCards;

			if ( ! nextRound ) {
				return;
			}

			sourceCards = Array.prototype.slice.call( round.querySelectorAll( '.turnamentmanager-match-card:not(.is-bye)' ) );
			targetCards = Array.prototype.slice.call( nextRound.querySelectorAll( '.turnamentmanager-match-card:not(.is-bye)' ) );

			if ( ! sourceCards.length || ! targetCards.length ) {
				return;
			}

			sourceCards.forEach( function ( sourceCard, sourceIndex ) {
				var targetIndex = 1 < targetCards.length ? Math.min( Math.floor( sourceIndex / 2 ), targetCards.length - 1 ) : 0;
				var targetCard = targetCards[ targetIndex ];
				var start = getPoint( board, sourceCard, 'right' );
				var end = getPoint( board, targetCard, 'left' );
				var middle = start.x + Math.max( 16, ( end.x - start.x ) / 2 );
				var path = document.createElementNS( 'http://www.w3.org/2000/svg', 'path' );
				var teamIds = getSharedTeamIds( sourceCard, targetCard );

				path.setAttribute( 'd', 'M ' + start.x + ' ' + start.y + ' H ' + middle + ' V ' + end.y + ' H ' + end.x );
				path.setAttribute( 'class', 'turnamentmanager-match-connector' );
				path.dataset.teamIds = teamIds.join( ' ' );
				svg.appendChild( path );
			} );
		} );

		board.insertBefore( svg, board.firstChild );
	}

	function drawAllConnectors() {
		Array.prototype.forEach.call(
			document.querySelectorAll( '.turnamentmanager-match-board' ),
			drawConnectors
		);
	}

	function setTeamPath( board, teamId, isActive ) {
		Array.prototype.forEach.call(
			board.querySelectorAll( '[data-team-id="' + teamId + '"]' ),
			function ( team ) {
				var card = team.closest( '.turnamentmanager-match-card' );
				var round = team.closest( '.turnamentmanager-match-round' );

				team.classList.toggle( 'is-path-highlight', isActive );
				if ( card ) {
					card.classList.toggle( 'is-path-highlight', isActive );
				}
				if ( round ) {
					round.classList.toggle( 'is-path-highlight', 0 < round.querySelectorAll( '.turnamentmanager-match-card.is-path-highlight' ).length );
				}
			}
		);

		Array.prototype.forEach.call(
			board.querySelectorAll( '.turnamentmanager-match-connector' ),
			function ( connector ) {
				var ids = ( connector.dataset.teamIds || '' ).split( ' ' );
				connector.classList.toggle( 'is-path-highlight', isActive && -1 !== ids.indexOf( teamId ) );
			}
		);
	}

	function setupTeamPathHighlights() {
		Array.prototype.forEach.call(
			document.querySelectorAll( '.turnamentmanager-match-board' ),
			function ( board ) {
				board.addEventListener( 'mouseover', function ( event ) {
					var team = event.target.closest( '.turnamentmanager-match-team[data-team-id]' );

					if ( ! team || ! board.contains( team ) ) {
						return;
					}

					setTeamPath( board, team.dataset.teamId, true );
				} );

				board.addEventListener( 'mouseout', function ( event ) {
					var team = event.target.closest( '.turnamentmanager-match-team[data-team-id]' );

					if ( ! team || ! board.contains( team ) ) {
						return;
					}

					setTeamPath( board, team.dataset.teamId, false );
				} );
			}
		);
	}

	document.addEventListener( 'DOMContentLoaded', setupTeamPathHighlights );
	document.addEventListener( 'DOMContentLoaded', drawAllConnectors );
	window.addEventListener( 'load', drawAllConnectors );
	window.addEventListener( 'resize', drawAllConnectors );
}() );
