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
 * Tests for the per-site browser storage namespace.
 *
 * @package    local_chronifysupport
 * @category   test
 * @copyright  2026 ChronifyAI, LLC (https://chronify.support/)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_chronifysupport;

#[\PHPUnit\Framework\Attributes\CoversClass(hook_callbacks::class)]
/**
 * Tests for the per-site browser storage namespace.
 *
 * @covers \local_chronifysupport\hook_callbacks::storage_scope_js
 */
final class storage_scope_test extends \advanced_testcase {
    /**
     * Without a client ID the keys keep their plain names, so nothing is emitted.
     */
    public function test_no_script_without_client_id(): void {
        $this->resetAfterTest();
        unset_config('client_id', 'local_chronifysupport');

        $this->assertSame('', hook_callbacks::storage_scope_js());
    }

    /**
     * The suffix is derived from the client ID: sites with different client IDs get different suffixes.
     */
    public function test_suffix_depends_on_client_id(): void {
        $this->resetAfterTest();

        set_config('client_id', 'client-a', 'local_chronifysupport');
        $first = hook_callbacks::storage_scope_js();
        set_config('client_id', 'client-b', 'local_chronifysupport');
        $second = hook_callbacks::storage_scope_js();

        $this->assertStringContainsString('.' . substr(md5('client-a'), 0, 8), $first);
        $this->assertStringContainsString('.' . substr(md5('client-b'), 0, 8), $second);
        $this->assertNotSame($first, $second);
    }

    /**
     * Only the plugin's own keys are scoped, the visitor key is left alone, and the script is safe to run twice.
     */
    public function test_script_scope_rules(): void {
        $this->resetAfterTest();
        set_config('client_id', 'client-a', 'local_chronifysupport');

        $js = hook_callbacks::storage_scope_js();

        $this->assertStringContainsString("'local_chronifysupport_'", $js);
        $this->assertStringContainsString("'visitor_key'", $js);
        $this->assertStringContainsString('__chronifyScoped', $js);
        $this->assertStringContainsString('__chronifyScopeKey', $js);
        // The secret and the client ID itself never appear in the page.
        $this->assertStringNotContainsString('client-a', $js);
    }

    /**
     * The client ID is not written into the script itself, and the output is valid inside an inline script.
     */
    public function test_script_is_safe_for_inline_use(): void {
        $this->resetAfterTest();
        set_config('client_id', '</script><b>x', 'local_chronifysupport');

        $js = hook_callbacks::storage_scope_js();

        $this->assertStringNotContainsString('</script>', $js);
        $this->assertStringNotContainsString('<b>', $js);
    }
}
