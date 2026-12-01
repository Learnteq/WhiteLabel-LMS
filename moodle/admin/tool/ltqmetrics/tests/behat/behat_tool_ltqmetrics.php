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
 * Behat steps of tool_ltqmetrics.
 *
 * @package    tool_ltqmetrics
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.

require_once(__DIR__ . '/../../../../../lib/behat/behat_base.php');

use Behat\Mink\Exception\ExpectationException;

/**
 * Steps for the metrics endpoint, its settings and its diagnostics.
 *
 * @package    tool_ltqmetrics
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_tool_ltqmetrics extends behat_base {
    /**
     * Pages of the plugin for the step "I am on the "tool_ltqmetrics > ..." page".
     *
     * Recognised names: Diagnostics, Settings.
     *
     * @param string $page Name of the page.
     * @return moodle_url
     */
    protected function resolve_page_url(string $page): moodle_url {
        return match (strtolower($page)) {
            'diagnostics' => new moodle_url('/admin/tool/ltqmetrics/index.php'),
            'settings' => new moodle_url('/admin/settings.php', ['section' => 'tool_ltqmetrics_settings']),
            default => throw new Exception("Unknown page '{$page}' of tool_ltqmetrics."),
        };
    }

    /**
     * Switch the endpoint on and store the token in a token file in the data directory of the test site.
     *
     * @Given /^the ltq metrics endpoint is enabled with the token "(?P<token_string>[A-Za-z0-9._-]+)"$/
     * @param string $token Token.
     */
    public function the_ltq_metrics_endpoint_is_enabled_with_the_token(string $token): void {
        global $CFG;
        $path = $CFG->dataroot . '/tool_ltqmetrics_token';
        file_put_contents($path, $token . "\n");
        set_config('tokenfile', $path, 'tool_ltqmetrics');
        set_config('enabled', 1, 'tool_ltqmetrics');
    }

    /**
     * Request the endpoint over HTTP and check the status, optionally with a token.
     *
     * @Then /^the ltq metrics endpoint should answer "(?P<status_string>\d{3})"(?: with the token "(?P<token_string>[^"]*)")?$/
     * @param string $status Expected HTTP status.
     * @param string $token Token, empty for a request without Authorization header.
     */
    public function the_ltq_metrics_endpoint_should_answer(string $status, string $token = ''): void {
        $response = $this->request_endpoint($token);
        if ((string) $response['status'] !== $status) {
            throw new ExpectationException(
                "The endpoint answered {$response['status']} instead of {$status}.",
                $this->getSession()
            );
        }
        if ($status !== '200' && $response['body'] !== '') {
            throw new ExpectationException('The error answer of the endpoint has a body.', $this->getSession());
        }
    }

    /**
     * Request the endpoint with a token and check that the answer contains a text.
     *
     * @Then /^the ltq metrics endpoint should return "(?P<text_string>(?:[^"]|\\")*)" with the token "(?P<token_string>[^"]*)"$/
     * @param string $text Expected text.
     * @param string $token Token.
     */
    public function the_ltq_metrics_endpoint_should_return(string $text, string $token): void {
        $response = $this->request_endpoint($token);
        if ($response['status'] !== 200 || !str_contains($response['body'], $text)) {
            throw new ExpectationException("The endpoint did not return '{$text}'.", $this->getSession());
        }
        if (!str_starts_with($response['type'], 'text/plain; version=0.0.4')) {
            throw new ExpectationException("Unexpected content type '{$response['type']}'.", $this->getSession());
        }
    }

    /**
     * Open a page of the plugin and check that access is denied. The step returns to the home page afterwards,
     * because the error page would otherwise fail the check for exceptions after the step.
     *
     * @Then /^the ltq metrics page "(?P<page_string>Diagnostics|Settings)" should deny access$/
     * @param string $page Page name.
     */
    public function the_ltq_metrics_page_should_deny_access(string $page): void {
        $this->getSession()->visit($this->locate_path($this->resolve_page_url($page)->out_as_local_url(false)));
        $text = $this->getSession()->getPage()->getText();
        // Pages outside the admin tree of the person report a section error, the others deny access.
        $denied = str_contains($text, get_string('accessdenied', 'admin'))
            || str_contains($text, get_string('sectionerror', 'admin'))
            || str_contains($text, explode('(', get_string('nopermissions', 'error', ''))[0]);
        $this->getSession()->visit($this->locate_path('/'));
        if (!$denied) {
            throw new ExpectationException("Access to {$page} was not denied.", $this->getSession());
        }
    }

    /**
     * Wait until no CSS transition runs and move the pointer to the page heading, so that accessibility checks after
     * a click do not measure an intermediate state of a hover effect.
     *
     * @Given /^the ltq metrics diagnostics are at rest$/
     */
    public function the_ltq_metrics_diagnostics_are_at_rest(): void {
        if (!$this->running_javascript()) {
            return;
        }
        $this->find('css', '#tool-ltqmetrics-config-heading')->mouseOver();
        $script = 'return document.getAnimations().filter((a) => a instanceof CSSTransition && a.playState === "running").length;';
        $this->spin(function () use ($script): bool {
            return (int) $this->evaluate_script($script) === 0;
        }, [], behat_base::get_reduced_timeout(), new ExpectationException(
            'A CSS transition of the diagnostics is still running.',
            $this->getSession()
        ));
    }

    /**
     * Check that the page fits into the width of the viewport (WCAG 1.4.10 Reflow); wide tables scroll inside their
     * own focusable region.
     *
     * @Then /^the ltq metrics page should not scroll horizontally$/
     */
    public function the_ltq_metrics_page_should_not_scroll_horizontally(): void {
        if (!$this->running_javascript()) {
            throw new \Moodle\BehatExtension\Exception\SkippedException('The width of the page needs JavaScript.');
        }
        $script = 'return document.documentElement.scrollWidth - document.documentElement.clientWidth;';
        $overflow = (int) $this->evaluate_script($script);
        if ($overflow > 0) {
            throw new ExpectationException("The page is {$overflow} pixels wider than the viewport.", $this->getSession());
        }
    }

    /**
     * Send a request to the endpoint of the test site.
     *
     * @param string $token Token, empty for none.
     * @return array With keys status (int), type (string) and body (string).
     */
    private function request_endpoint(string $token): array {
        $url = $this->locate_path('/admin/tool/ltqmetrics/metrics.php');
        // The curl class of the core blocks local addresses, the test site runs on one.
        $curl = curl_init($url);
        $headers = $token === '' ? [] : ['Authorization: Bearer ' . $token];
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_FOLLOWLOCATION => false,
        ]);
        $body = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $type = (string) curl_getinfo($curl, CURLINFO_CONTENT_TYPE);
        return ['status' => $status, 'type' => $type, 'body' => $body === false ? '' : (string) $body];
    }
}
