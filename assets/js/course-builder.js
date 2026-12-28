(function () {
    'use strict';

    if (typeof wpaBuilder === 'undefined') {
        return;
    }

    var state = {
        courseId: parseInt(wpaBuilder.course_id || '0', 10),
        activeTab: 'curriculum',
        data: null,
        modal: null,
        modalFocusReturn: null
    };

    var root = document.getElementById('wpa-course-builder-root');
    if (!root) {
        return;
    }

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

    function loadCourse() {
        root.innerHTML = '<div class="wpa-builder-loading">Loading Course Builder...</div>';
        ajax('wpa_builder_load', { course_id: state.courseId })
            .then(function (data) {
                state.data = data;
                state.courseId = data.course.id;
                render();
            })
            .catch(function (err) {
                root.innerHTML = '<div class="wpa-inline-notice wpa-notice-error">' + esc(err.message) + '</div>';
            });
    }

    function collectCourseFields(overrideStatus) {
        var c = state.data.course;
        var value = function (id, fallback) {
            var field = document.getElementById(id);
            return field ? field.value : fallback;
        };
        var checked = function (id, fallback) {
            var field = document.getElementById(id);
            return field ? field.checked : fallback;
        };
        var selectedPricing = document.querySelector('input[name="wpa_b_pmode"]:checked');
        return {
            course_id: state.courseId,
            title: (document.getElementById('wpa-b-title') ? document.getElementById('wpa-b-title').value : c.title).trim(),
            description: value('wpa-b-desc', c.description || ''),
            excerpt: value('wpa-b-excerpt', c.excerpt || ''),
            status: overrideStatus || c.status || 'draft',
            thumbnail_id: c.thumbnail_id || 0,
            preview_video_provider: value('wpa-b-preview-video-provider', c.preview_video_provider || ''),
            preview_video_url: value('wpa-b-preview-video-url', c.preview_video_url || ''),
            preview_video_attachment_id: value('wpa-b-preview-video-attachment-id', c.preview_video_attachment_id || 0),
            pricing_mode: selectedPricing ? selectedPricing.value : (c.pricing_mode || 'paid'),
            price: value('wpa-b-price', c.price || 0),
            cert_enabled: checked('wpa-b-cert-en', c.cert_enabled) ? 1 : 0,
            cert_template_id: value('wpa-b-cert-tpl', c.cert_template_id || 0),
            prereq_enabled: checked('wpa-b-prereq-en', c.prereq_enabled) ? 1 : 0,
            prereq_course_id: value('wpa-b-prereq-id', c.prereq_course_id || 0)
        };
    }

    function saveCourse(overrideStatus) {
        var payload = collectCourseFields(overrideStatus);
        if (!payload.title) {
            toast('Enter a course title before saving.', true);
            var t = document.getElementById('wpa-b-title');
            if (t) t.focus();
            return Promise.reject(new Error('Title required'));
        }
        return ajax('wpa_builder_save_course', payload)
            .then(function (data) {
                state.data = data;
                state.courseId = data.course.id;
                if (window.history && window.history.replaceState) {
                    window.history.replaceState(null, '', wpaBuilder.builder_url + '&course_id=' + state.courseId);
                }
                render();
                toast(overrideStatus === 'publish' ? 'Course published.' : 'Course saved.', false);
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

    function openTopicModal(section) {
        state.modal = {
            type: 'topic',
            section: section || {
                id: 0,
                title: '',
                description: '',
                sort_order: (state.data.sections.length + 1),
                featured_image_id: 0,
                featured_image_url: '',
                preview_video_provider: '',
                preview_video_url: '',
                preview_video_attachment_id: 0,
                meeting_provider: '',
                meeting_start_at: '',
                meeting_duration: 60,
                meeting_timezone: ''
            }
        };
        renderModal();
    }

    function openLessonModal(sectionId, lesson) {
        state.modal = {
            type: 'lesson',
            sectionId: sectionId,
            lesson: lesson || {
                id: 0,
                title: '',
                content: '',
                status: 'publish',
                video_provider: '',
                video_url: '',
                video_attachment_id: 0,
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
        var clone = quiz ? JSON.parse(JSON.stringify(quiz)) : {
            id: 0,
            title: '',
            pass_percentage: 80,
            attempt_limit: '',
            sort_order: 1,
            questions: []
        };
        state.modal = { type: 'quiz', sectionId: sectionId, quiz: clone };
        renderModal();
    }

    function closeModal() {
        state.modal = null;
        var existing = document.getElementById('wpa-builder-modal');
        if (existing) existing.remove();
        if (state.modalFocusReturn && typeof state.modalFocusReturn.focus === 'function') {
            state.modalFocusReturn.focus();
        }
        state.modalFocusReturn = null;
    }

    function videoSourceControls(prefix, provider, url, attachmentId) {
        var sourceOptions = [
            ['', 'No video'],
            ['youtube', 'YouTube'],
            ['vimeo', 'Vimeo'],
            ['oembed', 'Other supported video URL'],
            ['self_hosted', 'Self-hosted video']
        ];
        var html = '<div class="wpa-video-source-fields">';
        html += '<div class="wpa-field"><label for="' + prefix + '-video-provider">Video source</label><select id="' + prefix + '-video-provider">';
        sourceOptions.forEach(function (option) {
            html += '<option value="' + option[0] + '"' + (provider === option[0] ? ' selected' : '') + '>' + option[1] + '</option>';
        });
        html += '</select></div>';
        html += '<div class="wpa-field" id="' + prefix + '-video-url-wrap"><label for="' + prefix + '-video-url">Video URL</label><input id="' + prefix + '-video-url" type="url" value="' + esc(url) + '" placeholder="https://"></div>';
        html += '<div class="wpa-field" id="' + prefix + '-video-upload-wrap"><label>Media Library video</label>';
        html += '<input type="hidden" id="' + prefix + '-video-attachment-id" value="' + esc(attachmentId || 0) + '">';
        html += '<div class="wpa-action-row"><button type="button" class="wpa-btn wpa-btn-secondary" data-pick-video="' + prefix + '">Select Video</button>';
        if (attachmentId) html += '<span class="wpa-selected-media">Video selected (ID ' + esc(attachmentId) + ')</span><button type="button" class="wpa-btn wpa-btn-secondary" data-clear-video="' + prefix + '">Remove</button>';
        html += '</div></div></div>';
        return html;
    }

    function bindVideoSourceControls(container, prefix, source, providerKey, urlKey, attachmentKey, rerender) {
        var provider = document.getElementById(prefix + '-video-provider');
        var url = document.getElementById(prefix + '-video-url');
        var attachment = document.getElementById(prefix + '-video-attachment-id');
        var urlWrap = document.getElementById(prefix + '-video-url-wrap');
        var uploadWrap = document.getElementById(prefix + '-video-upload-wrap');
        if (!provider || !url || !attachment) return;

        function syncSourceControls() {
            var isSelfHosted = provider.value === 'self_hosted';
            var hasSource = provider.value !== '';
            urlWrap.hidden = !hasSource || isSelfHosted;
            uploadWrap.hidden = !isSelfHosted;
            source[providerKey] = provider.value;
            source[urlKey] = url.value.trim();
            source[attachmentKey] = parseInt(attachment.value || '0', 10);
        }

        provider.addEventListener('change', syncSourceControls);
        url.addEventListener('input', syncSourceControls);
        syncSourceControls();

        var pick = container.querySelector('[data-pick-video="' + prefix + '"]');
        if (pick) {
            pick.addEventListener('click', function () {
                if (typeof wp === 'undefined' || !wp.media) {
                    toast('The WordPress Media Library is unavailable.', true);
                    return;
                }
                var frame = wp.media({
                    title: 'Select Course Video',
                    button: { text: 'Use Video' },
                    library: { type: 'video' },
                    multiple: false
                });
                frame.on('select', function () {
                    var selected = frame.state().get('selection').first().toJSON();
                    if (!selected.mime || selected.mime.indexOf('video/') !== 0) {
                        toast('Select a video file from the Media Library.', true);
                        return;
                    }
                    source[providerKey] = 'self_hosted';
                    source[urlKey] = '';
                    source[attachmentKey] = selected.id;
                    rerender();
                });
                frame.open();
            });
        }

        var clear = container.querySelector('[data-clear-video="' + prefix + '"]');
        if (clear) {
            clear.addEventListener('click', function () {
                source[attachmentKey] = 0;
                rerender();
            });
        }
    }

    function renderModal() {
        var existing = document.getElementById('wpa-builder-modal');
        if (existing) existing.remove();
        if (!state.modal) return;
        if (!state.modalFocusReturn) state.modalFocusReturn = document.activeElement;

        var backdrop = document.createElement('div');
        backdrop.id = 'wpa-builder-modal';
        backdrop.className = 'wpa-modal-backdrop';
        backdrop.addEventListener('click', function (e) {
            if (e.target === backdrop) closeModal();
        });

        var html = '<div class="wpa-modal-panel" role="dialog" aria-modal="true" aria-labelledby="wpa-modal-title">';

        if (state.modal.type === 'topic') {
            var s = state.modal.section;
            html += '<div class="wpa-modal-head"><h2 id="wpa-modal-title">' + (s.id > 0 ? 'Edit Topic' : 'Add Topic') + '</h2><button type="button" class="wpa-btn wpa-btn-secondary wpa-btn-sm" data-close-modal>Close</button></div>';
            html += '<div class="wpa-modal-body">';
            html += '<div class="wpa-field"><label for="wpa-m-topic-title">Topic Title</label><input id="wpa-m-topic-title" type="text" value="' + esc(s.title) + '" placeholder="e.g. Module 1: Getting Started"></div>';
            html += '<div class="wpa-field"><label for="wpa-m-topic-desc">Summary (optional)</label><textarea id="wpa-m-topic-desc" rows="3">' + esc(s.description) + '</textarea></div>';
            html += '<div class="wpa-field"><label>Featured Image</label>';
            if (s.featured_image_url) html += '<img src="' + esc(s.featured_image_url) + '" alt="" class="wpa-thumb-preview">';
            html += '<input type="hidden" id="wpa-m-topic-image-id" value="' + esc(s.featured_image_id || 0) + '"><div class="wpa-action-row"><button type="button" class="wpa-btn wpa-btn-secondary" id="wpa-m-topic-pick-image">' + (s.featured_image_id ? 'Change Image' : 'Select Image') + '</button>';
            if (s.featured_image_id) html += '<button type="button" class="wpa-btn wpa-btn-secondary" id="wpa-m-topic-clear-image">Remove</button>';
            html += '</div></div>';
            html += videoSourceControls('wpa-m-topic-preview', s.preview_video_provider || '', s.preview_video_url || '', s.preview_video_attachment_id || 0);
            var zoomStatus = (wpaBuilder.meeting_providers || {}).zoom || {};
            var googleStatus = (wpaBuilder.meeting_providers || {}).google || {};
            html += '<div class="wpa-meeting-fields">';
            html += '<div class="wpa-field"><label for="wpa-m-topic-meeting-provider">Live session</label><select id="wpa-m-topic-meeting-provider">';
            html += '<option value="">No live session</option>';
            html += '<option value="zoom"' + (s.meeting_provider === 'zoom' ? ' selected' : '') + '>Zoom' + (zoomStatus.connected ? ' - connected' : ' - not connected') + '</option>';
            html += '<option value="google"' + (s.meeting_provider === 'google' ? ' selected' : '') + '>Google Meet' + (googleStatus.connected ? ' - connected' : ' - not connected') + '</option>';
            html += '</select></div>';
            if ((!zoomStatus.connected || !googleStatus.connected) && wpaBuilder.can_manage_meetings) {
                html += '<p class="description">Connect an account in <a href="' + esc(wpaBuilder.meetings_url) + '">WP Academy &rarr; Meetings</a> before creating a session.</p>';
            } else if ((!zoomStatus.connected || !googleStatus.connected) && !wpaBuilder.can_manage_meetings) {
                html += '<p class="description">Ask a site administrator to connect Zoom or Google Meet in WP Academy settings.</p>';
            }
            html += '<div id="wpa-m-topic-meeting-schedule" class="wpa-modal-field-grid"' + (s.meeting_provider ? '' : ' hidden') + '>';
            html += '<div class="wpa-field"><label for="wpa-m-topic-meeting-start">Start date and time</label><input id="wpa-m-topic-meeting-start" type="datetime-local" value="' + esc(s.meeting_start_at || '') + '"></div>';
            html += '<div class="wpa-field"><label for="wpa-m-topic-meeting-duration">Duration</label><select id="wpa-m-topic-meeting-duration">';
            [15, 30, 45, 60, 90, 120, 180, 240].forEach(function (minutes) {
                html += '<option value="' + minutes + '"' + (parseInt(s.meeting_duration || 60, 10) === minutes ? ' selected' : '') + '>' + minutes + ' minutes</option>';
            });
            html += '</select></div>';
            html += '<div class="wpa-field"><label for="wpa-m-topic-meeting-timezone">Timezone</label><input id="wpa-m-topic-meeting-timezone" type="text" value="' + esc(s.meeting_timezone || wpaBuilder.timezone || 'UTC') + '" placeholder="America/New_York"></div>';
            html += '</div>';
            if (s.meeting_url) {
                html += '<p class="description">Current learner join link: <a href="' + esc(s.meeting_url) + '" target="_blank" rel="noopener noreferrer">Open meeting</a></p>';
            } else if (s.meeting_status === 'pending') {
                html += '<p class="description">The calendar event is saved; Google is still preparing its Meet link.</p>';
            }
            html += '</div>';
            html += '<div class="wpa-field"><label for="wpa-m-topic-sort">Order</label><input id="wpa-m-topic-sort" type="number" min="1" value="' + esc(s.sort_order || 1) + '"></div>';
            html += '</div>';
            html += '<div class="wpa-modal-foot"><button type="button" class="wpa-btn wpa-btn-secondary" data-close-modal>Cancel</button><button type="button" class="wpa-btn wpa-btn-primary" id="wpa-m-save-topic">Save Topic</button></div>';
        } else if (state.modal.type === 'lesson') {
            var l = state.modal.lesson;
            html += '<div class="wpa-modal-head"><h2 id="wpa-modal-title">' + (l.id > 0 ? 'Edit Lesson' : 'Add Lesson') + '</h2><button type="button" class="wpa-btn wpa-btn-secondary wpa-btn-sm" data-close-modal>Close</button></div>';
            html += '<div class="wpa-modal-body">';
            html += '<div class="wpa-field"><label for="wpa-m-lesson-title">Lesson Title</label><input id="wpa-m-lesson-title" type="text" value="' + esc(l.title) + '" placeholder="Lesson title"></div>';
            html += videoSourceControls('wpa-m-lesson-video', l.video_provider || '', l.video_url || '', l.video_attachment_id || 0);
            html += '<div class="wpa-field"><label for="wpa-m-lesson-content">Lesson Content</label><textarea id="wpa-m-lesson-content" rows="7" placeholder="Write lesson notes or instructions...">' + esc(l.content) + '</textarea></div>';
            html += '<div class="wpa-modal-field-grid">';
            html += '<div class="wpa-field"><label for="wpa-m-lesson-pricing">Access Mode</label><select id="wpa-m-lesson-pricing"><option value="inherit"' + (l.pricing_mode === 'inherit' ? ' selected' : '') + '>Inherit Course</option><option value="free"' + (l.pricing_mode === 'free' ? ' selected' : '') + '>Free Preview</option><option value="paid"' + (l.pricing_mode === 'paid' ? ' selected' : '') + '>Individual Paid</option></select></div>';
            html += '<div class="wpa-field"><label for="wpa-m-lesson-price">Individual Price</label><input id="wpa-m-lesson-price" type="number" step="0.01" min="0" value="' + esc(l.price || 0) + '"></div>';
            html += '</div>';
            html += '<div class="wpa-modal-field-grid">';
            html += '<div class="wpa-field"><label for="wpa-m-lesson-status">Status</label><select id="wpa-m-lesson-status"><option value="publish"' + (l.status === 'publish' ? ' selected' : '') + '>Published</option><option value="draft"' + (l.status === 'draft' ? ' selected' : '') + '>Draft</option></select></div>';
            html += '<div class="wpa-field"><label for="wpa-m-lesson-sort">Sort Order</label><input id="wpa-m-lesson-sort" type="number" min="1" value="' + esc(l.sort_order || 1) + '"></div>';
            html += '</div>';
            if (wpaBuilder.drip_global) {
                html += '<div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; align-items:center;">';
                html += '<label><input id="wpa-m-lesson-drip" type="checkbox"' + (l.drip_enabled ? ' checked' : '') + '> Enable Drip Delay</label>';
                html += '<div class="wpa-field"><label for="wpa-m-lesson-drip-days">Delay Days</label><input id="wpa-m-lesson-drip-days" type="number" min="0" value="' + esc(l.drip_delay_days || 0) + '"></div>';
                html += '</div>';
            }
            html += '</div>';
            html += '<div class="wpa-modal-foot"><button type="button" class="wpa-btn wpa-btn-secondary" data-close-modal>Cancel</button><button type="button" class="wpa-btn wpa-btn-primary" id="wpa-m-save-lesson">Save Lesson</button></div>';
        } else if (state.modal.type === 'quiz') {
            var q = state.modal.quiz;
            html += '<div class="wpa-modal-head"><h2 id="wpa-modal-title">' + (q.id > 0 ? 'Edit Quiz' : 'Add Quiz') + '</h2><button type="button" class="wpa-btn wpa-btn-secondary wpa-btn-sm" data-close-modal>Close</button></div>';
            html += '<div class="wpa-modal-body">';
            html += '<div class="wpa-field"><label for="wpa-m-quiz-title">Quiz Title</label><input id="wpa-m-quiz-title" type="text" value="' + esc(q.title) + '" placeholder="e.g. Module 1 Assessment"></div>';
            html += '<div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:12px;">';
            html += '<div class="wpa-field"><label for="wpa-m-quiz-pass">Pass %</label><input id="wpa-m-quiz-pass" type="number" min="0" max="100" value="' + esc(q.pass_percentage) + '"></div>';
            html += '<div class="wpa-field"><label for="wpa-m-quiz-limit">Attempt Limit</label><input id="wpa-m-quiz-limit" type="number" min="1" value="' + esc(q.attempt_limit == null ? '' : q.attempt_limit) + '" placeholder="Unlimited"></div>';
            html += '<div class="wpa-field"><label for="wpa-m-quiz-sort">Sort Order</label><input id="wpa-m-quiz-sort" type="number" min="1" value="' + esc(q.sort_order || 1) + '"></div>';
            html += '</div>';
            html += '<div style="display:flex; justify-content:space-between; align-items:center;"><strong>Questions (' + q.questions.length + ')</strong><button type="button" class="wpa-btn wpa-btn-secondary wpa-btn-sm" id="wpa-m-add-q">+ Add Question</button></div>';
            html += '<div id="wpa-m-q-list">';
            q.questions.forEach(function (item, qi) {
                html += '<div class="wpa-q-card" data-qi="' + qi + '">';
                html += '<div style="display:flex; justify-content:space-between; align-items:center;"><strong>Question ' + (qi + 1) + '</strong><button type="button" class="button-link" data-rm-q="' + qi + '" style="color:#b32d2e;">Remove</button></div>';
                html += '<div class="wpa-field"><input type="text" data-q-field="question_text" data-qi="' + qi + '" value="' + esc(item.question_text) + '" placeholder="Question text"></div>';
                html += '<div style="display:grid; grid-template-columns:2fr 1fr; gap:10px;">';
                html += '<select data-q-field="question_type" data-qi="' + qi + '"><option value="single_choice"' + (item.question_type === 'single_choice' ? ' selected' : '') + '>Single Choice</option><option value="multiple_choice"' + (item.question_type === 'multiple_choice' ? ' selected' : '') + '>Multiple Choice</option><option value="true_false"' + (item.question_type === 'true_false' ? ' selected' : '') + '>True / False</option></select>';
                html += '<input type="number" min="0" data-q-field="points" data-qi="' + qi + '" value="' + esc(item.points) + '" placeholder="Points">';
                html += '</div>';
                (item.options || []).forEach(function (opt, oi) {
                    var inputType = item.question_type === 'multiple_choice' ? 'checkbox' : 'radio';
                    html += '<div class="wpa-opt-row">';
                    html += '<input type="' + inputType + '" name="q_corr_' + qi + '" data-opt-corr="' + qi + ':' + oi + '"' + (opt.is_correct ? ' checked' : '') + ' title="Correct answer">';
                    html += '<input type="text" data-opt-text="' + qi + ':' + oi + '" value="' + esc(opt.option_text) + '" placeholder="Option text" style="flex:1;">';
                    html += '<button type="button" class="button-link" data-rm-opt="' + qi + ':' + oi + '" style="color:#b32d2e;">Remove</button>';
                    html += '</div>';
                });
                html += '<div><button type="button" class="wpa-btn wpa-btn-secondary wpa-btn-sm" data-add-opt="' + qi + '">+ Option</button></div>';
                html += '</div>';
            });
            html += '</div>';
            html += '</div>';
            html += '<div class="wpa-modal-foot"><button type="button" class="wpa-btn wpa-btn-secondary" data-close-modal>Cancel</button><button type="button" class="wpa-btn wpa-btn-primary" id="wpa-m-save-quiz">Save Quiz</button></div>';
        }

        html += '</div>';
        backdrop.innerHTML = html;
        document.body.appendChild(backdrop);
        var firstControl = backdrop.querySelector('.wpa-modal-panel input:not([type="hidden"]), .wpa-modal-panel select, .wpa-modal-panel textarea, .wpa-modal-panel button');
        if (firstControl) firstControl.focus();

        backdrop.querySelectorAll('[data-close-modal]').forEach(function (b) {
            b.addEventListener('click', closeModal);
        });

        if (state.modal.type === 'topic') {
            var topicImagePick = document.getElementById('wpa-m-topic-pick-image');
            if (topicImagePick) {
                topicImagePick.addEventListener('click', function () {
                    if (typeof wp === 'undefined' || !wp.media) {
                        toast('The WordPress Media Library is unavailable.', true);
                        return;
                    }
                    var frame = wp.media({ title: 'Select Topic Image', button: { text: 'Use Image' }, library: { type: 'image' }, multiple: false });
                    frame.on('select', function () {
                        var image = frame.state().get('selection').first().toJSON();
                        state.modal.section.featured_image_id = image.id;
                        state.modal.section.featured_image_url = (image.sizes && image.sizes.medium ? image.sizes.medium.url : image.url);
                        renderModal();
                    });
                    frame.open();
                });
            }
            var topicImageClear = document.getElementById('wpa-m-topic-clear-image');
            if (topicImageClear) {
                topicImageClear.addEventListener('click', function () {
                    state.modal.section.featured_image_id = 0;
                    state.modal.section.featured_image_url = '';
                    renderModal();
                });
            }
            bindVideoSourceControls(backdrop, 'wpa-m-topic-preview', state.modal.section, 'preview_video_provider', 'preview_video_url', 'preview_video_attachment_id', renderModal);
            var meetingProvider = document.getElementById('wpa-m-topic-meeting-provider');
            var meetingSchedule = document.getElementById('wpa-m-topic-meeting-schedule');
            if (meetingProvider && meetingSchedule) {
                meetingProvider.addEventListener('change', function () {
                    meetingSchedule.hidden = meetingProvider.value === '';
                    state.modal.section.meeting_provider = meetingProvider.value;
                });
            }
            document.getElementById('wpa-m-save-topic').addEventListener('click', function () {
                var title = document.getElementById('wpa-m-topic-title').value.trim();
                var desc = document.getElementById('wpa-m-topic-desc').value;
                var sort = document.getElementById('wpa-m-topic-sort').value;
                if (!title) { toast('Enter a topic title.', true); return; }
                ensureSavedCourse().then(function () {
                    return ajax('wpa_builder_save_section', {
                        course_id: state.courseId,
                        section_id: state.modal.section.id,
                        title: title,
                        description: desc,
                        sort_order: sort,
                        featured_image_id: document.getElementById('wpa-m-topic-image-id').value,
                        preview_video_provider: document.getElementById('wpa-m-topic-preview-video-provider').value,
                        preview_video_url: document.getElementById('wpa-m-topic-preview-video-url').value,
                        preview_video_attachment_id: document.getElementById('wpa-m-topic-preview-video-attachment-id').value,
                        meeting_provider: meetingProvider ? meetingProvider.value : '',
                        meeting_start_at: document.getElementById('wpa-m-topic-meeting-start') ? document.getElementById('wpa-m-topic-meeting-start').value : '',
                        meeting_duration: document.getElementById('wpa-m-topic-meeting-duration') ? document.getElementById('wpa-m-topic-meeting-duration').value : 60,
                        meeting_timezone: document.getElementById('wpa-m-topic-meeting-timezone') ? document.getElementById('wpa-m-topic-meeting-timezone').value : ''
                    });
                }).then(function (data) {
                    state.data = data;
                    closeModal();
                    render();
                    toast('Topic saved.', false);
                }).catch(function (err) { toast(err.message, true); });
            });
        } else if (state.modal.type === 'lesson') {
            bindVideoSourceControls(backdrop, 'wpa-m-lesson-video', state.modal.lesson, 'video_provider', 'video_url', 'video_attachment_id', renderModal);
            document.getElementById('wpa-m-save-lesson').addEventListener('click', function () {
                var title = document.getElementById('wpa-m-lesson-title').value.trim();
                if (!title) { toast('Enter a lesson title.', true); return; }
                ajax('wpa_builder_save_lesson', {
                    course_id: state.courseId,
                    section_id: state.modal.sectionId,
                    lesson_id: state.modal.lesson.id,
                    title: title,
                    content: document.getElementById('wpa-m-lesson-content').value,
                    video_provider: document.getElementById('wpa-m-lesson-video-video-provider').value,
                    video_url: document.getElementById('wpa-m-lesson-video-video-url').value,
                    video_attachment_id: document.getElementById('wpa-m-lesson-video-video-attachment-id').value,
                    pricing_mode: document.getElementById('wpa-m-lesson-pricing').value,
                    price: document.getElementById('wpa-m-lesson-price').value,
                    status: document.getElementById('wpa-m-lesson-status').value,
                    sort_order: document.getElementById('wpa-m-lesson-sort').value,
                    drip_enabled: document.getElementById('wpa-m-lesson-drip') && document.getElementById('wpa-m-lesson-drip').checked ? 1 : 0,
                    drip_delay_days: document.getElementById('wpa-m-lesson-drip-days') ? document.getElementById('wpa-m-lesson-drip-days').value : 0
                }).then(function (data) {
                    state.data = data;
                    closeModal();
                    render();
                    toast('Lesson saved.', false);
                }).catch(function (err) { toast(err.message, true); });
            });
        } else if (state.modal.type === 'quiz') {
            var qState = state.modal.quiz;
            function syncQuizInputs() {
                qState.title = document.getElementById('wpa-m-quiz-title').value;
                qState.pass_percentage = document.getElementById('wpa-m-quiz-pass').value;
                qState.attempt_limit = document.getElementById('wpa-m-quiz-limit').value;
                qState.sort_order = document.getElementById('wpa-m-quiz-sort').value;
                backdrop.querySelectorAll('[data-q-field]').forEach(function (el) {
                    var qi = parseInt(el.getAttribute('data-qi'), 10);
                    qState.questions[qi][el.getAttribute('data-q-field')] = el.value;
                });
                backdrop.querySelectorAll('[data-opt-text]').forEach(function (el) {
                    var parts = el.getAttribute('data-opt-text').split(':');
                    qState.questions[parseInt(parts[0], 10)].options[parseInt(parts[1], 10)].option_text = el.value;
                });
                backdrop.querySelectorAll('[data-opt-corr]').forEach(function (el) {
                    var parts = el.getAttribute('data-opt-corr').split(':');
                    qState.questions[parseInt(parts[0], 10)].options[parseInt(parts[1], 10)].is_correct = el.checked;
                });
            }

            document.getElementById('wpa-m-add-q').addEventListener('click', function () {
                syncQuizInputs();
                qState.questions.push({ id: 0, question_type: 'single_choice', question_text: '', points: 1, options: [{ id: 0, option_text: '', is_correct: true }, { id: 0, option_text: '', is_correct: false }] });
                renderModal();
            });
            backdrop.querySelectorAll('[data-rm-q]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    syncQuizInputs();
                    qState.questions.splice(parseInt(btn.getAttribute('data-rm-q'), 10), 1);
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
            backdrop.querySelectorAll('select[data-q-field="question_type"]').forEach(function (sel) {
                sel.addEventListener('change', function () {
                    syncQuizInputs();
                    renderModal();
                });
            });
            document.getElementById('wpa-m-save-quiz').addEventListener('click', function () {
                syncQuizInputs();
                if (!qState.title.trim()) { toast('Enter a quiz title.', true); return; }
                ajax('wpa_builder_save_quiz', {
                    course_id: state.courseId,
                    section_id: state.modal.sectionId,
                    quiz_id: qState.id,
                    title: qState.title.trim(),
                    pass_percentage: qState.pass_percentage,
                    attempt_limit: qState.attempt_limit,
                    sort_order: qState.sort_order,
                    questions: JSON.stringify(qState.questions)
                }).then(function (data) {
                    state.data = data;
                    closeModal();
                    render();
                    toast('Quiz saved.', false);
                }).catch(function (err) { toast(err.message, true); });
            });
        }
    }

    function render() {
        var d = state.data;
        var c = d.course;
        var totalLessons = 0;
        var totalQuizzes = 0;
        d.sections.forEach(function (s) {
            totalLessons += (s.lessons || []).length;
            totalQuizzes += (s.quizzes || []).length;
        });

        var html = '<div class="wpa-builder-topbar">';
        html += '<div class="wpa-builder-topbar-left">';
        html += '<a href="' + esc(wpaBuilder.courses_url) + '" class="wpa-btn wpa-btn-secondary wpa-btn-sm">&larr; Courses</a>';
        html += '<input type="text" id="wpa-b-title" class="wpa-builder-title-input" value="' + esc(c.title) + '" placeholder="Untitled Course" aria-label="Course title">';
        html += '<span class="wpa-status-label ' + (c.status === 'publish' ? 'wpa-status-ok' : 'wpa-status-muted') + '">' + esc(c.status === 'publish' ? 'Published' : 'Draft') + '</span>';
        html += '</div>';
        html += '<div class="wpa-builder-actions">';
        if (c.permalink && c.id > 0) {
            html += '<a href="' + esc(c.permalink) + '" target="_blank" rel="noopener noreferrer" class="wpa-btn wpa-btn-secondary wpa-btn-sm">Preview</a>';
        }
        html += '<button type="button" class="wpa-btn wpa-btn-secondary wpa-btn-sm" id="wpa-b-save-draft">Save Draft</button>';
        html += '<button type="button" class="wpa-btn wpa-btn-primary wpa-btn-sm" id="wpa-b-publish">' + (c.status === 'publish' ? 'Update Course' : 'Publish Course') + '</button>';
        html += '</div></div>';
        html += '<hr class="wp-header-end">';

        html += '<div class="wpa-builder-grid">';
        html += '<div class="wpa-builder-main">';
        html += '<div class="wpa-builder-tabs" role="tablist">';
        [['curriculum', 'Curriculum'], ['settings', 'Settings'], ['pricing', 'Pricing & Access'], ['students', 'Students (' + d.students.length + ')']].forEach(function (t) {
            var active = state.activeTab === t[0];
            html += '<button type="button" role="tab" class="wpa-builder-tab' + (active ? ' is-active' : '') + '" aria-selected="' + active + '" data-tab="' + t[0] + '">' + esc(t[1]) + '</button>';
        });
        html += '</div>';

        if (state.activeTab === 'curriculum') {
            if (!d.sections.length) {
                html += '<div class="wpa-panel"><div class="wpa-empty-state"><p>No topics yet. Add your first topic to organize lessons and quizzes.</p><button type="button" class="wpa-btn wpa-btn-primary" id="wpa-b-add-topic" style="margin-top:10px;">+ Add New Topic</button></div></div>';
            } else {
                d.sections.forEach(function (sec, idx) {
                    html += '<div class="wpa-topic-card">';
                    html += '<div class="wpa-topic-head">';
                    html += '<div class="wpa-topic-title-wrap"><strong>' + esc((idx + 1) + '. ' + sec.title) + '</strong><span class="wpa-status-label wpa-status-muted">' + ((sec.lessons || []).length + (sec.quizzes || []).length) + ' items</span></div>';
                    html += '<div class="wpa-action-row">';
                    if (idx > 0) html += '<button type="button" class="wpa-btn wpa-btn-secondary wpa-btn-sm" data-move-sec="' + idx + ':-1" title="Move up">&uarr;</button>';
                    if (idx < d.sections.length - 1) html += '<button type="button" class="wpa-btn wpa-btn-secondary wpa-btn-sm" data-move-sec="' + idx + ':1" title="Move down">&darr;</button>';
                    html += '<button type="button" class="wpa-btn wpa-btn-secondary wpa-btn-sm" data-edit-sec="' + sec.id + '">Edit</button>';
                    html += '<button type="button" class="wpa-btn wpa-btn-secondary wpa-btn-sm" data-del-sec="' + sec.id + '" style="color:#b32d2e;">Delete</button>';
                    html += '</div></div>';
                    html += '<div class="wpa-topic-body">';
                    (sec.lessons || []).forEach(function (lesson) {
                        html += '<div class="wpa-curriculum-item">';
                        html += '<div class="wpa-curriculum-item-left"><span class="wpa-type-tag">Lesson</span><strong>' + esc(lesson.title) + '</strong>';
                        if (lesson.pricing_mode === 'free') html += '<span class="wpa-status-label wpa-status-ok">Free Preview</span>';
                        if (lesson.status === 'draft') html += '<span class="wpa-status-label wpa-status-muted">Draft</span>';
                        html += '</div>';
                        html += '<div class="wpa-action-row"><button type="button" class="wpa-btn wpa-btn-secondary wpa-btn-sm" data-edit-lesson="' + sec.id + ':' + lesson.id + '">Edit</button><button type="button" class="wpa-btn wpa-btn-secondary wpa-btn-sm" data-del-lesson="' + lesson.id + '" style="color:#b32d2e;">Delete</button></div>';
                        html += '</div>';
                    });
                    (sec.quizzes || []).forEach(function (quiz) {
                        html += '<div class="wpa-curriculum-item">';
                        html += '<div class="wpa-curriculum-item-left"><span class="wpa-type-tag is-quiz">Quiz</span><strong>' + esc(quiz.title) + '</strong><span class="wpa-status-label wpa-status-muted">' + quiz.questions.length + ' questions</span></div>';
                        html += '<div class="wpa-action-row"><button type="button" class="wpa-btn wpa-btn-secondary wpa-btn-sm" data-edit-quiz="' + sec.id + ':' + quiz.id + '">Edit</button><button type="button" class="wpa-btn wpa-btn-secondary wpa-btn-sm" data-del-quiz="' + quiz.id + '" style="color:#b32d2e;">Delete</button></div>';
                        html += '</div>';
                    });
                    html += '<div class="wpa-topic-footer">';
                    html += '<button type="button" class="wpa-btn wpa-btn-secondary wpa-btn-sm" data-add-lesson="' + sec.id + '">+ Lesson</button>';
                    html += '<button type="button" class="wpa-btn wpa-btn-secondary wpa-btn-sm" data-add-quiz="' + sec.id + '">+ Quiz</button>';
                    html += '</div></div></div>';
                });
                html += '<button type="button" class="wpa-btn wpa-btn-primary" id="wpa-b-add-topic">+ Add New Topic</button>';
            }
        } else if (state.activeTab === 'settings') {
            html += '<div class="wpa-panel"><div class="wpa-panel-content wpa-form-stack">';
            html += '<div class="wpa-field"><label for="wpa-b-desc">Course Description</label><textarea id="wpa-b-desc" rows="6">' + esc(c.description) + '</textarea></div>';
            html += '<div class="wpa-field"><label for="wpa-b-excerpt">Short Summary</label><textarea id="wpa-b-excerpt" rows="2">' + esc(c.excerpt) + '</textarea></div>';
            html += '<div class="wpa-field"><label>Featured Image</label>';
            if (c.thumbnail_url) html += '<img src="' + esc(c.thumbnail_url) + '" alt="" class="wpa-thumb-preview">';
            html += '<div class="wpa-action-row"><button type="button" class="wpa-btn wpa-btn-secondary" id="wpa-b-pick-thumb">' + (c.thumbnail_url ? 'Change Image' : 'Select Image') + '</button>';
            if (c.thumbnail_id) html += '<button type="button" class="wpa-btn wpa-btn-secondary" id="wpa-b-clear-thumb">Remove</button>';
            html += '</div></div>';
            html += videoSourceControls('wpa-b-preview', c.preview_video_provider || '', c.preview_video_url || '', c.preview_video_attachment_id || 0);
            html += '<div class="wpa-field"><label><input type="checkbox" id="wpa-b-cert-en"' + (c.cert_enabled ? ' checked' : '') + '> Enable Certificate Issuance</label></div>';
            html += '<div class="wpa-field"><label for="wpa-b-cert-tpl">Certificate Template</label><select id="wpa-b-cert-tpl"><option value="0">Select template</option>';
            d.templates.forEach(function (tpl) {
                html += '<option value="' + tpl.id + '"' + (c.cert_template_id === tpl.id ? ' selected' : '') + '>' + esc(tpl.name) + '</option>';
            });
            html += '</select>';
            if (c.cert_enabled && !c.cert_template_id) html += '<p class="description" style="color:#b32d2e;">Assign a template so PDFs can be generated on completion.</p>';
            if (!d.templates.length) html += '<p class="description"><a href="' + esc(wpaBuilder.certs_url) + '">Upload a certificate template</a></p>';
            html += '</div>';
            if (wpaBuilder.prereq_global) {
                html += '<div class="wpa-field"><label><input type="checkbox" id="wpa-b-prereq-en"' + (c.prereq_enabled ? ' checked' : '') + '> Require Prerequisite Course</label></div>';
                html += '<div class="wpa-field"><label for="wpa-b-prereq-id">Prerequisite Course</label><select id="wpa-b-prereq-id"><option value="0">None</option>';
                d.other_courses.forEach(function (oc) {
                    html += '<option value="' + oc.id + '"' + (c.prereq_course_id === oc.id ? ' selected' : '') + '>' + esc(oc.title) + '</option>';
                });
                html += '</select></div>';
            }
            html += '<div><button type="button" class="wpa-btn wpa-btn-primary" id="wpa-b-save-settings">Save Settings</button></div>';
            html += '</div></div>';
        } else if (state.activeTab === 'pricing') {
            html += '<div class="wpa-panel"><div class="wpa-panel-content wpa-form-stack">';
            html += '<div class="wpa-pricing-cards">';
            html += '<label class="wpa-pricing-choice' + (c.pricing_mode === 'free' ? ' is-selected' : '') + '"><input type="radio" name="wpa_b_pmode" value="free"' + (c.pricing_mode === 'free' ? ' checked' : '') + '><div><strong>Free Course</strong><div class="description">Students enroll immediately with no payment.</div></div></label>';
            html += '<label class="wpa-pricing-choice' + (c.pricing_mode === 'paid' ? ' is-selected' : '') + '"><input type="radio" name="wpa_b_pmode" value="paid"' + (c.pricing_mode === 'paid' ? ' checked' : '') + '><div><strong>Paid Course</strong><div class="description">Uses checkout flow (Stripe, Airwallex, or WooCommerce).</div></div></label>';
            html += '</div>';
            if (c.pricing_mode === 'paid') {
                html += '<div class="wpa-field"><label for="wpa-b-price">Course Price (' + esc(d.currency) + ')</label><input id="wpa-b-price" type="number" step="0.01" min="0" value="' + esc(c.price || 0) + '"></div>';
            }
            if (c.id > 0) {
                html += '<div class="wpa-field"><label>Direct Checkout URL</label><input type="text" readonly value="' + esc(c.checkout_url) + '"></div>';
            }
            if (c.wc_products && c.wc_products.length) {
                html += '<div class="wpa-field"><label>Linked WooCommerce Products</label><ul>';
                c.wc_products.forEach(function (wp) {
                    html += '<li><a href="' + esc(wp.edit_url) + '">' + esc(wp.title) + '</a></li>';
                });
                html += '</ul></div>';
            }
            html += '<div><button type="button" class="wpa-btn wpa-btn-primary" id="wpa-b-save-pricing">Save Pricing</button></div>';
            html += '</div></div>';
        } else if (state.activeTab === 'students') {
            html += '<div class="wpa-panel wpa-table-scroll">';
            if (!d.students.length) {
                html += '<div class="wpa-empty-state"><p>No students enrolled in this course yet.</p></div>';
            } else {
                html += '<table class="wpa-modern-table"><thead><tr><th>Student</th><th>Email</th><th>Status</th><th>Enrolled</th></tr></thead><tbody>';
                d.students.forEach(function (st) {
                    var sUrl = wpaBuilder.student_url + '&user_id=' + st.user_id;
                    html += '<tr><td><a href="' + esc(sUrl) + '"><strong>' + esc(st.name) + '</strong></a></td><td>' + esc(st.email) + '</td><td><span class="wpa-status-label ' + (st.status === 'active' ? 'wpa-status-ok' : 'wpa-status-muted') + '">' + esc(st.status) + '</span></td><td>' + esc(st.enrolled_at) + '</td></tr>';
                });
                html += '</tbody></table>';
            }
            html += '</div>';
        }
        html += '</div>';

        // Right summary sidebar
        html += '<aside>';
        html += '<div class="wpa-builder-side-card"><h3 style="margin:0 0 10px 0; font-size:15px;">Course Summary</h3>';
        html += '<ul class="wpa-checklist">';
        html += '<li class="' + (c.title ? 'is-done' : '') + '">' + (c.title ? 'Ready:' : 'Missing:') + ' Course title</li>';
        html += '<li class="' + (c.thumbnail_id ? 'is-done' : '') + '">' + (c.thumbnail_id ? 'Ready:' : 'Optional:') + ' Featured image</li>';
        html += '<li class="' + (d.sections.length ? 'is-done' : '') + '">' + d.sections.length + ' topics</li>';
        html += '<li class="' + (totalLessons ? 'is-done' : '') + '">' + totalLessons + ' lessons</li>';
        html += '<li class="' + (totalQuizzes ? 'is-done' : '') + '">' + totalQuizzes + ' quizzes</li>';
        html += '<li class="' + ((!c.cert_enabled || c.cert_template_id) ? 'is-done' : '') + '">' + (c.cert_enabled ? (c.cert_template_id ? 'Ready: Cert template' : 'Missing: Cert template') : 'Certificate disabled') + '</li>';
        html += '</ul></div>';
        if (c.id > 0) {
            html += '<div class="wpa-builder-side-card"><button type="button" class="wpa-btn wpa-btn-secondary wpa-btn-block" id="wpa-b-delete-course" style="color:#b32d2e;">Move Course to Trash</button></div>';
        }
        html += '</aside>';
        html += '</div>';

        root.innerHTML = html;

        // Bind topbar & tabs
        document.getElementById('wpa-b-save-draft').addEventListener('click', function () { saveCourse('draft'); });
        document.getElementById('wpa-b-publish').addEventListener('click', function () { saveCourse('publish'); });
        root.querySelectorAll('[data-tab]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                state.data.course.title = document.getElementById('wpa-b-title').value;
                state.activeTab = btn.getAttribute('data-tab');
                render();
            });
        });

        var addTopicBtn = document.getElementById('wpa-b-add-topic');
        if (addTopicBtn) addTopicBtn.addEventListener('click', function () { openTopicModal(null); });

        root.querySelectorAll('[data-edit-sec]').forEach(function (b) {
            b.addEventListener('click', function () {
                var id = parseInt(b.getAttribute('data-edit-sec'), 10);
                var sec = d.sections.find(function (s) { return s.id === id; });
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
        root.querySelectorAll('[data-move-sec]').forEach(function (b) {
            b.addEventListener('click', function () {
                var parts = b.getAttribute('data-move-sec').split(':');
                var i = parseInt(parts[0], 10);
                var dir = parseInt(parts[1], 10);
                var ids = d.sections.map(function (s) { return s.id; });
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
                var sec = d.sections.find(function (s) { return s.id === parseInt(p[0], 10); });
                var l = sec && sec.lessons.find(function (item) { return item.id === parseInt(p[1], 10); });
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
                var sec = d.sections.find(function (s) { return s.id === parseInt(p[0], 10); });
                var q = sec && sec.quizzes.find(function (item) { return item.id === parseInt(p[1], 10); });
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

        var saveSettingsBtn = document.getElementById('wpa-b-save-settings');
        if (saveSettingsBtn) {
            saveSettingsBtn.addEventListener('click', function () {
                c.description = document.getElementById('wpa-b-desc').value;
                c.excerpt = document.getElementById('wpa-b-excerpt').value;
                c.cert_enabled = document.getElementById('wpa-b-cert-en').checked;
                c.cert_template_id = parseInt(document.getElementById('wpa-b-cert-tpl').value || '0', 10);
                if (document.getElementById('wpa-b-prereq-en')) {
                    c.prereq_enabled = document.getElementById('wpa-b-prereq-en').checked;
                    c.prereq_course_id = parseInt(document.getElementById('wpa-b-prereq-id').value || '0', 10);
                }
                saveCourse(c.status);
            });
        }

        var pickThumbBtn = document.getElementById('wpa-b-pick-thumb');
        if (pickThumbBtn && typeof wp !== 'undefined' && wp.media) {
            pickThumbBtn.addEventListener('click', function () {
                var frame = wp.media({ title: 'Select Course Thumbnail', button: { text: 'Use Image' }, multiple: false });
                frame.on('select', function () {
                    var att = frame.state().get('selection').first().toJSON();
                    c.thumbnail_id = att.id;
                    c.thumbnail_url = (att.sizes && att.sizes.medium ? att.sizes.medium.url : att.url);
                    render();
                });
                frame.open();
            });
        }
        var clearThumbBtn = document.getElementById('wpa-b-clear-thumb');
        if (clearThumbBtn) {
            clearThumbBtn.addEventListener('click', function () {
                c.thumbnail_id = 0;
                c.thumbnail_url = '';
                render();
            });
        }
        bindVideoSourceControls(root, 'wpa-b-preview', c, 'preview_video_provider', 'preview_video_url', 'preview_video_attachment_id', render);

        root.querySelectorAll('input[name="wpa_b_pmode"]').forEach(function (r) {
            r.addEventListener('change', function () {
                c.pricing_mode = r.value;
                render();
            });
        });
        var savePricingBtn = document.getElementById('wpa-b-save-pricing');
        if (savePricingBtn) {
            savePricingBtn.addEventListener('click', function () {
                if (document.getElementById('wpa-b-price')) {
                    c.price = parseFloat(document.getElementById('wpa-b-price').value || '0');
                }
                saveCourse(c.status);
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
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && state.modal) {
            closeModal();
            return;
        }
        if (e.key === 'Tab' && state.modal) {
            var dialog = document.querySelector('#wpa-builder-modal .wpa-modal-panel');
            if (!dialog) return;
            var focusable = dialog.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled])');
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
