<?php

/**
 * Plugin uninstall script.
 *
 * @link       https://github.com/dersimoezdag/tournament-manager
 * @since      1.0.0
 *
 * @package    TurnamentManager
 */

// Exit if uninstall not called from WordPress.
if (! defined('WP_UNINSTALL_PLUGIN')) {
	exit();
}

// Delete plugin options from the database.
delete_option('simple_tournament_brackets_options');
