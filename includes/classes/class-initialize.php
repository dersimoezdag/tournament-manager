<?php
/**
 * Initializes everything needed for this plugin.
 *
 * @link       https://github.com/dersimoezdag/tournament-manager
 * @since      1.0.0
 *
 * @package    TurnamentManager
 */

namespace TurnamentManager;

// Exit if accessed directly.
use TurnamentManager\Validations\Unique_Competitors;
use TurnamentManager\Validations\Validation;

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Initialize' ) ) {
	/**
	 * Initializes everything needed for this plugin.
	 *
	 * @since      1.0.0
	 *
	 * @package    TurnamentManager
	 * @author     TurnamentManager
	 */
	class Initialize {


		/**
		 * Sets up filters and action hooks.
		 *
		 * @since 1.0.0
		 */
		public function __construct() {
			$actions = array(
				'init'                         => 'register_post_types',
				'rest_api_init'                => 'register_rest_meta_fields',
				'save_post_tm-tournament'     => 'save_custom_meta',
				'admin_post_start_tournament'  => 'start_tournament',
				'admin_post_reset_tournament'  => 'reset_tournament',
				'admin_post_finish_tournament' => 'finish_tournament',
			);

			foreach ( $actions as $hook_name => $callable ) {
				add_action( $hook_name, array( $this, $callable ) );
			}
		}

		/**
		 * Registers the necessary custom post type.
		 *
		 * @since 1.0.0
		 */
		public function register_post_types() {

			// The base64 encoding of the svg image used is below.
			// $encoding = base64_encode( '<svg width="20" height="20" viewBox="0 0 1792 1792" xmlns="http://www.w3.org/2000/svg"><path fill="#fff" d="M522 883q-74-162-74-371h-256v96q0 78 94.5 162t235.5 113zm1078-275v-96h-256q0 209-74 371 141-29 235.5-113t94.5-162zm128-128v128q0 71-41.5 143t-112 130-173 97.5-215.5 44.5q-42 54-95 95-38 34-52.5 72.5t-14.5 89.5q0 54 30.5 91t97.5 37q75 0 133.5 45.5t58.5 114.5v64q0 14-9 23t-23 9h-832q-14 0-23-9t-9-23v-64q0-69 58.5-114.5t133.5-45.5q67 0 97.5-37t30.5-91q0-51-14.5-89.5t-52.5-72.5q-53-41-95-95-113-5-215.5-44.5t-173-97.5-112-130-41.5-143v-128q0-40 28-68t68-28h288v-96q0-66 47-113t113-47h576q66 0 113 47t47 113v96h288q40 0 68 28t28 68z"/></svg>' );.
			$encoding = 'PHN2ZyB3aWR0aD0iMjAiIGhlaWdodD0iMjAiIHZpZXdCb3g9IjAgMCAxNzkyIDE3OTIiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+PHBhdGggZmlsbD0iI2ZmZiIgZD0iTTUyMiA4ODNxLTc0LTE2Mi03NC0zNzFoLTI1NnY5NnEwIDc4IDk0LjUgMTYydDIzNS41IDExM3ptMTA3OC0yNzV2LTk2aC0yNTZxMCAyMDktNzQgMzcxIDE0MS0yOSAyMzUuNS0xMTN0OTQuNS0xNjJ6bTEyOC0xMjh2MTI4cTAgNzEtNDEuNSAxNDN0LTExMiAxMzAtMTczIDk3LjUtMjE1LjUgNDQuNXEtNDIgNTQtOTUgOTUtMzggMzQtNTIuNSA3Mi41dC0xNC41IDg5LjVxMCA1NCAzMC41IDkxdDk3LjUgMzdxNzUgMCAxMzMuNSA0NS41dDU4LjUgMTE0LjV2NjRxMCAxNC05IDIzdC0yMyA5aC04MzJxLTE0IDAtMjMtOXQtOS0yM3YtNjRxMC02OSA1OC41LTExNC41dDEzMy41LTQ1LjVxNjcgMCA5Ny41LTM3dDMwLjUtOTFxMC01MS0xNC41LTg5LjV0LTUyLjUtNzIuNXEtNTMtNDEtOTUtOTUtMTEzLTUtMjE1LjUtNDQuNXQtMTczLTk3LjUtMTEyLTEzMC00MS41LTE0M3YtMTI4cTAtNDAgMjgtNjh0NjgtMjhoMjg4di05NnEwLTY2IDQ3LTExM3QxMTMtNDdoNTc2cTY2IDAgMTEzIDQ3dDQ3IDExM3Y5NmgyODhxNDAgMCA2OCAyOHQyOCA2OHoiLz48L3N2Zz4=';

			register_post_type(
				'tm-tournament',
				array(
					'labels'              => array(
						'name'                     => esc_html__( 'Tournaments', 'turnamentmanager' ),
						'singular_name'            => esc_html__( 'Tournament', 'turnamentmanager' ),
						'add_new'                  => esc_html__( 'Add New', 'turnamentmanager' ),
						'add_new_item'             => esc_html__( 'Add New Tournament', 'turnamentmanager' ),
						'edit_item'                => esc_html__( 'Edit Tournament', 'turnamentmanager' ),
						'new_item'                 => esc_html__( 'New Tournament', 'turnamentmanager' ),
						'view_item'                => esc_html__( 'View Tournament', 'turnamentmanager' ),
						'view_items'               => esc_html__( 'View Tournaments', 'turnamentmanager' ),
						'search_items'             => esc_html__( 'Search Tournaments', 'turnamentmanager' ),
						'not_found'                => esc_html__( 'No Tournaments found.', 'turnamentmanager' ),
						'not_found_in_trash'       => esc_html__( 'No tournaments found in Trash.', 'turnamentmanager' ),
						'all_items'                => esc_html__( 'All Tournaments', 'turnamentmanager' ),
						'archives'                 => esc_html__( 'Tournament Archives', 'turnamentmanager' ),
						'attributes'               => esc_html__( 'Tournament Attributes', 'turnamentmanager' ),
						'filter_items_list'        => esc_html__( 'Filter tournaments list', 'turnamentmanager' ),
						'items_list_navigation'    => esc_html__( 'Tournaments list navigation', 'turnamentmanager' ),
						'items_list'               => esc_html__( 'Tournaments list', 'turnamentmanager' ),
						'item_published'           => esc_html__( 'Tournament published.', 'turnamentmanager' ),
						'item_published_privately' => esc_html__( 'Tournament published privately.', 'turnamentmanager' ),
						'item_reverted_to_draft'   => esc_html__( 'Tournament reverted to draft.', 'turnamentmanager' ),
						'item_scheduled'           => esc_html__( 'Tournament scheduled.', 'turnamentmanager' ),
						'item_updated'             => esc_html__( 'Tournament updated.', 'turnamentmanager' ),
					),
					'public'              => false,
					'publicly_queryable'  => true,
					'show_ui'             => true,
					'exclude_from_search' => true,
					'show_in_nav_menus'   => false,
					'has_archive'         => false,
					'rewrite'             => false,
					'show_in_rest'        => true,
					'supports'            => array(
						'title',
					),
					'menu_icon'           => 'data:image/svg+xml;base64,' . $encoding,
				)
			);

			flush_rewrite_rules();
		}

		/**
		 * Register meta fields for REST responses.
		 *
		 * @since 1.0.0
		 */
		public function register_rest_meta_fields() {

			$field = 'tm_status';
			register_rest_field(
				'tm-tournament',
				$field,
				array(
					'get_callback'    => function ( $data ) use ( $field ) {
						return get_post_meta( $data['id'], $field, true );
					},
					'update_callback' => function ( $value, $data ) use ( $field ) {
						update_post_meta( $data->ID, $field, $value );
					},
					'schema'          => array(
						'type'        => 'string',
						'arg_options' => array(
							'sanitize_callback' => function ( $value ) {
								return sanitize_text_field( $value );
							},
							'validate_callback' => function ( $value ) {
								return in_array( $value, array( 'open', 'in_progress', 'finished' ), true );
							},
						),
					),
				)
			);

			$field = 'tm_competitors';
			register_rest_field(
				'tm-tournament',
				$field,
				array(
					'get_callback'    => function ( $data ) use ( $field ) {
						return get_post_meta( $data['id'], $field, true );
					},
					'update_callback' => function ( $value, $data ) use ( $field ) {
						update_post_meta( $data->ID, $field, $value );
					},
					'schema'          => array(
						'type'        => 'string',
						'arg_options' => array(
							'sanitize_callback' => function ( $value ) {
								return sanitize_textarea_field( $value );
							},
						),
					),
				)
			);

			$field = 'tm_match_data';
			register_rest_field(
				'tm-tournament',
				$field,
				array(
					'get_callback'    => function ( $data ) use ( $field ) {
						return get_post_meta( $data['id'], $field, true );
					},
					'update_callback' => function ( $value, $data ) use ( $field ) {
						// This is a read-only field.
					},
					'schema'          => array(
						'type'        => 'string',
						'arg_options' => array(
							'sanitize_callback' => function ( $value ) {
								return sanitize_textarea_field( $value );
							},
						),
					),
				)
			);

		}

		/**
		 * Saves custom meta for the `tm-tournament` custom post type. This fires for the editor and REST.
		 *
		 * @param integer $post_id The post id.
		 *
		 * @since 1.0.0
		 */
		public function save_custom_meta( $post_id ) {

			// Verify default status always.
			if ( 0 === strlen( get_post_meta( $post_id, 'tm_status', true ) ) ) {
				update_post_meta( $post_id, 'tm_status', 'open' );
			}

			// Checks save status.
			$is_auto_save   = wp_is_post_autosave( $post_id );
			$is_revision    = wp_is_post_revision( $post_id );
			$is_valid_nonce = ( isset( $_REQUEST['tm_competitors_nonce'] ) && wp_verify_nonce( sanitize_key( $_REQUEST['tm_competitors_nonce'] ), 'tm_save_competitors_data' ) ) ? true : false;

			// Exits script depending on save status.
			if ( $is_auto_save || $is_revision || ! $is_valid_nonce ) {
				return;
			}

			if ( isset( $_REQUEST['tm_competitors'] ) ) {
				update_post_meta( $post_id, 'tm_competitors', sanitize_textarea_field( wp_unslash( $_REQUEST['tm_competitors'] ) ) );
			}

			if ( isset( $_REQUEST['tm_status'] ) ) {
				$tm_status = sanitize_text_field( wp_unslash( $_REQUEST['tm_competitors'] ) );
				$tm_status = in_array(
					$tm_status,
					array(
						'open',
						'in_progress',
						'finished',
					),
					true
				) ? $tm_status : 'open';
				update_post_meta( $post_id, 'tm_status', $tm_status );
			}
		}

		/**
		 * Evaluates the given competitors string for validity. Valid competitors are uniquely named, have one entry per
		 * line, no blank lines, and contain a multiple of 2 entries up to 256.
		 *
		 * @param string   $competitors_text String input from a textarea.
		 * @param string[] $competitors String array of competitors.
		 *
		 * @return bool Returns true if valid, false otherwise.
		 * @since 1.0.0
		 */
		private function is_valid_competitors( $competitors_text, &$competitors, $round_config = array() ) {
			if ( 0 === strlen( $competitors_text ) ) {
				return false;
			}

			// Split the textarea input by line.
			$lines = preg_split( '/\r\n|[\r\n]/', $competitors_text );

			// Remove any blank lines.
			$competitors = array_filter( $lines, 'strlen' );

			// Verify there were no blank lines (this is invalid data).
			if ( count( $lines ) !== count( $competitors ) ) {
				return __( 'Enter one competitor per line without any blank lines.', 'turnamentmanager' );
			}

			$competitor_count = count( $competitors );
			if ( 256 < $competitor_count ) {
				return __( 'The total number of competitors must be less than or equal to 256.', 'turnamentmanager' );
			}

			foreach ( $round_config as $round ) {
				$type = isset( $round['type'] ) ? $round['type'] : 'knockout';

				if ( in_array( $type, array( 'single_match', 'round_robin', 'swiss', 'league_round' ), true ) && 2 > $competitor_count ) {
					return __( 'Single match, round robin, Swiss, and league/group rounds require at least 2 teams.', 'turnamentmanager' );
				}

				if ( 'knockout' === $type && 4 > $competitor_count ) {
					return __( 'Knockout rounds require at least 4 teams.', 'turnamentmanager' );
				}
			}

			$validations = array(
				new Unique_Competitors( $competitors ),
			);

			$validations = apply_filters( 'tm_competitors_validations', $validations );

			foreach ( $validations as $validation ) {
				if ( $validation instanceof Validation ) {
					if ( ! $validation->passes() ) {
						return $validation->failure_message();
					}
				} else {
					return __( 'Given validation rule is not instance of TurnamentManager\Validation.', 'turnamentmanager' );
				}
			}

			return true;
		}

		/**
		 * Gets round configuration from request or saved tournament meta.
		 *
		 * @param int $post_id Tournament id.
		 *
		 * @return array[]
		 */
		private function get_round_config( $post_id ) {
			$match_types = array( 'knockout', 'single_match', 'round_robin', 'swiss', 'league_round' );
			$config      = array();

			if ( isset( $_REQUEST['round_types'] ) && is_array( $_REQUEST['round_types'] ) ) {
				$labels = isset( $_REQUEST['round_labels'] ) && is_array( $_REQUEST['round_labels'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_REQUEST['round_labels'] ) ) : array();
				$types  = array_map( 'sanitize_key', wp_unslash( $_REQUEST['round_types'] ) );

				foreach ( $types as $index => $type ) {
					if ( ! in_array( $type, $match_types, true ) ) {
						continue;
					}

					$label = isset( $labels[ $index ] ) ? trim( $labels[ $index ] ) : '';
					if ( '' === $label ) {
						$label = sprintf( __( 'Round %d', 'turnamentmanager' ), count( $config ) + 1 );
					}

					$config[] = array(
						'label' => $label,
						'type'  => $type,
					);
				}
			}

			if ( 0 === count( $config ) ) {
				$saved_config = get_post_meta( $post_id, 'tm_round_config', true );
				if ( is_array( $saved_config ) ) {
					foreach ( $saved_config as $round ) {
						$type = isset( $round['type'] ) && in_array( $round['type'], $match_types, true ) ? $round['type'] : 'knockout';
						$config[] = array(
							'label' => isset( $round['label'] ) && '' !== trim( $round['label'] ) ? $round['label'] : sprintf( __( 'Round %d', 'turnamentmanager' ), count( $config ) + 1 ),
							'type'  => $type,
						);
					}
				}
			}

			if ( 0 === count( $config ) ) {
				$config[] = array(
					'label' => __( 'Round 1', 'turnamentmanager' ),
					'type'  => 'knockout',
				);
			}

			return $config;
		}

		/**
		 * Creates one flexible match entry.
		 *
		 * @param int    $match_id Match id.
		 * @param int    $one_id First competitor id.
		 * @param int    $two_id Second competitor id.
		 * @param int    $round_number Round number.
		 * @param string $round_label Round label.
		 * @param string $type Match type.
		 *
		 * @return array
		 */
		private function create_flexible_match( $match_id, $one_id, $two_id, $round_number, $round_label, $type ) {
			return array(
				'id'          => $match_id,
				'one_id'      => $one_id,
				'two_id'      => $two_id,
				'status'      => 'scheduled',
				'round'       => $round_number,
				'round_label' => $round_label,
				'match_type'  => $type,
			);
		}

		/**
		 * Gets rotating pairings for one planned matchday.
		 *
		 * @param int $competitor_count Number of competitors.
		 * @param int $round_index Zero-based round index.
		 *
		 * @return array
		 */
		private function get_rotating_round_pairings( $competitor_count, $round_index ) {
			$participants = range( 0, $competitor_count - 1 );

			if ( 1 === $competitor_count % 2 ) {
				$participants[] = null;
			}

			$slot_count = count( $participants );
			if ( 2 > $slot_count ) {
				return array(
					'matches' => array(),
					'bye'     => null,
				);
			}

			$rotation_count = $slot_count - 1;
			$offset         = 0 < $rotation_count ? $round_index % $rotation_count : 0;
			$rotating       = array_slice( $participants, 1 );

			for ( $i = 0; $i < $offset; $i++ ) {
				array_unshift( $rotating, array_pop( $rotating ) );
			}

			$positions = array_merge( array( $participants[0] ), $rotating );
			$pairings  = array(
				'matches' => array(),
				'bye'     => null,
			);

			for ( $spot = 0; $spot < $slot_count / 2; $spot++ ) {
				$one = $positions[ $spot ];
				$two = $positions[ $slot_count - 1 - $spot ];

				if ( null === $one || null === $two ) {
					$pairings['bye'] = null === $one ? $two : $one;
					continue;
				}

				$pairings['matches'][] = array( $one, $two );
			}

			return $pairings;
		}

		/**
		 * Initializes match data for the tournament.
		 *
		 * @param string[] $competitors Array of competitors by name.
		 * @param string   $seeding Either 'manual' or 'random'.
		 *
		 * @return mixed Returns match data array.
		 * @since 1.0.0
		 */
		private function get_match_data( $competitors, $seeding = 'manual', $round_config = array() ) {
			$competitor_count = count( $competitors );

			if ( 'random' === $seeding ) {
				shuffle( $competitors );
			}

			for ( $i = 0; $i < $competitor_count; $i++ ) {
				$competitors[ $i ] = array(
					'id'   => $i,
					'name' => $competitors[ $i ],
				);
			}

			$matches  = array();
			$byes     = array();
			$match_id = 0;

			foreach ( $round_config as $round_index => $round ) {
				$round_number = $round_index + 1;
				$round_label  = isset( $round['label'] ) && '' !== trim( $round['label'] ) ? $round['label'] : sprintf( __( 'Round %d', 'turnamentmanager' ), $round_number );
				$type         = isset( $round['type'] ) ? $round['type'] : 'single_match';

				if ( 'single_match' === $type ) {
					$matches[] = $this->create_flexible_match( $match_id, 0, 1, $round_number, $round_label, $type );
					++$match_id;
				} elseif ( 'round_robin' === $type ) {
					for ( $one = 0; $one < $competitor_count; $one++ ) {
						for ( $two = $one + 1; $two < $competitor_count; $two++ ) {
							$matches[] = $this->create_flexible_match( $match_id, $one, $two, $round_number, $round_label, $type );
							++$match_id;
						}
					}
				} elseif ( 'knockout' === $type ) {
					for ( $spot = 0; $spot < floor( $competitor_count / 2 ); $spot++ ) {
						$matches[] = $this->create_flexible_match( $match_id, $spot * 2, ( $spot * 2 ) + 1, $round_number, $round_label, $type );
						++$match_id;
					}

					if ( 1 === $competitor_count % 2 ) {
						$byes[] = array(
							'round'         => $round_number,
							'round_label'   => $round_label,
							'match_type'    => $type,
							'competitor_id' => $competitor_count - 1,
						);
					}
				} elseif ( in_array( $type, array( 'swiss', 'league_round' ), true ) ) {
					$pairings = $this->get_rotating_round_pairings( $competitor_count, $round_index );

					foreach ( $pairings['matches'] as $pairing ) {
						$matches[] = $this->create_flexible_match( $match_id, $pairing[0], $pairing[1], $round_number, $round_label, $type );
						++$match_id;
					}

					if ( null !== $pairings['bye'] ) {
						$byes[] = array(
							'round'         => $round_number,
							'round_label'   => $round_label,
							'match_type'    => $type,
							'competitor_id' => $pairings['bye'],
						);
					}
				}
			}

			return array(
				'format'       => 'round_config',
				'rounds'       => count( $round_config ),
				'round_config' => $round_config,
				'competitors'  => $competitors,
				'matches'      => $matches,
				'byes'         => $byes,
			);
		}

		/**
		 * Handles start tournament page.
		 *
		 * @since 1.0.0
		 */
		public function start_tournament() {
			$id               = isset( $_REQUEST['id'] ) ? intval( wp_unslash( $_REQUEST['id'] ) ) : false;
			$competitors_text = isset( $_REQUEST['competitors'] ) ? sanitize_textarea_field( wp_unslash( $_REQUEST['competitors'] ) ) : false;
			$seeding          = isset( $_REQUEST['seeding'] ) ? boolval( wp_unslash( $_REQUEST['seeding'] ) ) : false;

			check_admin_referer( 'start-tournament_' . $id );

			if ( ! current_user_can( 'manage_tm' ) ) {
				wp_die( esc_html__( 'You do not have permission to start tournaments.', 'turnamentmanager' ), 403 );
			}

			if ( ! $id ) {
				wp_safe_redirect( admin_url( 'edit.php?post_type=tm-tournament' ) );
				exit;
			}

			$seeding = $seeding ? 'random' : 'manual';
			$round_config = $this->get_round_config( $id );

			$is_valid_or_error = $this->is_valid_competitors( $competitors_text, $competitors, $round_config );

			if ( true === $is_valid_or_error ) {
				$match_data = $this->get_match_data( $competitors, $seeding, $round_config );
				$team_data  = array();

				if ( isset( $_REQUEST['team_names'] ) && is_array( $_REQUEST['team_names'] ) ) {
					$team_names   = array_map( 'sanitize_text_field', wp_unslash( $_REQUEST['team_names'] ) );
					$team_players = isset( $_REQUEST['team_players'] ) && is_array( $_REQUEST['team_players'] ) ? array_map( 'sanitize_textarea_field', wp_unslash( $_REQUEST['team_players'] ) ) : array();
					$team_logos   = isset( $_REQUEST['team_logos'] ) && is_array( $_REQUEST['team_logos'] ) ? array_map( 'intval', wp_unslash( $_REQUEST['team_logos'] ) ) : array();

					foreach ( $team_names as $team_id => $team_name ) {
						$team_name = trim( $team_name );

						if ( '' === $team_name ) {
							continue;
						}

						$team_data[ $team_name ] = array(
							'players' => isset( $team_players[ $team_id ] ) ? $team_players[ $team_id ] : '',
							'logo_id' => isset( $team_logos[ $team_id ] ) ? intval( $team_logos[ $team_id ] ) : 0,
						);
					}
				} else {
					$saved_team_data = get_post_meta( $id, 'tm_team_data', true );

					if ( is_array( $saved_team_data ) ) {
						foreach ( $saved_team_data as $team ) {
							if ( isset( $team['name'] ) ) {
								$team_data[ $team['name'] ] = array(
									'players' => isset( $team['players'] ) ? $team['players'] : '',
									'logo_id' => isset( $team['logo_id'] ) ? intval( $team['logo_id'] ) : 0,
								);
							}
						}
					}
				}

				foreach ( $match_data['competitors'] as $competitor_id => $competitor ) {
					if ( isset( $team_data[ $competitor['name'] ] ) ) {
						if ( '' !== trim( $team_data[ $competitor['name'] ]['players'] ) ) {
							$match_data['competitors'][ $competitor_id ]['players'] = $team_data[ $competitor['name'] ]['players'];
						}

						if ( 0 < intval( $team_data[ $competitor['name'] ]['logo_id'] ) ) {
							$match_data['competitors'][ $competitor_id ]['logo_id'] = intval( $team_data[ $competitor['name'] ]['logo_id'] );
						}
					}
				}

				update_post_meta( $id, 'tm_status', 'in_progress' );
				update_post_meta( $id, 'tm_competitors', $competitors_text );
				update_post_meta( $id, 'tm_round_config', $round_config );
				update_post_meta( $id, 'tm_match_data', $match_data );
				delete_post_meta( $id, 'tm_team_data' );
			} else {
				if ( isset( $_REQUEST['team_names'] ) && is_array( $_REQUEST['team_names'] ) ) {
					$team_names   = array_map( 'sanitize_text_field', wp_unslash( $_REQUEST['team_names'] ) );
					$team_players = isset( $_REQUEST['team_players'] ) && is_array( $_REQUEST['team_players'] ) ? array_map( 'sanitize_textarea_field', wp_unslash( $_REQUEST['team_players'] ) ) : array();
					$team_logos   = isset( $_REQUEST['team_logos'] ) && is_array( $_REQUEST['team_logos'] ) ? array_map( 'intval', wp_unslash( $_REQUEST['team_logos'] ) ) : array();
					$teams        = array();

					foreach ( $team_names as $team_id => $team_name ) {
						$team_name = trim( $team_name );

						if ( '' === $team_name ) {
							continue;
						}

						$team = array(
							'id'   => count( $teams ),
							'name' => $team_name,
						);

						if ( isset( $team_players[ $team_id ] ) && '' !== trim( $team_players[ $team_id ] ) ) {
							$team['players'] = $team_players[ $team_id ];
						}

						if ( isset( $team_logos[ $team_id ] ) && 0 < intval( $team_logos[ $team_id ] ) ) {
							$team['logo_id'] = intval( $team_logos[ $team_id ] );
						}

						$teams[] = $team;
					}

					update_post_meta( $id, 'tm_team_data', $teams );
				}

				update_post_meta( $id, 'tm_competitors', $competitors_text );
				update_post_meta( $id, 'tm_round_config', $round_config );
				$user_id = get_current_user_id();
				set_transient( "tm_start_tournament_{$id}_{$user_id}", $is_valid_or_error, 45 );
				wp_safe_redirect( admin_url( 'admin.php?page=seed_tournament&id=' . $id . '&_wpnonce=' . wp_create_nonce( 'seed-tournament_' . $id ) ) );
				exit;
			}

			wp_safe_redirect( admin_url( 'edit.php?post_type=tm-tournament' ) );
			exit;
		}

		/**
		 * Handles resetting tournament.
		 *
		 * @since 1.0.0
		 */
		public function reset_tournament() {
			$id = isset( $_REQUEST['id'] ) ? intval( wp_unslash( $_REQUEST['id'] ) ) : 0;

			check_admin_referer( 'reset-tournament_' . $id );

			if ( ! current_user_can( 'manage_tm' ) ) {
				wp_die( esc_html__( 'You do not have permission to reset tournaments.', 'turnamentmanager' ), 403 );
			}

			if ( 0 < $id ) {
				update_post_meta( $id, 'tm_status', 'open' );
				update_post_meta( $id, 'tm_match_data', '' );
			}

			wp_safe_redirect( admin_url( 'edit.php?post_type=tm-tournament' ) );
			exit;
		}

		/**
		 * Handles finishing a tournament.
		 *
		 * @since 1.0.0
		 */
		public function finish_tournament() {
			$id = isset( $_REQUEST['id'] ) ? intval( wp_unslash( $_REQUEST['id'] ) ) : 0;

			check_admin_referer( 'finish-tournament_' . $id );

			if ( ! current_user_can( 'manage_tm' ) ) {
				wp_die( esc_html__( 'You do not have permission to finish tournaments.', 'turnamentmanager' ), 403 );
			}

			if ( 0 < $id ) {
				update_post_meta( $id, 'tm_status', 'finished' );
			}

			wp_safe_redirect( admin_url( 'edit.php?post_type=tm-tournament' ) );
			exit;
		}

	}
}

new Initialize();
