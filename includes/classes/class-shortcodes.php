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

			$inline_css  = '.turnamentmanager-match-cards {--tm-flow-blue: ' . $round_background . '; --tm-flow-accent: ' . $progress_color . '; --tm-flow-card: ' . $match_background . '; --tm-flow-match-color: ' . $match_color . '; --tm-flow-hover-card: ' . $match_hover_background . '; --tm-flow-hover-color: ' . $match_hover_color . ';}';
			$inline_css .= '.turnamentmanager-match-round-title {background-color: ' . $round_background . '; color: ' . $round_header . ';}';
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
			wp_register_script( 'turnamentmanager-frontend', plugins_url( '../../js/frontend.js', __FILE__ ), array(), TURNAMENTMANAGER_VERSION, true );
			wp_enqueue_script( 'turnamentmanager-frontend' );
		}

		/**
		 * Checks whether a displayed match has a saved result.
		 *
		 * @param array $match Match data.
		 *
		 * @return bool
		 */
		private function is_match_complete( $match ) {
			if ( isset( $match['winner_id'] ) && null !== $match['winner_id'] ) {
				return true;
			}

			$scores = Match_Builder::get_match_scores( $match );
			return is_numeric( $scores['one'] ) && is_numeric( $scores['two'] );
		}

		/**
		 * Checks whether any table match has numeric scores.
		 *
		 * @param array $view Built match view.
		 *
		 * @return bool
		 */
		private function has_scored_table_matches( $view ) {
			foreach ( isset( $view['rounds'] ) && is_array( $view['rounds'] ) ? $view['rounds'] : array() as $round ) {
				if ( ! isset( $round['type'] ) || ! in_array( $round['type'], array( 'round_robin', 'swiss', 'league_round' ), true ) ) {
					continue;
				}

				foreach ( isset( $round['matches'] ) && is_array( $round['matches'] ) ? $round['matches'] : array() as $match ) {
					$scores = Match_Builder::get_match_scores( $match );
					if ( is_numeric( $scores['one'] ) && is_numeric( $scores['two'] ) ) {
						return true;
					}
				}
			}

			return false;
		}

		/**
		 * Gets frontend progress as a percentage based on completed rounds.
		 *
		 * @param array $view Built match view.
		 *
		 * @return int
		 */
		private function get_progress_percent( $view ) {
			$rounds = isset( $view['rounds'] ) && is_array( $view['rounds'] ) ? $view['rounds'] : array();
			$total  = count( $rounds );

			if ( 0 === $total ) {
				return 0;
			}

			$completed = 0;
			foreach ( $rounds as $round ) {
				$type = isset( $round['type'] ) ? $round['type'] : '';

				if ( 'table_cut' === $type ) {
					$selection = isset( $round['selection'] ) && is_array( $round['selection'] ) ? $round['selection'] : array();
					$resolved  = 0 < count( $selection );
					foreach ( $selection as $slot ) {
						if ( ! isset( $slot['id'] ) || null === $slot['id'] ) {
							$resolved = false;
							break;
						}
					}
					if ( $resolved ) {
						++$completed;
					}
					continue;
				}

				$matches = isset( $round['matches'] ) && is_array( $round['matches'] ) ? $round['matches'] : array();
				if ( 0 === count( $matches ) ) {
					continue;
				}

				$round_complete = true;
				foreach ( $matches as $match ) {
					if ( ! $this->is_match_complete( $match ) ) {
						$round_complete = false;
						break;
					}
				}

				if ( $round_complete ) {
					++$completed;
				}
			}

			return intval( round( ( $completed / $total ) * 100 ) );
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
		private function render_round_config_match_cards( $tournament_id, $view, $sections = array() ) {
			$sections = wp_parse_args(
				$sections,
				array(
					'progress'  => true,
					'standings' => true,
					'matches'   => true,
					'id_suffix' => '',
				)
			);
			$rounds         = isset( $view['rounds'] ) ? $view['rounds'] : array();
			$progress_steps = isset( $view['progress_steps'] ) ? $view['progress_steps'] : array();
			$progress_steps = 1 < count( $progress_steps ) ? array_slice( $progress_steps, 1 ) : $progress_steps;
			$progress_percent = $this->get_progress_percent( $view );
			$competitors    = isset( $view['competitors'] ) ? $view['competitors'] : array();
			$standings      = isset( $view['standings'] ) && is_array( $view['standings'] ) ? $view['standings'] : array();
			$scoring_mode   = isset( $view['scoring_mode'] ) && 'wins' === $view['scoring_mode'] ? 'wins' : 'points';
			$show_difference = $this->has_scored_table_matches( $view );
			$byes_by_round  = array();
			$has_standings  = false;

			foreach ( isset( $view['byes'] ) ? $view['byes'] : array() as $bye ) {
				$round = isset( $bye['round'] ) ? intval( $bye['round'] ) : 1;
				if ( ! isset( $byes_by_round[ $round ] ) ) {
					$byes_by_round[ $round ] = array();
				}
				$byes_by_round[ $round ][] = $bye;
			}

			foreach ( $rounds as $round ) {
				if ( isset( $round['type'] ) && in_array( $round['type'], array( 'round_robin', 'swiss', 'league_round' ), true ) ) {
					$has_standings = true;
					break;
				}
			}

			$html  = sprintf( '<div id="turnamentmanager-match-cards-%d%s" class="turnamentmanager-match-cards" data-tournament-id="%d">', intval( $tournament_id ), esc_attr( $sections['id_suffix'] ), intval( $tournament_id ) );

			if ( $sections['progress'] ) {
				$html .= '<div class="turnamentmanager-match-progress">';
				$html .= '<strong>' . esc_html__( 'Tournament progress', 'turnamentmanager' ) . '</strong>';
				$html .= '<div class="turnamentmanager-match-progress-bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="' . esc_attr( $progress_percent ) . '">';
				$html .= '<span style="width:' . esc_attr( $progress_percent ) . '%"></span>';
				$html .= '</div>';
				$html .= '<div class="turnamentmanager-match-progress-track">';

				foreach ( $progress_steps as $step ) {
					$html .= '<span><em>' . esc_html( $step['label'] ) . '</em><b>' . esc_html( sprintf( '%d %s', $step['count'], __( 'Teams', 'turnamentmanager' ) ) ) . '</b></span>';
				}

				$html .= '</div></div>';
			}

			if ( $sections['standings'] && $has_standings && 0 < count( $standings ) ) {
				$html .= '<div class="turnamentmanager-standings">';
				$html .= '<div class="turnamentmanager-standings-head">';
				$html .= '<strong>' . esc_html__( 'Table', 'turnamentmanager' ) . '</strong>';
				$html .= '<span>' . esc_html( 'wins' === $scoring_mode ? __( 'Scoring: wins', 'turnamentmanager' ) : __( 'Scoring: points', 'turnamentmanager' ) ) . '</span>';
				$html .= '</div>';
				$html .= '<figure class="wp-block-table"><table class="turnamentmanager-standings-table">';
				$html .= '<thead><tr>';
				$html .= '<th>' . esc_html__( 'Rank', 'turnamentmanager' ) . '</th>';
				$html .= '<th>' . esc_html__( 'Team', 'turnamentmanager' ) . '</th>';
				$html .= '<th>' . esc_html__( 'Played', 'turnamentmanager' ) . '</th>';
				$html .= '<th>' . esc_html__( 'Wins', 'turnamentmanager' ) . '</th>';
				$html .= '<th>' . esc_html__( 'Draws', 'turnamentmanager' ) . '</th>';
				$html .= '<th>' . esc_html__( 'Losses', 'turnamentmanager' ) . '</th>';
				if ( $show_difference ) {
					$html .= '<th>' . esc_html__( 'Difference', 'turnamentmanager' ) . '</th>';
				}
				$html .= '<th>' . esc_html__( 'Points', 'turnamentmanager' ) . '</th>';
				$html .= '</tr></thead><tbody>';

				foreach ( $standings as $index => $row ) {
					$html .= '<tr>';
					$html .= '<td>' . esc_html( $index + 1 ) . '</td>';
					$html .= '<td>' . esc_html( isset( $row['name'] ) ? $row['name'] : '' ) . '</td>';
					$html .= '<td>' . esc_html( isset( $row['played'] ) ? $row['played'] : 0 ) . '</td>';
					$html .= '<td>' . esc_html( isset( $row['wins'] ) ? $row['wins'] : 0 ) . '</td>';
					$html .= '<td>' . esc_html( isset( $row['draws'] ) ? $row['draws'] : 0 ) . '</td>';
					$html .= '<td>' . esc_html( isset( $row['losses'] ) ? $row['losses'] : 0 ) . '</td>';
					if ( $show_difference ) {
						$html .= '<td>' . esc_html( isset( $row['diff'] ) ? $row['diff'] : 0 ) . '</td>';
					}
					$html .= '<td>' . esc_html( isset( $row['points'] ) ? $row['points'] : 0 ) . '</td>';
					$html .= '</tr>';
				}

				$html .= '</tbody></table></figure>';
				$html .= '</div>';
			}

			if ( $sections['matches'] ) {
				$html .= '<div class="turnamentmanager-match-board">';

				foreach ( $rounds as $round_number => $round ) {
					$round_classes = array( 'turnamentmanager-match-round' );
					if ( $round_number < count( $rounds ) ) {
						$round_classes[] = 'has-next-round';
					}
					if ( 1 < count( $round['matches'] ) ) {
						$round_classes[] = 'has-multiple-cards';
					}
					if ( isset( $round['type'] ) && 'table_cut' === $round['type'] ) {
						$round_classes[] = 'is-selection-round';
					}

					$html .= '<section class="' . esc_attr( implode( ' ', $round_classes ) ) . '">';
					$html .= '<h3 class="turnamentmanager-match-round-title">' . esc_html( $round['label'] ) . '</h3>';
					$html .= '<div class="turnamentmanager-match-card-grid">';

					foreach ( $round['matches'] as $match ) {
						$html  .= '<article class="turnamentmanager-match-card">';
						$html  .= '<div class="turnamentmanager-match-card-meta">';
						$html  .= '<span>' . esc_html( sprintf( '%s %s', __( 'Match', 'turnamentmanager' ), $match['match'] ) ) . '</span>';

						if ( isset( $match['match_type_label'] ) && '' !== $match['match_type_label'] ) {
							$html .= '<span>' . esc_html( $match['match_type_label'] ) . '</span>';
						}

						$html .= '</div>';
						$sides = array(
							'one' => isset( $match['one_id'] ) ? $match['one_id'] : null,
							'two' => isset( $match['two_id'] ) ? $match['two_id'] : null,
						);

						$html .= '<div class="turnamentmanager-match-card-teams">';

						foreach ( $sides as $side => $competitor_id ) {
							$score     = isset( $match[ 'result_' . $side ] ) ? $match[ 'result_' . $side ] : '';
							$is_winner = isset( $match['winner_id'] ) && null !== $competitor_id && intval( $match['winner_id'] ) === intval( $competitor_id );
							$name      = null !== $competitor_id && isset( $competitors[ $competitor_id ] ) ? $competitors[ $competitor_id ]['name'] : ( isset( $match[ $side . '_label' ] ) ? $match[ $side . '_label' ] : __( 'Opponent not decided', 'turnamentmanager' ) );

							$team_attrs = null !== $competitor_id ? ' data-team-id="' . esc_attr( intval( $competitor_id ) ) . '"' : '';

							$html .= '<div class="turnamentmanager-match-team' . ( $is_winner ? ' is-winner' : '' ) . '"' . $team_attrs . '>';
							$html .= '<span class="turnamentmanager-match-team-name">' . esc_html( $name ) . '</span>';
							$html .= '<span class="turnamentmanager-match-team-score">' . esc_html( '' !== $score ? $score : '-' ) . '</span>';
							$html .= '</div>';
						}

						$html .= '</div>';
						$html .= '</article>';
					}

					if ( isset( $round['type'] ) && 'table_cut' === $round['type'] ) {
						$selection = isset( $round['selection'] ) && is_array( $round['selection'] ) ? $round['selection'] : array();
						$cut_count = isset( $round['cut_count'] ) ? intval( $round['cut_count'] ) : count( $selection );

						$html .= '<article class="turnamentmanager-match-card is-selection">';
						$html .= '<div class="turnamentmanager-match-card-meta"><span>' . esc_html( sprintf( __( 'Top %d qualify', 'turnamentmanager' ), $cut_count ) ) . '</span></div>';
						$html .= '<div class="turnamentmanager-match-card-teams">';

						foreach ( $selection as $slot ) {
							$name = isset( $slot['label'] ) ? $slot['label'] : __( 'Opponent not decided', 'turnamentmanager' );
							if ( isset( $slot['id'], $competitors[ $slot['id'] ] ) ) {
								$name = $competitors[ $slot['id'] ]['name'];
							}

							$team_attrs = isset( $slot['id'] ) && null !== $slot['id'] ? ' data-team-id="' . esc_attr( intval( $slot['id'] ) ) . '"' : '';

							$html .= '<div class="turnamentmanager-match-team"' . $team_attrs . '>';
							$html .= '<span class="turnamentmanager-match-team-name">' . esc_html( $name ) . '</span>';
							$html .= '</div>';
						}

						$html .= '</div>';
						$html .= '</article>';
					}

					$current_round_number = intval( $round_number );
					if ( isset( $byes_by_round[ $current_round_number ] ) ) {
						foreach ( $byes_by_round[ $current_round_number ] as $bye ) {
							$html .= '<article class="turnamentmanager-match-card is-bye">';
							$html .= '<div class="turnamentmanager-match-card-meta"><span>' . esc_html__( 'Bye', 'turnamentmanager' ) . '</span></div>';
							$html .= '<div class="turnamentmanager-match-bye-text">' . esc_html( isset( $bye['competitors'] ) ? $bye['competitors'] : '' ) . '</div>';
							$html .= '</article>';
						}
					}

					$html .= '</div>';
					$html .= '</section>';
				}

				$html .= '</div>';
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

			if ( ! isset( $attributes['tournament_id'] ) ) {
				return '';
			}

			if ( ( 'publish' !== get_post_status( $attributes['tournament_id'] ) ) || ( 'tm-tournament' !== get_post_type( $attributes['tournament_id'] ) ) ) {
				return '';
			}

			if ( ! in_array( get_post_meta( $attributes['tournament_id'], 'tm_status', true ), array( 'in_progress', 'finished' ), true ) ) {
				return '<p class="text-center">' . esc_html__( 'The tournament has not started.', 'turnamentmanager' ) . '</p>';
			}

			$match_data = get_post_meta( $attributes['tournament_id'], 'tm_match_data', true );
			if ( ! is_array( $match_data ) || ! isset( $match_data['competitors'], $match_data['matches'] ) || ! is_array( $match_data['matches'] ) ) {
				return '';
			}

			$this->enqueue_frontend_style();

			return $this->render_round_config_match_cards(
				$attributes['tournament_id'],
				Match_Builder::build( $match_data ),
				array(
					'matches'   => false,
					'id_suffix' => '-overview',
				)
			);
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
			if ( ! is_array( $match_data ) || ! isset( $match_data['competitors'], $match_data['matches'] ) || ! is_array( $match_data['matches'] ) ) {
				return '';
			}

			$this->enqueue_frontend_style();

			return $this->render_round_config_match_cards(
				$attributes['tournament_id'],
				Match_Builder::build( $match_data ),
				array(
					'progress'  => false,
					'standings' => false,
					'id_suffix' => '-matches',
				)
			);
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
