<?php
/**
 * Defines the abstract implementation of a validation.
 *
 * @link       https://github.com/dersimoezdag/tournament-manager
 * @since      1.2.0
 *
 * @package    TurnamentManager
 */

namespace TurnamentManager\Validations;

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Defines the abstract implementation of a validation.
 *
 * @since      1.2.0
 *
 * @package    TurnamentManager
 * @author     TurnamentManager
 */
interface Validation {

	/**
	 * Evaluates the requirements for this validation
	 *
	 * @since 1.2.0
	 *
	 * @return boolean True if the requirements for this validation pass, false otherwise.
	 */
	public function passes();

	/**
	 * Returns a message explaining why this validation fails.
	 *
	 * @since 1.2.0
	 *
	 * @return string A message explaining why this validation fails.
	 */
	public function failure_message();
}
