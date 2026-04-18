jQuery(document).ready(function ($) {
    // 1. Sortable Options
    $('#atom-options-tbody').sortable({
        handle: '.atom-drag-handle',
        placeholder: 'ui-state-highlight',
        update: function () {
            syncPreviewOptions();
        }
    });

    // 2. Add Option
    function addOptionRow() {
        var template = $('#tmpl-atom-option-row').html();
        $('#atom-options-tbody').append(template);
        syncPreviewOptions();
        syncRedirectVisibility();
    }

    $('#atom-add-option-btn').on('click', function () {
        addOptionRow();
    });

    // Initial rows if empty
    if ($('#atom-options-tbody tr').length === 0) {
        addOptionRow();
        addOptionRow();
    } else {
        syncPreviewOptions();
    }

    // 3. Delete Option
    $(document).on('click', '.atom-delete-row', function () {
        if ($('#atom-options-tbody tr').length > 1) {
            $(this).closest('tr').remove();
            syncPreviewOptions();
        } else {
            alert('You must have at least one option.');
        }
    });

    // 4. Toggle Redirects
    $('#atom-toggle-redirect').on('change', function () {
        if ($(this).is(':checked')) {
            $('.atom-redirect-wrapper').show();
        } else {
            $('.atom-redirect-wrapper').hide();
        }
    });

    // Helper to sync visibility on new rows
    function syncRedirectVisibility() {
        if ($('#atom-toggle-redirect').is(':checked')) {
            $('.atom-redirect-wrapper').show();
        } else {
            $('.atom-redirect-wrapper').hide();
        }
    }

    // 5. Image Upload
    var frame;
    var $imgBtn; // Track the active button

    $(document).on('click', '.atom-image-select:not(.atom-section-bg-select)', function (e) {
        e.preventDefault();
        $imgBtn = $(this); // Update reference

        // Always create a fresh frame to avoid state issues
        if (frame) { frame.close(); } // specific to our needs, or just overwrite

        frame = wp.media({
            title: 'Select Image',
            button: { text: 'Use this image' },
            multiple: false
        });

        frame.on('select', function () {
            var attachment = frame.state().get('selection').first().toJSON();
            $imgBtn.closest('td').find('input[type="hidden"]').val(attachment.id);
            $imgBtn.css('background-image', 'url(' + attachment.url + ')').css('background-size', 'cover');
            $imgBtn.find('.dashicons-format-image').hide();
            $imgBtn.find('.atom-remove-image').show();
            syncPreviewOptions();
        });

        frame.open();
    });

    // 5b. Remove Image
    $(document).on('click', '.atom-remove-image', function (e) {
        e.stopPropagation(); // Prevent opening media modal
        var $btn = $(this).closest('.atom-image-select');
        $btn.css('background-image', 'none');
        $btn.closest('td').find('input[type="hidden"]').val('');
        $btn.find('.dashicons-format-image').show();
        $(this).hide();
        syncPreviewOptions();
        syncPreviewOptions();
    });

    // 5c. Handle Disable Redirect Checkbox
    $(document).on('change', '.atom-redirect-disabled-checkbox', function () {
        var val = $(this).is(':checked') ? 1 : 0;
        // Use parent search to be safer against whitespace/structure changes
        $(this).parent().find('input[type="hidden"]').val(val);
    });

    // --- LIVE PREVIEW LOGIC ---

    function updatePreview() {
        // Safety check: Only run if we are on the editor page (preview container exists)
        if ($('#atom-preview-container').length === 0) {
            return;
        }

        // 1. Text Content
        var title = $('#atom_title').val();

        // Handle TinyMCE or Textarea for Question
        var question = '';
        if (typeof tinyMCE !== 'undefined' && tinyMCE.get('atom_question') && !tinyMCE.get('atom_question').isHidden()) {
            question = tinyMCE.get('atom_question').getContent();
        } else {
            question = $('#atom_question').val();
        }
        $('#preview-question').html(question || 'Poll Question');

        // 2. Template Class
        var template = $('#atom_template').val();
        $('#atom-preview-container').removeClass().addClass('atom-poll-container atom-template-' + template);

        // 3. Colors & Fonts
        var btnColor = $('#atom_button_color').val();
        var btnTextColor = $('#atom_button_text_color').val();
        var textColor = $('#atom_text_color').val(); // Option Text Color
        var questionColor = $('#atom_question_color').val();
        var bgColor = $('#atom_bg_color').val();
        var font = $('#atom_font_family').val();

        // Apply CSS Vars to Preview
        $('#atom-preview-container').css({
            '--atom-btn': btnColor,
            '--atom-btn-text': btnTextColor,
            '--atom-text': textColor,
            '--atom-question-color': questionColor,
            '--atom-bg': bgColor,
            '--atom-font': (font !== 'inherit' ? font : ''),
            'background-color': bgColor
        });

        // 3a. Separate Backgrounds
        var questionBg = $('#atom_question_bg').val();
        var optionsBg = $('#atom_options_bg').val();

        // Fetch Images using the hidden input ID's parent wrapper
        // The structure is: div > [input color, div.atom-section-bg-select, input hidden]
        // So $(input_hidden).parent().find(...) should work.

        var $qWrapper = $('#atom_question_bg_image_id').parent();
        var $oWrapper = $('#atom_options_bg_image_id').parent();

        var qBgStyle = $qWrapper.find('.atom-section-bg-select').css('background-image');
        var oBgStyle = $oWrapper.find('.atom-section-bg-select').css('background-image');

        var qBgImg = (qBgStyle && qBgStyle !== 'none' && qBgStyle !== 'undefined') ? qBgStyle : 'none';
        var oBgImg = (oBgStyle && oBgStyle !== 'none' && oBgStyle !== 'undefined') ? oBgStyle : 'none';

        $('#atom-preview-container').css({
            '--atom-question-bg': questionBg,
            '--atom-options-bg': optionsBg,
            '--atom-question-padding': '15px',
            '--atom-options-padding': '15px',
            '--atom-question-bg-img': qBgImg,
            '--atom-options-bg-img': oBgImg
        });

        // Direct Apply for Robustness
        $('#preview-question').css({
            'background-image': qBgImg,
            'background-size': 'cover',
            'background-position': 'center',
            'padding': '15px',
            'border-radius': '12px',
            'background-color': questionBg
        });

        $('#preview-options').css({
            'background-image': oBgImg,
            'background-size': 'cover',
            'background-position': 'center',
            'padding': '15px',
            'border-radius': '12px',
            'background-color': optionsBg
        });

        // 3b. Background Type Handling
        var bgType = $('input[name="atom_bg_type"]:checked').val();

        // Reset classes first
        $('#atom-preview-container').removeClass('atom-bg-1 atom-bg-2 atom-bg-3 atom-bg-4');

        if (bgType === 'custom') {
            // If custom, we rely on inline style. Ideally we should have the URL available.
            // If it's already set via upload, it's there. 
            // If we just loaded page, we need to ensure it's there? PHP handles initial load inline style.
            // But if we switch away and back, we might need to restore it from hidden field or something?
            // Actually, let's just make sure we DON'T clear it if it's there.
            // But if we switch TO custom from none, we need to ensure image is visible if ID exists.
            // For now, let's just ensure we CLEAR it if NOT custom.

        } else if (bgType !== 'none') {
            // Presets: Clear inline image, add class
            $('#atom-preview-container').css('background-image', 'none');
            $('#atom-preview-container').addClass('atom-bg-' + bgType.replace('bg_', ''));
        } else {
            // None
            $('#atom-preview-container').css('background-image', 'none');
        }

        // 4. Button Style
        var btnText = $('#atom_button_text').val() || 'Vote';
        $('#preview-submit-btn').text(btnText).css({
            'background-color': btnColor,
            'color': btnTextColor
        });

        if (template === 'card') {
            $('#preview-submit-btn').hide();
        } else {
            $('#preview-submit-btn').show();
        }
    }

    // Bind Events
    $('#atom_title, #atom_button_text, #atom_font_family').on('input change', updatePreview);
    $('#atom_question').on('input keyup change', updatePreview); // Textarea fallback
    $('input[type="color"]').on('input change', updatePreview);
    $('#atom_question_bg, #atom_options_bg').on('input change', updatePreview);
    $('#atom_text_color').on('input change', updatePreview);
    $('#atom_question_color').on('input change', updatePreview);
    $('input[name="atom_bg_type"]').on('change', updatePreview);

    // TinyMCE Binding
    if (typeof tinymce !== 'undefined') {
        tinymce.on('AddEditor', function (e) {
            e.editor.on('KeyUp Change NodeChange', function () {
                updatePreview();
            });
        });
    }

    // Template defaults (Updated for Contrast)
    const templateDefaults = {
        business: { bg: '#F8F9FA', btn: '#1565C0', btnText: '#FFFFFF', questionColor: '#FFFFFF', optionText: '#333333' },
        dark_void: { bg: '#121212', btn: '#BB86FC', btnText: '#000000', questionColor: '#e0e0e0', optionText: '#e0e0e0' },
        rounded_green: { bg: '#E8F5E9', btn: '#4CAF50', btnText: '#FFFFFF', questionColor: '#1B5E20', optionText: '#333333' },
        soft_gradient: { bg: '#FFFFFF', btn: '#6200EA', btnText: '#FFFFFF', questionColor: '#333333', optionText: '#333333' },
        news_list: { bg: '#FFFFFF', btn: '#065fd4', btnText: '#FFFFFF', questionColor: '#333333', optionText: '#333333' },
        feedback: { bg: '#FFFFFF', btn: '#333333', btnText: '#FFFFFF', questionColor: '#333333', optionText: '#333333' },
        slider: { bg: '#FFFFFF', btn: '#3F51B5', btnText: '#FFFFFF', questionColor: '#333333', optionText: '#333333' },
        cyberpunk: { bg: '#0a0a12', btn: '#ff00ff', btnText: '#000000', questionColor: '#00ffff', optionText: '#ffffff' },
        minimalist: { bg: '#ffffff', btn: '#000000', btnText: '#ffffff', questionColor: '#000000', optionText: '#000000' }
    };

    // Smart Template Switching
    $('#atom_template').on('change', function () {
        var template = $(this).val();
        if (templateDefaults[template]) {
            var defs = templateDefaults[template];
            $('#atom_bg_color').val(defs.bg);
            $('#atom_button_color').val(defs.btn);
            $('#atom_button_text_color').val(defs.btnText);

            // Set question color
            if (defs.questionColor) {
                $('#atom_question_color').val(defs.questionColor);
            } else {
                $('#atom_question_color').val('#333333');
            }

            // Set option text color (New)
            if (defs.optionText) {
                $('#atom_text_color').val(defs.optionText);
            } else {
                $('#atom_text_color').val('#333333');
            }
        }
        updatePreview();
    });

    // Hide Title Toggle
    $('#atom_hide_title').on('change', function () {
        if ($(this).is(':checked')) {
            $('#preview-title').hide();
        } else {
            $('#preview-title').show();
        }
    });

    // Initial Call
    updatePreview();
    syncQuestion(); // Ensure question loads on start

    // Initial Hide Title state
    if ($('#atom_hide_title').is(':checked')) {
        $('#preview-title').hide();
    }

    // --- Media Uploader (Background) ---
    var bgFrame;

    // When clicking the upload grid item
    $('#atom-bg-upload-trigger, .bg-upload').on('click', function (e) {
        // Prevent upload if clicking remove
        if ($(e.target).hasClass('atom-remove-bg-image') || $(e.target).closest('.atom-remove-bg-image').length) {
            return;
        }

        // Only trigger if we are selecting custom
        // Allow default radio behavior, but check if we need to open frame
        var bgType = $('input[name="atom_bg_type"]:checked').val();

        // If clicking specifically the upload box
        if ($(e.target).closest('#atom-bg-upload-trigger').length) {
            e.preventDefault(); // Stop default verify
            $('input[name="atom_bg_type"][value="custom"]').prop('checked', true).trigger('change');

            if (bgFrame) { bgFrame.open(); return; }
            bgFrame = wp.media({
                title: 'Select Background Image',
                button: { text: 'Use Background' },
                multiple: false
            });

            bgFrame.on('select', function () {
                var attachment = bgFrame.state().get('selection').first().toJSON();
                $('#atom_bg_image_id').val(attachment.id);
                $('#atom-preview-container')
                    .css('background-image', 'url(' + attachment.url + ')')
                    .css('background-size', 'cover')
                    .css('background-position', 'center')
                    .css('background-repeat', 'no-repeat');

                // Update the preview square to show the image
                $('.bg-upload').css('background-image', 'url(' + attachment.url + ')').css('background-size', 'cover');
                $('.bg-upload .dashicons-upload').hide();
                $('.bg-upload .atom-remove-bg-image').show();

                updatePreview();
            });

            bgFrame.open();
        }
    });

    // Handle Remove Background Image
    $(document).on('click', '.atom-remove-bg-image', function (e) {
        e.preventDefault();
        e.stopPropagation(); // Stop it from triggering the upload frame

        // Clear Value
        $('#atom_bg_image_id').val('');

        // Reset Upload Preview
        $('.bg-upload').css('background-image', 'none');
        $('.bg-upload .dashicons-upload').show();
        $('.bg-upload .atom-remove-bg-image').hide();

        // If currently on custom, clear the main preview too by triggering update
        // We might want to switch them back to "none" automatically or just show white?
        // Let's just updatePreview, which will see empty bg_image_id and do the right thing (likely white/none).
        updatePreview();
    });

    // --- Section Backgrounds (Question/Options) ---
    var sectionFrame;
    var $sectionBtn;

    $(document).on('click', '.atom-section-bg-select', function (e) {
        e.preventDefault();
        // Prevent upload if clicking remove
        if ($(e.target).hasClass('atom-remove-section-bg') || $(e.target).closest('.atom-remove-section-bg').length) {
            return;
        }

        $sectionBtn = $(this);
        if (sectionFrame) { sectionFrame.close(); } // Cleanup

        sectionFrame = wp.media({
            title: 'Select Section Background',
            button: { text: 'Use Image' },
            multiple: false
        });

        sectionFrame.on('select', function () {
            var attachment = sectionFrame.state().get('selection').first().toJSON();
            $sectionBtn.closest('div').find('input[type="hidden"]').val(attachment.id);
            $sectionBtn.css('background-image', 'url(' + attachment.url + ')').css('background-size', 'cover');
            $sectionBtn.find('.dashicons-format-image').hide();
            $sectionBtn.find('.atom-remove-section-bg').show();
            updatePreview();
        });

        sectionFrame.open();
    });

    // Remove Section Background
    $(document).on('click', '.atom-remove-section-bg', function (e) {
        e.preventDefault();
        e.stopPropagation();
        var $btn = $(this).closest('.atom-section-bg-select');
        $btn.css('background-image', 'none');
        $btn.closest('div').find('input[type="hidden"]').val('');
        $btn.find('.dashicons-format-image').show();
        $(this).hide();
        updatePreview();
    });

    // Handle "Custom" radio change (in case they navigated via keyboard)
    $('input[name="atom_bg_type"]').on('change', function () {
        if (this.value === 'custom' && !$('#atom_bg_image_id').val()) {
            // If no image set, trigger upload
            if (bgFrame) { bgFrame.open(); }
        }
    });

    // Sync Title (Duplicate binding cleanup)
    $('#atom_title').on('input', function () {
        // Handled by updatePreview
    });

    // Sync Question (Handle TinyMCE if active)
    function syncQuestion() {
        var content = '';
        if (typeof tinymce !== 'undefined' && tinymce.get('atom_question') && !tinymce.get('atom_question').isHidden()) {
            content = tinymce.get('atom_question').getContent();
        }

        // Fallback or Primary if TinyMCE not ready/active
        if (!content) {
            content = $('#atom_question').val();
        }
        $('#preview-question').html(content);
    }

    // Ensure sync happens after everything (including TinyMCE) is fully loaded
    $(window).on('load', function () {
        setTimeout(syncQuestion, 500); // Slight delay for safety
    });

    // TinyMCE events
    if (typeof tinymce !== 'undefined') {
        // Wait for init
        setTimeout(function () {
            var editor = tinymce.get('atom_question');
            if (editor) {
                editor.on('KeyUp Change NodeChange ExecCommand', function () {
                    syncQuestion();
                });
            }
        }, 1000);
    }

    // Sync Options (Re-render whole list for simplicity)
    function syncPreviewOptions() {
        var $container = $('#preview-options');
        $container.empty();

        $('#atom-options-tbody tr').each(function (index) {
            var text = $(this).find('.atom-input-option-text').val() || 'Option ' + (index + 1);
            var style = $(this).find('.atom-image-select').attr('style') || '';
            var imgHtml = '';

            // Extract URL from style if present
            if (style.indexOf('background-image') !== -1) {
                // Ensure we don't break the HTML attribute with double quotes
                // Safest is to use single quotes for the style attribute wrapper
                imgHtml = "<div class='atom-option-image' style='" + style.replace(/'/g, "&apos;") + "'></div>";
            }

            var html = '<div class="atom-poll-option">' +
                imgHtml +
                '<span class="atom-option-text">' + text + '</span>' +
                '</div>';
            $container.append(html);
        });
    }

    // Bind input event to option texts using delegation
    $(document).on('input', '.atom-input-option-text', function () {
        syncPreviewOptions();
    });

    // Live Preview Events
    // ... (existing code)

    // Shortcode Copy on Click
    // Shortcode Copy on Click
    $(document).on('click', '.atom-shortcode-box', function () {
        var $box = $(this);
        // Clone the element to safely remove children without affecting the DOM visually
        var $clone = $box.clone();
        $clone.find('.dashicons').remove(); // Remove icon
        var text = $clone.text().trim(); // Get clean text

        function showFeedback() {
            var $icon = $box.find('.dashicons');
            var originalIconClass = $icon.attr('class');

            // Visual Feedback
            $box.css('background-color', '#d4edda'); // Light green
            $icon.removeClass().addClass('dashicons dashicons-yes').css('color', '#155724');

            setTimeout(function () {
                $box.css('background-color', '');
                $icon.attr('class', originalIconClass).css('color', '');
            }, 2000);
        }

        if (navigator.clipboard && window.isSecureContext) {
            // Modern Async API
            navigator.clipboard.writeText(text).then(showFeedback).catch(function (err) {
                console.error('Async: Could not copy text: ', err);
            });
        } else {
            // Fallback for older browsers or non-secure contexts (http)
            var textArea = document.createElement("textarea");
            textArea.value = text;
            textArea.style.position = "fixed";  // Avoid scrolling to bottom
            document.body.appendChild(textArea);
            textArea.focus();
            textArea.select();
            try {
                var successful = document.execCommand('copy');
                if (successful) showFeedback();
            } catch (err) {
                console.error('Fallback: Oops, unable to copy', err);
            }
            document.body.removeChild(textArea);
        }
    });

});
