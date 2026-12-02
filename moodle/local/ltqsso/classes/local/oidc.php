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

namespace local_ltqsso\local;

use core\oauth2\api;
use core\oauth2\endpoint;
use core\oauth2\issuer;
use core\oauth2\user_field_mapping;

/**
 * OpenID Connect through the OAuth 2 API of the core and auth_oauth2 (US-E16-002).
 *
 * The core of Moodle 5.1 to 5.3 has no plugin auth_oidc; OpenID Connect logins run through auth_oauth2 with an issuer
 * of the OAuth 2 API (\core\oauth2\api). The assistant creates exactly one issuer of the service type "custom": the
 * core reads the endpoints from the discovery document, the assistant replaces the default user field mapping with the
 * mapping of the form and enables auth_oauth2. The client secret is stored by the core in the issuer; the assistant
 * never shows, logs or returns it.
 *
 * @package    local_ltqsso
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class oidc {
    /** @var string[] Internal field of the core per field of the mapping, except the manager (profile field). */
    public const INTERNAL = [
        'firstname' => 'firstname',
        'lastname' => 'lastname',
        'email' => 'email',
        'username' => 'username',
        'department' => 'department',
    ];

    /**
     * Issuer of the assistant.
     *
     * @return issuer|null
     */
    public static function get_issuer(): ?issuer {
        $id = (int) get_config('local_ltqsso', 'issuerid');
        if (!$id) {
            return null;
        }
        $issuer = issuer::get_record(['id' => $id]);
        return $issuer ?: null;
    }

    /**
     * Stored client secret for a connection test, bound to the saved provider.
     *
     * The stored secret is only used when the address and the client ID of the test are those of the saved issuer. The
     * test then sends it only to the token endpoint that the core saved for this issuer (see
     * connection_tester::test_oidc()), never to an endpoint named by another discovery document.
     *
     * @param string $source Issuer or discovery address of the test.
     * @param string $clientid Client ID of the test.
     * @return array Keys secret and tokenendpoint; both empty if the stored secret must not be used.
     */
    public static function stored_secret_for(string $source, string $clientid): array {
        $none = ['secret' => '', 'tokenendpoint' => ''];
        $issuer = self::get_issuer();
        if (!$issuer || $clientid === '' || $clientid !== (string) $issuer->get('clientid')) {
            return $none;
        }
        $stored = connection_tester::normalise_issuer_url((string) $issuer->get('baseurl'));
        if ($stored === '' || connection_tester::normalise_issuer_url($source) !== $stored) {
            return $none;
        }
        $tokenendpoint = (string) $issuer->get_endpoint_url('token');
        $secret = (string) $issuer->get('clientsecret');
        if ($tokenendpoint === '' || $secret === '') {
            return $none;
        }
        return ['secret' => $secret, 'tokenendpoint' => $tokenendpoint];
    }

    /**
     * Current mapping of the issuer: claim per field, and the profile field of the manager.
     *
     * @param issuer $issuer Issuer.
     * @return array Field name to claim, plus managerfield.
     */
    public static function get_mapping(issuer $issuer): array {
        $result = array_fill_keys(providers::FIELDS, '');
        $result['managerfield'] = '';
        $byinternal = array_flip(self::INTERNAL);
        foreach (user_field_mapping::get_records(['issuerid' => $issuer->get('id')]) as $mapping) {
            $internal = $mapping->get('internalfield');
            if (isset($byinternal[$internal])) {
                $result[$byinternal[$internal]] = $mapping->get('externalfield');
            } else if (str_starts_with($internal, 'profile_field_') && $result['managerfield'] === '') {
                $result['manager'] = $mapping->get('externalfield');
                $result['managerfield'] = $internal;
            }
        }
        return $result;
    }

    /**
     * Create or update the issuer of the assistant, apply the mapping and enable auth_oauth2.
     *
     * Expected fields of $data: name, baseurl, clientid, clientsecret (empty keeps the stored secret), loginscopes,
     * alloweddomains, requireconfirmation (missing means on), emailverified, image (empty or an address of this site),
     * claim_<field> for every field of providers::FIELDS and managerfield.
     *
     * If the core cannot read the endpoints, a new issuer is removed again and an existing issuer gets back its
     * previous fields, endpoints and user field mapping, so that a failed change never leaves the login without
     * endpoints.
     *
     * @param \stdClass $data Data of the form.
     * @return issuer
     * @throws \moodle_exception discoveryfailed if the core cannot read the endpoints.
     */
    public static function save(\stdClass $data): issuer {
        require_capability('moodle/site:config', \context_system::instance());
        login_settings::ensure_backup();
        $existing = self::get_issuer();
        $baseurl = connection_tester::normalise_issuer_url((string) $data->baseurl);
        $record = (object) [
            'name' => (string) $data->name,
            'loginpagename' => (string) $data->name,
            'baseurl' => $baseurl,
            'clientid' => trim((string) $data->clientid),
            'loginscopes' => trim((string) $data->loginscopes) ?: 'openid profile email',
            'loginscopesoffline' => trim((string) $data->loginscopes) ?: 'openid profile email',
            'alloweddomains' => trim((string) ($data->alloweddomains ?? '')),
            // Confirmation stays on unless the form switched it off explicitly (US-E16-002, QA-S0.1.0-001).
            'requireconfirmation' => (property_exists($data, 'requireconfirmation') && empty($data->requireconfirmation))
                ? 0 : 1,
            'showonloginpage' => issuer::LOGINONLY,
            'image' => '',
            'enabled' => 1,
        ];
        $secret = trim((string) ($data->clientsecret ?? ''));
        if ($secret !== '') {
            $record->clientsecret = $secret;
        }
        $created = false;
        $snapshot = $existing ? self::snapshot($existing) : null;
        if ($existing) {
            $record->id = $existing->get('id');
            $issuer = api::update_issuer($record);
        } else {
            $record->servicetype = 'custom';
            $issuer = new issuer(0, $record);
            $issuer->create();
            $created = true;
        }
        try {
            \core\oauth2\service\custom::discover_endpoints($issuer);
        } catch (\Throwable $e) {
            if ($created) {
                // The core removes endpoints and system account with the issuer, but not the user field mappings.
                foreach (user_field_mapping::get_records(['issuerid' => $issuer->get('id')]) as $mapping) {
                    $mapping->delete();
                }
                api::delete_issuer($issuer->get('id'));
            } else if ($snapshot !== null) {
                self::restore($snapshot);
            }
            throw new \moodle_exception('error_discoveryfailed', 'local_ltqsso');
        }
        $issuer = new issuer($issuer->get('id'));
        $image = trim((string) ($data->image ?? ''));
        $issuer->set('image', $image);
        $issuer->update();
        set_config('issuerid', $issuer->get('id'), 'local_ltqsso');
        set_config('emailverified', empty($data->emailverified) ? 0 : 1, 'local_ltqsso');
        self::apply_mapping($issuer, $data);
        login_settings::enable_auth('oauth2');
        \local_ltqsso\event\configuration_updated::create_for_area('oidc', providers::OIDC)->trigger();
        return $issuer;
    }

    /**
     * Fields, endpoints and user field mapping of an issuer, to restore them after a failed discovery.
     *
     * @param issuer $issuer Issuer.
     * @return array Keys record, endpoints and mappings.
     */
    private static function snapshot(issuer $issuer): array {
        $id = $issuer->get('id');
        $strip = fn(\stdClass $record): \stdClass => (object) array_diff_key(
            (array) $record,
            array_flip(['id', 'timecreated', 'timemodified', 'usermodified'])
        );
        return [
            'record' => $strip($issuer->to_record()),
            'endpoints' => array_map(fn($item) => $strip($item->to_record()), endpoint::get_records(['issuerid' => $id])),
            'mappings' => array_map(
                fn($item) => $strip($item->to_record()),
                user_field_mapping::get_records(['issuerid' => $id])
            ),
            'id' => $id,
        ];
    }

    /**
     * Restore an issuer from a snapshot: fields, endpoints and user field mapping.
     *
     * @param array $snapshot Result of snapshot().
     * @return void
     */
    private static function restore(array $snapshot): void {
        $issuer = new issuer($snapshot['id']);
        foreach ((array) $snapshot['record'] as $field => $value) {
            $issuer->set($field, $value);
        }
        $issuer->update();
        foreach (endpoint::get_records(['issuerid' => $snapshot['id']]) as $item) {
            $item->delete();
        }
        foreach ($snapshot['endpoints'] as $record) {
            (new endpoint(0, $record))->create();
        }
        foreach (user_field_mapping::get_records(['issuerid' => $snapshot['id']]) as $item) {
            $item->delete();
        }
        foreach ($snapshot['mappings'] as $record) {
            (new user_field_mapping(0, $record))->create();
        }
    }

    /**
     * Replace the user field mapping of the issuer with the mapping of the form.
     *
     * @param issuer $issuer Issuer.
     * @param \stdClass $data Data of the form with claim_<field> and managerfield.
     * @return void
     */
    public static function apply_mapping(issuer $issuer, \stdClass $data): void {
        foreach (user_field_mapping::get_records(['issuerid' => $issuer->get('id')]) as $mapping) {
            $mapping->delete();
        }
        $internal = self::INTERNAL;
        $managerfield = (string) ($data->managerfield ?? '');
        if ($managerfield !== '' && array_key_exists($managerfield, compat::profile_fields())) {
            $internal['manager'] = $managerfield;
        }
        foreach ($internal as $field => $internalfield) {
            $claim = trim((string) ($data->{'claim_' . $field} ?? ''));
            if ($claim === '') {
                continue;
            }
            $mapping = new user_field_mapping(0, (object) [
                'issuerid' => $issuer->get('id'),
                'externalfield' => $claim,
                'internalfield' => $internalfield,
            ]);
            $mapping->create();
        }
    }
}
