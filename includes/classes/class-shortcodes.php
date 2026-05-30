<?php
/**
 * Defines available shortcodes.
 *
 * @link       https://github.com/dersimoezdag/tournament-manager
 * @since      1.0.0
 *
 * @package    TurnamentManager
 */

namespace TurnamentManager;

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Shortcodes' ) ) {
	/**
	 * Defines shortcodes.
	 *
	 * @since      1.0.0
	 *
	 * @package    TurnamentManager
	 * @author     TurnamentManager
	 */
	class Shortcodes {

		/**
		 * Sets up our handler to register our endpoints.
		 *
		 * @since 1.0.0
		 */
		public function __construct() {
			$shortcodes = array(
				'turnamentmanager'            => 'brackets',
				'turnamentmanager-match-list' => 'match_list',
				'turnamentmanager-teams'      => 'teams',
			);

			foreach ( $shortcodes as $shortcode => $function ) {
				add_shortcode( $shortcode, array( $this, $function ) );
			}
		}

		/**
		 * Gets match type labels for display.
		 *
		 * @return string[]
		 */
		private function get_match_type_labels() {
			return array(
				'knockout'     => __( 'Knockout', 'turnamentmanager' ),
				'single_match' => __( 'Single Match', 'turnamentmanager' ),
				'round_robin'  => __( 'Round Robin', 'turnamentmanager' ),
				'swiss'        => __( 'Swiss Round', 'turnamentmanager' ),
				'league_round' => __( 'League / Group Round', 'turnamentmanager' ),
			);
		}

		/**
		 * Gets frontend color CSS from appearance settings.
		 *
		 * @return string
		 */
		private function get_frontend_color_css() {
			$color_options = tm_get_options();

			$round_background       = sanitize_hex_color( $color_options['round_background_color'] );
			$round_header          = sanitize_hex_color( $color_options['round_header_color'] );
			$match_background      = sanitize_hex_color( $color_options['match_background_color'] );
			$match_color           = sanitize_hex_color( $color_options['match_color'] );
			$match_hover_background = sanitize_hex_color( $color_options['match_background_hover_color'] );
			$match_hover_color     = sanitize_hex_color( $color_options['match_hover_color'] );
			$progress_color        = sanitize_hex_color( $color_options['progress_color'] );

			$inline_css  = '.turnamentmanager-round-header {background-color: ' . $round_background . '; color: ' . $round_header . ';}';
			$inline_css .= '.turnamentmanager-competitor {background-color: ' . $match_background . '; color: ' . $match_color . ';}';
			$inline_css .= '.turnamentmanager-competitor-highlight {background-color: ' . $match_hover_background . '; color: ' . $match_hover_color . ';}';
			$inline_css .= '.turnamentmanager-progress {background-color: ' . $progress_color . '; }';
			$inline_css .= '.turnamentmanager-match-cards {--tm-flow-blue: ' . $round_background . '; --tm-flow-accent: ' . $progress_color . '; --tm-flow-card: ' . $match_background . '; --tm-flow-match-color: ' . $match_color . '; --tm-flow-hover-card: ' . $match_hover_background . '; --tm-flow-hover-color: ' . $match_hover_color . ';}';
			$inline_css .= '.turnamentmanager-match-round-title {background-color: ' . $round_background . '; color: ' . $round_header . '; border-bottom-color: ' . $progress_color . ';}';
			$inline_css .= '.turnamentmanager-match-card:not(.is-bye), .turnamentmanager-match-team {background-color: ' . $match_background . '; color: ' . $match_color . ';}';
			$inline_css .= '.turnamentmanager-match-card:not(.is-bye):hover, .turnamentmanager-match-card:not(.is-bye):hover .turnamentmanager-match-team {background-color: ' . $match_hover_background . '; color: ' . $match_hover_color . ';}';

			return $inline_css;
		}

		/**
		 * Enqueues frontend styles with appearance colors.
		 */
		private function enqueue_frontend_style() {
			wp_register_style( 'turnamentmanager-style', plugins_url( '../../css/main.css', __FILE__ ), array(), TURNAMENTMANAGER_VERSION );
			wp_enqueue_style( 'turnamentmanager-style' );
			wp_add_inline_style( 'turnamentmanager-style', $this->get_frontend_color_css() );
		}

		/**
		 * Renders flexible round matches as graphical cards.
		 *
		 * @param int     $tournament_id Tournament id.
		 * @param array[] $matches Match data.
		 * @param array[] $competitors Competitors.
		 *
		 * @return string
		 */
		private function render_round_config_match_cards( $tournament_id, $matches, $competitors ) {
			$rounds = array();

			foreach ( $matches as $match ) {
				$round_number = isset( $match['round_number'] ) ? intval( $match['round_number'] ) : 1;

				if ( ! isset( $rounds[ $round_number ] ) ) {
					$rounds[ $round_number ] = array(
						'label'   => isset( $match['round'] ) ? $match['round'] : sprintf( __( 'Round %d', 'turnamentmanager' ), $round_number ),
						'matches' => array(),
					);
				}

				$rounds[ $round_number ]['matches'][] = $match;
			}

			ksort( $rounds );

			$html = sprintf( '<div id="turnamentmanager-match-cards-%d" class="turnamentmanager-match-cards" data-tournament-id="%d">', intval( $tournament_id ), intval( $tournament_id ) );

			foreach ( $rounds as $round ) {
				$html .= '<section class="turnamentmanager-match-round">';
				$html .= '<h3 class="turnamentmanager-match-round-title">' . esc_html( $round['label'] ) . '</h3>';
				$html .= '<div class="turnamentmanager-match-card-grid">';

				foreach ( $round['matches'] as $match ) {
					$is_bye = ! empty( $match['is_bye'] );
					$html  .= '<article class="turnamentmanager-match-card' . ( $is_bye ? ' is-bye' : '' ) . '">';
					$html  .= '<div class="turnamentmanager-match-card-meta">';
					$html  .= '<span>' . esc_html( $is_bye ? __( 'Bye', 'turnamentmanager' ) : sprintf( '%s %s', __( 'Match', 'turnamentmanager' ), $match['match'] ) ) . '</span>';

					if ( isset( $match['match_type_label'] ) && '' !== $match['match_type_label'] ) {
						$html .= '<span>' . esc_html( $match['match_type_label'] ) . '</span>';
					}

					$html .= '</div>';

					if ( $is_bye ) {
						$html .= '<div class="turnamentmanager-match-bye-text">' . wp_kses_post( isset( $match['competitors'] ) ? $match['competitors'] : '' ) . '</div>';
					} else {
						$sides = array(
							'one' => isset( $match['one_id'] ) ? $match['one_id'] : null,
							'two' => isset( $match['two_id'] ) ? $match['two_id'] : null,
						);

						$html .= '<div class="turnamentmanager-match-card-teams">';

						foreach ( $sides as $side => $competitor_id ) {
							$score     = isset( $match[ 'result_' . $side ] ) ? $match[ 'result_' . $side ] : '';
							$is_winner = isset( $match['winner_id'] ) && null !== $competitor_id && intval( $match['winner_id'] ) === intval( $competitor_id );
							$name      = null !== $competitor_id && isset( $competitors[ $competitor_id ] ) ? $competitors[ $competitor_id ]['name'] : __( 'Opponent not decided', 'turnamentmanager' );

							$html .= '<div class="turnamentmanager-match-team' . ( $is_winner ? ' is-winner' : '' ) . '">';
							$html .= '<span class="turnamentmanager-match-team-name">' . esc_html( $name ) . '</span>';
							$html .= '<span class="turnamentmanager-match-team-score">' . esc_html( '' !== $score ? $score : '-' ) . '</span>';
							$html .= '</div>';
						}

						$html .= '</div>';
					}

					$html .= '</article>';
				}

				$html .= '</div>';
				$html .= '</section>';
			}

			$html .= '</div>';

			return $html;
		}

		/**
		 * Shortcode to create the tournament brackets output.
		 *
		 * @since 1.0.0
		 *
		 * @param array $attributes Shortcode attributes.
		 *
		 * @return string
		 */
		public function brackets( $attributes = array() ) {

			$attributes = array_change_key_case( (array) $attributes, CASE_LOWER );

			if ( ( 'publish' !== get_post_status( $attributes['tournament_id'] ) ) || ( 'tm-tournament' !== get_post_type( $attributes['tournament_id'] ) ) ) {
				return '';
			}

			if ( ! in_array( get_post_meta( $attributes['tournament_id'], 'tm_status', true ), array( 'in_progress', 'finished' ), true ) ) {
				return '<p class="text-center">' . esc_html__( 'The tournament has not started.', 'turnamentmanager' ) . '</p>';
			}

			$match_data = get_post_meta( $attributes['tournament_id'], 'tm_match_data', true );
			if ( is_array( $match_data ) && isset( $match_data['format'] ) && 'round_config' === $match_data['format'] ) {
				return $this->match_list( $attributes );
			}

			$round_language = array(
				0 => esc_html__( 'Round 1', 'turnamentmanager' ),
				1 => esc_html__( 'Round 2', 'turnamentmanager' ),
				2 => esc_html__( 'Round 3', 'turnamentmanager' ),
				3 => esc_html__( 'Round 4', 'turnamentmanager' ),
				4 => esc_html__( 'Round 5', 'turnamentmanager' ),
				5 => esc_html__( 'Quarter-Finals', 'turnamentmanager' ),
				6 => esc_html__( 'Semi-Finals', 'turnamentmanager' ),
				7 => esc_html__( 'Finals', 'turnamentmanager' ),
				8 => esc_html__( 'Winner', 'turnamentmanager' ),
			);

			$round_language = array_values( $round_language );

			$options = array(
				'ajax_url'         => admin_url( 'admin-ajax.php' ),
				'site_url'         => get_rest_url( null, 'wp/v2/tm-tournament' ),
				'can_edit_matches' => false,
				'language'         => array(
					'error'   => esc_html__( 'An error occurred.', 'turnamentmanager' ),
					'rounds'  => $round_language,
					'clear'   => esc_html__( 'Clear', 'turnamentmanager' ),
					'advance' => esc_html__( 'Advance {NAME}', 'turnamentmanager' ),
					'winner'  => esc_html__( 'Winner', 'turnamentmanager' ),
				),
			);

			$this->enqueue_frontend_style();

			wp_register_script( 'turnamentmanager', plugins_url( '../../js/brackets.js', __FILE__ ), array(), TURNAMENTMANAGER_VERSION, true );
			wp_localize_script( 'turnamentmanager', 'turnamentmanager_options', $options );
			wp_enqueue_script( 'turnamentmanager' );

			do_action( 'tm_brackets_enqueued' );

			$html  = sprintf( '<div id="turnamentmanager-%d" class="turnamentmanager" data-tournament-id="%d">', $attributes['tournament_id'], $attributes['tournament_id'] );
			$html .= '<p class="text-center">' . esc_html__( 'Loading brackets...', 'turnamentmanager' ) . '</p>';
			$html .= '</div>';

			return $html;
		}

		/**
		 * Shortcode to create the tournament match list output.
		 *
		 * @since 1.2.0
		 *
		 * @param array $attributes Shortcode attributes.
		 *
		 * @return string
		 */
		public function match_list( $attributes = array() ) {

			$attributes = array_change_key_case( (array) $attributes, CASE_LOWER );

			if ( ! isset( $attributes['tournament_id'] ) ) {
				return '';
			}

			if ( ( 'publish' !== get_post_status( $attributes['tournament_id'] ) ) || ( 'tm-tournament' !== get_post_type( $attributes['tournament_id'] ) ) ) {
				return '';
			}

			if ( ! in_array( get_post_meta( $attributes['tournament_id'], 'tm_status', true ), array( 'in_progress', 'finished' ), true ) ) {
				return '<p class="text-center">' . esc_html__( 'The tournament has not started.', 'turnamentmanager' ) . '</p>';
			}

			$match_data  = get_post_meta( $attributes['tournament_id'], 'tm_match_data', true );
			$competitors = $match_data['competitors'];
			$matches     = $match_data['matches'];

			if ( isset( $match_data['format'] ) && 'round_config' === $match_data['format'] ) {
				$round_counts = array();
				$match_type_labels = $this->get_match_type_labels();

				foreach ( $matches as $match_id => &$match ) {
					$round = isset( $match['round'] ) ? intval( $match['round'] ) : 1;
					if ( ! isset( $round_counts[ $round ] ) ) {
						$round_counts[ $round ] = 0;
					}
					++$round_counts[ $round ];

					$match['round'] = isset( $match['round_label'] ) ? $match['round_label'] : sprintf( __( 'Round %d', 'turnamentmanager' ), $round );
					$match['round_number'] = $round;
					$match['match'] = $round_counts[ $round ];
					$match['match_type_label'] = isset( $match['match_type'], $match_type_labels[ $match['match_type'] ] ) ? $match_type_labels[ $match['match_type'] ] : '';

					if ( isset( $match['one_id'], $match['two_id'], $competitors[ $match['one_id'] ], $competitors[ $match['two_id'] ] ) ) {
						$match['competitors'] = sprintf( __( '%1$s vs %2$s', 'turnamentmanager' ), esc_html( $competitors[ $match['one_id'] ]['name'] ), esc_html( $competitors[ $match['two_id'] ]['name'] ) );
					} else {
						$match['competitors'] = __( 'Match competitors not yet decided', 'turnamentmanager' );
					}
				}
				unset( $match );

				if ( isset( $match_data['byes'] ) && is_array( $match_data['byes'] ) ) {
					foreach ( $match_data['byes'] as $bye_index => $bye ) {
						$round         = isset( $bye['round'] ) ? intval( $bye['round'] ) : 1;
						$competitor_id = isset( $bye['competitor_id'] ) ? intval( $bye['competitor_id'] ) : null;

						if ( null === $competitor_id || ! isset( $competitors[ $competitor_id ] ) ) {
							continue;
						}

						$matches[] = array(
							'id'               => 1000000 + intval( $bye_index ),
							'is_bye'           => true,
							'round'            => isset( $bye['round_label'] ) ? $bye['round_label'] : sprintf( __( 'Round %d', 'turnamentmanager' ), $round ),
							'round_number'     => $round,
							'match'            => __( 'Bye', 'turnamentmanager' ),
							'match_type_label' => isset( $bye['match_type'], $match_type_labels[ $bye['match_type'] ] ) ? $match_type_labels[ $bye['match_type'] ] : '',
							'competitors'      => sprintf( __( '%s has a bye', 'turnamentmanager' ), esc_html( $competitors[ $competitor_id ]['name'] ) ),
							'result'           => '',
						);
					}
				}

				uasort(
					$matches,
					function ( $left, $right ) {
						$left_round  = isset( $left['round_number'] ) ? intval( $left['round_number'] ) : 0;
						$right_round = isset( $right['round_number'] ) ? intval( $right['round_number'] ) : 0;

						if ( $left_round !== $right_round ) {
							return $left_round < $right_round ? -1 : 1;
						}

						if ( $left['id'] < $right['id'] ) {
							return -1;
						} elseif ( $left['id'] > $right['id'] ) {
							return 1;
						}

						return 0;
					}
				);
			} else {
			array_walk(
				$matches,
				function ( &$match ) {
					$match['round']       = 0;
					$match['match']       = 0;
					$match['competitors'] = '';
				}
			);

			$total_rounds          = tm_total_rounds( count( $competitors ) );
			$current_round_matches = pow( 2, $total_rounds - 1 );
			$total_rounds          = $match_data['rounds'];
			$match_count           = 0;
			$match_id              = 0;

			for ( $round = 0; $round < $total_rounds; $round++ ) {

				for ( $spot = 0; $spot < $current_round_matches; $spot++ ) {
					$next_match_id = (int) ( $match_count + $current_round_matches + floor( $spot / 2 ) );

					$matches[ $match_id ]['round'] = $round + 1;
					$matches[ $match_id ]['match'] = $match_id + 1;

					if ( isset( $matches[ $match_id ] ) ) {
						$match_side = ( $spot & 1 ) ? 'two_id' : 'one_id';

						if ( isset( $matches[ $next_match_id ] ) && isset( $matches[ $next_match_id ][ $match_side ] ) ) {
							if ( ( $matches[ $match_id ]['one_id'] === $matches[ $next_match_id ][ $match_side ] ) && isset( $matches[ $match_id ]['two_id'] ) ) {
								/* translators: Both placeholders are competitor names. */
								$matches[ $match_id ]['competitors'] = sprintf( __( '%1$s defeated %2$s', 'turnamentmanager' ), esc_html( $competitors[ $matches[ $match_id ]['one_id'] ]['name'] ), esc_html( $competitors[ $matches[ $match_id ]['two_id'] ]['name'] ) );
							} elseif ( ( $matches[ $match_id ]['two_id'] === $matches[ $next_match_id ][ $match_side ] ) && isset( $matches[ $match_id ]['one_id'] ) ) {
								/* translators: Both placeholders are competitor names. */
								$matches[ $match_id ]['competitors'] = sprintf( __( '%1$s lost to %2$s', 'turnamentmanager' ), esc_html( $competitors[ $matches[ $match_id ]['one_id'] ]['name'] ), esc_html( $competitors[ $matches[ $match_id ]['two_id'] ]['name'] ) );
							} else {
								/* translators: A competitor name. */
								$matches[ $match_id ]['competitors'] = sprintf( __( '%1$s advanced', 'turnamentmanager' ), esc_html( $competitors[ $matches[ $next_match_id ][ $match_side ] ]['name'] ) );
							}
						} elseif ( isset( $matches[ $match_id ]['one_id'] ) && $matches[ $match_id ]['two_id'] ) {
							/* translators: Both placeholders are competitor names. */
							$matches[ $match_id ]['competitors'] = sprintf( __( '%1$s vs %2$s', 'turnamentmanager' ), esc_html( $competitors[ $matches[ $match_id ]['one_id'] ]['name'] ), esc_html( $competitors[ $matches[ $match_id ]['two_id'] ]['name'] ) );
						} elseif ( isset( $matches[ $match_id ]['one_id'] ) ) {
							/* translators: A competitor name. */
							$matches[ $match_id ]['competitors'] = sprintf( __( '%1$s opponent not yet decided', 'turnamentmanager' ), esc_html( $competitors[ $matches[ $match_id ]['one_id'] ]['name'] ) );
						} elseif ( isset( $matches[ $match_id ]['two_id'] ) ) {
							/* translators: A competitor name. */
							$matches[ $match_id ]['competitors'] = sprintf( __( '%1$s opponent not yet decided', 'turnamentmanager' ), esc_html( $competitors[ $matches[ $match_id ]['two_id'] ]['name'] ) );
						} else {
							$matches[ $match_id ]['competitors'] = __( 'Match competitors not yet decided', 'turnamentmanager' );
						}
					} else {
						$matches[ $match_id ]['competitors'] = __( 'Match competitors not yet decided', 'turnamentmanager' );
					}

					++$match_id;
				}

				$match_count          += $current_round_matches;
				$current_round_matches = $current_round_matches / 2;
			}

			$total_matches = pow( 2, $total_rounds ) - 1;
			if ( isset( $matches[ $total_matches ] ) ) {
				unset( $matches[ $total_matches ] );
			}

			uasort(
				$matches,
				function ( $left, $right ) {
					if ( $left['match'] < $right['match'] ) {
						return -1;
					} elseif ( $left['match'] > $right['match'] ) {
						return 1;
					} else {
						return 0;
					}
				}
			);
			}

			$this->enqueue_frontend_style();

			if ( isset( $match_data['format'] ) && 'round_config' === $match_data['format'] ) {
				return $this->render_round_config_match_cards( $attributes['tournament_id'], $matches, $competitors );
			}

			$table_headings = array(
				'round'       => __( 'Round', 'turnamentmanager' ),
				'match'       => __( 'Match', 'turnamentmanager' ),
				'competitors' => __( 'Competitors', 'turnamentmanager' ),
				'result'      => __( 'Result', 'turnamentmanager' ),
			);

			if ( isset( $match_data['format'] ) && 'round_config' === $match_data['format'] ) {
				$table_headings = array_insert(
					$table_headings,
					2,
					array(
						'match_type_label' => __( 'Match Type', 'turnamentmanager' ),
					)
				);
			}

			/**
			 * Filters the collection of match list table headings.
			 *
			 * @since 1.2
			 *
			 * @param array $table_headings An associative array of table headings. The array key indicates the match
			 * field to render in the table body, and the array value is the text displayed in the table heading.
			 * @param array $attributes Array of attributes given in this shortcode.
			 */
			$table_headings = apply_filters( 'turnamentmanager_match_list_table_headings', $table_headings, $attributes );

			if ( is_null( $table_headings ) || 0 === count( $table_headings ) ) {
				return '';
			}

			$html  = sprintf( '<figure class="wp-block-table"><table id="turnamentmanager-match-list-%d" class="turnamentmanager-match-list" data-tournament-id="%d">', $attributes['tournament_id'], $attributes['tournament_id'] );
			$html .= '<tr class="turnamentmanager-match-list-table-header">';

			foreach ( $table_headings as $id => $title ) {
				$html .= '<th class="turnamentmanager-match-list-table-header-' . esc_html( $id ) . '">' . esc_html( $title ) . '</th>';
			}

			$html .= '</tr>';
			$html .= '<tbody class="turnamentmanager-match-list-table-body">';

			foreach ( $matches as $match ) {
				$html .= '<tr class="turnamentmanager-match-list-table-row">';
				foreach ( array_keys( $table_headings ) as $field ) {
					$html .= '<td class="turnamentmanager-match-list-table-row-' . esc_html( $field ) . '">';
					if ( isset( $match[ $field ] ) ) {

						/**
						 * Filters the content of the cell displayed in the match list table.
						 *
						 * @since 1.2
						 *
						 * @param string $content Content to render.
						 */
						$content = apply_filters( 'turnamentmanager_match_list_table_row_' . $field, $match[ $field ] );

						$html .= wp_kses_post( $content );
					}
					$html .= '</td>';
				}
				$html .= '</tr>';
			}

			$html .= '</tbody>';
			$html .= '</table></figure>';

			return $html;
		}

		/**
		 * Shortcode to create a team table with logos and player lists.
		 *
		 * @param array $attributes Shortcode attributes.
		 *
		 * @return string
		 */
		public function teams( $attributes = array() ) {

			$attributes = array_change_key_case( (array) $attributes, CASE_LOWER );

			if ( ! isset( $attributes['tournament_id'] ) ) {
				return '';
			}

			if ( ( 'publish' !== get_post_status( $attributes['tournament_id'] ) ) || ( 'tm-tournament' !== get_post_type( $attributes['tournament_id'] ) ) ) {
				return '';
			}

			$match_data = get_post_meta( $attributes['tournament_id'], 'tm_match_data', true );
			if ( ! is_array( $match_data ) || ! isset( $match_data['competitors'] ) || ! is_array( $match_data['competitors'] ) ) {
				return '';
			}

			$this->enqueue_frontend_style();

			$has_logos = 0 < count(
				array_filter(
					$match_data['competitors'],
					function ( $competitor ) {
						return isset( $competitor['logo_id'] ) && 0 < intval( $competitor['logo_id'] );
					}
				)
			);

			$table_classes = 'turnamentmanager-teams-table' . ( $has_logos ? ' has-logo-column' : '' );
			$html          = sprintf( '<figure class="wp-block-table"><table id="turnamentmanager-teams-%d" class="%s" data-tournament-id="%d">', $attributes['tournament_id'], esc_attr( $table_classes ), $attributes['tournament_id'] );
			$html .= '<thead><tr>';
			if ( $has_logos ) {
				$html .= '<th class="turnamentmanager-teams-logo">' . esc_html__( 'Logo', 'turnamentmanager' ) . '</th>';
			}
			$html .= '<th class="turnamentmanager-teams-team">' . esc_html__( 'Team', 'turnamentmanager' ) . '</th>';
			$html .= '<th class="turnamentmanager-teams-players">' . esc_html__( 'Players', 'turnamentmanager' ) . '</th>';
			$html .= '</tr></thead><tbody>';

			foreach ( $match_data['competitors'] as $competitor ) {
				$team_name = isset( $competitor['name'] ) ? $competitor['name'] : '';
				$players   = isset( $competitor['players'] ) ? trim( $competitor['players'] ) : '';
				$logo_id   = isset( $competitor['logo_id'] ) ? intval( $competitor['logo_id'] ) : 0;

				$html .= '<tr>';
				if ( $has_logos ) {
					$html .= '<td class="turnamentmanager-teams-logo">';
					if ( 0 < $logo_id ) {
						$html .= wp_get_attachment_image( $logo_id, 'thumbnail', false, array( 'class' => 'turnamentmanager-team-logo' ) );
					}
					$html .= '</td>';
				}
				$html .= '<td class="turnamentmanager-teams-team">' . esc_html( $team_name ) . '</td>';
				$html .= '<td class="turnamentmanager-teams-players">';
				if ( '' !== $players ) {
					$html .= '<ul>';
					foreach ( preg_split( '/\r\n|[\r\n]/', $players ) as $player ) {
						$player = trim( $player );
						if ( '' !== $player ) {
							$html .= '<li>' . esc_html( $player ) . '</li>';
						}
					}
					$html .= '</ul>';
				}
				$html .= '</td>';
				$html .= '</tr>';
			}

			$html .= '</tbody></table></figure>';

			return $html;
		}
	}
}

new Shortcodes();
