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
 * Lang file for auth Ticket plugin
 *
 * @package     auth_ticket
 * @author      Valery Fremaux <valery.fremaux@gmail.com>
 * @copyright   (C) 2012 onwards Valery Fremaux (http://www.activeprolearn.com)
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL
 */

$string['aesdes'] = 'AES/DES (Mysql seulement, ancienne méthode, déconseillée)';
$string['auth_ticket'] = 'Accès direct par ticket';
$string['auth_ticketdescription'] = 'Ce mode d\'authentification permet à des utilisteurs ayant reçu une notification par courriel de se connecter directement sur leur compte sans passer par la page de login. Le ticket crypté leur ayant été  transmis contient toutes les informations suffisantes de login pendant une certaine durée de temps de validité. Au delà de cette durée le ticket est perdu.';
$string['auth_tickettitle'] = 'Accès direct par ticket';
$string['configacceptlegacy'] = 'Accepter les anciens tickets';
$string['configacceptlegacy_desc'] = 'Les tickets émis avec les anciennes méthodes internal, des ou rsa peuvent être falsifiés par quiconque en a reçu un (ou connaît la clé publique MNET). Ne laissez cette case cochée que jusqu\'à l\'expiration des tickets de longue durée déjà envoyés par mail, puis décochez-la.';
$string['configencryption'] = 'Méthode de cryptage';
$string['configencryption_desc'] = 'Les tickets signés sont authentifiés par une signature HMAC-SHA256 (cœur de PHP, sans dépendance) : ils ne peuvent être ni falsifiés ni modifiés sans le secret du site. Les méthodes internal (XOR), des (Mysql seulement) et rsa (clé publique MNET) sont d\'anciennes méthodes falsifiables : ne les utilisez plus.';
$string['configinternalseed'] = 'Clef interne';
$string['configinternalseed_desc'] = 'Clef de cryptage interne';
$string['configlongvaliditydelay'] = 'Temps de validité des tickets longs';
$string['configlongvaliditydelay_desc'] = 'Durée de validité du ticket long (en secondes). Les tickets longs sont utilisés lorsque le délai de retour à Moodle à compter de la génération du ticket est connu comme étant long (retour asynchrone), en général quelques jours.';
$string['configpersistantvaliditydelay'] = 'Temps de validité des tickets persistants';
$string['configpersistantvaliditydelay_desc'] = 'La durée de persistance peut être illimitée (valeur 0), ou être réglée sur un nombre très grand de secondes. Notez des tickets persistants peuvent perdre leur validité si la méthode DSA (openssl) est utilisée en relation avec la valeur courante de la clef MNET.';
$string['configshortvaliditydelay'] = 'Temps de validité des tickets courts';
$string['configshortvaliditydelay_desc'] = 'Durée de validité du ticket court (en secondes). Les tickets courts sont utilisés lorsque le délai de retour à Moodle à compter de la génération du ticket est connu comme étant court (retour immédiat ou synchrone).';
$string['configtesturl'] = 'Copiez cette url dans un navigateur non connecté.';
$string['configticketusessl'] = 'Si oui, le ticket est crypté/décrypté en utilisant les librairies openssl du système. Si non, c\'est la fonction d\'encryption interne de la base de données qui sera utilisée.';
$string['debugmsg'] = 'Envoi de notification mail à {$a->recipient}<br>{$a->notification}';
$string['decodeerror'] = 'Erreur de lecture du ticket';
$string['encodeerror'] = 'Erreur d\'encodage du ticket';
$string['internal'] = 'Interne';
$string['no'] = 'Non (Mysql et MariaDB uniquement)';
$string['pluginname'] = 'Accès direct par ticket';
$string['privacy:metadata'] = "Le plugin d\'authentification par ticket ne stocke aucune donnée liée à des utilisateurs.";
$string['rsa'] = 'RSA (clé publique MNET, ancienne méthode, déconseillée)';
$string['signed'] = 'Signé (HMAC-SHA256, recommandé)';
$string['testurl'] = 'Url de test';
$string['ticket:get'] = 'Peut récupérer un ticket';
$string['ticket:validate'] = 'Peut valider un ticket';
$string['ticketerror'] = 'Erreur de désérialisaton du ticket (méthode {$a})';
$string['tickettimeguard'] = 'Temps de validité du ticket court (en heures)&nbsp;';
$string['usessl'] = 'Utiliser SSL pour crypter le ticket&nbsp;';
$string['yes'] = 'Oui (plus compatible)';
