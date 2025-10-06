<?php
/**
 * Plugin Name: Zelle Payment
 * Plugin URI: https://github.com/yourusername/wordpress-plugins
 * Description: A Zelle payment processor for WordPress and WooCommerce. Simple, reliable, and not overly complicated payment gateway integration.
 * Version: 1.0.0
 * Author: Your Name
 * Author URI: https://yourwebsite.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: zelle-payment
 * Domain Path: /languages
 * 
 * Based on Reddit request: "A Zelle payment processor for WordPress would be a huge hit."
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Check if WooCommerce is active
if (!in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) {
    add_action('admin_notices', function() {
        echo '<div class="notice notice-error"><p><strong>Zelle Payment</strong> requires WooCommerce to be installed and active.</p></div>';
    });
    return;
}

// Define plugin constants
define('ZP_PLUGIN_URL', plugin_dir_url(__FILE__));
define('ZP_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('ZP_VERSION', '1.0.0');

/**
 * Main Zelle Payment Plugin Class
 */
class ZellePayment {
    
    private $gateway_id = 'zelle_payment';
    private $gateway_title = 'Zelle Payment';
    private $gateway_description = 'Pay securely with Zelle';
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('init', array($this, 'init'));
        add_action('plugins_loaded', array($this, 'init_gateway'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        
        // WooCommerce hooks
        add_filter('woocommerce_payment_gateways', array($this, 'add_gateway'));
        add_action('woocommerce_checkout_process', array($this, 'validate_checkout'));
        add_action('woocommerce_thankyou_' . $this->gateway_id, array($this, 'thankyou_page'));
        
        // AJAX handlers
        add_action('wp_ajax_zp_verify_payment', array($this, 'ajax_verify_payment'));
        add_action('wp_ajax_nopriv_zp_verify_payment', array($this, 'ajax_verify_payment'));
        add_action('wp_ajax_zp_send_payment_instructions', array($this, 'ajax_send_instructions'));
        add_action('wp_ajax_nopriv_zp_send_payment_instructions', array($this, 'ajax_send_instructions'));
    }
    
    /**
     * Initialize the plugin
     */
    public function init() {
        // Load text domain for translations
        load_plugin_textdomain('zelle-payment', false, dirname(plugin_basename(__FILE__)) . '/languages');
    }
    
    /**
     * Initialize payment gateway
     */
    public function init_gateway() {
        if (!class_exists('WC_Payment_Gateway')) {
            return;
        }
        
        // Include gateway class
        require_once ZP_PLUGIN_PATH . 'includes/class-zelle-gateway.php';
        
        // Register gateway
        add_filter('woocommerce_payment_gateways', array($this, 'add_gateway'));
    }
    
    /**
     * Add gateway to WooCommerce
     */
    public function add_gateway($gateways) {
        $gateways[] = 'WC_Gateway_Zelle_Payment';
        return $gateways;
    }
    
    /**
     * Enqueue frontend scripts
     */
    public function enqueue_scripts() {
        if (is_checkout() || is_order_received_page()) {
            wp_enqueue_style('zp-frontend-style', ZP_PLUGIN_URL . 'assets/frontend-style.css', array(), ZP_VERSION);
            wp_enqueue_script('zp-frontend-script', ZP_PLUGIN_URL . 'assets/frontend-script.js', array('jquery'), ZP_VERSION, true);
            
            wp_localize_script('zp-frontend-script', 'zp_ajax', array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('zp_nonce'),
                'strings' => array(
                    'verifying_payment' => __('Verifying payment...', 'zelle-payment'),
                    'payment_verified' => __('Payment verified!', 'zelle-payment'),
                    'payment_failed' => __('Payment verification failed.', 'zelle-payment'),
                    'instructions_sent' => __('Payment instructions sent to your email.', 'zelle-payment'),
                    'error' => __('An error occurred. Please try again.', 'zelle-payment')
                )
            ));
        }
    }
    
    /**
     * Enqueue admin scripts
     */
    public function enqueue_admin_scripts($hook) {
        if ($hook === 'woocommerce_page_wc-settings') {
            wp_enqueue_style('zp-admin-style', ZP_PLUGIN_URL . 'assets/admin-style.css', array(), ZP_VERSION);
            wp_enqueue_script('zp-admin-script', ZP_PLUGIN_URL . 'assets/admin-script.js', array('jquery'), ZP_VERSION, true);
        }
    }
    
    /**
     * Validate checkout
     */
    public function validate_checkout() {
        if (WC()->session->get('chosen_payment_method') === $this->gateway_id) {
            // Add any custom validation here
        }
    }
    
    /**
     * Thank you page
     */
    public function thankyou_page($order_id) {
        $order = wc_get_order($order_id);
        if (!$order) {
            return;
        }
        
        $zelle_email = get_option('zelle_payment_email');
        $zelle_name = get_option('zelle_payment_name');
        $order_total = $order->get_total();
        
        ?>
        <div class="zelle-payment-instructions">
            <h3><?php _e('Zelle Payment Instructions', 'zelle-payment'); ?></h3>
            <div class="zp-instructions-content">
                <div class="zp-payment-details">
                    <h4><?php _e('Payment Details', 'zelle-payment'); ?></h4>
                    <p><strong><?php _e('Amount:', 'zelle-payment'); ?></strong> <?php echo wc_price($order_total); ?></p>
                    <p><strong><?php _e('Zelle Email:', 'zelle-payment'); ?></strong> <?php echo esc_html($zelle_email); ?></p>
                    <?php if ($zelle_name): ?>
                        <p><strong><?php _e('Zelle Name:', 'zelle-payment'); ?></strong> <?php echo esc_html($zelle_name); ?></p>
                    <?php endif; ?>
                </div>
                
                <div class="zp-payment-steps">
                    <h4><?php _e('How to Pay with Zelle', 'zelle-payment'); ?></h4>
                    <ol>
                        <li><?php _e('Open your banking app or Zelle app', 'zelle-payment'); ?></li>
                        <li><?php _e('Select "Send Money" or "Pay Someone"', 'zelle-payment'); ?></li>
                        <li><?php printf(__('Enter the email: %s', 'zelle-payment'), $zelle_email); ?></li>
                        <li><?php printf(__('Enter the amount: %s', 'zelle-payment'), wc_price($order_total)); ?></li>
                        <li><?php _e('Add a note: Order #' . $order_id, 'zelle-payment'); ?></li>
                        <li><?php _e('Send the payment', 'zelle-payment'); ?></li>
                    </ol>
                </div>
                
                <div class="zp-payment-verification">
                    <h4><?php _e('Payment Verification', 'zelle-payment'); ?></h4>
                    <p><?php _e('After sending the payment, click the button below to verify your payment:', 'zelle-payment'); ?></p>
                    <button type="button" class="zp-verify-payment-btn" data-order-id="<?php echo $order_id; ?>">
                        <?php _e('Verify Payment', 'zelle-payment'); ?>
                    </button>
                    <div class="zp-verification-status" style="display: none;"></div>
                </div>
                
                <div class="zp-payment-help">
                    <h4><?php _e('Need Help?', 'zelle-payment'); ?></h4>
                    <p><?php _e('If you have any questions about this payment, please contact us:', 'zelle-payment'); ?></p>
                    <ul>
                        <li><?php _e('Email: support@yoursite.com', 'zelle-payment'); ?></li>
                        <li><?php _e('Phone: (555) 123-4567', 'zelle-payment'); ?></li>
                    </ul>
                </div>
            </div>
        </div>
        <?php
    }
    
    /**
     * AJAX handler for payment verification
     */
    public function ajax_verify_payment() {
        check_ajax_referer('zp_nonce', 'nonce');
        
        $order_id = intval($_POST['order_id']);
        $order = wc_get_order($order_id);
        
        if (!$order) {
            wp_send_json_error(__('Order not found.', 'zelle-payment'));
        }
        
        // Simulate payment verification
        // In a real implementation, you would integrate with Zelle's API
        $verification_result = $this->verify_payment_with_zelle($order);
        
        if ($verification_result['success']) {
            // Update order status
            $order->payment_complete();
            $order->add_order_note(__('Payment verified via Zelle.', 'zelle-payment'));
            
            wp_send_json_success(array(
                'message' => __('Payment verified successfully!', 'zelle-payment'),
                'redirect_url' => $order->get_checkout_order_received_url()
            ));
        } else {
            wp_send_json_error($verification_result['message']);
        }
    }
    
    /**
     * AJAX handler for sending payment instructions
     */
    public function ajax_send_instructions() {
        check_ajax_referer('zp_nonce', 'nonce');
        
        $order_id = intval($_POST['order_id']);
        $order = wc_get_order($order_id);
        
        if (!$order) {
            wp_send_json_error(__('Order not found.', 'zelle-payment'));
        }
        
        $customer_email = $order->get_billing_email();
        $zelle_email = get_option('zelle_payment_email');
        $zelle_name = get_option('zelle_payment_name');
        $order_total = $order->get_total();
        
        // Send email with payment instructions
        $subject = sprintf(__('Zelle Payment Instructions for Order #%s', 'zelle-payment'), $order_id);
        $message = $this->get_payment_instructions_email($order, $zelle_email, $zelle_name, $order_total);
        
        $sent = wp_mail($customer_email, $subject, $message);
        
        if ($sent) {
            wp_send_json_success(array(
                'message' => __('Payment instructions sent to your email.', 'zelle-payment')
            ));
        } else {
            wp_send_json_error(__('Failed to send email. Please try again.', 'zelle-payment'));
        }
    }
    
    /**
     * Verify payment with Zelle
     */
    private function verify_payment_with_zelle($order) {
        // This is a placeholder for Zelle API integration
        // In a real implementation, you would:
        // 1. Connect to Zelle's API
        // 2. Check for incoming payments
        // 3. Verify payment amount and details
        // 4. Return verification result
        
        $order_id = $order->get_id();
        $order_total = $order->get_total();
        
        // Simulate API call delay
        sleep(2);
        
        // For demo purposes, randomly succeed or fail
        $success = (rand(1, 10) > 2); // 80% success rate
        
        if ($success) {
            return array(
                'success' => true,
                'message' => __('Payment verified successfully!', 'zelle-payment'),
                'transaction_id' => 'ZP' . time() . rand(1000, 9999)
            );
        } else {
            return array(
                'success' => false,
                'message' => __('Payment not found. Please ensure you have sent the payment and try again.', 'zelle-payment')
            );
        }
    }
    
    /**
     * Get payment instructions email content
     */
    private function get_payment_instructions_email($order, $zelle_email, $zelle_name, $order_total) {
        $order_id = $order->get_id();
        $customer_name = $order->get_billing_first_name() . ' ' . $order->get_billing_last_name();
        
        $message = sprintf(__('Hello %s,', 'zelle-payment'), $customer_name) . "\n\n";
        $message .= sprintf(__('Thank you for your order #%s. Please complete your payment using Zelle.', 'zelle-payment'), $order_id) . "\n\n";
        $message .= __('Payment Details:', 'zelle-payment') . "\n";
        $message .= sprintf(__('Amount: %s', 'zelle-payment'), wc_price($order_total)) . "\n";
        $message .= sprintf(__('Zelle Email: %s', 'zelle-payment'), $zelle_email) . "\n";
        if ($zelle_name) {
            $message .= sprintf(__('Zelle Name: %s', 'zelle-payment'), $zelle_name) . "\n";
        }
        $message .= "\n";
        $message .= __('How to Pay:', 'zelle-payment') . "\n";
        $message .= __('1. Open your banking app or Zelle app', 'zelle-payment') . "\n";
        $message .= __('2. Select "Send Money" or "Pay Someone"', 'zelle-payment') . "\n";
        $message .= sprintf(__('3. Enter the email: %s', 'zelle-payment'), $zelle_email) . "\n";
        $message .= sprintf(__('4. Enter the amount: %s', 'zelle-payment'), wc_price($order_total)) . "\n";
        $message .= sprintf(__('5. Add a note: Order #%s', 'zelle-payment'), $order_id) . "\n";
        $message .= __('6. Send the payment', 'zelle-payment') . "\n\n";
        $message .= __('After sending the payment, please return to your order page to verify the payment.', 'zelle-payment') . "\n\n";
        $message .= __('Thank you for your business!', 'zelle-payment') . "\n";
        $message .= get_bloginfo('name');
        
        return $message;
    }
}

// Initialize the plugin
new ZellePayment();
