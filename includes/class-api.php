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
     * Constructor
     */
    public function __construct() {
        $this->api_token = get_option('postex_api_token', '');
    }
    
    /**
     * Get tracking information
     *
     * @param string $tracking_number Tracking number
     * @return array|WP_Error Tracking information or WP_Error on failure
     */
    public function get_tracking_info($tracking_number) {
        if (empty($this->api_token)) {
            return new WP_Error(
                'postex_api_token_missing',
                __('API token is not configured', 'postex-tracking')
            );
        }
        
        $tracking_number = sanitize_text_field($tracking_number);
        
        $url = $this->api_base_url . '/track-order/' . urlencode($tracking_number);
        
        $args = array(
            'headers' => array(
                'token' => $this->api_token,
                'Content-Type' => 'application/json'
            ),
            'timeout' => 30
        );
        
        $response = wp_remote_get($url, $args);
        
        if (is_wp_error($response)) {
            return $response;
        }
        
        $response_code = wp_remote_retrieve_response_code($response);
        $response_body = wp_remote_retrieve_body($response);
        
        if ($response_code !== 200) {
            return new WP_Error(
                'postex_api_error',
                sprintf(__('API Error: %s', 'postex-tracking'), $response_code)
            );
        }
        
        $data = json_decode($response_body, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            return new WP_Error(
                'postex_json_error',
                __('Error decoding API response', 'postex-tracking')
            );
        }
        
        if (!isset($data['statusCode']) || $data['statusCode'] !== '200') {
            $message = isset($data['statusMessage']) ? $data['statusMessage'] : __('Unknown error', 'postex-tracking');
            return new WP_Error(
                'postex_error',
                $message
            );
        }
        
        return $data;
    }
    
    /**
     * Get operational cities
     *
     * @return array|WP_Error List of operational cities or WP_Error on failure
     */
    public function get_operational_cities() {
        if (empty($this->api_token)) {
            return new WP_Error(
                'postex_api_token_missing',
                __('API token is not configured', 'postex-tracking')
            );
        }
        
        $url = $this->api_base_url . '/get-operational-city';
        
        $args = array(
            'headers' => array(
                'token' => $this->api_token,
                'Content-Type' => 'application/json'
            ),
            'timeout' => 30
        );
        
        $response = wp_remote_get($url, $args);
        
        if (is_wp_error($response)) {
            return $response;
        }
        
        $response_code = wp_remote_retrieve_response_code($response);
        $response_body = wp_remote_retrieve_body($response);
        
        if ($response_code !== 200) {
            return new WP_Error(
                'postex_api_error',
                sprintf(__('API Error: %s', 'postex-tracking'), $response_code)
            );
        }
        
        $data = json_decode($response_body, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            return new WP_Error(
                'postex_json_error',
                __('Error decoding API response', 'postex-tracking')
            );
        }
        
        if (!isset($data['statusCode']) || $data['statusCode'] !== '200') {
            $message = isset($data['statusMessage']) ? $data['statusMessage'] : __('Unknown error', 'postex-tracking');
            return new WP_Error(
                'postex_error',
                $message
            );
        }
        
        return $data;
    }
    
    /**
     * Get order status options
     *
     * @return array|WP_Error Order status options or WP_Error on failure
     */
    public function get_order_statuses() {
        if (empty($this->api_token)) {
            return new WP_Error(
                'postex_api_token_missing',
                __('API token is not configured', 'postex-tracking')
            );
        }
        
        $url = $this->api_base_url . '/get-order-status';
        
        $args = array(
            'headers' => array(
                'token' => $this->api_token,
                'Content-Type' => 'application/json'
            ),
            'timeout' => 30
        );
        
        $response = wp_remote_get($url, $args);
        
        if (is_wp_error($response)) {
            return $response;
        }
        
        $response_code = wp_remote_retrieve_response_code($response);
        $response_body = wp_remote_retrieve_body($response);
        
        if ($response_code !== 200) {
            return new WP_Error(
                'postex_api_error',
                sprintf(__('API Error: %s', 'postex-tracking'), $response_code)
            );
        }
        
        $data = json_decode($response_body, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            return new WP_Error(
                'postex_json_error',
                __('Error decoding API response', 'postex-tracking')
            );
        }
        
        return $data;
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
        
        // Status mapping
        $status_classes = array(
            'Delivered' => 'status-delivered',
            'Out For Delivery' => 'status-transit',
            'Package on Root' => 'status-transit',
            'At PostEx Warehouse' => 'status-processing',
            'Returned' => 'status-returned',
            'Delivery Under Review' => 'status-problem',
            'Picked By PostEx' => 'status-picked-up',
            'Attempted' => 'status-attempted'
        );
        
        $current_status = isset($order_info['transactionStatus']) ? $order_info['transactionStatus'] : 'Processing';
        $status_class = 'status-processing';
        
        foreach ($status_classes as $status_text => $class) {
            if (stripos($current_status, $status_text) !== false) {
                $status_class = $class;
                break;
            }
        }
        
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
     * Format date for display
     *
     * @param string $date_string Date string from API
     * @return string Formatted date
     */
    private function format_date($date_string) {
        if (empty($date_string)) {
            return '';
        }
        
        $date = strtotime($date_string);
        return date_i18n(get_option('date_format') . ' ' . get_option('time_format'), $date);
    }
}