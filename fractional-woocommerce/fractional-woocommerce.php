<?php
/**
 * Plugin Name: Fractional WooCommerce
 * Plugin URI: https://github.com/yourusername/wordpress-plugins
 * Description: Enable fractional quantities in WooCommerce composite products. Let customers order 1.5 of an item within composite products with full control over order quantities.
 * Version: 1.0.0
 * Author: Your Name
 * Author URI: https://yourwebsite.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: fractional-woocommerce
 * Domain Path: /languages
 * 
 * Based on Reddit request: "Like woo composite products but be able to totally control order quantity, i.e. let someone order 1.5 of an item within composite products!"
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Check if WooCommerce is active
if (!in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) {
    add_action('admin_notices', function() {
        echo '<div class="notice notice-error"><p><strong>Fractional WooCommerce</strong> requires WooCommerce to be installed and active.</p></div>';
    });
    return;
}

// Define plugin constants
define('FW_PLUGIN_URL', plugin_dir_url(__FILE__));
define('FW_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('FW_VERSION', '1.0.0');

/**
 * Main Fractional WooCommerce Plugin Class
 */
class FractionalWooCommerce {
    
    private $decimal_places = 2;
    private $min_quantity = 0.01;
    private $max_quantity = 999.99;
    private $step_quantity = 0.01;
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('init', array($this, 'init'));
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_frontend_scripts'));
        
        // WooCommerce hooks
        add_action('woocommerce_product_options_general_product_data', array($this, 'add_product_options'));
        add_action('woocommerce_process_product_meta', array($this, 'save_product_options'));
        add_filter('woocommerce_quantity_input_args', array($this, 'modify_quantity_input_args'), 10, 2);
        add_filter('woocommerce_cart_item_quantity', array($this, 'modify_cart_quantity_input'), 10, 3);
        add_filter('woocommerce_available_variation', array($this, 'modify_variation_quantity_input'), 10, 3);
        add_filter('woocommerce_add_to_cart_validation', array($this, 'validate_fractional_quantity'), 10, 5);
        add_filter('woocommerce_update_cart_validation', array($this, 'validate_cart_update'), 10, 4);
        
        // Composite products support
        add_filter('woocommerce_composite_product_quantity_input_args', array($this, 'modify_composite_quantity_input'), 10, 3);
        add_filter('woocommerce_composite_product_add_to_cart_validation', array($this, 'validate_composite_quantity'), 10, 4);
        
        // AJAX handlers
        add_action('wp_ajax_fw_get_product_settings', array($this, 'ajax_get_product_settings'));
        add_action('wp_ajax_fw_validate_quantity', array($this, 'ajax_validate_quantity'));
    }
    
    /**
     * Initialize the plugin
     */
    public function init() {
        // Load text domain for translations
        load_plugin_textdomain('fractional-woocommerce', false, dirname(plugin_basename(__FILE__)) . '/languages');
        
        // Load settings
        $this->load_settings();
    }
    
    /**
     * Load plugin settings
     */
    private function load_settings() {
        $this->decimal_places = get_option('fw_decimal_places', 2);
        $this->min_quantity = get_option('fw_min_quantity', 0.01);
        $this->max_quantity = get_option('fw_max_quantity', 999.99);
        $this->step_quantity = get_option('fw_step_quantity', 0.01);
    }
    
    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_submenu_page(
            'woocommerce',
            __('Fractional Quantities', 'fractional-woocommerce'),
            __('Fractional Quantities', 'fractional-woocommerce'),
            'manage_woocommerce',
            'fractional-woocommerce',
            array($this, 'admin_page')
        );
    }
    
    /**
     * Enqueue admin scripts and styles
     */
    public function enqueue_admin_scripts($hook) {
        if ($hook !== 'woocommerce_page_fractional-woocommerce') {
            return;
        }
        
        wp_enqueue_style('fw-admin-style', FW_PLUGIN_URL . 'assets/admin-style.css', array(), FW_VERSION);
        wp_enqueue_script('fw-admin-script', FW_PLUGIN_URL . 'assets/admin-script.js', array('jquery'), FW_VERSION, true);
    }
    
    /**
     * Enqueue frontend scripts
     */
    public function enqueue_frontend_scripts() {
        if (is_woocommerce() || is_cart() || is_checkout()) {
            wp_enqueue_style('fw-frontend-style', FW_PLUGIN_URL . 'assets/frontend-style.css', array(), FW_VERSION);
            wp_enqueue_script('fw-frontend-script', FW_PLUGIN_URL . 'assets/frontend-script.js', array('jquery'), FW_VERSION, true);
            
            wp_localize_script('fw-frontend-script', 'fw_ajax', array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('fw_nonce'),
                'decimal_places' => $this->decimal_places,
                'min_quantity' => $this->min_quantity,
                'max_quantity' => $this->max_quantity,
                'step_quantity' => $this->step_quantity,
                'strings' => array(
                    'invalid_quantity' => __('Please enter a valid quantity.', 'fractional-woocommerce'),
                    'min_quantity_error' => __('Minimum quantity is %s.', 'fractional-woocommerce'),
                    'max_quantity_error' => __('Maximum quantity is %s.', 'fractional-woocommerce'),
                    'step_quantity_error' => __('Quantity must be in increments of %s.', 'fractional-woocommerce')
                )
            ));
        }
    }
    
    /**
     * Add product options
     */
    public function add_product_options() {
        global $post;
        
        $enable_fractional = get_post_meta($post->ID, '_enable_fractional_quantity', true);
        $min_quantity = get_post_meta($post->ID, '_fractional_min_quantity', true);
        $max_quantity = get_post_meta($post->ID, '_fractional_max_quantity', true);
        $step_quantity = get_post_meta($post->ID, '_fractional_step_quantity', true);
        
        echo '<div class="options_group">';
        echo '<h3>' . __('Fractional Quantities', 'fractional-woocommerce') . '</h3>';
        
        woocommerce_wp_checkbox(array(
            'id' => '_enable_fractional_quantity',
            'label' => __('Enable Fractional Quantities', 'fractional-woocommerce'),
            'description' => __('Allow customers to order fractional quantities of this product.', 'fractional-woocommerce'),
            'value' => $enable_fractional ? 'yes' : 'no'
        ));
        
        woocommerce_wp_text_input(array(
            'id' => '_fractional_min_quantity',
            'label' => __('Minimum Quantity', 'fractional-woocommerce'),
            'description' => __('Minimum quantity that can be ordered (e.g., 0.5).', 'fractional-woocommerce'),
            'value' => $min_quantity ?: $this->min_quantity,
            'type' => 'number',
            'custom_attributes' => array(
                'step' => '0.01',
                'min' => '0'
            )
        ));
        
        woocommerce_wp_text_input(array(
            'id' => '_fractional_max_quantity',
            'label' => __('Maximum Quantity', 'fractional-woocommerce'),
            'description' => __('Maximum quantity that can be ordered (e.g., 100.5).', 'fractional-woocommerce'),
            'value' => $max_quantity ?: $this->max_quantity,
            'type' => 'number',
            'custom_attributes' => array(
                'step' => '0.01',
                'min' => '0'
            )
        ));
        
        woocommerce_wp_text_input(array(
            'id' => '_fractional_step_quantity',
            'label' => __('Step Quantity', 'fractional-woocommerce'),
            'description' => __('Quantity increment (e.g., 0.25 for quarters).', 'fractional-woocommerce'),
            'value' => $step_quantity ?: $this->step_quantity,
            'type' => 'number',
            'custom_attributes' => array(
                'step' => '0.01',
                'min' => '0.01'
            )
        ));
        
        echo '</div>';
    }
    
    /**
     * Save product options
     */
    public function save_product_options($post_id) {
        $enable_fractional = isset($_POST['_enable_fractional_quantity']) ? 'yes' : 'no';
        $min_quantity = floatval($_POST['_fractional_min_quantity']);
        $max_quantity = floatval($_POST['_fractional_max_quantity']);
        $step_quantity = floatval($_POST['_fractional_step_quantity']);
        
        update_post_meta($post_id, '_enable_fractional_quantity', $enable_fractional);
        update_post_meta($post_id, '_fractional_min_quantity', $min_quantity);
        update_post_meta($post_id, '_fractional_max_quantity', $max_quantity);
        update_post_meta($post_id, '_fractional_step_quantity', $step_quantity);
    }
    
    /**
     * Modify quantity input args
     */
    public function modify_quantity_input_args($args, $product) {
        if (!$this->is_fractional_enabled($product)) {
            return $args;
        }
        
        $product_settings = $this->get_product_settings($product);
        
        $args['min_value'] = $product_settings['min_quantity'];
        $args['max_value'] = $product_settings['max_quantity'];
        $args['step'] = $product_settings['step_quantity'];
        $args['inputmode'] = 'decimal';
        
        return $args;
    }
    
    /**
     * Modify cart quantity input
     */
    public function modify_cart_quantity_input($product_quantity, $cart_item_key, $cart_item) {
        $product = $cart_item['data'];
        
        if (!$this->is_fractional_enabled($product)) {
            return $product_quantity;
        }
        
        $product_settings = $this->get_product_settings($product);
        
        $product_quantity = woocommerce_quantity_input(array(
            'input_name' => "cart[{$cart_item_key}][qty]",
            'input_value' => $cart_item['quantity'],
            'max_value' => $product_settings['max_quantity'],
            'min_value' => $product_settings['min_quantity'],
            'step' => $product_settings['step_quantity'],
            'inputmode' => 'decimal'
        ), $product, false);
        
        return $product_quantity;
    }
    
    /**
     * Modify variation quantity input
     */
    public function modify_variation_quantity_input($args, $product, $variation) {
        if (!$this->is_fractional_enabled($variation)) {
            return $args;
        }
        
        $product_settings = $this->get_product_settings($variation);
        
        $args['min_qty'] = $product_settings['min_quantity'];
        $args['max_qty'] = $product_settings['max_quantity'];
        $args['step'] = $product_settings['step_quantity'];
        $args['inputmode'] = 'decimal';
        
        return $args;
    }
    
    /**
     * Modify composite quantity input
     */
    public function modify_composite_quantity_input($args, $product, $component_id) {
        if (!$this->is_fractional_enabled($product)) {
            return $args;
        }
        
        $product_settings = $this->get_product_settings($product);
        
        $args['min_value'] = $product_settings['min_quantity'];
        $args['max_value'] = $product_settings['max_quantity'];
        $args['step'] = $product_settings['step_quantity'];
        $args['inputmode'] = 'decimal';
        
        return $args;
    }
    
    /**
     * Validate fractional quantity
     */
    public function validate_fractional_quantity($passed, $product_id, $quantity, $variation_id = 0, $cart_item_data = array()) {
        $product = $variation_id ? wc_get_product($variation_id) : wc_get_product($product_id);
        
        if (!$this->is_fractional_enabled($product)) {
            return $passed;
        }
        
        $product_settings = $this->get_product_settings($product);
        
        // Validate minimum quantity
        if ($quantity < $product_settings['min_quantity']) {
            wc_add_notice(sprintf(
                __('Minimum quantity for %s is %s.', 'fractional-woocommerce'),
                $product->get_name(),
                $product_settings['min_quantity']
            ), 'error');
            return false;
        }
        
        // Validate maximum quantity
        if ($quantity > $product_settings['max_quantity']) {
            wc_add_notice(sprintf(
                __('Maximum quantity for %s is %s.', 'fractional-woocommerce'),
                $product->get_name(),
                $product_settings['max_quantity']
            ), 'error');
            return false;
        }
        
        // Validate step quantity
        $remainder = fmod($quantity, $product_settings['step_quantity']);
        if ($remainder > 0.0001) { // Account for floating point precision
            wc_add_notice(sprintf(
                __('Quantity for %s must be in increments of %s.', 'fractional-woocommerce'),
                $product->get_name(),
                $product_settings['step_quantity']
            ), 'error');
            return false;
        }
        
        return $passed;
    }
    
    /**
     * Validate cart update
     */
    public function validate_cart_update($passed, $cart_item_key, $cart_item, $quantity) {
        $product = $cart_item['data'];
        
        if (!$this->is_fractional_enabled($product)) {
            return $passed;
        }
        
        $product_settings = $this->get_product_settings($product);
        
        // Validate minimum quantity
        if ($quantity < $product_settings['min_quantity']) {
            wc_add_notice(sprintf(
                __('Minimum quantity for %s is %s.', 'fractional-woocommerce'),
                $product->get_name(),
                $product_settings['min_quantity']
            ), 'error');
            return false;
        }
        
        // Validate maximum quantity
        if ($quantity > $product_settings['max_quantity']) {
            wc_add_notice(sprintf(
                __('Maximum quantity for %s is %s.', 'fractional-woocommerce'),
                $product->get_name(),
                $product_settings['max_quantity']
            ), 'error');
            return false;
        }
        
        // Validate step quantity
        $remainder = fmod($quantity, $product_settings['step_quantity']);
        if ($remainder > 0.0001) {
            wc_add_notice(sprintf(
                __('Quantity for %s must be in increments of %s.', 'fractional-woocommerce'),
                $product->get_name(),
                $product_settings['step_quantity']
            ), 'error');
            return false;
        }
        
        return $passed;
    }
    
    /**
     * Validate composite quantity
     */
    public function validate_composite_quantity($passed, $product_id, $quantity, $component_id) {
        $product = wc_get_product($product_id);
        
        if (!$this->is_fractional_enabled($product)) {
            return $passed;
        }
        
        $product_settings = $this->get_product_settings($product);
        
        // Validate minimum quantity
        if ($quantity < $product_settings['min_quantity']) {
            wc_add_notice(sprintf(
                __('Minimum quantity for %s is %s.', 'fractional-woocommerce'),
                $product->get_name(),
                $product_settings['min_quantity']
            ), 'error');
            return false;
        }
        
        // Validate maximum quantity
        if ($quantity > $product_settings['max_quantity']) {
            wc_add_notice(sprintf(
                __('Maximum quantity for %s is %s.', 'fractional-woocommerce'),
                $product->get_name(),
                $product_settings['max_quantity']
            ), 'error');
            return false;
        }
        
        // Validate step quantity
        $remainder = fmod($quantity, $product_settings['step_quantity']);
        if ($remainder > 0.0001) {
            wc_add_notice(sprintf(
                __('Quantity for %s must be in increments of %s.', 'fractional-woocommerce'),
                $product->get_name(),
                $product_settings['step_quantity']
            ), 'error');
            return false;
        }
        
        return $passed;
    }
    
    /**
     * Check if fractional quantities are enabled for a product
     */
    private function is_fractional_enabled($product) {
        if (!$product) {
            return false;
        }
        
        $enable_fractional = get_post_meta($product->get_id(), '_enable_fractional_quantity', true);
        return $enable_fractional === 'yes';
    }
    
    /**
     * Get product settings
     */
    private function get_product_settings($product) {
        $min_quantity = get_post_meta($product->get_id(), '_fractional_min_quantity', true);
        $max_quantity = get_post_meta($product->get_id(), '_fractional_max_quantity', true);
        $step_quantity = get_post_meta($product->get_id(), '_fractional_step_quantity', true);
        
        return array(
            'min_quantity' => $min_quantity ?: $this->min_quantity,
            'max_quantity' => $max_quantity ?: $this->max_quantity,
            'step_quantity' => $step_quantity ?: $this->step_quantity
        );
    }
    
    /**
     * Admin page content
     */
    public function admin_page() {
        // Handle form submission
        if (isset($_POST['save_settings']) && wp_verify_nonce($_POST['fw_nonce'], 'save_settings')) {
            $this->save_settings();
        }
        
        ?>
        <div class="wrap">
            <h1><?php _e('Fractional WooCommerce Settings', 'fractional-woocommerce'); ?></h1>
            <p><?php _e('Configure fractional quantity settings for WooCommerce products.', 'fractional-woocommerce'); ?></p>
            
            <div class="fw-dashboard">
                <!-- Global Settings -->
                <div class="fw-settings">
                    <h2><?php _e('Global Settings', 'fractional-woocommerce'); ?></h2>
                    <form method="post" action="">
                        <?php wp_nonce_field('save_settings', 'fw_nonce'); ?>
                        <table class="form-table">
                            <tr>
                                <th scope="row">
                                    <label for="decimal_places"><?php _e('Decimal Places', 'fractional-woocommerce'); ?></label>
                                </th>
                                <td>
                                    <input type="number" id="decimal_places" name="decimal_places" 
                                           value="<?php echo esc_attr($this->decimal_places); ?>" 
                                           min="1" max="4" step="1">
                                    <p class="description"><?php _e('Number of decimal places to display (1-4).', 'fractional-woocommerce'); ?></p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="min_quantity"><?php _e('Default Minimum Quantity', 'fractional-woocommerce'); ?></label>
                                </th>
                                <td>
                                    <input type="number" id="min_quantity" name="min_quantity" 
                                           value="<?php echo esc_attr($this->min_quantity); ?>" 
                                           step="0.01" min="0">
                                    <p class="description"><?php _e('Default minimum quantity for products.', 'fractional-woocommerce'); ?></p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="max_quantity"><?php _e('Default Maximum Quantity', 'fractional-woocommerce'); ?></label>
                                </th>
                                <td>
                                    <input type="number" id="max_quantity" name="max_quantity" 
                                           value="<?php echo esc_attr($this->max_quantity); ?>" 
                                           step="0.01" min="0">
                                    <p class="description"><?php _e('Default maximum quantity for products.', 'fractional-woocommerce'); ?></p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="step_quantity"><?php _e('Default Step Quantity', 'fractional-woocommerce'); ?></label>
                                </th>
                                <td>
                                    <input type="number" id="step_quantity" name="step_quantity" 
                                           value="<?php echo esc_attr($this->step_quantity); ?>" 
                                           step="0.01" min="0.01">
                                    <p class="description"><?php _e('Default quantity increment for products.', 'fractional-woocommerce'); ?></p>
                                </td>
                            </tr>
                        </table>
                        <?php submit_button(__('Save Settings', 'fractional-woocommerce'), 'primary', 'save_settings'); ?>
                    </form>
                </div>
                
                <!-- Product Statistics -->
                <div class="fw-stats">
                    <h2><?php _e('Product Statistics', 'fractional-woocommerce'); ?></h2>
                    <div class="fw-stats-grid">
                        <div class="fw-stat-card">
                            <h3><?php echo $this->get_fractional_products_count(); ?></h3>
                            <p><?php _e('Products with Fractional Quantities', 'fractional-woocommerce'); ?></p>
                        </div>
                        <div class="fw-stat-card">
                            <h3><?php echo $this->get_total_products_count(); ?></h3>
                            <p><?php _e('Total Products', 'fractional-woocommerce'); ?></p>
                        </div>
                        <div class="fw-stat-card">
                            <h3><?php echo $this->get_fractional_orders_count(); ?></h3>
                            <p><?php _e('Orders with Fractional Quantities', 'fractional-woocommerce'); ?></p>
                        </div>
                    </div>
                </div>
                
                <!-- Usage Examples -->
                <div class="fw-examples">
                    <h2><?php _e('Usage Examples', 'fractional-woocommerce'); ?></h2>
                    <div class="fw-examples-content">
                        <h3><?php _e('Common Use Cases', 'fractional-woocommerce'); ?></h3>
                        <ul>
                            <li><strong><?php _e('Weight-based Products:', 'fractional-woocommerce'); ?></strong> <?php _e('Allow customers to order 1.5 kg of coffee beans', 'fractional-woocommerce'); ?></li>
                            <li><strong><?php _e('Fabric by Length:', 'fractional-woocommerce'); ?></strong> <?php _e('Sell fabric by the meter (e.g., 2.5 meters)', 'fractional-woocommerce'); ?></li>
                            <li><strong><?php _e('Liquid Products:', 'fractional-woocommerce'); ?></strong> <?php _e('Sell liquids by the liter (e.g., 0.75 liters)', 'fractional-woocommerce'); ?></li>
                            <li><strong><?php _e('Bulk Materials:', 'fractional-woocommerce'); ?></strong> <?php _e('Sell materials by weight or volume', 'fractional-woocommerce'); ?></li>
                        </ul>
                        
                        <h3><?php _e('Step Quantity Examples', 'fractional-woocommerce'); ?></h3>
                        <ul>
                            <li><strong><?php _e('0.25:', 'fractional-woocommerce'); ?></strong> <?php _e('Quarter increments (0.25, 0.5, 0.75, 1.0)', 'fractional-woocommerce'); ?></li>
                            <li><strong><?php _e('0.5:', 'fractional-woocommerce'); ?></strong> <?php _e('Half increments (0.5, 1.0, 1.5, 2.0)', 'fractional-woocommerce'); ?></li>
                            <li><strong><?php _e('0.1:', 'fractional-woocommerce'); ?></strong> <?php _e('Tenth increments (0.1, 0.2, 0.3, 0.4)', 'fractional-woocommerce'); ?></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }
    
    /**
     * Save settings
     */
    private function save_settings() {
        $this->decimal_places = intval($_POST['decimal_places']);
        $this->min_quantity = floatval($_POST['min_quantity']);
        $this->max_quantity = floatval($_POST['max_quantity']);
        $this->step_quantity = floatval($_POST['step_quantity']);
        
        update_option('fw_decimal_places', $this->decimal_places);
        update_option('fw_min_quantity', $this->min_quantity);
        update_option('fw_max_quantity', $this->max_quantity);
        update_option('fw_step_quantity', $this->step_quantity);
        
        add_action('admin_notices', function() {
            echo '<div class="notice notice-success"><p>' . __('Settings saved successfully!', 'fractional-woocommerce') . '</p></div>';
        });
    }
    
    /**
     * Get fractional products count
     */
    private function get_fractional_products_count() {
        global $wpdb;
        
        $count = $wpdb->get_var("
            SELECT COUNT(*) 
            FROM {$wpdb->postmeta} 
            WHERE meta_key = '_enable_fractional_quantity' 
            AND meta_value = 'yes'
        ");
        
        return $count ?: 0;
    }
    
    /**
     * Get total products count
     */
    private function get_total_products_count() {
        $count = wp_count_posts('product');
        return $count->publish + $count->draft + $count->private;
    }
    
    /**
     * Get fractional orders count
     */
    private function get_fractional_orders_count() {
        global $wpdb;
        
        $count = $wpdb->get_var("
            SELECT COUNT(DISTINCT o.ID)
            FROM {$wpdb->posts} o
            INNER JOIN {$wpdb->prefix}woocommerce_order_items oi ON o.ID = oi.order_id
            INNER JOIN {$wpdb->prefix}woocommerce_order_itemmeta oim ON oi.order_item_id = oim.order_item_id
            WHERE o.post_type = 'shop_order'
            AND oim.meta_key = '_qty'
            AND oim.meta_value REGEXP '^[0-9]+\\.[0-9]+$'
        ");
        
        return $count ?: 0;
    }
    
    /**
     * AJAX handler for getting product settings
     */
    public function ajax_get_product_settings() {
        check_ajax_referer('fw_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_die(__('Insufficient permissions.', 'fractional-woocommerce'));
        }
        
        $product_id = intval($_POST['product_id']);
        $product = wc_get_product($product_id);
        
        if (!$product) {
            wp_send_json_error(__('Product not found.', 'fractional-woocommerce'));
        }
        
        $settings = $this->get_product_settings($product);
        $settings['enabled'] = $this->is_fractional_enabled($product);
        
        wp_send_json_success($settings);
    }
    
    /**
     * AJAX handler for validating quantity
     */
    public function ajax_validate_quantity() {
        check_ajax_referer('fw_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_die(__('Insufficient permissions.', 'fractional-woocommerce'));
        }
        
        $product_id = intval($_POST['product_id']);
        $quantity = floatval($_POST['quantity']);
        
        $product = wc_get_product($product_id);
        
        if (!$product) {
            wp_send_json_error(__('Product not found.', 'fractional-woocommerce'));
        }
        
        if (!$this->is_fractional_enabled($product)) {
            wp_send_json_success(array('valid' => true, 'message' => 'Fractional quantities not enabled'));
        }
        
        $product_settings = $this->get_product_settings($product);
        
        // Validate quantity
        if ($quantity < $product_settings['min_quantity']) {
            wp_send_json_error(sprintf(
                __('Minimum quantity is %s.', 'fractional-woocommerce'),
                $product_settings['min_quantity']
            ));
        }
        
        if ($quantity > $product_settings['max_quantity']) {
            wp_send_json_error(sprintf(
                __('Maximum quantity is %s.', 'fractional-woocommerce'),
                $product_settings['max_quantity']
            ));
        }
        
        $remainder = fmod($quantity, $product_settings['step_quantity']);
        if ($remainder > 0.0001) {
            wp_send_json_error(sprintf(
                __('Quantity must be in increments of %s.', 'fractional-woocommerce'),
                $product_settings['step_quantity']
            ));
        }
        
        wp_send_json_success(array('valid' => true, 'message' => 'Quantity is valid'));
    }
}

// Initialize the plugin
new FractionalWooCommerce();
