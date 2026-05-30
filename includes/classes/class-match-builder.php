<?php
/**
 * Shared match calculation for configured tournament rounds.
 *
 * @package TurnamentManager
 */

namespace TurnamentManager;

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( __NAMESPACE__ . '\Match_Builder' ) ) {
	/**
	 * Builds round matches for admin and frontend from the same rules.
	 */
	class Match_Builder {

		/**
		 * Gets match type labels for display.
		 *
		 * @return string[]
		 */
		public static function get_match_type_labels() {
			return array(
				'knockout'     => __( 'Knockout', 'turnamentmanager' ),
				'single_match' => __( 'Single Match', 'turnamentmanager' ),
				'round_robin'  => __( 'Round Robin', 'turnamentmanager' ),
				'swiss'        => __( 'Swiss Round', 'turnamentmanager' ),
				'league_round' => __( 'League / Group Round', 'turnamentmanager' ),
				'table_cut'    => __( 'Table Selection', 'turnamentmanager' ),
			);
		}

		/**
		 * Builds all display data for a tournament.
		 *
		 * @param array $match_data Stored tournament match data.
		 *
		 * @return array
		 */
		public static function build( $match_data ) {
			$competitors = isset( $match_data['competitors'] ) && is_array( $match_data['competitors'] ) ? $match_data['competitors'] : array();
			$round_config = isset( $match_data['round_config'] ) && is_array( $match_data['round_config'] ) ? $match_data['round_config'] : array();
			$scoring_mode = isset( $match_data['scoring_mode'] ) && 'wins' === $match_data['scoring_mode'] ? 'wins' : 'points';
			$stored_matches = self::index_matches( isset( $match_data['matches'] ) && is_array( $match_data['matches'] ) ? $match_data['matches'] : array() );
			$match_type_labels = self::get_match_type_labels();
			$active_slots = array();
			$matches = array();
			$byes = array();
			$rounds = array();
			$standings = self::init_standings( $competitors );
			$standing_match_total = 0;
			$standing_match_played = 0;
			$positions = array();
			$progress_steps = array(
				array(
					'label' => __( 'Start', 'turnamentmanager' ),
					'count' => count( $competitors ),
				),
			);
			$match_id = 0;
			$rotating_round_index = 0;

			foreach ( $competitors as $competitor_id => $competitor ) {
				$active_slots[] = array(
					'type' => 'competitor',
					'id'   => intval( isset( $competitor['id'] ) ? $competitor['id'] : $competitor_id ),
				);
			}

			foreach ( $round_config as $round_index => $round ) {
				$round_number = $round_index + 1;
				$type = isset( $round['type'] ) ? $round['type'] : 'single_match';
				$round_label = isset( $round['label'] ) && '' !== trim( $round['label'] ) ? $round['label'] : sprintf( __( 'Round %d', 'turnamentmanager' ), $round_number );
				$cut_count = isset( $round['cut_count'] ) ? max( 1, intval( $round['cut_count'] ) ) : 2;
				$pairings = self::get_pairings( $active_slots, $type, $rotating_round_index );
				$round_matches = array();
				$round_match_number = 0;

				if ( in_array( $type, array( 'swiss', 'league_round' ), true ) ) {
					++$rotating_round_index;
				}

				foreach ( $pairings['matches'] as $pairing ) {
					++$round_match_number;
					$stored = isset( $stored_matches[ $match_id ] ) ? $stored_matches[ $match_id ] : array();
					$one = self::resolve_slot( $pairing[0], $stored_matches, $competitors );
					$two = self::resolve_slot( $pairing[1], $stored_matches, $competitors );
					$match = array_merge(
						$stored,
						array(
							'id'               => $match_id,
							'one_id'           => $one['id'],
							'two_id'           => $two['id'],
							'one_label'        => $one['label'],
							'two_label'        => $two['label'],
							'one_source'       => $pairing[0],
							'two_source'       => $pairing[1],
							'status'           => 'scheduled',
							'round'            => $round_number,
							'round_label'      => $round_label,
							'round_number'     => $round_number,
							'match'            => $round_match_number,
							'match_type'       => $type,
							'match_type_label' => isset( $match_type_labels[ $type ] ) ? $match_type_labels[ $type ] : '',
							'competitors'      => sprintf( __( '%1$s vs %2$s', 'turnamentmanager' ), $one['label'], $two['label'] ),
						)
					);

					if ( isset( $stored['winner_id'] ) && ! in_array( intval( $stored['winner_id'] ), array( $match['one_id'], $match['two_id'] ), true ) ) {
						unset( $match['winner_id'] );
					}

					$matches[ $match_id ] = $match;
					$round_matches[] = $match;
					$positions[ $match_id ] = array(
						'round'       => $round_number,
						'match'       => $round_match_number,
						'round_label' => $round_label,
					);
					++$match_id;
				}

				foreach ( $pairings['byes'] as $bye_slot ) {
					$bye = self::resolve_slot( $bye_slot, $stored_matches, $competitors );
					$byes[] = array(
						'round'         => $round_number,
						'round_label'   => $round_label,
						'round_number'  => $round_number,
						'match_type'    => $type,
						'competitor_id' => $bye['id'],
						'label'         => $bye['label'],
						'competitors'   => sprintf( __( '%s has a bye', 'turnamentmanager' ), $bye['label'] ),
					);
				}

				$rounds[ $round_number ] = array(
					'label'     => $round_label,
					'type'      => $type,
					'matches'   => $round_matches,
					'cut_count' => $cut_count,
				);

				if ( in_array( $type, array( 'round_robin', 'swiss', 'league_round' ), true ) ) {
					foreach ( $round_matches as $match ) {
						++$standing_match_total;
						if ( self::apply_match_to_standings( $standings, $match, $scoring_mode ) ) {
							++$standing_match_played;
						}
					}
				} elseif ( 'table_cut' === $type ) {
					$active_slots = array_slice(
						self::standings_to_rank_slots( $standings, $standing_match_total > 0 && $standing_match_total === $standing_match_played, $scoring_mode ),
						0,
						$cut_count
					);
					$rounds[ $round_number ]['selection'] = $active_slots;
				} elseif ( in_array( $type, array( 'knockout', 'single_match' ), true ) ) {
					$active_slots = array();
					foreach ( $round_matches as $match ) {
						if ( isset( $match['winner_id'] ) && null !== $match['winner_id'] ) {
							$active_slots[] = array(
								'type' => 'competitor',
								'id'   => intval( $match['winner_id'] ),
							);
						} else {
							$active_slots[] = array(
								'type'     => 'winner',
								'match_id' => intval( $match['id'] ),
								'label'    => sprintf( __( 'Winner %d', 'turnamentmanager' ), $match['match'] ),
							);
						}
					}
					$active_slots = array_merge( $active_slots, $pairings['byes'] );
				}

				$progress_steps[] = array(
					'label' => $round_label,
					'count' => count( $active_slots ),
				);
			}

			return array(
				'competitors'    => $competitors,
				'matches'        => $matches,
				'byes'           => $byes,
				'rounds'         => $rounds,
				'standings'      => self::sort_standings( $standings, $scoring_mode ),
				'scoring_mode'   => $scoring_mode,
				'positions'      => $positions,
				'progress_steps' => $progress_steps,
			);
		}

		/**
		 * Gets both score fields from a match.
		 *
		 * @param array $match Match data.
		 *
		 * @return string[]
		 */
		public static function get_match_scores( $match ) {
			$scores = array(
				'one' => isset( $match['result_one'] ) ? strval( $match['result_one'] ) : '',
				'two' => isset( $match['result_two'] ) ? strval( $match['result_two'] ) : '',
			);

			if ( ( '' === $scores['one'] && '' === $scores['two'] ) && isset( $match['result'] ) ) {
				$parts = preg_split( '/\s*[-:]\s*/', strval( $match['result'] ), 2 );
				if ( is_array( $parts ) && 2 === count( $parts ) ) {
					$scores['one'] = $parts[0];
					$scores['two'] = $parts[1];
				}
			}

			return $scores;
		}

		/**
		 * Indexes matches by their id.
		 *
		 * @param array[] $matches Match data.
		 *
		 * @return array[]
		 */
		private static function index_matches( $matches ) {
			$indexed = array();

			foreach ( $matches as $match_id => $match ) {
				$id = isset( $match['id'] ) ? intval( $match['id'] ) : intval( $match_id );
				$indexed[ $id ] = $match;
			}

			return $indexed;
		}

		/**
		 * Gets pairings for one round.
		 *
		 * @param array[] $slots Active participant slots.
		 * @param string  $type Round type.
		 * @param int     $rotating_round_index Rotation index for league-like rounds.
		 *
		 * @return array
		 */
		private static function get_pairings( $slots, $type, $rotating_round_index ) {
			if ( 'round_robin' === $type ) {
				return self::round_robin_pairings( $slots );
			}

			if ( in_array( $type, array( 'swiss', 'league_round' ), true ) ) {
				return self::rotating_pairings( $slots, $rotating_round_index );
			}

			if ( 'table_cut' === $type ) {
				return array(
					'matches' => array(),
					'byes'    => array(),
				);
			}

			if ( 'single_match' === $type ) {
				$is_rank_final = isset( $slots[0]['type'] ) && 'rank' === $slots[0]['type'];
				return array(
					'matches' => 2 <= count( $slots ) ? array( array( $slots[0], $slots[1] ) ) : array(),
					'byes'    => $is_rank_final ? array() : array_slice( $slots, 2 ),
				);
			}

			return self::sequential_pairings( $slots );
		}

		/**
		 * Initializes the standings table.
		 *
		 * @param array[] $competitors Competitors.
		 *
		 * @return array[]
		 */
		private static function init_standings( $competitors ) {
			$standings = array();

			foreach ( $competitors as $competitor_id => $competitor ) {
				$id = intval( isset( $competitor['id'] ) ? $competitor['id'] : $competitor_id );
				$standings[ $id ] = array(
					'id'      => $id,
					'name'    => isset( $competitor['name'] ) ? $competitor['name'] : '',
					'played'  => 0,
					'wins'    => 0,
					'draws'   => 0,
					'losses'  => 0,
					'for'     => 0,
					'against' => 0,
					'diff'    => 0,
					'points'  => 0,
				);
			}

			return $standings;
		}

		/**
		 * Applies one result to the standings.
		 *
		 * @param array[] $standings Standings by competitor id.
		 * @param array   $match Match data.
		 * @param string  $scoring_mode Scoring mode.
		 *
		 * @return bool Whether the match had a usable result.
		 */
		private static function apply_match_to_standings( &$standings, $match, $scoring_mode ) {
			$one_id = isset( $match['one_id'] ) ? $match['one_id'] : null;
			$two_id = isset( $match['two_id'] ) ? $match['two_id'] : null;

			if ( null === $one_id || null === $two_id || ! isset( $standings[ $one_id ], $standings[ $two_id ] ) ) {
				return false;
			}

			$scores = self::get_match_scores( $match );
			$one_score = is_numeric( $scores['one'] ) ? floatval( $scores['one'] ) : null;
			$two_score = is_numeric( $scores['two'] ) ? floatval( $scores['two'] ) : null;
			$has_complete_scores = null !== $one_score && null !== $two_score;
			$winner_id = isset( $match['winner_id'] ) ? intval( $match['winner_id'] ) : null;

			if ( ! $has_complete_scores && null === $winner_id ) {
				return false;
			}

			++$standings[ $one_id ]['played'];
			++$standings[ $two_id ]['played'];

			if ( $has_complete_scores ) {
				$standings[ $one_id ]['for'] += $one_score;
				$standings[ $one_id ]['against'] += $two_score;
				$standings[ $two_id ]['for'] += $two_score;
				$standings[ $two_id ]['against'] += $one_score;
			}

			if ( null === $winner_id && $has_complete_scores ) {
				if ( $one_score > $two_score ) {
					$winner_id = $one_id;
				} elseif ( $two_score > $one_score ) {
					$winner_id = $two_id;
				}
			}

			if ( $one_id === $winner_id ) {
				++$standings[ $one_id ]['wins'];
				++$standings[ $two_id ]['losses'];
				$standings[ $one_id ]['points'] += 'wins' === $scoring_mode ? 1 : 3;
			} elseif ( $two_id === $winner_id ) {
				++$standings[ $two_id ]['wins'];
				++$standings[ $one_id ]['losses'];
				$standings[ $two_id ]['points'] += 'wins' === $scoring_mode ? 1 : 3;
			} else {
				++$standings[ $one_id ]['draws'];
				++$standings[ $two_id ]['draws'];
				if ( 'points' === $scoring_mode ) {
					++$standings[ $one_id ]['points'];
					++$standings[ $two_id ]['points'];
				}
			}

			$standings[ $one_id ]['diff'] = $standings[ $one_id ]['for'] - $standings[ $one_id ]['against'];
			$standings[ $two_id ]['diff'] = $standings[ $two_id ]['for'] - $standings[ $two_id ]['against'];

			return true;
		}

		/**
		 * Sorts standings by selected scoring mode and tie breakers.
		 *
		 * @param array[] $standings Standings by competitor id.
		 * @param string  $scoring_mode Scoring mode.
		 *
		 * @return array[]
		 */
		private static function sort_standings( $standings, $scoring_mode ) {
			$rows = array_values( $standings );

			usort(
				$rows,
				function ( $left, $right ) use ( $scoring_mode ) {
					$primary = 'wins' === $scoring_mode ? 'wins' : 'points';
					$fields = array_values( array_unique( array( $primary, 'points', 'wins', 'diff', 'for' ) ) );
					foreach ( $fields as $field ) {
						if ( $left[ $field ] !== $right[ $field ] ) {
							return $left[ $field ] > $right[ $field ] ? -1 : 1;
						}
					}

					return strnatcasecmp( $left['name'], $right['name'] );
				}
			);

			return $rows;
		}

		/**
		 * Converts standings to rank slots.
		 *
		 * @param array[] $standings Standings by competitor id.
		 * @param bool    $is_complete Whether all standings matches have results.
		 * @param string  $scoring_mode Scoring mode.
		 *
		 * @return array[]
		 */
		private static function standings_to_rank_slots( $standings, $is_complete, $scoring_mode ) {
			$slots = array();
			$rank = 1;

			foreach ( self::sort_standings( $standings, $scoring_mode ) as $row ) {
				$slots[] = array(
					'type'        => 'rank',
					'rank'        => $rank,
					'id'          => $is_complete ? intval( $row['id'] ) : null,
					'label'       => sprintf( __( 'Rank %d', 'turnamentmanager' ), $rank ),
					'is_complete' => $is_complete,
				);
				++$rank;
			}

			return $slots;
		}

		/**
		 * Gets sequential pairings.
		 *
		 * @param array[] $slots Active slots.
		 *
		 * @return array
		 */
		private static function sequential_pairings( $slots ) {
			$pairings = array(
				'matches' => array(),
				'byes'    => array(),
			);

			for ( $index = 0; $index < floor( count( $slots ) / 2 ); $index++ ) {
				$pairings['matches'][] = array( $slots[ $index * 2 ], $slots[ ( $index * 2 ) + 1 ] );
			}

			if ( 1 === count( $slots ) % 2 ) {
				$pairings['byes'][] = $slots[ count( $slots ) - 1 ];
			}

			return $pairings;
		}

		/**
		 * Gets all-against-all pairings.
		 *
		 * @param array[] $slots Active slots.
		 *
		 * @return array
		 */
		private static function round_robin_pairings( $slots ) {
			$pairings = array(
				'matches' => array(),
				'byes'    => array(),
			);

			for ( $one = 0; $one < count( $slots ); $one++ ) {
				for ( $two = $one + 1; $two < count( $slots ); $two++ ) {
					$pairings['matches'][] = array( $slots[ $one ], $slots[ $two ] );
				}
			}

			return $pairings;
		}

		/**
		 * Gets rotating pairings for one matchday.
		 *
		 * @param array[] $slots Active slots.
		 * @param int     $round_index Rotation index.
		 *
		 * @return array
		 */
		private static function rotating_pairings( $slots, $round_index ) {
			$participants = array_values( $slots );
			$pairings = array(
				'matches' => array(),
				'byes'    => array(),
			);

			if ( 1 === count( $participants ) % 2 ) {
				$participants[] = null;
			}

			$slot_count = count( $participants );
			if ( 2 > $slot_count ) {
				return $pairings;
			}

			$rotation_count = $slot_count - 1;
			$offset = 0 < $rotation_count ? $round_index % $rotation_count : 0;
			$rotating = array_slice( $participants, 1 );

			for ( $i = 0; $i < $offset; $i++ ) {
				array_unshift( $rotating, array_pop( $rotating ) );
			}

			$positions = array_merge( array( $participants[0] ), $rotating );

			for ( $spot = 0; $spot < $slot_count / 2; $spot++ ) {
				$one = $positions[ $spot ];
				$two = $positions[ $slot_count - 1 - $spot ];

				if ( null === $one || null === $two ) {
					$pairings['byes'][] = null === $one ? $two : $one;
					continue;
				}

				$pairings['matches'][] = array( $one, $two );
			}

			return $pairings;
		}

		/**
		 * Resolves a slot into a concrete competitor when possible.
		 *
		 * @param array   $slot Slot data.
		 * @param array[] $stored_matches Stored matches by id.
		 * @param array[] $competitors Competitors.
		 *
		 * @return array
		 */
		private static function resolve_slot( $slot, $stored_matches, $competitors ) {
			if ( ! is_array( $slot ) ) {
				return array(
					'id'    => null,
					'label' => __( 'Opponent not decided', 'turnamentmanager' ),
				);
			}

			if ( 'competitor' === $slot['type'] && isset( $slot['id'], $competitors[ $slot['id'] ] ) ) {
				return array(
					'id'    => intval( $slot['id'] ),
					'label' => isset( $competitors[ $slot['id'] ]['name'] ) ? $competitors[ $slot['id'] ]['name'] : __( 'Opponent not decided', 'turnamentmanager' ),
				);
			}

			if ( 'rank' === $slot['type'] ) {
				if ( ! empty( $slot['is_complete'] ) && isset( $slot['id'], $competitors[ $slot['id'] ] ) ) {
					return array(
						'id'    => intval( $slot['id'] ),
						'label' => isset( $competitors[ $slot['id'] ]['name'] ) ? $competitors[ $slot['id'] ]['name'] : __( 'Opponent not decided', 'turnamentmanager' ),
					);
				}

				return array(
					'id'    => null,
					'label' => isset( $slot['label'] ) ? $slot['label'] : __( 'Opponent not decided', 'turnamentmanager' ),
				);
			}

			if ( 'winner' === $slot['type'] && isset( $slot['match_id'], $stored_matches[ $slot['match_id'] ]['winner_id'] ) ) {
				$winner_id = intval( $stored_matches[ $slot['match_id'] ]['winner_id'] );
				if ( isset( $competitors[ $winner_id ] ) ) {
					return array(
						'id'    => $winner_id,
						'label' => isset( $competitors[ $winner_id ]['name'] ) ? $competitors[ $winner_id ]['name'] : __( 'Opponent not decided', 'turnamentmanager' ),
					);
				}
			}

			return array(
				'id'    => null,
				'label' => isset( $slot['label'] ) ? $slot['label'] : __( 'Opponent not decided', 'turnamentmanager' ),
			);
		}
	}
}
