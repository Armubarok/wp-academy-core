/**
 * Student Quiz JS
 */
document.addEventListener('DOMContentLoaded', function() {
    if (typeof wpAcademyQuiz === 'undefined') {
        return;
    }

    var startBtn = document.querySelector('.wpa-start-quiz-btn');
    if (startBtn) {
        startBtn.addEventListener('click', function(e) {
            e.preventDefault();
            var btn = this;
            if (btn.disabled) return;
            btn.disabled = true;
            btn.innerText = 'Starting...';

            var quizId = btn.getAttribute('data-quiz-id');
            var courseId = btn.getAttribute('data-course-id');

            var data = new URLSearchParams();
            data.append('action', 'wp_academy_start_quiz');
            data.append('nonce', wpAcademyQuiz.nonce);
            data.append('quiz_id', quizId);
            data.append('course_id', courseId);

            fetch(wpAcademyQuiz.ajax_url, {
                method: 'POST',
                body: data
            })
            .then(res => res.json())
            .then(res => {
                if (res.success) {
                    window.location.reload();
                } else {
                    alert('Failed to start quiz: ' + (res.data.message || 'Unknown error'));
                    btn.disabled = false;
                    btn.innerText = 'Start Quiz';
                }
            })
            .catch(err => {
                alert('An error occurred.');
                btn.disabled = false;
                btn.innerText = 'Start Quiz';
            });
        });
    }

    var quizForm = document.getElementById('wpa-quiz-form');
    if (quizForm) {
        quizForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            var submitBtn = quizForm.querySelector('.wpa-submit-quiz-btn');
            if (submitBtn) {
                if (submitBtn.disabled) return;
                submitBtn.disabled = true;
                submitBtn.innerText = 'Submitting...';
            }

            var formData = new FormData(quizForm);
            formData.append('action', 'wp_academy_submit_quiz');
            formData.append('nonce', wpAcademyQuiz.nonce);
            formData.append('quiz_id', quizForm.getAttribute('data-quiz-id'));
            formData.append('attempt_id', quizForm.getAttribute('data-attempt-id'));
            formData.append('course_id', quizForm.getAttribute('data-course-id'));

            // Use URLSearchParams to ensure PHP handles arrays (e.g. answers[id]=val) properly
            var params = new URLSearchParams(formData);

            fetch(wpAcademyQuiz.ajax_url, {
                method: 'POST',
                body: params
            })
            .then(res => res.json())
            .then(res => {
                if (res.success) {
                    window.location.reload();
                } else {
                    alert('Failed to submit quiz: ' + (res.data.message || 'Unknown error'));
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.innerText = 'Submit Quiz';
                    }
                }
            })
            .catch(err => {
                alert('An error occurred.');
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerText = 'Submit Quiz';
                }
            });
        });
    }
});
