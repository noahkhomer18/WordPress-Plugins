<?php
/**
 * Plugin Name: CSS Animations
 * Plugin URI: https://github.com/yourusername/wordpress-plugins
 * Description: A plugin to globally enable/disable or configure CSS animations across the site via UI — for those wanting visual flair without manually coding it each time.
 * Version: 1.0.0
 * Author: Your Name
 * Author URI: https://yourwebsite.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: css-animations
 * Domain Path: /languages
 * 
 * Based on Reddit request: "... allow me to instantly apply site-wide CSS animation … and it'll apply to every page and every post."
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('CA_PLUGIN_URL', plugin_dir_url(__FILE__));
define('CA_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('CA_VERSION', '1.0.0');

/**
 * Main CSS Animations Plugin Class
 */
class CSSAnimations {
    
    private $options;
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('init', array($this, 'init'));
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_frontend_scripts'));
        add_action('wp_head', array($this, 'add_animation_styles'));
        add_action('wp_footer', array($this, 'add_animation_scripts'));
        
        // AJAX handlers
        add_action('wp_ajax_ca_save_settings', array($this, 'ajax_save_settings'));
        add_action('wp_ajax_ca_preview_animation', array($this, 'ajax_preview_animation'));
        add_action('wp_ajax_ca_reset_settings', array($this, 'ajax_reset_settings'));
        
        // Initialize options
        $this->init_options();
    }
    
    /**
     * Initialize the plugin
     */
    public function init() {
        // Load text domain for translations
        load_plugin_textdomain('css-animations', false, dirname(plugin_basename(__FILE__)) . '/languages');
    }
    
    /**
     * Initialize options
     */
    private function init_options() {
        $this->options = get_option('css_animations_settings', array(
            'enabled' => true,
            'animation_type' => 'fade',
            'animation_duration' => '0.5s',
            'animation_delay' => '0s',
            'animation_iteration' => '1',
            'animation_direction' => 'normal',
            'animation_fill_mode' => 'both',
            'animation_timing' => 'ease',
            'hover_effects' => true,
            'scroll_animations' => true,
            'page_transitions' => false,
            'button_animations' => true,
            'form_animations' => true,
            'image_animations' => true,
            'text_animations' => true,
            'custom_css' => '',
            'exclude_elements' => '',
            'include_elements' => '',
            'mobile_animations' => true,
            'reduced_motion' => true
        ));
    }
    
    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_options_page(
            __('CSS Animations', 'css-animations'),
            __('CSS Animations', 'css-animations'),
            'manage_options',
            'css-animations',
            array($this, 'admin_page')
        );
    }
    
    /**
     * Enqueue admin scripts
     */
    public function enqueue_admin_scripts($hook) {
        if ($hook === 'settings_page_css-animations') {
            wp_enqueue_style('ca-admin-style', CA_PLUGIN_URL . 'assets/admin-style.css', array(), CA_VERSION);
            wp_enqueue_script('ca-admin-script', CA_PLUGIN_URL . 'assets/admin-script.js', array('jquery'), CA_VERSION, true);
            
            wp_localize_script('ca-admin-script', 'ca_ajax', array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('ca_nonce'),
                'strings' => array(
                    'saving' => __('Saving...', 'css-animations'),
                    'saved' => __('Settings saved!', 'css-animations'),
                    'error' => __('An error occurred.', 'css-animations'),
                    'preview' => __('Preview', 'css-animations'),
                    'reset' => __('Reset to Defaults', 'css-animations')
                )
            ));
        }
    }
    
    /**
     * Enqueue frontend scripts
     */
    public function enqueue_frontend_scripts() {
        if ($this->options['enabled']) {
            wp_enqueue_style('ca-frontend-style', CA_PLUGIN_URL . 'assets/frontend-style.css', array(), CA_VERSION);
            wp_enqueue_script('ca-frontend-script', CA_PLUGIN_URL . 'assets/frontend-script.js', array('jquery'), CA_VERSION, true);
            
            wp_localize_script('ca-frontend-script', 'ca_settings', array(
                'enabled' => $this->options['enabled'],
                'animation_type' => $this->options['animation_type'],
                'animation_duration' => $this->options['animation_duration'],
                'animation_delay' => $this->options['animation_delay'],
                'animation_iteration' => $this->options['animation_iteration'],
                'animation_direction' => $this->options['animation_direction'],
                'animation_fill_mode' => $this->options['animation_fill_mode'],
                'animation_timing' => $this->options['animation_timing'],
                'hover_effects' => $this->options['hover_effects'],
                'scroll_animations' => $this->options['scroll_animations'],
                'page_transitions' => $this->options['page_transitions'],
                'button_animations' => $this->options['button_animations'],
                'form_animations' => $this->options['form_animations'],
                'image_animations' => $this->options['image_animations'],
                'text_animations' => $this->options['text_animations'],
                'mobile_animations' => $this->options['mobile_animations'],
                'reduced_motion' => $this->options['reduced_motion']
            ));
        }
    }
    
    /**
     * Add animation styles to head
     */
    public function add_animation_styles() {
        if (!$this->options['enabled']) {
            return;
        }
        
        $animation_type = $this->options['animation_type'];
        $duration = $this->options['animation_duration'];
        $delay = $this->options['animation_delay'];
        $iteration = $this->options['animation_iteration'];
        $direction = $this->options['animation_direction'];
        $fill_mode = $this->options['animation_fill_mode'];
        $timing = $this->options['animation_timing'];
        
        ?>
        <style id="css-animations-styles">
            /* CSS Animations Plugin Styles */
            <?php if ($this->options['hover_effects']): ?>
                .ca-hover-effect:hover {
                    animation: <?php echo $animation_type; ?> <?php echo $duration; ?> <?php echo $timing; ?> <?php echo $delay; ?> <?php echo $iteration; ?> <?php echo $direction; ?> <?php echo $fill_mode; ?>;
                }
            <?php endif; ?>
            
            <?php if ($this->options['scroll_animations']): ?>
                .ca-scroll-animation {
                    opacity: 0;
                    transform: translateY(30px);
                    transition: all 0.6s ease;
                }
                .ca-scroll-animation.ca-animated {
                    opacity: 1;
                    transform: translateY(0);
                }
            <?php endif; ?>
            
            <?php if ($this->options['button_animations']): ?>
                .ca-button-animation {
                    transition: all 0.3s ease;
                }
                .ca-button-animation:hover {
                    transform: translateY(-2px);
                    box-shadow: 0 4px 8px rgba(0,0,0,0.2);
                }
                .ca-button-animation:active {
                    transform: translateY(0);
                }
            <?php endif; ?>
            
            <?php if ($this->options['form_animations']): ?>
                .ca-form-animation {
                    transition: all 0.3s ease;
                }
                .ca-form-animation:focus {
                    transform: scale(1.02);
                    box-shadow: 0 0 0 3px rgba(0,123,255,0.25);
                }
            <?php endif; ?>
            
            <?php if ($this->options['image_animations']): ?>
                .ca-image-animation {
                    transition: all 0.3s ease;
                }
                .ca-image-animation:hover {
                    transform: scale(1.05);
                }
            <?php endif; ?>
            
            <?php if ($this->options['text_animations']): ?>
                .ca-text-animation {
                    animation: <?php echo $animation_type; ?> <?php echo $duration; ?> <?php echo $timing; ?> <?php echo $delay; ?> <?php echo $iteration; ?> <?php echo $direction; ?> <?php echo $fill_mode; ?>;
                }
            <?php endif; ?>
            
            <?php if ($this->options['page_transitions']): ?>
                .ca-page-transition {
                    animation: fadeIn <?php echo $duration; ?> <?php echo $timing; ?>;
                }
            <?php endif; ?>
            
            /* Custom CSS */
            <?php if (!empty($this->options['custom_css'])): ?>
                <?php echo $this->options['custom_css']; ?>
            <?php endif; ?>
            
            /* Reduced motion support */
            <?php if ($this->options['reduced_motion']): ?>
                @media (prefers-reduced-motion: reduce) {
                    .ca-hover-effect,
                    .ca-scroll-animation,
                    .ca-button-animation,
                    .ca-form-animation,
                    .ca-image-animation,
                    .ca-text-animation,
                    .ca-page-transition {
                        animation: none !important;
                        transition: none !important;
                    }
                }
            <?php endif; ?>
            
            /* Mobile animations */
            <?php if (!$this->options['mobile_animations']): ?>
                @media (max-width: 768px) {
                    .ca-hover-effect,
                    .ca-scroll-animation,
                    .ca-button-animation,
                    .ca-form-animation,
                    .ca-image-animation,
                    .ca-text-animation,
                    .ca-page-transition {
                        animation: none !important;
                        transition: none !important;
                    }
                }
            <?php endif; ?>
        </style>
        <?php
    }
    
    /**
     * Add animation scripts to footer
     */
    public function add_animation_scripts() {
        if (!$this->options['enabled']) {
            return;
        }
        ?>
        <script id="css-animations-scripts">
            // CSS Animations Plugin Scripts
            document.addEventListener('DOMContentLoaded', function() {
                // Initialize animations
                initScrollAnimations();
                initHoverEffects();
                initButtonAnimations();
                initFormAnimations();
                initImageAnimations();
                initTextAnimations();
                initPageTransitions();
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
            <h1><?php _e('CSS Animations Settings', 'css-animations'); ?></h1>
            
            <div class="ca-admin-container">
                <div class="ca-admin-main">
                    <form id="ca-settings-form" method="post" action="">
                        <?php wp_nonce_field('ca_save_settings', 'ca_nonce'); ?>
                        
                        <div class="ca-settings-section">
                            <h2><?php _e('General Settings', 'css-animations'); ?></h2>
                            
                            <table class="form-table">
                                <tr>
                                    <th scope="row">
                                        <label for="enabled"><?php _e('Enable Animations', 'css-animations'); ?></label>
                                    </th>
                                    <td>
                                        <input type="checkbox" id="enabled" name="enabled" value="1" <?php checked($this->options['enabled'], 1); ?>>
                                        <p class="description"><?php _e('Enable or disable all CSS animations on your site.', 'css-animations'); ?></p>
                                    </td>
                                </tr>
                                
                                <tr>
                                    <th scope="row">
                                        <label for="animation_type"><?php _e('Animation Type', 'css-animations'); ?></label>
                                    </th>
                                    <td>
                                        <select id="animation_type" name="animation_type">
                                            <option value="fade" <?php selected($this->options['animation_type'], 'fade'); ?>><?php _e('Fade', 'css-animations'); ?></option>
                                            <option value="slide" <?php selected($this->options['animation_type'], 'slide'); ?>><?php _e('Slide', 'css-animations'); ?></option>
                                            <option value="bounce" <?php selected($this->options['animation_type'], 'bounce'); ?>><?php _e('Bounce', 'css-animations'); ?></option>
                                            <option value="pulse" <?php selected($this->options['animation_type'], 'pulse'); ?>><?php _e('Pulse', 'css-animations'); ?></option>
                                            <option value="shake" <?php selected($this->options['animation_type'], 'shake'); ?>><?php _e('Shake', 'css-animations'); ?></option>
                                            <option value="zoom" <?php selected($this->options['animation_type'], 'zoom'); ?>><?php _e('Zoom', 'css-animations'); ?></option>
                                            <option value="rotate" <?php selected($this->options['animation_type'], 'rotate'); ?>><?php _e('Rotate', 'css-animations'); ?></option>
                                            <option value="flip" <?php selected($this->options['animation_type'], 'flip'); ?>><?php _e('Flip', 'css-animations'); ?></option>
                                        </select>
                                        <p class="description"><?php _e('Choose the default animation type for your site.', 'css-animations'); ?></p>
                                    </td>
                                </tr>
                                
                                <tr>
                                    <th scope="row">
                                        <label for="animation_duration"><?php _e('Animation Duration', 'css-animations'); ?></label>
                                    </th>
                                    <td>
                                        <input type="text" id="animation_duration" name="animation_duration" value="<?php echo esc_attr($this->options['animation_duration']); ?>" placeholder="0.5s">
                                        <p class="description"><?php _e('Duration of animations (e.g., 0.5s, 1s, 2s).', 'css-animations'); ?></p>
                                    </td>
                                </tr>
                                
                                <tr>
                                    <th scope="row">
                                        <label for="animation_delay"><?php _e('Animation Delay', 'css-animations'); ?></label>
                                    </th>
                                    <td>
                                        <input type="text" id="animation_delay" name="animation_delay" value="<?php echo esc_attr($this->options['animation_delay']); ?>" placeholder="0s">
                                        <p class="description"><?php _e('Delay before animations start (e.g., 0s, 0.2s, 1s).', 'css-animations'); ?></p>
                                    </td>
                                </tr>
                                
                                <tr>
                                    <th scope="row">
                                        <label for="animation_timing"><?php _e('Animation Timing', 'css-animations'); ?></label>
                                    </th>
                                    <td>
                                        <select id="animation_timing" name="animation_timing">
                                            <option value="ease" <?php selected($this->options['animation_timing'], 'ease'); ?>><?php _e('Ease', 'css-animations'); ?></option>
                                            <option value="ease-in" <?php selected($this->options['animation_timing'], 'ease-in'); ?>><?php _e('Ease In', 'css-animations'); ?></option>
                                            <option value="ease-out" <?php selected($this->options['animation_timing'], 'ease-out'); ?>><?php _e('Ease Out', 'css-animations'); ?></option>
                                            <option value="ease-in-out" <?php selected($this->options['animation_timing'], 'ease-in-out'); ?>><?php _e('Ease In Out', 'css-animations'); ?></option>
                                            <option value="linear" <?php selected($this->options['animation_timing'], 'linear'); ?>><?php _e('Linear', 'css-animations'); ?></option>
                                        </select>
                                        <p class="description"><?php _e('Animation timing function.', 'css-animations'); ?></p>
                                    </td>
                                </tr>
                            </table>
                        </div>
                        
                        <div class="ca-settings-section">
                            <h2><?php _e('Animation Types', 'css-animations'); ?></h2>
                            
                            <table class="form-table">
                                <tr>
                                    <th scope="row"><?php _e('Animation Types', 'css-animations'); ?></th>
                                    <td>
                                        <fieldset>
                                            <label>
                                                <input type="checkbox" name="hover_effects" value="1" <?php checked($this->options['hover_effects'], 1); ?>>
                                                <?php _e('Hover Effects', 'css-animations'); ?>
                                            </label><br>
                                            <label>
                                                <input type="checkbox" name="scroll_animations" value="1" <?php checked($this->options['scroll_animations'], 1); ?>>
                                                <?php _e('Scroll Animations', 'css-animations'); ?>
                                            </label><br>
                                            <label>
                                                <input type="checkbox" name="button_animations" value="1" <?php checked($this->options['button_animations'], 1); ?>>
                                                <?php _e('Button Animations', 'css-animations'); ?>
                                            </label><br>
                                            <label>
                                                <input type="checkbox" name="form_animations" value="1" <?php checked($this->options['form_animations'], 1); ?>>
                                                <?php _e('Form Animations', 'css-animations'); ?>
                                            </label><br>
                                            <label>
                                                <input type="checkbox" name="image_animations" value="1" <?php checked($this->options['image_animations'], 1); ?>>
                                                <?php _e('Image Animations', 'css-animations'); ?>
                                            </label><br>
                                            <label>
                                                <input type="checkbox" name="text_animations" value="1" <?php checked($this->options['text_animations'], 1); ?>>
                                                <?php _e('Text Animations', 'css-animations'); ?>
                                            </label><br>
                                            <label>
                                                <input type="checkbox" name="page_transitions" value="1" <?php checked($this->options['page_transitions'], 1); ?>>
                                                <?php _e('Page Transitions', 'css-animations'); ?>
                                            </label>
                                        </fieldset>
                                    </td>
                                </tr>
                            </table>
                        </div>
                        
                        <div class="ca-settings-section">
                            <h2><?php _e('Advanced Settings', 'css-animations'); ?></h2>
                            
                            <table class="form-table">
                                <tr>
                                    <th scope="row">
                                        <label for="custom_css"><?php _e('Custom CSS', 'css-animations'); ?></label>
                                    </th>
                                    <td>
                                        <textarea id="custom_css" name="custom_css" rows="10" cols="50" placeholder="/* Add your custom CSS animations here */"><?php echo esc_textarea($this->options['custom_css']); ?></textarea>
                                        <p class="description"><?php _e('Add custom CSS animations. This will be added to all pages.', 'css-animations'); ?></p>
                                    </td>
                                </tr>
                                
                                <tr>
                                    <th scope="row">
                                        <label for="exclude_elements"><?php _e('Exclude Elements', 'css-animations'); ?></label>
                                    </th>
                                    <td>
                                        <input type="text" id="exclude_elements" name="exclude_elements" value="<?php echo esc_attr($this->options['exclude_elements']); ?>" placeholder=".no-animation, #static-content">
                                        <p class="description"><?php _e('CSS selectors for elements to exclude from animations (comma-separated).', 'css-animations'); ?></p>
                                    </td>
                                </tr>
                                
                                <tr>
                                    <th scope="row">
                                        <label for="include_elements"><?php _e('Include Elements', 'css-animations'); ?></label>
                                    </th>
                                    <td>
                                        <input type="text" id="include_elements" name="include_elements" value="<?php echo esc_attr($this->options['include_elements']); ?>" placeholder=".animate-me, #special-content">
                                        <p class="description"><?php _e('CSS selectors for elements to include in animations (comma-separated).', 'css-animations'); ?></p>
                                    </td>
                                </tr>
                                
                                <tr>
                                    <th scope="row"><?php _e('Accessibility', 'css-animations'); ?></th>
                                    <td>
                                        <fieldset>
                                            <label>
                                                <input type="checkbox" name="mobile_animations" value="1" <?php checked($this->options['mobile_animations'], 1); ?>>
                                                <?php _e('Enable on Mobile', 'css-animations'); ?>
                                            </label><br>
                                            <label>
                                                <input type="checkbox" name="reduced_motion" value="1" <?php checked($this->options['reduced_motion'], 1); ?>>
                                                <?php _e('Respect Reduced Motion', 'css-animations'); ?>
                                            </label>
                                        </fieldset>
                                    </td>
                                </tr>
                            </table>
                        </div>
                        
                        <div class="ca-settings-actions">
                            <button type="submit" class="button button-primary"><?php _e('Save Settings', 'css-animations'); ?></button>
                            <button type="button" class="button button-secondary" id="ca-preview-btn"><?php _e('Preview', 'css-animations'); ?></button>
                            <button type="button" class="button button-secondary" id="ca-reset-btn"><?php _e('Reset to Defaults', 'css-animations'); ?></button>
                        </div>
                    </form>
                </div>
                
                <div class="ca-admin-sidebar">
                    <div class="ca-preview-box">
                        <h3><?php _e('Preview', 'css-animations'); ?></h3>
                        <div class="ca-preview-content">
                            <div class="ca-preview-element ca-hover-effect"><?php _e('Hover me!', 'css-animations'); ?></div>
                            <div class="ca-preview-element ca-scroll-animation"><?php _e('Scroll animation', 'css-animations'); ?></div>
                            <button class="ca-preview-element ca-button-animation"><?php _e('Button', 'css-animations'); ?></button>
                            <input type="text" class="ca-preview-element ca-form-animation" placeholder="<?php _e('Form field', 'css-animations'); ?>">
                            <img src="data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTAwIiBoZWlnaHQ9IjEwMCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB3aWR0aD0iMTAwIiBoZWlnaHQ9IjEwMCIgZmlsbD0iIzAwN2NiYSIvPjx0ZXh0IHg9IjUwIiB5PSI1MCIgZm9udC1mYW1pbHk9IkFyaWFsIiBmb250LXNpemU9IjE0IiBmaWxsPSJ3aGl0ZSIgdGV4dC1hbmNob3I9Im1pZGRsZSIgZHk9Ii4zZW0iPkltYWdlPC90ZXh0Pjwvc3ZnPg==" class="ca-preview-element ca-image-animation" alt="Preview image">
                            <div class="ca-preview-element ca-text-animation"><?php _e('Text animation', 'css-animations'); ?></div>
                        </div>
                    </div>
                    
                    <div class="ca-info-box">
                        <h3><?php _e('Animation Types', 'css-animations'); ?></h3>
                        <ul>
                            <li><strong><?php _e('Fade:', 'css-animations'); ?></strong> <?php _e('Smooth opacity transition', 'css-animations'); ?></li>
                            <li><strong><?php _e('Slide:', 'css-animations'); ?></strong> <?php _e('Element slides in/out', 'css-animations'); ?></li>
                            <li><strong><?php _e('Bounce:', 'css-animations'); ?></strong> <?php _e('Bouncy entrance effect', 'css-animations'); ?></li>
                            <li><strong><?php _e('Pulse:', 'css-animations'); ?></strong> <?php _e('Rhythmic scaling effect', 'css-animations'); ?></li>
                            <li><strong><?php _e('Shake:', 'css-animations'); ?></strong> <?php _e('Shaking motion', 'css-animations'); ?></li>
                            <li><strong><?php _e('Zoom:', 'css-animations'); ?></strong> <?php _e('Scale in/out effect', 'css-animations'); ?></li>
                            <li><strong><?php _e('Rotate:', 'css-animations'); ?></strong> <?php _e('Rotation effect', 'css-animations'); ?></li>
                            <li><strong><?php _e('Flip:', 'css-animations'); ?></strong> <?php _e('3D flip effect', 'css-animations'); ?></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }
    
    /**
     * AJAX handler for saving settings
     */
    public function ajax_save_settings() {
        check_ajax_referer('ca_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Insufficient permissions.', 'css-animations'));
        }
        
        $settings = array(
            'enabled' => isset($_POST['enabled']) ? (bool) $_POST['enabled'] : false,
            'animation_type' => sanitize_text_field($_POST['animation_type']),
            'animation_duration' => sanitize_text_field($_POST['animation_duration']),
            'animation_delay' => sanitize_text_field($_POST['animation_delay']),
            'animation_timing' => sanitize_text_field($_POST['animation_timing']),
            'hover_effects' => isset($_POST['hover_effects']) ? (bool) $_POST['hover_effects'] : false,
            'scroll_animations' => isset($_POST['scroll_animations']) ? (bool) $_POST['scroll_animations'] : false,
            'button_animations' => isset($_POST['button_animations']) ? (bool) $_POST['button_animations'] : false,
            'form_animations' => isset($_POST['form_animations']) ? (bool) $_POST['form_animations'] : false,
            'image_animations' => isset($_POST['image_animations']) ? (bool) $_POST['image_animations'] : false,
            'text_animations' => isset($_POST['text_animations']) ? (bool) $_POST['text_animations'] : false,
            'page_transitions' => isset($_POST['page_transitions']) ? (bool) $_POST['page_transitions'] : false,
            'custom_css' => wp_kses_post($_POST['custom_css']),
            'exclude_elements' => sanitize_text_field($_POST['exclude_elements']),
            'include_elements' => sanitize_text_field($_POST['include_elements']),
            'mobile_animations' => isset($_POST['mobile_animations']) ? (bool) $_POST['mobile_animations'] : false,
            'reduced_motion' => isset($_POST['reduced_motion']) ? (bool) $_POST['reduced_motion'] : false
        );
        
        update_option('css_animations_settings', $settings);
        $this->options = $settings;
        
        wp_send_json_success(__('Settings saved successfully!', 'css-animations'));
    }
    
    /**
     * AJAX handler for preview animation
     */
    public function ajax_preview_animation() {
        check_ajax_referer('ca_nonce', 'nonce');
        
        $animation_type = sanitize_text_field($_POST['animation_type']);
        $duration = sanitize_text_field($_POST['animation_duration']);
        $delay = sanitize_text_field($_POST['animation_delay']);
        $timing = sanitize_text_field($_POST['animation_timing']);
        
        wp_send_json_success(array(
            'css' => ".ca-preview-element { animation: {$animation_type} {$duration} {$timing} {$delay}; }"
        ));
    }
    
    /**
     * AJAX handler for resetting settings
     */
    public function ajax_reset_settings() {
        check_ajax_referer('ca_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Insufficient permissions.', 'css-animations'));
        }
        
        delete_option('css_animations_settings');
        $this->init_options();
        
        wp_send_json_success(__('Settings reset to defaults!', 'css-animations'));
    }
}

// Initialize the plugin
new CSSAnimations();
