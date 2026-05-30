<?php
/**
 * Manages the tournament brackets admin components.
 *
 * @link       https://www.tournamatch.com
 * @since      1.0.0
 *
 * @package    TurnamentManager
 */

namespace SimpleTournamentBrackets;

// Exit if accessed directly.
use Fixtures\StandardWithDocs\Sniffs\Content\StandardBlankLinesSniff;

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Admin' ) ) {
	/**
	 * Manages the Tournamatch Brackets admin components.
	 *
	 * @since      1.0.0
	 *
	 * @package    TurnamentManager
	 * @author     Tournamatch <support@tournamatch.com>
	 */
	class Admin {

		/**
		 * Initializes the Tournamatch Brackets admin components.
		 *
		 * @since 1.0.0
		 */
		public function __construct() {
			$this->setup_actions();
		}

		/**
		 * Sets up the admin hooks, actions, and filters.
		 *
		 * @since 1.0.0
		 *
		 * @access private
		 */
		private function setup_actions() {
			add_action( 'admin_menu', array( $this, 'admin_menu' ) );
			add_action(
				'admin_init',
				function () {
					global $pagenow;

					if ( 'options-general.php' === $pagenow && 'simple-tournament-brackets' === filter_input( INPUT_GET, 'page' ) ) {
						wp_safe_redirect( admin_url( 'edit.php?post_type=stb-tournament&page=settings' ) );
						exit;
					}
				}
			);
			add_action( 'add_meta_boxes_stb-tournament', array( $this, 'add_meta_boxes' ) );
			add_action( 'admin_post_stb-activate-license', array( $this, 'activate_license' ) );
			add_action( 'admin_post_stb-save-settings', array( $this, 'save_settings' ) );
			add_action( 'admin_post_stb-save-results', array( $this, 'save_results' ) );

			add_filter( 'views_edit-stb-tournament', array( $this, 'edit_view_filter' ) );
			add_filter( 'manage_edit-stb-tournament_sortable_columns', array( $this, 'sortable_columns' ) );
			add_filter( 'manage_stb-tournament_posts_columns', array( $this, 'get_columns' ) );
			add_filter( 'post_row_actions', array( $this, 'set_actions' ), 10, 2 );
			add_action( 'manage_stb-tournament_posts_custom_column', array( $this, 'columns_values' ), 10, 2 );
			add_action( 'pre_get_posts', array( $this, 'status_orderby' ) );
			add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_scripts' ) );

			if ( defined( 'STB_EXTENSIONS_ENABLED' ) && STB_EXTENSIONS_ENABLED ) {
				add_filter( 'pre_set_site_transient_update_plugins', array( $this, 'stb_check_for_plugin_update' ) );
				add_filter( 'plugins_api', array( $this, 'stb_plugin_api_call' ), 10, 3 );
			}
		}

		/**
		 * Handle the POST request to save settings.
		 *
		 * @since 1.2.0
		 *
		 * @return void
		 */
		public function save_settings() {
			check_admin_referer( 'stb-save-settings' );

			$options = stb_get_options();

			foreach ( $options as $key => $value ) {
				if ( isset( $_POST[ $key ] ) ) {
					$value           = sanitize_text_field( wp_unslash( $_POST[ $key ] ) );
					$options[ $key ] = $value;
				}
			}

			$options = apply_filters( 'stb_save_options', $options );
			update_option( 'stb_options', $options );

			wp_safe_redirect( admin_url( 'edit.php?post_type=stb-tournament&page=settings#bracket_colors' ) );
			exit;
		}

		/**
		 * Handle the POST request to activate a license.
		 *
		 * @since 1.2.0
		 *
		 * @return void
		 */
		public function activate_license() {
			global $wp_version;

			check_admin_referer( 'stb-activate-license' );

			$license_key = isset( $_POST['license_key'] ) ? sanitize_text_field( wp_unslash( $_POST['license_key'] ) ) : '';

			if ( 0 < strlen( $license_key ) ) {
				$arguments = array(
					'method'     => 'POST',
					'headers'    => stb_get_api_headers( $license_key ),
					'timeout'    => 5,
					'user-agent' => 'WordPress/' . $wp_version . '; ' . get_bloginfo( 'url' ),
				);

				$response      = wp_remote_post( stb_api_address( 'activate' ), $arguments );
				$response_code = wp_remote_retrieve_response_code( $response );

				if ( 200 === intval( $response_code ) ) {
					$response_body = json_decode( wp_remote_retrieve_body( $response ), true );

					stb_update_option( 'license_key', $license_key );
					stb_update_option( 'license_status', isset( $response_body['status'] ) ? $response_body['status'] : 'valid' );

					if ( isset( $response_body['expires'] ) ) {
						stb_update_option( 'license_expires', $response_body['expires'] );
					}
				} else {
					$response_body = wp_remote_retrieve_body( $response );

					wp_safe_redirect( admin_url( 'edit.php?post_type=stb-tournament&page=settings&response=' . $response_body . '&license_key=' . $license_key . '#license' ) );
					exit;
				}
			}

			wp_safe_redirect( admin_url( 'edit.php?post_type=stb-tournament&page=settings#license' ) );
			exit;
		}

		/**
		 * Enqueues admin styles and scripts.
		 *
		 * @param string $hook_suffix The current admin page.
		 *
		 * @since 1.1.0
		 */
		public function enqueue_scripts( $hook_suffix ) {
			if ( in_array( $hook_suffix, array( 'admin_page_manage_tournament_results', 'null_page_manage_tournament_results' ), true ) ) {
				wp_enqueue_media();

				wp_register_style( 'stb_admin_css', plugins_url( '../../css/admin.css', __FILE__ ), false, SIMPLE_TOURNAMENT_BRACKETS_VERSION );
				wp_enqueue_style( 'stb_admin_css' );

				wp_register_script( 'stb_admin', plugins_url( '../../js/admin.js', __FILE__ ), array( 'jquery' ), SIMPLE_TOURNAMENT_BRACKETS_VERSION, true );
				wp_enqueue_script( 'stb_admin' );
			}

			if ( 'edit.php' === $hook_suffix ) {
				$screen = get_current_screen();

				if ( is_object( $screen ) && 'stb-tournament' === $screen->post_type ) {

					// Register, enqueue scripts and styles here.
					wp_register_script( 'stb_admin', plugins_url( '../../js/admin.js', __FILE__ ), array(), SIMPLE_TOURNAMENT_BRACKETS_VERSION, true );
					wp_enqueue_script( 'stb_admin' );

					wp_register_style( 'stb_admin_css', plugins_url( '../../css/admin.css', __FILE__ ), false, SIMPLE_TOURNAMENT_BRACKETS_VERSION );
					wp_enqueue_style( 'stb_admin_css' );
				}
			}
		}

		/**
		 * Creates the admin menu.
		 *
		 * @since 1.0.0
		 */
		public function admin_menu() {
			// Icons SVGs sourced from (https://github.com/encharm/Font-Awesome-SVG-PNG/tree/master/black/svg).

			add_options_page(
				esc_html__( 'Tournament Settings', 'simple-tournament-brackets' ),
				esc_html__( 'Tournaments', 'simple-tournament-brackets' ),
				'manage_stb',
				'simple-tournament-brackets',
				array( $this, 'render_options_page' )
			);

			add_submenu_page(
				'null',
				esc_html__( 'Start Tournament', 'simple-tournament-brackets' ),
				esc_html__( 'Start Tournament', 'simple-tournament-brackets' ),
				'manage_stb',
				'seed_tournament',
				array( $this, 'seed_tournament' )
			);

			add_submenu_page(
				'null',
				esc_html__( 'Manage Results', 'simple-tournament-brackets' ),
				esc_html__( 'Manage Results', 'simple-tournament-brackets' ),
				'manage_stb',
				'manage_tournament_results',
				array( $this, 'manage_tournament_results' )
			);

			add_submenu_page(
				'edit.php?post_type=stb-tournament',
				esc_html__( 'Settings', 'simple-tournament-brackets' ),
				esc_html__( 'Settings', 'simple-tournament-brackets' ),
				'manage_stb',
				'settings',
				array( $this, 'settings' )
			);

			if ( defined( 'STB_EXTENSIONS_ENABLED' ) && STB_EXTENSIONS_ENABLED ) {
				add_submenu_page(
					'edit.php?post_type=stb-tournament',
					esc_html__( 'Extensions', 'simple-tournament-brackets' ),
					esc_html__( 'Extensions', 'simple-tournament-brackets' ),
					'manage_stb',
					'extensions',
					array( $this, 'extensions' )
				);
			}
		}

		/**
		 * Returns an array of seed notes used in several locations.
		 *
		 * @since 1.2.0
		 *
		 * @return array
		 */
		private function seed_tournament_notes() {
			$notes = array(
				'one per line' => __( 'Enter one unique competitor name per line.', 'simple-tournament-brackets' ),
				'random'       => __( 'Unless randomized below, competitors are seeded in the order entered above.', 'simple-tournament-brackets' ),
				'byes'         => __( 'Any necessary byes will be rewarded in the first round and given to the highest ranked seed first.', 'simple-tournament-brackets' ),
			);

			return apply_filters( 'stb_filter_seed_tournament_notes', $notes );
		}

		/**
		 * Displays the form to seed a tournament.
		 *
		 * @since 1.0.0
		 */
		public function seed_tournament() {
			$id      = isset( $_REQUEST['id'] ) ? intval( wp_unslash( $_REQUEST['id'] ) ) : false;
			$user_id = get_current_user_id();
			$error   = get_transient( "stb_start_tournament_{$id}_{$user_id}" );

			check_admin_referer( 'seed-tournament_' . $id );

			if ( ! $id ) {
				wp_safe_redirect( admin_url( 'edit.php?post_type=stb-tournament' ) );
				exit;
			}

			$seed_notes = $this->seed_tournament_notes();

			?>
			<div class="wrap">
				<h1 class="wp-heading-inline"><?php esc_html_e( 'Seed Tournament', 'simple-tournament-brackets' ); ?></h1>
				<hr class="wp-header-end">
				<?php if ( false !== $error ) : ?>
					<?php delete_transient( "stb_start_tournament_{$id}_{$user_id}" ); ?>
					<div class="notice notice-error">
						<p>
							<?php echo esc_html( $error ); ?>
						</p>
					</div>
				<?php endif; ?>
				<form
					id="simple-tournament-brackets-form"
					action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
					<table class="form-table" role="presentation">
						<tr class="form-field">
							<th scope="row">
								<label for="competition_id"><?php esc_html_e( 'Enter Competitors', 'simple-tournament-brackets' ); ?></label>
							</th>
							<td>
								<textarea
									id="competitors"
									name="competitors"
									rows="16"
									placeholder="<?php esc_html_e( 'Enter one competitor per line.', 'simple-tournament-brackets' ); ?>"
								><?php echo esc_html( get_post_meta( $id, 'stb_competitors', true ) ); ?></textarea>
								<?php if ( 0 < count( $seed_notes ) ) : ?>
									<p class="description"><?php echo wp_kses_post( implode( ' ', $seed_notes ) ); ?></p>
								<?php endif; ?>
							</td>
						</tr>
						<tr class="form-field">
							<th scope="row">
								<label for="seeding"><?php esc_html_e( 'Randomize Seeding', 'simple-tournament-brackets' ); ?></label>
							</th>
							<td>
								<label class="stb-slider rounded">
									<input type="checkbox" id="seeding" name="seeding">
									<span class="stb-toggle"></span>
									<span
										class="stb-text"
										data-checked-text="<?php esc_html_e( 'Randomize competitor seeding on Start.', 'simple-tournament-brackets' ); ?>"
										data-unchecked-text="<?php esc_html_e( 'Do not randomize competitor seeding.', 'simple-tournament-brackets' ); ?>"></span>
								</label>
							</td>
						</tr>
					</table>
					<p class="submit">
						<input type="hidden" name="id" value="<?php echo intval( $id ); ?>">
						<input type="hidden" name="action" value="start_tournament">
						<input
							type="hidden" name="_wpnonce"
							value="<?php echo esc_html( wp_create_nonce( 'start-tournament_' . $id ) ); ?>">
						<input
							type="submit" id="simple-tournament-brackets-submit"
							value="<?php esc_html_e( 'Start', 'simple-tournament-brackets' ); ?>"
							class="button button-primary">
					</p>
				</form>
				<div class="clear"></div>
			</div>
			<?php
		}

		/**
		 * Returns the calculated round and match number for each match id.
		 *
		 * @param array $match_data Tournament match data.
		 *
		 * @return array
		 */
		private function get_match_positions( $match_data ) {
			$positions             = array();
			$total_rounds          = isset( $match_data['rounds'] ) ? intval( $match_data['rounds'] ) : 0;
			$current_round_matches = pow( 2, $total_rounds - 1 );
			$match_id              = 0;

			for ( $round = 1; $round <= $total_rounds; $round++ ) {
				for ( $spot = 0; $spot < $current_round_matches; $spot++ ) {
					$positions[ $match_id ] = array(
						'round' => $round,
						'match' => $match_id + 1,
					);
					++$match_id;
				}
				$current_round_matches = $current_round_matches / 2;
			}

			return $positions;
		}

		/**
		 * Gets the selected winner for a match, including older data that only stored winners in the next match.
		 *
		 * @param array   $matches Match collection.
		 * @param integer $match_id Match id.
		 * @param integer $competitor_count Competitor count.
		 *
		 * @return integer|null
		 */
		private function get_match_winner_id( $matches, $match_id, $competitor_count ) {
			if ( isset( $matches[ $match_id ]['winner_id'] ) ) {
				return intval( $matches[ $match_id ]['winner_id'] );
			}

			$next_spots = stb_calculate_next_spots( $competitor_count );
			if ( ! isset( $next_spots[ $match_id ] ) || ! isset( $matches[ $next_spots[ $match_id ] ] ) ) {
				return null;
			}

			$side = ( $match_id % 2 ) ? 'two_id' : 'one_id';
			return isset( $matches[ $next_spots[ $match_id ] ][ $side ] ) ? intval( $matches[ $next_spots[ $match_id ] ][ $side ] ) : null;
		}

		/**
		 * Displays the graphical result manager.
		 *
		 * @since 1.3.2
		 */
		public function manage_tournament_results() {
			$id = isset( $_REQUEST['id'] ) ? intval( wp_unslash( $_REQUEST['id'] ) ) : false;

			check_admin_referer( 'manage-tournament-results_' . $id );

			if ( ! $id || 'stb-tournament' !== get_post_type( $id ) ) {
				wp_safe_redirect( admin_url( 'edit.php?post_type=stb-tournament' ) );
				exit;
			}

			$status     = get_post_meta( $id, 'stb_status', true );
			$match_data = get_post_meta( $id, 'stb_match_data', true );

			?>
			<div class="wrap">
				<h1 class="wp-heading-inline"><?php echo esc_html( sprintf( __( 'Manage Results: %s', 'simple-tournament-brackets' ), get_the_title( $id ) ) ); ?></h1>
				<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=stb-tournament' ) ); ?>" class="page-title-action"><?php esc_html_e( 'Back to Tournaments', 'simple-tournament-brackets' ); ?></a>
				<hr class="wp-header-end">

				<?php if ( ! in_array( $status, array( 'in_progress', 'finished' ), true ) || ! is_array( $match_data ) || ! isset( $match_data['competitors'], $match_data['matches'] ) ) : ?>
					<div class="notice notice-warning">
						<p><?php esc_html_e( 'Start this tournament before managing results.', 'simple-tournament-brackets' ); ?></p>
					</div>
				<?php else : ?>
					<?php
					$competitors      = $match_data['competitors'];
					$matches          = $match_data['matches'];
					$positions        = $this->get_match_positions( $match_data );
					$competitor_count = count( $competitors );
					?>
					<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" class="stb-results-form">
						<input type="hidden" name="action" value="stb-save-results">
						<input type="hidden" name="id" value="<?php echo intval( $id ); ?>">
						<input type="hidden" name="_wpnonce" value="<?php echo esc_attr( wp_create_nonce( 'stb-save-results_' . $id ) ); ?>">

						<h2><?php esc_html_e( 'Teams', 'simple-tournament-brackets' ); ?></h2>
						<div class="stb-team-editor-grid">
							<?php foreach ( $competitors as $competitor ) : ?>
								<?php
								$competitor_id = isset( $competitor['id'] ) ? intval( $competitor['id'] ) : 0;
								$players       = isset( $competitor['players'] ) ? $competitor['players'] : '';
								$logo_id       = isset( $competitor['logo_id'] ) ? intval( $competitor['logo_id'] ) : 0;
								$logo_src      = $logo_id ? wp_get_attachment_image_url( $logo_id, 'thumbnail' ) : '';
								?>
								<section class="stb-team-card">
									<h3><?php echo esc_html( $competitor['name'] ); ?></h3>
									<div class="stb-team-logo-control">
										<div class="stb-team-logo-preview">
											<?php if ( $logo_src ) : ?>
												<img src="<?php echo esc_url( $logo_src ); ?>" alt="">
											<?php endif; ?>
										</div>
										<input
											type="hidden"
											class="stb-team-logo-id"
											name="team_logos[<?php echo intval( $competitor_id ); ?>]"
											value="<?php echo intval( $logo_id ); ?>">
										<button type="button" class="button stb-select-team-logo"><?php esc_html_e( 'Select Logo', 'simple-tournament-brackets' ); ?></button>
										<button type="button" class="button stb-remove-team-logo"><?php esc_html_e( 'Remove Logo', 'simple-tournament-brackets' ); ?></button>
									</div>
									<label class="stb-team-players">
										<span><?php esc_html_e( 'Players', 'simple-tournament-brackets' ); ?></span>
										<textarea
											name="team_players[<?php echo intval( $competitor_id ); ?>]"
											rows="4"
											placeholder="<?php esc_attr_e( 'Optional, one player per line.', 'simple-tournament-brackets' ); ?>"><?php echo esc_textarea( $players ); ?></textarea>
									</label>
								</section>
							<?php endforeach; ?>
						</div>

						<h2><?php esc_html_e( 'Matches', 'simple-tournament-brackets' ); ?></h2>
						<div class="stb-results-board">
							<?php for ( $round = 1; $round <= intval( $match_data['rounds'] ); $round++ ) : ?>
								<section class="stb-results-round">
									<h2><?php echo esc_html( sprintf( __( 'Round %d', 'simple-tournament-brackets' ), $round ) ); ?></h2>
									<?php foreach ( $positions as $match_id => $position ) : ?>
										<?php
										if ( $round !== $position['round'] ) {
											continue;
										}

										$match     = isset( $matches[ $match_id ] ) ? $matches[ $match_id ] : array(
											'id'     => $match_id,
											'one_id' => null,
											'two_id' => null,
										);
										$winner_id = $this->get_match_winner_id( $matches, $match_id, $competitor_count );
										$result    = isset( $match['result'] ) ? $match['result'] : '';
										$one_id    = isset( $match['one_id'] ) ? $match['one_id'] : null;
										$two_id    = isset( $match['two_id'] ) ? $match['two_id'] : null;
										?>
										<div class="stb-result-card">
											<h3><?php echo esc_html( sprintf( __( 'Match %d', 'simple-tournament-brackets' ), $position['match'] ) ); ?></h3>
											<div class="stb-result-competitors">
												<label class="stb-result-option stb-result-option-empty">
													<input
														type="radio"
														name="winners[<?php echo intval( $match_id ); ?>]"
														value=""
														<?php checked( null, $winner_id ); ?>>
													<span><?php esc_html_e( 'No winner yet', 'simple-tournament-brackets' ); ?></span>
												</label>
												<?php foreach ( array( $one_id, $two_id ) as $competitor_id ) : ?>
													<?php if ( null === $competitor_id || ! isset( $competitors[ $competitor_id ] ) ) : ?>
														<div class="stb-result-empty"><?php esc_html_e( 'Opponent not decided', 'simple-tournament-brackets' ); ?></div>
													<?php else : ?>
														<label class="stb-result-option">
															<input
																type="radio"
																name="winners[<?php echo intval( $match_id ); ?>]"
																value="<?php echo intval( $competitor_id ); ?>"
																<?php checked( $winner_id, $competitor_id ); ?>>
															<span><?php echo esc_html( $competitors[ $competitor_id ]['name'] ); ?></span>
														</label>
													<?php endif; ?>
												<?php endforeach; ?>
											</div>
											<label class="stb-result-score">
												<span><?php esc_html_e( 'Result', 'simple-tournament-brackets' ); ?></span>
												<input
													type="text"
													name="results[<?php echo intval( $match_id ); ?>]"
													value="<?php echo esc_attr( $result ); ?>"
													placeholder="<?php esc_attr_e( 'Optional, e.g. 3-5', 'simple-tournament-brackets' ); ?>">
											</label>
										</div>
									<?php endforeach; ?>
								</section>
							<?php endfor; ?>
						</div>

						<p class="submit">
							<button type="submit" class="button button-primary"><?php esc_html_e( 'Save Results', 'simple-tournament-brackets' ); ?></button>
						</p>
					</form>
				<?php endif; ?>
			</div>
			<?php
		}

		/**
		 * Saves the graphical result manager form.
		 *
		 * @since 1.3.2
		 */
		public function save_results() {
			$id = isset( $_POST['id'] ) ? intval( wp_unslash( $_POST['id'] ) ) : 0;

			check_admin_referer( 'stb-save-results_' . $id );

			if ( ! current_user_can( 'manage_stb' ) ) {
				wp_die( esc_html__( 'You do not have permission to manage tournament results.', 'simple-tournament-brackets' ), 403 );
			}

			$match_data = get_post_meta( $id, 'stb_match_data', true );
			if ( 0 >= $id || ! in_array( get_post_meta( $id, 'stb_status', true ), array( 'in_progress', 'finished' ), true ) || ! is_array( $match_data ) || ! isset( $match_data['competitors'], $match_data['matches'] ) ) {
				wp_safe_redirect( admin_url( 'edit.php?post_type=stb-tournament' ) );
				exit;
			}

			$submitted_results = isset( $_POST['results'] ) && is_array( $_POST['results'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['results'] ) ) : array();
			$submitted_players = isset( $_POST['team_players'] ) && is_array( $_POST['team_players'] ) ? array_map( 'sanitize_textarea_field', wp_unslash( $_POST['team_players'] ) ) : array();
			$submitted_logos   = isset( $_POST['team_logos'] ) && is_array( $_POST['team_logos'] ) ? array_map( 'intval', wp_unslash( $_POST['team_logos'] ) ) : array();
			$submitted_winners = array();
			if ( isset( $_POST['winners'] ) && is_array( $_POST['winners'] ) ) {
				foreach ( wp_unslash( $_POST['winners'] ) as $match_id => $winner_id ) {
					$submitted_winners[ intval( $match_id ) ] = '' === $winner_id ? null : intval( $winner_id );
				}
			}
			$competitor_count  = count( $match_data['competitors'] );
			$total_matches     = pow( 2, intval( $match_data['rounds'] ) ) - 1;
			$first_round_count = pow( 2, intval( $match_data['rounds'] ) - 1 );
			$next_spots        = stb_calculate_next_spots( $competitor_count );
			$rebuilt_matches   = array();

			foreach ( $match_data['competitors'] as $competitor_id => $competitor ) {
				$competitor_id = intval( $competitor_id );

				if ( isset( $submitted_players[ $competitor_id ] ) && '' !== trim( $submitted_players[ $competitor_id ] ) ) {
					$match_data['competitors'][ $competitor_id ]['players'] = $submitted_players[ $competitor_id ];
				} else {
					unset( $match_data['competitors'][ $competitor_id ]['players'] );
				}

				if ( isset( $submitted_logos[ $competitor_id ] ) && 0 < intval( $submitted_logos[ $competitor_id ] ) ) {
					$match_data['competitors'][ $competitor_id ]['logo_id'] = intval( $submitted_logos[ $competitor_id ] );
				} else {
					unset( $match_data['competitors'][ $competitor_id ]['logo_id'] );
				}
			}

			for ( $match_id = 0; $match_id <= $total_matches; $match_id++ ) {
				$rebuilt_matches[ $match_id ] = array(
					'id'     => $match_id,
					'one_id' => null,
					'two_id' => null,
					'status' => 'undetermined',
				);
			}

			for ( $match_id = 0; $match_id < $first_round_count; $match_id++ ) {
				if ( isset( $match_data['matches'][ $match_id ] ) ) {
					$rebuilt_matches[ $match_id ] = array_merge( $rebuilt_matches[ $match_id ], $match_data['matches'][ $match_id ] );
				}
			}

			for ( $match_id = 0; $match_id < $total_matches; $match_id++ ) {
				if ( ! isset( $rebuilt_matches[ $match_id ] ) ) {
					continue;
				}

				$one_id    = $rebuilt_matches[ $match_id ]['one_id'];
				$two_id    = $rebuilt_matches[ $match_id ]['two_id'];
				$winner_id = isset( $submitted_winners[ $match_id ] ) ? intval( $submitted_winners[ $match_id ] ) : null;
				$result    = isset( $submitted_results[ $match_id ] ) ? trim( $submitted_results[ $match_id ] ) : '';

				unset( $rebuilt_matches[ $match_id ]['winner_id'], $rebuilt_matches[ $match_id ]['result'] );

				if ( null === $winner_id && ( null === $one_id xor null === $two_id ) ) {
					$winner_id = null === $one_id ? $two_id : $one_id;
				}

				if ( null === $winner_id || ! in_array( $winner_id, array( $one_id, $two_id ), true ) ) {
					continue;
				}

				$rebuilt_matches[ $match_id ]['winner_id'] = $winner_id;
				if ( '' !== $result ) {
					$rebuilt_matches[ $match_id ]['result'] = $result;
				}

				if ( isset( $next_spots[ $match_id ] ) ) {
					$next_match_id = $next_spots[ $match_id ];
					$side          = ( $match_id % 2 ) ? 'two_id' : 'one_id';

					if ( ! isset( $rebuilt_matches[ $next_match_id ] ) ) {
						$rebuilt_matches[ $next_match_id ] = array(
							'id'     => $next_match_id,
							'one_id' => null,
							'two_id' => null,
							'status' => 'undetermined',
						);
					}

					$rebuilt_matches[ $next_match_id ][ $side ]    = $winner_id;
					$rebuilt_matches[ $next_match_id ]['status'] = 'scheduled';
				}
			}

			$match_data['matches'] = $rebuilt_matches;
			update_post_meta( $id, 'stb_match_data', $match_data );

			wp_safe_redirect( admin_url( 'admin.php?page=manage_tournament_results&id=' . $id . '&_wpnonce=' . wp_create_nonce( 'manage-tournament-results_' . $id ) ) );
			exit;
		}

		/**
		 * Displays the license settings page.
		 *
		 * @since 1.2.0
		 */
		private function license_settings_screen() {
			?>
			<h2><?php esc_html_e( 'License', 'simple-tournament-brackets' ); ?></h2>
			<p><?php esc_html_e( 'A license provides access to extension automatic updates and premium support.', 'simple-tournament-brackets' ); ?></p>
			<?php

			//phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$response_key = isset( $_GET['license_key'] ) ? sanitize_text_field( wp_unslash( $_GET['license_key'] ) ) : '';

			//phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$response = isset( $_GET['response'] ) ? sanitize_text_field( wp_unslash( $_GET['response'] ) ) : '';

			$license_key     = stb_get_option( 'license_key', $response_key );
			$license_status  = stb_get_option( 'license_status', '' );
			$license_expires = stb_get_option( 'license_expires', '' );

			if ( 'valid' === $license_status ) :
				?>
				<style type="text/css">
					dl.stb-license-data {
						display: grid;
						grid-template-columns: 50% 50%;
					}

					dl.stb-license-data dt {
						font-weight: bold;
					}
				</style>
				<dl class="stb-license-data">
					<dt><?php esc_html_e( 'License Key', 'simple-tournament-brackets' ); ?></dt>
					<dd><?php echo esc_html( $license_key ); ?></dd>
					<dt><?php esc_html_e( 'Status', 'simple-tournament-brackets' ); ?></dt>
					<dd><?php echo esc_html( ucwords( $license_status ) ); ?></dd>
					<?php if ( 0 < strlen( $license_expires ) ) : ?>
						<dt><?php esc_html_e( 'Expires', 'simple-tournament-brackets' ); ?></dt>
						<dd><?php echo esc_html( $license_expires ); ?></dd>
					<?php endif; ?>
				</dl>
			<?php else : ?>
				<style type="text/css">
					.text-danger {
						color: #dc3545;
					}

					input.text-danger {
						color: #dc3545;
						border-color: #dc3545;
					}

					input.text-danger:focus {
						border-color: #dc3545;
						box-shadow: 0 0 0 1px #dc3545
					}
				</style>
				<form
					class="stb-license-form" action="<?php echo esc_attr( admin_url( 'admin-post.php' ) ); ?>"
					method="post">
					<table class="form-table" role="presentation">
						<tr class="form-field">
							<th scope="row">
								<label for="license_key"><?php esc_html_e( 'License Key', 'simple-tournament-brackets' ); ?></label>
							</th>
							<td>
								<input
									name="license_key"
									id="license_key"
									type="text"
									value="<?php echo esc_html( $license_key ); ?>"
									required
									<?php
									if ( 0 < strlen( $response ) ) {
										echo ' class="text-danger"';
									}
									?>
								>
								<?php if ( 0 < strlen( $response ) ) : ?>
									<p class="text-danger"><?php echo esc_html( $response ); ?></p>
								<?php endif; ?>
							</td>
						</tr>
					</table>

					<p class="submit">
						<input type="hidden" name="action" value="stb-activate-license"/>
						<input
							type="hidden" name="_wpnonce"
							value="<?php echo esc_attr( wp_create_nonce( 'stb-activate-license' ) ); ?>"/>
						<input
							type="submit" value="<?php esc_html_e( 'Activate', 'simple-tournament-brackets' ); ?>"
							class="button button-primary" id="stb-activate-button"/>
					</p>
				</form>
				<?php
			endif;
		}

		/**
		 * Displays the appearance settings page.
		 *
		 * @since 1.2.0
		 */
		private function appearance_settings_screen() {

			$settings = stb_get_options();

			?>
			<form
				class="stb-settings-form" action="<?php echo esc_html( admin_url( 'admin-post.php' ) ); ?>"
				method="post">
				<h2 class="title"><?php esc_html_e( 'Bracket Colors', 'tournamatch' ); ?></h2>
				<p><?php esc_html_e( 'Modify the colors used for tournament brackets.', 'simple-tournament-brackets' ); ?></p>

				<table class="form-table" role="presentation">
					<?php foreach ( $this->appearance_settings() as $id => $values ) : ?>
						<tr class="form-field">
							<th scope="row">
								<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $values['text'] ); ?></label>
							</th>
							<td>
								<input
									type="color"
									id="<?php echo esc_attr( $id ); ?>"
									name="<?php echo esc_attr( $id ); ?>"
									value="<?php echo isset( $settings[ $id ] ) ? esc_attr( $settings[ $id ] ) : esc_attr( $values['default_color'] ); ?>">
								<p class="description"><?php echo esc_html( $values['description'] ); ?></p>
							</td>
						</tr>
					<?php endforeach; ?>
				</table>

				<p class="submit">
					<input type="hidden" name="action" value="stb-save-settings"/>
					<input
						type="hidden" name="_wpnonce"
						value="<?php echo esc_attr( wp_create_nonce( 'stb-save-settings' ) ); ?>"/>
					<input
						type="submit" value="<?php esc_html_e( 'Save', 'simple-tournament-brackets' ); ?>"
						class="button button-primary" id="stb-save-button"/>
					<input
						type="reset" value="<?php esc_html_e( 'Cancel', 'simple-tournament-brackets' ); ?>"
						class="button button-default" id="stb-cancel-button"/>
				</p>
			</form>

			<?php
		}

		/**
		 * Displays the admin settings page.
		 *
		 * @since 1.2.0
		 */
		public function settings() {

			$settings_screens = array(
				'bracket_colors' => array(
					'title'  => esc_html__( 'Appearance', 'simple-tournament-brackets' ),
					'render' => array( $this, 'appearance_settings_screen' ),
				),
			);

			if ( defined( 'STB_EXTENSIONS_ENABLED' ) && STB_EXTENSIONS_ENABLED ) {
				$settings_screens = array_merge(
					$settings_screens,
					array(
						'license' => array(
							'title'  => esc_html__( 'License', 'simple-tournament-brackets' ),
							'render' => array( $this, 'license_settings_screen' ),
						),
					)
				);
			}

			?>
			<style type="text/css">
				.stb-settings-form .form-field input, .stb-settings-form .form-field select, .stb-settings-form .form-field textarea {
					width: 25em;
				}

				@media screen and (max-width: 782px) {
					.stb-settings-form .form-field input, .stb-settings-form .form-field select, .stb-settings-form .form-field textarea {
						width: 100%;
					}
				}

				.tab-content {
					padding: 0 3px;
				}

				.tab-content .tab-pane {
					display: none;
				}

				.tab-content .tab-pane.active {
					display: inline-block;
				}
			</style>
			<div class="wrap">
				<h1 class="wp-heading-inline"><?php esc_html_e( 'Settings', 'simple-tournament-brackets' ); ?></h1>

				<?php if ( 1 === count( $settings_screens ) ) : ?>
					<?php call_user_func( reset( $settings_screens )['render'] ); ?>
				<?php else : ?>
					<nav class="nav-tab-wrapper wp-clearfix">
						<?php foreach ( $settings_screens as $tab => $details ) : ?>
							<a
								href="#<?php echo esc_attr( $tab ); ?>" class="nav-tab"
								data-tab="<?php echo esc_attr( $tab ); ?>">
								<?php echo esc_html( $details['title'] ); ?>
							</a>
						<?php endforeach; ?>
					</nav>
					<div class="tab-content wp-clearfix">
						<?php foreach ( $settings_screens as $tab => $details ) : ?>
							<div class="tab-pane" id="<?php echo esc_attr( $tab ); ?>">
								<?php call_user_func( $details['render'] ); ?>
							</div>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>
			<?php

			wp_register_script( 'stb-settings-page', plugins_url( '../../js/admin.js', __FILE__ ), array(), SIMPLE_TOURNAMENT_BRACKETS_VERSION, true );
			wp_enqueue_script( 'stb-settings-page' );
		}

		/**
		 * Displays the extensions page.
		 *
		 * @since 1.2.0
		 */
		public function extensions() {
			$license_status = stb_get_option( 'license_status', '' );

			$arguments     = array(
				'method'  => 'POST',
				'headers' => stb_get_api_headers(),
				'timeout' => 5,
			);
			$response      = wp_remote_post( stb_api_address( 'extensions' ), $arguments );
			$response_code = wp_remote_retrieve_response_code( $response );

			$extensions = null;
			if ( 200 === intval( $response_code ) ) {
				$extensions = json_decode( wp_remote_retrieve_body( $response ) );
			}

			?>
			<div class="wrap">
				<?php /* translators: First parameter is always TurnamentManager */ ?>
				<h1 class="wp-heading-inline"><?php printf( esc_html__( '%s Extensions', 'simple-tournament-brackets' ), 'TurnamentManager' ); ?></h1>
				<?php if ( 'valid' !== $license_status ) : ?>
					<div class="notice notice-info">
						<p>
							<?php esc_html_e( 'Please purchase a TurnamentManager license to get access to extension automatic updates and premium support.', 'simple-tournament-brackets' ); ?>
						</p>
					</div>
				<?php endif; ?>
				<?php if ( is_null( $extensions ) || is_null( $extensions ) ) : ?>
					<p>
						<?php esc_html_e( 'There was an issue retrieving TurnamentManager extensions.', 'simple-tournament-brackets' ); ?>
						<?php /* translators: First and second parameters are HTML anchor elements. */ ?>
						<?php printf( esc_html__( 'Please visit the TurnamentManager %1$sextensions%2$s page directly to see a list of extensions.', 'simple-tournament-brackets' ), '<a href="https://www.simpletournamentbrackets.com/extensions" target="_blank">', '</a>' ); ?>
					</p>
				<?php else : ?>
					<style type="text/css">
						.stb-admin-extensions {
							display: grid;
							grid-template-columns: 1fr 1fr 1fr 1fr;
							row-gap: 20px;
							column-gap: 20px;
						}

						.stb-admin-extension-card {
							display: inline-block;
							border: 1px solid #ccc;
							border-radius: 3px;
							background-color: #fff;
							position: relative;
							height: 250px
						}

						.stb-admin-extension-card-body {
							padding: 10px;

						}

						.stb-admin-extension-card-footer {
							padding: 10px;
							position: absolute;
							right: 0;
							left: 0;
							bottom: 0;
							background-color: #eee;
							border-top: 1px solid #ccc;
							text-align: center;
						}
					</style>
					<div class="stb-admin-extensions">
						<?php foreach ( $extensions as $add_on ) : ?>
							<div class="stb-admin-extension-card">
								<div class="stb-admin-extension-card-body">
									<h3><?php echo esc_html( $add_on->title ); ?></h3>
									<p><?php echo esc_html( $add_on->summary ); ?></p>
								</div>
								<div class="stb-admin-extension-card-footer">
									<a
										class="button button-primary"
										href="<?php echo esc_attr( $add_on->url ); ?>"><?php esc_html_e( 'Get This Extension', 'simple-tournament-brackets' ); ?></a>
								</div>
							</div>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>
			<?php
		}

		/**
		 * Returns collection of appearance settings for brackets.
		 *
		 * @return array
		 * @since 1.2.0
		 */
		public function appearance_settings() {
			return array(
				'round_header_color'           => array(
					'text'          => esc_html__( 'Round Header Color', 'simple-tournament-brackets' ),
					'description'   => esc_html__( 'The round header font color.', 'simple-tournament-brackets' ),
					'default_color' => '#ffffff',
				),
				'round_background_color'       => array(
					'text'          => esc_html__( 'Round Background Color', 'simple-tournament-brackets' ),
					'description'   => esc_html__( 'The round header background color.', 'simple-tournament-brackets' ),
					'default_color' => '#547abe',
				),
				'match_color'                  => array(
					'text'          => esc_html__( 'Match Color', 'simple-tournament-brackets' ),
					'description'   => esc_html__( 'The match font color.', 'simple-tournament-brackets' ),
					'default_color' => '#ffffff',
				),
				'match_background_color'       => array(
					'text'          => esc_html__( 'Match Background Color', 'simple-tournament-brackets' ),
					'description'   => esc_html__( 'The match background color.', 'simple-tournament-brackets' ),
					'default_color' => '#000000',
				),
				'match_hover_color'            => array(
					'text'          => esc_html__( 'Match Hover Color', 'simple-tournament-brackets' ),
					'description'   => esc_html__( 'The match font color when the cursor hovers over the match.', 'simple-tournament-brackets' ),
					'default_color' => '#ffffff',
				),
				'match_background_hover_color' => array(
					'text'          => esc_html__( 'Match Background Hover Color', 'simple-tournament-brackets' ),
					'description'   => esc_html__( 'The match background color when the cursor hovers over the match.', 'simple-tournament-brackets' ),
					'default_color' => '#6b6b6b',
				),
				'progress_color'               => array(
					'text'          => esc_html__( 'Progress Bar Color', 'simple-tournament-brackets' ),
					'description'   => esc_html__( 'The progress bar color.', 'simple-tournament-brackets' ),
					'default_color' => '#ff4200',
				),
			);
		}

		/**
		 * Renders the output of the meta box for tournament competitors.
		 *
		 * @param WP_Post $post Post object.
		 *
		 * @since 1.0.0
		 */
		public function render_tournament_competitors_meta_box( $post ) {

			// Create custom nonce.
			wp_nonce_field( 'stb_save_competitors_data', 'stb_competitors_nonce' );

			// Retrieve a list of competitors to display.
			$competitors = get_post_meta( $post->ID, 'stb_competitors', true );
			$status      = get_post_meta( $post->ID, 'stb_status', true );
			$seed_notes  = $this->seed_tournament_notes();
			?>
			<span class="stb-meta-box-title">
				<label for="stb_competitors"><?php esc_html_e( 'Competitors', 'simple-tournament-brackets' ); ?></label>
			</span>
			<div class="stb-meta-box-content">
				<textarea
					id="stb_competitors"
					name="stb_competitors"
					rows="16"
					style="width:100%"
					<?php echo ( 'open' === $status ) ? '' : 'disabled'; ?>
						placeholder="<?php esc_html_e( 'Enter one competitor per line.', 'simple-tournament-brackets' ); ?>"
				><?php echo isset( $competitors ) ? esc_html( $competitors ) : ''; ?></textarea>
				<?php if ( 0 < count( $seed_notes ) ) : ?>
					<p class="description"><?php echo wp_kses_post( implode( ' ', $seed_notes ) ); ?></p>
				<?php endif; ?>
			</div>
			<?php
		}

		/**
		 * Adds meta boxes to the stb-tournament post type.
		 *
		 * @since 1.0.0
		 */
		public function add_meta_boxes() {
			add_meta_box(
				'stb-competitors-meta-box',
				esc_html__( 'Tournament Competitors', 'simple-tournament-brackets' ),
				array( $this, 'render_tournament_competitors_meta_box' ),
				'stb-tournament',
				'normal',
				'high'
			);
		}

		/**
		 * Filters the list of available list table views for the stb-tournament post type.
		 *
		 * @param string[] $views An array of available list table views.
		 *
		 * @return array
		 * @since 1.0.0
		 */
		public function edit_view_filter( $views ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$status_filter = isset( $_GET['stb_status_filter'] ) ? sanitize_text_field( wp_unslash( $_GET['stb_status_filter'] ) ) : false;

			$filters_to_check = array(
				'open'        => esc_html__( 'Open', 'simple-tournament-brackets' ),
				'in_progress' => esc_html__( 'In Progress', 'simple-tournament-brackets' ),
				'finished'    => esc_html__( 'Finished', 'simple-tournament-brackets' ),
			);

			array_walk(
				$filters_to_check,
				function ( &$value, $key ) use ( $status_filter ) {
					$query = new \WP_Query(
						array(
							'post_type'  => 'stb-tournament',
							// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
							'meta_key'   => 'stb_status',
							// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
							'meta_value' => $key,
						)
					);

					$url   = admin_url( 'edit.php?post_type=stb-tournament&stb_status_filter=' . $key );
					$class = ( $status_filter === $key ) ? 'class="current"' : '';
					$value = ( 0 < $query->found_posts ) ? "<a href=\"$url\" $class>$value <span class=\"count\">($query->found_posts)</span></a>" : '';
				}
			);

			$filters = array_filter( $filters_to_check, 'strlen' );

			return array_insert( $views, 1, $filters );
		}

		/**
		 * Sets the columns that may be sorted.
		 *
		 * @param array $columns An array of available list table columns.
		 *
		 * @return mixed
		 * @since 1.0.0
		 */
		public function sortable_columns( $columns ) {

			$columns['stb_status'] = 'status';

			return $columns;
		}

		/**
		 * Displays the value of the `stb_status` column for a post.
		 *
		 * @param string  $column Name of column.
		 * @param integer $post_id Id of the given post.
		 *
		 * @since 1.0.0
		 */
		public function columns_values( $column, $post_id ) {
			switch ( $column ) {
				case 'stb_status':
					echo esc_html( ucwords( str_replace( '_', ' ', get_post_meta( $post_id, $column, true ) ) ) );
					break;
				case 'stb_shortcode':
					echo '<span class="stb-shortcode stb-tooltip" title="' . esc_html__( 'Click to copy shortcode.', 'simple-tournament-brackets' ) . '"><span class="stb-tooltip-text">' . esc_html__( 'Copied!', 'simple-tournament-brackets' ) . '</span>[turnamentmanager tournament_id="' . intval( $post_id ) . '"]</span><br>';
					echo '<span class="stb-shortcode stb-tooltip" title="' . esc_html__( 'Click to copy shortcode.', 'simple-tournament-brackets' ) . '"><span class="stb-tooltip-text">' . esc_html__( 'Copied!', 'simple-tournament-brackets' ) . '</span>[turnamentmanager-match-list tournament_id="' . intval( $post_id ) . '"]</span><br>';
					echo '<span class="stb-shortcode stb-tooltip" title="' . esc_html__( 'Click to copy shortcode.', 'simple-tournament-brackets' ) . '"><span class="stb-tooltip-text">' . esc_html__( 'Copied!', 'simple-tournament-brackets' ) . '</span>[turnamentmanager-teams tournament_id="' . intval( $post_id ) . '"]</span>';
					break;
			}
		}

		/**
		 * Returns an array of columns to display in a list table view.
		 *
		 * @param array $columns An array of available columns.
		 *
		 * @return array
		 * @since 1.0.0
		 */
		public function get_columns( $columns ) {
			// Remove default columns.
			unset(
				$columns['categories'],
				$columns['tags']
			);

			return array_insert(
				$columns,
				2,
				array(
					'stb_status'    => esc_html__( 'Status', 'simple-tournament-brackets' ),
					'stb_shortcode' => esc_html__( 'Shortcodes', 'simple-tournament-brackets' ),
				)
			);
		}

		/**
		 * Sets the actions available for a `stb-tournament` post type.
		 *
		 * @param array   $actions The list of available actions.
		 * @param WP_Post $post The post type object.
		 *
		 * @return array
		 * @since 1.0.0
		 */
		public function set_actions( $actions, $post ) {
			$post_id   = $post->ID;
			$post_type = $post->post_type;

			if ( 'stb-tournament' === $post_type ) {
				$status = get_post_meta( $post_id, 'stb_status', true );

				if ( ! current_user_can( 'manage_stb' ) ) {
					unset( $actions['view'] );
					return $actions;
				}

				switch ( $status ) {
					case 'finished':
						$new_actions = array( 'manage_results', 'reset' );
						break;
					case 'in_progress':
						$new_actions = array( 'manage_results', 'reset', 'finish' );
						break;
					case 'open':
					default:
						$new_actions = array( 'start' );
						break;
				}

				$action_links = array(
					'start'  => '<a href="' . admin_url( 'admin.php?page=seed_tournament&id=' . $post_id . '&_wpnonce=' . wp_create_nonce( 'seed-tournament_' . $post_id ) ) . '">' . esc_html__( 'Start', 'simple-tournament-brackets' ) . '</a>',
					'manage_results' => '<a href="' . admin_url( 'admin.php?page=manage_tournament_results&id=' . $post_id . '&_wpnonce=' . wp_create_nonce( 'manage-tournament-results_' . $post_id ) ) . '">' . esc_html__( 'Manage Results', 'simple-tournament-brackets' ) . '</a>',
					'reset'  => '<a href="' . admin_url( 'admin-post.php?action=reset_tournament&id=' . $post_id . '&_wpnonce=' . wp_create_nonce( 'reset-tournament_' . $post_id ) ) . '">' . esc_html__( 'Reset', 'simple-tournament-brackets' ) . '</a>',
					'finish' => '<a href="' . admin_url( 'admin-post.php?action=finish_tournament&id=' . $post_id . '&_wpnonce=' . wp_create_nonce( 'finish-tournament_' . $post_id ) ) . '">' . esc_html__( 'Finish', 'simple-tournament-brackets' ) . '</a>',
				);

				unset( $actions['view'] );

				$actions = array_merge(
					array_filter(
						$action_links,
						function ( $key ) use ( $new_actions ) {
							return in_array( $key, $new_actions, true );
						},
						ARRAY_FILTER_USE_KEY
					),
					$actions
				);
			}

			return $actions;
		}

		/**
		 * Defines how to sort `stb-tournament` post-types by the `stb_status` field.
		 *
		 * @param WP_Query $query The query to modify.
		 *
		 * @since 1.0.0
		 */
		public function status_orderby( $query ) {
			if ( ! is_admin() || ! $query->is_main_query() ) {
				return;
			}

			$orderby = $query->get( 'orderby' );

			if ( 'stb_status' === $orderby ) {
				$query->set( 'meta_key', 'stb_status' );
				$query->set( 'orderby', 'meta_value' );
			}

			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$status_filter = isset( $_GET['stb_status_filter'] ) ? sanitize_text_field( wp_unslash( $_GET['stb_status_filter'] ) ) : false;
			if ( $status_filter ) {
				if ( in_array( $status_filter, array( 'open', 'in_progress', 'finished' ), true ) ) {
					$query->set( 'meta_value', $status_filter );
				}
			}
		}

		/**
		 * Evaluates TurnamentManager.com for any available updates to plugins not hosted on
		 * WordPress.org.
		 *
		 * @since 1.2.0
		 *
		 * @param object $checked_data Plugin update information to store.
		 *
		 * @return object mixed Returns update information to store.
		 */
		private function stb_check_for_plugin_update( $checked_data ) {
			global $wp_version;

			// Comment out these two lines during testing.
			if ( empty( $checked_data->checked ) ) {
				return $checked_data;
			}

			$license_status = stb_get_option( 'license_status', '' );

			if ( 'valid' === $license_status ) {
				$plugins = apply_filters( 'stb_filter_plugin_update_list', array() );

				if ( 0 === count( $plugins ) ) {
					return $checked_data;
				}

				$plugins = array_map(
					function ( $slug ) use ( $checked_data ) {
						return array(
							'slug'    => $slug,
							'version' => $checked_data->checked[ $slug . '/' . $slug . '.php' ],
						);
					},
					$plugins
				);

				$body = array(
					'license' => stb_get_option( 'license_key', '' ),
					'plugins' => $plugins,
				);

				$arguments = array(
					'headers'    => stb_get_api_headers(),
					'timeout'    => 5,
					'user-agent' => 'WordPress/' . $wp_version . '; ' . get_bloginfo( 'url' ),
					'body'       => wp_json_encode( $body ),
				);

				// Start checking for an update.
				$response      = wp_remote_post( stb_api_address( 'update_check' ), $arguments );
				$response_code = wp_remote_retrieve_response_code( $response );

				if ( ! is_wp_error( $response ) && ( intval( $response_code ) === 200 ) ) {
					$response = json_decode( wp_remote_retrieve_body( $response ), true );

					if ( is_array( $response ) ) {
						// Feed the update data into WP updater.
						foreach ( $plugins as $plugin ) {
							if ( isset( $response[ $plugin['slug'] ] ) ) {
								$checked_data->response[ $plugin['slug'] . '/' . $plugin['slug'] . '.php' ] = (object) $response[ $plugin['slug'] ];
							}
						}
					}
				}
			}

			return $checked_data;
		}

		/**
		 * Evaluates TurnamentManager.com for plugin information for plugins not hosted on WordPress.org.
		 *
		 * @since 4.4.0
		 *
		 * @param false|object|array $result The result object or array.
		 * @param string             $action The type of information being requested from the plugin installation API.
		 * @param object             $args Plugin API arguments.
		 *
		 * @return mixed|WP_Error
		 */
		private function stb_plugin_api_call( $result, $action, $args ) {
			global $api_url, $wp_version;

			$plugins = apply_filters( 'stb_filter_plugin_update_list', array() );

			if ( ! isset( $args->slug ) || ( ! in_array( $args->slug, $plugins, true ) ) ) {
				return $result;
			}

			// Get the current TurnamentManager version.
			$plugin_info = get_site_transient( 'update_plugins' );
			$slug        = $args->slug . '/' . $args->slug . '.php';

			if ( isset( $plugin_info->response[ $slug ] ) ) {
				return $plugin_info->response[ $slug ];
			} else {
				$current_version = $plugin_info->checked[ $args->slug . '/' . $args->slug . '.php' ];
				$args->version   = $current_version;

				$request_string = array(
					'body'       => array(
						'action'  => $action,
						'request' => wp_json_encode( $args ),
						'api-key' => md5( get_bloginfo( 'url' ) ),
					),
					'user-agent' => 'WordPress/' . $wp_version . '; ' . get_bloginfo( 'url' ),
				);

				$request = wp_remote_post( $api_url, $request_string );

				if ( is_wp_error( $request ) ) {
					$result = new WP_Error( 'plugins_api_failed', __( 'An Unexpected HTTP Error occurred during the API request.</p> <p><a href="?" onclick="document.location.reload(); return false;">Try again</a>' ), $request->get_error_message() );
				} else {
					$result = json_decode( $request['body'] );

					if ( false === $result ) {
						$result = new WP_Error( 'plugins_api_failed', __( 'An unknown error occurred' ), $request['body'] );
					}
				}

				return $result;
			}
		}
	}
}

new Admin();
