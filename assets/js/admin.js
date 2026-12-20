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

        const adminConfig = window.storeStackCheckoutAdmin || {};
        const i18n = adminConfig.i18n || {};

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
                title: i18n.mediaTitle || 'Select or Upload Logo',
                button: {
                    text: i18n.mediaButton || 'Use this logo'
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
        $(document).on('click', '.sscfw-logo-preview-img, .sscfw-media-edit-btn', function (e) {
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
        // Conditional Row & Field Toggle
        // ---------------------------------------------------------------------
        $(document).on('change', '.sscfw-toggle-switch', function () {
            const $checkbox = $(this);
            const targetSelector = $checkbox.data('target');
            if (!targetSelector) {
                return;
            }

            const isChecked = $checkbox.is(':checked');
            $(targetSelector).closest('.sscfw-toggleable-field').each(function () {
                const $target = $(this);
                if ($target.attr('data-wc-resolved') === 'true') {
                    if (!isChecked) {
                        $target.stop(true, true).slideUp(150);
                    }
                    return;
                }

                if (isChecked) {
                    $target.stop(true, true).slideDown(150);
                } else {
                    $target.stop(true, true).slideUp(150);
                }
            });
        });

        // ---------------------------------------------------------------------
        // Enable Disabled WooCommerce Feature CTA (Coupons / Order Notes)
        // ---------------------------------------------------------------------
        $(document).on('click', '.sscfw-enable-wc-feature-btn', function (e) {
            e.preventDefault();

            const $btn = $(this);
            if ($btn.prop('disabled')) {
                return;
            }

            const feature = $btn.data('feature');
            const ajaxUrl = adminConfig.ajaxUrl || window.ajaxurl;
            const nonce = adminConfig.enableWcFeatureNonce || '';
            if (!feature || !ajaxUrl || !nonce) {
                return;
            }

            const $warning = $btn.closest('.sscfw-inline-warning');
            const $error = $warning.find('.sscfw-inline-warning-error');
            const $btnLabel = $btn.find('span');
            const originalLabel = $btnLabel.text();

            $error.hide().text('');
            $btn.prop('disabled', true);
            $btnLabel.text(i18n.enabling || 'Enabling...');

            $.ajax({
                url: ajaxUrl,
                type: 'POST',
                dataType: 'json',
                data: {
                    action: 'sscfw_enable_wc_feature',
                    nonce: nonce,
                    feature: feature
                }
            })
                .done(function (response) {
                    if (response && response.success) {
                        const successMsg = (response.data && response.data.message) || '';
                        $warning.attr('data-wc-resolved', 'true').addClass('is-resolved');
                        $warning.find('.sscfw-inline-warning-icon').html(
                            '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' +
                            '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>' +
                            '</svg>'
                        );
                        if (successMsg) {
                            $warning.find('.sscfw-inline-warning-text').text(successMsg);
                        }
                        $warning.find('.sscfw-inline-warning-actions').remove();
                    } else {
                        const errMsg = (response && response.data && response.data.message) || i18n.enableError || 'Could not update WooCommerce settings. Please try again.';
                        $error.text(errMsg).show();
                        $btn.prop('disabled', false);
                        $btnLabel.text(originalLabel);
                    }
                })
                .fail(function (jqXHR) {
                    const errMsg = (jqXHR.responseJSON && jqXHR.responseJSON.data && jqXHR.responseJSON.data.message) || i18n.enableError || 'Could not update WooCommerce settings. Please try again.';
                    $error.text(errMsg).show();
                    $btn.prop('disabled', false);
                    $btnLabel.text(originalLabel);
                });
        });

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
                i18n.resetConfirm || 'Are you sure you want to reset all StoreStack Checkout settings to their defaults? Custom CSS will be preserved.'
            );
            if (!confirmReset) {
                e.preventDefault();
                return false;
            }
        });

        // ---------------------------------------------------------------------
        // Submit Button Loading Feedback
        // ---------------------------------------------------------------------
        $('#sscfw-settings-form').on('submit', function (e) {
            if (e.originalEvent?.submitter?.id === 'sscfw-reset-btn') {
                return;
            }
            const $btn = $('#sscfw-settings-form button[type="submit"]:not(#sscfw-reset-btn), button[type="submit"][form="sscfw-settings-form"]');
            $btn.css('opacity', '0.7').prop('disabled', true);
            $btn.find('span').text(i18n.saving || 'Saving...');
        });
    });
})(jQuery);
