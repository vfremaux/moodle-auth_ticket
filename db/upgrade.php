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
 * Ticket authentication plugin upgrade code.
 *
 * @package     auth_ticket
 * @author      Valery Fremaux <valery.fremaux@gmail.com>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL
 * @copyright   (C) 2012 onwards Valery Fremaux (http://www.activeprolearn.com)
 */

/**
 * Function to upgrade auth_ticket.
 * @param int $oldversion the version we are upgrading from
 * @return bool result
 */
function xmldb_auth_ticket_upgrade($oldversion) {

    if ($oldversion < 2026101300) {
        // Switch to signed tickets. The former method is kept to read the tickets already emitted,
        // as long as auth_ticket/acceptlegacy is set.
        $current = get_config('auth_ticket', 'encryption');
        $legacy = in_array($current, ['internal', 'des', 'rsa']) ? $current : 'des';
        set_config('legacyencryption', $legacy, 'auth_ticket');
        set_config('encryption', 'signed', 'auth_ticket');
        set_config('acceptlegacy', 1, 'auth_ticket');

        upgrade_plugin_savepoint(true, 2026101300, 'auth', 'ticket');
    }

    return true;
}
