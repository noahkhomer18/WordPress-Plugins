<?php
/**
 * Plugin Name: Client Control
 * Plugin URI: https://github.com/yourusername/wordpress-plugins
 * Description: A more tongue-in-cheek request, but it reflects real pain points. "The one that makes clients pay on time and not change scope halfway through the project."
 * Version: 1.0.0
 * Author: Your Name
 * Author URI: https://yourwebsite.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: client-control
 * Domain Path: /languages
 * 
 * Based on Reddit request: "The one that makes clients pay on time and not change scope halfway through the project."
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('CC_PLUGIN_URL', plugin_dir_url(__FILE__));
define('CC_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('CC_VERSION', '1.0.0');

/**
 * Main Client Control Plugin Class
 */
class ClientControl {
    
    private $options;
    private $client_data = array();
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('init', array($this, 'init'));
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_frontend_scripts'));
        add_action('wp_head', array($this, 'add_client_reminders'));
        add_action('wp_footer', array($this, 'add_client_scripts'));
        
        // AJAX handlers
        add_action('wp_ajax_cc_save_client', array($this, 'ajax_save_client'));
        add_action('wp_ajax_cc_get_client_data', array($this, 'ajax_get_client_data'));
        add_action('wp_ajax_cc_send_reminder', array($this, 'ajax_send_reminder'));
        add_action('wp_ajax_cc_track_scope_change', array($this, 'ajax_track_scope_change'));
        add_action('wp_ajax_cc_generate_invoice', array($this, 'ajax_generate_invoice'));
        
        // Initialize options
        $this->init_options();
    }
    
    /**
     * Initialize the plugin
     */
    public function init() {
        // Load text domain for translations
        load_plugin_textdomain('client-control', false, dirname(plugin_basename(__FILE__)) . '/languages');
    }
    
    /**
     * Initialize options
     */
    private function init_options() {
        $this->options = get_option('client_control_options', array(
            'enabled' => true,
            'reminder_frequency' => 'daily',
            'payment_reminder_days' => 7,
            'scope_change_warning' => true,
            'auto_invoice' => false,
            'client_portal' => true,
            'payment_tracking' => true,
            'scope_tracking' => true,
            'communication_log' => true,
            'deadline_tracking' => true,
            'budget_tracking' => true,
            'change_request_fee' => 50,
            'late_payment_fee' => 25,
            'rush_fee' => 100,
            'client_notifications' => true,
            'admin_notifications' => true,
            'reminder_templates' => array(
                'payment' => 'Hi {client_name}, this is a friendly reminder that your payment of {amount} is due on {due_date}. Please process payment to avoid any delays in your project.',
                'scope' => 'Hi {client_name}, we noticed you requested changes to the project scope. Please review the updated timeline and budget. Additional charges may apply.',
                'deadline' => 'Hi {client_name}, your project deadline is approaching. Please provide any feedback or approvals needed to keep the project on track.'
            )
        ));
    }
    
    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_management_page(
            __('Client Control', 'client-control'),
            __('Client Control', 'client-control'),
            'manage_options',
            'client-control',
            array($this, 'admin_page')
        );
    }
    
    /**
     * Enqueue admin scripts
     */
    public function enqueue_admin_scripts($hook) {
        if ($hook === 'tools_page_client-control') {
            wp_enqueue_style('cc-admin-style', CC_PLUGIN_URL . 'assets/admin-style.css', array(), CC_VERSION);
            wp_enqueue_script('cc-admin-script', CC_PLUGIN_URL . 'assets/admin-script.js', array('jquery'), CC_VERSION, true);
            
            wp_localize_script('cc-admin-script', 'cc_ajax', array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('cc_nonce'),
                'strings' => array(
                    'saving' => __('Saving...', 'client-control'),
                    'saved' => __('Settings saved!', 'client-control'),
                    'error' => __('An error occurred.', 'client-control'),
                    'client_added' => __('Client added successfully!', 'client-control'),
                    'reminder_sent' => __('Reminder sent!', 'client-control'),
                    'invoice_generated' => __('Invoice generated!', 'client-control')
                )
            ));
        }
    }
    
    /**
     * Enqueue frontend scripts
     */
    public function enqueue_frontend_scripts() {
        if ($this->options['enabled']) {
            wp_enqueue_style('cc-frontend-style', CC_PLUGIN_URL . 'assets/frontend-style.css', array(), CC_VERSION);
            wp_enqueue_script('cc-frontend-script', CC_PLUGIN_URL . 'assets/frontend-script.js', array('jquery'), CC_VERSION, true);
            
            wp_localize_script('cc-frontend-script', 'cc_settings', array(
                'enabled' => $this->options['enabled'],
                'client_portal' => $this->options['client_portal'],
                'payment_tracking' => $this->options['payment_tracking'],
                'scope_tracking' => $this->options['scope_tracking'],
                'communication_log' => $this->options['communication_log'],
                'deadline_tracking' => $this->options['deadline_tracking'],
                'budget_tracking' => $this->options['budget_tracking']
            ));
        }
    }
    
    /**
     * Add client reminders to head
     */
    public function add_client_reminders() {
        if (!$this->options['enabled']) {
            return;
        }
        
        $client_data = $this->get_client_data();
        if (!$client_data) {
            return;
        }
        
        ?>
        <style id="client-control-reminders">
            /* Client Control Reminders */
            .cc-payment-reminder {
                position: fixed;
                top: 20px;
                right: 20px;
                background: #dc3545;
                color: white;
                padding: 15px;
                border-radius: 8px;
                box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                z-index: 9999;
                max-width: 300px;
                animation: slideInRight 0.5s ease;
            }
            
            .cc-scope-warning {
                position: fixed;
                top: 20px;
                left: 20px;
                background: #ffc107;
                color: #212529;
                padding: 15px;
                border-radius: 8px;
                box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                z-index: 9999;
                max-width: 300px;
                animation: slideInLeft 0.5s ease;
            }
            
            .cc-deadline-alert {
                position: fixed;
                bottom: 20px;
                right: 20px;
                background: #17a2b8;
                color: white;
                padding: 15px;
                border-radius: 8px;
                box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                z-index: 9999;
                max-width: 300px;
                animation: slideInUp 0.5s ease;
            }
            
            @keyframes slideInRight {
                from { transform: translateX(100%); opacity: 0; }
                to { transform: translateX(0); opacity: 1; }
            }
            
            @keyframes slideInLeft {
                from { transform: translateX(-100%); opacity: 0; }
                to { transform: translateX(0); opacity: 1; }
            }
            
            @keyframes slideInUp {
                from { transform: translateY(100%); opacity: 0; }
                to { transform: translateY(0); opacity: 1; }
            }
        </style>
        <?php
    }
    
    /**
     * Add client scripts to footer
     */
    public function add_client_scripts() {
        if (!$this->options['enabled']) {
            return;
        }
        
        $client_data = $this->get_client_data();
        if (!$client_data) {
            return;
        }
        
        ?>
        <script id="client-control-scripts">
            // Client Control Scripts
            document.addEventListener('DOMContentLoaded', function() {
                // Initialize client reminders
                initClientReminders();
                
                // Initialize scope change tracking
                initScopeChangeTracking();
                
                // Initialize payment reminders
                initPaymentReminders();
                
                // Initialize deadline alerts
                initDeadlineAlerts();
            });
        </script>
        <?php
    }
    
    /**
     * Admin page
     */
    public function admin_page() {
        ?>
        <div class="wrap">
            <h1><?php _e('Client Control Dashboard', 'client-control'); ?></h1>
            <p><?php _e('Manage client relationships, payments, and project scope. Keep clients happy while protecting your business.', 'client-control'); ?></p>
            
            <div class="cc-admin-container">
                <div class="cc-admin-main">
                    <div class="cc-dashboard-section">
                        <h2><?php _e('Client Management', 'client-control'); ?></h2>
                        
                        <div class="cc-client-form">
                            <h3><?php _e('Add New Client', 'client-control'); ?></h3>
                            <form id="cc-client-form">
                                <table class="form-table">
                                    <tr>
                                        <th scope="row">
                                            <label for="client_name"><?php _e('Client Name', 'client-control'); ?></label>
                                        </th>
                                        <td>
                                            <input type="text" id="client_name" name="client_name" required>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th scope="row">
                                            <label for="client_email"><?php _e('Email', 'client-control'); ?></label>
                                        </th>
                                        <td>
                                            <input type="email" id="client_email" name="client_email" required>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th scope="row">
                                            <label for="project_name"><?php _e('Project Name', 'client-control'); ?></label>
                                        </th>
                                        <td>
                                            <input type="text" id="project_name" name="project_name" required>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th scope="row">
                                            <label for="project_budget"><?php _e('Project Budget', 'client-control'); ?></label>
                                        </th>
                                        <td>
                                            <input type="number" id="project_budget" name="project_budget" step="0.01" required>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th scope="row">
                                            <label for="project_deadline"><?php _e('Project Deadline', 'client-control'); ?></label>
                                        </th>
                                        <td>
                                            <input type="date" id="project_deadline" name="project_deadline" required>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th scope="row">
                                            <label for="payment_terms"><?php _e('Payment Terms', 'client-control'); ?></label>
                                        </th>
                                        <td>
                                            <select id="payment_terms" name="payment_terms">
                                                <option value="net_15">Net 15</option>
                                                <option value="net_30" selected>Net 30</option>
                                                <option value="net_45">Net 45</option>
                                                <option value="net_60">Net 60</option>
                                                <option value="due_on_receipt">Due on Receipt</option>
                                            </select>
                                        </td>
                                    </tr>
                                </table>
                                
                                <div class="cc-form-actions">
                                    <button type="submit" class="button button-primary"><?php _e('Add Client', 'client-control'); ?></button>
                                </div>
                            </form>
                        </div>
                        
                        <div class="cc-clients-list">
                            <h3><?php _e('Current Clients', 'client-control'); ?></h3>
                            <div id="cc-clients-container">
                                <!-- Clients will be populated here -->
                            </div>
                        </div>
                    </div>
                    
                    <div class="cc-settings-section">
                        <h2><?php _e('Settings', 'client-control'); ?></h2>
                        
                        <form id="cc-settings-form">
                            <table class="form-table">
                                <tr>
                                    <th scope="row"><?php _e('General Settings', 'client-control'); ?></th>
                                    <td>
                                        <fieldset>
                                            <label>
                                                <input type="checkbox" name="enabled" value="1" <?php checked($this->options['enabled'], 1); ?>>
                                                <?php _e('Enable Client Control', 'client-control'); ?>
                                            </label><br>
                                            <label>
                                                <input type="checkbox" name="client_portal" value="1" <?php checked($this->options['client_portal'], 1); ?>>
                                                <?php _e('Enable Client Portal', 'client-control'); ?>
                                            </label><br>
                                            <label>
                                                <input type="checkbox" name="payment_tracking" value="1" <?php checked($this->options['payment_tracking'], 1); ?>>
                                                <?php _e('Enable Payment Tracking', 'client-control'); ?>
                                            </label><br>
                                            <label>
                                                <input type="checkbox" name="scope_tracking" value="1" <?php checked($this->options['scope_tracking'], 1); ?>>
                                                <?php _e('Enable Scope Change Tracking', 'client-control'); ?>
                                            </label><br>
                                            <label>
                                                <input type="checkbox" name="communication_log" value="1" <?php checked($this->options['communication_log'], 1); ?>>
                                                <?php _e('Enable Communication Log', 'client-control'); ?>
                                            </label><br>
                                            <label>
                                                <input type="checkbox" name="deadline_tracking" value="1" <?php checked($this->options['deadline_tracking'], 1); ?>>
                                                <?php _e('Enable Deadline Tracking', 'client-control'); ?>
                                            </label><br>
                                            <label>
                                                <input type="checkbox" name="budget_tracking" value="1" <?php checked($this->options['budget_tracking'], 1); ?>>
                                                <?php _e('Enable Budget Tracking', 'client-control'); ?>
                                            </label>
                                        </fieldset>
                                    </td>
                                </tr>
                                
                                <tr>
                                    <th scope="row">
                                        <label for="reminder_frequency"><?php _e('Reminder Frequency', 'client-control'); ?></label>
                                    </th>
                                    <td>
                                        <select id="reminder_frequency" name="reminder_frequency">
                                            <option value="daily" <?php selected($this->options['reminder_frequency'], 'daily'); ?>><?php _e('Daily', 'client-control'); ?></option>
                                            <option value="weekly" <?php selected($this->options['reminder_frequency'], 'weekly'); ?>><?php _e('Weekly', 'client-control'); ?></option>
                                            <option value="monthly" <?php selected($this->options['reminder_frequency'], 'monthly'); ?>><?php _e('Monthly', 'client-control'); ?></option>
                                        </select>
                                    </td>
                                </tr>
                                
                                <tr>
                                    <th scope="row">
                                        <label for="payment_reminder_days"><?php _e('Payment Reminder Days', 'client-control'); ?></label>
                                    </th>
                                    <td>
                                        <input type="number" id="payment_reminder_days" name="payment_reminder_days" value="<?php echo esc_attr($this->options['payment_reminder_days']); ?>" min="1" max="30">
                                        <p class="description"><?php _e('Days before payment due date to send reminders.', 'client-control'); ?></p>
                                    </td>
                                </tr>
                                
                                <tr>
                                    <th scope="row">
                                        <label for="change_request_fee"><?php _e('Change Request Fee', 'client-control'); ?></label>
                                    </th>
                                    <td>
                                        <input type="number" id="change_request_fee" name="change_request_fee" value="<?php echo esc_attr($this->options['change_request_fee']); ?>" step="0.01" min="0">
                                        <p class="description"><?php _e('Fee for scope changes (in dollars).', 'client-control'); ?></p>
                                    </td>
                                </tr>
                                
                                <tr>
                                    <th scope="row">
                                        <label for="late_payment_fee"><?php _e('Late Payment Fee', 'client-control'); ?></label>
                                    </th>
                                    <td>
                                        <input type="number" id="late_payment_fee" name="late_payment_fee" value="<?php echo esc_attr($this->options['late_payment_fee']); ?>" step="0.01" min="0">
                                        <p class="description"><?php _e('Fee for late payments (in dollars).', 'client-control'); ?></p>
                                    </td>
                                </tr>
                                
                                <tr>
                                    <th scope="row">
                                        <label for="rush_fee"><?php _e('Rush Fee', 'client-control'); ?></label>
                                    </th>
                                    <td>
                                        <input type="number" id="rush_fee" name="rush_fee" value="<?php echo esc_attr($this->options['rush_fee']); ?>" step="0.01" min="0">
                                        <p class="description"><?php _e('Fee for rush requests (in dollars).', 'client-control'); ?></p>
                                    </td>
                                </tr>
                            </table>
                            
                            <div class="cc-settings-actions">
                                <button type="submit" class="button button-primary"><?php _e('Save Settings', 'client-control'); ?></button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <div class="cc-admin-sidebar">
                    <div class="cc-stats-box">
                        <h3><?php _e('Project Statistics', 'client-control'); ?></h3>
                        <div class="cc-stats">
                            <div class="cc-stat-item">
                                <span class="cc-stat-label"><?php _e('Active Projects:', 'client-control'); ?></span>
                                <span class="cc-stat-value" id="cc-active-projects">0</span>
                            </div>
                            <div class="cc-stat-item">
                                <span class="cc-stat-label"><?php _e('Overdue Payments:', 'client-control'); ?></span>
                                <span class="cc-stat-value" id="cc-overdue-payments">0</span>
                            </div>
                            <div class="cc-stat-item">
                                <span class="cc-stat-label"><?php _e('Scope Changes:', 'client-control'); ?></span>
                                <span class="cc-stat-value" id="cc-scope-changes">0</span>
                            </div>
                            <div class="cc-stat-item">
                                <span class="cc-stat-label"><?php _e('Total Revenue:', 'client-control'); ?></span>
                                <span class="cc-stat-value" id="cc-total-revenue">$0</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="cc-tips-box">
                        <h3><?php _e('Client Management Tips', 'client-control'); ?></h3>
                        <ul>
                            <li><?php _e('Set clear expectations from the start', 'client-control'); ?></li>
                            <li><?php _e('Document all scope changes in writing', 'client-control'); ?></li>
                            <li><?php _e('Send regular project updates', 'client-control'); ?></li>
                            <li><?php _e('Follow up on payments promptly', 'client-control'); ?></li>
                            <li><?php _e('Keep detailed communication logs', 'client-control'); ?></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }
    
    /**
     * Get client data
     */
    private function get_client_data() {
        if (empty($this->client_data)) {
            $this->client_data = get_option('client_control_data', array());
        }
        return $this->client_data;
    }
    
    /**
     * AJAX handler for saving client
     */
    public function ajax_save_client() {
        check_ajax_referer('cc_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Insufficient permissions.', 'client-control'));
        }
        
        $client_data = array(
            'name' => sanitize_text_field($_POST['client_name']),
            'email' => sanitize_email($_POST['client_email']),
            'project_name' => sanitize_text_field($_POST['project_name']),
            'budget' => floatval($_POST['project_budget']),
            'deadline' => sanitize_text_field($_POST['project_deadline']),
            'payment_terms' => sanitize_text_field($_POST['payment_terms']),
            'created' => current_time('mysql'),
            'status' => 'active',
            'payments' => array(),
            'scope_changes' => array(),
            'communications' => array()
        );
        
        $clients = get_option('client_control_data', array());
        $clients[] = $client_data;
        update_option('client_control_data', $clients);
        
        wp_send_json_success(__('Client added successfully!', 'client-control'));
    }
    
    /**
     * AJAX handler for getting client data
     */
    public function ajax_get_client_data() {
        check_ajax_referer('cc_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Insufficient permissions.', 'client-control'));
        }
        
        $clients = get_option('client_control_data', array());
        wp_send_json_success($clients);
    }
    
    /**
     * AJAX handler for sending reminder
     */
    public function ajax_send_reminder() {
        check_ajax_referer('cc_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Insufficient permissions.', 'client-control'));
        }
        
        $client_id = intval($_POST['client_id']);
        $reminder_type = sanitize_text_field($_POST['reminder_type']);
        
        $clients = get_option('client_control_data', array());
        if (isset($clients[$client_id])) {
            $client = $clients[$client_id];
            
            // Send reminder email
            $subject = sprintf(__('Project Reminder: %s', 'client-control'), $client['project_name']);
            $message = $this->get_reminder_message($client, $reminder_type);
            
            $sent = wp_mail($client['email'], $subject, $message);
            
            if ($sent) {
                wp_send_json_success(__('Reminder sent successfully!', 'client-control'));
            } else {
                wp_send_json_error(__('Failed to send reminder.', 'client-control'));
            }
        } else {
            wp_send_json_error(__('Client not found.', 'client-control'));
        }
    }
    
    /**
     * AJAX handler for tracking scope change
     */
    public function ajax_track_scope_change() {
        check_ajax_referer('cc_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Insufficient permissions.', 'client-control'));
        }
        
        $client_id = intval($_POST['client_id']);
        $change_description = sanitize_textarea_field($_POST['change_description']);
        $additional_cost = floatval($_POST['additional_cost']);
        
        $clients = get_option('client_control_data', array());
        if (isset($clients[$client_id])) {
            $scope_change = array(
                'date' => current_time('mysql'),
                'description' => $change_description,
                'additional_cost' => $additional_cost,
                'approved' => false
            );
            
            $clients[$client_id]['scope_changes'][] = $scope_change;
            update_option('client_control_data', $clients);
            
            wp_send_json_success(__('Scope change tracked successfully!', 'client-control'));
        } else {
            wp_send_json_error(__('Client not found.', 'client-control'));
        }
    }
    
    /**
     * AJAX handler for generating invoice
     */
    public function ajax_generate_invoice() {
        check_ajax_referer('cc_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Insufficient permissions.', 'client-control'));
        }
        
        $client_id = intval($_POST['client_id']);
        $invoice_amount = floatval($_POST['invoice_amount']);
        $invoice_description = sanitize_textarea_field($_POST['invoice_description']);
        
        $clients = get_option('client_control_data', array());
        if (isset($clients[$client_id])) {
            $client = $clients[$client_id];
            
            // Generate invoice
            $invoice = array(
                'date' => current_time('mysql'),
                'amount' => $invoice_amount,
                'description' => $invoice_description,
                'status' => 'pending',
                'due_date' => date('Y-m-d', strtotime('+30 days'))
            );
            
            $clients[$client_id]['invoices'][] = $invoice;
            update_option('client_control_data', $clients);
            
            // Send invoice email
            $subject = sprintf(__('Invoice: %s', 'client-control'), $client['project_name']);
            $message = $this->get_invoice_message($client, $invoice);
            
            $sent = wp_mail($client['email'], $subject, $message);
            
            if ($sent) {
                wp_send_json_success(__('Invoice generated and sent!', 'client-control'));
            } else {
                wp_send_json_success(__('Invoice generated but failed to send email.', 'client-control'));
            }
        } else {
            wp_send_json_error(__('Client not found.', 'client-control'));
        }
    }
    
    /**
     * Get reminder message
     */
    private function get_reminder_message($client, $type) {
        $template = $this->options['reminder_templates'][$type];
        
        $replacements = array(
            '{client_name}' => $client['name'],
            '{project_name}' => $client['project_name'],
            '{amount}' => '$' . number_format($client['budget'], 2),
            '{due_date}' => $client['deadline']
        );
        
        return str_replace(array_keys($replacements), array_values($replacements), $template);
    }
    
    /**
     * Get invoice message
     */
    private function get_invoice_message($client, $invoice) {
        $message = "Dear {$client['name']},\n\n";
        $message .= "Please find attached your invoice for {$client['project_name']}.\n\n";
        $message .= "Invoice Details:\n";
        $message .= "Amount: $" . number_format($invoice['amount'], 2) . "\n";
        $message .= "Description: {$invoice['description']}\n";
        $message .= "Due Date: {$invoice['due_date']}\n\n";
        $message .= "Please remit payment by the due date to avoid any late fees.\n\n";
        $message .= "Thank you for your business!\n\n";
        $message .= "Best regards,\n";
        $message .= get_bloginfo('name');
        
        return $message;
    }
}

// Initialize the plugin
new ClientControl();
