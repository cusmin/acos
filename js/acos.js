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
