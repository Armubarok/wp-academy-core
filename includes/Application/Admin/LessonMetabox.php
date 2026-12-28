<?php
/**
 * Lesson Metaboxes.
 *
 * @package WPAcademy\Application\Admin
 */

declare(strict_types=1);

namespace WPAcademy\Application\Admin;

use WPAcademy\Application\Content\PricingValidator;
use WPAcademy\Application\Section\SectionService;
use WPAcademy\Domain\Course\CourseRepositoryInterface;

class LessonMetabox
{
    private const POST_TYPE = 'wp_academy_lesson';
    private const COURSE_POST_TYPE = 'wp_academy_course';
    private const NONCE_ACTION = 'wp_academy_lesson_metabox_save';
    private const NONCE_NAME = 'wp_academy_lesson_nonce';
    public const META_COURSE_ID = '_wp_academy_course_id';
    public const META_SECTION_ID = '_wp_academy_section_id';
    public const META_SORT_ORDER = '_wp_academy_sort_order';
    public const META_PRICING_MODE = '_wp_academy_pricing_mode';
    public const META_PRICE = '_wp_academy_price';
    private const META_DRIP_ENABLED = '_wp_academy_drip_enabled';
    private const META_DRIP_DELAY_DAYS = '_wp_academy_drip_delay_days';

    private InstructorAuthorization $authorization;
    private CourseRepositoryInterface $courseRepository;
    private ?SectionService $sectionService;
    private PricingValidator $pricingValidator;

    public function __construct(
        InstructorAuthorization $authorization, 
        CourseRepositoryInterface $courseRepository,
        ?SectionService $sectionService = null
    ) {
        $this->authorization = $authorization;
        $this->courseRepository = $courseRepository;
        $this->sectionService = $sectionService;
        $this->pricingValidator = new PricingValidator();
    }

    /**
     * Initialize WordPress hooks for the metabox.
     *
     * @return void
     */
    public function init(): void
    {
        add_action('add_meta_boxes', [$this, 'addMetaBoxes']);
        add_action('save_post_' . self::POST_TYPE, [$this, 'savePost'], 10, 2);
        add_action('admin_enqueue_scripts', [$this, 'enqueueScripts']);
    }

    public function enqueueScripts(string $hook): void
    {
        if (in_array($hook, ['post.php', 'post-new.php'], true)) {
            $screen = get_current_screen();
            if ($screen && $screen->post_type === self::POST_TYPE) {
                wp_enqueue_style(
                    'wp-academy-admin-dashboard',
                    plugin_dir_url(dirname(__DIR__, 2)) . 'assets/css/admin-dashboard.css',
                    [],
                    '1.1.0'
                );
            }
        }
    }

    /**
     * Register metaboxes for the Lesson post type.
     *
     * @return void
     */
    public function addMetaBoxes(): void
    {
        add_meta_box(
            'wp_academy_lesson_course_association',
            esc_html__('Course & Section Settings', 'wp-academy-core'),
            [$this, 'renderCourseAssociationMetabox'],
            self::POST_TYPE,
            'side',
            'high'
        );

        add_meta_box(
            'wp_academy_lesson_pricing',
            esc_html__('Lesson Pricing & Access', 'wp-academy-core'),
            [$this, 'renderPricingMetabox'],
            self::POST_TYPE,
            'side',
            'default'
        );
    }

    /**
     * Render the Course & Section Association metabox.
     *
     * @param \WP_Post $post
     * @return void
     */
    public function renderCourseAssociationMetabox(\WP_Post $post): void
    {
        // Add nonce for security
        wp_nonce_field(self::NONCE_ACTION, self::NONCE_NAME);

        // Retrieve current values
        $currentCourseId = (int) get_post_meta($post->ID, self::META_COURSE_ID, true);
        $currentSectionId = (int) get_post_meta($post->ID, self::META_SECTION_ID, true);
        $currentSortOrder = (int) get_post_meta($post->ID, self::META_SORT_ORDER, true);
        if ($currentSortOrder <= 0) {
            $currentSortOrder = 1;
        }

        // Retrieve current Drip Settings
        $dripEnabled = get_post_meta($post->ID, self::META_DRIP_ENABLED, true) === '1';
        $dripDelayDays = (int) get_post_meta($post->ID, self::META_DRIP_DELAY_DAYS, true);

        // Fetch eligible courses for the dropdown
        $queryArgs = [
            'post_type'      => self::COURSE_POST_TYPE,
            'post_status'    => ['publish', 'draft'],
            'posts_per_page' => -1,
            'orderby'        => 'title',
            'order'          => 'ASC',
        ];

        // Instructors only see their own courses
        if (!current_user_can('edit_others_academy_courses')) {
            $queryArgs['author'] = get_current_user_id();
        }

        $courses = get_posts($queryArgs);

        // Fetch sections for the courses
        $sectionsByCourse = [];
        if ($this->sectionService !== null) {
            foreach ($courses as $c) {
                $cSecs = $this->sectionService->getSectionsByCourse($c->ID);
                if (!empty($cSecs)) {
                    $sectionsByCourse[$c->ID] = [
                        'course_title' => $c->post_title,
                        'sections'     => $cSecs,
                    ];
                }
            }
        }

        $globalDripEnabled = (bool) get_option('wp_academy_enable_drip_content', false);

        ?>
        <p>
            <label for="wp_academy_course_id"><strong><?php esc_html_e('Associated Course:', 'wp-academy-core'); ?></strong></label>
            <br />
            <select id="wp_academy_course_id" name="wp_academy_course_id" style="width:100%; max-width:100%; box-sizing:border-box; margin-top:4px;">
                <option value="0"><?php esc_html_e('&mdash; Select Course &mdash;', 'wp-academy-core'); ?></option>
                <?php foreach ($courses as $coursePost): ?>
                    <option value="<?php echo esc_attr((string) $coursePost->ID); ?>" <?php selected($currentCourseId, $coursePost->ID); ?>>
                        <?php echo esc_html($coursePost->post_title); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </p>

        <p>
            <label for="wp_academy_section_id"><strong><?php esc_html_e('Curriculum Section:', 'wp-academy-core'); ?></strong></label>
            <br />
            <select id="wp_academy_section_id" name="wp_academy_section_id" style="width:100%; max-width:100%; box-sizing:border-box; margin-top:4px;">
                <option value="0"><?php esc_html_e('&mdash; Select Section &mdash;', 'wp-academy-core'); ?></option>
                <?php if (!empty($sectionsByCourse)): ?>
                    <?php foreach ($sectionsByCourse as $cId => $data): ?>
                        <optgroup label="<?php echo esc_attr($data['course_title']); ?>">
                            <?php foreach ($data['sections'] as $sec): ?>
                                <option value="<?php echo esc_attr((string) $sec->getId()); ?>" <?php selected($currentSectionId, $sec->getId()); ?> data-course-id="<?php echo esc_attr((string)$cId); ?>">
                                    <?php echo esc_html($sec->getTitle()); ?>
                                </option>
                            <?php endforeach; ?>
                        </optgroup>
                    <?php endforeach; ?>
                <?php endif; ?>
            </select>
            <span class="description" style="font-size:12px; display:block; margin-top:3px;">
                <?php esc_html_e('Sections must be created in the Course editor before assigning.', 'wp-academy-core'); ?>
            </span>
        </p>

        <p>
            <label for="wp_academy_sort_order"><strong><?php esc_html_e('Sort Order within Section:', 'wp-academy-core'); ?></strong></label>
            <br />
            <input type="number" id="wp_academy_sort_order" name="wp_academy_sort_order" min="1" value="<?php echo esc_attr((string) $currentSortOrder); ?>" style="width:100%; margin-top:4px;" />
            <span class="description" style="font-size:12px; display:block; margin-top:3px;">
                <?php esc_html_e('Position of this lesson relative to others in the section (1, 2, 3...).', 'wp-academy-core'); ?>
            </span>
        </p>
        
        <?php if ($globalDripEnabled): ?>
            <hr style="margin:14px 0;">
            <p>
                <label for="wp_academy_drip_enabled">
                    <input type="checkbox" id="wp_academy_drip_enabled" name="wp_academy_drip_enabled" value="1" <?php checked($dripEnabled); ?>>
                    <?php esc_html_e('Enable Drip Content for this Lesson', 'wp-academy-core'); ?>
                </label>
            </p>
            <p>
                <label for="wp_academy_drip_delay_days"><?php esc_html_e('Drip Delay (Days):', 'wp-academy-core'); ?></label><br>
                <input type="number" id="wp_academy_drip_delay_days" name="wp_academy_drip_delay_days" value="<?php echo esc_attr((string)$dripDelayDays); ?>" min="0" style="width:100%;">
                <span class="description" style="font-size:12px; display:block; margin-top:3px;">
                    <?php esc_html_e('Number of days after enrollment this lesson becomes available.', 'wp-academy-core'); ?>
                </span>
            </p>
        <?php endif; ?>
        <?php
    }

    /**
     * Render Lesson Pricing metabox.
     *
     * @param \WP_Post $post
     * @return void
     */
    public function renderPricingMetabox(\WP_Post $post): void
    {
        $pricingMode = get_post_meta($post->ID, self::META_PRICING_MODE, true);
        if (empty($pricingMode)) {
            $pricingMode = 'inherit';
        }
        $price = get_post_meta($post->ID, self::META_PRICE, true);

        ?>
        <p>
            <label for="wp_academy_lesson_pricing_mode"><strong><?php esc_html_e('Access & Pricing Mode:', 'wp-academy-core'); ?></strong></label><br>
            <select name="wp_academy_pricing_mode" id="wp_academy_lesson_pricing_mode" style="width:100%; max-width:100%; box-sizing:border-box; margin-top:4px;">
                <option value="inherit" <?php selected($pricingMode, 'inherit'); ?>><?php esc_html_e('Inherit Course Access', 'wp-academy-core'); ?></option>
                <option value="free" <?php selected($pricingMode, 'free'); ?>><?php esc_html_e('Free (Free Preview / Sample)', 'wp-academy-core'); ?></option>
                <option value="paid" <?php selected($pricingMode, 'paid'); ?>><?php esc_html_e('Paid (Individual Purchase)', 'wp-academy-core'); ?></option>
            </select>
        </p>

        <p id="wpa_lesson_price_row" style="<?php echo $pricingMode === 'paid' ? '' : 'display:none;'; ?>">
            <label for="wp_academy_lesson_price"><strong><?php esc_html_e('Individual Lesson Price:', 'wp-academy-core'); ?></strong></label><br>
            <input type="number" step="0.01" min="0" name="wp_academy_price" id="wp_academy_lesson_price" value="<?php echo esc_attr((string)$price); ?>" style="width:100%; margin-top:4px;" placeholder="0.00" />
            <span class="description" style="font-size:12px; display:block; margin-top:3px;"><?php esc_html_e('Price if purchased separately from the course.', 'wp-academy-core'); ?></span>
        </p>

        <script>
            (function() {
                var select = document.getElementById('wp_academy_lesson_pricing_mode');
                var priceRow = document.getElementById('wpa_lesson_price_row');
                if (select && priceRow) {
                    select.addEventListener('change', function() {
                        priceRow.style.display = this.value === 'paid' ? 'block' : 'none';
                    });
                }
            })();
        </script>
        <?php
    }

    /**
     * Handle saving the Lesson metabox data.
     *
     * @param int $postId
     * @param \WP_Post $post
     * @return void
     */
    public function savePost(int $postId, \WP_Post $post): void
    {
        // 1. Verify Nonce
        if (!isset($_POST[self::NONCE_NAME]) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST[self::NONCE_NAME])), self::NONCE_ACTION)) {
            return;
        }

        // 2. Prevent autosave
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        // 3. Prevent revisions
        if (wp_is_post_revision($postId)) {
            return;
        }

        // 4. Check base capabilities
        if (!current_user_can('edit_academy_courses')) {
            return;
        }

        // 5. Sanitize Course Input
        $selectedCourseId = isset($_POST['wp_academy_course_id']) ? absint($_POST['wp_academy_course_id']) : 0;

        if ($selectedCourseId > 0) {
            // 6. Enforce Ownership and Security Rules for the selected course
            try {
                $this->authorization->authorize($selectedCourseId, self::COURSE_POST_TYPE);
            } catch (\Exception $e) {
                // Course doesn't exist, is the wrong post type, or user isn't authorized to associate with it.
                return;
            }
        }

        // 7. Safe persistence: Course ID
        update_post_meta($postId, self::META_COURSE_ID, $selectedCourseId);

        // 8. Safe persistence: Section ID
        $selectedSectionId = isset($_POST['wp_academy_section_id']) ? absint($_POST['wp_academy_section_id']) : 0;
        if ($selectedSectionId > 0) {
            if ($this->sectionService !== null) {
                try {
                    $sec = $this->sectionService->getSection($selectedSectionId);
                    if ($sec) {
                        // If courseId was not specified or matches section parent, auto-align courseId
                        if ($selectedCourseId <= 0) {
                            update_post_meta($postId, self::META_COURSE_ID, $sec->getCourseId());
                        }
                    }
                } catch (\Throwable $e) {
                    // Ignore section lookup failure
                }
            }
            update_post_meta($postId, self::META_SECTION_ID, $selectedSectionId);
        } else {
            delete_post_meta($postId, self::META_SECTION_ID);
        }

        // 9. Safe persistence: Sort Order
        $sortOrder = isset($_POST['wp_academy_sort_order']) ? absint($_POST['wp_academy_sort_order']) : 1;
        update_post_meta($postId, self::META_SORT_ORDER, $sortOrder > 0 ? $sortOrder : 1);

        $pricingMode = null;
        if (isset($_POST['wp_academy_pricing_mode'])) {
            $pricingModeRaw = sanitize_text_field(wp_unslash($_POST['wp_academy_pricing_mode']));
            $pricingMode = in_array($pricingModeRaw, ['inherit', 'free', 'paid'], true) ? $pricingModeRaw : 'inherit';
            update_post_meta($postId, self::META_PRICING_MODE, $pricingMode);
        }

        if (isset($_POST['wp_academy_price'])) {
            $priceRaw = sanitize_text_field(wp_unslash($_POST['wp_academy_price']));
            $price = is_numeric($priceRaw) ? max(0.0, (float) $priceRaw) : 0.0;
            $configOption = get_option('wp_academy_configuration', []);
            $currency = is_array($configOption) && !empty($configOption['default_currency'])
                ? strtoupper((string) $configOption['default_currency'])
                : 'USD';
            if ($pricingMode !== 'paid' || $this->pricingValidator->isValid('paid', (int) round($price * 100), $currency)) {
                update_post_meta($postId, self::META_PRICE, $price);
            }
        }

        // 11. Safe persistence: Drip Content
        $globalDripEnabled = (bool) get_option('wp_academy_enable_drip_content', false);
        if ($globalDripEnabled) {
            $dripEnabled = isset($_POST['wp_academy_drip_enabled']) ? '1' : '0';
            $dripDelayDays = isset($_POST['wp_academy_drip_delay_days']) ? absint($_POST['wp_academy_drip_delay_days']) : 0;
            
            update_post_meta($postId, self::META_DRIP_ENABLED, $dripEnabled);
            update_post_meta($postId, self::META_DRIP_DELAY_DAYS, $dripDelayDays);
        }
    }
}
