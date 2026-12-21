(function($) {
    $(function() {
        var templateCss = '';
        var checkbox = $('#enable_acos');
        var pickers = $('.acos-picker');
        var savedStyle = $('#acos-dynamic-css');

        $('#acos-row').insertAfter('tr.user-admin-color-wrap');

        function applyColorSchemePreview() {
            if (!checkbox.prop('checked') || !templateCss) {
                return;
            }
            var css = templateCss;
            pickers.each(function(index) {
                var color = $(this).wpColorPicker('color');
                if (!/^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/i.test(color || '')) {
                    color = $(this).data('default-color');
                }
                css = css.replace(new RegExp('\\$' + (index + 1), 'g'), color);
            });
            $('#custom-color-scheme-preview').remove();
            $('<style id="custom-color-scheme-preview"></style>').text(css).appendTo('body');
        }

        pickers.each(function() {
            var input = $(this);
            input.data('default-color', input.val());
            input.wpColorPicker({
                change: function() { window.setTimeout(applyColorSchemePreview, 0); },
                clear: function() { window.setTimeout(applyColorSchemePreview, 0); }
            });
            input.closest('.wp-picker-container').find('.wp-color-result').attr('aria-label', input.data('acos-label'));
        });

        // Keep the open picker above the grid and within the viewport.
        function positionOpenPicker() {
            $('.acos-color-field').each(function() {
                var field = $(this);
                var button = field.find('.wp-color-result');
                var open = button.attr('aria-expanded') === 'true';
                field.toggleClass('is-open', open);
                if (open) {
                    var overflow = button[0].getBoundingClientRect().left + 257 + 8 - document.documentElement.clientWidth;
                    field[0].style.setProperty('--acos-picker-shift', Math.min(0, -overflow) + 'px');
                }
            });
        }
        $('.acos-color-field .wp-color-result').on('click', function() {
            var clicked = this;
            pickers.each(function() {
                var input = $(this);
                var button = input.closest('.wp-picker-container').find('.wp-color-result');
                if (button[0] !== clicked && button.attr('aria-expanded') === 'true') {
                    input.wpColorPicker('close');
                }
            });
            positionOpenPicker();
        });
        $(document).on('click', function() {
            window.setTimeout(function() {
                positionOpenPicker();
            }, 0);
        });
        $(window).on('resize', positionOpenPicker);

        $.ajax({
            url: acos_data.acos_css_template_url,
            cache: false,
            success: function(data) {
                templateCss = data;
                applyColorSchemePreview();
            }
        });

        function toggleScheme() {
            var enabled = checkbox.prop('checked');
            $('body').toggleClass('acos-enabled', enabled);
            if (savedStyle.length) {
                savedStyle.prop('disabled', !enabled);
            }
            if (enabled) {
                applyColorSchemePreview();
            } else {
                $('#custom-color-scheme-preview').remove();
            }
        }
        checkbox.on('change', toggleScheme);
        toggleScheme();
    });
})(jQuery);
