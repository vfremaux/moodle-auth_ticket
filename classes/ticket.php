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
 */
namespace auth_ticket;

// phpcs:disable moodle.Commenting.ValidTags.Invalid
// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter

use stdClass;
use core_user\fields;
use moodle_exception;
use core_text;

/**
 *
 */
class ticket {
    /** @var string Script name of the one time ticket nonces in the user_private_key table. */
    const NONCE_SCRIPT = 'auth_ticket/onetime';

    /**
     * Simple sending to user with return ticket.
     * The return ticket allows auser receiving amail to enter immediately
     * the platform being connected automatically during a hold time.
     * the ticket is catched by a custom auth module that decodes generated ticket and
     * let user through.
     * Only recipients that have a valid Moodle account can use an access tickets.
     * The ticket is only valid on the given return URL and cannot be used for going
     * to another location, unless user's profile other mention.
     *
     * @param object $recipient
     * @param object $sender
     * @param string $title mail subject
     * @param string $notification raw content of the mail
     * @param string $notificationhtml html content of the mail
     * @param string $url return url of the ticket
     * @param string $purpose some textual comment on what the ticket was for
     * @param bool $term the ticket validity duration, may be 'short', 'long' or 'persistant'.
     */
    public static function notify(
        $recipient,
        $sender,
        $title,
        $notification,
        $notificationhtml,
        $url,
        $purpose = '',
        $term = 'short'
    ) {
        global $CFG;

        if (!empty($url)) {
            $ticket = self::generate($recipient, $purpose, $url, null, $term);
            $notificationhtml = str_replace('<%%TICKET%%>', $ticket, $notificationhtml);
        } else {
            // Get rid of placeholder if not used.
            $notification = str_replace('<%%TICKET%%>', '', $notificationhtml);
        }
        // Tickets only can be sent as HTML href values.
        $notification = str_replace('<%%TICKET%%>', '', $notification);

        // Todo send the email to user.
        if ($CFG->debugsmtp) {
            $e = new stdClass();
            $e->recipient = fullname($recipient);
            $e->notification = $notificationhtml;
            $msg = get_string('debugmsg', 'auth_ticket', $e);
            echo $msg;
        }
        return email_to_user($recipient, $sender, $title, $notification, $notificationhtml);
    }

    /**
     * Sends a notification message to all users having the role in the given context.
     *
     * Note that general form of URL to propose a return ticket encoded url is :
     * %WWWROOT%/login/index.php?ticket=%TICKET%
     *
     * @param int $roleid id of the role to search users on
     * @param object $context context in which find users with the role
     * @param object $sender user identity of the sender
     * @param string $title mail subject
     * @param string $notification raw content of the mail
     * @param string $notificationhtml html content of the mail
     * @param string $url return url of the ticket
     * @param string $purpose some textual comment on what the ticket was for
     * @param bool $checksendall if true, the function returns true if all the recipients were sucessfull
     * @param bool $term the ticket validity duration, may be 'short', 'long' or 'persistant'.
     * @return true if at least one email could be sent or all are sent depending on $checksendall.
     * @SuppressWarnings(PHPMD.ExcessiveParameterList)
     * @SuppressWarnings(PHPMD.BooleanArgumentFlag)
     */
    public static function notifyrole(
        $roleid,
        $context,
        $sender,
        $title,
        $notification,
        $notificationhtml,
        $url,
        $purpose = '',
        $checksendall = false,
        $term = 'short'
    ) {
        global $CFG, $DB;

        // Get all users assigned to that role in context.
        $role = $DB->get_record('role', ['id' => $roleid]);
        $assigns = get_users_from_role_on_context($role, $context);

        // M4.
        $fields = fields::for_name()->get_required_fields();
        $fields = implode(',', $fields);

        $result = $checksendall;
        foreach ($assigns as $assign) {
            $fields = 'id,'.$fields;
            $user = $DB->get_record('user', ['id' => $assign->userid], $fields);
            $ticket = self::generate($user, $purpose, $url, null, $term);
            $notification = str_replace('<%%TICKET%%>', $ticket, $notification);
            $notificationhtml = str_replace('<%%TICKET%%>', $ticket, $notificationhtml);

            // Todo send the email to user.
            if ($CFG->debugsmtp) {
                echo "Sending Mail Notification to ".fullname($user).'<br/>'.$notification;
            } else {
                if ($checksendall) {
                    $result = $result && email_to_user($user, $sender, $title, $notification, $notificationhtml);
                } else {
                    $result = $result || email_to_user($user, $sender, $title, $notification, $notificationhtml);
                }
            }
        }

        return $result;
    }

    /**
     * Generates a direct access ticket for this user. three generation methods are provided.
     * - Internel : a weak method but does not relay on encryption libraries.
     * - des : uses the Mysql DES encryption function. Will NOT work on other databases.
     * - rsa : Uses Moodle MNET local key. Assumes we have initialized mnet. Care that the ticket may be
     * rejected if the key changes. This will have impact on 'persistance' or 'long' term tickets.
     *
     * @param object $user a user object
     * @param string $reason the reason of the ticket
     * @param string $url the access URL the user will be redirected to after validating his return ticket.
     * @param string $method 'signed' (default, HMAC-SHA256 signature), or the legacy 'internal' (XOR), 'des' (Mysql AES)
     *        and 'rsa' (MNET public key) methods, kept for compatibility only : they can be forged.
     * @param string $term the validity delay range in 'short', 'long', or 'persistance'.
     * @param string $expires the validity time in seconds.
     * @param bool $onetime if true, the ticket can be used only once (a nonce is registered and consumed at login).
     * @return string an encrypted ticket
     * @SuppressWarnings(PHPMD.CyclomaticComplexity)
     * @SuppressWarnings(PHPMD.NPathComplexity)
     */
    public static function generate($user, $reason, $url, $method = null, $term = 'short', $expires = 0, $onetime = false) {
        global $CFG, $DB, $SITE;

        $config = get_config('auth_ticket');

        if (is_null($method)) {
            $method = !empty($config->encryption) ? $config->encryption : 'signed';
        }

        if (empty($user->username)) {
            return;
        }

        $ticket = new StdClass();
        $ticket->username = $user->username;
        if (!empty($reason)) {
            $ticket->reason = $reason;
        }
        if (!empty($url)) {
            $ticket->wantsurl = ''.$url; // Ensure we stringify.
        }
        $ticket->term = $term;
        $ticket->expires = $expires; // If 0, use term. If non zero check expires.
        $ticket->date = time();
        if ($onetime) {
            $lifetime = !empty($expires) ? (int) $expires : self::term_delay($term);
            $ticket->nonce = self::register_nonce($user, $lifetime ?: 365 * DAYSECS);
        }

        $keyinfo = json_encode($ticket);

        if ($method == 'signed') {
            // Signed ticket : readable payload, authenticated by a HMAC-SHA256 signature. URL safe, no further encoding.
            $payload = self::base64url_encode($keyinfo);
            return $payload.'.'.self::base64url_encode(self::sign($payload));
        }

        if ($method == 'internal') {
            $key = $config->internalseed;
            if (empty($config->internalseed)) {
                $key = md5($SITE->fullname);
            }

            while (strlen($key) < strlen($keyinfo)) {
                // Pad key onto itself to get a key larger than the text.
                $key .= $key;
            }

            $encrypted = '';

            // Iterate through each byte (raw, not multibyte char).
            for ($i = 0; $i < strlen($keyinfo); $i++) {
                $encrypted .= $keyinfo[$i] ^ $key[$i];
            }
        } else if ($method == 'rsa') {
            include_once($CFG->dirroot.'/mnet/lib.php');
            $keypair = mnet_get_keypair();

            if (!openssl_public_encrypt($keyinfo, $encrypted, $keypair['publickey'])) {
                throw new moodle_exception("Failed making encoded ticket");
            }
        } else {
            $pkey = md5($SITE->fullname);
            if (!empty($CFG->passwordsaltmain)) {
                $pkey = core_text::substr(base64_encode($CFG->passwordsaltmain), 0, 16);
            }
            $sql = "
                SELECT
                    HEX(AES_ENCRYPT(?, ?)) as result
            ";

            if ($result = $DB->get_record_sql($sql, [$keyinfo, $pkey])) {
                $encrypted = $result->result;
            } else {
                $encrypted = 'encryption error';
            }
        }

        return base64_encode($encrypted); // Make sure we can emit this ticket through an URL.
    }

    /**
     * Decodes a direct access ticket for this user.
     *
     * @param string $encrypted the received ticket
     * @param string $method the decrypt method. Signed tickets are recognized by their form. Legacy methods :
     *        'internal', 'des' using DB internal function or 'rsa' using openssl layer.
     * @return a decoded ticket object
     * @SuppressWarnings(PHPMD.CyclomaticComplexity)
     */
    public static function decode($encrypted, $method = null) {
        global $CFG, $DB, $SITE;

        $config = get_config('auth_ticket');

        // Signed tickets are recognized by their form : payload.signature, both base64url.
        if (($method === null || $method == 'signed') && preg_match('/^[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+$/', (string) $encrypted)) {
            [$payload, $signature] = explode('.', $encrypted);
            if (!hash_equals(self::sign($payload), self::base64url_decode($signature))) {
                // Forged, altered or signed with another key.
                throw new moodle_exception('decodeerror', 'auth_ticket', '', null, 'Invalid ticket signature.');
            }
            if (!$ticket = json_decode(self::base64url_decode($payload))) {
                throw new moodle_exception('ticketerror', 'auth_ticket', '', 'signed');
            }
            return $ticket;
        }
        if ($method == 'signed') {
            throw new moodle_exception('decodeerror', 'auth_ticket', '', null, 'Not a signed ticket.');
        }

        // Legacy, unauthenticated tickets : only accepted during the transition period.
        if (is_null($method)) {
            if (empty($config->acceptlegacy)) {
                throw new moodle_exception('decodeerror', 'auth_ticket', '', null, 'Legacy tickets are not accepted any more.');
            }
            $method = !empty($config->legacyencryption) ? $config->legacyencryption : 'internal';
        }

        $encrypted = base64_decode($encrypted);

        if ($method == 'internal') {
            $key = $config->internalseed;
            if (empty($config->internalseed)) {
                $key = md5($SITE->fullname);
            }

            while (strlen($key) < strlen($encrypted)) {
                // Pad key onto itself to get a key larger than the text.
                $key .= $key;
            }

            $decrypted = '';

            // Iterate through each byte (raw, not multibyte char).
            for ($i = 0; $i < strlen($encrypted); $i++) {
                $decrypted .= $encrypted[$i] ^ $key[$i];
            }
        } else if ($method == 'rsa') {
            // Using RSA.
            include_once($CFG->dirroot.'/mnet/lib.php');
            $keypair = mnet_get_keypair();

            if (!openssl_private_decrypt(urldecode($encrypted), $decrypted, $keypair['privatekey'])) {
                throw new moodle_exception('decodeerror', 'auth_ticket', '', null, $method);
            }
        } else {
            // Des method, mysql internal.
            $pkey = md5($SITE->fullname);
            if (!empty($CFG->passwordsaltmain)) {
                $pkey = core_text::substr(base64_encode($CFG->passwordsaltmain), 0, 16);
            }
            $sql = "
                SELECT
                    AES_DECRYPT(UNHEX(?), ?) as result
            ";

            if ($result = $DB->get_record_sql($sql, [$encrypted, $pkey])) {
                $decrypted = $result->result;
            } else {
                $decrypted = 'encryption error';
            }
        }

        if (!$ticket = json_decode($decrypted)) {
            throw new moodle_exception('ticketerror', 'auth_ticket', '', $method);
        }

        return $ticket;
    }

    /**
     * checks conditions for ticket internal data validity and initiate the $USER if ticket is valid.
     * A one time ticket is consumed.
     * @param object $ticket a decoded ticket
     * @return true if ticket is accepted.
     */
    public static function accept($ticket) {
        global $USER;

        if (!self::check_time($ticket)) {
            return false;
        }

        if (!$user = self::get_user($ticket)) {
            return false;
        }

        if (!self::consume_nonce($ticket, $user->id)) {
            return false;
        }

        $USER = $user;

        if (!empty($ticket->wantsurl)) {
            redirect(self::safe_wantsurl($ticket));
        }

        return true;
    }

    /**
     * Checks a ticket without any side effect (no login, no redirect, one time tickets are not consumed).
     * @param object $ticket a decoded ticket
     * @return bool
     */
    public static function is_valid($ticket) {
        global $DB;

        if (!self::check_time($ticket)) {
            return false;
        }
        if (!$user = self::get_user($ticket)) {
            return false;
        }
        if (!empty($ticket->nonce)) {
            $select = 'script = :script AND value = :value AND userid = :userid
                       AND (validuntil IS NULL OR validuntil = 0 OR validuntil >= :now)';
            $params = ['script' => self::NONCE_SCRIPT, 'value' => (string) $ticket->nonce, 'userid' => $user->id, 'now' => time()];
            return $DB->record_exists_select('user_private_key', $select, $params);
        }
        return true;
    }

    /**
     * Life time of a ticket of a given term, in seconds, from the plugin settings.
     * @param string $term short, long or persistant
     * @return int seconds, 0 means no limit (persistant only).
     */
    public static function term_delay($term) {
        $config = get_config('auth_ticket');
        switch ($term) {
            case 'persistant':
                return (int) ($config->persistantvaliditydelay ?? 0);
            case 'long':
                $delay = (int) ($config->longvaliditydelay ?? 0);
                return $delay > 0 ? $delay : DAYSECS;
            case 'short':
            default:
                $delay = (int) ($config->shortvaliditydelay ?? 0);
                return $delay > 0 ? $delay : 2 * HOURSECS;
        }
    }

    /**
     * Checks the time validity of a decoded ticket. An explicit expires (seconds) has priority over the term.
     * @param object $ticket
     * @return bool
     */
    public static function check_time($ticket) {
        if (empty($ticket->date)) {
            return false;
        }
        if (!empty($ticket->expires)) {
            return ($ticket->date + (int) $ticket->expires) >= time();
        }
        $term = !empty($ticket->term) ? $ticket->term : 'short';
        $delay = self::term_delay($term);
        if ($term == 'persistant' && $delay == 0) {
            return true;
        }
        return $ticket->date >= time() - $delay;
    }

    /**
     * Gets the active user account a ticket is for.
     * @param object $ticket
     * @return object|false the user record, false if missing, deleted, suspended or not allowed to log in.
     */
    public static function get_user($ticket) {
        global $DB;

        if (empty($ticket->username)) {
            return false;
        }
        $user = $DB->get_record('user', ['username' => $ticket->username, 'deleted' => 0]);
        if (!$user || !empty($user->suspended) || $user->auth == 'nologin') {
            return false;
        }
        return $user;
    }

    /**
     * Registers the nonce of a one time ticket.
     * @param object $user the ticket user (id or username needed)
     * @param int $lifetime seconds
     * @return string the nonce
     */
    public static function register_nonce($user, $lifetime) {
        global $DB;

        $userid = $user->id ?? $DB->get_field('user', 'id', ['username' => $user->username, 'deleted' => 0], MUST_EXIST);
        $now = time();

        // Purge the expired nonces.
        $DB->delete_records_select('user_private_key', 'script = :script AND validuntil < :now',
            ['script' => self::NONCE_SCRIPT, 'now' => $now]);

        $record = new stdClass();
        $record->script = self::NONCE_SCRIPT;
        $record->value = bin2hex(random_bytes(20));
        $record->userid = $userid;
        $record->instance = null;
        $record->iprestriction = null;
        $record->validuntil = $now + $lifetime;
        $record->timecreated = $now;
        $DB->insert_record('user_private_key', $record);

        return $record->value;
    }

    /**
     * Consumes the nonce of a one time ticket. Tickets without nonce are reusable during their validity.
     * @param object $ticket
     * @param int $userid
     * @return bool false if the nonce is unknown, already used or expired.
     */
    public static function consume_nonce($ticket, $userid) {
        global $DB;

        if (empty($ticket->nonce)) {
            return true;
        }
        $params = ['script' => self::NONCE_SCRIPT, 'value' => (string) $ticket->nonce, 'userid' => $userid];
        if (!$record = $DB->get_record('user_private_key', $params)) {
            return false;
        }
        $DB->delete_records('user_private_key', ['id' => $record->id]);

        return empty($record->validuntil) || $record->validuntil >= time();
    }

    /**
     * Returns the ticket target url, restricted to this site to prevent open redirects.
     * @param object $ticket
     * @return string
     */
    public static function safe_wantsurl($ticket) {
        global $CFG;

        $url = str_replace('\\', '', (string) ($ticket->wantsurl ?? ''));
        if ($url === '') {
            return $CFG->wwwroot.'/';
        }
        if (strpos($url, '/') === 0 && strpos($url, '//') !== 0) {
            // Site relative url.
            return $CFG->wwwroot.$url;
        }
        if ($url === $CFG->wwwroot || strpos($url, $CFG->wwwroot.'/') === 0) {
            return $url;
        }
        return $CFG->wwwroot.'/';
    }

    /**
     * Signs a ticket payload with the site ticket key (HMAC-SHA256, raw binary).
     * @param string $payload
     * @return string
     */
    public static function sign($payload) {
        return hash_hmac('sha256', $payload, self::signing_key(), true);
    }

    /**
     * Returns the ticket signing key, derived from a random secret generated once per site.
     * Clearing the auth_ticket/signingkey setting renews the secret and invalidates all the signed tickets.
     * @return string binary key
     */
    public static function signing_key() {
        static $key = null;

        if ($key === null) {
            $secret = get_config('auth_ticket', 'signingkey');
            if (empty($secret) || strlen($secret) < 64) {
                $secret = bin2hex(random_bytes(32));
                set_config('signingkey', $secret, 'auth_ticket');
            }
            // Never use the raw secret directly : derive a key dedicated to ticket signatures.
            $key = hash_hmac('sha256', 'auth_ticket ticket signature', $secret, true);
        }

        return $key;
    }

    /**
     * URL safe base64 encoding, without padding.
     * @param string $data
     * @return string
     */
    public static function base64url_encode($data) {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * URL safe base64 decoding.
     * @param string $data
     * @return string
     */
    public static function base64url_decode($data) {
        $data = strtr($data, '-_', '+/');
        $pad = strlen($data) % 4;
        if ($pad) {
            $data .= str_repeat('=', 4 - $pad);
        }
        return (string) base64_decode($data, true);
    }
}
