<?php
/**
 * Plugin Name: PostEx Order Tracking
 * Plugin URI: https://yourwebsite.com/plugins/postex-tracking
 * Description: Integrates with PostEx API to allow customers to track their orders
 * Version: 1.0.0
 * Author: Mateen
 * Author URI: https://yourwebsite.com
 * Text Domain: postex-tracking
 * Domain Path: /languages
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('POSTEX_TRACKING_VERSION', '1.0.0');
define('POSTEX_TRACKING_PATH', plugin_dir_path(__FILE__));
define('POSTEX_TRACKING_URL', plugin_dir_url(__FILE__));
define('POSTEX_TRACKING_BASENAME', plugin_basename(__FILE__));

// Include required files
require_once POSTEX_TRACKING_PATH . 'includes/class-api.php';

/**
 * Main plugin class.
 */
class PostEx_Order_Tracking {
    
    /**
     * Singleton instance
     */
    private static $instance = null;
    
    /**
     * API instance
     */
    public $api = null;
    
    /**
     * Get singleton instance
     */
    public static function get_instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Constructor
     */
    // Initialize plugin
private function __construct() {
    // Get API settings
    $this->api = new PostEx_API();
    
    // Register activation hook
    register_activation_hook(__FILE__, array($this, 'activate'));
    
    // Initialize plugin
    add_action('init', array($this, 'init'));
    
    // Add admin menu
    add_action('admin_menu', array($this, 'add_admin_menu'));
    
    // Register settings
    add_action('admin_init', array($this, 'register_settings'));
    
    // Add shortcode
    add_shortcode('postex_tracking_form', array($this, 'tracking_form_shortcode'));
    
    // Register AJAX handler for tracking
    add_action('wp_ajax_postex_track_order', array($this, 'ajax_track_order'));
    add_action('wp_ajax_nopriv_postex_track_order', array($this, 'ajax_track_order'));
    
    // Enqueue scripts and styles
    add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
}
    
    /**
     * Plugin activation
     */
    public function activate() {
        // Create default settings
        if (!get_option('postex_api_token')) {
            add_option('postex_api_token', '');
        }
    }
    
    /**
     * Initialize plugin
     */
    public function init() {
        // Load text domain for translations
        load_plugin_textdomain('postex-tracking', false, dirname(POSTEX_TRACKING_BASENAME) . '/languages');
    }
    
    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_options_page(
            __('PostEx Order Tracking', 'postex-tracking'),
            __('PostEx Tracking', 'postex-tracking'),
            'manage_options',
            'postex-tracking',
            array($this, 'admin_page')
        );
    }
    
    /**
     * Register settings
     */
    public function register_settings() {
        register_setting('postex_tracking_options', 'postex_api_token');
        
        add_settings_section(
            'postex_tracking_main',
            __('API Settings', 'postex-tracking'),
            array($this, 'settings_section_callback'),
            'postex-tracking'
        );
        
        add_settings_field(
            'postex_api_token',
            __('API Token', 'postex-tracking'),
            array($this, 'api_token_callback'),
            'postex-tracking',
            'postex_tracking_main'
        );
    }
    
    /**
     * Settings section callback
     */
    public function settings_section_callback() {
        echo '<p>' . __('Enter your PostEx API settings below:', 'postex-tracking') . '</p>';
    }
    
    /**
     * API token field callback
     */
    public function api_token_callback() {
        $api_token = get_option('postex_api_token');
        echo '<input type="text" name="postex_api_token" value="' . esc_attr($api_token) . '" size="40" class="regular-text" />';
        echo '<p class="description">' . __('Enter your PostEx API token. You can get this from your PostEx account.', 'postex-tracking') . '</p>';
    }
    
    /**
     * Admin page
     */
    public function admin_page() {
        if (!current_user_can('manage_options')) {
            return;
        }
        
        ?>
        <div class="wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
            
            <form action="options.php" method="post">
                <?php
                settings_fields('postex_tracking_options');
                do_settings_sections('postex-tracking');
                submit_button(__('Save Settings', 'postex-tracking'));
                ?>
            </form>
            
            <div class="postex-shortcode-info" style="margin-top: 30px; padding: 20px; background: #fff; border-left: 4px solid #2271b1;">
                <h2><?php _e('How to Use', 'postex-tracking'); ?></h2>
                <p><?php _e('Use the following shortcode to display the order tracking form on any page or post:', 'postex-tracking'); ?></p>
                <code>[postex_tracking_form]</code>
                
                <h3><?php _e('Customization Options', 'postex-tracking'); ?></h3>
                <p><?php _e('You can customize the form title and button text using the following attributes:', 'postex-tracking'); ?></p>
                <code>[postex_tracking_form title="Track Your Package" button_text="Find My Order"]</code>
                
                <div class="postex-test-api" style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #eee;">
                    <h3><?php _e('Test Your API Connection', 'postex-tracking'); ?></h3>
                    <p><?php _e('Click the button below to test your API connection:', 'postex-tracking'); ?></p>
                    <button type="button" id="postex-test-api" class="button button-secondary"><?php _e('Test Connection', 'postex-tracking'); ?></button>
                    <span id="postex-test-result" style="display: inline-block; margin-left: 10px;"></span>
                </div>
                
                <script type="text/javascript">
                    jQuery(document).ready(function($) {
                        $('#postex-test-api').on('click', function() {
                            var $button = $(this);
                            var $result = $('#postex-test-result');
                            
                            $button.prop('disabled', true);
                            $result.html('<?php _e('Testing connection...', 'postex-tracking'); ?>');
                            
                            $.ajax({
                                url: ajaxurl,
                                type: 'POST',
                                data: {
                                    action: 'postex_test_connection',
                                    nonce: '<?php echo wp_create_nonce('postex-test-connection'); ?>'
                                },
                                success: function(response) {
                                    if (response.success) {
                                        $result.html('<span style="color: green;">' + response.data.message + '</span>');
                                    } else {
                                        $result.html('<span style="color: red;">' + response.data.message + '</span>');
                                    }
                                },
                                error: function() {
                                    $result.html('<span style="color: red;"><?php _e('Error testing connection', 'postex-tracking'); ?></span>');
                                },
                                complete: function() {
                                    $button.prop('disabled', false);
                                }
                            });
                        });
                    });
                </script>
            </div>
        </div>
        <?php
    }
    
    /**
     * Add settings link to plugins page
     */
    public function add_settings_link($links) {
        $settings_link = '<a href="' . admin_url('options-general.php?page=postex-tracking') . '">' . __('Settings', 'postex-tracking') . '</a>';
        array_unshift($links, $settings_link);
        return $links;
    }
    
  /**
 * Enqueue scripts and styles
 */
public function enqueue_scripts() {
    // Only load on pages where our shortcode is used
    global $post;
    if (is_a($post, 'WP_Post') && has_shortcode($post->post_content, 'postex_tracking_form')) {
        wp_enqueue_style(
            'postex-tracking-style',
            POSTEX_TRACKING_URL . 'assets/css/tracking.css',
            array(),
            POSTEX_TRACKING_VERSION
        );
        
        wp_enqueue_script(
            'postex-tracking-script',
            POSTEX_TRACKING_URL . 'assets/js/tracking.js',
            array('jquery'),
            POSTEX_TRACKING_VERSION,
            true
        );
        
        wp_localize_script(
            'postex-tracking-script',
            'postex_tracking',
            array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('postex-tracking-nonce'),
                'error_message' => __('An error occurred. Please try again.', 'postex-tracking'),
                'empty_tracking' => __('Please enter a tracking number.', 'postex-tracking'),
                'loading_text' => __('Tracking your order...', 'postex-tracking'),
                'not_found_message' => __('RECORD NOT FOUND', 'postex-tracking')
            )
        );
    }
}
    
    /**
     * Tracking form shortcode
     */
    public function tracking_form_shortcode($atts) {
        $atts = shortcode_atts(
            array(
                'title' => __('Track Your Order', 'postex-tracking'),
                'button_text' => __('Track', 'postex-tracking'),
            ),
            $atts,
            'postex_tracking_form'
        );
        
        ob_start();
        ?>
        <div class="postex-tracking-container">
            <div class="postex-tracking-form">
                <h2><?php echo esc_html($atts['title']); ?></h2>
                
                <div class="form-group">
                    <label for="postex-tracking-number"><?php _e('Tracking Number', 'postex-tracking'); ?></label>
                    <input type="text" id="postex-tracking-number" placeholder="<?php _e('Enter your tracking number', 'postex-tracking'); ?>">
                </div>
                
                <button type="button" id="postex-track-button" class="button button-primary"><?php echo esc_html($atts['button_text']); ?></button>
            </div>
            
            <div id="postex-tracking-results" class="postex-tracking-results"></div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * AJAX handler for tracking orders
     */
    /**
 * AJAX handler for tracking orders
 */
public function ajax_track_order() {
    // Verify nonce
    if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'postex-tracking-nonce')) {
        wp_send_json_error(array(
            'message' => __('Security check failed.', 'postex-tracking')
        ));
    }
    
    // Get tracking number
    $tracking_number = isset($_POST['tracking_number']) ? sanitize_text_field($_POST['tracking_number']) : '';
    
    if (empty($tracking_number)) {
        wp_send_json_error(array(
            'message' => __('Please enter a tracking number.', 'postex-tracking')
        ));
    }
    
    // Get API token
    $api_token = get_option('postex_api_token');
    
    if (empty($api_token)) {
        wp_send_json_error(array(
            'message' => __('API token is not configured. Please contact the site administrator.', 'postex-tracking')
        ));
    }
    
    // Make API request
    $response = $this->api->get_tracking_info($tracking_number);
    
    if (is_wp_error($response)) {
        wp_send_json_error(array(
            'message' => $response->get_error_message()
        ));
    }
    
    // Format and return tracking info
    $tracking_info = $this->api->format_tracking_info($response);
    
    if (!$tracking_info) {
        wp_send_json_error(array(
            'message' => __('RECORD NOT FOUND', 'postex-tracking')
        ));
    }
    
    wp_send_json_success(array(
        'tracking_info' => $tracking_info
    ));
}
    
    /**
 * AJAX handler for testing API connection
 */
public function test_api_connection() {
    // Verify nonce
    if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'postex-test-connection')) {
        wp_send_json_error(array(
            'message' => __('Security check failed.', 'postex-tracking')
        ));
    }
    
    // Get API token
    $api_token = get_option('postex_api_token');
    
    if (empty($api_token)) {
        wp_send_json_error(array(
            'message' => __('API token is not configured.', 'postex-tracking')
        ));
        return;
    }
    
    try {
        // Test API connection by making a simple request
        $url = 'https://api.postex.pk/services/integration/api/order/v1/get-operational-city';
        
        $args = array(
            'headers' => array(
                'token' => $api_token,
                'Content-Type' => 'application/json'
            ),
            'timeout' => 30
        );
        
        // Make the request with detailed error handling
        $response = wp_remote_get($url, $args);
        
        if (is_wp_error($response)) {
            wp_send_json_error(array(
                'message' => 'WP Error: ' . $response->get_error_message()
            ));
            return;
        }
        
        $response_code = wp_remote_retrieve_response_code($response);
        $response_body = wp_remote_retrieve_body($response);
        
        if ($response_code !== 200) {
            wp_send_json_error(array(
                'message' => sprintf(__('API Error: HTTP %s - Response: %s', 'postex-tracking'), $response_code, $response_body)
            ));
            return;
        }
        
        $data = json_decode($response_body, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            wp_send_json_error(array(
                'message' => __('Error decoding API response: ' . json_last_error_msg(), 'postex-tracking')
            ));
            return;
        }
        
        if (!isset($data['statusCode']) || $data['statusCode'] !== '200') {
            $message = isset($data['statusMessage']) ? $data['statusMessage'] : __('Unknown error in API response', 'postex-tracking');
            wp_send_json_error(array(
                'message' => $message,
                'data' => $data
            ));
            return;
        }
        
        // Success!
        wp_send_json_success(array(
            'message' => __('Connection successful! API is working correctly.', 'postex-tracking'),
            'cities_count' => isset($data['dist']) && is_array($data['dist']) ? count($data['dist']) : 0
        ));
        
    } catch (Exception $e) {
        wp_send_json_error(array(
            'message' => 'Exception: ' . $e->getMessage()
        ));
    }
}
}

// Initialize the plugin
function postex_tracking_init() {
    return PostEx_Order_Tracking::get_instance();
}

// Add AJAX action for API connection test
add_action('wp_ajax_postex_test_connection', function() {
    $plugin = postex_tracking_init();
    $plugin->test_api_connection();
});

// Start the plugin
$GLOBALS['postex_tracking'] = postex_tracking_init();