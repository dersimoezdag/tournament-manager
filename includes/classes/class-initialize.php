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
use TurnamentManager\Validations\Competitor_Count;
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
				'wp_ajax_tm_get_nonce'        => 'get_nonce',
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

			register_rest_route(
				'wp/v2/tm-tournament',
				'/tournament-matches/advance/',
				array(
					array(
						'methods'             => \WP_REST_Server::EDITABLE,
						'callback'            => array( $this, 'update_match' ),
						'permission_callback' => function () {
							return current_user_can( 'manage_tm' );
						},
						'args'                => array(
							'id'            => array(
								'description' => esc_html__( 'Id for the match.', 'turnamentmanager' ),
								'type'        => 'integer',
								'required'    => true,
							),
							'tournament_id' => array(
								'description' => esc_html__( 'Tournament Id for the match.', 'turnamentmanager' ),
								'type'        => 'integer',
								'required'    => true,
							),
							'winner_id'     => array(
								'description' => esc_html__( 'Winner id for the match.', 'turnamentmanager' ),
								'type'        => 'integer',
								'required'    => true,
							),
							'result'        => array(
								'description' => esc_html__( 'Optional result for the match.', 'turnamentmanager' ),
								'type'        => 'string',
								'required'    => false,
							),
						),
					),
				)
			);

			register_rest_route(
				'wp/v2/tm-tournament',
				'/tournament-matches/clear/',
				array(
					array(
						'methods'             => \WP_REST_Server::EDITABLE,
						'callback'            => array( $this, 'clear_match' ),
						'permission_callback' => function () {
							return current_user_can( 'manage_tm' );
						},
						'args'                => array(
							'id'            => array(
								'description' => esc_html__( 'Id for the match.', 'turnamentmanager' ),
								'type'        => 'integer',
								'required'    => true,
							),
							'tournament_id' => array(
								'description' => esc_html__( 'Tournament Id for the match.', 'turnamentmanager' ),
								'type'        => 'integer',
								'required'    => true,
							),
						),
					),
				)
			);
		}

		/**
		 * Handles an admin-ajax request to retrieve a valid nonce for authenticated requests.
		 *
		 * @since 1.2.0
		 *
		 * @return void
		 */
		public function get_nonce() {
			wp_send_json_success(
				array(
					'nonce' => wp_create_nonce( 'wp_rest' ),
				)
			);
		}

		/**
		 * Handles processing a REST request to clear a match.
		 *
		 * @param \WP_REST_Request $request The REST request object.
		 *
		 * @returns mixed
		 * @since 1.0.0
		 */
		public function clear_match( \WP_REST_Request $request ) {
			if ( false === get_post_status( $request['tournament_id'] ) ) {
				return new \WP_Error( 'rest_custom_error', esc_html__( 'Tournament does not exist.', 'turnamentmanager' ), array( 'status' => 404 ) );
			}

			$match_id   = $request['id'];
			$status     = get_post_meta( $request['tournament_id'], 'tm_status', true );
			$match_data = get_post_meta( $request['tournament_id'], 'tm_match_data', true );

			if ( 'open' === $status ) {
				return new \WP_Error( 'rest_custom_error', esc_html__( 'The tournament has not started.', 'turnamentmanager' ), array( 'status' => 409 ) );
			} elseif ( 'finished' === $status ) {
				return new \WP_Error( 'rest_custom_error', esc_html__( 'The tournament has finished.', 'turnamentmanager' ), array( 'status' => 409 ) );
			} elseif ( 'in_progress' === $status ) {
				$competitors = $match_data['competitors'];
				$matches     = $match_data['matches'];

				if (
				! (
					is_array( $matches )
					&& isset( $matches[ $match_id ] )
					&& is_array( $matches[ $match_id ] )
					&& array_keys_exist( array( 'id', 'one_id', 'two_id' ), $matches[ $match_id ] )
					&& ( $match_id === $matches[ $match_id ]['id'] )
				)
				) {
					return new \WP_Error( 'rest_custom_error', esc_html__( 'The post type has malformed match data for tournament.', 'turnamentmanager' ), array( 'status' => 422 ) );
				}

				$first_round_matches = count( $competitors ) / 2;
				if ( $match_id < $first_round_matches ) {
					return new \WP_Error( 'rest_custom_error', esc_html__( 'You may not clear a first round match.', 'turnamentmanager' ), array( 'status' => 409 ) );
				}

				$matches[ $match_id ] = array(
					'id'     => $match_id,
					'one_id' => null,
					'two_id' => null,
				);

				$match_data['matches'] = $matches;

				update_post_meta( $request['tournament_id'], 'tm_match_data', $match_data );

				// If the match cleared is preceded by a bye, then we need to progress the bye.
				$this->auto_progress_byes( $request['tournament_id'] );

				return rest_ensure_response( $matches );
			} else {
				return new \WP_Error( 'rest_custom_error', esc_html__( 'Invalid tournament status.', 'turnamentmanager' ), array( 'status' => 422 ) );
			}
		}

		/**
		 * Handles processing a REST request to update a match.
		 *
		 * @param \WP_REST_Request $request The REST request object.
		 *
		 * @returns mixed
		 * @since 1.0.0
		 */
		public function update_match( \WP_REST_Request $request ) {
			if ( false === get_post_status( $request['tournament_id'] ) ) {
				return new \WP_Error( 'rest_custom_error', esc_html__( 'Tournament does not exist.', 'turnamentmanager' ), array( 'status' => 404 ) );
			}

			$match_id   = $request['id'];
			$winner_id  = $request['winner_id'];
			$result     = isset( $request['result'] ) ? sanitize_text_field( $request['result'] ) : '';
			$status     = get_post_meta( $request['tournament_id'], 'tm_status', true );
			$match_data = get_post_meta( $request['tournament_id'], 'tm_match_data', true );

			if ( 'open' === $status ) {
				return new \WP_Error( 'rest_custom_error', esc_html__( 'The tournament has not started.', 'turnamentmanager' ), array( 'status' => 409 ) );
			} elseif ( 'finished' === $status ) {
				return new \WP_Error( 'rest_custom_error', esc_html__( 'The tournament has finished.', 'turnamentmanager' ), array( 'status' => 409 ) );
			} elseif ( 'in_progress' === $status ) {
				$competitors = $match_data['competitors'];
				$matches     = $match_data['matches'];

				if (
				! (
					is_array( $competitors )
					&& ( $winner_id < count( $competitors ) )
					&& isset( $competitors[ $winner_id ] )
					&& is_array( $competitors[ $winner_id ] )
					&& isset( $competitors[ $winner_id ]['id'] )
					&& ( $winner_id === $competitors[ $winner_id ]['id'] )
				)
				) {
					if ( $winner_id < count( $competitors ) ) {
						return new \WP_Error( 'rest_custom_error', esc_html__( 'The post type has malformed competitor data for the tournament.', 'turnamentmanager' ), array( 'status' => 422 ) );
					} else {
						return new \WP_Error( 'rest_custom_error', esc_html__( 'Invalid winner id for the tournament match.', 'turnamentmanager' ), array( 'status' => 409 ) );
					}
				}

				if (
				! (
					is_array( $matches )
					&& isset( $matches[ $match_id ] )
					&& is_array( $matches[ $match_id ] )
					&& array_keys_exist( array( 'id', 'one_id', 'two_id' ), $matches[ $match_id ] )
					&& ( $match_id === $matches[ $match_id ]['id'] )
				)
				) {
					return new \WP_Error( 'rest_custom_error', esc_html__( 'The post type has malformed match data for tournament.', 'turnamentmanager' ), array( 'status' => 422 ) );
				}

				if ( ! in_array(
					$winner_id,
					array(
						$matches[ $match_id ]['one_id'],
						$matches[ $match_id ]['two_id'],
					),
					true
				) ) {
					return new \WP_Error( 'rest_custom_error', esc_html__( 'Invalid winner id for the match.', 'turnamentmanager' ), array( 'status' => 409 ) );
				}

				$next_spots    = tm_calculate_next_spots( count( $competitors ) );
				$next_match_id = $next_spots[ $match_id ];
				$side          = ( $match_id % 2 ) ? 'two_id' : 'one_id';

				if ( 0 < $next_match_id ) {
					$new_match = array(
						'id'     => $next_match_id,
						'one_id' => null,
						'two_id' => null,
						'status' => 'undetermined',
					);

					if ( ! isset( $matches[ $next_match_id ] ) ) {
						$matches[ $next_match_id ] = $new_match;
					} else {
						$matches[ $next_match_id ]['status'] = 'scheduled';
					}

					$matches[ $next_match_id ][ $side ] = $winner_id;
				}

				$matches[ $match_id ]['winner_id'] = $winner_id;
				if ( '' !== $result ) {
					$matches[ $match_id ]['result'] = $result;
				} else {
					unset( $matches[ $match_id ]['result'] );
				}

				$match_data['matches'] = $matches;

				update_post_meta( $request['tournament_id'], 'tm_match_data', $match_data );

				return rest_ensure_response( $matches );
			} else {
				return new \WP_Error( 'rest_custom_error', esc_html__( 'Invalid tournament status.', 'turnamentmanager' ), array( 'status' => 422 ) );
			}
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

			if ( ! $this->uses_flexible_rounds( $round_config ) ) {
				$validations = array(
					new Competitor_Count( $competitors ),
					new Unique_Competitors( $competitors ),
				);
			} else {
				$validations = array(
					new Unique_Competitors( $competitors ),
				);
			}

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
		 * Determines whether a round config should use the flexible round data shape.
		 *
		 * @param array[] $round_config Round config.
		 *
		 * @return bool
		 */
		private function uses_flexible_rounds( $round_config ) {
			if ( 1 !== count( $round_config ) ) {
				return true;
			}

			$first_round = reset( $round_config );
			return ! is_array( $first_round ) || ! isset( $first_round['type'] ) || 'knockout' !== $first_round['type'];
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

			if ( $this->uses_flexible_rounds( $round_config ) ) {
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

			if ( in_array( $competitor_count, array( 4, 8, 16, 32, 64, 128, 256 ), true ) ) {
				$number_of_rounds    = log( $competitor_count, 2 );
				$first_round_matches = ( $competitor_count / 2 );

				$matches = array();
				for ( $i = 0; $i < $first_round_matches; $i++ ) {
					$matches[] = array(
						'id'     => $i,
						'one_id' => $i * 2,
						'two_id' => ( $i * 2 ) + 1,
						'status' => 'scheduled',
					);
				}

				return array(
					'rounds'      => $number_of_rounds,
					'competitors' => $competitors,
					'matches'     => $matches,
				);
			} else {
				$games       = $this->calculate_games_for_winners_brackets( $competitor_count );
				$total_games = count( $games );

				$matches = array();
				for ( $spot = 0; $spot < $total_games; $spot++ ) {
					$match_status = ( is_null( $games[ $spot ]['one'] ) || is_null( $games[ $spot ]['two'] ) ) ? 'tournament_bye' : 'scheduled';
					$matches[]    = array(
						'id'     => $spot,
						'one_id' => $games[ $spot ]['one'],
						'two_id' => $games[ $spot ]['two'],
						'status' => $match_status,
					);
				}

				return array(
					'rounds'      => log( $spot, 2 ) + 1,
					'competitors' => $competitors,
					'matches'     => $matches,
				);
			}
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

				$this->auto_progress_byes( $id );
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
		 * Handles actions that need to occur after a tournament is started.
		 *
		 * @since 1.2.0
		 *
		 * @param int $tournament_id Id of the tournament to process.
		 */
		public function auto_progress_byes( $tournament_id ) {
			$match_data    = get_post_meta( $tournament_id, 'tm_match_data', true );
			$next_spots    = null;
			$should_update = false;

			if ( is_array( $match_data ) && array_keys_exist( array( 'matches', 'competitors' ), $match_data ) && is_array( $match_data['matches'] ) ) {
				foreach ( $match_data['matches'] as $match ) {
					if ( array_keys_exist(
						array(
							'id',
							'one_id',
							'two_id',
							'status',
						),
						$match
					) && 'tournament_bye' === $match['status']
					) {
						if ( is_null( $next_spots ) ) {
							$next_spots = tm_calculate_next_spots( count( $match_data['competitors'] ) );
						}

						$match_id      = $match['id'];
						$next_match_id = $next_spots[ $match_id ];
						$side          = ( $match_id % 2 ) ? 'two_id' : 'one_id';

						if ( 0 < $next_match_id ) {
							$new_match = array(
								'id'     => $next_match_id,
								'one_id' => null,
								'two_id' => null,
								'status' => 'undetermined',
							);

							if ( ! isset( $match_data['matches'][ $next_match_id ] ) ) {
								$match_data['matches'][ $next_match_id ] = $new_match;
							} else {
								$match_data['matches'][ $next_match_id ]['status'] = 'scheduled';
							}

							$match_data['matches'][ $next_match_id ][ $side ] = is_null( $match['one_id'] ) ? $match['two_id'] : $match['one_id'];
							$should_update                                    = true;
						}
					}
				}
				if ( $should_update ) {
					update_post_meta( $tournament_id, 'tm_match_data', $match_data );
				}
			}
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

		/**
		 * Iterates the array of games to find the worst seed that doesn't currently have an opponent set.
		 *
		 * @since 1.2.0
		 *
		 * @param array $games Array of game data.
		 *
		 * @return int
		 */
		private function find_worst_seed_with_no_opponent( $games ) {
			$lowest     = 0;
			$lowest_i   = 0;
			$iterations = count( $games );

			for ( $i = 0; $i < $iterations; $i++ ) {
				if ( is_null( $games[ $i ]['one'] ) ) {
					$lowest   = max( $lowest, $games[ $i ]['two'] );
					$lowest_i = ( $lowest === $games[ $i ]['two'] ) ? $i : $lowest_i;
				} elseif ( is_null( $games[ $i ]['two'] ) ) {
					$lowest   = max( $lowest, $games[ $i ]['one'] );
					$lowest_i = ( $lowest === $games[ $i ]['one'] ) ? $i : $lowest_i;
				}
			}

			return $lowest_i;
		}

		/**
		 * Calculates the necessary games for a tournament with the given size.
		 *
		 * @since 1.2.0
		 *
		 * @param integer $size Number of competitors in tournament.
		 *
		 * @return array
		 */
		private function calculate_games_for_winners_brackets( $size ) {
			$games = array();

			$games[] = array(
				'one' => 0,
				'two' => 3,
			);
			$games[] = array(
				'one' => 2,
				'two' => 1,
			);
			$used    = array( 0, 1, 2, 3 );

			// The array $used is invariant and must be reevaluated each time.
			// phpcs:ignore Squiz.PHP.DisallowSizeFunctionsInLoops.Found
			while ( $size > count( $used ) ) {
				$new_games      = array();
				$num_iterations = count( $games );
				for ( $i = 0; $i < $num_iterations; $i++ ) {
					$new_games[] = array(
						'one' => $games[ $i ]['one'],
						'two' => null,
					);
					$new_games[] = array(
						'one' => null,
						'two' => $games[ $i ]['two'],
					);
				}
				$new_round_total = count( $used ) * 2;
				$num_iterations  = min( $new_round_total, $size );
				for ( $i = count( $used ); $i < $num_iterations; $i++ ) {
					$lowest_open_seed = $this->find_worst_seed_with_no_opponent( $new_games );
					if ( is_null( $new_games[ $lowest_open_seed ]['one'] ) ) {
						$new_games[ $lowest_open_seed ]['one'] = $i;
					} else {
						$new_games[ $lowest_open_seed ]['two'] = $i;
					}
					$used[] = $i;
				}
				$games = $new_games;
			}

			return $games;
		}
	}
}

new Initialize();
