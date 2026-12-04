<?php
/**
 * Stored addresses in link buttons must not run as script.
 *
 * These tests save addresses the way an author or editor does, then render the
 * public templates. They fail while those addresses are printed in href.
 */

declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Timber\Timber;

final class StoredLinkButtonXssTest extends TestCase
{
    private const JAVASCRIPT_ADDRESS = 'javascript:alert(1)';

    private const JAVASCRIPT_SLASH_ADDRESS = 'javascript://alert(1)';

    private const DATA_ADDRESS = 'data:text/html,hello';

    private const SAFE_ADDRESS = 'https://example.com/visit';

    private static int $editor_id;

    private static int $author_id;

    /** @var array<int, int> */
    private array $created_post_ids = array();

    public static function setUpBeforeClass(): void
    {
        self::$editor_id = self::userWithRole('editor', 'sitka-link-editor');
        self::$author_id = self::userWithRole('author', 'sitka-link-author');
    }

    protected function setUp(): void
    {
        $this->assertTrue(is_multisite());
        wp_set_current_user(self::$editor_id);
        $this->assertFalse(current_user_can('unfiltered_html'));
        $this->assertTrue(current_user_can('edit_pages'));
        $this->assertTrue(current_user_can('publish_pages'));
        $this->clearOption('standard_sock');
        $this->clearOption('degree_sock');
        $this->clearOption('contact_page_url');
        $this->clearOption('display_location_card');
    }

    protected function tearDown(): void
    {
        foreach ($this->created_post_ids as $post_id) {
            wp_delete_post($post_id, true);
        }
        wp_set_current_user(0);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function scriptableButtonAddresses(): array
    {
        return array(
            'javascript address' => array(self::JAVASCRIPT_ADDRESS),
            'javascript address with slashes' => array(self::JAVASCRIPT_SLASH_ADDRESS),
            'data address' => array(self::DATA_ADDRESS),
        );
    }

    #[DataProvider('scriptableButtonAddresses')]
    public function testAnnouncementBannerButtonDoesNotExposeScriptableAddress(string $address): void
    {
        $html = $this->renderSavedBlock(
            'bc-sitka-spruce/announcement-banner',
            array(
                'field_66e4c35bcf5ea' => 'Notice',
                '_field_66e4c35bcf5ea' => 'field_66e4c35bcf5ea',
                'field_66e4c38bcf5eb' => 'Read this',
                '_field_66e4c38bcf5eb' => 'field_66e4c38bcf5eb',
                'field_66e4c39ecf5ec' => $this->link('Open', $address),
                '_field_66e4c39ecf5ec' => 'field_66e4c39ecf5ec',
            ),
            self::$editor_id
        );

        $this->assertNoScriptableHref($html);
    }

    public function testSafeAnnouncementBannerAddressIsStillLinked(): void
    {
        $html = $this->renderSavedBlock(
            'bc-sitka-spruce/announcement-banner',
            array(
                'field_66e4c35bcf5ea' => 'Notice',
                '_field_66e4c35bcf5ea' => 'field_66e4c35bcf5ea',
                'field_66e4c38bcf5eb' => 'Read this',
                '_field_66e4c38bcf5eb' => 'field_66e4c38bcf5eb',
                'field_66e4c39ecf5ec' => $this->link('Open', self::SAFE_ADDRESS),
                '_field_66e4c39ecf5ec' => 'field_66e4c39ecf5ec',
            ),
            self::$editor_id
        );

        $this->assertStringContainsString('href="' . self::SAFE_ADDRESS . '"', $html);
    }

    public function testCalloutButtonDoesNotExposeScriptableAddress(): void
    {
        $html = $this->renderSavedBlock(
            'bc-sitka-spruce/callout',
            array(
                'field_66b1334b05e6b' => 1,
                '_field_66b1334b05e6b' => 'field_66b1334b05e6b',
                'field_66b13323cdbd0' => 'Side',
                '_field_66b13323cdbd0' => 'field_66b13323cdbd0',
                'field_673bccabb8e8e' => $this->link('Go', self::JAVASCRIPT_ADDRESS),
                '_field_673bccabb8e8e' => 'field_673bccabb8e8e',
            ),
            self::$editor_id
        );

        $this->assertStringContainsString('Go', $html);
        $this->assertNoScriptableHref($html);
    }

    public function testListingButtonDoesNotExposeScriptableAddress(): void
    {
        $html = $this->renderSavedBlock(
            'bc-sitka-spruce/listing-section-list-item-links',
            array(
                'field_671c16e16ca56' => $this->link('Go', self::JAVASCRIPT_ADDRESS),
                '_field_671c16e16ca56' => 'field_671c16e16ca56',
            ),
            self::$editor_id
        );

        $this->assertStringContainsString('Go', $html);
        $this->assertNoScriptableHref($html);
    }

    public function testContactSelectorSchedulingButtonDoesNotExposeScriptableAddress(): void
    {
        $profile_id = $this->createProfileWithSchedulingLinks();
        $html = $this->renderSavedBlock(
            'bc-sitka-spruce/contact-selector',
            array(
                'field_66a7e30d7a047' => 'People',
                '_field_66a7e30d7a047' => 'field_66a7e30d7a047',
                'field_669061d99346c' => array($profile_id),
                '_field_669061d99346c' => 'field_669061d99346c',
            ),
            self::$editor_id
        );

        $this->assertStringContainsString('Schedule', $html);
        $this->assertNoScriptableHref($html);
    }

    public function testSingleProfileSchedulingButtonDoesNotExposeScriptableAddress(): void
    {
        $profile_id = $this->createProfileWithSchedulingLinks();
        $html = $this->renderController(
            '/src/controllers/page-templates/single-profile.php',
            $profile_id
        );

        $this->assertStringContainsString('Schedule', $html);
        $this->assertNoScriptableHref($html);
    }

    public function testSinglePostSchedulingButtonDoesNotExposeScriptableAddress(): void
    {
        $profile_id = $this->createProfileWithSchedulingLinks();
        $post_id = $this->insertPost(
            array(
                'post_type' => 'post',
                'post_status' => 'publish',
                'post_title' => 'News',
                'post_author' => self::$author_id,
            )
        );
        wp_set_current_user(self::$author_id);
        $this->assertFalse(current_user_can('unfiltered_html'));
        $this->assertTrue(current_user_can('edit_post', $post_id));
        update_field('contact', $profile_id, $post_id);

        $html = $this->renderController(
            '/src/controllers/page-templates/single-post.php',
            $post_id
        );

        $this->assertStringContainsString('Schedule two', $html);
        $this->assertNoScriptableHref($html);
    }

    public function testStandardSockButtonsDoNotExposeScriptableAddresses(): void
    {
        wp_set_current_user(self::$editor_id);
        $url_field = acf_get_field('contact_page_url');
        $url_type = acf_get_field_type('url');
        $validation = $url_type->validate_value(
            true,
            self::JAVASCRIPT_SLASH_ADDRESS,
            $url_field,
            'acf[contact_page_url]'
        );
        $this->assertTrue($validation === true);
        update_field('standard_sock', $this->standardSockValue(), 'option');
        update_field('display_location_card', 1, 'option');
        update_field('contact_page_url', self::JAVASCRIPT_SLASH_ADDRESS, 'option');
        $options = get_fields('option');
        wp_set_current_user(0);

        $html = Timber::compile(
            'stories/sock/standard-sock.twig',
            array(
                'standard_sock' => $options['standard_sock'],
                'display_location_card' => $options['display_location_card'],
                'contact_page_url' => $options['contact_page_url'],
                'location' => '',
                'location_image' => '',
                'hours' => '',
                'website_manager' => array(),
            )
        );

        $this->assertStringContainsString('Sock', $html);
        $this->assertStringContainsString('Contact Information', $html);
        $this->assertNoScriptableHref($html);
    }

    public function testDegreeSockButtonsDoNotExposeScriptableAddresses(): void
    {
        wp_set_current_user(self::$editor_id);
        update_field('degree_sock', $this->degreeSockValue(), 'option');
        $degree = get_fields('option')['degree_sock'];
        wp_set_current_user(0);

        $html = Timber::compile(
            'stories/sock/degree-sock.twig',
            array(
                'enable' => $degree['enable'],
                'main_heading' => $degree['main_message']['heading'],
                'main_text' => $degree['main_message']['additional_text'],
                'message_segments' => $degree['message_segments'],
                'admissions_contact_title' => $degree['admissions_contact']['title'],
                'admissions_contact_description' => $degree['admissions_contact']['description'],
                'admissions_contact_button' => $degree['admissions_contact']['button'],
            )
        );

        $this->assertStringContainsString('Apply', $html);
        $this->assertStringContainsString('Talk', $html);
        $this->assertNoScriptableHref($html);
    }

    /**
     * @param array<string, mixed> $data
     */
    private function renderSavedBlock(string $block_name, array $data, int $user_id): string
    {
        wp_set_current_user($user_id);
        $this->assertFalse(current_user_can('unfiltered_html'));
        $content = sprintf(
            '<!-- wp:%s %s /-->',
            $block_name,
            wp_json_encode(
                array(
                    'name' => $block_name,
                    'data' => $data,
                    'mode' => 'preview',
                )
            )
        );
        $post_id = $this->insertPost(
            array(
                'post_type' => 'page',
                'post_status' => 'publish',
                'post_title' => 'Link button page',
                'post_content' => $content,
                'post_author' => $user_id,
            )
        );
        $saved = (string) get_post_field('post_content', $post_id);
        wp_set_current_user(0);

        return (string) do_blocks($saved);
    }

    private function createProfileWithSchedulingLinks(): int
    {
        wp_set_current_user(self::$author_id);
        $this->assertFalse(current_user_can('unfiltered_html'));
        $this->assertTrue(current_user_can('edit_posts'));
        $profile_id = $this->insertPost(
            array(
                'post_type' => 'profile',
                'post_status' => 'publish',
                'post_title' => 'Pat Example',
                'post_author' => self::$author_id,
            )
        );
        $this->assertTrue(current_user_can('edit_post', $profile_id));
        update_field('first_name', 'Pat', $profile_id);
        update_field('last_name', 'Example', $profile_id);
        update_field(
            'scheduling_section',
            array(
                array(
                    'scheduling_section_title' => 'Appointments',
                    'scheduling_section_description' => 'Book a time',
                    'schedule_appointment_link' => $this->link('Schedule', self::JAVASCRIPT_ADDRESS),
                    'sched_appt_link' => $this->link('Schedule two', self::DATA_ADDRESS),
                ),
            ),
            $profile_id
        );

        return $profile_id;
    }

    private function renderController(string $relative_path, int $post_id): string
    {
        $post = get_post($post_id);
        $this->assertInstanceOf(WP_Post::class, $post);
        $GLOBALS['post'] = $post;
        setup_postdata($post);
        wp_set_current_user(0);
        ob_start();
        include get_template_directory() . $relative_path;

        return (string) ob_get_clean();
    }

    /**
     * @param array<string, mixed> $post
     */
    private function insertPost(array $post): int
    {
        $post_id = wp_insert_post($post, true);
        $this->assertNotWPError($post_id);
        $post_id = (int) $post_id;
        $this->created_post_ids[] = $post_id;

        return $post_id;
    }

    /**
     * @return array<string, mixed>
     */
    private function standardSockValue(): array
    {
        return array(
            'cta' => array(
                array(
                    'headline' => 'Visit',
                    'additional_text' => 'Now',
                    'buttons' => array(
                        array(
                            'button' => $this->link('Sock', self::JAVASCRIPT_ADDRESS),
                        ),
                    ),
                ),
            ),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function degreeSockValue(): array
    {
        return array(
            'enable' => 1,
            'main_message' => array(
                'heading' => 'Degrees',
                'additional_text' => 'Text',
            ),
            'message_segments' => array(
                array(
                    'title' => 'Segment',
                    'description' => 'Details',
                    'button' => $this->link('Apply', self::DATA_ADDRESS),
                ),
            ),
            'admissions_contact' => array(
                'title' => 'Admissions',
                'description' => 'Hello',
                'button' => $this->link('Talk', self::JAVASCRIPT_ADDRESS),
            ),
        );
    }

    /**
     * @return array{title: string, url: string, target: string}
     */
    private function link(string $title, string $url): array
    {
        return array(
            'title' => $title,
            'url' => $url,
            'target' => '',
        );
    }

    private function clearOption(string $field_name): void
    {
        delete_field($field_name, 'option');
    }

    private function assertNoScriptableHref(string $html): void
    {
        preg_match_all('/href\s*=\s*(["\'])(.*?)\1/is', $html, $matches);
        foreach ($matches[2] as $href) {
            $decoded = html_entity_decode($href, ENT_QUOTES | ENT_HTML5);
            $this->assertDoesNotMatchRegularExpression(
                '/^\s*(?:javascript|data)\s*:/i',
                $decoded,
                'A stored address was printed in href: ' . $decoded
            );
        }
    }

    private function assertNotWPError(mixed $value): void
    {
        $this->assertFalse(is_wp_error($value), is_wp_error($value) ? $value->get_error_message() : '');
    }

    private static function userWithRole(string $role, string $login): int
    {
        $existing = username_exists($login);
        if ($existing) {
            return (int) $existing;
        }

        $user_id = wp_insert_user(
            array(
                'user_login' => $login,
                'user_pass' => wp_generate_password(32, true, true),
                'user_email' => $login . '@example.com',
                'role' => $role,
            )
        );
        if (is_wp_error($user_id)) {
            throw new RuntimeException($user_id->get_error_message());
        }

        return (int) $user_id;
    }
}
