(function($) {
    function showNotice(message, isError) {
        var $notice = $('#wpa-cert-notice');
        $notice
            .removeClass('wpa-notice-error wpa-notice-success')
            .addClass(isError ? 'wpa-notice-error' : 'wpa-notice-success')
            .text(message)
            .prop('hidden', false);
    }

    $(document).ready(function() {
        $('#wpa-upload-template-form').on('submit', function(e) {
            e.preventDefault();

            var fileInput = $('#wpa-template-file')[0];
            var name = $.trim($('#wpa-template-name').val());

            if (!name) {
                showNotice('Enter a template name.', true);
                return;
            }

            if (!fileInput || fileInput.files.length === 0) {
                showNotice('Select a PDF file.', true);
                return;
            }

            var formData = new FormData();
            formData.append('action', 'wpa_upload_certificate_template');
            formData.append('nonce', wpaCertAdmin.nonce);
            formData.append('name', name);
            formData.append('file', fileInput.files[0]);

            var $btn = $(this).find('button[type="submit"]');
            $btn.prop('disabled', true).text('Uploading...');

            $.ajax({
                url: wpaCertAdmin.ajax_url,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    if (response.success) {
                        showNotice(response.data.message, false);
                        location.reload();
                    } else {
                        showNotice(response.data && response.data.message ? response.data.message : 'Upload failed.', true);
                        $btn.prop('disabled', false).text('Upload Template');
                    }
                },
                error: function() {
                    showNotice('Request failed while uploading template.', true);
                    $btn.prop('disabled', false).text('Upload Template');
                }
            });
        });

        $('.wpa-edit-template').on('click', function() {
            var id = $(this).data('id');
            var name = $(this).data('name');
            var fields = $(this).data('fields');
            var prettyJson = typeof fields === 'string' ? fields : JSON.stringify(fields, null, 4);

            try {
                if (typeof fields === 'string') {
                    prettyJson = JSON.stringify(JSON.parse(fields), null, 4);
                }
            } catch (err) {
                // Keep raw JSON string so the admin can fix syntax errors.
            }

            $('#wpa-mapper-template-id').val(id);
            $('#wpa-mapper-template-label').text('(' + name + ')');
            $('#wpa-mapper-fields').val(prettyJson);
            $('#wpa-mapper-container').prop('hidden', false);
            $('#wpa-mapper-fields').trigger('focus');
        });

        $('#wpa-cancel-mapper').on('click', function() {
            $('#wpa-mapper-container').prop('hidden', true);
        });

        $('#wpa-save-fields').on('click', function() {
            var id = $('#wpa-mapper-template-id').val();
            var fields = $('#wpa-mapper-fields').val();

            try {
                JSON.parse(fields);
            } catch (err) {
                showNotice('Invalid JSON format. Fix syntax before saving.', true);
                return;
            }

            var $btn = $(this);
            $btn.prop('disabled', true).text('Saving...');

            $.ajax({
                url: wpaCertAdmin.ajax_url,
                type: 'POST',
                data: {
                    action: 'wpa_save_certificate_fields',
                    nonce: wpaCertAdmin.nonce,
                    id: id,
                    fields: fields
                },
                success: function(response) {
                    if (response.success) {
                        showNotice(response.data.message, false);
                        location.reload();
                    } else {
                        showNotice(response.data && response.data.message ? response.data.message : 'Failed to save fields.', true);
                    }
                    $btn.prop('disabled', false).text('Save Fields');
                },
                error: function() {
                    showNotice('Request failed while saving fields.', true);
                    $btn.prop('disabled', false).text('Save Fields');
                }
            });
        });

        $('.wpa-rename-template').on('click', function() {
            var $btn = $(this);
            var id = $btn.data('id');
            var currentName = String($btn.data('name') || '');
            var nextName = window.prompt('Enter new template name:', currentName);

            if (nextName === null) {
                return;
            }
            nextName = $.trim(nextName);
            if (!nextName) {
                showNotice('Template name cannot be empty.', true);
                return;
            }

            $btn.prop('disabled', true).text('Saving...');

            $.ajax({
                url: wpaCertAdmin.ajax_url,
                type: 'POST',
                data: {
                    action: 'wpa_rename_certificate_template',
                    nonce: wpaCertAdmin.nonce,
                    id: id,
                    name: nextName
                },
                success: function(response) {
                    if (response.success) {
                        showNotice(response.data.message, false);
                        $btn.closest('tr').find('.wpa-template-name-text').text(nextName);
                        $btn.data('name', nextName);
                        $btn.closest('tr').find('.wpa-edit-template, .wpa-delete-template').data('name', nextName);
                    } else {
                        showNotice(response.data && response.data.message ? response.data.message : 'Rename failed.', true);
                    }
                    $btn.prop('disabled', false).text('Rename');
                },
                error: function() {
                    showNotice('Request failed while renaming template.', true);
                    $btn.prop('disabled', false).text('Rename');
                }
            });
        });

        $('.wpa-delete-template').on('click', function() {
            var $btn = $(this);
            var id = $btn.data('id');
            var name = String($btn.data('name') || '');

            if (!window.confirm('Delete template "' + name + '"? Courses assigned to this template will stop issuing PDFs until reassigned.')) {
                return;
            }

            $btn.prop('disabled', true).text('Deleting...');

            $.ajax({
                url: wpaCertAdmin.ajax_url,
                type: 'POST',
                data: {
                    action: 'wpa_delete_certificate_template',
                    nonce: wpaCertAdmin.nonce,
                    id: id
                },
                success: function(response) {
                    if (response.success) {
                        showNotice(response.data.message, false);
                        location.reload();
                    } else {
                        showNotice(response.data && response.data.message ? response.data.message : 'Delete failed.', true);
                        $btn.prop('disabled', false).text('Delete');
                    }
                },
                error: function() {
                    showNotice('Request failed while deleting template.', true);
                    $btn.prop('disabled', false).text('Delete');
                }
            });
        });
    });
})(jQuery);
