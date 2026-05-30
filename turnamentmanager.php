<?php
/**
 * TurnamentManager
 *
 * @package   TurnamentManager
 * @author    TurnamentManager
 * @copyright 2025 MessyHair, LLC
 * @license   GPL-2.0+
 *
 * @wordpress-plugin
 * Plugin Name: TurnamentManager
 * Plugin URI: https://www.simpletournamentbrackets.com/
 * Description: Manage tournaments with a simple easy-to-use interface on your website.
 * Version: 1.3.1
 * Author: TurnamentManager
 * Author URI: https://www.simpletournamentbrackets.com
 * License: Free
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

if ( ! defined( 'SIMPLE_TOURNAMENT_BRACKETS_VERSION' ) ) {
	define( 'SIMPLE_TOURNAMENT_BRACKETS_VERSION', '1.3.1' );
}

if ( ! defined( '__STBPATH' ) ) {
	define( '__STBPATH', plugin_dir_path( __FILE__ ) );
}

if ( ! defined( 'STB_API_VERSION' ) ) {
	define( 'STB_API_VERSION', '4.5.0' );
}

if ( ! defined( 'STB_API' ) ) {
	define( 'STB_API', 'https://www.simpletournamentbrackets.com/api' );
}

if ( ! defined( 'STB_EXTENSIONS_ENABLED' ) ) {
	define( 'STB_EXTENSIONS_ENABLED', false );
}

if ( ! function_exists( 'simple_tournament_brackets_include_dependencies' ) ) {
	/**
	 * Include necessary dependencies.
	 *
	 * @since 1.0.0
	 */
	function simple_tournament_brackets_include_dependencies() {
		if ( is_admin() ) {
			require_once __STBPATH . 'includes/classes/class-admin.php';
			require_once __STBPATH . 'includes/validations/class-validation.php';
			require_once __STBPATH . 'includes/validations/class-competitor-count.php';
			require_once __STBPATH . 'includes/validations/class-unique-competitors.php';
		}
		require_once __STBPATH . 'includes/classes/class-shortcodes.php';
	}
}
add_action( 'init', 'simple_tournament_brackets_include_dependencies' );

require_once __STBPATH . 'includes/classes/class-initialize.php';

if ( ! function_exists( 'simple_tournament_brackets_activate' ) ) {
	/**
	 * Adds the manage_stb capability to the administrator role on activation.
	 *
	 * @since 1.3.0
	 */
	function simple_tournament_brackets_activate() {
		$admin_role = get_role( 'administrator' );
		if ( $admin_role ) {
			$admin_role->add_cap( 'manage_stb' );
		}
	}

	register_activation_hook( __FILE__, 'simple_tournament_brackets_activate' );
}

if ( ! function_exists( 'simple_tournament_brackets_deactivate' ) ) {
	/**
	 * Removes the manage_stb capability from the administrator role on deactivation.
	 *
	 * @since 1.3.0
	 */
	function simple_tournament_brackets_deactivate() {
		$admin_role = get_role( 'administrator' );
		if ( $admin_role ) {
			$admin_role->remove_cap( 'manage_stb' );
		}
	}

	register_deactivation_hook( __FILE__, 'simple_tournament_brackets_deactivate' );
}

if ( ! function_exists( 'simple_tournament_brackets_upgrade' ) ) {
	/**
	 * Handles upgrade routines when the plugin version changes.
	 *
	 * @since 1.3.0
	 */
	function simple_tournament_brackets_upgrade() {
		$raw            = get_option( 'stb_options', array() );
		$stored_version = isset( $raw['version'] ) ? $raw['version'] : '0';

		if ( version_compare( $stored_version, '1.3.0', '<' ) ) {
			$admin_role = get_role( 'administrator' );
			if ( $admin_role ) {
				$admin_role->add_cap( 'manage_stb' );
			}
		}

		if ( version_compare( $stored_version, SIMPLE_TOURNAMENT_BRACKETS_VERSION, '<' ) ) {
			stb_update_option( 'version', SIMPLE_TOURNAMENT_BRACKETS_VERSION );
		}
	}

	add_action( 'admin_init', 'simple_tournament_brackets_upgrade' );
}

/*
The functions below here are simple helper functions.
*/
if ( ! function_exists( 'array_insert' ) ) {
	/**
	 * Inserts an associative array item at a given position.
	 *
	 * @since 1.0.0
	 *
	 * @param array   $array Original array to modify.
	 * @param integer $index Where to insert the new array item.
	 * @param array   $insert New array item to insert at the given position.
	 *
	 * @return array Returns array with associated item insert in the correct position.
	 */
	function array_insert( $array, $index, $insert ) { // phpcs:ignore Universal.NamingConventions.NoReservedKeywordParameterNames.arrayFound
		return array_slice( $array, 0, $index, true ) +
			$insert +
			array_slice( $array, $index, count( $array ) - $index, true );
	}
}

if ( ! function_exists( 'array_keys_exist' ) ) {
	/**
	 * Verifies the keys exist in the given array.
	 *
	 * @since 1.0.0
	 *
	 * @param string[] $keys Array of keys to verify.
	 * @param array    $array Array to search.
	 *
	 * @return bool True if all keys exist, false otherwise.
	 */
	function array_keys_exist( $keys, $array ) { // phpcs:ignore Universal.NamingConventions.NoReservedKeywordParameterNames.arrayFound
		return count( array_intersect_key( array_flip( $keys ), $array ) ) === count( $keys );
	}
}

if ( ! function_exists( 'stb_api_address' ) ) {
	/**
	 * Returns the API url for a given path.
	 *
	 * @since 1.2.0
	 *
	 * @param string $path The path to return.
	 * @param string $version A specific version of the API. Defaults to latest.
	 *
	 * @return string
	 */
	function stb_api_address( $path = '', $version = '' ) {
		if ( 0 === strlen( $version ) ) {
			$version = STB_API_VERSION;
		}

		return STB_API . '/sem.php?action=' . $path;
	}
}

if ( ! function_exists( 'stb_get_default_options' ) ) {
	/**
	 * Returns the default options for TurnamentManager.
	 *
	 * @since 1.2.0
	 *
	 * @return array Array of options.
	 */
	function stb_get_default_options() {
		return apply_filters(
			'stb_default_options',
			array(
				'round_header_color'           => '#ffffff',
				'round_background_color'       => '#547abe',
				'match_color'                  => '#ffffff',
				'match_background_color'       => '#000000',
				'match_hover_color'            => '#ffffff',
				'match_background_hover_color' => '#6b6b6b',
				'progress_color'               => '#ff4200',
				'version'                      => SIMPLE_TOURNAMENT_BRACKETS_VERSION,
			)
		);
	}
}

if ( ! function_exists( 'stb_get_options' ) ) {
	/**
	 * Retrieves an array of TurnamentManager options.
	 *
	 * @since 1.2.0
	 *
	 * @return array An array of options.
	 */
	function stb_get_options() {
		$options        = stb_get_default_options();
		$stored_options = get_option( 'stb_options' );

		if ( false === $stored_options ) {
			$stored_options = get_option( 'simple_tournament_brackets_options' );
		}

		if ( is_array( $stored_options ) ) {
			$options = array_merge( $options, $stored_options );
		}

		return $options;
	}
}

if ( ! function_exists( 'stb_get_option' ) ) {
	/**
	 * Retrieves a TurnamentManager option value by option name.
	 *
	 * @since 1.2.0
	 *
	 * @param string $option The option name.
	 * @param mixed  $default_value The default value to return.
	 *
	 * @return mixed The option value.
	 */
	function stb_get_option( $option, $default_value = false ) {
		$options = stb_get_options();

		return isset( $options[ $option ] ) ? $options[ $option ] : $default_value;
	}
}

if ( ! function_exists( 'stb_update_option' ) ) {
	/**
	 * Updates a single TurnamentManager option.
	 *
	 * @since 1.2.0
	 *
	 * @param string $option The option name.
	 * @param mixed  $value The value to set.
	 */
	function stb_update_option( $option, $value ) {
		$options = stb_get_options();

		$options[ $option ] = $value;

		$options = apply_filters( 'stb_save_options', $options );
		update_option( 'stb_options', $options );
	}
}

if ( ! function_exists( 'stb_verify_plugin_dependencies' ) ) {
	/**
	 * Verifies a plugin meets the necessary dependencies to activate.
	 *
	 * @since 1.2.0
	 *
	 * @param array $dependencies Array of dependencies to verify.
	 */
	function stb_verify_plugin_dependencies( $dependencies ) {
		$errors = array();

		foreach ( $dependencies as $dependency => $requirements ) {
			if ( is_array( $requirements ) ) {
				$plugin_name      = $requirements['plugin_name'];
				$requires_version = $requirements['requires_version'];
			} else {
				$plugin_name      = $dependency;
				$requires_version = $requirements;
			}
			$path = WP_PLUGIN_DIR . DIRECTORY_SEPARATOR . $dependency;
			if ( file_exists( $path ) ) {
				$data   = get_plugin_data( $path );
				$failed = ! version_compare( $data['Version'], $requires_version, '>=' );
				if ( $failed ) {
					$errors[] = array(
						'plugin_name'      => $data['Name'],
						'requires_version' => $requires_version,
						'found_version'    => $data['Version'],
					);
				}
			} else {
				$errors[] = array(
					'plugin_name'      => $plugin_name,
					'requires_version' => $requires_version,
					'missing'          => true,
				);
			}
		}

		return ( 0 < count( $errors ) ) ? $errors : false;
	}
}

/**
 * Display dependency error notice.
 *
 * @since 1.2.0
 *
 * @param string $plugin_name Name of the plugin.
 * @param array  $failed_dependencies Array of dependencies (plugin name and required version) required for the given $plugin_name.
 */
function stb_dependency_notice( $plugin_name, $failed_dependencies ) {
	add_action(
		'admin_notices',
		function () use ( $plugin_name, $failed_dependencies ) {
			?>
		<div class="notice notice-error is-dismissible">
			<p>
				<?php
				/* translators: A plugin name surrounded by <strong></strong> tags. */
				printf( esc_html__( '%1$s%2$s%3$s has been deactivated because the minimum version was not met for one or more plugins.', 'simple-tournament-brackets' ), '<strong>', esc_html( $plugin_name ), '</strong>' );
				echo ' ';
				esc_html_e( 'Please install or update all necessary dependencies and try again.', 'simple-tournament-brackets' );
				echo '<ul style="margin-left: 20px;">';
				foreach ( $failed_dependencies as $failed_dependency ) {
					echo '<li>';
					/* translators: Name of plugin that is required, and then the required version of that plugin. */
					printf( esc_html__( 'Requires "%1$s" version >= %2$s', 'simple-tournament-brackets' ), esc_html( $failed_dependency['plugin_name'] ), esc_html( $failed_dependency['requires_version'] ) );
					if ( isset( $failed_dependency['found_version'] ) ) {
						echo ' (found version ' . esc_html( $failed_dependency['found_version'] ) . ')';
					} elseif ( isset( $failed_dependency['missing'] ) ) {
						echo ' (missing)';
					}
					echo '</li>';
				}
				echo '</ul>';
				?>
			</p>
		</div>
			<?php
		}
	);
}

if ( ! function_exists( 'stb_get_api_headers' ) ) {
	/**
	 * Defines headers needed for STB REST API calls.
	 *
	 * @since 1.2.0
	 *
	 * @param string $license_key An optional license key to send.
	 *
	 * @return array
	 */
	function stb_get_api_headers( $license_key = '' ) {
		$license_key = strlen( $license_key ) > 0 ? $license_key : stb_get_option( 'license_key', '' );
		$http_host   = isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '';

		$headers = array(
			'Content-Type'    => 'application/json; charset=utf-8',
			'Accept'          => 'application/json; charset=utf-8',
			'Api-Version'     => STB_API_VERSION,
			'Api-License-Key' => $license_key,
			'Api-Host'        => $http_host,
		);

		return $headers;
	}
}

if ( ! function_exists( 'stb_total_rounds' ) ) {
	/**
	 * Returns the total number of rounds for the given tournament size.
	 *
	 * @since 1.2.0
	 *
	 * @param integer $total_competitors Total number of competitors.
	 *
	 * @return integer Total number of rounds.
	 */
	function stb_total_rounds( $total_competitors ) {
		return intval( ceil( log( $total_competitors, 2 ) ) );
	}
}

if ( ! function_exists( 'stb_calculate_next_spots' ) ) {
	/**
	 * Calculates the array of next match spots for each match.
	 *
	 * @since 1.2.0
	 *
	 * @param integer $competitor_count The number of competitors in the tournament.
	 *
	 * @return integer[]
	 */
	function stb_calculate_next_spots( $competitor_count ) {
		$total_rounds          = stb_total_rounds( $competitor_count );
		$current_round_matches = pow( 2, $total_rounds - 1 );
		$match_count           = 0;
		$next_spots            = array();

		for ( $round = 0; $round < $total_rounds; $round++ ) {

			for ( $spot = 0; $spot < $current_round_matches; $spot++ ) {
				$next_spots[ $spot + $match_count ] = (int) ( $match_count + $current_round_matches + floor( $spot / 2 ) );
			}

			$match_count          += $current_round_matches;
			$current_round_matches = $current_round_matches / 2;
		}

		return $next_spots;
	}
}
