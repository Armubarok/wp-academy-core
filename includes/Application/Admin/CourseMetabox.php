<?php
/**
 * Course Metaboxes.
 *
 * @package WPAcademy\Application\Admin
 */

declare(strict_types=1);

namespace WPAcademy\Application\Admin;

use WPAcademy\Application\Certificate\CertificateTemplateService;
use WPAcademy\Application\Content\PricingValidator;
use WPAcademy\Application\Enrollment\EnrollmentService;
use WPAcademy\Application\Section\SectionService;
use WPAcademy\Content\LessonPostType;

class CourseMetabox
{
    private const POST_TYPE = 'wp_academy_course';
    private const NONCE_ACTION = 'wp_academy_course_metabox_save';
    private const NONCE_NAME = 'wp_academy_course_nonce';
    private const META_CERT_ENABLED = '_wp_academy_certificate_enabled';
    public const META_CERT_TEMPLATE_ID = '_wp_academy_certificate_template_id';
    private const META_PREREQUISITE_ENABLED = '_wp_academy_prerequisite_enabled';
    private const META_PREREQUISITE_COURSE_ID = '_wp_academy_prerequisite_course_id';
    public const META_PRICING_MODE = '_wp_academy_pricing_mode';
    public const META_PRICE = '_wp_academy_price';

    private InstructorAuthorization $authorization;
    private ?SectionService $sectionService;
    private ?CertificateTemplateService $templateService;
    private ?EnrollmentService $enrollmentService;
    private PricingValidator $pricingValidator;

    public function __construct(
        InstructorAuthorization $authorization,
        ?SectionService $sectionService = null,
        ?CertificateTemplateService $templateService = null,
        ?EnrollmentService $enrollmentService = null
    ) {
        $this->authorization = $authorization;
        $this->sectionService = $sectionService;
        $this->templateService = $templateService;
        $this->enrollmentService = $enrollmentService;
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
     * Register metaboxes for the Course post type.
     *
     * @return void
     */
    public function addMetaBoxes(): void
    {
        add_meta_box(
            'wp_academy_course_curriculum',
            esc_html__('Course Curriculum (Sections)', 'wp-academy-core'),
            [$this, 'renderCurriculumMetabox'],
            self::POST_TYPE,
            'normal',
            'high'
        );

        add_meta_box(
            'wp_academy_course_pricing',
            esc_html__('Course Pricing & Access', 'wp-academy-core'),
            [$this, 'renderPricingMetabox'],
            self::POST_TYPE,
            'side',
            'default'
        );

        add_meta_box(
            'wp_academy_course_settings',
            esc_html__('Course Settings', 'wp-academy-core'),
            [$this, 'renderSettingsMetabox'],
            self::POST_TYPE,
            'side',
            'default'
        );

        add_meta_box(
            'wp_academy_course_roster',
            esc_html__('Enrolled Students', 'wp-academy-core'),
            [$this, 'renderRosterMetabox'],
            self::POST_TYPE,
            'normal',
            'default'
        );
    }

    /**
     * Render the Course Pricing & Access metabox.
     *
     * @param \WP_Post $post
     * @return void
     */
    public function renderPricingMetabox(\WP_Post $post): void
    {
        $pricingMode = get_post_meta($post->ID, self::META_PRICING_MODE, true);
        if (empty($pricingMode)) {
            $pricingMode = 'paid';
        }
        $price = get_post_meta($post->ID, self::META_PRICE, true);

        ?>
        <p>
            <label for="wp_academy_pricing_mode"><strong><?php esc_html_e('Pricing Model:', 'wp-academy-core'); ?></strong></label><br>
            <select name="wp_academy_pricing_mode" id="wp_academy_pricing_mode" style="width:100%; max-width:100%; box-sizing:border-box; margin-top:4px;">
                <option value="paid" <?php selected($pricingMode, 'paid'); ?>><?php esc_html_e('Paid Course', 'wp-academy-core'); ?></option>
                <option value="free" <?php selected($pricingMode, 'free'); ?>><?php esc_html_e('Free Course', 'wp-academy-core'); ?></option>
            </select>
        </p>
        <p id="wpa_course_price_row" style="<?php echo $pricingMode === 'free' ? 'display:none;' : ''; ?>">
            <label for="wp_academy_price"><strong><?php esc_html_e('Regular Price:', 'wp-academy-core'); ?></strong></label><br>
            <input type="number" step="0.01" min="0" name="wp_academy_price" id="wp_academy_price" value="<?php echo esc_attr((string) $price); ?>" style="width:100%; margin-top:4px;" placeholder="0.00" />
            <span class="description"><?php esc_html_e('Course price amount.', 'wp-academy-core'); ?></span>
        </p>
        <script>
            (function() {
                var select = document.getElementById('wp_academy_pricing_mode');
                var priceRow = document.getElementById('wpa_course_price_row');
                if (select && priceRow) {
                    select.addEventListener('change', function() {
                        priceRow.style.display = this.value === 'free' ? 'none' : 'block';
                    });
                }
            })();
        </script>
        <?php
    }

    /**
     * Render the Curriculum (Sections & Lessons) metabox.
     *
     * @param \WP_Post $post
     * @return void
     */
    public function renderCurriculumMetabox(\WP_Post $post): void
    {
        // Enforce authorization
        try {
            $this->authorization->authorize($post->ID, self::POST_TYPE);
        } catch (\Throwable $e) {
            echo '<p>' . esc_html__('You do not have permission to view curriculum.', 'wp-academy-core') . '</p>';
            return;
        }

        $sections = [];
        if ($this->sectionService !== null && $post->ID > 0) {
            $sections = $this->sectionService->getSectionsByCourse($post->ID);
        }

        echo '<div class="wpa-curriculum-manager" style="margin-top: 10px;">';
        
        if (empty($sections)) {
            echo '<div style="background: #f9f9fb; border: 1px dashed #ccd0d4; padding: 15px; border-radius: 6px; margin-bottom: 20px; color: #555;">';
            echo '<p style="margin: 0;"><strong>' . esc_html__('No sections created yet.', 'wp-academy-core') . '</strong> ' . esc_html__('Create your first section below to start building your course curriculum.', 'wp-academy-core') . '</p>';
            echo '</div>';
        } else {
            echo '<div class="wpa-sections-list" style="margin-bottom: 24px;">';
            foreach ($sections as $index => $section) {
                $secId = $section->getId();
                
                // Fetch lessons assigned to this section
                $lessons = get_posts([
                    'post_type'      => LessonPostType::SLUG,
                    'posts_per_page' => -1,
                    'post_status'    => ['publish', 'draft'],
                    'meta_query'     => [
                        [
                            'key'     => '_wp_academy_section_id',
                            'value'   => $secId,
                            'compare' => '='
                        ]
                    ],
                    'meta_key'       => '_wp_academy_sort_order',
                    'orderby'        => ['meta_value_num' => 'ASC', 'ID' => 'ASC']
                ]);

                echo '<div class="wpa-section-card" style="background: #fff; border: 1px solid #ccd0d4; border-radius: 6px; padding: 16px; margin-bottom: 16px; box-shadow: 0 1px 3px rgba(0,0,0,0.04);">';
                echo '<input type="hidden" name="wp_academy_section_ids[]" value="' . esc_attr((string)$secId) . '" />';
                
                echo '<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; border-bottom:1px solid #f0f0f1; padding-bottom:10px;">';
                echo '<h4 style="margin:0; font-size:15px; color:#1d2327;">' . sprintf(esc_html__('Section %d: %s', 'wp-academy-core'), $index + 1, esc_html($section->getTitle())) . ' <span style="font-size:12px; color:#666; font-weight:normal;">(ID: ' . esc_html((string)$secId) . ')</span></h4>';
                echo '<label style="color:#b32d2e; font-size:13px; cursor:pointer;"><input type="checkbox" name="wp_academy_delete_sections[]" value="' . esc_attr((string)$secId) . '" /> ' . esc_html__('Delete Section', 'wp-academy-core') . '</label>';
                echo '</div>';

                echo '<div style="display:grid; grid-template-columns: 2fr 1fr; gap: 12px; margin-bottom: 12px;">';
                echo '<div><label style="font-size:12px; font-weight:600;">' . esc_html__('Section Title:', 'wp-academy-core') . '</label><input type="text" name="wp_academy_section_title[' . esc_attr((string)$secId) . ']" value="' . esc_attr($section->getTitle()) . '" style="width:100%; margin-top:3px;" /></div>';
                echo '<div><label style="font-size:12px; font-weight:600;">' . esc_html__('Sort Order:', 'wp-academy-core') . '</label><input type="number" name="wp_academy_section_sort[' . esc_attr((string)$secId) . ']" value="' . esc_attr((string)$section->getSortOrder()) . '" style="width:100%; margin-top:3px;" /></div>';
                echo '</div>';

                echo '<div style="margin-bottom: 14px;">';
                echo '<label style="font-size:12px; font-weight:600;">' . esc_html__('Section Description (optional):', 'wp-academy-core') . '</label><textarea name="wp_academy_section_desc[' . esc_attr((string)$secId) . ']" rows="2" style="width:100%; margin-top:3px;">' . esc_textarea((string)$section->getDescription()) . '</textarea>';
                echo '</div>';

                // Display child lessons
                echo '<div style="background:#f6f7f7; border: 1px solid #e2e4e7; border-radius:4px; padding:10px;">';
                echo '<strong style="font-size:12px; text-transform:uppercase; letter-spacing:0.5px; color:#50575e;">' . esc_html__('Lessons in this Section:', 'wp-academy-core') . ' (' . count($lessons) . ')</strong>';
                
                if (empty($lessons)) {
                    echo '<p style="margin: 6px 0 0 0; font-size: 13px; color: #646970;"><em>' . esc_html__('No lessons assigned to this section yet. Assign lessons via the Lesson editor.', 'wp-academy-core') . '</em></p>';
                } else {
                    echo '<ul style="margin: 8px 0 0 0; padding-left: 18px;">';
                    foreach ($lessons as $l) {
                        $editUrl = get_edit_post_link($l->ID);
                        $lOrder = get_post_meta($l->ID, '_wp_academy_sort_order', true);
                        $lPriceMode = get_post_meta($l->ID, '_wp_academy_pricing_mode', true) ?: 'inherit';
                        echo '<li style="margin-bottom: 4px; font-size: 13px;">';
                        echo '<a href="' . esc_url($editUrl ?: '') . '" target="_blank"><strong>' . esc_html($l->post_title ?: __('(Untitled)', 'wp-academy-core')) . '</strong></a>';
                        echo ' <span style="color:#646970; font-size:12px;">(Order: ' . esc_html((string)$lOrder) . ', ' . esc_html(ucfirst($lPriceMode)) . ')</span>';
                        echo '</li>';
                    }
                    echo '</ul>';
                }
                echo '</div>'; // end lessons wrap

                echo '</div>'; // end section card
            }
            echo '</div>'; // end sections list
        }

        // Form to add a new section
        echo '<div class="wpa-add-new-section-box" style="background:#f0f6fc; border:1px solid #c8d7e1; border-radius:6px; padding:16px;">';
        echo '<h4 style="margin:0 0 12px 0; font-size:14px; color:#0c324c;">' . esc_html__('+ Add New Section', 'wp-academy-core') . '</h4>';
        
        echo '<div style="display:grid; grid-template-columns: 2fr 1fr; gap:12px; margin-bottom:10px;">';
        echo '<div><label style="font-size:12px; font-weight:600;">' . esc_html__('New Section Title:', 'wp-academy-core') . '</label><input type="text" name="wp_academy_new_section_title" placeholder="' . esc_attr__('e.g. Getting Started', 'wp-academy-core') . '" style="width:100%; margin-top:3px;" /></div>';
        echo '<div><label style="font-size:12px; font-weight:600;">' . esc_html__('Sort Order:', 'wp-academy-core') . '</label><input type="number" name="wp_academy_new_section_sort" value="' . (count($sections) + 1) . '" style="width:100%; margin-top:3px;" /></div>';
        echo '</div>';

        echo '<div><label style="font-size:12px; font-weight:600;">' . esc_html__('New Section Description (optional):', 'wp-academy-core') . '</label><textarea name="wp_academy_new_section_desc" rows="2" placeholder="' . esc_attr__('Brief description of what is covered in this section...', 'wp-academy-core') . '" style="width:100%; margin-top:3px;"></textarea></div>';
        echo '<p class="description" style="margin-top:6px;">' . esc_html__('Click "Update" or "Publish" above to save new or modified sections.', 'wp-academy-core') . '</p>';

        echo '</div>'; // end add new section box
        echo '</div>'; // end curriculum manager
    }

    /**
     * Render the Course Settings metabox.
     *
     * @param \WP_Post $post
     * @return void
     */
    public function renderSettingsMetabox(\WP_Post $post): void
    {
        // Enforce ownership visibility
        try {
            $this->authorization->authorize($post->ID, self::POST_TYPE);
        } catch (\Exception $e) {
            echo '<p>' . esc_html__('You do not have permission to view these settings.', 'wp-academy-core') . '</p>';
            return;
        }

        // Add nonce for security
        wp_nonce_field(self::NONCE_ACTION, self::NONCE_NAME);

        $certificateEnabled = get_post_meta($post->ID, self::META_CERT_ENABLED, true) === '1';
        $selectedTemplateId = (int) get_post_meta($post->ID, self::META_CERT_TEMPLATE_ID, true);
        $templates = $this->templateService !== null ? $this->templateService->findAll(100, 0) : [];
        $prerequisiteEnabled = get_post_meta($post->ID, self::META_PREREQUISITE_ENABLED, true) === '1';
        $prerequisiteCourseId = (int) get_post_meta($post->ID, self::META_PREREQUISITE_COURSE_ID, true);

        // Check global feature toggle
        $globalPrereqsEnabled = (bool) get_option('wp_academy_enable_prerequisites', false);

        ?>
        <p>
            <label for="wp_academy_certificate_enabled">
                <input type="checkbox" id="wp_academy_certificate_enabled" name="wp_academy_certificate_enabled" value="1" <?php checked($certificateEnabled); ?>>
                <?php esc_html_e('Enable Certificate Issuance', 'wp-academy-core'); ?>
            </label>
        </p>
        <p>
            <label for="wp_academy_certificate_template_id"><strong><?php esc_html_e('Certificate Template:', 'wp-academy-core'); ?></strong></label><br>
            <select name="wp_academy_certificate_template_id" id="wp_academy_certificate_template_id" style="width:100%; max-width:100%; box-sizing:border-box; margin-top:4px;">
                <option value="0"><?php esc_html_e('Select template', 'wp-academy-core'); ?></option>
                <?php foreach ($templates as $tpl): ?>
                    <option value="<?php echo esc_attr((string) $tpl->getId()); ?>" <?php selected($selectedTemplateId, (int) $tpl->getId()); ?>>
                        <?php echo esc_html($tpl->getName()); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <span id="wpa_cert_template_warning" class="description" style="color:#b32d2e; display:<?php echo ($certificateEnabled && $selectedTemplateId <= 0) ? 'block' : 'none'; ?>; margin-top:4px;">
                <?php esc_html_e('Assign a template so PDFs can be generated on completion.', 'wp-academy-core'); ?>
            </span>
            <?php if (empty($templates)): ?>
                <span class="description" style="display:block; margin-top:4px;">
                    <a href="<?php echo esc_url(admin_url('admin.php?page=wp-academy-certificates')); ?>"><?php esc_html_e('Upload a certificate template', 'wp-academy-core'); ?></a>
                </span>
            <?php endif; ?>
        </p>
        <script>
            (function() {
                var cb = document.getElementById('wp_academy_certificate_enabled');
                var sel = document.getElementById('wp_academy_certificate_template_id');
                var warn = document.getElementById('wpa_cert_template_warning');
                function toggleWarn() {
                    if (!cb || !sel || !warn) { return; }
                    warn.style.display = (cb.checked && parseInt(sel.value || '0', 10) <= 0) ? 'block' : 'none';
                }
                if (cb && sel) {
                    cb.addEventListener('change', toggleWarn);
                    sel.addEventListener('change', toggleWarn);
                }
            })();
        </script>
        <p class="description">
            <?php esc_html_e('When enabled with a template assigned, a certificate is issued on course completion.', 'wp-academy-core'); ?>
        </p>
        
        <?php if ($globalPrereqsEnabled): ?>
            <hr>
            <p>
                <label for="wp_academy_prerequisite_enabled">
                    <input type="checkbox" id="wp_academy_prerequisite_enabled" name="wp_academy_prerequisite_enabled" value="1" <?php checked($prerequisiteEnabled); ?>>
                    <?php esc_html_e('Enable Prerequisite for this Course', 'wp-academy-core'); ?>
                </label>
            </p>
            <p>
                <label for="wp_academy_prerequisite_course_id"><?php esc_html_e('Prerequisite Course:', 'wp-academy-core'); ?></label><br>
                <select name="wp_academy_prerequisite_course_id" id="wp_academy_prerequisite_course_id" style="width:100%;">
                    <option value="0"><?php esc_html_e('Select course', 'wp-academy-core'); ?></option>
                    <?php
                    $courses = get_posts([
                        'post_type' => self::POST_TYPE,
                        'posts_per_page' => -1,
                        'post_status' => 'publish',
                        'exclude' => [$post->ID] // Can't be prereq for itself
                    ]);
                    foreach ($courses as $c) {
                        echo '<option value="' . esc_attr((string)$c->ID) . '" ' . selected($prerequisiteCourseId, $c->ID, false) . '>' . esc_html($c->post_title) . '</option>';
                    }
                    ?>
                </select>
            </p>
        <?php endif; ?>
        <?php
    }

    /**
     * Render the enrolled students roster metabox for this course.
     *
     * @param \WP_Post $post
     * @return void
     */
    public function renderRosterMetabox(\WP_Post $post): void
    {
        try {
            $this->authorization->authorize($post->ID, self::POST_TYPE);
        } catch (\Throwable $e) {
            echo '<p>' . esc_html__('You do not have permission to view enrolled students.', 'wp-academy-core') . '</p>';
            return;
        }

        if ($this->enrollmentService === null || $post->ID <= 0) {
            echo '<p class="description">' . esc_html__('Enrollment roster is unavailable until the course is saved.', 'wp-academy-core') . '</p>';
            return;
        }

        $enrollments = $this->enrollmentService->getEnrollmentsForCourse($post->ID);
        if (empty($enrollments)) {
            echo '<p class="description">' . esc_html__('No students enrolled in this course yet. Enroll a student from WP Academy > Students.', 'wp-academy-core') . '</p>';
            return;
        }

        $canManageStudents = current_user_can('manage_academy_students');
        echo '<p><strong>' . sprintf(esc_html__('Total enrolled: %d', 'wp-academy-core'), count($enrollments)) . '</strong></p>';
        echo '<div class="wpa-table-scroll"><table class="widefat striped">';
        echo '<thead><tr><th>' . esc_html__('Student', 'wp-academy-core') . '</th><th>' . esc_html__('Status', 'wp-academy-core') . '</th><th>' . esc_html__('Enrolled Date', 'wp-academy-core') . '</th></tr></thead><tbody>';
        foreach ($enrollments as $enrollment) {
            $u = get_userdata($enrollment->getUserId());
            $name = $u ? $u->display_name : sprintf('User #%d', $enrollment->getUserId());
            $email = $u ? ' (' . $u->user_email . ')' : '';
            $studentCell = esc_html($name . $email);
            if ($canManageStudents) {
                $url = add_query_arg(['page' => 'wp-academy-student', 'user_id' => $enrollment->getUserId()], admin_url('admin.php'));
                $studentCell = '<a href="' . esc_url($url) . '">' . $studentCell . '</a>';
            }

            echo '<tr>';
            echo '<td>' . $studentCell . '</td>';
            echo '<td>' . esc_html(ucfirst($enrollment->getStatus())) . '</td>';
            echo '<td>' . esc_html($enrollment->getEnrolledAt()->format('Y-m-d H:i')) . '</td>';
            echo '</tr>';
        }
        echo '</tbody></table></div>';
    }

    /**
     * Handle saving the Course metabox data.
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

        // 4. Check capabilities and ownership
        if (!current_user_can('edit_academy_courses')) {
            return;
        }

        try {
            $this->authorization->authorize($postId, self::POST_TYPE);
        } catch (\Exception $e) {
            return;
        }

        $certificateEnabled = isset($_POST['wp_academy_certificate_enabled']) ? '1' : '0';
        update_post_meta($postId, self::META_CERT_ENABLED, $certificateEnabled);

        if (isset($_POST['wp_academy_certificate_template_id'])) {
            $templateId = absint($_POST['wp_academy_certificate_template_id']);
            if ($templateId > 0) {
                if ($this->templateService !== null) {
                    $this->templateService->assignTemplateToCourse($postId, $templateId);
                } else {
                    update_post_meta($postId, self::META_CERT_TEMPLATE_ID, $templateId);
                }
            } elseif (function_exists('delete_post_meta')) {
                delete_post_meta($postId, self::META_CERT_TEMPLATE_ID);
            } else {
                update_post_meta($postId, self::META_CERT_TEMPLATE_ID, 0);
            }
        }

        $globalPrereqsEnabled = (bool) get_option('wp_academy_enable_prerequisites', false);
        if ($globalPrereqsEnabled) {
            $prerequisiteEnabled = isset($_POST['wp_academy_prerequisite_enabled']) ? '1' : '0';
            $prerequisiteCourseId = isset($_POST['wp_academy_prerequisite_course_id']) ? absint($_POST['wp_academy_prerequisite_course_id']) : 0;
            
            update_post_meta($postId, self::META_PREREQUISITE_ENABLED, $prerequisiteEnabled);
            update_post_meta($postId, self::META_PREREQUISITE_COURSE_ID, $prerequisiteCourseId);
        }

        $pricingMode = isset($_POST['wp_academy_pricing_mode'])
            ? (sanitize_text_field(wp_unslash($_POST['wp_academy_pricing_mode'])) === 'free' ? 'free' : 'paid')
            : null;
        if ($pricingMode !== null) {
            update_post_meta($postId, self::META_PRICING_MODE, $pricingMode);
        }

        if (isset($_POST['wp_academy_price'])) {
            $priceRaw = sanitize_text_field(wp_unslash($_POST['wp_academy_price']));
            $price = is_numeric($priceRaw) ? max(0.0, (float) $priceRaw) : 0.0;
            $configOption = get_option('wp_academy_configuration', []);
            $currency = is_array($configOption) && !empty($configOption['default_currency'])
                ? strtoupper((string) $configOption['default_currency'])
                : 'USD';
            $effectiveMode = $pricingMode ?? 'paid';
            if ($effectiveMode === 'free' || $this->pricingValidator->isValid('paid', (int) round($price * 100), $currency)) {
                update_post_meta($postId, self::META_PRICE, $price);
            }
        }

        // 7. Manage Curriculum Sections
        if ($this->sectionService !== null) {
            // A. Handle Section Deletions
            if (!empty($_POST['wp_academy_delete_sections']) && is_array($_POST['wp_academy_delete_sections'])) {
                foreach ($_POST['wp_academy_delete_sections'] as $delIdRaw) {
                    $secId = absint($delIdRaw);
                    if ($secId > 0) {
                        try {
                            $sec = $this->sectionService->getSection($secId);
                            if ($sec->getCourseId() === $postId) {
                                $this->sectionService->deleteSection($secId);
                            }
                        } catch (\Throwable $e) {
                            // Ignore non-existent sections
                        }
                    }
                }
            }

            // B. Handle Section Updates
            if (!empty($_POST['wp_academy_section_ids']) && is_array($_POST['wp_academy_section_ids'])) {
                foreach ($_POST['wp_academy_section_ids'] as $secIdRaw) {
                    $secId = absint($secIdRaw);
                    if ($secId > 0) {
                        try {
                            $sec = $this->sectionService->getSection($secId);
                            if ($sec->getCourseId() === $postId) {
                                $secTitle = isset($_POST['wp_academy_section_title'][$secId]) 
                                    ? sanitize_text_field(wp_unslash($_POST['wp_academy_section_title'][$secId])) 
                                    : $sec->getTitle();
                                $secDesc = isset($_POST['wp_academy_section_desc'][$secId]) 
                                    ? sanitize_textarea_field(wp_unslash($_POST['wp_academy_section_desc'][$secId])) 
                                    : $sec->getDescription();
                                $secSort = isset($_POST['wp_academy_section_sort'][$secId]) 
                                    ? (int) $_POST['wp_academy_section_sort'][$secId] 
                                    : $sec->getSortOrder();

                                if (!empty($secTitle)) {
                                    $this->sectionService->updateSection($secId, $secTitle, $secDesc, $secSort);
                                }
                            }
                        } catch (\Throwable $e) {
                            // Ignore errors during update
                        }
                    }
                }
            }

            // C. Handle New Section Creation
            if (!empty($_POST['wp_academy_new_section_title'])) {
                $newTitle = sanitize_text_field(wp_unslash($_POST['wp_academy_new_section_title']));
                $newDesc = isset($_POST['wp_academy_new_section_desc']) 
                    ? sanitize_textarea_field(wp_unslash($_POST['wp_academy_new_section_desc'])) 
                    : null;
                $newSort = isset($_POST['wp_academy_new_section_sort']) 
                    ? (int) $_POST['wp_academy_new_section_sort'] 
                    : 1;

                if (!empty($newTitle)) {
                    try {
                        $this->sectionService->createSection($postId, $newTitle, $newDesc, $newSort);
                    } catch (\Throwable $e) {
                        // Ignore creation errors
                    }
                }
            }
        }
    }
}
