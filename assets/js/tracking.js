/**
 * PostEx Order Tracking - Frontend JavaScript
 *
 * @package PostEx_Order_Tracking
 */

(function($) {
    'use strict';

    // Define AJAX URL for frontend
    const ajaxUrl = (typeof ajaxurl !== 'undefined') ? ajaxurl : postex_tracking.ajax_url;

    /**
     * Initialize tracking functionality
     */
    function init() {
        $('#postex-track-button').on('click', handleTrackButtonClick);
        $('#postex-tracking-number').on('keypress', handleTrackingInputKeypress);
    }

    /**
     * Handle track button click
     */
    function handleTrackButtonClick() {
        trackOrder();
    }

    /**
     * Handle keypress on tracking input
     *
     * @param {Event} e - Keypress event
     */
    function handleTrackingInputKeypress(e) {
        if (e.which === 13) {
            e.preventDefault();
            trackOrder();
        }
    }

    /**
     * Track order by tracking number
     */
    function trackOrder() {
        const trackingNumber = $('#postex-tracking-number').val().trim();
        const $resultsContainer = $('#postex-tracking-results');

        // Validate tracking number
        if (!trackingNumber) {
            showError($resultsContainer, postex_tracking.empty_tracking);
            return;
        }

        // Show loading indicator
        showLoading($resultsContainer);

        // Make AJAX request
        $.ajax({
            url: ajaxUrl,
            type: 'POST',
            data: {
                action: 'postex_track_order',
                tracking_number: trackingNumber,
                nonce: postex_tracking.nonce
            },
            success: function(response) {
                handleTrackingResponse(response, $resultsContainer);
            },
            error: function(xhr, status, error) {
                console.error('AJAX error:', status, error);
                showError($resultsContainer, postex_tracking.error_message);
            }
        });
    }

    /**
     * Handle tracking response
     *
     * @param {Object} response - AJAX response
     * @param {jQuery} $container - Results container
     */
    function handleTrackingResponse(response, $container) {
        if (response.success && response.data && response.data.tracking_info) {
            displayTrackingInfo(response.data.tracking_info, $container);
        } else {
            const errorMessage = response.data && response.data.message
                ? response.data.message
                : postex_tracking.error_message;
            showError($container, errorMessage);
        }
    }

    /**
     * Show loading state
     *
     * @param {jQuery} $container - Container element
     */
    function showLoading($container) {
        $container.html(`<div class="postex-loading">${escapeHtml(postex_tracking.loading_text)}</div>`).show();
    }

    /**
     * Show error message
     *
     * @param {jQuery} $container - Container element
     * @param {string} message - Error message
     */
    function showError($container, message) {
        $container.html(`<div class="postex-error">${escapeHtml(message)}</div>`);
    }
    
    /**
     * Display tracking information
     *
     * @param {Object} trackingInfo - Tracking information data
     * @param {jQuery} $container - Container element
     */
    function displayTrackingInfo(trackingInfo, $container) {
        if (!trackingInfo) {
            showError($container, 'No tracking information available for this number.');
            return;
        }

        const html = buildTrackingInfoHtml(trackingInfo);
        $container.html(html);
    }

    /**
     * Build tracking info HTML
     *
     * @param {Object} info - Tracking information
     * @return {string} HTML string
     */
    function buildTrackingInfoHtml(info) {
        return `
            <div class="postex-tracking-result">
                ${buildHeaderHtml(info)}
                ${buildSummaryHtml(info)}
                ${buildTimelineHtml(info)}
                ${buildShippingDetailsHtml(info)}
            </div>
        `;
    }

    /**
     * Build header HTML
     *
     * @param {Object} info - Tracking information
     * @return {string} HTML string
     */
    function buildHeaderHtml(info) {
        const orderRef = escapeHtml(info.order_reference || 'N/A');
        const statusClass = escapeHtml(info.status_class || '');
        const currentStatus = escapeHtml(info.current_status || '');

        return `
            <div class="postex-tracking-header">
                <h3>Order #${orderRef}</h3>
                <div class="postex-status-badge ${statusClass}">${currentStatus}</div>
            </div>
        `;
    }

    /**
     * Build summary HTML
     *
     * @param {Object} info - Tracking information
     * @return {string} HTML string
     */
    function buildSummaryHtml(info) {
        const trackingNumber = escapeHtml(info.tracking_number || '');
        const orderDate = info.order_date ? escapeHtml(info.order_date) : '';
        const amount = escapeHtml(info.amount || '0');

        const orderDateHtml = orderDate ? `
            <div class="postex-tracking-detail">
                <span class="label">Order Date:</span>
                <span class="value">${orderDate}</span>
            </div>
        ` : '';

        return `
            <div class="postex-tracking-summary">
                <div class="postex-tracking-detail">
                    <span class="label">Tracking Number:</span>
                    <span class="value">${trackingNumber}</span>
                </div>
                ${orderDateHtml}
                <div class="postex-tracking-detail">
                    <span class="label">Amount:</span>
                    <span class="value">${amount} PKR</span>
                </div>
            </div>
        `;
    }

    /**
     * Build timeline HTML
     *
     * @param {Object} info - Tracking information
     * @return {string} HTML string
     */
    function buildTimelineHtml(info) {
        if (!info.tracking_history || info.tracking_history.length === 0) {
            return '';
        }

        const timelineItems = info.tracking_history.map(item => {
            const status = escapeHtml(item.status || '');
            const date = escapeHtml(item.date || '');

            return `
                <li class="postex-timeline-item">
                    <div class="postex-timeline-marker"></div>
                    <div class="postex-timeline-content">
                        <h5>${status}</h5>
                        <p class="postex-timeline-date">${date}</p>
                    </div>
                </li>
            `;
        }).join('');

        return `
            <div class="postex-tracking-timeline">
                <h4>Tracking History</h4>
                <ul class="postex-timeline">
                    ${timelineItems}
                </ul>
            </div>
        `;
    }

    /**
     * Build shipping details HTML
     *
     * @param {Object} info - Tracking information
     * @return {string} HTML string
     */
    function buildShippingDetailsHtml(info) {
        const customerName = escapeHtml(info.customer_name || '');
        const customerPhone = escapeHtml(info.customer_phone || '');
        const deliveryAddress = escapeHtml(info.delivery_address || '');
        const city = info.city ? escapeHtml(info.city) : '';

        const cityHtml = city ? `
            <div class="postex-shipping-detail">
                <span class="label">City:</span>
                <span class="value">${city}</span>
            </div>
        ` : '';

        return `
            <div class="postex-shipping-details">
                <h4>Shipping Details</h4>
                <div class="postex-shipping-info">
                    <div class="postex-shipping-detail">
                        <span class="label">Recipient:</span>
                        <span class="value">${customerName}</span>
                    </div>
                    <div class="postex-shipping-detail">
                        <span class="label">Phone:</span>
                        <span class="value">${customerPhone}</span>
                    </div>
                    <div class="postex-shipping-detail">
                        <span class="label">Address:</span>
                        <span class="value">${deliveryAddress}</span>
                    </div>
                    ${cityHtml}
                </div>
            </div>
        `;
    }

    /**
     * Escape HTML to prevent XSS
     *
     * @param {string} text - Text to escape
     * @return {string} Escaped text
     */
    function escapeHtml(text) {
        if (typeof text !== 'string') {
            return text;
        }

        const map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };

        return text.replace(/[&<>"']/g, function(m) {
            return map[m];
        });
    }

    // Initialize when document is ready
    $(document).ready(init);

})(jQuery);