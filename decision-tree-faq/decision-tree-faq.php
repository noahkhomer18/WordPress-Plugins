<?php
/**
 * Plugin Name: Decision Tree FAQ
 * Plugin URI: https://github.com/noahkhomer18/WordPress-Plugins
 * Description: Create interactive decision trees and guided FAQs with visual builder, conditional logic, and back buttons.
 * Version: 1.0.0
 * Author: Noah
 * License: GPL v2 or later
 * Text Domain: decision-tree-faq
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('DTF_PLUGIN_URL', plugin_dir_url(__FILE__));
define('DTF_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('DTF_VERSION', '1.0.0');

class DecisionTreeFAQ {
    
    public function __construct() {
        add_action('init', array($this, 'init'));
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('admin_enqueue_scripts', array($this, 'admin_enqueue_scripts'));
        add_action('wp_ajax_dtf_save_tree', array($this, 'save_tree'));
        add_action('wp_ajax_dtf_get_tree', array($this, 'get_tree'));
        add_shortcode('decision_tree', array($this, 'render_tree'));
    }
    
    public function init() {
        // Register custom post type for trees
        register_post_type('dtf_tree', array(
            'public' => false,
            'show_ui' => true,
            'show_in_menu' => false,
            'supports' => array('title')
        ));
    }
    
    public function add_admin_menu() {
        add_menu_page(
            'Decision Trees',
            'Decision Trees',
            'manage_options',
            'decision-trees',
            array($this, 'admin_page'),
            'dashicons-sitemap',
            30
        );
    }
    
    public function enqueue_scripts() {
        wp_enqueue_script('dtf-frontend', DTF_PLUGIN_URL . 'assets/frontend-script.js', array('jquery'), DTF_VERSION, true);
        wp_enqueue_style('dtf-frontend', DTF_PLUGIN_URL . 'assets/frontend-style.css', array(), DTF_VERSION);
        
        wp_localize_script('dtf-frontend', 'dtf_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('dtf_nonce')
        ));
    }
    
    public function admin_enqueue_scripts($hook) {
        if (strpos($hook, 'decision-trees') !== false) {
            wp_enqueue_script('dtf-admin', DTF_PLUGIN_URL . 'assets/admin-script.js', array('jquery'), DTF_VERSION, true);
            wp_enqueue_style('dtf-admin', DTF_PLUGIN_URL . 'assets/admin-style.css', array(), DTF_VERSION);
            
            wp_localize_script('dtf-admin', 'dtf_admin_ajax', array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('dtf_admin_nonce')
            ));
        }
    }
    
    public function admin_page() {
        ?>
        <div class="wrap">
            <h1>Decision Tree Builder</h1>
            <div id="dtf-builder">
                <div class="dtf-toolbar">
                    <button id="add-question" class="button">Add Question</button>
                    <button id="add-answer" class="button">Add Answer</button>
                    <button id="save-tree" class="button button-primary">Save Tree</button>
                </div>
                <div id="dtf-canvas">
                    <div class="dtf-start-node">
                        <h3>Start</h3>
                        <p>Click "Add Question" to begin building your decision tree</p>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }
    
    public function save_tree() {
        check_ajax_referer('dtf_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die('Insufficient permissions');
        }
        
        $tree_data = sanitize_text_field($_POST['tree_data']);
        $tree_name = sanitize_text_field($_POST['tree_name']);
        
        // Save tree data
        $post_id = wp_insert_post(array(
            'post_title' => $tree_name,
            'post_type' => 'dtf_tree',
            'post_status' => 'publish',
            'meta_input' => array(
                'dtf_tree_data' => $tree_data
            )
        ));
        
        if ($post_id) {
            wp_send_json_success(array('message' => 'Tree saved successfully', 'id' => $post_id));
        } else {
            wp_send_json_error('Failed to save tree');
        }
    }
    
    public function get_tree() {
        check_ajax_referer('dtf_nonce', 'nonce');
        
        $tree_id = intval($_POST['tree_id']);
        $tree_data = get_post_meta($tree_id, 'dtf_tree_data', true);
        
        if ($tree_data) {
            wp_send_json_success($tree_data);
        } else {
            wp_send_json_error('Tree not found');
        }
    }
    
    public function render_tree($atts) {
        $atts = shortcode_atts(array(
            'id' => 0,
            'title' => 'Decision Tree'
        ), $atts);
        
        $tree_id = intval($atts['id']);
        if (!$tree_id) {
            return '<p>Please specify a valid tree ID.</p>';
        }
        
        $tree_data = get_post_meta($tree_id, 'dtf_tree_data', true);
        if (!$tree_data) {
            return '<p>Tree not found.</p>';
        }
        
        ob_start();
        ?>
        <div class="dtf-tree-container" data-tree-id="<?php echo esc_attr($tree_id); ?>">
            <h3><?php echo esc_html($atts['title']); ?></h3>
            <div class="dtf-tree-content">
                <div class="dtf-question active" data-step="0">
                    <h4>Let's get started!</h4>
                    <p>Click a button below to begin your journey.</p>
                    <div class="dtf-options">
                        <!-- Options will be populated by JavaScript -->
                    </div>
                </div>
            </div>
            <div class="dtf-navigation">
                <button class="dtf-back-btn" style="display: none;">← Back</button>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}

// Initialize the plugin
new DecisionTreeFAQ();
