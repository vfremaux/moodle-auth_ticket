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
 * Auth ticket general library
 *
 * @package     auth_ticket
 * @author      Valery Fremaux <valery.fremaux@gmail.com>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL
 * @copyright   (C) 2012 onwards Valery Fremaux (http://www.activeprolearn.com)
 *
 * Ticket related library
 */

// phpcs:disable moodle.Commenting.ValidTags.Invalid
// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter

// All functions moved to autoloadable class auth_ticket/ticket.

defined('MOODLE_INTERNAL') || die();

// Compatibility wrappers for the callers of the former global functions (local_shop...).

if (!function_exists('ticket_generate')) {
    /**
     * Generates a ticket. See \auth_ticket\ticket::generate().
     * @param object $user
     * @param string $reason
     * @param string $url
     * @param string $method
     * @param string $term
     * @param int $expires
     * @param bool $onetime
     * @return string
     */
    function ticket_generate($user, $reason, $url, $method = null, $term = 'short', $expires = 0, $onetime = false) {
        return \auth_ticket\ticket::generate($user, $reason, $url, $method, $term, $expires, $onetime);
    }
}

if (!function_exists('ticket_decode')) {
    /**
     * Decodes a ticket. See \auth_ticket\ticket::decode().
     * @param string $encrypted
     * @param string $method
     * @return object
     */
    function ticket_decode($encrypted, $method = null) {
        return \auth_ticket\ticket::decode($encrypted, $method);
    }
}

if (!function_exists('ticket_accept')) {
    /**
     * Accepts a decoded ticket. See \auth_ticket\ticket::accept().
     * @param object $ticket
     * @return bool
     */
    function ticket_accept($ticket) {
        return \auth_ticket\ticket::accept($ticket);
    }
}

if (!function_exists('ticket_notify')) {
    /**
     * Sends a notification with a return ticket. See \auth_ticket\ticket::notify().
     * @param object $recipient
     * @param object $sender
     * @param string $title
     * @param string $notification
     * @param string $notificationhtml
     * @param string $url
     * @param string $purpose
     * @param string $term
     * @return bool
     */
    function ticket_notify($recipient, $sender, $title, $notification, $notificationhtml, $url, $purpose = '', $term = 'short') {
        return \auth_ticket\ticket::notify($recipient, $sender, $title, $notification, $notificationhtml, $url, $purpose, $term);
    }
}

