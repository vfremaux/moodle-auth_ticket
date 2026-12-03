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
 * External database auth sync tests, this also tests adodb drivers
 * that are matching our four supported Moodle database drivers.
 *
 * @package     auth_ticket
 * @author      Valery Fremaux <valery.fremaux@gmail.com>
 * @copyright   2016 Valery Fremaux
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
namespace auth_ticket;

// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter

use advanced_testcase;
use auth_plugin_ticket;
use auth_ticket\ticket;
use Stdclass;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot.'/auth/ticket/auth.php');

/**
 * Test case for the plugin.
 */
final class ticket_test extends advanced_testcase {
    /** @var auth_plugin_manual Keeps the authentication plugin. */
    protected $authplugin;

    /** @var stdClass Keeps authentication plugin config */
    protected $config;

    /**
     * Setup test data.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest(true);
        $this->authplugin = new auth_plugin_ticket();
        set_config('shortvaliditydelay', 2, 'auth_ticket');
        set_config('longvaliditydelay', 24, 'auth_ticket');
        set_config('persistantvaliditydelay', 90, 'auth_ticket');
        set_config('usessl', 0, 'auth_ticket');
        $this->authplugin->config = get_config(auth_plugin_ticket::COMPONENT_NAME);
    }

    /**
     * Tests encryption/decrypt
     * @covers \auth_ticket\ticket::generate
     * @covers ::\auth_ticket\ticket::decode
     * @covers \auth_plugin_ticket::validate_timeguard
     */
    public function test_plugin(): void {
        global $CFG;

        $this->resetAfterTest(true);

        /** @var auth_plugin_db $auth */
        $auth = get_auth_plugin('ticket');

        // Generate some test users.
        $user = $this->getDataGenerator()->create_user();

        // Test ticket encode/decode.

        // Test with Internal.  DES needs SQL AES_ENCRYPT() and AES_DECRYPT().
        $reason = 'Self test';
        $url = $CFG->wwwroot;

        $ticket = ticket::generate($user, $reason, $url, 'internal', 'short');
        $decoded = ticket::decode($ticket, 'internal');
        $this->assertTrue($decoded != null);
        $this->assertEquals($user->username, $decoded->username);
        $this->assertEquals($url, str_replace('\\', '', $decoded->wantsurl));
        $this->assertEquals($reason, $decoded->reason);
        $this->assertEquals('short', $decoded->term);

        $validate = $auth->validate_timeguard($decoded);
        // Check it's fresh and valid.
        $this->assertTrue($validate);
        // Make it obsolete.
        $decoded->date -= $this->authplugin->config->shortvaliditydelay * (int) HOURSECS + 10;
        $validate = $auth->validate_timeguard($decoded);
        $this->assertFalse($validate);

        $reason = 'Quoted \'reason\'';
        $ticket = ticket::generate($user, $reason, $url, 'internal', 'long');
        $decoded = ticket::decode($ticket, 'internal');
        $this->assertTrue($decoded != null);
        $this->assertEquals($user->username, $decoded->username);
        $this->assertEquals($url, str_replace('\\', '', $decoded->wantsurl));
        $this->assertEquals($reason, $decoded->reason);
        $this->assertEquals('long', $decoded->term);

        $validate = $auth->validate_timeguard($decoded);
        // Check it's fresh and valid.
        $this->assertTrue($validate);
        // Make it obsolete.
        $decoded->date -= $this->authplugin->config->longvaliditydelay * (int) DAYSECS + 10;
        $validate = $auth->validate_timeguard($decoded);
        $this->assertFalse($validate);

        $reason = 'Quoted \'reason\'';
        $ticket = ticket::generate($user, $reason, $url, 'internal', 'persistant');
        $decoded = ticket::decode($ticket, 'internal');
        $this->assertTrue($decoded != null);
        $this->assertEquals($user->username, $decoded->username);
        $this->assertEquals($url, str_replace('\\', '', $decoded->wantsurl));
        $this->assertEquals($reason, $decoded->reason);
        $this->assertEquals('persistant', $decoded->term);

        $validate = $auth->validate_timeguard($decoded);
        // Check it's fresh and valid.
        $this->assertTrue($validate);
        // Make it obsolete.
        $decoded->date -= 2000 * (int) DAYSECS + 10;
        $validate = $auth->validate_timeguard($decoded);
        $this->assertFalse($validate);

        // Test with RSA.
        if (function_exists('openssl_public_encrypt') && ($CFG->mnet_dispatcher_mode === 'strict')) {
            $reason = 'Self test';
            $url = $CFG->wwwroot;

            $ticket = ticket::generate($user, $reason, $url, 'rsa', 'short');
            $decoded = ticket::decode($ticket, 'rsa');
            $this->assertTrue($decoded != null);
            $this->assertEquals($user->username, $decoded->username);
            $this->assertEquals($url, str_replace('\\', '', $decoded->wantsurl));
            $this->assertEquals($reason, $decoded->reason);
            $this->assertEquals('short', $decoded->term);
        }
    }

    /**
     * One time tickets are accepted once, explicit expiry is honoured and redirections stay on site.
     *
     * @covers \auth_ticket\ticket::generate
     * @covers \auth_ticket\ticket::consume_nonce
     * @covers \auth_ticket\ticket::check_time
     * @covers \auth_ticket\ticket::safe_wantsurl
     */
    public function test_onetime_ticket(): void {
        global $CFG;

        $user = $this->getDataGenerator()->create_user();

        $ticket = ticket::generate($user, 'One time', $CFG->wwwroot.'/my/', 'signed', 'short', 60, true);
        $decoded = ticket::decode($ticket);
        $this->assertNotEmpty($decoded->nonce);
        $this->assertTrue(ticket::check_time($decoded));
        $this->assertTrue(ticket::is_valid($decoded));

        // First use accepted, replay refused.
        $this->assertTrue(ticket::consume_nonce($decoded, $user->id));
        $this->assertFalse(ticket::consume_nonce($decoded, $user->id));
        $this->assertFalse(ticket::is_valid($decoded));

        // Explicit expiry.
        $decoded->date -= 61;
        $this->assertFalse(ticket::check_time($decoded));

        // Suspended users cannot use tickets.
        $suspended = $this->getDataGenerator()->create_user(['suspended' => 1]);
        $decoded = ticket::decode(ticket::generate($suspended, '', '', 'signed', 'short', 60));
        $this->assertFalse(ticket::get_user($decoded));

        // No open redirect.
        $this->assertEquals($CFG->wwwroot.'/my/', ticket::safe_wantsurl((object) ['wantsurl' => $CFG->wwwroot.'/my/']));
        $this->assertEquals($CFG->wwwroot.'/my/', ticket::safe_wantsurl((object) ['wantsurl' => '/my/']));
        $this->assertEquals($CFG->wwwroot.'/', ticket::safe_wantsurl((object) ['wantsurl' => 'https://evil.example.com/']));
        $this->assertEquals($CFG->wwwroot.'/', ticket::safe_wantsurl((object) ['wantsurl' => '//evil.example.com/']));
    }

    /**
     * Signed tickets : default method, url safe, and any alteration or forgery is rejected.
     *
     * @covers \auth_ticket\ticket::generate
     * @covers \auth_ticket\ticket::decode
     * @covers \auth_ticket\ticket::sign
     */
    public function test_signed_ticket(): void {
        global $CFG;

        set_config('encryption', 'signed', 'auth_ticket');
        set_config('acceptlegacy', 0, 'auth_ticket');
        $user = $this->getDataGenerator()->create_user();

        $ticket = ticket::generate($user, 'Signed', $CFG->wwwroot.'/my/');
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+$/', $ticket);
        $decoded = ticket::decode($ticket);
        $this->assertEquals($user->username, $decoded->username);
        $this->assertEquals($CFG->wwwroot.'/my/', $decoded->wantsurl);

        // Altered payload (another user) with the original signature.
        [$payload, $signature] = explode('.', $ticket);
        $forged = json_decode(ticket::base64url_decode($payload));
        $forged->username = 'admin';
        $forgedticket = ticket::base64url_encode(json_encode($forged)).'.'.$signature;
        try {
            ticket::decode($forgedticket);
            $this->fail('An altered ticket must be rejected');
        } catch (\moodle_exception $ex) {
            $this->assertEquals('decodeerror', $ex->errorcode);
        }

        // Legacy tickets are refused once the transition is over.
        $legacy = ticket::generate($user, 'Legacy', $CFG->wwwroot, 'internal');
        $this->expectException(\moodle_exception::class);
        ticket::decode($legacy);
    }
}
