// Define AJAX URL for frontend - this will be populated by WordPress
var ajaxurl = (typeof ajaxurl !== 'undefined') ? ajaxurl : postex_tracking.ajax_url;

jQuery(document).ready(function($) {
    // Handle tracking button click
    $('#postex-track-button').on('click', function() {
        trackOrder();
    });

    // Allow pressing enter to submit
    $('#postex-tracking-number').on('keypress', function(e) {
        if (e.which === 13) {
            e.preventDefault();
            trackOrder();
        }
    });

    function trackOrder() {
        var trackingNumber = $('#postex-tracking-number').val().trim();
        var resultsContainer = $('#postex-tracking-results');
        
        // Validate tracking number
        if (!trackingNumber) {
            resultsContainer.html(
                '<div class="postex-error">' + 
                postex_tracking.empty_tracking + 
                '</div>'
            );
            return;
        }
        
        // Show loading indicator
        resultsContainer.html(
            '<div class="postex-loading">' + 
            (postex_tracking.loading_text || 'Tracking your order...') + 
            '</div>'
        ).show();
        
        // Make AJAX request
        $.post(ajaxurl, {
            action: 'postex_track_order',
            tracking_number: trackingNumber,
            nonce: postex_tracking.nonce
        }, function(response) {
            console.log('Response received:', response);
            
            if (response.success && response.data && response.data.tracking_info) {
                displayTrackingInfo(response.data.tracking_info);
            } else {
                var errorMessage = response.data && response.data.message 
                    ? response.data.message 
                    : postex_tracking.error_message;
                    
                resultsContainer.html(
                    '<div class="postex-error">' + 
                    errorMessage + 
                    '</div>'
                );
            }
        }).fail(function(xhr, status, error) {
            console.error('AJAX error:', status, error);
            resultsContainer.html(
                '<div class="postex-error">' + 
                postex_tracking.error_message + 
                '</div>'
            );
        });
    }
    
    function displayTrackingInfo(trackingInfo) {
        // Implementation of the display function
        var resultsContainer = $('#postex-tracking-results');
        
        if (!trackingInfo) {
            resultsContainer.html(
                '<div class="postex-error">' + 
                'No tracking information available for this number.' + 
                '</div>'
            );
            return;
        }
        
        // Build HTML for tracking info
        var html = '<div class="postex-tracking-result">';
        
        // Header with order reference and status
        html += '<div class="postex-tracking-header">';
        html += '<h3>Order #' + (trackingInfo.order_reference || 'N/A') + '</h3>';
        html += '<div class="postex-status-badge ' + (trackingInfo.status_class || '') + '">' + trackingInfo.current_status + '</div>';
        html += '</div>';
        
        // Order summary
        html += '<div class="postex-tracking-summary">';
        
        html += '<div class="postex-tracking-detail">';
        html += '<span class="label">Tracking Number:</span>';
        html += '<span class="value">' + trackingInfo.tracking_number + '</span>';
        html += '</div>';
        
        if (trackingInfo.order_date) {
            html += '<div class="postex-tracking-detail">';
            html += '<span class="label">Order Date:</span>';
            html += '<span class="value">' + trackingInfo.order_date + '</span>';
            html += '</div>';
        }
        
        html += '<div class="postex-tracking-detail">';
        html += '<span class="label">Amount:</span>';
        html += '<span class="value">' + trackingInfo.amount + ' PKR</span>';
        html += '</div>';
        
        html += '</div>'; // End summary
        
        // Tracking history
        if (trackingInfo.tracking_history && trackingInfo.tracking_history.length > 0) {
            html += '<div class="postex-tracking-timeline">';
            html += '<h4>Tracking History</h4>';
            html += '<ul class="postex-timeline">';
            
            // Loop through tracking history events
            trackingInfo.tracking_history.forEach(function(item) {
                html += '<li class="postex-timeline-item">';
                html += '<div class="postex-timeline-marker"></div>';
                html += '<div class="postex-timeline-content">';
                html += '<h5>' + item.status + '</h5>';
                html += '<p class="postex-timeline-date">' + item.date + '</p>';
                html += '</div>';
                html += '</li>';
            });
            
            html += '</ul>';
            html += '</div>';
        }
        
        // Shipping details
        html += '<div class="postex-shipping-details">';
        html += '<h4>Shipping Details</h4>';
        html += '<div class="postex-shipping-info">';
        
        html += '<div class="postex-shipping-detail">';
        html += '<span class="label">Recipient:</span>';
        html += '<span class="value">' + trackingInfo.customer_name + '</span>';
        html += '</div>';
        
        html += '<div class="postex-shipping-detail">';
        html += '<span class="label">Phone:</span>';
        html += '<span class="value">' + trackingInfo.customer_phone + '</span>';
        html += '</div>';
        
        html += '<div class="postex-shipping-detail">';
        html += '<span class="label">Address:</span>';
        html += '<span class="value">' + trackingInfo.delivery_address + '</span>';
        html += '</div>';
        
        if (trackingInfo.city) {
            html += '<div class="postex-shipping-detail">';
            html += '<span class="label">City:</span>';
            html += '<span class="value">' + trackingInfo.city + '</span>';
            html += '</div>';
        }
        
        html += '</div>'; // End shipping info
        html += '</div>'; // End shipping details
        
        html += '</div>'; // End tracking result
        
        // Update the container with tracking info
        resultsContainer.html(html);
    }
});