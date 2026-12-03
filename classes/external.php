<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * upgrade processes for this module.
 *
 * @package     auth_ticket
 * @author      Valery Fremaux <valery.fremaux@gmail.com>
 * @copyright   2016 Valery Fremaux (http://www.mylearningfactory.com)
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
namespace auth_ticket;

// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter

use stdClass;
use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use auth_ticket\ticket;
use context_system;
use invalid_parameter_exception;

/**
 * Auth Ticket Web services
 */
class external extends external_api {
    /**
     * Returns description of method parameters
     *
     * @return external_function_parameters
     */
    public static function get_ticket_parameters() {
        $uidsourcedoc = 'Source for the user id, can be either \'id\', \'username\' or \'idnumber\'';
        return new external_function_parameters(
            [
                'uidsource' => new external_value(PARAM_ALPHA, $uidsourcedoc, VALUE_DEFAULT, 'id'),
                'uid' => new external_value(PARAM_TEXT, 'User id', VALUE_DEFAULT, 0),
                'url' => new external_value(PARAM_TEXT, 'Url to go', VALUE_DEFAULT, ''),
                'term' => new external_value(PARAM_TEXT, 'Term of ticket. short, long or persistant', VALUE_DEFAULT, ''),
                'duration' => new external_value(PARAM_INT, 'Validity duration in second', VALUE_DEFAULT, 0),
                'purpose' => new external_value(PARAM_TEXT, 'Additional payload for information', VALUE_DEFAULT, ''),
            ]
        );
    }

    /**
     * Get a valid access ticket for a user
     *
     * @param string $uidsource the source field for the user identifier.
     * @param string $uid the userid id.
     * @param string $url the target where to go url.
     * @param string $term term code of ticket, '', short long or persistant. If not given, requires a duration.
     * @param int $duration validity duration in seconds.
     * @param string $purpose Additional optional payload.
     *
     * @return external_description
     */
    public static function get_ticket($uidsource, $uid, $url, $term, $duration, $purpose) {
        global $CFG, $DB;

        $parameters = [
            'uidsource'  => $uidsource,
            'uid'  => $uid,
            'url'  => $url,
            'term'  => $term,
            'duration'  => $duration,
            'purpose'  => $purpose,
        ];
        // Calling core validation.
        $validparams = self::validate_parameters(self::get_ticket_parameters(), $parameters);

        $context = context_system::instance();
        self::validate_context($context);
        require_capability('auth/ticket:get', $context);

        if (empty($validparams['term']) && empty($validparams['duration'])) {
            throw new invalid_parameter_exception('Either term or duration should be provided');
        }

        // Only these user fields can identify the user (the field name is used in the query).
        if (!in_array($validparams['uidsource'], ['id', 'username', 'idnumber'])) {
            throw new invalid_parameter_exception('uidsource must be id, username or idnumber');
        }

        $user = $DB->get_record('user', [$validparams['uidsource'] => $validparams['uid'], 'deleted' => 0]);
        if (!$user) {
            throw new invalid_parameter_exception('User not found using this id');
        }

        $results = new stdClass();
        $results->ticket = ticket::generate($user, $validparams['purpose'], $validparams['url'], null,
            $validparams['term'] ?: 'short', $validparams['duration']);
        $results->endpoint = $CFG->wwwroot.'/login/index.php';

        return $results;
    }

    /**
     * Returns description of method result value
     *
     * @return external_description
     */
    public static function get_ticket_returns() {
        return new external_single_structure(
            [
                'ticket' => new external_value(PARAM_TEXT, 'Ticket'),
                'endpoint' => new external_value(PARAM_URL, 'Endpoint where to present ticket'),
            ]
        );
    }

    /**
     * Returns description of method parameters
     *
     * @return external_function_parameters
     */
    public static function validate_ticket_parameters() {
        return new external_function_parameters(
            [
                'ticket' => new external_value(PARAM_TEXT, 'A ticket you hold'),
            ]
        );
    }

    /**
     * Validates a ticket and returns validation status, without any side effect.
     *
     * @param string $ticket
     * @return bool
     */
    public static function validate_ticket($ticket) {

        $parameters = [
            'ticket' => $ticket,
        ];
        // Calling core validation.
        $params = self::validate_parameters(self::validate_ticket_parameters(), $parameters);

        $context = context_system::instance();
        self::validate_context($context);
        require_capability('auth/ticket:validate', $context);

        // Validation only : no login, no redirection, and a one time ticket is not consumed.
        try {
            $ticketobj = ticket::decode($params['ticket']);
        } catch (\Throwable $ex) {
            return false;
        }

        return ticket::is_valid($ticketobj);
    }

    /**
     * Returns description of method result value
     *
     * @return external_description
     */
    public static function validate_ticket_returns() {
        return new external_value(PARAM_BOOL, 'Validation ticket, true if validated or false');
    }
}
