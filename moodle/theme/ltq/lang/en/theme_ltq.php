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
 * Language strings for theme_ltq (en).
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['activitynav:locked'] = 'Next activity locked:';
$string['activitynav:next'] = 'Next:';
$string['activitynav:previous'] = 'Previous:';
$string['appearance'] = 'Appearance';
$string['brandcolour'] = 'Brand colour';
$string['brandcolour_desc'] = 'Primary colour of your organisation as #rrggbb. The theme derives a full tone scale from it and checks every text and control colour in light and dark mode against WCAG 2.2 AA (4.5:1 for text, 3:1 for controls). A colour that does not reach these values is moved to the nearest conformant step; both values are shown. Leave empty for the default colour.';
$string['brandcolourconformant'] = 'Brand colour {$a->input} meets all contrast requirements. Buttons use {$a->light} in light mode ({$a->lightratio}:1 with white text) and {$a->dark} in dark mode.';
$string['brandcolourcorrected'] = 'Conformant variant: your brand colour {$a->input} does not reach the required contrast everywhere. Buttons and links therefore use {$a->light} in light mode ({$a->lightratio}:1 with white text) and {$a->dark} in dark mode. Your colour stays the anchor of the tone scale.';
$string['brandcolourinvalid'] = 'Invalid colour "{$a}". Enter a hexadecimal colour such as #0b5cad.';
$string['brandcolournoconformant'] = 'No conformant variant could be found for the colour "{$a}". The previous brand colour stays active.';
$string['check_colourmode'] = 'Colour mode of theme_ltq';
$string['check_colourmode_core'] = 'The theme uses the colour modes of Moodle.';
$string['check_colourmode_coreoff'] = 'Moodle brings its own colour modes, but they are switched off. The theme uses its own colour mode layer, so the header toggle, the user menu and the appearance page keep working. To hand the colour mode over to Moodle, switch colour modes on in the Boost settings.';
$string['check_colourmode_own'] = 'The theme uses its own colour mode layer.';
$string['check_customscss'] = 'Additional SCSS of theme_ltq';
$string['check_customscss_error'] = 'The stored additional SCSS is not applied because it contains an error (checked {$a}). The theme, the tokens and the brand colour are compiled without it.';
$string['check_customscss_ok'] = 'The additional SCSS is applied or empty.';
$string['choosereadme'] = 'LTQ is a child theme of Boost built on the design tokens of the design system: brand colour with contrast check, light and dark mode, local fonts and accessible defaults.';
$string['colourmode'] = 'Colour mode';
$string['colourmode:auto'] = 'Follow system setting';
$string['colourmode:dark'] = 'Dark';
$string['colourmode:light'] = 'Light';
$string['colourmode_help'] = 'Choose light or dark, or follow the setting of your device. The header toggle, the user menu and this page always show the same choice.';
$string['colourmodesaved'] = 'Your colour mode has been saved.';
$string['colourmodesdisabled'] = 'Colour modes are switched off on this site.';
$string['configtitle'] = 'LTQ';
$string['corecolourmode'] = 'Colour modes of Moodle';
$string['corecolourmode_desc'] = 'This Moodle version has its own colour modes. The theme uses them, so there is only one colour mode and one preference. Switch colour modes on or off and choose the default mode in the <a href="{$a}">Boost settings</a> (tab Advanced settings).';
$string['corecolourmodeoff'] = 'Colour modes of Moodle are switched off';
$string['corecolourmodeoff_desc'] = 'This Moodle version brings its own colour modes, but they are switched off. The theme therefore uses its own colour mode layer with the settings on this page. To hand the colour mode over to Moodle, switch colour modes on in the <a href="{$a}">Boost settings</a> (tab Advanced settings); preferences already chosen are taken over.';
$string['courseheader:continue'] = 'Continue learning';
$string['courseheader:count'] = '{$a->completed} of {$a->total} activities completed';
$string['courseheader:percent'] = '{$a}%';
$string['courseheader:progress'] = 'Course progress:';
$string['courseheader:start'] = 'Start course';
$string['customscss'] = 'Additional SCSS';
$string['customscss_desc'] = 'SCSS added after the theme. It is checked before saving: first on its own, then together with the whole theme in a staging run. Code with errors is not saved and never goes live; the last valid CSS stays active. Use the tokens (var(--ltq-...)) instead of fixed colours.';
$string['customscssinvalid'] = 'The SCSS was not saved because it contains an error. The last valid CSS stays active. Details: {$a}';
$string['customscsstokens'] = 'The SCSS was not saved because it sets colour tokens of the theme, which would bypass the contrast check of the brand colour: {$a}. Use the brand colour setting for colours, or style elements with the existing tokens (var(--ltq-...)).';
$string['darkmode'] = 'Dark mode';
$string['defaultcolourmode'] = 'Default colour mode';
$string['defaultcolourmode_desc'] = 'Colour mode for people who have not chosen one. "Follow system setting" uses the setting of the device.';
$string['font:atkinson'] = 'Atkinson Hyperlegible (SIL OFL 1.1, local)';
$string['font:inter'] = 'Inter (SIL OFL 1.1, local, default)';
$string['font:noto'] = 'Noto Sans (provided by Moodle from 5.3, otherwise the system font)';
$string['font:system'] = 'System font';
$string['fontfamily'] = 'Font';
$string['fontfamily_desc'] = 'Font for text and headings. All fonts are delivered from this site; no external font service is used.';
$string['headertoggle'] = 'Colour mode toggle in the header';
$string['headertoggle_desc'] = 'Shows a button in the header and on the login page that switches between light and dark mode with one click. When it is hidden, people can still choose the colour mode in the user menu and in their preferences.';
$string['locked'] = 'Locked';
$string['logo'] = 'Logo';
$string['logo_desc'] = 'SVG or PNG, shown in the header and on the login page. Scripts and external references are removed from SVG files.';
$string['logoalt'] = 'Alternative text of the logo';
$string['logoalt_desc'] = 'Text read out instead of the logo, usually the name of your organisation. Required when a logo is set; without a logo the site name is used.';
$string['logoaltrequired'] = 'Enter an alternative text for the logo.';
$string['ltq:editexpertscss'] = 'Edit the additional SCSS of the theme';
$string['pluginname'] = 'LTQ';
$string['privacy:metadata:preference:colourmode'] = 'The colour mode chosen by the user (light, dark or follow the system setting). The same value is kept in a technically necessary browser cookie for one year, so that pages without login are shown in the chosen mode. No tracking.';
$string['privacy:preference:colourmode'] = 'Colour mode: {$a}';
$string['region-side-pre'] = 'Right';
$string['settingsadvanced'] = 'Advanced';
$string['settingsbasics'] = 'Basics';
$string['settingsbasics_desc'] = 'Logo, brand colour and font. Changes apply to all pages, the login page and both colour modes.';
$string['settingscolourmode'] = 'Colour mode';
$string['tableregion'] = 'Scrollable table: {$a}';
$string['tableregion:default'] = 'Scrollable table';
$string['tokenerror'] = 'Error in the design tokens.';
$string['tokenfileinvalid'] = 'The token file {$a} cannot be read.';
$string['usermenuitem'] = 'Colour mode: {$a}';
$string['usermenuitemselected'] = 'Colour mode: {$a} (selected)';
