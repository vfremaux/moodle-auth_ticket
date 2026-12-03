moodle-auth_ticket
==================

A ticket based authentication method allowing delayed access to internal pages from mail notifications.

2017022500
===================
Adding the longterm ticket timeguard and persistant ticket (6 years max).

X.X.0003
==================
Adding choice of the default encryption method by administration setting.

2018070100 / X.X.0004
==================
Adding the "internal" method for encryption, when nothing else works... light XOR based, weak method by the way. 

2018070100 / X.X.0007
==================
Fix abusive UTF-8 compliant function use when encoding/decoding.
Fixes on notify() and notify_role() (generate calling parms list)
Cleaning out useless slash escaping.

2026101300 / X.X.0008
==================
Signed and one time tickets, fixes :
- New default "signed" method : the ticket is authenticated by a HMAC-SHA256 signature (PHP core hash extension, no
  database nor openssl dependency). The payload stays readable but cannot be forged or altered without the site secret
  (auth_ticket/signingkey, 32 random bytes generated once ; clearing it invalidates all signed tickets).
- The legacy internal (XOR), des (Mysql AES) and rsa (MNET public key) methods could be forged : they are kept for
  decoding only while auth_ticket/acceptlegacy is set (transition for the long term tickets already sent), and should
  be disabled after. The upgrade switches the encryption setting to signed and stores the former method in
  auth_ticket/legacyencryption. Explicitly asking a legacy method to decode() is still possible.
- generate() accepts a $onetime flag : a nonce is stored in user_private_key (script auth_ticket/onetime) and consumed
  at login, a replayed ticket is refused.
- Login page : the explicit expires delay is honoured, missing, deleted, suspended or nologin accounts are refused,
  unreadable tickets are tolerated, redirections stay inside the site (no open redirect), and the ticket parameter is
  read as PARAM_RAW_TRIMMED (signed tickets are base64url).
- auth_ticket_get_ticket : fixed $CFG->wwwroot typo and missing imports (context_system, invalid_parameter_exception,
  access_denied_exception did not exist), capability check through require_capability, uidsource restricted to id,
  username or idnumber, deleted users excluded.
- auth_ticket_validate_ticket : validates without side effect (no login, no redirect, one time ticket not consumed).
- lib.php : compatibility wrappers ticket_generate(), ticket_decode(), ticket_accept() and ticket_notify() for the
  callers of the former global functions (local_shop).
