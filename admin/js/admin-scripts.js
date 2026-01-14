/**
 * Admin Scripts
 *
 * @package Lottery_Results
 */

(function($) {
    'use strict';

    /**
     * Initialize color pickers
     */
    function initColorPickers() {
        $('.lr-color-picker').wpColorPicker({
            change: function(event, ui) {
                updatePreview();
            }
        });
    }

    /**
     * Initialize collapsible sections
     */
    function initCollapsibles() {
        $('.lr-collapsible-header').on('click', function() {
            $(this).closest('.lr-collapsible').toggleClass('is-collapsed');
        });
        
        // Start collapsed
        $('.lr-collapsible').addClass('is-collapsed');
    }

    /**
     * Update ball preview
     */
    function updatePreview() {
        var $preview = $('#lr-ball-preview');
        if (!$preview.length) return;

        var size = $('#settings_balls_size').val();
        var sizeMap = { small: '50px', medium: '60px', large: '70px' };
        var fontSizeMap = { small: '20px', medium: '24px', large: '28px' };

        var bgColor = $('#settings_balls_color_filled').val() || '#E31E24';
        var textColor = $('#settings_balls_text_color').val() || '#ffffff';
        var borderRadius = $('#settings_balls_border_radius').val() || '50%';
        var borderWidth = $('#settings_balls_border_width').val() || 0;
        var borderColor = $('#settings_balls_border_color').val() || '#000000';
        var spacing = $('#settings_balls_spacing').val() || 15;
        var shadow = $('#settings_balls_shadow').is(':checked');

        $preview.css({
            '--lr-preview-size': sizeMap[size] || '60px',
            '--lr-preview-font-size': fontSizeMap[size] || '24px',
            '--lr-preview-bg': bgColor,
            '--lr-preview-color': textColor,
            '--lr-preview-radius': borderRadius,
            '--lr-preview-border-width': borderWidth + 'px',
            '--lr-preview-border-color': borderColor,
            '--lr-preview-spacing': spacing + 'px',
            '--lr-preview-shadow': shadow ? '0 2px 8px rgba(0, 0, 0, 0.15)' : 'none'
        });
    }

    /**
     * Initialize preview updates
     */
    function initPreviewUpdates() {
        var $preview = $('#lr-ball-preview');
        if (!$preview.length) return;

        // Update on form field changes
        $('#settings_balls_size, #settings_balls_border_radius').on('change', updatePreview);
        $('#settings_balls_border_width, #settings_balls_spacing').on('input', updatePreview);
        $('input[name="settings_balls_shadow"]').on('change', updatePreview);

        // Initial update
        updatePreview();
    }

    /**
     * Auto-generate slug from name
     */
    function initSlugGeneration() {
        var $nameInput = $('#lottery_name');
        var $slugInput = $('#lottery_slug');
        var slugModified = $slugInput.val() !== '';

        $slugInput.on('input', function() {
            slugModified = true;
        });

        $nameInput.on('input', function() {
            if (!slugModified) {
                var slug = $(this).val()
                    .toLowerCase()
                    .replace(/[^a-z0-9]+/g, '-')
                    .replace(/^-|-$/g, '');
                $slugInput.val(slug);
            }
        });
    }

    /**
     * Initialize lottery type selector for results form
     */
    function initLotteryTypeSelector() {
        var $select = $('#result_lottery_type_id');
        var $container = $('#lr-numbers-container');

        if (!$select.length || !$container.length) return;

        $select.on('change', function() {
            var ballCount = $(this).find(':selected').data('ball-count') || 3;
            var currentInputs = $container.find('input').length;

            if (ballCount !== currentInputs) {
                var html = '';
                for (var i = 0; i < ballCount; i++) {
                    html += '<input type="number" name="numbers[]" min="0" max="99" class="lr-number-input" placeholder="00">';
                }
                $container.html(html);
            }
        });

        // Auto-advance to next input
        $container.on('input', '.lr-number-input', function() {
            var $this = $(this);
            var val = $this.val();

            // Limit to 2 digits
            if (val.length > 2) {
                $this.val(val.slice(0, 2));
            }

            // Auto-advance when 2 digits entered
            if (val.length === 2) {
                var $next = $this.next('.lr-number-input');
                if ($next.length) {
                    $next.focus().select();
                }
            }
        });
    }

    /**
     * Initialize delete confirmations
     */
    function initDeleteConfirmations() {
        $(document).on('click', '.lr-delete-btn', function(e) {
            var message = $(this).data('confirm') || lrAdmin.i18n.confirmDelete;
            if (!confirm(message)) {
                e.preventDefault();
                return false;
            }
        });
    }

    /**
     * Initialize select all checkbox
     */
    function initSelectAll() {
        $('#cb-select-all').on('change', function() {
            var isChecked = $(this).is(':checked');
            $('input[name="result_ids[]"]').prop('checked', isChecked);
        });
    }

    /**
     * Initialize copy to clipboard
     */
    function initCopyToClipboard() {
        // Copy button
        $(document).on('click', '.lr-copy-btn', function() {
            var $btn = $(this);
            var $target = $($btn.data('target'));
            var copiedText = $btn.data('copied') || 'Copied!';
            var originalText = $btn.text();

            if ($target.length) {
                $target[0].select();
                document.execCommand('copy');

                $btn.addClass('copied').text(copiedText);
                setTimeout(function() {
                    $btn.removeClass('copied').text(originalText);
                }, 2000);
            }
        });

        // Click-to-copy shortcodes
        $(document).on('click', '.lr-shortcode-copy', function() {
            var $this = $(this);
            var text = $this.text();

            // Create temporary input
            var $temp = $('<input>');
            $('body').append($temp);
            $temp.val(text).select();
            document.execCommand('copy');
            $temp.remove();

            // Visual feedback
            var originalBg = $this.css('background-color');
            $this.css('background-color', '#d1fae5');
            setTimeout(function() {
                $this.css('background-color', originalBg);
            }, 500);
        });
    }

    /**
     * Initialize form validation
     */
    function initFormValidation() {
        // Lottery form
        $('#lr-lottery-form').on('submit', function(e) {
            var $name = $('#lottery_name');
            if (!$name.val().trim()) {
                e.preventDefault();
                alert(lrAdmin.i18n.enterName || 'Please enter a name');
                $name.focus();
                return false;
            }
        });

        // Result form
        $('#lr-result-form').on('submit', function(e) {
            var $lottery = $('#result_lottery_type_id');
            if (!$lottery.val()) {
                e.preventDefault();
                alert(lrAdmin.i18n.selectLottery);
                $lottery.focus();
                return false;
            }

            var allFilled = true;
            $('#lr-numbers-container input').each(function() {
                if ($(this).val() === '') {
                    allFilled = false;
                    return false;
                }
            });

            if (!allFilled) {
                e.preventDefault();
                alert(lrAdmin.i18n.enterNumbers);
                $('#lr-numbers-container input:first').focus();
                return false;
            }
        });
    }

    /**
     * Prevent double submission
     */
    function initDoubleSubmitPrevention() {
        $('form').on('submit', function() {
            var $form = $(this);
            var $submit = $form.find('button[type="submit"], input[type="submit"]');

            if ($form.data('submitted')) {
                return false;
            }

            $form.data('submitted', true);
            $submit.prop('disabled', true).addClass('disabled');

            // Re-enable after 5 seconds in case of error
            setTimeout(function() {
                $form.data('submitted', false);
                $submit.prop('disabled', false).removeClass('disabled');
            }, 5000);
        });
    }

    /**
     * Document ready
     */
    $(document).ready(function() {
        initColorPickers();
        initCollapsibles();
        initPreviewUpdates();
        initSlugGeneration();
        initLotteryTypeSelector();
        initDeleteConfirmations();
        initSelectAll();
        initCopyToClipboard();
        initFormValidation();
        initDoubleSubmitPrevention();
    });

})(jQuery);
