(function () {
    'use strict';

    if (typeof wpaBuilder === 'undefined') {
        return;
    }

    var ICONS = {
        ext: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>',
        chevronDown: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="6 9 12 15 18 9"/></svg>',
        chevronRight: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>',
        chevronLeft: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="15 18 9 12 15 6"/></svg>',
        arrowLeft: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>',
        close: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>',
        gear: '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33h.01a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82v.01a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>',
        clock: '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>',
        refresh: '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/></svg>',
        image: '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>',
        plus: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>',
        clip: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"/></svg>',
        grip: '<svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="9" cy="6" r="1.5"/><circle cx="15" cy="6" r="1.5"/><circle cx="9" cy="12" r="1.5"/><circle cx="15" cy="12" r="1.5"/><circle cx="9" cy="18" r="1.5"/><circle cx="15" cy="18" r="1.5"/></svg>',
        more: '<svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="5" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="12" cy="19" r="1.8"/></svg>',
        lesson: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>',
        quiz: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>',
        video: '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><polygon points="23 7 16 12 23 17 23 7"/><rect x="1" y="5" width="15" height="14" rx="2"/></svg>',
        eye: '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>',
        quizEmpty: '<svg width="72" height="72" viewBox="0 0 72 72" fill="none" aria-hidden="true"><rect x="10" y="10" width="52" height="52" rx="10" fill="#f3f4f6" stroke="#d1d5db"/><rect x="18" y="20" width="36" height="6" rx="3" fill="#d1d5db"/><circle cx="22" cy="34" r="4" fill="#d1d5db"/><rect x="30" y="32" width="24" height="4" rx="2" fill="#e5e7eb"/><circle cx="22" cy="46" r="4" fill="#d1d5db"/><rect x="30" y="44" width="20" height="4" rx="2" fill="#e5e7eb"/></svg>',
        layoutSingle: '<svg width="56" height="44" viewBox="0 0 56 44" fill="none" aria-hidden="true"><rect x="2" y="2" width="52" height="40" rx="4" fill="#ffffff" stroke="currentColor" stroke-opacity="0.3"/><rect x="8" y="10" width="40" height="6" rx="2" fill="currentColor" fill-opacity="0.18"/><rect x="8" y="20" width="28" height="4" rx="2" fill="currentColor" fill-opacity="0.12"/><rect x="38" y="32" width="10" height="4" rx="2" fill="currentColor" fill-opacity="0.35"/></svg>',
        layoutFull: '<svg width="56" height="44" viewBox="0 0 56 44" fill="none" aria-hidden="true"><rect x="2" y="2" width="52" height="40" rx="4" fill="#ffffff" stroke="currentColor" stroke-opacity="0.3"/><rect x="8" y="8" width="40" height="4" rx="2" fill="currentColor" fill-opacity="0.2"/><rect x="8" y="16" width="34" height="3" rx="1.5" fill="currentColor" fill-opacity="0.12"/><rect x="8" y="24" width="40" height="4" rx="2" fill="currentColor" fill-opacity="0.2"/><rect x="8" y="32" width="28" height="3" rx="1.5" fill="currentColor" fill-opacity="0.12"/></svg>'
    };

    var state = {
        courseId: parseInt(wpaBuilder.course_id || '0', 10),
        activeStep: 'basics',
        activeOptionTab: 'general',
        data: null,
        modal: null,
        modalFocusReturn: null,
        selectedLessonIds: [],
        expandedSectionIds: [],
        allSectionsInit: false,
        splitMenuOpen: false,
        showIntroVideoFields: false,
        categorySearch: '',
        categoryAdding: false,
        thumbError: '',
        thumbLoadFailed: false,
        lessonThumbError: '',
        lessonThumbLoadFailed: false,
        dragSectionId: 0
    };

    var root = document.getElementById('wpa-course-builder-root');

    function esc(str) {
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function toast(message, isError) {
        var old = document.querySelector('.wpa-toast');
        if (old) old.remove();
        var el = document.createElement('div');
        el.className = 'wpa-toast' + (isError ? ' is-error' : '');
        el.setAttribute('role', 'status');
        el.textContent = message;
        document.body.appendChild(el);
        setTimeout(function () { el.remove(); }, 3500);
    }

    function ajax(action, payload) {
        var body = new URLSearchParams();
        body.append('action', action);
        body.append('nonce', wpaBuilder.nonce);
        Object.keys(payload || {}).forEach(function (k) {
            var v = payload[k];
            if (Array.isArray(v)) {
                v.forEach(function (item) { body.append(k + '[]', String(item)); });
            } else {
                body.append(k, v == null ? '' : String(v));
            }
        });
        return fetch(wpaBuilder.ajax_url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: body
        }).then(function (r) {
            return r.json();
        }).then(function (res) {
            if (!res.success) {
                throw new Error((res.data && res.data.message) ? res.data.message : 'Request failed.');
            }
            return res.data;
        });
    }

    function appendManagerLink(container, url, label) {
        var link = document.createElement('a');
        link.href = url;
        link.textContent = label;
        link.className = 'wpa-btn wpa-btn-primary wpa-btn-sm';
        container.appendChild(document.createTextNode(' '));
        container.appendChild(link);
    }

    function initCourseManager() {
        var importButton = document.getElementById('wpa-import-curriculum');
        var fileInput = document.getElementById('wpa-curriculum-file');
        var status = document.getElementById('wpa-course-import-status');
        if (!importButton || !fileInput || !status) return;

        importButton.addEventListener('click', function () { fileInput.click(); });
        fileInput.addEventListener('change', function () {
            if (!fileInput.files || !fileInput.files.length) return;
            var formData = new FormData();
            formData.append('action', 'wpa_builder_import_curriculum');
            formData.append('nonce', wpaBuilder.nonce);
            formData.append('curriculum_file', fileInput.files[0]);
            importButton.disabled = true;
            status.classList.remove('is-error');
            status.textContent = 'Importing curriculum...';
            fetch(wpaBuilder.ajax_url, {
                method: 'POST',
                credentials: 'same-origin',
                body: formData
            }).then(function (response) {
                return response.json();
            }).then(function (result) {
                if (!result.success) {
                    throw new Error((result.data && result.data.message) ? result.data.message : 'Import failed.');
                }
                status.textContent = 'Draft course created: ' + result.data.title + '. ';
                if (result.data.warnings && result.data.warnings.length) {
                    status.appendChild(document.createTextNode(result.data.warnings.join(' ') + ' '));
                }
                appendManagerLink(status, result.data.edit_url, 'Open draft');
            }).catch(function (error) {
                status.textContent = error.message;
                status.classList.add('is-error');
            }).finally(function () {
                importButton.disabled = false;
                fileInput.value = '';
            });
        });

        document.querySelectorAll('[data-duplicate-course]').forEach(function (button) {
            button.addEventListener('click', function () {
                button.disabled = true;
                status.classList.remove('is-error');
                status.textContent = 'Duplicating course...';
                ajax('wpa_builder_duplicate_course', { course_id: button.getAttribute('data-duplicate-course') })
                    .then(function (data) {
                        status.classList.remove('is-error');
                        status.textContent = 'Draft course created: ' + data.title + '. ';
                        if (data.warnings && data.warnings.length) {
                            status.appendChild(document.createTextNode(data.warnings.join(' ') + ' '));
                        }
                        appendManagerLink(status, data.edit_url, 'Open draft');
                    }).catch(function (error) {
                        status.textContent = error.message;
                        status.classList.add('is-error');
                    }).finally(function () {
                        button.disabled = false;
                    });
            });
        });
    }

    if (wpaBuilder.is_manager) {
        initCourseManager();
    }
    if (!root) {
        return;
    }

    function hasWpEditor() {
        return typeof wp !== 'undefined' && wp.editor && typeof wp.editor.initialize === 'function';
    }

    function mountWpEditor(editorId) {
        if (!hasWpEditor()) return;
        var el = document.getElementById(editorId);
        if (!el) return;
        try {
            if (typeof wp.editor.remove === 'function') {
                wp.editor.remove(editorId);
            }
            wp.editor.initialize(editorId, {
                tinymce: {
                    wpautop: true,
                    toolbar1: 'formatselect,bold,italic,underline,bullist,numlist,blockquote,alignleft,aligncenter,alignright,link,unlink,hr,removeformat',
                    toolbar2: '',
                    height: 220
                },
                quicktags: true,
                mediaButtons: true
            });
        } catch (err) {
            // Keep textarea fallback if TinyMCE fails to initialize.
        }
    }

    function readWpEditor(editorId, fallback) {
        if (hasWpEditor() && typeof wp.editor.getContent === 'function') {
            try {
                var val = wp.editor.getContent(editorId);
                if (typeof val === 'string') return val;
            } catch (err) {
                // Fall back to textarea value.
            }
        }
        var el = document.getElementById(editorId);
        return el ? el.value : (fallback || '');
    }

    function unmountWpEditor(editorId) {
        if (!hasWpEditor() || typeof wp.editor.remove !== 'function') return;
        try {
            if (document.getElementById(editorId)) {
                wp.editor.remove(editorId);
            }
        } catch (err) {
            // Ignore cleanup errors for unmounted editors.
        }
    }

    function loadCourse() {
        root.innerHTML = '<div class="wpa-builder-loading">Loading Course Builder...</div>';
        ajax('wpa_builder_load', { course_id: state.courseId })
            .then(function (data) {
                state.data = data;
                state.courseId = data.course.id;
                state.thumbError = '';
                state.thumbLoadFailed = false;
                state.showIntroVideoFields = Boolean(data.course.preview_video_provider);
                if (!state.allSectionsInit) {
                    state.expandedSectionIds = (data.sections || []).map(function (s) { return s.id; });
                    state.allSectionsInit = true;
                }
                render();
            })
            .catch(function (err) {
                root.innerHTML = '<div class="wpa-cb-curriculum-wrap"><div class="wpa-inline-notice wpa-notice-error">' + esc(err.message) + '</div></div>';
            });
    }

    function syncCourseFieldsFromDom() {
        if (!state.data || !state.data.course) return;
        var c = state.data.course;
        var val = function (id) { return document.getElementById(id); };

        var titleEl = val('wpa-b-title');
        if (titleEl) c.title = titleEl.value;
        var slugEl = val('wpa-b-slug');
        if (slugEl) c.slug = slugEl.value;
        if (val('wpa-b-desc')) {
            c.description = readWpEditor('wpa-b-desc', c.description || '');
        }
        var excerptEl = val('wpa-b-excerpt');
        if (excerptEl) c.excerpt = excerptEl.value;

        var diffEl = val('wpa-b-difficulty');
        if (diffEl) c.difficulty_level = diffEl.value;
        var pubEl = val('wpa-b-public-course');
        if (pubEl) c.public_course = pubEl.checked;
        var qaEl = val('wpa-b-qa-enabled');
        if (qaEl) c.qa_enabled = qaEl.checked;
        var dripEl = val('wpa-b-drip-enabled');
        if (dripEl) c.drip_enabled = dripEl.checked;

        var certEnEl = val('wpa-b-cert-en');
        if (certEnEl) c.cert_enabled = certEnEl.checked;
        var certTplEl = val('wpa-b-cert-tpl');
        if (certTplEl) c.cert_template_id = parseInt(certTplEl.value || '0', 10);
        var prereqEnEl = val('wpa-b-prereq-en');
        if (prereqEnEl) c.prereq_enabled = prereqEnEl.checked;
        var prereqIdEl = val('wpa-b-prereq-id');
        if (prereqIdEl) c.prereq_course_id = parseInt(prereqIdEl.value || '0', 10);

        var visEl = val('wpa-b-visibility');
        if (visEl) c.visibility = visEl.value;
        var pwdEl = val('wpa-b-password');
        if (pwdEl) c.post_password = pwdEl.value;
        var schedEnEl = val('wpa-b-schedule-en');
        if (schedEnEl) c.schedule_enabled = schedEnEl.checked;
        var schedAtEl = val('wpa-b-schedule-at');
        if (schedAtEl) c.schedule_at = schedAtEl.value;

        var vpEl = val('wpa-b-preview-video-provider');
        if (vpEl) c.preview_video_provider = vpEl.value;
        var vuEl = val('wpa-b-preview-video-url');
        if (vuEl) c.preview_video_url = vuEl.value;
        var vaEl = val('wpa-b-preview-video-attachment-id');
        if (vaEl) c.preview_video_attachment_id = parseInt(vaEl.value || '0', 10);

        var pmChecked = document.querySelector('input[name="wpa_b_pmode"]:checked');
        if (pmChecked) c.pricing_mode = pmChecked.value;
        var priceEl = val('wpa-b-price');
        if (priceEl) c.price = parseFloat(priceEl.value || '0');
        var saleEl = val('wpa-b-sale-price');
        if (saleEl) c.sale_price = parseFloat(saleEl.value || '0');
        var wcEl = val('wpa-b-wc-product');
        if (wcEl) c.wc_product_id = parseInt(wcEl.value || '0', 10);

        var authorEl = val('wpa-b-author');
        if (authorEl) c.author_id = parseInt(authorEl.value || '0', 10);

        var wwlEl = val('wpa-b-learn');
        if (wwlEl) c.what_will_learn = wwlEl.value;
        var taEl = val('wpa-b-audience');
        if (taEl) c.target_audience = taEl.value;
        var dhEl = val('wpa-b-dur-h');
        if (dhEl) c.duration_hours = parseInt(dhEl.value || '0', 10);
        var dmEl = val('wpa-b-dur-m');
        if (dmEl) c.duration_minutes = parseInt(dmEl.value || '0', 10);
        var matEl = val('wpa-b-materials-inc');
        if (matEl) c.materials_included = matEl.value;
        var reqEl = val('wpa-b-requirements');
        if (reqEl) c.requirements = reqEl.value;
    }

    function collectCourseFields(overrideStatus) {
        syncCourseFieldsFromDom();
        var c = state.data.course;
        return {
            course_id: state.courseId,
            title: (c.title || '').trim(),
            slug: (c.slug || '').trim(),
            description: c.description || '',
            excerpt: c.excerpt || '',
            status: overrideStatus || (c.visibility === 'draft' ? 'draft' : (c.status || 'draft')),
            visibility: c.visibility || 'public',
            post_password: c.post_password || '',
            schedule_enabled: c.schedule_enabled ? 1 : 0,
            schedule_at: c.schedule_at || '',
            author_id: c.author_id || 0,
            thumbnail_id: c.thumbnail_id || 0,
            preview_video_provider: c.preview_video_provider || '',
            preview_video_url: c.preview_video_url || '',
            preview_video_attachment_id: c.preview_video_attachment_id || 0,
            difficulty_level: c.difficulty_level || 'all',
            public_course: c.public_course ? 1 : 0,
            qa_enabled: c.qa_enabled ? 1 : 0,
            drip_enabled: c.drip_enabled ? 1 : 0,
            pricing_mode: c.pricing_mode || 'paid',
            price: c.price || 0,
            sale_price: c.sale_price || 0,
            wc_product_id_present: wpaBuilder.wc_active ? 1 : 0,
            wc_product_id: c.wc_product_id || 0,
            category_ids_present: 1,
            category_ids: c.category_ids || [],
            tags_present: 1,
            tags: c.tags || [],
            what_will_learn: c.what_will_learn || '',
            target_audience: c.target_audience || '',
            duration_hours: c.duration_hours || 0,
            duration_minutes: c.duration_minutes || 0,
            materials_included: c.materials_included || '',
            requirements: c.requirements || '',
            attachments_present: 1,
            attachments: (c.attachments || []).map(function (a) { return a.id; }),
            cert_enabled: c.cert_enabled ? 1 : 0,
            cert_template_id: c.cert_template_id || 0,
            prereq_enabled: c.prereq_enabled ? 1 : 0,
            prereq_course_id: c.prereq_course_id || 0
        };
    }

    function saveCourse(overrideStatus) {
        var payload = collectCourseFields(overrideStatus);
        if (!payload.title) {
            state.activeStep = 'basics';
            render();
            toast('Enter a course title before saving.', true);
            var titleEl = document.getElementById('wpa-b-title');
            if (titleEl) titleEl.focus();
            return Promise.reject(new Error('Title required'));
        }
        return ajax('wpa_builder_save_course', payload)
            .then(function (data) {
                state.data = data;
                state.courseId = data.course.id;
                state.thumbError = '';
                state.thumbLoadFailed = false;
                state.splitMenuOpen = false;
                if (window.history && window.history.replaceState) {
                    window.history.replaceState(null, '', wpaBuilder.builder_url + '&course_id=' + state.courseId);
                }
                render();
                toast(overrideStatus === 'publish' ? 'Course saved and updated.' : 'Draft saved.', false);
            })
            .catch(function (err) {
                toast(err.message, true);
                throw err;
            });
    }

    function ensureSavedCourse() {
        if (state.courseId > 0) {
            return Promise.resolve();
        }
        return saveCourse('draft');
    }

    function switchHtml(id, checked, labelText) {
        return '<label class="wpa-cb-switch" for="' + esc(id) + '" aria-label="' + esc(labelText) + '">'
            + '<input type="checkbox" role="switch" id="' + esc(id) + '"' + (checked ? ' checked' : '') + '>'
            + '<span class="wpa-cb-switch-track" aria-hidden="true"></span>'
            + '</label>';
    }

    function videoSourceControls(prefix, provider, url, attachmentId) {
        var sourceOptions = [
            ['', 'No video'],
            ['youtube', 'YouTube'],
            ['vimeo', 'Vimeo'],
            ['oembed', 'Other supported video URL'],
            ['self_hosted', 'Self-hosted video']
        ];
        var html = '<div class="wpa-cb-video-box">';
        html += '<div class="wpa-cb-field"><label class="wpa-cb-label" for="' + prefix + '-video-provider">Video Source</label>';
        html += '<select class="wpa-cb-select" id="' + prefix + '-video-provider">';
        sourceOptions.forEach(function (opt) {
            html += '<option value="' + esc(opt[0]) + '"' + (provider === opt[0] ? ' selected' : '') + '>' + esc(opt[1]) + '</option>';
        });
        html += '</select></div>';
        html += '<div class="wpa-cb-field" id="' + prefix + '-video-url-wrap"><label class="wpa-cb-label" for="' + prefix + '-video-url">Video URL</label>';
        html += '<input class="wpa-cb-input" id="' + prefix + '-video-url" type="url" value="' + esc(url || '') + '" placeholder="https://www.youtube.com/watch?v=..."></div>';
        html += '<div class="wpa-cb-field" id="' + prefix + '-video-upload-wrap"><span class="wpa-cb-label">Media Library Video</span>';
        html += '<input type="hidden" id="' + prefix + '-video-attachment-id" value="' + esc(attachmentId || 0) + '">';
        html += '<div class="wpa-cb-action-row"><button type="button" class="wpa-cb-btn" data-pick-video="' + prefix + '">' + (attachmentId ? 'Change Video' : 'Select Video') + '</button>';
        if (attachmentId) {
            html += '<span class="wpa-cb-muted">Selected ID #' + esc(attachmentId) + '</span>';
            html += '<button type="button" class="wpa-cb-btn wpa-cb-btn-danger-ghost" data-clear-video="' + prefix + '">Remove</button>';
        }
        html += '</div></div></div>';
        return html;
    }

    function bindVideoSourceControls(container, prefix, target, providerKey, urlKey, attachmentKey, onRerender) {
        var select = container.querySelector('#' + prefix + '-video-provider');
        var urlWrap = container.querySelector('#' + prefix + '-video-url-wrap');
        var uploadWrap = container.querySelector('#' + prefix + '-video-upload-wrap');
        var urlInput = container.querySelector('#' + prefix + '-video-url');
        var attachmentInput = container.querySelector('#' + prefix + '-video-attachment-id');
        if (!select) return;

        function syncTarget() {
            target[providerKey] = select.value;
            target[urlKey] = urlInput ? urlInput.value : '';
            target[attachmentKey] = parseInt(attachmentInput ? attachmentInput.value : '0', 10) || 0;
        }
        function syncVisibility() {
            var provider = select.value;
            if (urlWrap) urlWrap.hidden = !provider || provider === 'self_hosted';
            if (uploadWrap) uploadWrap.hidden = provider !== 'self_hosted';
        }
        select.addEventListener('change', function () {
            syncTarget();
            if (select.value === 'self_hosted') {
                target[urlKey] = '';
                if (urlInput) urlInput.value = '';
            } else {
                target[attachmentKey] = 0;
                if (attachmentInput) attachmentInput.value = '0';
            }
            syncVisibility();
        });
        if (urlInput) urlInput.addEventListener('input', syncTarget);
        var pickButton = container.querySelector('[data-pick-video="' + prefix + '"]');
        if (pickButton) {
            pickButton.addEventListener('click', function () {
                if (typeof wp === 'undefined' || !wp.media) {
                    toast('The WordPress Media Library is unavailable.', true);
                    return;
                }
                var frame = wp.media({ title: 'Select Video', button: { text: 'Use Video' }, library: { type: 'video' }, multiple: false });
                frame.on('select', function () {
                    var att = frame.state().get('selection').first().toJSON();
                    if (!att || att.type !== 'video') {
                        toast('Select a video file from the Media Library.', true);
                        return;
                    }
                    if (container === root) syncCourseFieldsFromDom();
                    target[providerKey] = 'self_hosted';
                    target[urlKey] = '';
                    target[attachmentKey] = att.id;
                    onRerender();
                });
                frame.open();
            });
        }
        var clearButton = container.querySelector('[data-clear-video="' + prefix + '"]');
        if (clearButton) {
            clearButton.addEventListener('click', function () {
                if (container === root) syncCourseFieldsFromDom();
                target[attachmentKey] = 0;
                onRerender();
            });
        }
        syncVisibility();
    }

    function openTopicModal(section, presetMeetingProvider) {
        if (document.activeElement && typeof document.activeElement.focus === 'function') {
            state.modalFocusReturn = document.activeElement;
        }
        state.modal = {
            type: 'topic',
            section: section ? JSON.parse(JSON.stringify(section)) : {
                id: 0,
                title: '',
                description: '',
                sort_order: (state.data.sections.length + 1),
                featured_image_id: 0,
                featured_image_url: '',
                preview_video_provider: '',
                preview_video_url: '',
                preview_video_attachment_id: 0,
                meeting_provider: presetMeetingProvider || '',
                meeting_start_at: '',
                meeting_duration: 60,
                meeting_timezone: ''
            }
        };
        if (presetMeetingProvider && !state.modal.section.meeting_provider) {
            state.modal.section.meeting_provider = presetMeetingProvider;
        }
        renderModal();
    }

    function openLessonModal(sectionId, lesson) {
        if (document.activeElement && typeof document.activeElement.focus === 'function') {
            state.modalFocusReturn = document.activeElement;
        }
        state.lessonThumbError = '';
        state.lessonThumbLoadFailed = false;
        state.modal = {
            type: 'lesson',
            sectionId: sectionId,
            lesson: lesson ? JSON.parse(JSON.stringify(lesson)) : {
                id: 0,
                title: '',
                content: '',
                status: 'publish',
                featured_image_id: 0,
                featured_image_url: '',
                video_provider: '',
                video_url: '',
                video_attachment_id: 0,
                video_hours: 0,
                video_minutes: 0,
                video_seconds: 0,
                materials: [],
                sort_order: 1,
                pricing_mode: 'inherit',
                price: 0,
                drip_enabled: false,
                drip_delay_days: 0
            }
        };
        renderModal();
    }

    function openQuizModal(sectionId, quiz) {
        if (document.activeElement && typeof document.activeElement.focus === 'function') {
            state.modalFocusReturn = document.activeElement;
        }
        var clone = quiz ? JSON.parse(JSON.stringify(quiz)) : {
            id: 0,
            title: '',
            summary: '',
            pass_percentage: 80,
            attempt_limit: '',
            sort_order: 1,
            questions: [],
            settings: {
                question_order: 'random',
                max_questions: 0,
                time_limit_enabled: false,
                time_limit_value: 30,
                time_limit_unit: 'minutes',
                auto_start: false,
                layout: 'single_question',
                show_pagination: false,
                reveal_answers: false,
                hide_prev_button: false,
                hide_question_number: false
            }
        };
        if (!clone.settings) {
            clone.settings = {
                question_order: 'random',
                max_questions: 0,
                time_limit_enabled: false,
                time_limit_value: 30,
                time_limit_unit: 'minutes',
                auto_start: false,
                layout: 'single_question',
                show_pagination: false,
                reveal_answers: false,
                hide_prev_button: false,
                hide_question_number: false
            };
        }
        state.modal = {
            type: 'quiz',
            sectionId: sectionId,
            quizTab: 'details',
            selectedQIndex: clone.questions.length ? 0 : -1,
            quiz: clone,
            draftTitle: clone.title || '',
            draftSummary: clone.summary || ''
        };
        renderModal();
    }

    function openBulkMaterialsModal() {
        if (!state.selectedLessonIds.length) {
            toast('Select one or more lessons first.', true);
            return;
        }
        if (document.activeElement && typeof document.activeElement.focus === 'function') {
            state.modalFocusReturn = document.activeElement;
        }
        state.modal = {
            type: 'bulk_materials',
            lessonIds: state.selectedLessonIds.slice(),
            attachmentIds: [],
            replaceVideo: false,
            video: { provider: '', url: '', attachment_id: 0 }
        };
        renderModal();
    }

    function closeModal() {
        unmountWpEditor('wpa-m-lesson-content');
        state.modal = null;
        var existing = document.getElementById('wpa-builder-modal');
        if (existing) existing.remove();
        if (state.modalFocusReturn && typeof state.modalFocusReturn.focus === 'function') {
            state.modalFocusReturn.focus();
        }
        state.modalFocusReturn = null;
    }

    function findSectionTitle(sectionId) {
        var sec = (state.data.sections || []).find(function (s) { return s.id === sectionId; });
        return sec ? sec.title : '';
    }

    function renderModal() {
        unmountWpEditor('wpa-m-lesson-content');
        var existing = document.getElementById('wpa-builder-modal');
        if (existing) existing.remove();
        if (!state.modal) return;

        var isFullscreen = state.modal.type === 'lesson' || state.modal.type === 'quiz';
        var backdrop = document.createElement('div');
        backdrop.id = 'wpa-builder-modal';
        backdrop.className = 'wpa-cb-modal-backdrop' + (isFullscreen ? ' is-fullscreen' : '');
        if (!isFullscreen) {
            backdrop.addEventListener('click', function (e) {
                if (e.target === backdrop) closeModal();
            });
        }

        var html = '<div class="wpa-cb-modal-panel" role="dialog" aria-modal="true" aria-labelledby="wpa-modal-title">';

        if (state.modal.type === 'topic') {
            var s = state.modal.section;
            var zoomStatus = (wpaBuilder.meeting_providers || {}).zoom || {};
            var googleStatus = (wpaBuilder.meeting_providers || {}).google || {};
            html += '<div class="wpa-cb-modal-head"><div class="wpa-cb-modal-head-left"><h2 id="wpa-modal-title">' + (s.id > 0 ? 'Edit Topic' : 'Add Topic') + '</h2></div>';
            html += '<button type="button" class="wpa-cb-icon-btn" data-close-modal aria-label="Close topic dialog">' + ICONS.close + '</button></div>';
            html += '<div class="wpa-cb-modal-body">';
            html += '<div class="wpa-cb-field"><label class="wpa-cb-label" for="wpa-m-topic-title">Topic Title</label><input class="wpa-cb-input" id="wpa-m-topic-title" type="text" value="' + esc(s.title) + '" placeholder="e.g. Module 1: Getting Started"></div>';
            html += '<div class="wpa-cb-field"><label class="wpa-cb-label" for="wpa-m-topic-desc">Summary (optional)</label><textarea class="wpa-cb-textarea" id="wpa-m-topic-desc" rows="3">' + esc(s.description) + '</textarea></div>';
            html += '<div class="wpa-cb-field"><span class="wpa-cb-label">Featured Image</span>';
            html += '<div class="wpa-cb-dropzone' + (s.featured_image_url ? ' has-image' : '') + '">';
            if (s.featured_image_url) {
                html += '<img src="' + esc(s.featured_image_url) + '" alt="Topic featured image preview" class="wpa-cb-thumb-img" width="280" height="158">';
            } else {
                html += ICONS.image + '<span class="wpa-cb-muted">No image selected.</span>';
            }
            html += '<input type="hidden" id="wpa-m-topic-image-id" value="' + esc(s.featured_image_id || 0) + '">';
            html += '<div class="wpa-cb-action-row"><button type="button" class="wpa-cb-btn" id="wpa-m-topic-pick-image">' + (s.featured_image_id ? 'Change Image' : 'Select Image') + '</button>';
            if (s.featured_image_id) html += '<button type="button" class="wpa-cb-btn wpa-cb-btn-danger-ghost" id="wpa-m-topic-clear-image">Remove</button>';
            html += '</div></div></div>';
            html += videoSourceControls('wpa-m-topic-preview', s.preview_video_provider || '', s.preview_video_url || '', s.preview_video_attachment_id || 0);
            html += '<div class="wpa-cb-meeting-box">';
            html += '<div class="wpa-cb-field"><label class="wpa-cb-label" for="wpa-m-topic-meeting-provider">Live Session</label><select class="wpa-cb-select" id="wpa-m-topic-meeting-provider">';
            html += '<option value="">No live session</option>';
            html += '<option value="zoom"' + (s.meeting_provider === 'zoom' ? ' selected' : '') + '>Zoom' + (zoomStatus.connected ? ' (connected)' : ' (not connected)') + '</option>';
            html += '<option value="google"' + (s.meeting_provider === 'google' ? ' selected' : '') + '>Google Meet' + (googleStatus.connected ? ' (connected)' : ' (not connected)') + '</option>';
            html += '</select></div>';
            if ((!zoomStatus.connected || !googleStatus.connected) && wpaBuilder.can_manage_meetings) {
                html += '<p class="wpa-cb-muted">Connect an account in <a href="' + esc(wpaBuilder.meetings_url) + '">WP Academy Meetings</a> before creating a session.</p>';
            }
            html += '<div id="wpa-m-topic-meeting-schedule" class="wpa-cb-modal-field-grid"' + (s.meeting_provider ? '' : ' hidden') + '>';
            html += '<div class="wpa-cb-field"><label class="wpa-cb-label" for="wpa-m-topic-meeting-start">Start Date & Time</label><input class="wpa-cb-input" id="wpa-m-topic-meeting-start" type="datetime-local" value="' + esc(s.meeting_start_at || '') + '"></div>';
            html += '<div class="wpa-cb-field"><label class="wpa-cb-label" for="wpa-m-topic-meeting-duration">Duration</label><select class="wpa-cb-select" id="wpa-m-topic-meeting-duration">';
            [15, 30, 45, 60, 90, 120, 180, 240].forEach(function (minutes) {
                html += '<option value="' + minutes + '"' + (parseInt(s.meeting_duration || 60, 10) === minutes ? ' selected' : '') + '>' + minutes + ' minutes</option>';
            });
            html += '</select></div>';
            html += '<div class="wpa-cb-field"><label class="wpa-cb-label" for="wpa-m-topic-meeting-timezone">Timezone</label><input class="wpa-cb-input" id="wpa-m-topic-meeting-timezone" type="text" value="' + esc(s.meeting_timezone || wpaBuilder.timezone || 'UTC') + '" placeholder="Asia/Jakarta"></div>';
            html += '</div>';
            if (s.meeting_url) {
                html += '<p class="wpa-cb-muted">Learner join link: <a href="' + esc(s.meeting_url) + '" target="_blank" rel="noopener noreferrer">Open meeting</a></p>';
            }
            html += '</div>';
            html += '<div class="wpa-cb-field"><label class="wpa-cb-label" for="wpa-m-topic-sort">Sort Order</label><input class="wpa-cb-input" id="wpa-m-topic-sort" type="number" min="1" value="' + esc(s.sort_order || 1) + '"></div>';
            html += '</div>';
            html += '<div class="wpa-cb-modal-foot"><button type="button" class="wpa-cb-btn" data-close-modal>Cancel</button><button type="button" class="wpa-cb-btn wpa-cb-btn-primary" id="wpa-m-save-topic">Save Topic</button></div>';
        } else if (state.modal.type === 'lesson') {
            var l = state.modal.lesson;
            var topicName = findSectionTitle(state.modal.sectionId);
            html += '<div class="wpa-cb-modal-head">';
            html += '<div class="wpa-cb-modal-head-left">' + ICONS.lesson + '<h2 id="wpa-modal-title">Lesson</h2><span class="wpa-cb-modal-topic-label">Topic: ' + esc(topicName || '(Untitled)') + '</span></div>';
            html += '<div class="wpa-cb-action-row"><button type="button" class="wpa-cb-btn wpa-cb-btn-primary" id="wpa-m-save-lesson">Save Lesson</button><button type="button" class="wpa-cb-icon-btn" data-close-modal aria-label="Close lesson editor">' + ICONS.close + '</button></div>';
            html += '</div>';
            html += '<div class="wpa-cb-modal-body is-flush">';
            html += '<div class="wpa-cb-split-layout">';
            html += '<div class="wpa-cb-main-col"><div class="wpa-cb-main-inner">';
            html += '<div class="wpa-cb-field"><label class="wpa-cb-label" for="wpa-m-lesson-title">Name</label><input class="wpa-cb-input" id="wpa-m-lesson-title" type="text" value="' + esc(l.title) + '" placeholder="Enter Lesson Name"></div>';
            html += '<div class="wpa-cb-field"><label class="wpa-cb-label" for="wpa-m-lesson-content">Content</label><div class="wpa-cb-editor-wrap"><textarea class="wpa-cb-textarea" id="wpa-m-lesson-content" rows="10" placeholder="Write lesson content...">' + esc(l.content) + '</textarea></div></div>';
            html += '<div class="wpa-cb-settings-card"><h3>Access & Publishing</h3>';
            html += '<div class="wpa-cb-modal-field-grid">';
            html += '<div class="wpa-cb-field"><label class="wpa-cb-label" for="wpa-m-lesson-pricing">Access Mode</label><select class="wpa-cb-select" id="wpa-m-lesson-pricing"><option value="inherit"' + (l.pricing_mode === 'inherit' ? ' selected' : '') + '>Inherit Course</option><option value="free"' + (l.pricing_mode === 'free' ? ' selected' : '') + '>Free Preview</option><option value="paid"' + (l.pricing_mode === 'paid' ? ' selected' : '') + '>Individual Paid</option></select></div>';
            html += '<div class="wpa-cb-field"><label class="wpa-cb-label" for="wpa-m-lesson-price">Individual Price (' + esc(state.data.currency) + ')</label><input class="wpa-cb-input" id="wpa-m-lesson-price" type="number" step="0.01" min="0" value="' + esc(l.price || 0) + '"></div>';
            html += '<div class="wpa-cb-field"><label class="wpa-cb-label" for="wpa-m-lesson-status">Status</label><select class="wpa-cb-select" id="wpa-m-lesson-status"><option value="publish"' + (l.status === 'publish' ? ' selected' : '') + '>Published</option><option value="draft"' + (l.status === 'draft' ? ' selected' : '') + '>Draft</option></select></div>';
            html += '<div class="wpa-cb-field"><label class="wpa-cb-label" for="wpa-m-lesson-sort">Sort Order</label><input class="wpa-cb-input" id="wpa-m-lesson-sort" type="number" min="1" value="' + esc(l.sort_order || 1) + '"></div>';
            html += '</div>';
            if (wpaBuilder.drip_global) {
                html += '<div class="wpa-cb-modal-field-grid">';
                html += '<div class="wpa-cb-toggle-row"><span class="wpa-cb-label">Enable Drip Delay</span>' + switchHtml('wpa-m-lesson-drip', l.drip_enabled, 'Enable Drip Delay') + '</div>';
                html += '<div class="wpa-cb-field"><label class="wpa-cb-label" for="wpa-m-lesson-drip-days">Delay Days</label><input class="wpa-cb-input" id="wpa-m-lesson-drip-days" type="number" min="0" value="' + esc(l.drip_delay_days || 0) + '"></div>';
                html += '</div>';
            }
            html += '</div></div></div>';

            html += '<aside class="wpa-cb-sidebar">';
            html += '<div class="wpa-cb-side-group"><span class="wpa-cb-label">Featured Image</span>';
            html += '<div class="wpa-cb-dropzone' + (l.featured_image_url && !state.lessonThumbLoadFailed ? ' has-image' : '') + '">';
            if (l.featured_image_url && !state.lessonThumbLoadFailed) {
                html += '<img src="' + esc(l.featured_image_url) + '" alt="Lesson featured image preview" class="wpa-cb-thumb-img" width="280" height="158" id="wpa-m-lesson-thumb-img">';
            } else {
                html += ICONS.image + '<span class="wpa-cb-muted">' + esc((state.lessonThumbLoadFailed || l.featured_image_id) ? 'Image preview unavailable.' : 'JPEG, PNG, GIF, and WebP') + '</span>';
            }
            if (state.lessonThumbError) html += '<p class="wpa-cb-error-text" role="alert">' + esc(state.lessonThumbError) + '</p>';
            html += '<div class="wpa-cb-action-row"><button type="button" class="wpa-cb-btn wpa-cb-btn-soft" id="wpa-m-lesson-pick-image">' + (l.featured_image_id ? 'Change Image' : 'Upload Image') + '</button>';
            if (l.featured_image_id) html += '<button type="button" class="wpa-cb-btn wpa-cb-btn-danger-ghost" id="wpa-m-lesson-clear-image">Remove</button>';
            html += '</div></div></div>';

            html += '<div class="wpa-cb-side-group"><span class="wpa-cb-label">Video</span>';
            html += videoSourceControls('wpa-m-lesson-video', l.video_provider || '', l.video_url || '', l.video_attachment_id || 0);
            html += '</div>';

            html += '<div class="wpa-cb-side-group"><span class="wpa-cb-label">Video Playback Time</span>';
            html += '<div class="wpa-cb-duration-grid">';
            html += '<div class="wpa-cb-affix-input"><input id="wpa-m-lesson-vh" type="number" min="0" value="' + esc(l.video_hours || 0) + '" aria-label="Video hours"><span class="wpa-cb-affix is-suffix">hr</span></div>';
            html += '<div class="wpa-cb-affix-input"><input id="wpa-m-lesson-vm" type="number" min="0" max="59" value="' + esc(l.video_minutes || 0) + '" aria-label="Video minutes"><span class="wpa-cb-affix is-suffix">min</span></div>';
            html += '<div class="wpa-cb-affix-input"><input id="wpa-m-lesson-vs" type="number" min="0" max="59" value="' + esc(l.video_seconds || 0) + '" aria-label="Video seconds"><span class="wpa-cb-affix is-suffix">sec</span></div>';
            html += '</div></div>';

            html += '<div class="wpa-cb-side-group"><span class="wpa-cb-label">Exercise Files</span>';
            html += '<button type="button" class="wpa-cb-btn wpa-cb-btn-soft wpa-cb-btn-block" id="wpa-m-lesson-pick-files">' + ICONS.clip + ' Upload Attachment</button>';
            if (l.materials && l.materials.length) {
                html += '<ul class="wpa-cb-attachment-list">';
                l.materials.forEach(function (m) {
                    html += '<li><span>' + esc(m.title) + '</span><button type="button" class="wpa-cb-btn wpa-cb-btn-danger-ghost" data-rm-lesson-mat="' + esc(m.id) + '" aria-label="Remove ' + esc(m.title) + '">Remove</button></li>';
                });
                html += '</ul>';
            }
            html += '</div>';
            html += '</aside></div></div>';
        } else if (state.modal.type === 'quiz') {
            var q = state.modal.quiz;
            var qTopic = findSectionTitle(state.modal.sectionId);
            var qs = q.settings;
            var totalPool = q.questions.length;
            var availQ = (qs.max_questions > 0 && qs.max_questions < totalPool) ? qs.max_questions : totalPool;

            html += '<div class="wpa-cb-modal-head">';
            html += '<div class="wpa-cb-modal-head-left">' + ICONS.quiz + '<h2 id="wpa-modal-title">Quiz</h2><span class="wpa-cb-modal-topic-label">Topic: ' + esc(qTopic || '(Untitled)') + '</span></div>';
            html += '<div class="wpa-cb-modal-tabs" role="tablist">';
            html += '<button type="button" role="tab" class="wpa-cb-modal-tab' + (state.modal.quizTab === 'details' ? ' is-active' : '') + '" aria-selected="' + (state.modal.quizTab === 'details') + '" data-quiz-tab="details">Question Details</button>';
            html += '<button type="button" role="tab" class="wpa-cb-modal-tab' + (state.modal.quizTab === 'settings' ? ' is-active' : '') + '" aria-selected="' + (state.modal.quizTab === 'settings') + '" data-quiz-tab="settings">Settings</button>';
            html += '</div>';
            html += '<div class="wpa-cb-action-row"><button type="button" class="wpa-cb-btn wpa-cb-btn-primary" id="wpa-m-save-quiz">Save Quiz</button><button type="button" class="wpa-cb-icon-btn" data-close-modal aria-label="Close quiz builder">' + ICONS.close + '</button></div>';
            html += '</div>';

            if (state.modal.quizTab === 'details') {
                html += '<div class="wpa-cb-modal-body is-flush"><div class="wpa-cb-quiz-grid">';
                // Left column: Title/summary + questions list
                html += '<div class="wpa-cb-quiz-col">';
                html += '<div class="wpa-cb-field"><label class="wpa-cb-label" for="wpa-m-quiz-title">Quiz Title</label><textarea class="wpa-cb-textarea" id="wpa-m-quiz-title" rows="2" placeholder="Add quiz title">' + esc(q.title) + '</textarea></div>';
                html += '<div class="wpa-cb-field"><label class="wpa-cb-label" for="wpa-m-quiz-summary">Summary</label><textarea class="wpa-cb-textarea" id="wpa-m-quiz-summary" rows="3" placeholder="Add a summary">' + esc(q.summary || '') + '</textarea></div>';
                html += '<div class="wpa-cb-action-row" style="justify-content:flex-end;"><button type="button" class="wpa-cb-btn" id="wpa-m-quiz-reset-meta">Cancel</button><button type="button" class="wpa-cb-btn wpa-cb-btn-soft" id="wpa-m-quiz-confirm-meta">Ok</button></div>';
                html += '<hr style="border:0;border-top:1px solid var(--wpa-cb-line);margin:4px 0;">';
                html += '<div class="wpa-cb-toggle-row"><span class="wpa-cb-label">Questions (' + totalPool + ')</span><button type="button" class="wpa-cb-btn wpa-cb-btn-soft" id="wpa-m-add-q">' + ICONS.plus + ' Add Question</button></div>';
                q.questions.forEach(function (item, qi) {
                    var selected = qi === state.modal.selectedQIndex;
                    html += '<button type="button" class="wpa-cb-quiz-q-item' + (selected ? ' is-selected' : '') + '" data-select-q="' + qi + '">';
                    html += '<span>' + (qi + 1) + '. ' + esc(item.question_text ? item.question_text.slice(0, 32) : 'Untitled question') + '</span>';
                    html += '<span class="wpa-cb-badge">' + esc(item.points) + 'pt</span>';
                    html += '</button>';
                });
                html += '</div>';

                // Center column: active question editor or empty state
                var activeQ = (state.modal.selectedQIndex >= 0 && state.modal.selectedQIndex < q.questions.length) ? q.questions[state.modal.selectedQIndex] : null;
                html += '<div class="wpa-cb-quiz-col is-center">';
                if (!q.title.trim() && !activeQ) {
                    html += '<div class="wpa-cb-quiz-empty">' + ICONS.quizEmpty + '<p>Enter a quiz title to begin. Add questions from the left column to build the assessment.</p></div>';
                } else if (!activeQ) {
                    html += '<div class="wpa-cb-quiz-empty">' + ICONS.quizEmpty + '<p>No question selected. Click <strong>Add Question</strong> or pick a question on the left.</p></div>';
                } else {
                    var qi = state.modal.selectedQIndex;
                    html += '<div class="wpa-cb-field"><label class="wpa-cb-label" for="wpa-m-q-text">Question ' + (qi + 1) + '</label><textarea class="wpa-cb-textarea" id="wpa-m-q-text" rows="3" data-active-q="question_text" placeholder="Write your question...">' + esc(activeQ.question_text) + '</textarea></div>';
                    html += '<div class="wpa-cb-field"><span class="wpa-cb-label">Answer Options</span>';
                    (activeQ.options || []).forEach(function (opt, oi) {
                        var inputType = activeQ.question_type === 'multiple_choice' ? 'checkbox' : 'radio';
                        html += '<div class="wpa-cb-opt-row">';
                        html += '<input type="' + inputType + '" name="q_corr_active" data-opt-corr="' + qi + ':' + oi + '"' + (opt.is_correct ? ' checked' : '') + ' aria-label="Mark option ' + (oi + 1) + ' as correct">';
                        html += '<input class="wpa-cb-input" type="text" data-opt-text="' + qi + ':' + oi + '" value="' + esc(opt.option_text) + '" placeholder="Option text">';
                        html += '<button type="button" class="wpa-cb-btn wpa-cb-btn-danger-ghost" data-rm-opt="' + qi + ':' + oi + '" aria-label="Remove option ' + (oi + 1) + '">Remove</button>';
                        html += '</div>';
                    });
                    html += '<div><button type="button" class="wpa-cb-btn" data-add-opt="' + qi + '">' + ICONS.plus + ' Add Option</button></div></div>';
                }
                html += '</div>';

                // Right column: question details
                html += '<div class="wpa-cb-quiz-col is-side">';
                if (!activeQ) {
                    html += '<p class="wpa-cb-muted">Create or select a question to view details.</p>';
                } else {
                    var rqi = state.modal.selectedQIndex;
                    html += '<div class="wpa-cb-field"><label class="wpa-cb-label" for="wpa-m-q-type">Question Type</label>';
                    html += '<select class="wpa-cb-select" id="wpa-m-q-type" data-active-q="question_type">';
                    html += '<option value="single_choice"' + (activeQ.question_type === 'single_choice' ? ' selected' : '') + '>Single Choice</option>';
                    html += '<option value="multiple_choice"' + (activeQ.question_type === 'multiple_choice' ? ' selected' : '') + '>Multiple Choice</option>';
                    html += '<option value="true_false"' + (activeQ.question_type === 'true_false' ? ' selected' : '') + '>True / False</option>';
                    html += '</select></div>';
                    html += '<div class="wpa-cb-field"><label class="wpa-cb-label" for="wpa-m-q-points">Points</label><input class="wpa-cb-input" id="wpa-m-q-points" type="number" min="0" data-active-q="points" value="' + esc(activeQ.points) + '"></div>';
                    html += '<button type="button" class="wpa-cb-btn wpa-cb-btn-danger-ghost wpa-cb-btn-block" data-rm-q="' + rqi + '">Remove Question</button>';
                }
                html += '</div></div></div>';
            } else {
                html += '<div class="wpa-cb-modal-body is-flush" style="background:var(--wpa-cb-sidebar);"><div class="wpa-cb-quiz-settings-wrap">';
                html += '<div style="display:flex;flex-direction:column;gap:16px;">';
                html += '<div class="wpa-cb-settings-card"><h3>Quiz Scope</h3>';
                html += '<div class="wpa-cb-toggle-row"><label class="wpa-cb-label" for="wpa-qs-order">Question Order</label><select class="wpa-cb-select" style="width:160px;" id="wpa-qs-order"><option value="random"' + (qs.question_order === 'random' ? ' selected' : '') + '>Random</option><option value="sequential"' + (qs.question_order === 'sequential' ? ' selected' : '') + '>Sequential</option></select></div>';
                html += '<label class="wpa-cb-cat-item"><input type="checkbox" id="wpa-qs-allow-multi"' + (q.attempt_limit !== '' && q.attempt_limit != null ? ' checked' : '') + '> Allow multiple attempts</label>';
                html += '<div class="wpa-cb-field" id="wpa-qs-limit-wrap"' + (q.attempt_limit !== '' && q.attempt_limit != null ? '' : ' hidden') + '><label class="wpa-cb-label" for="wpa-m-quiz-limit">Maximum Attempts (leave blank for unlimited)</label><input class="wpa-cb-input" id="wpa-m-quiz-limit" type="number" min="1" value="' + esc(q.attempt_limit == null ? '' : q.attempt_limit) + '"></div>';
                html += '<label class="wpa-cb-cat-item"><input type="checkbox" id="wpa-qs-max-en"' + (qs.max_questions > 0 ? ' checked' : '') + '> Set maximum questions per quiz</label>';
                html += '<div class="wpa-cb-field" id="wpa-qs-max-wrap"' + (qs.max_questions > 0 ? '' : ' hidden') + '><label class="wpa-cb-label" for="wpa-qs-max-val">Questions Per Attempt</label><input class="wpa-cb-input" id="wpa-qs-max-val" type="number" min="1" value="' + esc(qs.max_questions || 1) + '"></div>';
                html += '</div>';

                html += '<div class="wpa-cb-settings-card"><h3>Grading</h3>';
                html += '<div class="wpa-cb-toggle-row"><label class="wpa-cb-label" for="wpa-m-quiz-pass">Passing Grade</label><div class="wpa-cb-affix-input" style="width:120px;"><input id="wpa-m-quiz-pass" type="number" min="0" max="100" value="' + esc(q.pass_percentage) + '"><span class="wpa-cb-affix is-suffix">%</span></div></div>';
                html += '</div>';

                html += '<div class="wpa-cb-settings-card"><h3>Timing</h3>';
                html += '<label class="wpa-cb-cat-item"><input type="checkbox" id="wpa-qs-time-en"' + (qs.time_limit_enabled ? ' checked' : '') + '> Set time limit</label>';
                html += '<div class="wpa-cb-modal-field-grid" id="wpa-qs-time-wrap"' + (qs.time_limit_enabled ? '' : ' hidden') + '><input class="wpa-cb-input" id="wpa-qs-time-val" type="number" min="1" value="' + esc(qs.time_limit_value || 30) + '" aria-label="Time limit value"><select class="wpa-cb-select" id="wpa-qs-time-unit" aria-label="Time limit unit"><option value="minutes"' + (qs.time_limit_unit === 'minutes' ? ' selected' : '') + '>Minutes</option><option value="hours"' + (qs.time_limit_unit === 'hours' ? ' selected' : '') + '>Hours</option></select></div>';
                html += '<label class="wpa-cb-cat-item"><input type="checkbox" id="wpa-qs-auto-start"' + (qs.auto_start ? ' checked' : '') + '> Auto start quiz</label>';
                html += '</div>';

                html += '<div class="wpa-cb-settings-card"><h3>Navigation & Display</h3>';
                html += '<span class="wpa-cb-label">Layout</span><p class="wpa-cb-muted">Choose how students will answer the questions.</p>';
                html += '<div class="wpa-cb-layout-choices">';
                html += '<button type="button" class="wpa-cb-layout-choice' + (qs.layout === 'single_question' ? ' is-selected' : '') + '" data-quiz-layout="single_question">' + ICONS.layoutSingle + '<span>Single Question</span></button>';
                html += '<button type="button" class="wpa-cb-layout-choice' + (qs.layout === 'full_page' ? ' is-selected' : '') + '" data-quiz-layout="full_page">' + ICONS.layoutFull + '<span>Full Page</span></button>';
                html += '</div>';
                html += '<label class="wpa-cb-cat-item"><input type="checkbox" id="wpa-qs-pagination"' + (qs.show_pagination ? ' checked' : '') + '> Show pagination</label>';
                html += '<label class="wpa-cb-cat-item"><input type="checkbox" id="wpa-qs-reveal"' + (qs.reveal_answers ? ' checked' : '') + '> Reveal answers after submission</label>';
                html += '<div class="wpa-cb-toggle-row"><span class="wpa-cb-label">Hide "Previous" button</span>' + switchHtml('wpa-qs-hide-prev', qs.hide_prev_button, 'Hide Previous button') + '</div>';
                html += '<div class="wpa-cb-toggle-row"><span class="wpa-cb-label">Hide question number</span>' + switchHtml('wpa-qs-hide-num', qs.hide_question_number, 'Hide question number') + '</div>';
                html += '</div></div>';

                html += '<aside style="display:flex;flex-direction:column;gap:14px;">';
                html += '<div class="wpa-cb-settings-card">';
                html += '<div class="wpa-cb-pool-stats"><div><span class="wpa-cb-muted">Total questions in pool</span><div class="wpa-cb-pool-num">' + totalPool + ' Q</div></div><span aria-hidden="true">&rarr;</span><div><span class="wpa-cb-muted">Available to answer</span><div class="wpa-cb-pool-num is-available">' + availQ + ' Q</div></div></div>';
                html += '<p class="wpa-cb-muted">Students will have ' + availQ + ' out of ' + totalPool + ' questions available to answer.</p>';
                html += '<div><div class="wpa-cb-pool-num" style="font-size:20px;">' + esc(q.pass_percentage) + '%</div><span class="wpa-cb-muted">Passing grade</span></div>';
                html += '<div class="wpa-cb-field"><label class="wpa-cb-label" for="wpa-m-quiz-sort">Sort Order</label><input class="wpa-cb-input" id="wpa-m-quiz-sort" type="number" min="1" value="' + esc(q.sort_order || 1) + '"></div>';
                html += '</div></aside></div></div>';
            }
        } else if (state.modal.type === 'bulk_materials') {
            var bulk = state.modal;
            html += '<div class="wpa-cb-modal-head"><div class="wpa-cb-modal-head-left"><h2 id="wpa-modal-title">Update selected lessons</h2></div><button type="button" class="wpa-cb-icon-btn" data-close-modal aria-label="Close dialog">' + ICONS.close + '</button></div>';
            html += '<div class="wpa-cb-modal-body">';
            html += '<p class="wpa-cb-muted">Changes apply to ' + bulk.lessonIds.length + ' selected lessons.</p>';
            html += '<div class="wpa-cb-field"><span class="wpa-cb-label">Add material files</span><p class="wpa-cb-muted">Selected files are appended to each lesson.</p>';
            html += '<button type="button" class="wpa-cb-btn" id="wpa-m-pick-materials">Choose files</button>';
            html += '<ul class="wpa-cb-attachment-list">';
            bulk.attachmentIds.forEach(function (attachment) {
                html += '<li><span>' + esc(attachment.title) + '</span><button type="button" class="wpa-cb-btn wpa-cb-btn-danger-ghost" data-remove-material="' + attachment.id + '">Remove</button></li>';
            });
            html += '</ul></div>';
            html += '<label class="wpa-cb-cat-item"><input id="wpa-m-bulk-replace-video" type="checkbox"' + (bulk.replaceVideo ? ' checked' : '') + '> Replace video on selected lessons</label>';
            html += '<div id="wpa-m-bulk-video-wrap"' + (bulk.replaceVideo ? '' : ' hidden') + '>' + videoSourceControls('wpa-m-bulk-video', bulk.video.provider, bulk.video.url, bulk.video.attachment_id) + '</div>';
            html += '</div>';
            html += '<div class="wpa-cb-modal-foot"><button type="button" class="wpa-cb-btn" data-close-modal>Cancel</button><button type="button" class="wpa-cb-btn wpa-cb-btn-primary" id="wpa-m-save-bulk">Update Lessons</button></div>';
        }

        html += '</div>';
        backdrop.innerHTML = html;
        document.body.appendChild(backdrop);

        if (state.modal.type === 'lesson') {
            mountWpEditor('wpa-m-lesson-content');
        }

        var firstControl = backdrop.querySelector('.wpa-cb-modal-panel input:not([type="hidden"]), .wpa-cb-modal-panel select, .wpa-cb-modal-panel textarea, .wpa-cb-modal-panel button');
        if (firstControl) firstControl.focus();

        backdrop.querySelectorAll('[data-close-modal]').forEach(function (b) {
            b.addEventListener('click', closeModal);
        });

        bindModalEvents(backdrop);
    }

    function bindModalEvents(backdrop) {
        if (state.modal.type === 'topic') {
            var topicPick = document.getElementById('wpa-m-topic-pick-image');
            if (topicPick) {
                topicPick.addEventListener('click', function () {
                    if (typeof wp === 'undefined' || !wp.media) { toast('The WordPress Media Library is unavailable.', true); return; }
                    var frame = wp.media({ title: 'Select Topic Image', button: { text: 'Use Image' }, library: { type: 'image' }, multiple: false });
                    frame.on('select', function () {
                        var image = frame.state().get('selection').first().toJSON();
                        state.modal.section.title = document.getElementById('wpa-m-topic-title').value;
                        state.modal.section.description = document.getElementById('wpa-m-topic-desc').value;
                        state.modal.section.sort_order = document.getElementById('wpa-m-topic-sort').value;
                        state.modal.section.featured_image_id = image.id;
                        state.modal.section.featured_image_url = (image.sizes && image.sizes.medium ? image.sizes.medium.url : image.url);
                        renderModal();
                    });
                    frame.open();
                });
            }
            var topicClear = document.getElementById('wpa-m-topic-clear-image');
            if (topicClear) {
                topicClear.addEventListener('click', function () {
                    state.modal.section.featured_image_id = 0;
                    state.modal.section.featured_image_url = '';
                    renderModal();
                });
            }
            bindVideoSourceControls(backdrop, 'wpa-m-topic-preview', state.modal.section, 'preview_video_provider', 'preview_video_url', 'preview_video_attachment_id', renderModal);
            var mp = document.getElementById('wpa-m-topic-meeting-provider');
            var ms = document.getElementById('wpa-m-topic-meeting-schedule');
            if (mp && ms) {
                mp.addEventListener('change', function () {
                    ms.hidden = mp.value === '';
                    state.modal.section.meeting_provider = mp.value;
                });
            }
            document.getElementById('wpa-m-save-topic').addEventListener('click', function () {
                var title = document.getElementById('wpa-m-topic-title').value.trim();
                if (!title) { toast('Enter a topic title.', true); return; }
                ensureSavedCourse().then(function () {
                    return ajax('wpa_builder_save_section', {
                        course_id: state.courseId,
                        section_id: state.modal.section.id,
                        title: title,
                        description: document.getElementById('wpa-m-topic-desc').value,
                        sort_order: document.getElementById('wpa-m-topic-sort').value,
                        featured_image_id: document.getElementById('wpa-m-topic-image-id').value,
                        preview_video_provider: document.getElementById('wpa-m-topic-preview-video-provider').value,
                        preview_video_url: document.getElementById('wpa-m-topic-preview-video-url').value,
                        preview_video_attachment_id: document.getElementById('wpa-m-topic-preview-video-attachment-id').value,
                        meeting_provider: mp ? mp.value : '',
                        meeting_start_at: document.getElementById('wpa-m-topic-meeting-start') ? document.getElementById('wpa-m-topic-meeting-start').value : '',
                        meeting_duration: document.getElementById('wpa-m-topic-meeting-duration') ? document.getElementById('wpa-m-topic-meeting-duration').value : 60,
                        meeting_timezone: document.getElementById('wpa-m-topic-meeting-timezone') ? document.getElementById('wpa-m-topic-meeting-timezone').value : ''
                    });
                }).then(function (data) {
                    var prevIds = (state.data.sections || []).map(function (sec) { return sec.id; });
                    state.data = data;
                    (data.sections || []).forEach(function (sec) {
                        if (prevIds.indexOf(sec.id) === -1 && state.expandedSectionIds.indexOf(sec.id) === -1) {
                            state.expandedSectionIds.push(sec.id);
                        }
                    });
                    closeModal();
                    render();
                    toast('Topic saved.', false);
                }).catch(function (err) { toast(err.message, true); });
            });
        } else if (state.modal.type === 'lesson') {
            var lesson = state.modal.lesson;
            function syncLessonInputs() {
                var el = function (id) { return document.getElementById(id); };
                if (el('wpa-m-lesson-title')) lesson.title = el('wpa-m-lesson-title').value;
                if (el('wpa-m-lesson-content')) lesson.content = readWpEditor('wpa-m-lesson-content', lesson.content || '');
                if (el('wpa-m-lesson-pricing')) lesson.pricing_mode = el('wpa-m-lesson-pricing').value;
                if (el('wpa-m-lesson-price')) lesson.price = el('wpa-m-lesson-price').value;
                if (el('wpa-m-lesson-status')) lesson.status = el('wpa-m-lesson-status').value;
                if (el('wpa-m-lesson-sort')) lesson.sort_order = el('wpa-m-lesson-sort').value;
                if (el('wpa-m-lesson-drip')) lesson.drip_enabled = el('wpa-m-lesson-drip').checked;
                if (el('wpa-m-lesson-drip-days')) lesson.drip_delay_days = el('wpa-m-lesson-drip-days').value;
                if (el('wpa-m-lesson-vh')) lesson.video_hours = parseInt(el('wpa-m-lesson-vh').value || '0', 10);
                if (el('wpa-m-lesson-vm')) lesson.video_minutes = parseInt(el('wpa-m-lesson-vm').value || '0', 10);
                if (el('wpa-m-lesson-vs')) lesson.video_seconds = parseInt(el('wpa-m-lesson-vs').value || '0', 10);
            }
            var lThumbImg = document.getElementById('wpa-m-lesson-thumb-img');
            if (lThumbImg) {
                lThumbImg.addEventListener('error', function () {
                    syncLessonInputs();
                    state.lessonThumbLoadFailed = true;
                    state.lessonThumbError = 'Image preview could not be loaded.';
                    renderModal();
                });
            }
            var lPick = document.getElementById('wpa-m-lesson-pick-image');
            if (lPick) {
                lPick.addEventListener('click', function () {
                    if (typeof wp === 'undefined' || !wp.media) {
                        syncLessonInputs();
                        state.lessonThumbError = 'The WordPress Media Library is unavailable.';
                        toast(state.lessonThumbError, true);
                        renderModal();
                        return;
                    }
                    var frame = wp.media({ title: 'Select Lesson Featured Image', button: { text: 'Use Image' }, library: { type: 'image' }, multiple: false });
                    frame.on('select', function () {
                        var att = frame.state().get('selection').first().toJSON();
                        syncLessonInputs();
                        if (!att || (att.type !== 'image' && String(att.mime || '').indexOf('image/') !== 0)) {
                            state.lessonThumbError = 'Select an image file from the Media Library.';
                            renderModal();
                            return;
                        }
                        lesson.featured_image_id = att.id;
                        lesson.featured_image_url = (att.sizes && att.sizes.medium ? att.sizes.medium.url : att.url);
                        state.lessonThumbError = '';
                        state.lessonThumbLoadFailed = false;
                        renderModal();
                    });
                    frame.open();
                });
            }
            var lClear = document.getElementById('wpa-m-lesson-clear-image');
            if (lClear) {
                lClear.addEventListener('click', function () {
                    syncLessonInputs();
                    lesson.featured_image_id = 0;
                    lesson.featured_image_url = '';
                    state.lessonThumbError = '';
                    state.lessonThumbLoadFailed = false;
                    renderModal();
                });
            }
            var lPickFiles = document.getElementById('wpa-m-lesson-pick-files');
            if (lPickFiles) {
                lPickFiles.addEventListener('click', function () {
                    if (typeof wp === 'undefined' || !wp.media) { toast('The WordPress Media Library is unavailable.', true); return; }
                    var frame = wp.media({ title: 'Select Exercise Files', button: { text: 'Attach Files' }, multiple: true });
                    frame.on('select', function () {
                        syncLessonInputs();
                        var existingIds = (lesson.materials || []).map(function (m) { return m.id; });
                        frame.state().get('selection').each(function (model) {
                            var att = model.toJSON();
                            if (existingIds.indexOf(att.id) === -1) {
                                existingIds.push(att.id);
                                lesson.materials.push({ id: att.id, title: att.title || att.filename || ('File #' + att.id) });
                            }
                        });
                        renderModal();
                    });
                    frame.open();
                });
            }
            backdrop.querySelectorAll('[data-rm-lesson-mat]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    syncLessonInputs();
                    var rmId = parseInt(btn.getAttribute('data-rm-lesson-mat'), 10);
                    lesson.materials = (lesson.materials || []).filter(function (m) { return m.id !== rmId; });
                    renderModal();
                });
            });
            bindVideoSourceControls(backdrop, 'wpa-m-lesson-video', lesson, 'video_provider', 'video_url', 'video_attachment_id', renderModal);
            document.getElementById('wpa-m-save-lesson').addEventListener('click', function () {
                syncLessonInputs();
                if (!lesson.title.trim()) { toast('Enter a lesson title.', true); return; }
                ajax('wpa_builder_save_lesson', {
                    course_id: state.courseId,
                    section_id: state.modal.sectionId,
                    lesson_id: lesson.id,
                    title: lesson.title.trim(),
                    content: lesson.content || '',
                    featured_image_id: lesson.featured_image_id || 0,
                    video_provider: document.getElementById('wpa-m-lesson-video-video-provider').value,
                    video_url: document.getElementById('wpa-m-lesson-video-video-url').value,
                    video_attachment_id: document.getElementById('wpa-m-lesson-video-video-attachment-id').value,
                    video_hours: lesson.video_hours || 0,
                    video_minutes: lesson.video_minutes || 0,
                    video_seconds: lesson.video_seconds || 0,
                    material_ids_present: 1,
                    material_ids: (lesson.materials || []).map(function (m) { return m.id; }),
                    pricing_mode: lesson.pricing_mode,
                    price: lesson.price,
                    status: lesson.status,
                    sort_order: lesson.sort_order,
                    drip_enabled: lesson.drip_enabled ? 1 : 0,
                    drip_delay_days: lesson.drip_delay_days || 0
                }).then(function (data) {
                    state.data = data;
                    closeModal();
                    render();
                    toast('Lesson saved.', false);
                }).catch(function (err) { toast(err.message, true); });
            });
        } else if (state.modal.type === 'quiz') {
            var qState = state.modal.quiz;
            var qs = qState.settings;
            function syncQuizInputs() {
                var el = function (id) { return document.getElementById(id); };
                if (el('wpa-m-quiz-title')) qState.title = el('wpa-m-quiz-title').value;
                if (el('wpa-m-quiz-summary')) qState.summary = el('wpa-m-quiz-summary').value;
                if (el('wpa-m-quiz-pass')) qState.pass_percentage = parseInt(el('wpa-m-quiz-pass').value || '80', 10);
                if (el('wpa-qs-allow-multi')) {
                    if (!el('wpa-qs-allow-multi').checked) {
                        qState.attempt_limit = '';
                    } else if (el('wpa-m-quiz-limit')) {
                        qState.attempt_limit = el('wpa-m-quiz-limit').value;
                    }
                }
                if (el('wpa-m-quiz-sort')) qState.sort_order = el('wpa-m-quiz-sort').value;
                if (el('wpa-qs-order')) qs.question_order = el('wpa-qs-order').value;
                if (el('wpa-qs-max-en')) {
                    qs.max_questions = el('wpa-qs-max-en').checked ? Math.max(1, parseInt((el('wpa-qs-max-val') || {}).value || '1', 10)) : 0;
                }
                if (el('wpa-qs-time-en')) qs.time_limit_enabled = el('wpa-qs-time-en').checked;
                if (el('wpa-qs-time-val')) qs.time_limit_value = parseInt(el('wpa-qs-time-val').value || '30', 10);
                if (el('wpa-qs-time-unit')) qs.time_limit_unit = el('wpa-qs-time-unit').value;
                if (el('wpa-qs-auto-start')) qs.auto_start = el('wpa-qs-auto-start').checked;
                if (el('wpa-qs-pagination')) qs.show_pagination = el('wpa-qs-pagination').checked;
                if (el('wpa-qs-reveal')) qs.reveal_answers = el('wpa-qs-reveal').checked;
                if (el('wpa-qs-hide-prev')) qs.hide_prev_button = el('wpa-qs-hide-prev').checked;
                if (el('wpa-qs-hide-num')) qs.hide_question_number = el('wpa-qs-hide-num').checked;

                if (state.modal.selectedQIndex >= 0 && qState.questions[state.modal.selectedQIndex]) {
                    var activeQ = qState.questions[state.modal.selectedQIndex];
                    backdrop.querySelectorAll('[data-active-q]').forEach(function (field) {
                        activeQ[field.getAttribute('data-active-q')] = field.value;
                    });
                }
                backdrop.querySelectorAll('[data-opt-text]').forEach(function (inp) {
                    var parts = inp.getAttribute('data-opt-text').split(':');
                    qState.questions[parseInt(parts[0], 10)].options[parseInt(parts[1], 10)].option_text = inp.value;
                });
                backdrop.querySelectorAll('[data-opt-corr]').forEach(function (inp) {
                    var parts = inp.getAttribute('data-opt-corr').split(':');
                    qState.questions[parseInt(parts[0], 10)].options[parseInt(parts[1], 10)].is_correct = inp.checked;
                });
            }

            backdrop.querySelectorAll('[data-quiz-tab]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    syncQuizInputs();
                    state.modal.quizTab = btn.getAttribute('data-quiz-tab');
                    renderModal();
                });
            });
            var confirmMeta = document.getElementById('wpa-m-quiz-confirm-meta');
            if (confirmMeta) {
                confirmMeta.addEventListener('click', function () {
                    syncQuizInputs();
                    state.modal.draftTitle = qState.title;
                    state.modal.draftSummary = qState.summary;
                    renderModal();
                    toast('Quiz details updated. Click Save Quiz to persist.', false);
                });
            }
            var resetMeta = document.getElementById('wpa-m-quiz-reset-meta');
            if (resetMeta) {
                resetMeta.addEventListener('click', function () {
                    qState.title = state.modal.draftTitle;
                    qState.summary = state.modal.draftSummary;
                    renderModal();
                });
            }
            var addQ = document.getElementById('wpa-m-add-q');
            if (addQ) {
                addQ.addEventListener('click', function () {
                    syncQuizInputs();
                    qState.questions.push({
                        id: 0,
                        question_type: 'single_choice',
                        question_text: '',
                        points: 1,
                        options: [
                            { id: 0, option_text: '', is_correct: true },
                            { id: 0, option_text: '', is_correct: false }
                        ]
                    });
                    state.modal.selectedQIndex = qState.questions.length - 1;
                    renderModal();
                });
            }
            backdrop.querySelectorAll('[data-select-q]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    syncQuizInputs();
                    state.modal.selectedQIndex = parseInt(btn.getAttribute('data-select-q'), 10);
                    renderModal();
                });
            });
            backdrop.querySelectorAll('[data-rm-q]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    syncQuizInputs();
                    qState.questions.splice(parseInt(btn.getAttribute('data-rm-q'), 10), 1);
                    state.modal.selectedQIndex = qState.questions.length ? Math.max(0, state.modal.selectedQIndex - 1) : -1;
                    renderModal();
                });
            });
            backdrop.querySelectorAll('[data-add-opt]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    syncQuizInputs();
                    qState.questions[parseInt(btn.getAttribute('data-add-opt'), 10)].options.push({ id: 0, option_text: '', is_correct: false });
                    renderModal();
                });
            });
            backdrop.querySelectorAll('[data-rm-opt]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    syncQuizInputs();
                    var parts = btn.getAttribute('data-rm-opt').split(':');
                    qState.questions[parseInt(parts[0], 10)].options.splice(parseInt(parts[1], 10), 1);
                    renderModal();
                });
            });
            var qTypeSel = document.getElementById('wpa-m-q-type');
            if (qTypeSel) {
                qTypeSel.addEventListener('change', function () {
                    syncQuizInputs();
                    renderModal();
                });
            }
            ['wpa-qs-allow-multi', 'wpa-qs-max-en', 'wpa-qs-time-en'].forEach(function (id) {
                var cb = document.getElementById(id);
                if (cb) {
                    cb.addEventListener('change', function () {
                        syncQuizInputs();
                        renderModal();
                    });
                }
            });
            backdrop.querySelectorAll('[data-quiz-layout]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    syncQuizInputs();
                    qs.layout = btn.getAttribute('data-quiz-layout');
                    renderModal();
                });
            });
            document.getElementById('wpa-m-save-quiz').addEventListener('click', function () {
                syncQuizInputs();
                if (!qState.title.trim()) {
                    state.modal.quizTab = 'details';
                    renderModal();
                    toast('Enter a quiz title.', true);
                    return;
                }
                ajax('wpa_builder_save_quiz', {
                    course_id: state.courseId,
                    section_id: state.modal.sectionId,
                    quiz_id: qState.id,
                    title: qState.title.trim(),
                    summary: qState.summary || '',
                    pass_percentage: qState.pass_percentage,
                    attempt_limit: qState.attempt_limit,
                    sort_order: qState.sort_order,
                    questions: JSON.stringify(qState.questions),
                    settings: JSON.stringify(qs)
                }).then(function (data) {
                    state.data = data;
                    closeModal();
                    render();
                    toast('Quiz saved.', false);
                }).catch(function (err) { toast(err.message, true); });
            });
        } else if (state.modal.type === 'bulk_materials') {
            var bulkState = state.modal;
            bindVideoSourceControls(backdrop, 'wpa-m-bulk-video', bulkState.video, 'provider', 'url', 'attachment_id', renderModal);
            var replaceCb = document.getElementById('wpa-m-bulk-replace-video');
            var bulkWrap = document.getElementById('wpa-m-bulk-video-wrap');
            replaceCb.addEventListener('change', function () {
                bulkState.replaceVideo = replaceCb.checked;
                bulkWrap.hidden = !bulkState.replaceVideo;
            });
            document.getElementById('wpa-m-pick-materials').addEventListener('click', function () {
                if (typeof wp === 'undefined' || !wp.media) { toast('The WordPress Media Library is unavailable.', true); return; }
                var frame = wp.media({ title: 'Select lesson materials', button: { text: 'Add to selected lessons' }, multiple: true });
                frame.on('select', function () {
                    var seen = bulkState.attachmentIds.map(function (item) { return item.id; });
                    frame.state().get('selection').each(function (model) {
                        var att = model.toJSON();
                        if (seen.indexOf(att.id) === -1) {
                            seen.push(att.id);
                            bulkState.attachmentIds.push({ id: att.id, title: att.title || att.filename || ('File #' + att.id) });
                        }
                    });
                    renderModal();
                });
                frame.open();
            });
            backdrop.querySelectorAll('[data-remove-material]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var removeId = parseInt(btn.getAttribute('data-remove-material'), 10);
                    bulkState.attachmentIds = bulkState.attachmentIds.filter(function (a) { return a.id !== removeId; });
                    renderModal();
                });
            });
            document.getElementById('wpa-m-save-bulk').addEventListener('click', function () {
                var saveBtn = document.getElementById('wpa-m-save-bulk');
                if (!bulkState.attachmentIds.length && !bulkState.replaceVideo) { toast('Choose files to add or enable video replacement.', true); return; }
                if (bulkState.replaceVideo && !bulkState.video.provider) { toast('Choose a video source to replace the selected lessons.', true); return; }
                saveBtn.disabled = true;
                ajax('wpa_builder_bulk_update_lessons', {
                    course_id: state.courseId,
                    lesson_ids: bulkState.lessonIds,
                    attachment_ids: bulkState.attachmentIds.map(function (a) { return a.id; }),
                    replace_video: bulkState.replaceVideo ? 1 : 0,
                    video_provider: bulkState.video.provider,
                    video_url: bulkState.video.url,
                    video_attachment_id: bulkState.video.attachment_id
                }).then(function (data) {
                    state.data = data;
                    state.selectedLessonIds = [];
                    closeModal();
                    render();
                    toast('Selected lessons updated.', false);
                }).catch(function (err) {
                    toast(err.message, true);
                    saveBtn.disabled = false;
                });
            });
        }
    }

    function renderTopbar(c) {
        var steps = [['basics', '1', 'Basics'], ['curriculum', '2', 'Curriculum'], ['additional', '3', 'Additional']];
        var primaryLabel = c.visibility === 'draft' ? 'Save Draft' : (c.status === 'publish' ? 'Update' : (c.schedule_enabled && c.schedule_at ? 'Schedule' : 'Publish'));
        var html = '<header class="wpa-cb-topbar">';
        html += '<div class="wpa-cb-topbar-left">';
        html += '<a href="' + esc(wpaBuilder.courses_url) + '" class="wpa-cb-brand"><span class="wpa-cb-brand-mark" aria-hidden="true">W</span><span>WP Academy</span></a>';
        html += '<nav class="wpa-cb-stepper" aria-label="Course Builder steps">';
        steps.forEach(function (st, idx) {
            if (idx > 0) html += '<span class="wpa-cb-step-line" aria-hidden="true"></span>';
            var active = state.activeStep === st[0];
            html += '<button type="button" class="wpa-cb-step' + (active ? ' is-active' : '') + '" aria-current="' + (active ? 'step' : 'false') + '" data-step="' + st[0] + '">';
            html += '<span class="wpa-cb-step-num" aria-hidden="true">' + st[1] + '</span><span>' + esc(st[2]) + '</span>';
            html += '</button>';
        });
        html += '</nav></div>';

        html += '<div class="wpa-cb-topbar-right">';
        if (c.permalink && c.id > 0) {
            html += '<a href="' + esc(c.permalink) + '" target="_blank" rel="noopener noreferrer" class="wpa-cb-preview-link"><span>Preview</span>' + ICONS.ext + '</a>';
        }
        html += '<div class="wpa-cb-split-wrap">';
        html += '<button type="button" class="wpa-cb-split-main" id="wpa-b-publish">' + esc(primaryLabel) + '</button>';
        html += '<button type="button" class="wpa-cb-split-toggle" id="wpa-b-split-toggle" aria-expanded="' + (state.splitMenuOpen ? 'true' : 'false') + '" aria-haspopup="menu" aria-label="More save options">' + ICONS.chevronDown + '</button>';
        html += '<div class="wpa-cb-split-menu" id="wpa-b-split-menu" role="menu"' + (state.splitMenuOpen ? '' : ' hidden') + '>';
        html += '<button type="button" role="menuitem" id="wpa-b-save-draft">Save as Draft</button>';
        if (c.id > 0) {
            html += '<button type="button" role="menuitem" class="is-danger" id="wpa-b-delete-course">Move to Trash</button>';
        }
        html += '</div></div>';
        html += '<a href="' + esc(wpaBuilder.courses_url) + '" class="wpa-cb-icon-btn" aria-label="Close Course Builder">' + ICONS.close + '</a>';
        html += '</div></header>';
        return html;
    }

    function renderBasicsStep(d, c) {
        var baseUrl = wpaBuilder.courses_base_url || '';
        var slugPreview = c.slug || '';
        var currencySym = d.currency_symbol || wpaBuilder.currency_symbol || d.currency;
        var filteredCats = (d.categories || []).filter(function (cat) {
            return !state.categorySearch || cat.name.toLowerCase().indexOf(state.categorySearch.toLowerCase()) !== -1;
        });
        var authors = d.authors || [];
        var currentAuthor = authors.find(function (a) { return a.id === c.author_id; }) || authors[0] || { id: c.author_id || 0, name: 'Current user', email: '', initials: 'U' };

        var html = '<div class="wpa-cb-split-layout">';
        // Main Column
        html += '<div class="wpa-cb-main-col"><div class="wpa-cb-main-inner">';
        html += '<div class="wpa-cb-field"><label class="wpa-cb-label" for="wpa-b-title">Title</label>';
        html += '<div class="wpa-cb-input-with-clear"><input class="wpa-cb-input" id="wpa-b-title" type="text" value="' + esc(c.title) + '" placeholder="Enter course title">';
        if (c.title) html += '<button type="button" class="wpa-cb-clear-inline" id="wpa-b-clear-title" aria-label="Clear title">' + ICONS.close + '</button>';
        html += '</div>';
        html += '<div class="wpa-cb-url-row"><span>Course URL:</span><span>' + esc(baseUrl) + '</span>';
        html += '<input type="text" id="wpa-b-slug" class="wpa-cb-url-slug-input" value="' + esc(slugPreview) + '" placeholder="course-slug" aria-label="Course URL slug">';
        if (c.permalink && c.id > 0) html += '<a href="' + esc(c.permalink) + '" target="_blank" rel="noopener noreferrer" aria-label="Open course URL">' + ICONS.ext + '</a>';
        html += '</div></div>';

        html += '<div class="wpa-cb-field"><label class="wpa-cb-label" for="wpa-b-desc">Description</label>';
        html += '<div class="wpa-cb-editor-wrap"><textarea class="wpa-cb-textarea" id="wpa-b-desc" rows="10" placeholder="Describe what students will learn in this course...">' + esc(c.description) + '</textarea></div></div>';

        // Options Card
        html += '<div class="wpa-cb-field"><span class="wpa-cb-label">Options</span>';
        html += '<div class="wpa-cb-options-card">';
        html += '<div class="wpa-cb-options-nav" role="tablist" aria-label="Course options">';
        [['general', ICONS.gear, 'General'], ['drip', ICONS.clock, 'Content Drip'], ['enrollment', ICONS.refresh, 'Enrollment']].forEach(function (tab) {
            var active = state.activeOptionTab === tab[0];
            html += '<button type="button" role="tab" class="wpa-cb-options-tab' + (active ? ' is-active' : '') + '" aria-selected="' + active + '" data-opt-tab="' + tab[0] + '">' + tab[1] + '<span>' + esc(tab[2]) + '</span></button>';
        });
        html += '</div><div class="wpa-cb-options-panel">';

        if (state.activeOptionTab === 'general') {
            html += '<div class="wpa-cb-field"><label class="wpa-cb-label" for="wpa-b-difficulty">Difficulty Level</label>';
            html += '<select class="wpa-cb-select" id="wpa-b-difficulty">';
            [['all', 'All Levels'], ['beginner', 'Beginner'], ['intermediate', 'Intermediate'], ['expert', 'Expert']].forEach(function (lv) {
                html += '<option value="' + lv[0] + '"' + ((c.difficulty_level || 'all') === lv[0] ? ' selected' : '') + '>' + lv[1] + '</option>';
            });
            html += '</select></div>';
            html += '<div class="wpa-cb-toggle-row"><div><div class="wpa-cb-label">Public Course</div><p class="wpa-cb-muted">Allow visitors to access course lessons without enrolling.</p></div>' + switchHtml('wpa-b-public-course', c.public_course, 'Public Course') + '</div>';
            html += '<div class="wpa-cb-toggle-row"><div><div class="wpa-cb-label">Q&amp;A</div><p class="wpa-cb-muted">Enable course question and answer setting.</p></div>' + switchHtml('wpa-b-qa-enabled', c.qa_enabled, 'Enable Q and A') + '</div>';
        } else if (state.activeOptionTab === 'drip') {
            html += '<div class="wpa-cb-toggle-row"><div><div class="wpa-cb-label">Enable Content Drip</div><p class="wpa-cb-muted">Release lessons progressively based on each lesson delay setting.</p></div>' + switchHtml('wpa-b-drip-enabled', c.drip_enabled, 'Enable Content Drip') + '</div>';
            if (!wpaBuilder.drip_global) {
                html += '<p class="wpa-cb-muted">Global drip enforcement is currently off in WP Academy Settings.</p>';
            }
            var dripLessons = [];
            (d.sections || []).forEach(function (sec) {
                (sec.lessons || []).forEach(function (l) {
                    if (l.drip_enabled) dripLessons.push(l);
                });
            });
            if (dripLessons.length) {
                html += '<ul class="wpa-cb-attachment-list">';
                dripLessons.forEach(function (l) {
                    html += '<li><span>' + esc(l.title) + '</span><span class="wpa-cb-badge">' + esc(l.drip_delay_days) + ' days</span></li>';
                });
                html += '</ul>';
            } else {
                html += '<p class="wpa-cb-muted">No lessons have drip delay enabled yet. Edit a lesson in Curriculum to set delay days.</p>';
            }
        } else {
            if (wpaBuilder.prereq_global) {
                html += '<div class="wpa-cb-toggle-row"><div><div class="wpa-cb-label">Require Prerequisite Course</div></div>' + switchHtml('wpa-b-prereq-en', c.prereq_enabled, 'Require Prerequisite Course') + '</div>';
                html += '<div class="wpa-cb-field"><label class="wpa-cb-label" for="wpa-b-prereq-id">Prerequisite Course</label><select class="wpa-cb-select" id="wpa-b-prereq-id"><option value="0">None</option>';
                (d.other_courses || []).forEach(function (oc) {
                    html += '<option value="' + oc.id + '"' + (c.prereq_course_id === oc.id ? ' selected' : '') + '>' + esc(oc.title) + '</option>';
                });
                html += '</select></div>';
            }
            html += '<div class="wpa-cb-toggle-row"><div><div class="wpa-cb-label">Enable Certificate Issuance</div></div>' + switchHtml('wpa-b-cert-en', c.cert_enabled, 'Enable Certificate Issuance') + '</div>';
            html += '<div class="wpa-cb-field"><label class="wpa-cb-label" for="wpa-b-cert-tpl">Certificate Template</label><select class="wpa-cb-select" id="wpa-b-cert-tpl"><option value="0">Select template</option>';
            (d.templates || []).forEach(function (tpl) {
                html += '<option value="' + tpl.id + '"' + (c.cert_template_id === tpl.id ? ' selected' : '') + '>' + esc(tpl.name) + '</option>';
            });
            html += '</select>';
            if (c.cert_enabled && !c.cert_template_id) html += '<p class="wpa-cb-error-text">Assign a template so PDF certificates can be generated on completion.</p>';
            if (!(d.templates || []).length) html += '<p class="wpa-cb-muted"><a href="' + esc(wpaBuilder.certs_url) + '">Upload a certificate template</a></p>';
            html += '</div>';
            html += '<div class="wpa-cb-field"><span class="wpa-cb-label">Enrolled Students (' + (d.students || []).length + ')</span>';
            if (!(d.students || []).length) {
                html += '<p class="wpa-cb-muted">No students enrolled in this course yet.</p>';
            } else {
                html += '<ul class="wpa-cb-attachment-list">';
                d.students.slice(0, 8).forEach(function (st) {
                    html += '<li><a href="' + esc(wpaBuilder.student_url + '&user_id=' + st.user_id) + '"><strong>' + esc(st.name) + '</strong></a><span class="wpa-cb-badge' + (st.status === 'active' ? ' is-ok' : '') + '">' + esc(st.status) + '</span></li>';
                });
                html += '</ul>';
            }
            html += '</div>';
        }
        html += '</div></div></div>';

        html += '<div class="wpa-cb-step-nav"><button type="button" class="wpa-cb-btn" data-step="curriculum"><span>Next</span>' + ICONS.chevronRight + '</button></div>';
        html += '</div></div>';

        // Right Sidebar
        html += '<aside class="wpa-cb-sidebar">';
        html += '<div class="wpa-cb-side-group"><label class="wpa-cb-label" for="wpa-b-visibility">Visibility</label>';
        html += '<select class="wpa-cb-select" id="wpa-b-visibility">';
        [['public', 'Public'], ['draft', 'Draft'], ['private', 'Private'], ['password', 'Password Protected']].forEach(function (opt) {
            html += '<option value="' + opt[0] + '"' + ((c.visibility || 'public') === opt[0] ? ' selected' : '') + '>' + opt[1] + '</option>';
        });
        html += '</select>';
        if (c.visibility === 'password') {
            html += '<input class="wpa-cb-input" id="wpa-b-password" type="password" value="' + esc(c.post_password || '') + '" placeholder="Enter course password" aria-label="Course password">';
        }
        if (c.last_updated) {
            html += '<p class="wpa-cb-muted">Last updated on ' + esc(c.last_updated) + '</p>';
        }
        html += '<div class="wpa-cb-toggle-row wpa-cb-toggle-row-boxed"><span class="wpa-cb-label">Schedule</span>' + switchHtml('wpa-b-schedule-en', c.schedule_enabled, 'Schedule publish date') + '</div>';
        if (c.schedule_enabled) {
            html += '<input class="wpa-cb-input" id="wpa-b-schedule-at" type="datetime-local" value="' + esc(c.schedule_at || '') + '" aria-label="Schedule publish date and time">';
        }
        html += '</div>';

        // Featured Image
        html += '<div class="wpa-cb-side-group"><span class="wpa-cb-label">Featured Image</span>';
        html += '<div class="wpa-cb-dropzone' + (c.thumbnail_url && !state.thumbLoadFailed ? ' has-image' : '') + '">';
        if (c.thumbnail_url && !state.thumbLoadFailed) {
            var thumbAlt = c.title ? ('Featured image for ' + c.title) : 'Course featured image preview';
            html += '<img src="' + esc(c.thumbnail_url) + '" alt="' + esc(thumbAlt) + '" class="wpa-cb-thumb-img" width="280" height="158" id="wpa-b-thumb-img">';
        } else {
            html += ICONS.image + '<span class="wpa-cb-muted">' + esc((state.thumbLoadFailed || c.thumbnail_id) ? 'Image preview unavailable.' : 'No featured image selected.') + '</span>';
        }
        if (state.thumbError) {
            html += '<p class="wpa-cb-error-text" role="alert">' + esc(state.thumbError) + '</p>';
        }
        html += '<div class="wpa-cb-action-row">';
        html += '<button type="button" class="wpa-cb-btn wpa-cb-btn-soft" id="wpa-b-pick-thumb">' + (c.thumbnail_id ? 'Change Image' : 'Upload Image') + '</button>';
        if (c.thumbnail_id) html += '<button type="button" class="wpa-cb-btn wpa-cb-btn-danger-ghost" id="wpa-b-clear-thumb">Remove</button>';
        html += '</div></div></div>';

        // Intro Video
        html += '<div class="wpa-cb-side-group"><span class="wpa-cb-label">Intro Video</span>';
        if (!state.showIntroVideoFields && !c.preview_video_provider) {
            html += '<div class="wpa-cb-dropzone"><button type="button" class="wpa-cb-btn wpa-cb-btn-soft" id="wpa-b-open-intro-video">' + ICONS.plus + ' Add from URL</button><span class="wpa-cb-muted">YouTube, Vimeo, or Media Library video</span></div>';
        } else {
            html += videoSourceControls('wpa-b-preview', c.preview_video_provider || '', c.preview_video_url || '', c.preview_video_attachment_id || 0);
        }
        html += '</div>';

        // Pricing Model
        html += '<div class="wpa-cb-side-group"><span class="wpa-cb-label">Pricing Model</span>';
        html += '<div class="wpa-cb-radio-row">';
        html += '<label class="wpa-cb-radio-label"><input type="radio" name="wpa_b_pmode" value="free"' + (c.pricing_mode === 'free' ? ' checked' : '') + '> Free</label>';
        html += '<label class="wpa-cb-radio-label"><input type="radio" name="wpa_b_pmode" value="paid"' + (c.pricing_mode !== 'free' ? ' checked' : '') + '> Paid</label>';
        html += '</div>';
        if (c.pricing_mode !== 'free') {
            if (wpaBuilder.wc_active || (d.wc_product_options || []).length) {
                html += '<div class="wpa-cb-field"><label class="wpa-cb-label" for="wpa-b-wc-product">Select product</label><select class="wpa-cb-select" id="wpa-b-wc-product"><option value="0">None (direct checkout)</option>';
                (d.wc_product_options || []).forEach(function (prod) {
                    html += '<option value="' + prod.id + '"' + (c.wc_product_id === prod.id ? ' selected' : '') + '>' + esc(prod.title) + '</option>';
                });
                html += '</select></div>';
            }
            html += '<div class="wpa-cb-price-grid">';
            html += '<div class="wpa-cb-field"><label class="wpa-cb-label" for="wpa-b-price">Regular Price</label><div class="wpa-cb-affix-input"><span class="wpa-cb-affix">' + esc(currencySym) + '</span><input id="wpa-b-price" type="number" step="0.01" min="0" value="' + esc(c.price || 0) + '"></div></div>';
            html += '<div class="wpa-cb-field"><label class="wpa-cb-label" for="wpa-b-sale-price">Sale Price</label><div class="wpa-cb-affix-input"><span class="wpa-cb-affix">' + esc(currencySym) + '</span><input id="wpa-b-sale-price" type="number" step="0.01" min="0" value="' + esc(c.sale_price || 0) + '"></div></div>';
            html += '</div>';
        }
        html += '</div>';

        // Categories
        html += '<div class="wpa-cb-side-group"><span class="wpa-cb-label">Categories</span>';
        html += '<div class="wpa-cb-cat-card">';
        html += '<input class="wpa-cb-input" id="wpa-b-cat-search" type="search" value="' + esc(state.categorySearch) + '" placeholder="Search categories" aria-label="Search categories">';
        html += '<div class="wpa-cb-cat-list">';
        if (!filteredCats.length) {
            html += '<p class="wpa-cb-muted">' + esc((d.categories || []).length ? 'No matching categories.' : 'No categories yet.') + '</p>';
        } else {
            filteredCats.forEach(function (cat) {
                var checked = (c.category_ids || []).indexOf(cat.id) !== -1;
                html += '<label class="wpa-cb-cat-item"><input type="checkbox" data-cat-id="' + cat.id + '"' + (checked ? ' checked' : '') + '><span>' + esc(cat.name) + '</span></label>';
            });
        }
        html += '</div>';
        if (state.categoryAdding) {
            html += '<div class="wpa-cb-cat-add-row"><input class="wpa-cb-input" id="wpa-b-new-cat-name" type="text" placeholder="Category name" aria-label="New category name"><button type="button" class="wpa-cb-btn wpa-cb-btn-primary" id="wpa-b-save-new-cat">Add</button></div>';
        } else {
            html += '<div><button type="button" class="wpa-cb-btn wpa-cb-btn-soft" id="wpa-b-open-add-cat">' + ICONS.plus + ' Add</button></div>';
        }
        html += '</div></div>';

        // Tags
        html += '<div class="wpa-cb-side-group"><label class="wpa-cb-label" for="wpa-b-tag-input">Tags</label>';
        html += '<div class="wpa-cb-tags-box">';
        (c.tags || []).forEach(function (tag, idx) {
            html += '<span class="wpa-cb-tag-chip">' + esc(tag) + '<button type="button" data-rm-tag="' + idx + '" aria-label="Remove tag ' + esc(tag) + '">' + ICONS.close + '</button></span>';
        });
        html += '<input class="wpa-cb-tags-input" id="wpa-b-tag-input" type="text" placeholder="Add tags"></div>';
        html += '<p class="wpa-cb-muted">Press Enter or comma to add a tag.</p></div>';

        // Author
        html += '<div class="wpa-cb-side-group"><span class="wpa-cb-label">Author</span>';
        html += '<div class="wpa-cb-author-card">';
        html += '<div class="wpa-cb-author-info"><span class="wpa-cb-avatar" aria-hidden="true">' + esc(currentAuthor.initials || 'U') + '</span>';
        html += '<div class="wpa-cb-author-meta"><strong>' + esc(currentAuthor.name) + '</strong><span>' + esc(currentAuthor.email) + '</span></div></div>';
        if (wpaBuilder.can_assign_author && authors.length > 1) {
            html += '<select class="wpa-cb-select" id="wpa-b-author" aria-label="Select course author">';
            authors.forEach(function (a) {
                html += '<option value="' + a.id + '"' + (a.id === c.author_id ? ' selected' : '') + '>' + esc(a.name + (a.email ? ' (' + a.email + ')' : '')) + '</option>';
            });
            html += '</select>';
        }
        html += '</div></div>';

        html += '</aside></div>';
        return html;
    }

    function renderCurriculumStep(d) {
        var sections = d.sections || [];
        var totalLessons = 0;
        var availableLessonIds = [];
        sections.forEach(function (s) {
            (s.lessons || []).forEach(function (l) { availableLessonIds.push(l.id); });
            totalLessons += (s.lessons || []).length;
        });
        state.selectedLessonIds = state.selectedLessonIds.filter(function (id) { return availableLessonIds.indexOf(id) !== -1; });
        var allExpanded = sections.length > 0 && sections.every(function (s) { return state.expandedSectionIds.indexOf(s.id) !== -1; });

        var html = '<div class="wpa-cb-curriculum-wrap">';
        html += '<div class="wpa-cb-step-header">';
        html += '<div class="wpa-cb-step-title-group"><button type="button" class="wpa-cb-icon-btn is-bordered" data-step="basics" aria-label="Back to Basics">' + ICONS.arrowLeft + '</button><h1>Curriculum</h1></div>';
        if (sections.length) {
            html += '<button type="button" class="wpa-cb-btn" id="wpa-b-toggle-expand">' + (allExpanded ? 'Collapse All' : 'Expand All') + '</button>';
        }
        html += '</div>';

        if (totalLessons > 0) {
            html += '<div class="wpa-bulk-toolbar"><span class="wpa-cb-muted">Select lessons to append material files or replace their video.</span>';
            html += '<button type="button" class="wpa-cb-btn" id="wpa-bulk-materials"' + (state.selectedLessonIds.length ? '' : ' disabled') + '>' + (state.selectedLessonIds.length ? ('Update ' + state.selectedLessonIds.length + ' selected lessons') : 'Update selected lessons') + '</button></div>';
        }

        if (!sections.length) {
            html += '<div class="wpa-cb-empty-card"><p>No topics yet. Add your first topic to organize lessons and quizzes.</p><button type="button" class="wpa-cb-btn wpa-cb-btn-soft" id="wpa-b-add-topic">' + ICONS.plus + ' Add Topic</button></div>';
        } else {
            sections.forEach(function (sec, idx) {
                var expanded = state.expandedSectionIds.indexOf(sec.id) !== -1;
                html += '<section class="wpa-cb-topic" draggable="true" data-topic-card="' + sec.id + '">';
                html += '<div class="wpa-cb-topic-head">';
                html += '<div class="wpa-cb-topic-left">';
                html += '<span class="wpa-cb-drag-handle" aria-hidden="true">' + ICONS.grip + '</span>';
                html += '<button type="button" class="wpa-cb-topic-toggle" data-toggle-sec="' + sec.id + '" aria-expanded="' + (expanded ? 'true' : 'false') + '">';
                html += '<span>' + esc(sec.title) + '</span>' + (expanded ? ICONS.chevronDown : ICONS.chevronRight);
                html += '</button></div>';
                html += '<details class="wpa-cb-menu-wrap"><summary aria-label="Topic actions for ' + esc(sec.title) + '">' + ICONS.more + '</summary>';
                html += '<div class="wpa-cb-split-menu" role="menu">';
                html += '<button type="button" role="menuitem" data-edit-sec="' + sec.id + '">Edit topic</button>';
                if (idx > 0) html += '<button type="button" role="menuitem" data-move-sec="' + idx + ':-1">Move up</button>';
                if (idx < sections.length - 1) html += '<button type="button" role="menuitem" data-move-sec="' + idx + ':1">Move down</button>';
                html += '<button type="button" role="menuitem" data-duplicate-sec="' + sec.id + '">Duplicate topic</button>';
                html += '<button type="button" role="menuitem" class="is-danger" data-del-sec="' + sec.id + '">Delete topic</button>';
                html += '</div></details></div>';

                if (expanded) {
                    html += '<div class="wpa-cb-topic-body">';
                    (sec.lessons || []).forEach(function (lesson) {
                        html += '<div class="wpa-cb-topic-item"><div class="wpa-cb-topic-item-left">';
                        html += '<label class="wpa-cb-lesson-select"><input type="checkbox" data-select-lesson="' + lesson.id + '"' + (state.selectedLessonIds.indexOf(lesson.id) !== -1 ? ' checked' : '') + ' aria-label="Select ' + esc(lesson.title) + '"></label>';
                        html += ICONS.lesson + '<strong>' + esc(lesson.title) + '</strong>';
                        if (lesson.materials && lesson.materials.length) html += '<span class="wpa-cb-badge">' + lesson.materials.length + ' files</span>';
                        if (lesson.pricing_mode === 'free') html += '<span class="wpa-cb-badge is-ok">Free Preview</span>';
                        if (lesson.status === 'draft') html += '<span class="wpa-cb-badge">Draft</span>';
                        html += '</div><div class="wpa-cb-action-row">';
                        html += '<button type="button" class="wpa-cb-btn" data-edit-lesson="' + sec.id + ':' + lesson.id + '">Edit</button>';
                        html += '<button type="button" class="wpa-cb-btn wpa-cb-btn-danger-ghost" data-del-lesson="' + lesson.id + '">Delete</button>';
                        html += '</div></div>';
                    });
                    (sec.quizzes || []).forEach(function (quiz) {
                        html += '<div class="wpa-cb-topic-item"><div class="wpa-cb-topic-item-left">';
                        html += ICONS.quiz + '<strong>' + esc(quiz.title) + '</strong><span class="wpa-cb-badge">' + quiz.questions.length + ' questions</span>';
                        html += '</div><div class="wpa-cb-action-row">';
                        html += '<button type="button" class="wpa-cb-btn" data-edit-quiz="' + sec.id + ':' + quiz.id + '">Edit</button>';
                        html += '<button type="button" class="wpa-cb-btn wpa-cb-btn-danger-ghost" data-del-quiz="' + quiz.id + '">Delete</button>';
                        html += '</div></div>';
                    });
                    html += '<div class="wpa-cb-topic-footer"><div class="wpa-cb-action-row">';
                    html += '<button type="button" class="wpa-cb-btn wpa-cb-btn-outline-accent" data-add-lesson="' + sec.id + '">' + ICONS.plus + ' Lesson</button>';
                    html += '<button type="button" class="wpa-cb-btn" data-add-quiz="' + sec.id + '">' + ICONS.plus + ' Quiz</button>';
                    html += '</div></div></div>';
                }
                html += '</section>';
            });
            html += '<div><button type="button" class="wpa-cb-btn wpa-cb-btn-soft" id="wpa-b-add-topic">' + ICONS.plus + ' Add Topic</button></div>';
        }

        html += '<div class="wpa-cb-step-nav">';
        html += '<button type="button" class="wpa-cb-icon-btn is-bordered" data-step="basics" aria-label="Previous step: Basics">' + ICONS.chevronLeft + '</button>';
        html += '<button type="button" class="wpa-cb-btn" data-step="additional"><span>Next</span>' + ICONS.chevronRight + '</button>';
        html += '</div></div>';
        return html;
    }

    function renderAdditionalStep(d, c) {
        var liveSections = (d.sections || []).filter(function (s) {
            return Boolean(s.meeting_provider || s.meeting_url || s.meeting_start_at);
        });
        var html = '<div class="wpa-cb-split-layout">';
        html += '<div class="wpa-cb-main-col"><div class="wpa-cb-main-inner">';
        html += '<div class="wpa-cb-step-title-group"><button type="button" class="wpa-cb-icon-btn is-bordered" data-step="curriculum" aria-label="Back to Curriculum">' + ICONS.arrowLeft + '</button><h1>Additional</h1></div>';
        html += '<div class="wpa-cb-overview-card">';
        html += '<div class="wpa-cb-overview-head"><h2>Overview</h2><p class="wpa-cb-muted">Provide essential course information to inform potential students.</p></div>';
        html += '<div class="wpa-cb-field"><label class="wpa-cb-label" for="wpa-b-learn">What Will I Learn?</label><textarea class="wpa-cb-textarea" id="wpa-b-learn" rows="3" placeholder="Define the key takeaways from this course (one per line)">' + esc(c.what_will_learn || '') + '</textarea></div>';
        html += '<div class="wpa-cb-field"><label class="wpa-cb-label" for="wpa-b-audience">Target Audience</label><textarea class="wpa-cb-textarea" id="wpa-b-audience" rows="3" placeholder="Specify who will benefit most from this course (one per line)">' + esc(c.target_audience || '') + '</textarea></div>';
        html += '<div class="wpa-cb-field"><span class="wpa-cb-label">Total Course Duration</span><div class="wpa-cb-modal-field-grid">';
        html += '<div class="wpa-cb-affix-input"><input id="wpa-b-dur-h" type="number" min="0" value="' + esc(c.duration_hours || 0) + '" aria-label="Course duration hours"><span class="wpa-cb-affix is-suffix">hour(s)</span></div>';
        html += '<div class="wpa-cb-affix-input"><input id="wpa-b-dur-m" type="number" min="0" max="59" value="' + esc(c.duration_minutes || 0) + '" aria-label="Course duration minutes"><span class="wpa-cb-affix is-suffix">min(s)</span></div>';
        html += '</div></div>';
        html += '<div class="wpa-cb-field"><label class="wpa-cb-label" for="wpa-b-materials-inc">Materials Included</label><textarea class="wpa-cb-textarea" id="wpa-b-materials-inc" rows="3" placeholder="A list of assets provided to students (one per line)">' + esc(c.materials_included || '') + '</textarea></div>';
        html += '<div class="wpa-cb-field"><label class="wpa-cb-label" for="wpa-b-requirements">Requirements/Instructions</label><textarea class="wpa-cb-textarea" id="wpa-b-requirements" rows="3" placeholder="Additional requirements or instructions (one per line)">' + esc(c.requirements || '') + '</textarea></div>';
        html += '<div class="wpa-cb-field"><label class="wpa-cb-label" for="wpa-b-excerpt">Short Summary (Excerpt)</label><textarea class="wpa-cb-textarea" id="wpa-b-excerpt" rows="2" placeholder="Brief summary displayed on course previews">' + esc(c.excerpt || '') + '</textarea></div>';
        html += '</div>';
        html += '<div class="wpa-cb-step-nav"><button type="button" class="wpa-cb-icon-btn is-bordered" data-step="curriculum" aria-label="Previous step: Curriculum">' + ICONS.chevronLeft + '</button></div>';
        html += '</div></div>';

        // Right Sidebar: Attachments & Schedule Live Class
        html += '<aside class="wpa-cb-sidebar">';
        html += '<div class="wpa-cb-side-group"><span class="wpa-cb-label">Attachments</span>';
        html += '<button type="button" class="wpa-cb-btn wpa-cb-btn-soft wpa-cb-btn-block" id="wpa-b-pick-attachments">' + ICONS.clip + ' Upload Attachment</button>';
        if ((c.attachments || []).length) {
            html += '<ul class="wpa-cb-attachment-list">';
            c.attachments.forEach(function (att) {
                html += '<li><span>' + esc(att.title) + '</span><button type="button" class="wpa-cb-btn wpa-cb-btn-danger-ghost" data-rm-course-att="' + esc(att.id) + '" aria-label="Remove ' + esc(att.title) + '">Remove</button></li>';
            });
            html += '</ul>';
        }
        html += '</div>';

        html += '<div class="wpa-cb-side-group"><span class="wpa-cb-label">Schedule Live Class</span>';
        html += '<button type="button" class="wpa-cb-btn wpa-cb-btn-soft wpa-cb-btn-block" data-new-live="zoom">' + ICONS.video + ' Create a Zoom Meeting</button>';
        if (!liveSections.length) {
            html += '<p class="wpa-cb-muted">No live sessions scheduled yet.</p>';
        } else {
            liveSections.forEach(function (sec) {
                html += '<div class="wpa-cb-live-card"><strong>' + esc(sec.title) + '</strong>';
                if (sec.meeting_start_at) html += '<span class="wpa-cb-muted">Start time: ' + esc(sec.meeting_start_at.replace('T', ' ')) + (sec.meeting_timezone ? ' (' + esc(sec.meeting_timezone) + ')' : '') + '</span>';
                html += '<div class="wpa-cb-action-row">';
                if (sec.meeting_url) html += '<a href="' + esc(sec.meeting_url) + '" target="_blank" rel="noopener noreferrer" class="wpa-cb-btn wpa-cb-btn-soft">Start Meeting</a>';
                html += '<button type="button" class="wpa-cb-btn" data-edit-sec="' + sec.id + '">Edit</button>';
                html += '</div></div>';
            });
        }
        html += '<button type="button" class="wpa-cb-btn wpa-cb-btn-outline-accent wpa-cb-btn-block" data-new-live="google">' + ICONS.video + ' Create a Google Meet Link</button>';
        html += '</div></aside></div>';
        return html;
    }

    function render() {
        unmountWpEditor('wpa-b-desc');
        var d = state.data;
        var c = d.course;
        var html = renderTopbar(c) + '<main class="wpa-cb-body">';
        if (state.activeStep === 'basics') {
            html += renderBasicsStep(d, c);
        } else if (state.activeStep === 'curriculum') {
            html += renderCurriculumStep(d);
        } else {
            html += renderAdditionalStep(d, c);
        }
        html += '</main>';
        root.innerHTML = html;

        if (state.activeStep === 'basics') {
            mountWpEditor('wpa-b-desc');
        }
        bindEvents();
    }

    function bindEvents() {
        var d = state.data;
        var c = d.course;

        // Topbar & navigation
        document.getElementById('wpa-b-publish').addEventListener('click', function () {
            var nextStatus = (c.visibility === 'draft') ? 'draft' : 'publish';
            saveCourse(nextStatus);
        });
        document.getElementById('wpa-b-save-draft').addEventListener('click', function () { saveCourse('draft'); });
        var splitToggle = document.getElementById('wpa-b-split-toggle');
        var splitMenu = document.getElementById('wpa-b-split-menu');
        if (splitToggle && splitMenu) {
            splitToggle.addEventListener('click', function (e) {
                e.stopPropagation();
                state.splitMenuOpen = !state.splitMenuOpen;
                splitMenu.hidden = !state.splitMenuOpen;
                splitToggle.setAttribute('aria-expanded', state.splitMenuOpen ? 'true' : 'false');
            });
        }
        var delCourseBtn = document.getElementById('wpa-b-delete-course');
        if (delCourseBtn) {
            delCourseBtn.addEventListener('click', function () {
                if (!window.confirm('Move this course to trash?')) return;
                ajax('wpa_builder_delete_course', { course_id: state.courseId })
                    .then(function () { window.location.href = wpaBuilder.courses_url; })
                    .catch(function (err) { toast(err.message, true); });
            });
        }
        root.querySelectorAll('[data-step]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                syncCourseFieldsFromDom();
                state.activeStep = btn.getAttribute('data-step');
                state.splitMenuOpen = false;
                render();
            });
        });

        // Basics step bindings
        var clearTitleBtn = document.getElementById('wpa-b-clear-title');
        if (clearTitleBtn) {
            clearTitleBtn.addEventListener('click', function () {
                syncCourseFieldsFromDom();
                c.title = '';
                render();
                var titleInput = document.getElementById('wpa-b-title');
                if (titleInput) titleInput.focus();
            });
        }
        root.querySelectorAll('[data-opt-tab]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                syncCourseFieldsFromDom();
                state.activeOptionTab = btn.getAttribute('data-opt-tab');
                render();
            });
        });
        var visSel = document.getElementById('wpa-b-visibility');
        if (visSel) {
            visSel.addEventListener('change', function () {
                syncCourseFieldsFromDom();
                c.visibility = visSel.value;
                render();
            });
        }
        var schedEn = document.getElementById('wpa-b-schedule-en');
        if (schedEn) {
            schedEn.addEventListener('change', function () {
                syncCourseFieldsFromDom();
                c.schedule_enabled = schedEn.checked;
                render();
            });
        }
        var thumbImg = document.getElementById('wpa-b-thumb-img');
        if (thumbImg) {
            thumbImg.addEventListener('error', function () {
                syncCourseFieldsFromDom();
                state.thumbLoadFailed = true;
                state.thumbError = 'Image preview could not be loaded. Choose another image or remove it.';
                render();
            });
        }
        var pickThumbBtn = document.getElementById('wpa-b-pick-thumb');
        if (pickThumbBtn) {
            pickThumbBtn.addEventListener('click', function () {
                if (typeof wp === 'undefined' || !wp.media) {
                    syncCourseFieldsFromDom();
                    state.thumbError = 'The WordPress Media Library is unavailable.';
                    toast(state.thumbError, true);
                    render();
                    var retryBtn = document.getElementById('wpa-b-pick-thumb');
                    if (retryBtn) retryBtn.focus();
                    return;
                }
                var frame = wp.media({ title: 'Select Course Featured Image', button: { text: 'Use Image' }, library: { type: 'image' }, multiple: false });
                frame.on('select', function () {
                    var selection = frame.state().get('selection').first();
                    var att = selection ? selection.toJSON() : null;
                    var isImage = att && (att.type === 'image' || String(att.mime || '').indexOf('image/') === 0);
                    syncCourseFieldsFromDom();
                    if (!isImage) {
                        state.thumbError = 'Select an image file from the Media Library.';
                        toast(state.thumbError, true);
                        render();
                        var invBtn = document.getElementById('wpa-b-pick-thumb');
                        if (invBtn) invBtn.focus();
                        return;
                    }
                    c.thumbnail_id = att.id;
                    c.thumbnail_url = (att.sizes && att.sizes.medium ? att.sizes.medium.url : att.url);
                    state.thumbError = '';
                    state.thumbLoadFailed = false;
                    render();
                    var nextBtn = document.getElementById('wpa-b-pick-thumb');
                    if (nextBtn) nextBtn.focus();
                });
                frame.open();
            });
        }
        var clearThumbBtn = document.getElementById('wpa-b-clear-thumb');
        if (clearThumbBtn) {
            clearThumbBtn.addEventListener('click', function () {
                syncCourseFieldsFromDom();
                c.thumbnail_id = 0;
                c.thumbnail_url = '';
                state.thumbError = '';
                state.thumbLoadFailed = false;
                render();
                var nextBtn = document.getElementById('wpa-b-pick-thumb');
                if (nextBtn) nextBtn.focus();
            });
        }
        var openIntroVideoBtn = document.getElementById('wpa-b-open-intro-video');
        if (openIntroVideoBtn) {
            openIntroVideoBtn.addEventListener('click', function () {
                syncCourseFieldsFromDom();
                state.showIntroVideoFields = true;
                render();
            });
        }
        bindVideoSourceControls(root, 'wpa-b-preview', c, 'preview_video_provider', 'preview_video_url', 'preview_video_attachment_id', render);

        root.querySelectorAll('input[name="wpa_b_pmode"]').forEach(function (r) {
            r.addEventListener('change', function () {
                syncCourseFieldsFromDom();
                c.pricing_mode = r.value;
                render();
            });
        });

        var catSearch = document.getElementById('wpa-b-cat-search');
        if (catSearch) {
            catSearch.addEventListener('input', function () {
                syncCourseFieldsFromDom();
                state.categorySearch = catSearch.value;
                render();
                var restored = document.getElementById('wpa-b-cat-search');
                if (restored) {
                    restored.focus();
                    restored.setSelectionRange(restored.value.length, restored.value.length);
                }
            });
        }
        root.querySelectorAll('[data-cat-id]').forEach(function (cb) {
            cb.addEventListener('change', function () {
                var id = parseInt(cb.getAttribute('data-cat-id'), 10);
                c.category_ids = cb.checked
                    ? (c.category_ids || []).concat([id]).filter(function (v, i, arr) { return arr.indexOf(v) === i; })
                    : (c.category_ids || []).filter(function (v) { return v !== id; });
            });
        });
        var openAddCat = document.getElementById('wpa-b-open-add-cat');
        if (openAddCat) {
            openAddCat.addEventListener('click', function () {
                syncCourseFieldsFromDom();
                state.categoryAdding = true;
                render();
                var inp = document.getElementById('wpa-b-new-cat-name');
                if (inp) inp.focus();
            });
        }
        var saveNewCat = document.getElementById('wpa-b-save-new-cat');
        if (saveNewCat) {
            saveNewCat.addEventListener('click', function () {
                var nameInp = document.getElementById('wpa-b-new-cat-name');
                var name = nameInp ? nameInp.value.trim() : '';
                if (!name) { toast('Enter a category name.', true); return; }
                syncCourseFieldsFromDom();
                ajax('wpa_builder_add_category', { name: name }).then(function (res) {
                    d.categories = res.categories || d.categories;
                    if (res.term_id && (c.category_ids || []).indexOf(res.term_id) === -1) {
                        c.category_ids = (c.category_ids || []).concat([res.term_id]);
                    }
                    state.categoryAdding = false;
                    render();
                    toast('Category added.', false);
                }).catch(function (err) { toast(err.message, true); });
            });
        }

        var tagInput = document.getElementById('wpa-b-tag-input');
        if (tagInput) {
            tagInput.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' || e.key === ',') {
                    e.preventDefault();
                    var val = tagInput.value.replace(/,/g, '').trim();
                    if (!val) return;
                    syncCourseFieldsFromDom();
                    c.tags = c.tags || [];
                    if (c.tags.indexOf(val) === -1) c.tags.push(val);
                    render();
                    var nextInp = document.getElementById('wpa-b-tag-input');
                    if (nextInp) nextInp.focus();
                }
            });
        }
        root.querySelectorAll('[data-rm-tag]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                syncCourseFieldsFromDom();
                c.tags.splice(parseInt(btn.getAttribute('data-rm-tag'), 10), 1);
                render();
            });
        });

        var authorSel = document.getElementById('wpa-b-author');
        if (authorSel) {
            authorSel.addEventListener('change', function () {
                syncCourseFieldsFromDom();
                c.author_id = parseInt(authorSel.value || '0', 10);
                render();
            });
        }

        // Curriculum step bindings
        var expandToggle = document.getElementById('wpa-b-toggle-expand');
        if (expandToggle) {
            expandToggle.addEventListener('click', function () {
                var allExpanded = (d.sections || []).every(function (s) { return state.expandedSectionIds.indexOf(s.id) !== -1; });
                state.expandedSectionIds = allExpanded ? [] : (d.sections || []).map(function (s) { return s.id; });
                render();
            });
        }
        root.querySelectorAll('[data-toggle-sec]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var id = parseInt(btn.getAttribute('data-toggle-sec'), 10);
                state.expandedSectionIds = state.expandedSectionIds.indexOf(id) !== -1
                    ? state.expandedSectionIds.filter(function (v) { return v !== id; })
                    : state.expandedSectionIds.concat([id]);
                render();
            });
        });
        root.querySelectorAll('[data-topic-card]').forEach(function (card) {
            var secId = parseInt(card.getAttribute('data-topic-card'), 10);
            card.addEventListener('dragstart', function () { state.dragSectionId = secId; });
            card.addEventListener('dragover', function (e) {
                if (state.dragSectionId && state.dragSectionId !== secId) {
                    e.preventDefault();
                    card.classList.add('is-drag-over');
                }
            });
            card.addEventListener('dragleave', function () { card.classList.remove('is-drag-over'); });
            card.addEventListener('drop', function (e) {
                e.preventDefault();
                card.classList.remove('is-drag-over');
                if (!state.dragSectionId || state.dragSectionId === secId) return;
                var ids = (d.sections || []).map(function (s) { return s.id; });
                var fromIdx = ids.indexOf(state.dragSectionId);
                var toIdx = ids.indexOf(secId);
                if (fromIdx === -1 || toIdx === -1) return;
                ids.splice(fromIdx, 1);
                ids.splice(toIdx, 0, state.dragSectionId);
                state.dragSectionId = 0;
                ajax('wpa_builder_reorder_sections', { course_id: state.courseId, order: ids })
                    .then(function (data) { state.data = data; render(); toast('Topic order updated.', false); })
                    .catch(function (err) { toast(err.message, true); });
            });
        });

        var addTopicBtn = document.getElementById('wpa-b-add-topic');
        if (addTopicBtn) addTopicBtn.addEventListener('click', function () { openTopicModal(null); });

        var bulkMaterialsBtn = document.getElementById('wpa-bulk-materials');
        if (bulkMaterialsBtn) {
            root.querySelectorAll('[data-select-lesson]').forEach(function (checkbox) {
                checkbox.addEventListener('change', function () {
                    var lessonId = parseInt(checkbox.getAttribute('data-select-lesson'), 10);
                    state.selectedLessonIds = checkbox.checked
                        ? state.selectedLessonIds.concat([lessonId])
                        : state.selectedLessonIds.filter(function (id) { return id !== lessonId; });
                    bulkMaterialsBtn.disabled = state.selectedLessonIds.length === 0;
                    bulkMaterialsBtn.textContent = state.selectedLessonIds.length
                        ? ('Update ' + state.selectedLessonIds.length + ' selected lessons')
                        : 'Update selected lessons';
                });
            });
            bulkMaterialsBtn.addEventListener('click', openBulkMaterialsModal);
        }

        root.querySelectorAll('[data-edit-sec]').forEach(function (b) {
            b.addEventListener('click', function () {
                var sec = (d.sections || []).find(function (s) { return s.id === parseInt(b.getAttribute('data-edit-sec'), 10); });
                if (sec) openTopicModal(sec);
            });
        });
        root.querySelectorAll('[data-del-sec]').forEach(function (b) {
            b.addEventListener('click', function () {
                if (!window.confirm('Delete this topic?')) return;
                ajax('wpa_builder_delete_section', { course_id: state.courseId, section_id: b.getAttribute('data-del-sec') })
                    .then(function (data) { state.data = data; render(); toast('Topic deleted.', false); })
                    .catch(function (err) { toast(err.message, true); });
            });
        });
        root.querySelectorAll('[data-duplicate-sec]').forEach(function (b) {
            b.addEventListener('click', function () {
                b.disabled = true;
                ajax('wpa_builder_duplicate_section', { course_id: state.courseId, section_id: b.getAttribute('data-duplicate-sec') })
                    .then(function (data) { state.data = data; render(); toast('Topic duplicated.', false); })
                    .catch(function (err) { toast(err.message, true); b.disabled = false; });
            });
        });
        root.querySelectorAll('[data-move-sec]').forEach(function (b) {
            b.addEventListener('click', function () {
                var parts = b.getAttribute('data-move-sec').split(':');
                var i = parseInt(parts[0], 10);
                var dir = parseInt(parts[1], 10);
                var ids = (d.sections || []).map(function (s) { return s.id; });
                var tmp = ids[i];
                ids[i] = ids[i + dir];
                ids[i + dir] = tmp;
                ajax('wpa_builder_reorder_sections', { course_id: state.courseId, order: ids })
                    .then(function (data) { state.data = data; render(); })
                    .catch(function (err) { toast(err.message, true); });
            });
        });
        root.querySelectorAll('[data-add-lesson]').forEach(function (b) {
            b.addEventListener('click', function () { openLessonModal(parseInt(b.getAttribute('data-add-lesson'), 10), null); });
        });
        root.querySelectorAll('[data-edit-lesson]').forEach(function (b) {
            b.addEventListener('click', function () {
                var p = b.getAttribute('data-edit-lesson').split(':');
                var sec = (d.sections || []).find(function (s) { return s.id === parseInt(p[0], 10); });
                var l = sec && (sec.lessons || []).find(function (item) { return item.id === parseInt(p[1], 10); });
                if (l) openLessonModal(sec.id, l);
            });
        });
        root.querySelectorAll('[data-del-lesson]').forEach(function (b) {
            b.addEventListener('click', function () {
                if (!window.confirm('Move this lesson to trash?')) return;
                ajax('wpa_builder_delete_lesson', { course_id: state.courseId, lesson_id: b.getAttribute('data-del-lesson') })
                    .then(function (data) { state.data = data; render(); toast('Lesson removed.', false); })
                    .catch(function (err) { toast(err.message, true); });
            });
        });
        root.querySelectorAll('[data-add-quiz]').forEach(function (b) {
            b.addEventListener('click', function () { openQuizModal(parseInt(b.getAttribute('data-add-quiz'), 10), null); });
        });
        root.querySelectorAll('[data-edit-quiz]').forEach(function (b) {
            b.addEventListener('click', function () {
                var p = b.getAttribute('data-edit-quiz').split(':');
                var sec = (d.sections || []).find(function (s) { return s.id === parseInt(p[0], 10); });
                var q = sec && (sec.quizzes || []).find(function (item) { return item.id === parseInt(p[1], 10); });
                if (q) openQuizModal(sec.id, q);
            });
        });
        root.querySelectorAll('[data-del-quiz]').forEach(function (b) {
            b.addEventListener('click', function () {
                if (!window.confirm('Move this quiz to trash?')) return;
                ajax('wpa_builder_delete_quiz', { course_id: state.courseId, quiz_id: b.getAttribute('data-del-quiz') })
                    .then(function (data) { state.data = data; render(); toast('Quiz removed.', false); })
                    .catch(function (err) { toast(err.message, true); });
            });
        });

        // Additional step bindings
        var pickCourseAtt = document.getElementById('wpa-b-pick-attachments');
        if (pickCourseAtt) {
            pickCourseAtt.addEventListener('click', function () {
                if (typeof wp === 'undefined' || !wp.media) { toast('The WordPress Media Library is unavailable.', true); return; }
                var frame = wp.media({ title: 'Select Course Attachments', button: { text: 'Attach Files' }, multiple: true });
                frame.on('select', function () {
                    syncCourseFieldsFromDom();
                    c.attachments = c.attachments || [];
                    var seen = c.attachments.map(function (a) { return a.id; });
                    frame.state().get('selection').each(function (model) {
                        var att = model.toJSON();
                        if (seen.indexOf(att.id) === -1) {
                            seen.push(att.id);
                            c.attachments.push({ id: att.id, title: att.title || att.filename || ('File #' + att.id) });
                        }
                    });
                    render();
                });
                frame.open();
            });
        }
        root.querySelectorAll('[data-rm-course-att]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                syncCourseFieldsFromDom();
                var rmId = parseInt(btn.getAttribute('data-rm-course-att'), 10);
                c.attachments = (c.attachments || []).filter(function (a) { return a.id !== rmId; });
                render();
            });
        });
        root.querySelectorAll('[data-new-live]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                openTopicModal(null, btn.getAttribute('data-new-live'));
            });
        });
    }

    document.addEventListener('click', function () {
        if (state.splitMenuOpen) {
            state.splitMenuOpen = false;
            var menu = document.getElementById('wpa-b-split-menu');
            var toggle = document.getElementById('wpa-b-split-toggle');
            if (menu) menu.hidden = true;
            if (toggle) toggle.setAttribute('aria-expanded', 'false');
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            if (state.splitMenuOpen) {
                state.splitMenuOpen = false;
                var menu = document.getElementById('wpa-b-split-menu');
                var toggle = document.getElementById('wpa-b-split-toggle');
                if (menu) menu.hidden = true;
                if (toggle) { toggle.setAttribute('aria-expanded', 'false'); toggle.focus(); }
                return;
            }
            if (state.modal) {
                closeModal();
                return;
            }
        }
        if (e.key === 'Tab' && state.modal) {
            var dialog = document.querySelector('#wpa-builder-modal .wpa-cb-modal-panel');
            if (!dialog) return;
            var candidates = dialog.querySelectorAll('a[href], button:not([disabled]), input:not([type="hidden"]):not([disabled]), select:not([disabled]), textarea:not([disabled])');
            var focusable = Array.prototype.filter.call(candidates, function (el) { return el.getClientRects().length > 0; });
            if (!focusable.length) return;
            var first = focusable[0];
            var last = focusable[focusable.length - 1];
            if (e.shiftKey && document.activeElement === first) {
                e.preventDefault();
                last.focus();
            } else if (!e.shiftKey && document.activeElement === last) {
                e.preventDefault();
                first.focus();
            }
        }
    });

    loadCourse();
})();
