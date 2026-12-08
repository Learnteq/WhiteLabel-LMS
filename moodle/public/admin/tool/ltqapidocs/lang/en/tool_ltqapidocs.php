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
 * Language strings of tool_ltqapidocs (English).
 *
 * @package    tool_ltqapidocs
 * @category   string
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['ajax'] = 'Callable from the pages (AJAX)';
$string['backtotop'] = 'Back to the list of components';
$string['capabilities'] = 'Capabilities';
$string['cli_help_openapi'] = 'Writes the OpenAPI 3.1 description of the web services of the suite (components whose plugin name starts
with ltq), generated from the definitions of the core.

Options:
  --output=PATH         Write the document to this file instead of the standard output.
  --component=NAME      Only the functions of this component, for example tool_ltqexport.
  --check               Exit code 3 if a function has missing descriptions (0 undocumented functions, US-E17-011 AK1).
  --include-custom-services
                        Also name the services created by the administration and disabled services (x-ltq-services).
                        Only for internal use: the names may carry internal information.
  --json                Write one JSON object in the format ltq-cli-result 1.0.0.
  -h, --help            Print this help.

Exit codes: 0 success, 3 undocumented functions with --check or the file could not be written, 4 invalid call.

Example:
  php admin/tool/ltqapidocs/cli/openapi.php --check --output=/tmp/ltq-openapi.json --json';
$string['cli_summary'] = 'Functions: {$a->functions}. Undocumented functions: {$a->undocumented}. Hints: {$a->hints}.';
$string['cli_unknowncomponent'] = 'The component {$a} does not belong to the suite.';
$string['cli_unknownoption'] = 'Unknown option: {$a}';
$string['cli_writefailed'] = 'The file {$a} could not be written.';
$string['cli_written'] = 'Written to {$a}.';
$string['col_default'] = 'Default';
$string['col_description'] = 'Description';
$string['col_name'] = 'Name';
$string['col_presence'] = 'Presence';
$string['col_type'] = 'Type';
$string['components'] = 'Components';
$string['deprecated'] = 'Deprecated';
$string['deprecated_removal'] = 'Not removed before {$a}.';
$string['deprecated_replacedby'] = 'Use {$a} instead.';
$string['deprecated_since'] = 'Since {$a}.';
$string['deprecated_yes'] = 'Yes.';
$string['deprecatedlabel'] = 'Deprecated';
$string['download'] = 'Download OpenAPI 3.1 description (JSON)';
$string['errorsheading'] = 'Missing descriptions:';
$string['feature_apidocs'] = 'Web service documentation';
$string['feature_apidocs_desc'] = 'Page, download and web service with the OpenAPI description of the web services of the suite. The command line stays available.';
$string['featuredisabled'] = 'The web service documentation is switched off.';
$string['featurekey'] = 'Feature key';
$string['functioncount'] = 'functions: {$a}';
$string['hintsheading'] = 'Hints:';
$string['intro'] = 'Web service functions of the plugins of the suite on this site, read from the definitions of the core. Call them with the REST protocol and a token of a service that contains the function. The OpenAPI description contains the same information for tools.';
$string['issue_ambiguousfeature'] = 'The component declares several feature keys ({$a}); the function does not name its key (ltqfeature or LTQ_FEATURE).';
$string['issue_deprecatedmismatch'] = 'The metadata mark the function as deprecated, but the function has no deprecation method of the core.';
$string['issue_deprecatednoinfo'] = 'Deprecated without since and replacement in the metadata (ltqdeprecated).';
$string['issue_invalid'] = 'The definition cannot be read: {$a}';
$string['issue_nodescription'] = 'The function has no description in db/services.php.';
$string['issue_structnodesc'] = 'List or object without description: {$a}';
$string['issue_unknownfeature'] = 'The feature key {$a} is not declared in the control console.';
$string['issue_valuenodesc'] = 'Value without description: {$a}';
$string['listof'] = 'list of {$a}';
$string['loginrequired'] = 'Login required';
$string['ltqapidocs:view'] = 'View the web service documentation of the suite';
$string['nocapabilities'] = 'None declared';
$string['nodescription'] = 'No description.';
$string['nofeature'] = 'None';
$string['nofunctions'] = 'No function matches.';
$string['noparams'] = 'No parameters.';
$string['noreturns'] = 'No return value.';
$string['noservices'] = 'None';
$string['paramsof'] = 'Parameters of {$a}';
$string['personaldata'] = 'Personal data (privacy declaration)';
$string['personaldata_unknown'] = 'Not declared';
$string['pluginname'] = 'Web service documentation';
$string['presence_always'] = 'Always';
$string['presence_optional'] = 'Optional';
$string['presence_required'] = 'Required';
$string['privacy:metadata'] = 'The web service documentation stores no personal data. It is generated from the code of the plugins.';
$string['returnsof'] = 'Return values of {$a}';
$string['search'] = 'Search functions';
$string['search_help'] = 'Name, component or description, for example export.';
$string['searchbutton'] = 'Search';
$string['searchresult'] = 'Functions matching "{$a->query}": {$a->count}.';
$string['services'] = 'Services';
$string['showall'] = 'Show all functions';
$string['since'] = 'Since';
$string['summary'] = 'Functions: {$a->functions} in {$a->components} components. Undocumented functions: {$a->undocumented}. Hints: {$a->hints}.';
$string['type'] = 'Type';
