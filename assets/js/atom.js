jQuery(document).ready(function ($) {
    // 1. Handle Option Interaction
    $('.atom-poll-option').on('click', function () {
        var $option = $(this);
        var $container = $option.closest('.atom-poll-container');

        if ($container.hasClass('has-voted')) return;

        // Check if explicit vote button exists
        var $btn = $container.find('.atom-vote-btn');

        if ($btn.length > 0) {
            // Selection Mode
            $container.find('.atom-poll-option').removeClass('atom-selected');
            $option.addClass('atom-selected');

            // Slider Logic: Update Fill Bar
            if ($container.hasClass('atom-template-slider')) {
                var $options = $container.find('.atom-poll-option');
                var index = $options.index($option);
                var total = $options.length;
                var percent = 0;

                if (total > 1) {
                    percent = (index / (total - 1)) * 100;
                }

                $container.find('.atom-slider-fill').css('width', percent + '%');
            }
        } else {
            // Instant Vote Mode
            submitVote($container, $option.data('option-id'));
        }
    });

    // 2. Handle Vote Button Click
    $('.atom-vote-btn').on('click', function () {
        var $btn = $(this);
        var $container = $btn.closest('.atom-poll-container');
        var $selected = $container.find('.atom-poll-option.atom-selected');

        if ($selected.length === 0) {
            alert('Please select an option.');
            return;
        }

        submitVote($container, $selected.data('option-id'));
    });

    // 3. Centralized Vote Submission
    function submitVote($container, optionId) {
        var pollId = $container.data('id');
        var $option = $container.find('.atom-poll-option[data-option-id="' + optionId + '"]');
        var redirectUrl = $option.data('redirect');

        $.ajax({
            url: atom_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'atom_submit_vote',
                poll_id: pollId,
                option_id: optionId,
                nonce: atom_ajax.nonce
            },
            success: function (response) {
                if (response.success) {
                    $container.addClass('has-voted');
                    $option.addClass('voted'); // Highlight voted option

                    // Set Cookie
                    var date = new Date();
                    date.setTime(date.getTime() + (365 * 24 * 60 * 60 * 1000));
                    document.cookie = "atom_voted_" + pollId + "=1; expires=" + date.toUTCString() + "; path=/";

                    // Update UI (Progress Bars)
                    var stats = response.data.stats;
                    $.each(stats, function (optId, data) {
                        var $optEl = $container.find('.atom-poll-option[data-option-id="' + optId + '"]');
                        $optEl.find('.atom-progress-bar').css('width', data.percent + '%');
                        $optEl.find('.atom-option-percent').text(data.percent + '%');
                    });

                    // Update Total
                    $container.find('.total-votes').text(response.data.total + ' Votes');

                    // Redirect logic
                    if (redirectUrl && redirectUrl !== '') {
                        setTimeout(function () {
                            window.location.href = redirectUrl;
                        }, 1000);
                    }
                } else {
                    alert(response.data.message || 'Error saving vote.');
                }
            },
            error: function () {
                alert('Connection error. Please try again.');
            }
        });
    }
});
