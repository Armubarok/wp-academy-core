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

                    // Update Course Completion UI if applicable
                    if (data.data.course_completed) {
                        const courseCompletionBadge = document.getElementById('wpa-course-completion-badge');
                        if (courseCompletionBadge) {
                            courseCompletionBadge.textContent = 'Course Completed';
                            courseCompletionBadge.classList.add('wpa-badge--completed');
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
