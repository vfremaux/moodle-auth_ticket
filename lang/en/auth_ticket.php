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
 * Lang file for auth Ticket
 *
 * @package     auth_ticket
 * @author      Valery Fremaux <valery.fremaux@gmail.com>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL
 * @copyright   (C) 2012 onwards Valery Fremaux (http://www.activeprolearn.com)
 */

$string['aesdes'] = 'AES/DES (Mysql only, legacy, not recommended)';
$string['auth_ticket'] = 'Ticket direct access';
$string['auth_ticketdescription'] = 'This authentication mode allows uers to log in again on Moodle directly from a notification message they have received by mail. The encrypted ticket contains all necessay infomation to identify the user and know what  comeback url is asked for.';
$string['auth_tickettitle'] = 'Ticket direct access';
$string['configacceptlegacy'] = 'Accept legacy tickets';
$string['configacceptlegacy_desc'] = 'Tickets emitted with the former internal, des or rsa methods can be forged by anyone who received one (or knows the MNET public key). Keep this checked only until the long term tickets already sent by mail have expired, then uncheck it.';
$string['configencryption'] = 'Encryption method';
$string['configencryption_desc'] = 'Signed tickets are authenticated by a HMAC-SHA256 signature (PHP core, no dependency) : they cannot be forged or altered without the site secret. The internal (XOR), des (Mysql only) and rsa (MNET public key) methods are legacy methods that can be forged : do not use them any more.';
$string['configinternalseed'] = 'Internal seed';
$string['configinternalseed_desc'] = 'Seed for the internal method. Should be set to an arbitrary value.';
$string['configlongvaliditydelay'] = 'Long lifetime delay';
$string['configlongvaliditydelay_desc'] = 'Time of life of the short timelife ticket (in seconds). Long lifetime tickets are usually used for browseback that are asynchronous and may be delayed for some days.';
$string['configpersistantvaliditydelay'] = 'Persistant lifetime delay';
$string['configpersistantvaliditydelay_desc'] = 'Persistant delay can be 0 (no limit), or should be set to a very large amount of seconds. Note that ticket peristance may be altered by the MNET key renewal whenn using DSA cryting method.';
$string['configrsaseed'] = 'RSA Seed';
$string['configrsaseed_desc'] = 'An arbitrary secret string for encrypting and decoding the ticket.';
$string['configshortvaliditydelay'] = 'Short lifetime delay';
$string['configshortvaliditydelay_desc'] = 'Time of life of the short timelife ticket (in seconds). Short lifetime tickets should be used for immediate browseback into moodle.';
$string['configtesturl'] = 'Copy this url into a non logged in browser.';
$string['configticketusessl'] = 'If enabled, the openssl encrypt method is used. If not, the internal AES_ENCRYPT function of the database is used';
$string['copytoclipboard'] = 'Copy check url';
$string['debugmsg'] = 'Sending Mail Notification to {$a->recipient}<br>{$a->notification}';
$string['decodeerror'] = 'Failed reading ticket';
$string['encodeerror'] = 'Failed encoding ticket';
$string['internal'] = 'Internal';
$string['no'] = 'No (Mysql and MariaDB only)';
$string['pluginname'] = 'Ticket direct access';
$string['privacy:metadata'] = "The Auth ticket do not store any data belonging to users";
$string['rsa'] = 'RSA (MNET public key, legacy, not recommended)';
$string['signed'] = 'Signed (HMAC-SHA256, recommended)';
$string['testurl'] = 'Test url';
$string['ticket:get'] = 'Can get a ticket';
$string['ticket:validate'] = 'Can validate a ticket';
$string['ticketerror'] = 'Ticket deserializing error (using method {$a})';
$string['tickettimeguard'] = 'Validity period (hours)';
$string['usessl'] = 'Ticket encrypt method uses ssl';
$string['yes'] = 'Yes (more compatible)';
