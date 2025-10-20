<?php
/**
 * PostEx API Handler Class
 *
 * @package PostEx_Order_Tracking
 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

/**
 * PostEx_API class.
 * Handles all API communication with the PostEx services.
 */
class PostEx_API {

    /**
     * API base URL
     *
     * @var string
     */
    private $api_base_url = 'https://api.postex.pk/services/integration/api/order/v1';

    /**
     * API token
     *
     * @var string
     */
    private $api_token;

    /**
     * API endpoint constants
     */
    const ENDPOINT_TRACK_ORDER = '/track-order/';
    const ENDPOINT_OPERATIONAL_CITIES = '/get-operational-city';
    const ENDPOINT_ORDER_STATUSES = '/get-order-status';

    /**
     * HTTP timeout in seconds
     */
    const HTTP_TIMEOUT = 30;

    /**
     * Status class mapping for different order statuses
     *
     * @var array
     */
    private $status_classes = array(
        'Delivered' => 'status-delivered',
        'Out For Delivery' => 'status-transit',
        'Package on Root' => 'status-transit',
        'At PostEx Warehouse' => 'status-processing',
        'Returned' => 'status-returned',
        'Delivery Under Review' => 'status-problem',
        'Picked By PostEx' => 'status-picked-up',
        'Attempted' => 'status-attempted'
    );

    /**
     * Constructor
     */
    public function __construct() {
        $this->api_token = get_option('postex_api_token', '');
    }
    
    /**
     * Make a generic API request
     *
     * @param string $endpoint API endpoint (without base URL)
     * @param string $method HTTP method (GET or POST)
     * @param array  $body Request body for POST requests
     * @return array|WP_Error API response data or WP_Error on failure
     */
    private function make_api_request($endpoint, $method = 'GET', $body = array()) {
        if (empty($this->api_token)) {
            return new WP_Error(
                'postex_api_token_missing',
                __('API token is not configured', 'postex-tracking')
            );
        }

        $url = $this->api_base_url . $endpoint;

        $args = array(
            'headers' => array(
                'token' => $this->api_token,
                'Content-Type' => 'application/json'
            ),
            'timeout' => self::HTTP_TIMEOUT,
            'method' => strtoupper($method)
        );

        if (!empty($body) && $method === 'POST') {
            $args['body'] = wp_json_encode($body);
        }

        $response = wp_remote_request($url, $args);

        if (is_wp_error($response)) {
            $this->log_error('API request failed', array(
                'endpoint' => $endpoint,
                'error' => $response->get_error_message()
            ));
            return $response;
        }

        $response_code = wp_remote_retrieve_response_code($response);
        $response_body = wp_remote_retrieve_body($response);

        if ($response_code !== 200) {
            $error_message = sprintf(__('API Error: HTTP %s', 'postex-tracking'), $response_code);
            $this->log_error('API returned non-200 status', array(
                'endpoint' => $endpoint,
                'status_code' => $response_code,
                'response_body' => $response_body
            ));
            return new WP_Error('postex_api_error', $error_message);
        }

        $data = json_decode($response_body, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->log_error('JSON decode error', array(
                'endpoint' => $endpoint,
                'json_error' => json_last_error_msg()
            ));
            return new WP_Error(
                'postex_json_error',
                __('Error decoding API response', 'postex-tracking')
            );
        }

        if (!isset($data['statusCode']) || $data['statusCode'] !== '200') {
            $message = isset($data['statusMessage']) ? $data['statusMessage'] : __('Unknown error', 'postex-tracking');
            $this->log_error('API returned error status', array(
                'endpoint' => $endpoint,
                'status_code' => isset($data['statusCode']) ? $data['statusCode'] : 'unknown',
                'message' => $message
            ));
            return new WP_Error('postex_error', $message);
        }

        return $data;
    }

    /**
     * Get tracking information
     *
     * @param string $tracking_number Tracking number
     * @return array|WP_Error Tracking information or WP_Error on failure
     */
    public function get_tracking_info($tracking_number) {
        $tracking_number = sanitize_text_field($tracking_number);

        if (empty($tracking_number)) {
            return new WP_Error(
                'postex_invalid_tracking_number',
                __('Invalid tracking number provided', 'postex-tracking')
            );
        }

        $endpoint = self::ENDPOINT_TRACK_ORDER . urlencode($tracking_number);
        return $this->make_api_request($endpoint);
    }

    /**
     * Get operational cities
     *
     * @return array|WP_Error List of operational cities or WP_Error on failure
     */
    public function get_operational_cities() {
        return $this->make_api_request(self::ENDPOINT_OPERATIONAL_CITIES);
    }

    /**
     * Get order status options
     *
     * @return array|WP_Error Order status options or WP_Error on failure
     */
    public function get_order_statuses() {
        return $this->make_api_request(self::ENDPOINT_ORDER_STATUSES);
    }

    /**
     * Log error messages for debugging
     *
     * @param string $message Error message
     * @param array  $context Additional context data
     */
    private function log_error($message, $context = array()) {
        if (defined('WP_DEBUG') && WP_DEBUG === true) {
            error_log(sprintf(
                '[PostEx API] %s: %s',
                $message,
                wp_json_encode($context)
            ));
        }
    }
    
    /**
     * Format tracking information for display
     *
     * @param array $data Raw API response data
     * @return array|null Formatted tracking information or null on error
     */
    public function format_tracking_info($data) {
        if (!isset($data['dist'])) {
            return null;
        }

        $order_info = $data['dist'];
        $current_status = isset($order_info['transactionStatus']) ? $order_info['transactionStatus'] : 'Processing';
        $status_class = $this->get_status_class($current_status);
        
        // Format tracking history
        $tracking_history = array();
        if (isset($order_info['transactionStatusHistory']) && is_array($order_info['transactionStatusHistory'])) {
            foreach ($order_info['transactionStatusHistory'] as $status) {
                $tracking_history[] = array(
                    'status' => isset($status['transactionStatusMessage']) ? $status['transactionStatusMessage'] : '',
                    'code' => isset($status['transactionStatusMessageCode']) ? $status['transactionStatusMessageCode'] : '',
                    'date' => isset($status['date']) ? $this->format_date($status['date']) : ''
                );
            }
        }
        
        // Build tracking info array
        $tracking_info = array(
            'tracking_number' => isset($order_info['trackingNumber']) ? $order_info['trackingNumber'] : '',
            'order_reference' => isset($order_info['orderRefNumber']) ? $order_info['orderRefNumber'] : 'N/A',
            'customer_name' => isset($order_info['customerName']) ? $order_info['customerName'] : '',
            'customer_phone' => isset($order_info['customerPhone']) ? $order_info['customerPhone'] : '',
            'delivery_address' => isset($order_info['deliveryAddress']) ? $order_info['deliveryAddress'] : '',
            'city' => isset($order_info['cityName']) ? $order_info['cityName'] : '',
            'amount' => isset($order_info['invoicePayment']) ? $order_info['invoicePayment'] : '0',
            'order_date' => isset($order_info['transactionDate']) ? $this->format_date($order_info['transactionDate']) : '',
            'current_status' => $current_status,
            'status_class' => $status_class,
            'merchant_name' => isset($order_info['merchantName']) ? $order_info['merchantName'] : '',
            'tracking_history' => $tracking_history,
            'items' => isset($order_info['items']) ? $order_info['items'] : 0,
            'order_details' => isset($order_info['orderDetail']) ? $order_info['orderDetail'] : ''
        );
        
        return $tracking_info;
    }
    
    /**
     * Get status CSS class based on status text
     *
     * @param string $status_text Order status text
     * @return string CSS class for the status
     */
    private function get_status_class($status_text) {
        foreach ($this->status_classes as $status_keyword => $class) {
            if (stripos($status_text, $status_keyword) !== false) {
                return $class;
            }
        }
        return 'status-processing'; // Default status class
    }

    /**
     * Format date for display
     *
     * @param string $date_string Date string from API
     * @return string Formatted date
     */
    private function format_date($date_string) {
        if (empty($date_string)) {
            return '';
        }

        $timestamp = strtotime($date_string);
        if ($timestamp === false) {
            return $date_string; // Return original if parsing fails
        }

        return date_i18n(
            get_option('date_format') . ' ' . get_option('time_format'),
            $timestamp
        );
    }
}