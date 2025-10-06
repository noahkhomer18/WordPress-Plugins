<?php
/**
 * Zelle Payment Gateway Class
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Zelle Payment Gateway
 */
class WC_Gateway_Zelle_Payment extends WC_Payment_Gateway {
    
    /**
     * Constructor
     */
    public function __construct() {
        $this->id = 'zelle_payment';
        $this->icon = ZP_PLUGIN_URL . 'assets/images/zelle-logo.png';
        $this->has_fields = false;
        $this->method_title = __('Zelle Payment', 'zelle-payment');
        $this->method_description = __('Accept payments via Zelle. Customers can pay using their banking app or Zelle app.', 'zelle-payment');
        
        // Load the settings
        $this->init_form_fields();
        $this->init_settings();
        
        // Define user set variables
        $this->title = $this->get_option('title');
        $this->description = $this->get_option('description');
        $this->enabled = $this->get_option('enabled');
        $this->zelle_email = $this->get_option('zelle_email');
        $this->zelle_name = $this->get_option('zelle_name');
        $this->instructions = $this->get_option('instructions');
        
        // Actions
        add_action('woocommerce_update_options_payment_gateways_' . $this->id, array($this, 'process_admin_options'));
        add_action('woocommerce_thankyou_' . $this->id, array($this, 'thankyou_page'));
    }
    
    /**
     * Initialize Gateway Settings Form Fields
     */
    public function init_form_fields() {
        $this->form_fields = array(
            'enabled' => array(
                'title' => __('Enable/Disable', 'zelle-payment'),
                'type' => 'checkbox',
                'label' => __('Enable Zelle Payment', 'zelle-payment'),
                'default' => 'yes'
            ),
            'title' => array(
                'title' => __('Title', 'zelle-payment'),
                'type' => 'text',
                'description' => __('This controls the title which the user sees during checkout.', 'zelle-payment'),
                'default' => __('Zelle Payment', 'zelle-payment'),
                'desc_tip' => true
            ),
            'description' => array(
                'title' => __('Description', 'zelle-payment'),
                'type' => 'textarea',
                'description' => __('This controls the description which the user sees during checkout.', 'zelle-payment'),
                'default' => __('Pay securely with Zelle using your banking app.', 'zelle-payment'),
                'desc_tip' => true
            ),
            'zelle_email' => array(
                'title' => __('Zelle Email', 'zelle-payment'),
                'type' => 'email',
                'description' => __('Enter the email address associated with your Zelle account.', 'zelle-payment'),
                'default' => '',
                'desc_tip' => true,
                'required' => true
            ),
            'zelle_name' => array(
                'title' => __('Zelle Name', 'zelle-payment'),
                'type' => 'text',
                'description' => __('Enter the name associated with your Zelle account (optional).', 'zelle-payment'),
                'default' => '',
                'desc_tip' => true
            ),
            'instructions' => array(
                'title' => __('Instructions', 'zelle-payment'),
                'type' => 'textarea',
                'description' => __('Instructions that will be added to the thank you page.', 'zelle-payment'),
                'default' => __('Please send your payment via Zelle to the email address provided. Include your order number in the payment note.', 'zelle-payment'),
                'desc_tip' => true
            ),
            'payment_verification' => array(
                'title' => __('Payment Verification', 'zelle-payment'),
                'type' => 'checkbox',
                'label' => __('Enable automatic payment verification', 'zelle-payment'),
                'description' => __('Allow customers to verify their payment after sending it.', 'zelle-payment'),
                'default' => 'yes',
                'desc_tip' => true
            ),
            'email_instructions' => array(
                'title' => __('Email Instructions', 'zelle-payment'),
                'type' => 'checkbox',
                'label' => __('Send payment instructions via email', 'zelle-payment'),
                'description' => __('Automatically send payment instructions to customers via email.', 'zelle-payment'),
                'default' => 'yes',
                'desc_tip' => true
            ),
            'order_status' => array(
                'title' => __('Order Status', 'zelle-payment'),
                'type' => 'select',
                'description' => __('Choose the order status after payment verification.', 'zelle-payment'),
                'default' => 'processing',
                'options' => array(
                    'processing' => __('Processing', 'zelle-payment'),
                    'completed' => __('Completed', 'zelle-payment'),
                    'on-hold' => __('On Hold', 'zelle-payment')
                ),
                'desc_tip' => true
            )
        );
    }
    
    /**
     * Process the payment and return the result
     */
    public function process_payment($order_id) {
        $order = wc_get_order($order_id);
        
        if (!$order) {
            return array(
                'result' => 'failure',
                'redirect' => wc_get_checkout_url()
            );
        }
        
        // Mark as on-hold (we're awaiting the payment)
        $order->update_status('on-hold', __('Awaiting Zelle payment', 'zelle-payment'));
        
        // Reduce stock levels
        $order->reduce_order_stock();
        
        // Remove cart
        WC()->cart->empty_cart();
        
        // Return thankyou redirect
        return array(
            'result' => 'success',
            'redirect' => $this->get_return_url($order)
        );
    }
    
    /**
     * Output for the order received page
     */
    public function thankyou_page($order_id) {
        $order = wc_get_order($order_id);
        if (!$order) {
            return;
        }
        
        $zelle_email = $this->zelle_email;
        $zelle_name = $this->zelle_name;
        $order_total = $order->get_total();
        
        ?>
        <div class="zelle-payment-instructions">
            <div class="zp-header">
                <h2><?php _e('Complete Your Payment', 'zelle-payment'); ?></h2>
                <p><?php _e('Please send your payment via Zelle to complete your order.', 'zelle-payment'); ?></p>
            </div>
            
            <div class="zp-payment-card">
                <div class="zp-payment-info">
                    <h3><?php _e('Payment Information', 'zelle-payment'); ?></h3>
                    <div class="zp-payment-details">
                        <div class="zp-detail-row">
                            <span class="zp-label"><?php _e('Order Number:', 'zelle-payment'); ?></span>
                            <span class="zp-value">#<?php echo $order_id; ?></span>
                        </div>
                        <div class="zp-detail-row">
                            <span class="zp-label"><?php _e('Amount:', 'zelle-payment'); ?></span>
                            <span class="zp-value zp-amount"><?php echo wc_price($order_total); ?></span>
                        </div>
                        <div class="zp-detail-row">
                            <span class="zp-label"><?php _e('Zelle Email:', 'zelle-payment'); ?></span>
                            <span class="zp-value zp-email"><?php echo esc_html($zelle_email); ?></span>
                        </div>
                        <?php if ($zelle_name): ?>
                            <div class="zp-detail-row">
                                <span class="zp-label"><?php _e('Zelle Name:', 'zelle-payment'); ?></span>
                                <span class="zp-value"><?php echo esc_html($zelle_name); ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="zp-instructions">
                    <h3><?php _e('How to Pay with Zelle', 'zelle-payment'); ?></h3>
                    <ol class="zp-steps">
                        <li><?php _e('Open your banking app or Zelle app', 'zelle-payment'); ?></li>
                        <li><?php _e('Select "Send Money" or "Pay Someone"', 'zelle-payment'); ?></li>
                        <li><?php printf(__('Enter the email: %s', 'zelle-payment'), '<strong>' . $zelle_email . '</strong>'); ?></li>
                        <li><?php printf(__('Enter the amount: %s', 'zelle-payment'), '<strong>' . wc_price($order_total) . '</strong>'); ?></li>
                        <li><?php printf(__('Add a note: Order #%s', 'zelle-payment'), $order_id); ?></li>
                        <li><?php _e('Send the payment', 'zelle-payment'); ?></li>
                    </ol>
                </div>
                
                <?php if ($this->get_option('payment_verification') === 'yes'): ?>
                    <div class="zp-verification">
                        <h3><?php _e('Verify Your Payment', 'zelle-payment'); ?></h3>
                        <p><?php _e('After sending the payment, click the button below to verify your payment:', 'zelle-payment'); ?></p>
                        <button type="button" class="zp-verify-payment-btn" data-order-id="<?php echo $order_id; ?>">
                            <span class="zp-btn-text"><?php _e('Verify Payment', 'zelle-payment'); ?></span>
                            <span class="zp-btn-loading" style="display: none;"><?php _e('Verifying...', 'zelle-payment'); ?></span>
                        </button>
                        <div class="zp-verification-status" style="display: none;"></div>
                    </div>
                <?php endif; ?>
                
                <?php if ($this->get_option('email_instructions') === 'yes'): ?>
                    <div class="zp-email-instructions">
                        <h3><?php _e('Need Help?', 'zelle-payment'); ?></h3>
                        <p><?php _e('We can send you detailed payment instructions via email:', 'zelle-payment'); ?></p>
                        <button type="button" class="zp-send-instructions-btn" data-order-id="<?php echo $order_id; ?>">
                            <span class="zp-btn-text"><?php _e('Send Instructions', 'zelle-payment'); ?></span>
                            <span class="zp-btn-loading" style="display: none;"><?php _e('Sending...', 'zelle-payment'); ?></span>
                        </button>
                        <div class="zp-email-status" style="display: none;"></div>
                    </div>
                <?php endif; ?>
                
                <div class="zp-help">
                    <h3><?php _e('Questions?', 'zelle-payment'); ?></h3>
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
     * Validate admin options
     */
    public function validate_zelle_email_field($key, $value) {
        if (empty($value)) {
            WC_Admin_Settings::add_error(__('Zelle email is required.', 'zelle-payment'));
            return $value;
        }
        
        if (!is_email($value)) {
            WC_Admin_Settings::add_error(__('Please enter a valid email address.', 'zelle-payment'));
            return $value;
        }
        
        return $value;
    }
    
    /**
     * Get gateway icon
     */
    public function get_icon() {
        $icon = '<img src="' . ZP_PLUGIN_URL . 'assets/images/zelle-logo.png" alt="' . esc_attr($this->title) . '" style="max-height: 32px; vertical-align: middle;" />';
        return apply_filters('woocommerce_gateway_icon', $icon, $this->id);
    }
}
