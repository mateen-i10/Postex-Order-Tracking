/**
 * PostEx Order Tracking - Admin JavaScript
 *
 * @package PostEx_Order_Tracking
 */

(function($) {
    'use strict';

    /**
     * Initialize admin functionality
     */
    function init() {
        $('#postex-test-api').on('click', testApiConnection);
    }

    /**
     * Test API connection
     */
    function testApiConnection() {
        const $button = $('#postex-test-api');
        const $result = $('#postex-test-result');

        // Disable button and show loading
        $button.prop('disabled', true);
        $result.html('<span class="postex-testing">' + postex_admin.testing_text + '</span>');

        // Make AJAX request
        $.ajax({
            url: postex_admin.ajax_url,
            type: 'POST',
            data: {
                action: 'postex_test_connection',
                nonce: postex_admin.nonce
            },
            success: function(response) {
                handleTestResponse(response, $result);
            },
            error: function(xhr, status, error) {
                console.error('AJAX error:', status, error);
                showError($result, postex_admin.error_text);
            },
            complete: function() {
                $button.prop('disabled', false);
            }
        });
    }

    /**
     * Handle test connection response
     *
     * @param {Object} response - AJAX response
     * @param {jQuery} $result - Result container element
     */
    function handleTestResponse(response, $result) {
        if (response.success) {
            showSuccess($result, response.data.message);
        } else {
            const errorMessage = response.data && response.data.message
                ? response.data.message
                : postex_admin.error_text;
            showError($result, errorMessage);
        }
    }

    /**
     * Show success message
     *
     * @param {jQuery} $container - Container element
     * @param {string} message - Success message
     */
    function showSuccess($container, message) {
        $container.html('<span style="color: green;">✓ ' + escapeHtml(message) + '</span>');
    }

    /**
     * Show error message
     *
     * @param {jQuery} $container - Container element
     * @param {string} message - Error message
     */
    function showError($container, message) {
        $container.html('<span style="color: red;">✗ ' + escapeHtml(message) + '</span>');
    }

    /**
     * Escape HTML to prevent XSS
     *
     * @param {string} text - Text to escape
     * @return {string} Escaped text
     */
    function escapeHtml(text) {
        const map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return text.replace(/[&<>"']/g, function(m) { return map[m]; });
    }

    // Initialize when document is ready
    $(document).ready(init);

})(jQuery);
