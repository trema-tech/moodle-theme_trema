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

namespace theme_trema\output;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/theme/trema/lib.php');

#[\PHPUnit\Framework\Attributes\CoversClass(core_renderer::class)]
#[\PHPUnit\Framework\Attributes\CoversFunction('theme_trema_overflow_menu')]
/**
 * Output of Trema that follows the markup of Moodle 5 (Bootstrap 5 and the features of Moodle 5.2).
 *
 * Keep annotations for PHPUnit 9 and attributes for PHPUnit 10+.
 *
 * @covers \theme_trema\output\core_renderer
 * @covers ::theme_trema_overflow_menu
 *
 * @package   theme_trema
 * @copyright 2026 Trema - {@link https://trema.tech/}
 * @license   https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class moodle5_compat_test extends \advanced_testcase {
    /**
     * Renderer of the Trema theme for a page of the site.
     *
     * @return \renderer_base
     */
    private function renderer(): \renderer_base {
        global $PAGE;
        $PAGE->force_theme('trema');
        $PAGE->set_context(\context_system::instance());
        $PAGE->set_url('/');
        // The general target: in a test (CLI) the default one is the command line renderer.
        $renderer = $PAGE->get_renderer('core', null, RENDERER_TARGET_GENERAL);
        $this->assertInstanceOf(core_renderer::class, $renderer);
        return $renderer;
    }

    /**
     * Without any favicon, the one of the web server keeps the port of the site.
     */
    public function test_favicon_keeps_the_port(): void {
        global $CFG;
        $this->resetAfterTest();
        $CFG->wwwroot = 'https://moodle.example.com:8443/campus';
        $favicon = (string) $this->renderer()->favicon();
        if (file_exists($CFG->dirroot . '/theme/trema/pix/favicon.ico')) {
            $this->markTestSkipped('The theme ships its own favicon.');
        }
        $this->assertSame('https://moodle.example.com:8443/favicon.ico', $favicon);
    }

    /**
     * The modal of the course summary has the close button of Bootstrap 5.
     */
    public function test_summary_modal_close_button(): void {
        $this->resetAfterTest();
        $renderer = $this->renderer();
        $context = ['title' => 'Course', 'body' => 'Summary', 'courselink' => 'https://example.com', 'uniqid' => 7];

        $html = $renderer->render_from_template('theme_trema/course_summary_modal', $context);
        $this->assertMatchesRegularExpression('/class="btn-close"[^>]*data-bs-dismiss="modal"/', $html);
        $this->assertStringNotContainsString('&times;', $html);
        $this->assertStringNotContainsString('class="close', $html);
        $this->assertStringNotContainsString('data-dismiss', $html);
    }

    /**
     * The user menu uses the attributes of Bootstrap 5 and tells guests who they are.
     */
    public function test_user_menu(): void {
        $this->resetAfterTest();
        $renderer = $this->renderer();
        $menu = $renderer->render_from_template('core/user_menu', [
            'items' => [], 'metadata' => [], 'avatardata' => [], 'userfullname' => 'Admin', 'submenus' => [],
        ]);
        $this->assertStringContainsString('data-bs-touch="false" data-bs-interval="false" data-bs-keyboard="false"', $menu);
        $this->assertStringContainsString('data-bs-toggle="dropdown"', $menu);
        $this->assertStringNotContainsString('dropdown-menu-right', $menu);
        $this->assertStringContainsString('dropdown-menu-end', $menu);
        $this->assertDoesNotMatchRegularExpression('/ data-(touch|interval|keyboard|toggle)=/', $menu);

        $guest = $renderer->render_from_template('core/user_menu', [
            'unauthenticateduser' => ['guest' => true, 'url' => 'https://example.com/login/index.php'],
        ]);
        $this->assertStringContainsString(get_string('loggedinasguest'), $guest);
        $visitor = $renderer->render_from_template('core/user_menu', [
            'unauthenticateduser' => ['url' => 'https://example.com/login/index.php'],
        ]);
        $this->assertStringNotContainsString(get_string('loggedinasguest'), $visitor);
    }

    /**
     * The Trema footer shows the telemetry trace and the communication room of Moodle 5.
     */
    public function test_footer(): void {
        $this->resetAfterTest();
        $renderer = $this->renderer();
        $output = (object) [
            'telemetry_traceid' => 'trace-1234',
            'has_communication_links' => true,
            'communication_link' => '<a href="#room">Chat to course participants</a>',
        ];
        $html = $renderer->render_from_template('theme_trema/footer', ['output' => $output, 'footerinfo' => true]);
        $this->assertStringContainsString('<span id="telemetry_traceid" class="d-none">trace-1234</span>', $html);
        $this->assertStringContainsString('data-action="copytoclipboard"', $html);
        $this->assertStringContainsString('<a href="#room">Chat to course participants</a>', $html);

        $html = $renderer->render_from_template('theme_trema/footer', ['output' => new \stdClass(), 'footerinfo' => true]);
        $this->assertStringNotContainsString('telemetry_traceid', $html);
        $this->assertStringNotContainsString('footer-link-communication', $html);
    }

    /**
     * The logo of the navbar goes to the home page of the user, like in Boost.
     */
    public function test_navbar_logo_goes_home(): void {
        global $PAGE;
        $this->resetAfterTest();
        $this->setAdminUser();
        $renderer = $this->renderer();
        $html = $renderer->render_from_template('theme_trema/navbar', ['sitename' => 'Moodle', 'output' => new \stdClass()]);
        $home = $PAGE->navigation->action;
        $this->assertNotEmpty($home);
        $this->assertStringContainsString('href="' . s($home) . '" class="navbar-brand', $html);
    }

    /**
     * The "See more" button of the course cards keeps the Moodle attribute data-region without the Bootstrap prefix.
     */
    public function test_course_card_popover(): void {
        global $CFG, $PAGE;
        require_once($CFG->dirroot . '/course/renderer.php');
        $this->resetAfterTest();
        set_config('summarytype', 'popover', 'theme_trema');
        $course = $this->getDataGenerator()->create_course(['summary' => 'Summary of the course']);
        // The summary is formatted in the context of the course, so the page gets the course before the theme is set up.
        $PAGE->set_course($course);
        $PAGE->set_url('/course/index.php');
        $PAGE->force_theme('trema');
        $renderer = $PAGE->get_renderer('core', 'course', RENDERER_TARGET_GENERAL);
        $method = new \ReflectionMethod($renderer, 'coursecat_coursebox_content');
        $html = $method->invoke($renderer, new \coursecat_helper(), new \core_course_list_element(get_course($course->id)));

        $this->assertStringContainsString('data-region="popover-region-toggle"', $html);
        $this->assertStringNotContainsString('data-bs-region', $html);
        $this->assertStringContainsString('data-bs-toggle="popover"', $html);
        $this->assertDoesNotMatchRegularExpression('/ data-(toggle|placement|content|html|trigger)=/', $html);
    }

    /**
     * The tertiary navigation uses the accessible select menu, like Boost.
     */
    public function test_overflow_menu(): void {
        $this->resetAfterTest();
        $renderer = $this->renderer();
        $urls = ['/admin/user.php' => 'Users', '/admin/roles/manage.php' => 'Roles'];
        $select = new \url_select($urls, '/admin/user.php', null);
        $select->set_label('Navigation');
        $context = theme_trema_overflow_menu($select, $renderer);
        $this->assertSame('tertiarynavigation', $context->name ?? null);

        foreach (['drawers', 'frontpage', 'mydashboard'] as $layout) {
            $html = $renderer->render_from_template('theme_trema/' . $layout, $this->drawers_context($context));
            $this->assertStringContainsString('class="tertiary-navigation-selector"', $html, $layout);
            $this->assertStringContainsString('Roles', $html, $layout);
            $this->assertStringNotContainsString('url_select_f', $html, $layout);
        }
    }

    /**
     * Minimal context of the drawers layout with the tertiary navigation.
     *
     * @param \stdClass $overflow
     * @return array
     */
    private function drawers_context(\stdClass $overflow): array {
        return [
            'output' => new \stdClass(), 'sitename' => 'Moodle', 'bodyattributes' => '', 'overflow' => $overflow,
            'secondarymoremenu' => false, 'headercontent' => false,
        ];
    }
}
