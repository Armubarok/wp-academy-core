document.addEventListener('DOMContentLoaded', function () {
    const progressButtons = document.querySelectorAll('.wpa-progress-btn');

    progressButtons.forEach(function (button) {
        button.addEventListener('click', function (e) {
            e.preventDefault();

            // Prevent duplicate requests
            if (button.disabled) {
                return;
            }

            const lessonId = button.getAttribute('data-lesson-id');
            const nonce = wpAcademyPathway.nonce;
            const ajaxUrl = wpAcademyPathway.ajax_url;

            if (!lessonId || !nonce || !ajaxUrl) {
                console.error('WPAcademy: Missing required data for progress mutation.');
                return;
            }

            // Disable button during request
            button.disabled = true;
            const originalText = button.textContent;
            button.textContent = 'Updating...';

            const formData = new URLSearchParams();
            formData.append('action', 'wp_academy_update_progress');
            formData.append('nonce', nonce);
            formData.append('lesson_id', lessonId);
            formData.append('percent', '100'); // Currently only marking as 100% complete

            fetch(ajaxUrl, {
                method: 'POST',
                body: formData,
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update progress UI
                    button.textContent = 'Completed';
                    button.classList.add('wpa-progress-btn--completed');
                    
                    const progressStatusText = document.getElementById('wpa-lesson-progress-status-' + lessonId);
                    if (progressStatusText) {
                        progressStatusText.textContent = data.data.progress + '%';
                    }

                    const courseProgress = document.querySelector('[data-wpa-course-progress]');
                    if (courseProgress) {
                        const total = parseInt(courseProgress.getAttribute('data-total-lessons') || '0', 10);
                        let completed = parseInt(courseProgress.getAttribute('data-completed-count') || '0', 10);
                        const activeCompleted = courseProgress.getAttribute('data-lesson-completed') === '1';
                        if (total > 0) {
                            if (data.data.course_completed) {
                                completed = total;
                            } else if (!activeCompleted) {
                                completed = Math.min(total, completed + 1);
                            }
                            const percent = Math.round((completed / total) * 100);
                            courseProgress.setAttribute('data-completed-count', String(completed));
                            courseProgress.setAttribute('data-lesson-completed', '1');

                            const bar = courseProgress.querySelector('[data-wpa-course-progress-bar]');
                            if (bar) bar.setAttribute('aria-valuenow', String(percent));
                            const fill = courseProgress.querySelector('[data-wpa-progress-fill]');
                            if (fill) fill.style.width = percent + '%';
                            const pctText = courseProgress.querySelector('[data-wpa-progress-percent]');
                            if (pctText) pctText.textContent = percent + '%';
                            const countText = courseProgress.querySelector('[data-wpa-progress-count]');
                            if (countText) countText.textContent = completed + ' of ' + total + ' lessons completed';
                        }
                    }

                    const sidebarIcon = document.querySelector('[data-lesson-icon="' + lessonId + '"]');
                    if (sidebarIcon) {
                        sidebarIcon.innerHTML = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>';
                    }

                    // Update Course Completion UI if applicable
                    if (data.data.course_completed) {
                        const courseCompletionBadge = document.getElementById('wpa-course-completion-badge');
                        if (courseCompletionBadge) {
                            courseCompletionBadge.textContent = 'Completed';
                            courseCompletionBadge.classList.remove('wpa-badge-primary');
                            courseCompletionBadge.classList.add('wpa-badge-success', 'wpa-badge--completed');
                            courseCompletionBadge.style.display = 'inline-block';
                        }
                    }
                } else {
                    // Re-enable and show error
                    button.disabled = false;
                    button.textContent = originalText;
                    alert('Error: ' + (data.data.message || 'Unable to update progress.'));
                }
            })
            .catch(error => {
                button.disabled = false;
                button.textContent = originalText;
                console.error('WPAcademy Progress Error:', error);
                alert('Network error occurred while updating progress.');
            });
        });
    });
});
