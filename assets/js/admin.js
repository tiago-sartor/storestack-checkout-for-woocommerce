/**
 * StoreStack Checkout for WooCommerce - Admin Settings JavaScript
 */

(function ($) {
    'use strict';

    $(document).ready(function () {
        const $wrap = $('.sscfw-settings-wrap');
        if (!$wrap.length) {
            return;
        }

        // ---------------------------------------------------------------------
        // Tab Switching
        // ---------------------------------------------------------------------
        $('.sscfw-tab-link').on('click', function (e) {
            e.preventDefault();

            const $this = $(this);
            const targetTab = $this.data('tab');
            if (!targetTab) {
                return;
            }

            // Update tab active state
            $('.sscfw-tab-link').removeClass('active');
            $this.addClass('active');

            // Switch visible panel
            $('.sscfw-tab-panel').removeClass('active');
            $('#sscfw-tab-' + targetTab).addClass('active');

            // Keep form's active tab in sync for post submissions
            $('#sscfw-active-tab').val(targetTab);

            // Update browser address bar without reload
            if (window.history && window.history.pushState) {
                try {
                    const url = new URL(window.location.href);
                    url.searchParams.set('tab', targetTab);
                    url.searchParams.delete('status');
                    window.history.pushState({ tab: targetTab }, '', url.toString());
                } catch (err) {
                    // Fallback for older browsers
                }
            }
        });

        // ---------------------------------------------------------------------
        // Custom Logo Media Uploader
        // ---------------------------------------------------------------------
        function openMediaUploader(callback) {
            const wp = window.wp;
            if (!wp || !wp.media) {
                return;
            }

            const mediaUploader = wp.media({
                title: 'Select or Upload Logo',
                button: {
                    text: 'Use this logo'
                },
                library: {
                    type: 'image'
                },
                multiple: false
            });

            mediaUploader.on('select', function () {
                const selection = mediaUploader.state().get('selection').first();
                if (!selection) {
                    return;
                }
                const attachment = selection.toJSON();
                if (attachment && attachment.id) {
                    callback(attachment);
                }
            });

            mediaUploader.open();
        }

        // Click "Upload Logo" button
        $(document).on('click', '.sscfw-upload-media-btn', function (e) {
            e.preventDefault();
            const $btn = $(this);
            const target = $btn.data('target');
            const wrapper = $btn.closest('.sscfw-media-upload-wrap');

            openMediaUploader(function (attachment) {
                const targetInput = document.getElementById(target);
                if (targetInput) {
                    targetInput.value = attachment.id;
                }

                const $targetImage = wrapper.find('.sscfw-logo-preview-img[data-target="' + target + '"]');
                if ($targetImage.length) {
                    $targetImage.attr('src', attachment.url);
                }

                $btn.hide();
                wrapper.find('.sscfw-logo-preview-card').fadeIn(150);
            });
        });

        // Click on image or "Edit Logo" button
        $(document).on('click', '.sscfw-logo-preview-img-wrap, .sscfw-media-edit-btn', function (e) {
            e.preventDefault();
            const $btn = $(this);
            const target = $btn.data('target');
            const wrapper = $btn.closest('.sscfw-media-upload-wrap');

            openMediaUploader(function (attachment) {
                const targetInput = document.getElementById(target);
                if (targetInput) {
                    targetInput.value = attachment.id;
                }

                const $targetImage = wrapper.find('.sscfw-logo-preview-img[data-target="' + target + '"]');
                if ($targetImage.length) {
                    $targetImage.attr('src', attachment.url);
                }
            });
        });

        // Click "Remove Logo" button
        $(document).on('click', '.sscfw-media-remove-btn', function (e) {
            e.preventDefault();
            const $btn = $(this);
            const target = $btn.data('target');
            const wrapper = $btn.closest('.sscfw-media-upload-wrap');

            const targetInput = document.getElementById(target);
            if (targetInput) {
                targetInput.value = '';
            }

            const $targetImage = wrapper.find('.sscfw-logo-preview-img[data-target="' + target + '"]');
            if ($targetImage.length) {
                $targetImage.attr('src', '');
            }

            wrapper.find('.sscfw-logo-preview-card').hide();
            wrapper.find('.sscfw-upload-media-btn').fadeIn(150);
        });

        // ---------------------------------------------------------------------
        // Color Picker Initialization
        // ---------------------------------------------------------------------
        if (typeof $.fn.wpColorPicker === 'function') {
            $('.sscfw-color-picker').each(function () {
                const $input = $(this);
                const defaultColor = $input.data('default-color') || '';
                const $chip = $input.closest('.sscfw-color-card').find('.sscfw-color-preview-chip');

                $input.wpColorPicker({
                    defaultColor: defaultColor,
                    change: function (event, ui) {
                        const hex = ui.color.toString();
                        if ($chip.length) {
                            $chip.css('background-color', hex);
                        }
                    },
                    clear: function () {
                        if ($chip.length) {
                            $chip.css('background-color', defaultColor);
                        }
                    }
                });
            });
        }

        // ---------------------------------------------------------------------
        // Live Radius Previews
        // ---------------------------------------------------------------------
        $('#sscfw_button_radius').on('input change', function () {
            const val = $(this).val();
            $('.sscfw-radius-preview').css('border-radius', val);
        });

        $('#sscfw_input_radius').on('input change', function () {
            const val = $(this).val();
            $('.sscfw-input-preview').css('border-radius', val);
        });

        // ---------------------------------------------------------------------
        // Conditional Row Visibility Toggle
        // ---------------------------------------------------------------------
        $('#sscfw_enable_terms_conditions').on('change', function () {
            toggleRow($(this), '#sscfw_terms_conditions_checked_default');
        });

        $('#sscfw_enable_footer_text').on('change', function () {
            toggleRow($(this), '#sscfw_footer_text');
        });

        function toggleRow(checkbox, target) {
            const isEnabled = checkbox.is(':checked');
            const targetRow = $(target).closest('.sscfw-field-row');

            if (isEnabled) {
                targetRow.slideDown(150);
            } else {
                targetRow.slideUp(150);
            }
        }

        // ---------------------------------------------------------------------
        // Notice Dismissal
        // ---------------------------------------------------------------------
        $('.sscfw-notice-dismiss').on('click', function (e) {
            e.preventDefault();
            $(this).closest('.sscfw-notice').slideUp(200, function () {
                $(this).remove();
            });
        });

        // ---------------------------------------------------------------------
        // Reset Defaults Confirmation
        // ---------------------------------------------------------------------
        $('#sscfw-reset-btn').on('click', function (e) {
            const confirmReset = window.confirm(
                'Are you sure you want to reset all StoreStack Checkout settings to their defaults? Custom CSS will be preserved.'
            );
            if (!confirmReset) {
                e.preventDefault();
                return false;
            }
        });

        // ---------------------------------------------------------------------
        // Submit Button Loading Feedback
        // ---------------------------------------------------------------------
        $('#sscfw-settings-form').on('submit', function () {
            const $btn = $(this).find('button[type="submit"]:not(#sscfw-reset-btn)');
            $btn.css('opacity', '0.7').prop('disabled', true);
            $btn.find('span').text('Saving...');
        });
    });
})(jQuery);
