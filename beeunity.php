<?php
/**
 * Plugin Name: BeeUnity - Predictive Analytics for Community Beekeeping
 * Plugin URI: https://beeunity.makueni.org
 * Description: A deep learning-powered WordPress plugin for predictive analytics in community beekeeping in Makueni County. Features include hive colonization prediction, disease/pest detection, yield optimization, and market connectivity.
 * Version: 2.0.0
 * Author: Matthew B
 * Author URI: https://matthewsb.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: beeunity
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 7.4
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('BEEUNITY_VERSION', '2.2.0');
define('BEEUNITY_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('BEEUNITY_PLUGIN_URL', plugin_dir_url(__FILE__));
define('BEEUNITY_PLUGIN_FILE', __FILE__);
define('BEEUNITY_PLUGIN_BASENAME', plugin_basename(__FILE__));

// Matthew's Bee Estate - Hive Locations
// Location: Near Kiatine Primary School, Makueni Sub-County, Makueni County, Kenya
// Distance: 3.5 km from Wote Town
// Hive 6 is the CENTRAL beehive reference point at GPS: -1.773918, 37.591284
define('BEEUNITY_HIVES', [
    6 => ['lat' => -1.773918, 'lon' => 37.591284, 'name' => 'Hive 6 ⭐ (Central)', 'central' => true],
    1 => ['lat' => -1.772350, 'lon' => 37.592544, 'name' => 'Hive 1'],
    2 => ['lat' => -1.773990, 'lon' => 37.591450, 'name' => 'Hive 2'],
    3 => ['lat' => -1.774491, 'lon' => 37.591403, 'name' => 'Hive 3'],
    4 => ['lat' => -1.774371, 'lon' => 37.591403, 'name' => 'Hive 4'],
    5 => ['lat' => -1.774246, 'lon' => 37.591352, 'name' => 'Hive 5'],
    7 => ['lat' => -1.773954, 'lon' => 37.591218, 'name' => 'Hive 7'],
    8 => ['lat' => -1.773833, 'lon' => 37.591188, 'name' => 'Hive 8'],
    9 => ['lat' => -1.773732, 'lon' => 37.591146, 'name' => 'Hive 9'],
]);

// Google Earth Engine API Key
define('BEEUNITY_GEE_API_KEY', 'AIzaSyAepo9I-UeR1CJw22PzDp0XfbSm0gSS4HM');

// Data collection date range
define('BEEUNITY_DATA_START_DATE', '2023-01-01');
define('BEEUNITY_DATA_END_DATE', '2025-12-31');

/**
 * Main BeeUnity Class
 */
class BeeUnity {
    
    private static $instance = null;
    
    /**
     * Get singleton instance
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Constructor
     */
    private function __construct() {
        $this->includes();
        $this->init_hooks();
    }
    
    /**
     * Include required files
     */
    private function includes() {
        // Core classes
        require_once BEEUNITY_PLUGIN_DIR . 'includes/class-beeunity-activator.php';
        require_once BEEUNITY_PLUGIN_DIR . 'includes/class-beeunity-deactivator.php';
        require_once BEEUNITY_PLUGIN_DIR . 'includes/class-beeunity-db.php';
        
        // Check if REST class exists in beeunity plugin, otherwise create a local one
        if (!class_exists('BeeUnity_REST')) {
            require_once BEEUNITY_PLUGIN_DIR . 'includes/class-beeunity-rest.php';
        }
        
        // Data collection modules
        require_once BEEUNITY_PLUGIN_DIR . 'includes/data-collection/class-openmeteo-api.php';
        require_once BEEUNITY_PLUGIN_DIR . 'includes/data-collection/class-gee-api.php';
        require_once BEEUNITY_PLUGIN_DIR . 'includes/data-collection/class-data-processor.php';
        
        // Deep learning modules
        require_once BEEUNITY_PLUGIN_DIR . 'includes/ml/class-ml-engine.php';
        require_once BEEUNITY_PLUGIN_DIR . 'includes/ml/class-colonization-predictor.php';
        require_once BEEUNITY_PLUGIN_DIR . 'includes/ml/class-disease-detector.php';
        require_once BEEUNITY_PLUGIN_DIR . 'includes/ml/class-yield-optimizer.php';
        
        // Admin interface
        require_once BEEUNITY_PLUGIN_DIR . 'admin/class-beeunity-admin.php';
        require_once BEEUNITY_PLUGIN_DIR . 'admin/class-beeunity-dashboard.php';
        
        // Public interface
        require_once BEEUNITY_PLUGIN_DIR . 'public/class-beeunity-public.php';
        
        // Premier Dashboard (Frontend)
        if (file_exists(BEEUNITY_PLUGIN_DIR . 'includes/class-premier-dashboard.php')) {
            require_once BEEUNITY_PLUGIN_DIR . 'includes/class-premier-dashboard.php';
        }
        
        // Marketplace
        require_once BEEUNITY_PLUGIN_DIR . 'includes/marketplace/class-marketplace.php';
        
        // Utilities
        require_once BEEUNITY_PLUGIN_DIR . 'includes/class-beeunity-i18n.php';
        require_once BEEUNITY_PLUGIN_DIR . 'includes/class-beeunity-ajax.php';
    }
    
    /**
     * Initialize hooks
     */
    private function init_hooks() {
        // Activation and deactivation
        register_activation_hook(__FILE__, ['BeeUnity_Activator', 'activate']);
        register_deactivation_hook(__FILE__, ['BeeUnity_Deactivator', 'deactivate']);
        
        // Load text domain
        add_action('plugins_loaded', [$this, 'load_textdomain']);
        
        // Initialize components
        add_action('init', [$this, 'init_components']);
        
        // Enqueue scripts and styles
        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_assets']);
        add_action('wp_enqueue_scripts', [$this, 'enqueue_public_assets']);
        
        // AJAX handlers
        add_action('wp_ajax_beeunity_fetch_predictions', ['BeeUnity_Ajax', 'fetch_predictions']);
        add_action('wp_ajax_beeunity_detect_diseases', ['BeeUnity_Ajax', 'detect_diseases']);
        add_action('wp_ajax_beeunity_get_hive_data', ['BeeUnity_Ajax', 'get_hive_data']);
        add_action('wp_ajax_beeunity_get_optimal_points', ['BeeUnity_Ajax', 'get_optimal_points']);
        add_action('wp_ajax_beeunity_sync_data', ['BeeUnity_Ajax', 'sync_data']);
        
        // Cron jobs for data collection
        add_action('beeunity_daily_data_sync', ['BeeUnity_Data_Processor', 'sync_daily_data']);
    }
    
    /**
     * Load text domain for translations
     */
    public function load_textdomain() {
        load_plugin_textdomain('beeunity', false, dirname(BEEUNITY_PLUGIN_BASENAME) . '/languages');
    }
    
    /**
     * Initialize plugin components
     */
    public function init_components() {
        // Initialize REST API
        if (class_exists('BeeUnity_REST')) {
            new BeeUnity_REST();
        }
        
        // Initialize admin
        if (is_admin()) {
            BeeUnity_Admin::get_instance();
        }
        
        // Initialize public
        BeeUnity_Public::get_instance();
        
        // Initialize marketplace
        BeeUnity_Marketplace::get_instance();
        
        // Register Premier Dashboard shortcode
        add_shortcode('beeunity_premier', [$this, 'render_premier_dashboard']);
    }
    
    /**
     * Render Premier Dashboard shortcode
     */
    public function render_premier_dashboard($atts) {
        // Enqueue premier dashboard assets
        wp_enqueue_style('beeunity-premier-css', BEEUNITY_PLUGIN_URL . 'admin/views/css/premier-dashboard.css', [], BEEUNITY_VERSION);
        wp_enqueue_script('beeunity-premier-js', BEEUNITY_PLUGIN_URL . 'includes/js/premier-dashboard.js', ['jquery'], BEEUNITY_VERSION, true);
        
        wp_localize_script('beeunity-premier-js', 'beeunityPremier', [
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('beeunity_premier'),
            'restUrl' => rest_url('beeunity/v1/'),
        ]);
        
        // Include the dashboard template
        ob_start();
        if (file_exists(BEEUNITY_PLUGIN_DIR . 'includes/class-premier-dashboard.php')) {
            $dashboard = new BeeUnity_Premier_Dashboard();
            echo $dashboard->render_premier_dashboard();
        } else {
            echo '<div style="padding: 20px; background: #fff3cd; border: 1px solid #ffc107; border-radius: 8px;"><p>⚠️ Premier Dashboard template not found.</p></div>';
        }
        return ob_get_clean();
    }
    
    /**
     * Enqueue admin assets
     */
    public function enqueue_admin_assets($hook) {
        if (strpos($hook, 'beeunity') === false) {
            return;
        }
        
        // CSS
        wp_enqueue_style('beeunity-admin', BEEUNITY_PLUGIN_URL . 'admin/css/beeunity-admin.css', [], BEEUNITY_VERSION);
        wp_enqueue_style('chart-js', 'https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.min.css', [], '4.4.0');
        wp_enqueue_style('leaflet', 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css', [], '1.9.4');
        
        // JavaScript
        wp_enqueue_script('chart-js', 'https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js', [], '4.4.0', true);
        wp_enqueue_script('leaflet', 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js', [], '1.9.4', true);
        wp_enqueue_script('tensorflow-js', 'https://cdn.jsdelivr.net/npm/@tensorflow/tfjs@4.11.0/dist/tf.min.js', [], '4.11.0', true);
        wp_enqueue_script('beeunity-admin', BEEUNITY_PLUGIN_URL . 'admin/js/beeunity-admin.js', ['jquery', 'chart-js', 'leaflet'], BEEUNITY_VERSION, true);
        
        // Localize script
        wp_localize_script('beeunity-admin', 'beeunityAdmin', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('beeunity-admin-nonce'),
            'hives' => BEEUNITY_HIVES,
            'i18n' => [
                'loading' => __('Loading...', 'beeunity'),
                'error' => __('An error occurred', 'beeunity'),
                'success' => __('Success!', 'beeunity'),
            ]
        ]);
    }
    
    /**
     * Enqueue public assets
     */
    public function enqueue_public_assets() {
        wp_enqueue_style('beeunity-public', BEEUNITY_PLUGIN_URL . 'public/css/beeunity-public.css', [], BEEUNITY_VERSION);
        wp_enqueue_script('beeunity-public', BEEUNITY_PLUGIN_URL . 'public/js/beeunity-public.js', ['jquery'], BEEUNITY_VERSION, true);
        
        wp_localize_script('beeunity-public', 'beeunityPublic', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('beeunity-public-nonce'),
        ]);
    }
}

/**
 * Initialize the plugin
 */
function beeunity() {
    return BeeUnity::get_instance();
}

// Start the plugin
beeunity();
