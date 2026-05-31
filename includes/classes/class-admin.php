<?php
/**
 * Manages the tournament brackets admin components.
 *
 * @link       https://github.com/dersimoezdag/tournament-manager
 * @since      1.0.0
 *
 * @package    TurnamentManager
 */

namespace TurnamentManager;

// Exit if accessed directly.
use Fixtures\StandardWithDocs\Sniffs\Content\StandardBlankLinesSniff;

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Admin' ) ) {
	/**
	 * Manages the TurnamentManager admin components.
	 *
	 * @since      1.0.0
	 *
	 * @package    TurnamentManager
	 * @author     TurnamentManager
	 */
	class Admin {

		/**
		 * Initializes the TurnamentManager admin components.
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

					if ( 'options-general.php' === $pagenow && 'turnamentmanager' === filter_input( INPUT_GET, 'page' ) ) {
						wp_safe_redirect( admin_url( 'edit.php?post_type=tm-tournament&page=settings' ) );
						exit;
					}
				}
			);
			add_action( 'edit_form_after_title', array( $this, 'render_tournament_teams_panel' ) );
			add_action( 'admin_post_tm-activate-license', array( $this, 'activate_license' ) );
			add_action( 'admin_post_tm-save-settings', array( $this, 'save_settings' ) );
			add_action( 'admin_post_tm-save-results', array( $this, 'save_results' ) );
			add_action( 'save_post_tm-tournament', array( $this, 'save_team_meta' ), 20 );
			add_action( 'save_post_tm-tournament', array( $this, 'save_round_config_meta' ), 20 );

			add_filter( 'views_edit-tm-tournament', array( $this, 'edit_view_filter' ) );
			add_filter( 'manage_edit-tm-tournament_sortable_columns', array( $this, 'sortable_columns' ) );
			add_filter( 'manage_tm-tournament_posts_columns', array( $this, 'get_columns' ) );
			add_filter( 'post_row_actions', array( $this, 'set_actions' ), 10, 2 );
			add_action( 'manage_tm-tournament_posts_custom_column', array( $this, 'columns_values' ), 10, 2 );
			add_action( 'pre_get_posts', array( $this, 'status_orderby' ) );
			add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_scripts' ) );

			if ( defined( 'TM_EXTENSIONS_ENABLED' ) && TM_EXTENSIONS_ENABLED ) {
				add_filter( 'pre_set_site_transient_update_plugins', array( $this, 'tm_check_for_plugin_update' ) );
				add_filter( 'plugins_api', array( $this, 'tm_plugin_api_call' ), 10, 3 );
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
			check_admin_referer( 'tm-save-settings' );

			$options = tm_get_options();

			foreach ( $options as $key => $value ) {
				if ( isset( $_POST[ $key ] ) ) {
					$value           = sanitize_text_field( wp_unslash( $_POST[ $key ] ) );
					$options[ $key ] = $value;
				}
			}

			$options = apply_filters( 'tm_save_options', $options );
			update_option( 'tm_options', $options );

			wp_safe_redirect( admin_url( 'edit.php?post_type=tm-tournament&page=settings#bracket_colors' ) );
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

			check_admin_referer( 'tm-activate-license' );

			$license_key = isset( $_POST['license_key'] ) ? sanitize_text_field( wp_unslash( $_POST['license_key'] ) ) : '';

			if ( 0 < strlen( $license_key ) ) {
				$arguments = array(
					'method'     => 'POST',
					'headers'    => tm_get_api_headers( $license_key ),
					'timeout'    => 5,
					'user-agent' => 'WordPress/' . $wp_version . '; ' . get_bloginfo( 'url' ),
				);

				$response      = wp_remote_post( tm_api_address( 'activate' ), $arguments );
				$response_code = wp_remote_retrieve_response_code( $response );

				if ( 200 === intval( $response_code ) ) {
					$response_body = json_decode( wp_remote_retrieve_body( $response ), true );

					tm_update_option( 'license_key', $license_key );
					tm_update_option( 'license_status', isset( $response_body['status'] ) ? $response_body['status'] : 'valid' );

					if ( isset( $response_body['expires'] ) ) {
						tm_update_option( 'license_expires', $response_body['expires'] );
					}
				} else {
					$response_body = wp_remote_retrieve_body( $response );

					wp_safe_redirect( admin_url( 'edit.php?post_type=tm-tournament&page=settings&response=' . $response_body . '&license_key=' . $license_key . '#license' ) );
					exit;
				}
			}

			wp_safe_redirect( admin_url( 'edit.php?post_type=tm-tournament&page=settings#license' ) );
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
			$is_tournament_edit_screen = false;
			if ( in_array( $hook_suffix, array( 'post.php', 'post-new.php' ), true ) ) {
				$screen                    = get_current_screen();
				$is_tournament_edit_screen = is_object( $screen ) && 'tm-tournament' === $screen->post_type;
			}

			if ( in_array( $hook_suffix, array( 'admin_page_seed_tournament', 'null_page_seed_tournament', 'admin_page_manage_tournament_results', 'null_page_manage_tournament_results' ), true ) || $is_tournament_edit_screen ) {
				wp_enqueue_media();

				wp_register_style( 'tm_admin_css', plugins_url( '../../css/admin.css', __FILE__ ), false, TURNAMENTMANAGER_VERSION );
				wp_enqueue_style( 'tm_admin_css' );

				wp_register_script( 'tm_admin', plugins_url( '../../js/admin.js', __FILE__ ), array( 'jquery' ), TURNAMENTMANAGER_VERSION, true );
				wp_enqueue_script( 'tm_admin' );
			}

			if ( 'edit.php' === $hook_suffix ) {
				$screen = get_current_screen();

				if ( is_object( $screen ) && 'tm-tournament' === $screen->post_type ) {

					// Register, enqueue scripts and styles here.
					wp_register_script( 'tm_admin', plugins_url( '../../js/admin.js', __FILE__ ), array(), TURNAMENTMANAGER_VERSION, true );
					wp_enqueue_script( 'tm_admin' );

					wp_register_style( 'tm_admin_css', plugins_url( '../../css/admin.css', __FILE__ ), false, TURNAMENTMANAGER_VERSION );
					wp_enqueue_style( 'tm_admin_css' );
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
				esc_html__( 'Tournament Settings', 'turnamentmanager' ),
				esc_html__( 'Tournaments', 'turnamentmanager' ),
				'manage_tm',
				'turnamentmanager',
				array( $this, 'render_options_page' )
			);

			add_submenu_page(
				'null',
				esc_html__( 'Start Tournament', 'turnamentmanager' ),
				esc_html__( 'Start Tournament', 'turnamentmanager' ),
				'manage_tm',
				'seed_tournament',
				array( $this, 'seed_tournament' )
			);

			add_submenu_page(
				'null',
				esc_html__( 'Manage Results', 'turnamentmanager' ),
				esc_html__( 'Manage Results', 'turnamentmanager' ),
				'manage_tm',
				'manage_tournament_results',
				array( $this, 'manage_tournament_results' )
			);

			add_submenu_page(
				'edit.php?post_type=tm-tournament',
				esc_html__( 'Settings', 'turnamentmanager' ),
				esc_html__( 'Settings', 'turnamentmanager' ),
				'manage_tm',
				'settings',
				array( $this, 'settings' )
			);

			if ( defined( 'TM_EXTENSIONS_ENABLED' ) && TM_EXTENSIONS_ENABLED ) {
				add_submenu_page(
					'edit.php?post_type=tm-tournament',
					esc_html__( 'Extensions', 'turnamentmanager' ),
					esc_html__( 'Extensions', 'turnamentmanager' ),
					'manage_tm',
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
				'team names' => __( 'Add each team once and list the players below it.', 'turnamentmanager' ),
				'random'     => __( 'Unless randomized below, teams are seeded in the order entered above.', 'turnamentmanager' ),
				'byes'       => __( 'Any necessary byes will be rewarded in the first round and given to the highest ranked seed first.', 'turnamentmanager' ),
			);

			return apply_filters( 'tm_filter_seed_tournament_notes', $notes );
		}

		/**
		 * Gets editable team data for a tournament from match data, saved team data, or competitor text.
		 *
		 * @param int $post_id Tournament post id.
		 *
		 * @return array[]
		 */
		private function get_tournament_teams( $post_id ) {
			$match_data = get_post_meta( $post_id, 'tm_match_data', true );
			if ( is_array( $match_data ) && isset( $match_data['competitors'] ) && is_array( $match_data['competitors'] ) ) {
				return $match_data['competitors'];
			}

			$teams = get_post_meta( $post_id, 'tm_team_data', true );
			if ( is_array( $teams ) ) {
				return $teams;
			}

			$competitors = get_post_meta( $post_id, 'tm_competitors', true );
			if ( ! is_string( $competitors ) || '' === trim( $competitors ) ) {
				return array();
			}

			$teams = array();
			foreach ( array_filter( preg_split( '/\r\n|[\r\n]/', $competitors ), 'strlen' ) as $name ) {
				$teams[] = array(
					'id'   => count( $teams ),
					'name' => $name,
				);
			}

			return $teams;
		}

		/**
		 * Renders the graphical team editor.
		 *
		 * @param array[] $teams Team data.
		 * @param bool    $allow_team_names Whether team names can be edited.
		 */
		private function render_team_editor( $teams, $allow_team_names = true ) {
			?>
			<input type="hidden" class="tm-competitors-input" id="tm_competitors" name="tm_competitors" value="<?php echo esc_attr( implode( "\n", wp_list_pluck( $teams, 'name' ) ) ); ?>">
			<div class="tm-team-builder" data-next-index="<?php echo esc_attr( count( $teams ) ); ?>">
				<div class="tm-team-editor-grid">
					<?php foreach ( $teams as $index => $team ) : ?>
						<?php $this->render_team_card( $team, intval( $index ), $allow_team_names ); ?>
					<?php endforeach; ?>
				</div>
				<?php if ( $allow_team_names ) : ?>
					<button type="button" class="button tm-add-team"><?php esc_html_e( 'Add Team', 'turnamentmanager' ); ?></button>
				<?php endif; ?>
				<script type="text/html" class="tm-team-template">
					<?php
					$this->render_team_card(
						array(
							'id'   => '__INDEX__',
							'name' => '',
						),
						'__INDEX__',
						true
					);
					?>
				</script>
			</div>
			<?php
		}

		/**
		 * Renders a single team card.
		 *
		 * @param array      $team Team data.
		 * @param int|string $index Team input index.
		 * @param bool       $allow_team_name Whether the name can be edited.
		 */
		private function render_team_card( $team, $index, $allow_team_name ) {
			$team_name = isset( $team['name'] ) ? $team['name'] : '';
			$players   = isset( $team['players'] ) ? $team['players'] : '';
			$logo_id   = isset( $team['logo_id'] ) ? intval( $team['logo_id'] ) : 0;
			$logo_src  = $logo_id ? wp_get_attachment_image_url( $logo_id, 'thumbnail' ) : '';
			?>
			<section class="tm-team-card">
				<div class="tm-team-card-header">
					<label>
						<span><?php esc_html_e( 'Team Name', 'turnamentmanager' ); ?></span>
						<input
							type="text"
							class="tm-team-name"
							name="team_names[<?php echo esc_attr( $index ); ?>]"
							value="<?php echo esc_attr( $team_name ); ?>"
							placeholder="<?php esc_attr_e( 'Team name', 'turnamentmanager' ); ?>"
							<?php disabled( ! $allow_team_name ); ?>>
					</label>
					<?php if ( $allow_team_name ) : ?>
						<button type="button" class="button-link-delete tm-remove-team"><?php esc_html_e( 'Remove Team', 'turnamentmanager' ); ?></button>
					<?php endif; ?>
				</div>
				<div class="tm-team-logo-control">
					<div class="tm-team-logo-preview">
						<?php if ( $logo_src ) : ?>
							<img src="<?php echo esc_url( $logo_src ); ?>" alt="">
						<?php endif; ?>
					</div>
					<input
						type="hidden"
						class="tm-team-logo-id"
						name="team_logos[<?php echo esc_attr( $index ); ?>]"
						value="<?php echo intval( $logo_id ); ?>">
					<button type="button" class="button tm-select-team-logo"><?php esc_html_e( 'Select Logo', 'turnamentmanager' ); ?></button>
					<button type="button" class="button tm-remove-team-logo"><?php esc_html_e( 'Remove Logo', 'turnamentmanager' ); ?></button>
				</div>
				<label class="tm-team-players">
					<span><?php esc_html_e( 'Players', 'turnamentmanager' ); ?></span>
					<textarea
						name="team_players[<?php echo esc_attr( $index ); ?>]"
						rows="4"
						placeholder="<?php esc_attr_e( 'Optional, one player per line.', 'turnamentmanager' ); ?>"><?php echo esc_textarea( $players ); ?></textarea>
				</label>
			</section>
			<?php
		}

		/**
		 * Gets the configured tournament rounds.
		 *
		 * @param int $post_id Tournament post id.
		 *
		 * @return array[]
		 */
		private function get_round_config( $post_id ) {
			$round_config = get_post_meta( $post_id, 'tm_round_config', true );

			if ( is_array( $round_config ) && 0 < count( $round_config ) ) {
				return $round_config;
			}

			return array(
				array(
					'label' => __( 'Round 1', 'turnamentmanager' ),
					'type'  => 'knockout',
				),
			);
		}

		/**
		 * Gets the selected scoring mode.
		 *
		 * @param int $post_id Tournament post id.
		 *
		 * @return string
		 */
		private function get_scoring_mode( $post_id ) {
			$mode = get_post_meta( $post_id, 'tm_scoring_mode', true );
			return 'wins' === $mode ? 'wins' : 'points';
		}

		/**
		 * Gets round match type labels.
		 *
		 * @return string[]
		 */
		private function get_round_match_types() {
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
		 * Gets descriptions for round match types.
		 *
		 * @return string[]
		 */
		private function get_round_match_type_descriptions() {
			return array(
				'knockout'     => __( 'Requires at least 4 teams. Winners advance to the next bracket round.', 'turnamentmanager' ),
				'single_match' => __( 'Requires at least 2 teams. Creates one match between two teams.', 'turnamentmanager' ),
				'round_robin'  => __( 'Requires at least 2 teams. Every team plays every other team once.', 'turnamentmanager' ),
				'swiss'        => __( 'Requires at least 2 teams. Creates one planned pairing round; with an odd number of teams one team has a bye.', 'turnamentmanager' ),
				'league_round' => __( 'Requires at least 2 teams. Creates one rotating league or group matchday; each team plays at most once.', 'turnamentmanager' ),
				'table_cut'    => __( 'Creates no match. The best teams from the current table qualify for the next round.', 'turnamentmanager' ),
			);
		}

		/**
		 * Renders the round configuration editor.
		 *
		 * @param array[] $round_config Round config.
		 * @param int     $post_id Tournament post id.
		 */
		private function render_round_config_editor( $round_config, $post_id = 0 ) {
			$match_types = $this->get_round_match_types();
			$descriptions = $this->get_round_match_type_descriptions();
			$scoring_mode = $post_id ? $this->get_scoring_mode( $post_id ) : 'points';
			?>
			<div class="tm-round-config" data-next-index="<?php echo esc_attr( count( $round_config ) ); ?>">
				<h2><?php esc_html_e( 'Rounds & Match Types', 'turnamentmanager' ); ?></h2>
				<div
					class="tm-round-preset"
					data-complete-league-title="<?php esc_attr_e( 'Every team plays every other team once. The winner is decided by the table.', 'turnamentmanager' ); ?>"
					data-swiss-final-title="<?php esc_attr_e( 'A compact schedule creates a ranking first, then the best two teams play a final.', 'turnamentmanager' ); ?>"
					data-short-league-final-title="<?php esc_attr_e( 'A shorter league phase creates a ranking first, then the best two teams play a final.', 'turnamentmanager' ); ?>"
					data-auto-3="<?php esc_attr_e( 'Recommended for 3 teams: every team plays every other team once in 3 matches. The winner is decided by points.', 'turnamentmanager' ); ?>"
					data-auto-5="<?php esc_attr_e( 'Recommended for 5 teams: three Swiss rounds create a ranking, followed by a final between rank 1 and rank 2.', 'turnamentmanager' ); ?>"
					data-auto-7="<?php esc_attr_e( 'Recommended for 7 teams: four Swiss rounds create a ranking, followed by a final between rank 1 and rank 2.', 'turnamentmanager' ); ?>"
					data-auto-other="<?php esc_attr_e( 'Choose a preset to automatically create sensible rounds for the current number of teams.', 'turnamentmanager' ); ?>"
					data-league-hint="<?php esc_attr_e( 'Complete league: fair, but more matches. Odd team counts include one bye per matchday.', 'turnamentmanager' ); ?>"
					data-swiss-hint="<?php esc_attr_e( 'Swiss system plus final: fewer matches. Teams stay in during Swiss rounds; the final needs a ranking after those rounds.', 'turnamentmanager' ); ?>"
					data-short-hint="<?php esc_attr_e( 'Short league plus final: fewer matchdays than a complete league. Teams stay in during league rounds; the final needs a ranking after those rounds.', 'turnamentmanager' ); ?>"
					data-matchday-label="<?php esc_attr_e( 'Matchday %d', 'turnamentmanager' ); ?>"
					data-round-robin-label="<?php esc_attr_e( 'Round Robin', 'turnamentmanager' ); ?>"
					data-swiss-label="<?php esc_attr_e( 'Swiss Round %d', 'turnamentmanager' ); ?>"
					data-table-cut-label="<?php esc_attr_e( 'Table Selection', 'turnamentmanager' ); ?>"
					data-final-label="<?php esc_attr_e( 'Final', 'turnamentmanager' ); ?>">
					<label>
						<span><?php esc_html_e( 'Schedule Template', 'turnamentmanager' ); ?></span>
						<select class="tm-round-preset-select">
							<option value="auto"><?php esc_html_e( 'Automatically recommended', 'turnamentmanager' ); ?></option>
							<option value="complete_league"><?php esc_html_e( 'Every team plays every other team', 'turnamentmanager' ); ?></option>
							<option value="swiss_final"><?php esc_html_e( 'Swiss system + final', 'turnamentmanager' ); ?></option>
							<option value="short_league_final"><?php esc_html_e( 'Short league + final', 'turnamentmanager' ); ?></option>
						</select>
					</label>
					<div class="tm-round-preset-note" aria-live="polite"></div>
					<button type="button" class="button tm-apply-round-preset"><?php esc_html_e( 'Create Rounds Automatically', 'turnamentmanager' ); ?></button>
				</div>
				<div class="tm-scoring-mode">
					<label>
						<span><?php esc_html_e( 'Table Scoring', 'turnamentmanager' ); ?></span>
						<select name="tm_scoring_mode">
							<option value="points" <?php selected( $scoring_mode, 'points' ); ?>><?php esc_html_e( 'Points: win 3, draw 1', 'turnamentmanager' ); ?></option>
							<option value="wins" <?php selected( $scoring_mode, 'wins' ); ?>><?php esc_html_e( 'Wins only: win 1, draw 0', 'turnamentmanager' ); ?></option>
						</select>
					</label>
					<p class="description"><?php esc_html_e( 'League, group, round robin, and Swiss rounds feed this table. A following final uses rank 1 against rank 2 once all table matches have results.', 'turnamentmanager' ); ?></p>
				</div>
				<div class="tm-round-config-list">
					<?php foreach ( $round_config as $index => $round ) : ?>
						<?php $this->render_round_config_row( $round, intval( $index ), $match_types ); ?>
					<?php endforeach; ?>
				</div>
				<button type="button" class="button tm-add-round"><?php esc_html_e( 'Add Round', 'turnamentmanager' ); ?></button>
				<div class="tm-round-type-info">
					<strong><?php esc_html_e( 'Info about round types:', 'turnamentmanager' ); ?></strong>
					<ul>
						<?php foreach ( $descriptions as $match_type => $description ) : ?>
							<li><strong><?php echo esc_html( $match_types[ $match_type ] ); ?>:</strong> <?php echo esc_html( $description ); ?></li>
						<?php endforeach; ?>
					</ul>
				</div>
				<div
					class="tm-round-preview"
					data-preview-title="<?php esc_attr_e( 'Preview', 'turnamentmanager' ); ?>"
					data-teams-after="<?php esc_attr_e( 'Teams after this round', 'turnamentmanager' ); ?>"
					data-match-label="<?php esc_attr_e( 'Match', 'turnamentmanager' ); ?>"
					data-bye-label="<?php esc_attr_e( 'Bye', 'turnamentmanager' ); ?>"
					data-winner-label="<?php esc_attr_e( 'Winner', 'turnamentmanager' ); ?>"
					data-rank-label="<?php esc_attr_e( 'Rank', 'turnamentmanager' ); ?>"
					data-progress-label="<?php esc_attr_e( 'Tournament progress', 'turnamentmanager' ); ?>"
					data-start-label="<?php esc_attr_e( 'Start', 'turnamentmanager' ); ?>"
					data-teams-label="<?php esc_attr_e( 'Teams', 'turnamentmanager' ); ?>"
					data-warning-label="<?php esc_attr_e( 'Warning', 'turnamentmanager' ); ?>"
					data-too-few-teams="<?php esc_attr_e( 'The next round needs at least %1$s teams, but only %2$s would be available.', 'turnamentmanager' ); ?>"
					data-table-cut-without-table="<?php esc_attr_e( 'Table selection needs at least one league, group, round robin, or Swiss round before it.', 'turnamentmanager' ); ?>"
					data-table-cut-too-many="<?php esc_attr_e( 'Table selection can qualify at most %1$s teams, but %2$s are selected.', 'turnamentmanager' ); ?>"
					data-qualifies-label="<?php esc_attr_e( 'Top %d qualify', 'turnamentmanager' ); ?>"
					data-no-teams="<?php esc_attr_e( 'Add teams to see the round preview.', 'turnamentmanager' ); ?>">
				</div>
				<script type="text/html" class="tm-round-template">
					<?php
					$this->render_round_config_row(
						array(
							'label' => '',
							'type'  => 'single_match',
						),
						'__INDEX__',
						$match_types
					);
					?>
				</script>
			</div>
			<?php
		}

		/**
		 * Renders a single round config row.
		 *
		 * @param array      $round Round config.
		 * @param int|string $index Input index.
		 * @param string[]   $match_types Match type labels.
		 */
		private function render_round_config_row( $round, $index, $match_types ) {
			$label     = isset( $round['label'] ) ? $round['label'] : '';
			$type      = isset( $round['type'] ) && isset( $match_types[ $round['type'] ] ) ? $round['type'] : 'single_match';
			$cut_count = isset( $round['cut_count'] ) ? intval( $round['cut_count'] ) : 2;
			?>
			<div class="tm-round-config-row">
				<label>
					<span><?php esc_html_e( 'Round Name', 'turnamentmanager' ); ?></span>
					<input
						type="text"
						name="round_labels[<?php echo esc_attr( $index ); ?>]"
						value="<?php echo esc_attr( $label ); ?>"
						placeholder="<?php echo esc_attr( sprintf( __( 'Round %d', 'turnamentmanager' ), is_numeric( $index ) ? intval( $index ) + 1 : 1 ) ); ?>">
				</label>
				<label>
					<span><?php esc_html_e( 'Match Type', 'turnamentmanager' ); ?></span>
					<select class="tm-round-type-select" name="round_types[<?php echo esc_attr( $index ); ?>]">
						<?php foreach ( $match_types as $match_type => $match_type_label ) : ?>
							<option value="<?php echo esc_attr( $match_type ); ?>" <?php selected( $type, $match_type ); ?>><?php echo esc_html( $match_type_label ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<label class="tm-round-cut-count">
					<span><?php esc_html_e( 'Qualifiers', 'turnamentmanager' ); ?></span>
					<select name="round_cut_counts[<?php echo esc_attr( $index ); ?>]">
						<option value="2" <?php selected( $cut_count, 2 ); ?>><?php esc_html_e( 'Top 2 qualify', 'turnamentmanager' ); ?></option>
						<option value="4" <?php selected( $cut_count, 4 ); ?>><?php esc_html_e( 'Top 4 qualify', 'turnamentmanager' ); ?></option>
					</select>
				</label>
				<button type="button" class="button-link-delete tm-remove-round"><?php esc_html_e( 'Remove Round', 'turnamentmanager' ); ?></button>
			</div>
			<?php
		}

		/**
		 * Displays the form to seed a tournament.
		 *
		 * @since 1.0.0
		 */
		public function seed_tournament() {
			$id      = isset( $_REQUEST['id'] ) ? intval( wp_unslash( $_REQUEST['id'] ) ) : false;
			$user_id = get_current_user_id();
			$error   = get_transient( "tm_start_tournament_{$id}_{$user_id}" );

			check_admin_referer( 'seed-tournament_' . $id );

			if ( ! $id ) {
				wp_safe_redirect( admin_url( 'edit.php?post_type=tm-tournament' ) );
				exit;
			}

			$seed_notes = $this->seed_tournament_notes();
			$teams      = $this->get_tournament_teams( $id );
			$round_config = $this->get_round_config( $id );

			?>
			<div class="wrap">
				<h1 class="wp-heading-inline"><?php esc_html_e( 'Seed Tournament', 'turnamentmanager' ); ?></h1>
				<hr class="wp-header-end">
				<?php if ( false !== $error ) : ?>
					<?php delete_transient( "tm_start_tournament_{$id}_{$user_id}" ); ?>
					<div class="notice notice-error">
						<p>
							<?php echo esc_html( $error ); ?>
						</p>
					</div>
				<?php endif; ?>
				<form
					id="turnamentmanager-form"
					action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
					<?php $this->render_team_editor( $teams, true ); ?>
					<?php if ( 0 < count( $seed_notes ) ) : ?>
						<p class="description"><?php echo wp_kses_post( implode( ' ', $seed_notes ) ); ?></p>
					<?php endif; ?>
					<?php $this->render_round_config_editor( $round_config, $id ); ?>
					<p>
						<label class="tm-slider rounded">
							<input type="checkbox" id="seeding" name="seeding">
							<span class="tm-toggle"></span>
							<span
								class="tm-text"
								data-checked-text="<?php esc_html_e( 'Randomize competitor seeding on Start.', 'turnamentmanager' ); ?>"
								data-unchecked-text="<?php esc_html_e( 'Do not randomize competitor seeding.', 'turnamentmanager' ); ?>"></span>
						</label>
					</p>
					<p class="submit">
						<input type="hidden" name="id" value="<?php echo intval( $id ); ?>">
						<input type="hidden" name="action" value="start_tournament">
						<input type="hidden" name="competitors" class="tm-competitors-sync-input" value="<?php echo esc_attr( implode( "\n", wp_list_pluck( $teams, 'name' ) ) ); ?>">
						<input
							type="hidden" name="_wpnonce"
							value="<?php echo esc_html( wp_create_nonce( 'start-tournament_' . $id ) ); ?>">
						<input
							type="submit" id="turnamentmanager-submit"
							value="<?php esc_html_e( 'Start', 'turnamentmanager' ); ?>"
							class="button button-primary">
					</p>
				</form>
				<div class="clear"></div>
			</div>
			<?php
		}

		/**
		 * Renders standings for result management.
		 *
		 * @param array $view Built match view.
		 */
		private function render_standings_table( $view ) {
			$standings    = isset( $view['standings'] ) && is_array( $view['standings'] ) ? $view['standings'] : array();
			$scoring_mode = isset( $view['scoring_mode'] ) && 'wins' === $view['scoring_mode'] ? 'wins' : 'points';
			$has_table    = false;
			$show_difference = false;

			foreach ( isset( $view['rounds'] ) && is_array( $view['rounds'] ) ? $view['rounds'] : array() as $round ) {
				if ( isset( $round['type'] ) && in_array( $round['type'], array( 'round_robin', 'swiss', 'league_round' ), true ) ) {
					$has_table = true;
					foreach ( isset( $round['matches'] ) && is_array( $round['matches'] ) ? $round['matches'] : array() as $match ) {
						$scores = Match_Builder::get_match_scores( $match );
						if ( is_numeric( $scores['one'] ) && is_numeric( $scores['two'] ) ) {
							$show_difference = true;
							break 2;
						}
					}
				}
			}

			if ( ! $has_table || 0 === count( $standings ) ) {
				return;
			}
			?>
			<div class="tm-standings-panel">
				<div class="tm-standings-panel-head">
					<h2><?php esc_html_e( 'Table', 'turnamentmanager' ); ?></h2>
					<span><?php echo esc_html( 'wins' === $scoring_mode ? __( 'Scoring: wins', 'turnamentmanager' ) : __( 'Scoring: points', 'turnamentmanager' ) ); ?></span>
				</div>
				<table class="widefat striped tm-standings-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Rank', 'turnamentmanager' ); ?></th>
							<th><?php esc_html_e( 'Team', 'turnamentmanager' ); ?></th>
							<th><?php esc_html_e( 'Played', 'turnamentmanager' ); ?></th>
							<th><?php esc_html_e( 'Wins', 'turnamentmanager' ); ?></th>
							<th><?php esc_html_e( 'Draws', 'turnamentmanager' ); ?></th>
							<th><?php esc_html_e( 'Losses', 'turnamentmanager' ); ?></th>
							<?php if ( $show_difference ) : ?>
								<th><?php esc_html_e( 'Difference', 'turnamentmanager' ); ?></th>
							<?php endif; ?>
							<th><?php esc_html_e( 'Points', 'turnamentmanager' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $standings as $index => $row ) : ?>
							<tr>
								<td><?php echo esc_html( $index + 1 ); ?></td>
								<td><?php echo esc_html( isset( $row['name'] ) ? $row['name'] : '' ); ?></td>
								<td><?php echo esc_html( isset( $row['played'] ) ? $row['played'] : 0 ); ?></td>
								<td><?php echo esc_html( isset( $row['wins'] ) ? $row['wins'] : 0 ); ?></td>
								<td><?php echo esc_html( isset( $row['draws'] ) ? $row['draws'] : 0 ); ?></td>
								<td><?php echo esc_html( isset( $row['losses'] ) ? $row['losses'] : 0 ); ?></td>
								<?php if ( $show_difference ) : ?>
									<td><?php echo esc_html( isset( $row['diff'] ) ? $row['diff'] : 0 ); ?></td>
								<?php endif; ?>
								<td><?php echo esc_html( isset( $row['points'] ) ? $row['points'] : 0 ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
			<?php
		}

		/**
		 * Displays the graphical result manager.
		 *
		 * @since 1.3.2
		 */
		public function manage_tournament_results() {
			$id = isset( $_REQUEST['id'] ) ? intval( wp_unslash( $_REQUEST['id'] ) ) : false;

			check_admin_referer( 'manage-tournament-results_' . $id );

			if ( ! $id || 'tm-tournament' !== get_post_type( $id ) ) {
				wp_safe_redirect( admin_url( 'edit.php?post_type=tm-tournament' ) );
				exit;
			}

			$status     = get_post_meta( $id, 'tm_status', true );
			$match_data = get_post_meta( $id, 'tm_match_data', true );

			?>
			<div class="wrap">
				<h1 class="wp-heading-inline"><?php echo esc_html( sprintf( __( 'Manage Results: %s', 'turnamentmanager' ), get_the_title( $id ) ) ); ?></h1>
				<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=tm-tournament' ) ); ?>" class="page-title-action"><?php esc_html_e( 'Back to Tournaments', 'turnamentmanager' ); ?></a>
				<hr class="wp-header-end">

				<?php if ( ! in_array( $status, array( 'in_progress', 'finished' ), true ) || ! is_array( $match_data ) || ! isset( $match_data['competitors'], $match_data['matches'] ) ) : ?>
					<div class="notice notice-warning">
						<p><?php esc_html_e( 'Start this tournament before managing results.', 'turnamentmanager' ); ?></p>
					</div>
				<?php else : ?>
					<?php
					$view          = Match_Builder::build( $match_data );
					$competitors   = $view['competitors'];
					$matches       = $view['matches'];
					$positions     = $view['positions'];
					$byes_by_round = array();

					foreach ( $view['byes'] as $bye ) {
						$bye_round = isset( $bye['round'] ) ? intval( $bye['round'] ) : 1;
						if ( ! isset( $byes_by_round[ $bye_round ] ) ) {
							$byes_by_round[ $bye_round ] = array();
						}
						$byes_by_round[ $bye_round ][] = $bye;
					}
					?>
					<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" class="tm-results-form">
						<input type="hidden" name="action" value="tm-save-results">
						<input type="hidden" name="id" value="<?php echo intval( $id ); ?>">
						<input type="hidden" name="_wpnonce" value="<?php echo esc_attr( wp_create_nonce( 'tm-save-results_' . $id ) ); ?>">

						<?php $this->render_standings_table( $view ); ?>

						<h2><?php esc_html_e( 'Matches', 'turnamentmanager' ); ?></h2>
						<div class="tm-results-board">
							<?php for ( $round = 1; $round <= intval( $match_data['rounds'] ); $round++ ) : ?>
								<section class="tm-results-round">
									<?php
									$round_label = sprintf( __( 'Round %d', 'turnamentmanager' ), $round );
									foreach ( $positions as $position ) {
										if ( $round === $position['round'] && isset( $position['round_label'] ) ) {
											$round_label = $position['round_label'];
											break;
										}
									}
									?>
									<h2><?php echo esc_html( $round_label ); ?></h2>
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
										$winner_id = isset( $match['winner_id'] ) ? intval( $match['winner_id'] ) : null;
										$scores    = Match_Builder::get_match_scores( $match );
										$one_id    = isset( $match['one_id'] ) ? $match['one_id'] : null;
										$two_id    = isset( $match['two_id'] ) ? $match['two_id'] : null;
										$one_label = isset( $match['one_label'] ) ? $match['one_label'] : __( 'Opponent not decided', 'turnamentmanager' );
										$two_label = isset( $match['two_label'] ) ? $match['two_label'] : __( 'Opponent not decided', 'turnamentmanager' );
										?>
										<div class="tm-result-card">
											<h3><?php echo esc_html( sprintf( __( 'Match %d', 'turnamentmanager' ), $position['match'] ) ); ?></h3>
											<div class="tm-result-competitors">
												<label class="tm-result-option tm-result-option-empty">
													<input
														type="radio"
														name="winners[<?php echo intval( $match_id ); ?>]"
														value=""
														<?php checked( null, $winner_id ); ?>>
													<span><?php esc_html_e( 'No winner yet', 'turnamentmanager' ); ?></span>
												</label>
												<?php foreach ( array( 'one' => $one_id, 'two' => $two_id ) as $side => $competitor_id ) : ?>
													<?php $team_label = 'one' === $side ? $one_label : $two_label; ?>
													<?php if ( null === $competitor_id || ! isset( $competitors[ $competitor_id ] ) ) : ?>
														<div class="tm-result-empty"><?php echo esc_html( $team_label ); ?></div>
													<?php else : ?>
														<div class="tm-result-team-row">
															<label class="tm-result-option">
																<input
																	type="radio"
																	name="winners[<?php echo intval( $match_id ); ?>]"
																	value="<?php echo intval( $competitor_id ); ?>"
																	<?php checked( $winner_id, $competitor_id ); ?>>
																<span><?php echo esc_html( $competitors[ $competitor_id ]['name'] ); ?></span>
															</label>
															<label class="tm-result-team-score">
																<span><?php esc_html_e( 'Result', 'turnamentmanager' ); ?></span>
																<input
																	type="text"
																	name="result_scores[<?php echo intval( $match_id ); ?>][<?php echo esc_attr( $side ); ?>]"
																	value="<?php echo esc_attr( $scores[ $side ] ); ?>"
																	placeholder="0"
																	aria-label="<?php echo esc_attr( sprintf( __( 'Result for %s', 'turnamentmanager' ), $competitors[ $competitor_id ]['name'] ) ); ?>">
															</label>
														</div>
													<?php endif; ?>
												<?php endforeach; ?>
											</div>
										</div>
									<?php endforeach; ?>
									<?php if ( isset( $view['rounds'][ $round ]['type'] ) && 'table_cut' === $view['rounds'][ $round ]['type'] ) : ?>
										<?php
										$selection = isset( $view['rounds'][ $round ]['selection'] ) && is_array( $view['rounds'][ $round ]['selection'] ) ? $view['rounds'][ $round ]['selection'] : array();
										$cut_count = isset( $view['rounds'][ $round ]['cut_count'] ) ? intval( $view['rounds'][ $round ]['cut_count'] ) : count( $selection );
										?>
										<div class="tm-result-card tm-result-selection">
											<h3><?php echo esc_html( sprintf( __( 'Top %d qualify', 'turnamentmanager' ), $cut_count ) ); ?></h3>
											<div class="tm-result-competitors">
												<?php foreach ( $selection as $slot ) : ?>
													<?php
													$slot_label = isset( $slot['label'] ) ? $slot['label'] : __( 'Opponent not decided', 'turnamentmanager' );
													if ( isset( $slot['id'], $competitors[ $slot['id'] ] ) ) {
														$slot_label = $competitors[ $slot['id'] ]['name'];
													}
													?>
													<div class="tm-result-empty"><?php echo esc_html( $slot_label ); ?></div>
												<?php endforeach; ?>
											</div>
										</div>
									<?php endif; ?>
									<?php if ( isset( $byes_by_round[ $round ] ) ) : ?>
										<?php foreach ( $byes_by_round[ $round ] as $bye ) : ?>
											<?php
											$bye_competitor_id = isset( $bye['competitor_id'] ) ? intval( $bye['competitor_id'] ) : null;
											$bye_label = null !== $bye_competitor_id && isset( $competitors[ $bye_competitor_id ] ) ? $competitors[ $bye_competitor_id ]['name'] : ( isset( $bye['label'] ) ? $bye['label'] : __( 'Opponent not decided', 'turnamentmanager' ) );
											?>
											<div class="tm-result-bye">
												<?php echo esc_html( sprintf( __( '%s has a bye', 'turnamentmanager' ), $bye_label ) ); ?>
											</div>
										<?php endforeach; ?>
									<?php endif; ?>
								</section>
							<?php endfor; ?>
						</div>

						<p class="submit">
							<button type="submit" class="button button-primary"><?php esc_html_e( 'Save Results', 'turnamentmanager' ); ?></button>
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

			check_admin_referer( 'tm-save-results_' . $id );

			if ( ! current_user_can( 'manage_tm' ) ) {
				wp_die( esc_html__( 'You do not have permission to manage tournament results.', 'turnamentmanager' ), 403 );
			}

			$match_data = get_post_meta( $id, 'tm_match_data', true );
			if ( 0 >= $id || ! in_array( get_post_meta( $id, 'tm_status', true ), array( 'in_progress', 'finished' ), true ) || ! is_array( $match_data ) || ! isset( $match_data['competitors'], $match_data['matches'] ) ) {
				wp_safe_redirect( admin_url( 'edit.php?post_type=tm-tournament' ) );
				exit;
			}

			$view = Match_Builder::build( $match_data );
			$submitted_result_scores = isset( $_POST['result_scores'] ) && is_array( $_POST['result_scores'] ) ? wp_unslash( $_POST['result_scores'] ) : array();
			$submitted_winners = array();
			if ( isset( $_POST['winners'] ) && is_array( $_POST['winners'] ) ) {
				foreach ( wp_unslash( $_POST['winners'] ) as $match_id => $winner_id ) {
					$submitted_winners[ intval( $match_id ) ] = '' === $winner_id ? null : intval( $winner_id );
				}
			}

			$rebuilt_matches = array();
			foreach ( $view['matches'] as $match_id => $match ) {
				$match_id  = intval( $match_id );
				$one_id    = isset( $match['one_id'] ) ? $match['one_id'] : null;
				$two_id    = isset( $match['two_id'] ) ? $match['two_id'] : null;
				$winner_id = isset( $submitted_winners[ $match_id ] ) ? $submitted_winners[ $match_id ] : null;
				$score_one = '';
				$score_two = '';

				if ( isset( $submitted_result_scores[ $match_id ] ) && is_array( $submitted_result_scores[ $match_id ] ) ) {
					$score_one = isset( $submitted_result_scores[ $match_id ]['one'] ) ? trim( sanitize_text_field( $submitted_result_scores[ $match_id ]['one'] ) ) : '';
					$score_two = isset( $submitted_result_scores[ $match_id ]['two'] ) ? trim( sanitize_text_field( $submitted_result_scores[ $match_id ]['two'] ) ) : '';
				}

				unset( $match['winner_id'], $match['result'], $match['result_one'], $match['result_two'] );

				if ( '' !== $score_one || '' !== $score_two ) {
					$match['result']     = $score_one . '-' . $score_two;
					$match['result_one'] = $score_one;
					$match['result_two'] = $score_two;
				}

				if ( null !== $winner_id && in_array( $winner_id, array( $one_id, $two_id ), true ) ) {
					$match['winner_id'] = $winner_id;
				}

				$rebuilt_matches[ $match_id ] = $match;
			}

			$match_data['matches'] = array_values( $rebuilt_matches );
			$match_data['byes']    = $view['byes'];
			update_post_meta( $id, 'tm_match_data', $match_data );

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
			<h2><?php esc_html_e( 'License', 'turnamentmanager' ); ?></h2>
			<p><?php esc_html_e( 'A license provides access to extension automatic updates and premium support.', 'turnamentmanager' ); ?></p>
			<?php

			//phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$response_key = isset( $_GET['license_key'] ) ? sanitize_text_field( wp_unslash( $_GET['license_key'] ) ) : '';

			//phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$response = isset( $_GET['response'] ) ? sanitize_text_field( wp_unslash( $_GET['response'] ) ) : '';

			$license_key     = tm_get_option( 'license_key', $response_key );
			$license_status  = tm_get_option( 'license_status', '' );
			$license_expires = tm_get_option( 'license_expires', '' );

			if ( 'valid' === $license_status ) :
				?>
				<style type="text/css">
					dl.tm-license-data {
						display: grid;
						grid-template-columns: 50% 50%;
					}

					dl.tm-license-data dt {
						font-weight: bold;
					}
				</style>
				<dl class="tm-license-data">
					<dt><?php esc_html_e( 'License Key', 'turnamentmanager' ); ?></dt>
					<dd><?php echo esc_html( $license_key ); ?></dd>
					<dt><?php esc_html_e( 'Status', 'turnamentmanager' ); ?></dt>
					<dd><?php echo esc_html( ucwords( $license_status ) ); ?></dd>
					<?php if ( 0 < strlen( $license_expires ) ) : ?>
						<dt><?php esc_html_e( 'Expires', 'turnamentmanager' ); ?></dt>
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
					class="tm-license-form" action="<?php echo esc_attr( admin_url( 'admin-post.php' ) ); ?>"
					method="post">
					<table class="form-table" role="presentation">
						<tr class="form-field">
							<th scope="row">
								<label for="license_key"><?php esc_html_e( 'License Key', 'turnamentmanager' ); ?></label>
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
						<input type="hidden" name="action" value="tm-activate-license"/>
						<input
							type="hidden" name="_wpnonce"
							value="<?php echo esc_attr( wp_create_nonce( 'tm-activate-license' ) ); ?>"/>
						<input
							type="submit" value="<?php esc_html_e( 'Activate', 'turnamentmanager' ); ?>"
							class="button button-primary" id="tm-activate-button"/>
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

			$settings = tm_get_options();

			?>
			<form
				class="tm-settings-form" action="<?php echo esc_html( admin_url( 'admin-post.php' ) ); ?>"
				method="post">
				<h2 class="title"><?php esc_html_e( 'Bracket Colors', 'turnamentmanager' ); ?></h2>
				<p><?php esc_html_e( 'Modify the colors used for tournament brackets.', 'turnamentmanager' ); ?></p>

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
					<input type="hidden" name="action" value="tm-save-settings"/>
					<input
						type="hidden" name="_wpnonce"
						value="<?php echo esc_attr( wp_create_nonce( 'tm-save-settings' ) ); ?>"/>
					<input
						type="submit" value="<?php esc_html_e( 'Save', 'turnamentmanager' ); ?>"
						class="button button-primary" id="tm-save-button"/>
					<input
						type="reset" value="<?php esc_html_e( 'Cancel', 'turnamentmanager' ); ?>"
						class="button button-default" id="tm-cancel-button"/>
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
					'title'  => esc_html__( 'Appearance', 'turnamentmanager' ),
					'render' => array( $this, 'appearance_settings_screen' ),
				),
			);

			if ( defined( 'TM_EXTENSIONS_ENABLED' ) && TM_EXTENSIONS_ENABLED ) {
				$settings_screens = array_merge(
					$settings_screens,
					array(
						'license' => array(
							'title'  => esc_html__( 'License', 'turnamentmanager' ),
							'render' => array( $this, 'license_settings_screen' ),
						),
					)
				);
			}

			?>
			<style type="text/css">
				.tm-settings-form .form-field input, .tm-settings-form .form-field select, .tm-settings-form .form-field textarea {
					width: 25em;
				}

				@media screen and (max-width: 782px) {
					.tm-settings-form .form-field input, .tm-settings-form .form-field select, .tm-settings-form .form-field textarea {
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
				<h1 class="wp-heading-inline"><?php esc_html_e( 'Settings', 'turnamentmanager' ); ?></h1>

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

			wp_register_script( 'tm-settings-page', plugins_url( '../../js/admin.js', __FILE__ ), array(), TURNAMENTMANAGER_VERSION, true );
			wp_enqueue_script( 'tm-settings-page' );
		}

		/**
		 * Displays the extensions page.
		 *
		 * @since 1.2.0
		 */
		public function extensions() {
			$license_status = tm_get_option( 'license_status', '' );

			$arguments     = array(
				'method'  => 'POST',
				'headers' => tm_get_api_headers(),
				'timeout' => 5,
			);
			$response      = wp_remote_post( tm_api_address( 'extensions' ), $arguments );
			$response_code = wp_remote_retrieve_response_code( $response );

			$extensions = null;
			if ( 200 === intval( $response_code ) ) {
				$extensions = json_decode( wp_remote_retrieve_body( $response ) );
			}

			?>
			<div class="wrap">
				<?php /* translators: First parameter is always TurnamentManager */ ?>
				<h1 class="wp-heading-inline"><?php printf( esc_html__( '%s Extensions', 'turnamentmanager' ), 'TurnamentManager' ); ?></h1>
				<?php if ( 'valid' !== $license_status ) : ?>
					<div class="notice notice-info">
						<p>
							<?php esc_html_e( 'Please purchase a TurnamentManager license to get access to extension automatic updates and premium support.', 'turnamentmanager' ); ?>
						</p>
					</div>
				<?php endif; ?>
				<?php if ( is_null( $extensions ) || is_null( $extensions ) ) : ?>
					<p>
						<?php esc_html_e( 'There was an issue retrieving TurnamentManager extensions.', 'turnamentmanager' ); ?>
						<?php /* translators: First and second parameters are HTML anchor elements. */ ?>
						<?php printf( esc_html__( 'Please visit the TurnamentManager %1$sextensions%2$s page directly to see a list of extensions.', 'turnamentmanager' ), '<a href="https://github.com/dersimoezdag/tournament-manager" target="_blank">', '</a>' ); ?>
					</p>
				<?php else : ?>
					<style type="text/css">
						.tm-admin-extensions {
							display: grid;
							grid-template-columns: 1fr 1fr 1fr 1fr;
							row-gap: 20px;
							column-gap: 20px;
						}

						.tm-admin-extension-card {
							display: inline-block;
							border: 1px solid #ccc;
							border-radius: 3px;
							background-color: #fff;
							position: relative;
							height: 250px
						}

						.tm-admin-extension-card-body {
							padding: 10px;

						}

						.tm-admin-extension-card-footer {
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
					<div class="tm-admin-extensions">
						<?php foreach ( $extensions as $add_on ) : ?>
							<div class="tm-admin-extension-card">
								<div class="tm-admin-extension-card-body">
									<h3><?php echo esc_html( $add_on->title ); ?></h3>
									<p><?php echo esc_html( $add_on->summary ); ?></p>
								</div>
								<div class="tm-admin-extension-card-footer">
									<a
										class="button button-primary"
										href="<?php echo esc_attr( $add_on->url ); ?>"><?php esc_html_e( 'Get This Extension', 'turnamentmanager' ); ?></a>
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
					'text'          => esc_html__( 'Round Header Color', 'turnamentmanager' ),
					'description'   => esc_html__( 'The round header font color.', 'turnamentmanager' ),
					'default_color' => '#ffffff',
				),
				'round_background_color'       => array(
					'text'          => esc_html__( 'Round Background Color', 'turnamentmanager' ),
					'description'   => esc_html__( 'The round header background color.', 'turnamentmanager' ),
					'default_color' => '#547abe',
				),
				'match_color'                  => array(
					'text'          => esc_html__( 'Match Color', 'turnamentmanager' ),
					'description'   => esc_html__( 'The match font color.', 'turnamentmanager' ),
					'default_color' => '#ffffff',
				),
				'match_background_color'       => array(
					'text'          => esc_html__( 'Match Background Color', 'turnamentmanager' ),
					'description'   => esc_html__( 'The match background color.', 'turnamentmanager' ),
					'default_color' => '#000000',
				),
				'match_hover_color'            => array(
					'text'          => esc_html__( 'Match Hover Color', 'turnamentmanager' ),
					'description'   => esc_html__( 'The match font color when the cursor hovers over the match.', 'turnamentmanager' ),
					'default_color' => '#ffffff',
				),
				'match_background_hover_color' => array(
					'text'          => esc_html__( 'Match Background Hover Color', 'turnamentmanager' ),
					'description'   => esc_html__( 'The match background color when the cursor hovers over the match.', 'turnamentmanager' ),
					'default_color' => '#6b6b6b',
				),
				'progress_color'               => array(
					'text'          => esc_html__( 'Progress Bar Color', 'turnamentmanager' ),
					'description'   => esc_html__( 'The progress bar color.', 'turnamentmanager' ),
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
			wp_nonce_field( 'tm_save_competitors_data', 'tm_competitors_nonce' );
			wp_nonce_field( 'tm_save_team_data', 'tm_team_nonce' );

			$teams      = $this->get_tournament_teams( $post->ID );
			$status     = get_post_meta( $post->ID, 'tm_status', true );
			$seed_notes = $this->seed_tournament_notes();
			?>
			<div class="tm-meta-box-content">
				<?php $this->render_team_editor( $teams, 'open' === $status ); ?>
				<?php if ( 0 < count( $seed_notes ) ) : ?>
					<p class="description"><?php echo wp_kses_post( implode( ' ', $seed_notes ) ); ?></p>
				<?php endif; ?>
			</div>
			<?php
		}

		/**
		 * Renders the team editor directly on the tournament edit screen.
		 *
		 * @param WP_Post $post Post object.
		 *
		 * @since 1.3.2
		 */
		public function render_tournament_teams_panel( $post ) {
			if ( ! is_object( $post ) || 'tm-tournament' !== $post->post_type ) {
				return;
			}

			wp_nonce_field( 'tm_save_competitors_data', 'tm_competitors_nonce' );
			wp_nonce_field( 'tm_save_team_data', 'tm_team_nonce' );

			$teams      = $this->get_tournament_teams( $post->ID );
			$status     = get_post_meta( $post->ID, 'tm_status', true );
			$seed_notes = $this->seed_tournament_notes();
			$round_config = $this->get_round_config( $post->ID );
			?>
			<div class="tm-team-editor-panel">
				<?php $this->render_team_editor( $teams, 'open' === $status ); ?>
				<?php if ( 0 < count( $seed_notes ) ) : ?>
					<p class="description"><?php echo wp_kses_post( implode( ' ', $seed_notes ) ); ?></p>
				<?php endif; ?>
				<?php if ( 'open' === $status ) : ?>
					<?php $this->render_round_config_editor( $round_config, $post->ID ); ?>
				<?php endif; ?>
			</div>
			<?php
		}

		/**
		 * Renders team logo and player fields for a tournament.
		 *
		 * @param WP_Post $post Post object.
		 *
		 * @since 1.3.2
		 */
		public function render_tournament_teams_meta_box( $post ) {
			wp_nonce_field( 'tm_save_team_data', 'tm_team_nonce' );

			$match_data = get_post_meta( $post->ID, 'tm_match_data', true );
			if ( ! is_array( $match_data ) || ! isset( $match_data['competitors'] ) || ! is_array( $match_data['competitors'] ) ) {
				?>
				<p><?php esc_html_e( 'Start this tournament before editing teams.', 'turnamentmanager' ); ?></p>
				<?php
				return;
			}
			?>
			<div class="tm-team-editor-grid">
				<?php foreach ( $match_data['competitors'] as $competitor ) : ?>
					<?php
					$competitor_id = isset( $competitor['id'] ) ? intval( $competitor['id'] ) : 0;
					$players       = isset( $competitor['players'] ) ? $competitor['players'] : '';
					$logo_id       = isset( $competitor['logo_id'] ) ? intval( $competitor['logo_id'] ) : 0;
					$logo_src      = $logo_id ? wp_get_attachment_image_url( $logo_id, 'thumbnail' ) : '';
					?>
					<section class="tm-team-card">
						<h3><?php echo esc_html( $competitor['name'] ); ?></h3>
						<div class="tm-team-logo-control">
							<div class="tm-team-logo-preview">
								<?php if ( $logo_src ) : ?>
									<img src="<?php echo esc_url( $logo_src ); ?>" alt="">
								<?php endif; ?>
							</div>
							<input
								type="hidden"
								class="tm-team-logo-id"
								name="team_logos[<?php echo intval( $competitor_id ); ?>]"
								value="<?php echo intval( $logo_id ); ?>">
							<button type="button" class="button tm-select-team-logo"><?php esc_html_e( 'Select Logo', 'turnamentmanager' ); ?></button>
							<button type="button" class="button tm-remove-team-logo"><?php esc_html_e( 'Remove Logo', 'turnamentmanager' ); ?></button>
						</div>
						<label class="tm-team-players">
							<span><?php esc_html_e( 'Players', 'turnamentmanager' ); ?></span>
							<textarea
								name="team_players[<?php echo intval( $competitor_id ); ?>]"
								rows="4"
								placeholder="<?php esc_attr_e( 'Optional, one player per line.', 'turnamentmanager' ); ?>"><?php echo esc_textarea( $players ); ?></textarea>
						</label>
					</section>
				<?php endforeach; ?>
			</div>
			<?php
		}

		/**
		 * Saves team logo and player fields from the tournament edit screen.
		 *
		 * @param int $post_id Post id.
		 *
		 * @since 1.3.2
		 */
		public function save_team_meta( $post_id ) {
			$is_auto_save   = wp_is_post_autosave( $post_id );
			$is_revision    = wp_is_post_revision( $post_id );
			$is_valid_nonce = isset( $_POST['tm_team_nonce'] ) && wp_verify_nonce( sanitize_key( $_POST['tm_team_nonce'] ), 'tm_save_team_data' );

			if ( $is_auto_save || $is_revision || ! $is_valid_nonce || ! current_user_can( 'manage_tm' ) ) {
				return;
			}

			$submitted_names   = isset( $_POST['team_names'] ) && is_array( $_POST['team_names'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['team_names'] ) ) : array();
			$submitted_players = isset( $_POST['team_players'] ) && is_array( $_POST['team_players'] ) ? array_map( 'sanitize_textarea_field', wp_unslash( $_POST['team_players'] ) ) : array();
			$submitted_logos   = isset( $_POST['team_logos'] ) && is_array( $_POST['team_logos'] ) ? array_map( 'intval', wp_unslash( $_POST['team_logos'] ) ) : array();
			$match_data        = get_post_meta( $post_id, 'tm_match_data', true );

			if ( ! is_array( $match_data ) || ! isset( $match_data['competitors'] ) || ! is_array( $match_data['competitors'] ) ) {
				$teams = array();

				foreach ( $submitted_names as $team_id => $team_name ) {
					$team_name = trim( $team_name );

					if ( '' === $team_name ) {
						continue;
					}

					$team = array(
						'id'   => count( $teams ),
						'name' => $team_name,
					);

					if ( isset( $submitted_players[ $team_id ] ) && '' !== trim( $submitted_players[ $team_id ] ) ) {
						$team['players'] = $submitted_players[ $team_id ];
					}

					if ( isset( $submitted_logos[ $team_id ] ) && 0 < intval( $submitted_logos[ $team_id ] ) ) {
						$team['logo_id'] = intval( $submitted_logos[ $team_id ] );
					}

					$teams[] = $team;
				}

				update_post_meta( $post_id, 'tm_team_data', $teams );
				return;
			}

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

			update_post_meta( $post_id, 'tm_match_data', $match_data );
		}

		/**
		 * Saves the round configuration from the tournament edit screen.
		 *
		 * @param int $post_id Post id.
		 */
		public function save_round_config_meta( $post_id ) {
			$is_auto_save   = wp_is_post_autosave( $post_id );
			$is_revision    = wp_is_post_revision( $post_id );
			$is_valid_nonce = isset( $_POST['tm_team_nonce'] ) && wp_verify_nonce( sanitize_key( $_POST['tm_team_nonce'] ), 'tm_save_team_data' );

			if ( $is_auto_save || $is_revision || ! $is_valid_nonce || ! current_user_can( 'manage_tm' ) ) {
				return;
			}

			$this->save_round_config_from_request( $post_id );
		}

		/**
		 * Saves round configuration from request data.
		 *
		 * @param int $post_id Post id.
		 */
		private function save_round_config_from_request( $post_id ) {
			if ( isset( $_POST['tm_scoring_mode'] ) ) {
				$scoring_mode = sanitize_key( wp_unslash( $_POST['tm_scoring_mode'] ) );
				update_post_meta( $post_id, 'tm_scoring_mode', 'wins' === $scoring_mode ? 'wins' : 'points' );
			}

			if ( ! isset( $_POST['round_types'] ) || ! is_array( $_POST['round_types'] ) ) {
				return;
			}

			$match_types = $this->get_round_match_types();
			$labels      = isset( $_POST['round_labels'] ) && is_array( $_POST['round_labels'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['round_labels'] ) ) : array();
			$types       = array_map( 'sanitize_key', wp_unslash( $_POST['round_types'] ) );
			$cut_counts  = isset( $_POST['round_cut_counts'] ) && is_array( $_POST['round_cut_counts'] ) ? array_map( 'intval', wp_unslash( $_POST['round_cut_counts'] ) ) : array();
			$config      = array();

			foreach ( $types as $index => $type ) {
				if ( ! isset( $match_types[ $type ] ) ) {
					continue;
				}

				$label = isset( $labels[ $index ] ) ? trim( $labels[ $index ] ) : '';
				if ( '' === $label ) {
					$label = sprintf( __( 'Round %d', 'turnamentmanager' ), count( $config ) + 1 );
				}

				$round_config = array(
					'label' => $label,
					'type'  => $type,
				);

				if ( 'table_cut' === $type ) {
					$cut_count = isset( $cut_counts[ $index ] ) ? intval( $cut_counts[ $index ] ) : 2;
					$round_config['cut_count'] = in_array( $cut_count, array( 2, 4 ), true ) ? $cut_count : 2;
				}

				$config[] = $round_config;
			}

			if ( 0 === count( $config ) ) {
				$config[] = array(
					'label' => __( 'Round 1', 'turnamentmanager' ),
					'type'  => 'single_match',
				);
			}

			update_post_meta( $post_id, 'tm_round_config', $config );
		}

		/**
		 * Filters the list of available list table views for the tm-tournament post type.
		 *
		 * @param string[] $views An array of available list table views.
		 *
		 * @return array
		 * @since 1.0.0
		 */
		public function edit_view_filter( $views ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$status_filter = isset( $_GET['tm_status_filter'] ) ? sanitize_text_field( wp_unslash( $_GET['tm_status_filter'] ) ) : false;

			$filters_to_check = array(
				'open'        => esc_html__( 'Open', 'turnamentmanager' ),
				'in_progress' => esc_html__( 'In Progress', 'turnamentmanager' ),
				'finished'    => esc_html__( 'Finished', 'turnamentmanager' ),
			);

			array_walk(
				$filters_to_check,
				function ( &$value, $key ) use ( $status_filter ) {
					$query = new \WP_Query(
						array(
							'post_type'  => 'tm-tournament',
							// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
							'meta_key'   => 'tm_status',
							// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
							'meta_value' => $key,
						)
					);

					$url   = admin_url( 'edit.php?post_type=tm-tournament&tm_status_filter=' . $key );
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

			$columns['tm_status'] = 'status';

			return $columns;
		}

		/**
		 * Displays the value of the `tm_status` column for a post.
		 *
		 * @param string  $column Name of column.
		 * @param integer $post_id Id of the given post.
		 *
		 * @since 1.0.0
		 */
		public function columns_values( $column, $post_id ) {
			switch ( $column ) {
				case 'tm_status':
					echo esc_html( ucwords( str_replace( '_', ' ', get_post_meta( $post_id, $column, true ) ) ) );
					break;
				case 'tm_shortcode':
					echo '<span class="tm-shortcode tm-tooltip" title="' . esc_html__( 'Click to copy shortcode.', 'turnamentmanager' ) . '"><span class="tm-tooltip-text">' . esc_html__( 'Copied!', 'turnamentmanager' ) . '</span>[turnamentmanager tournament_id="' . intval( $post_id ) . '"]</span><br>';
					echo '<span class="tm-shortcode tm-tooltip" title="' . esc_html__( 'Click to copy shortcode.', 'turnamentmanager' ) . '"><span class="tm-tooltip-text">' . esc_html__( 'Copied!', 'turnamentmanager' ) . '</span>[turnamentmanager-match-list tournament_id="' . intval( $post_id ) . '"]</span><br>';
					echo '<span class="tm-shortcode tm-tooltip" title="' . esc_html__( 'Click to copy shortcode.', 'turnamentmanager' ) . '"><span class="tm-tooltip-text">' . esc_html__( 'Copied!', 'turnamentmanager' ) . '</span>[turnamentmanager-teams tournament_id="' . intval( $post_id ) . '"]</span>';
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
					'tm_status'    => esc_html__( 'Status', 'turnamentmanager' ),
					'tm_shortcode' => esc_html__( 'Shortcodes', 'turnamentmanager' ),
				)
			);
		}

		/**
		 * Sets the actions available for a `tm-tournament` post type.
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

			if ( 'tm-tournament' === $post_type ) {
				$status = get_post_meta( $post_id, 'tm_status', true );

				if ( ! current_user_can( 'manage_tm' ) ) {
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
					'start'  => '<a href="' . admin_url( 'admin.php?page=seed_tournament&id=' . $post_id . '&_wpnonce=' . wp_create_nonce( 'seed-tournament_' . $post_id ) ) . '">' . esc_html__( 'Start', 'turnamentmanager' ) . '</a>',
					'manage_results' => '<a href="' . admin_url( 'admin.php?page=manage_tournament_results&id=' . $post_id . '&_wpnonce=' . wp_create_nonce( 'manage-tournament-results_' . $post_id ) ) . '">' . esc_html__( 'Manage Results', 'turnamentmanager' ) . '</a>',
					'reset'  => '<a href="' . admin_url( 'admin-post.php?action=reset_tournament&id=' . $post_id . '&_wpnonce=' . wp_create_nonce( 'reset-tournament_' . $post_id ) ) . '">' . esc_html__( 'Reset', 'turnamentmanager' ) . '</a>',
					'finish' => '<a href="' . admin_url( 'admin-post.php?action=finish_tournament&id=' . $post_id . '&_wpnonce=' . wp_create_nonce( 'finish-tournament_' . $post_id ) ) . '">' . esc_html__( 'Finish', 'turnamentmanager' ) . '</a>',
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
		 * Defines how to sort `tm-tournament` post-types by the `tm_status` field.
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

			if ( 'tm_status' === $orderby ) {
				$query->set( 'meta_key', 'tm_status' );
				$query->set( 'orderby', 'meta_value' );
			}

			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$status_filter = isset( $_GET['tm_status_filter'] ) ? sanitize_text_field( wp_unslash( $_GET['tm_status_filter'] ) ) : false;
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
		private function tm_check_for_plugin_update( $checked_data ) {
			global $wp_version;

			// Comment out these two lines during testing.
			if ( empty( $checked_data->checked ) ) {
				return $checked_data;
			}

			$license_status = tm_get_option( 'license_status', '' );

			if ( 'valid' === $license_status ) {
				$plugins = apply_filters( 'tm_filter_plugin_update_list', array() );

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
					'license' => tm_get_option( 'license_key', '' ),
					'plugins' => $plugins,
				);

				$arguments = array(
					'headers'    => tm_get_api_headers(),
					'timeout'    => 5,
					'user-agent' => 'WordPress/' . $wp_version . '; ' . get_bloginfo( 'url' ),
					'body'       => wp_json_encode( $body ),
				);

				// Start checking for an update.
				$response      = wp_remote_post( tm_api_address( 'update_check' ), $arguments );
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
		private function tm_plugin_api_call( $result, $action, $args ) {
			global $api_url, $wp_version;

			$plugins = apply_filters( 'tm_filter_plugin_update_list', array() );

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
