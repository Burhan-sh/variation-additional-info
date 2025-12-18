<?php
/**
 * Plugin Name: RJ Variation Additional Info
 * Plugin URI: https://rajuplastics.com
 * Description: WooCommerce Product Variation ke liye Additional Information field add karta hai. Har variation mein ek text box milega jisme aap kuch bhi store kar sakte ho.
 * Version: 1.0.0
 * Author: Raju Plastics
 * Author URI: https://rajuplastics.com
 * Text Domain: rj-variation-additional-info
 * Requires at least: 5.0
 * Requires PHP: 7.2
 * WC requires at least: 5.0
 * WC tested up to: 8.0
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

// Direct access block karo
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Check if WooCommerce is active
 */
function rj_vai_check_woocommerce_active() {
    if (!class_exists('WooCommerce')) {
        add_action('admin_notices', 'rj_vai_woocommerce_missing_notice');
        return false;
    }
    return true;
}

/**
 * WooCommerce missing notice
 */
function rj_vai_woocommerce_missing_notice() {
    ?>
    <div class="notice notice-error">
        <p><strong>RJ Variation Additional Info:</strong> <?php _e('Yeh plugin sirf tabhi kaam karegi jab WooCommerce active ho. Please WooCommerce install aur activate karo.', 'rj-variation-additional-info'); ?></p>
    </div>
    <?php
}

/**
 * Plugin initialization - WooCommerce active hone ke baad
 */
function rj_vai_init() {
    if (!rj_vai_check_woocommerce_active()) {
        return;
    }
    
    // Admin mein variation fields add karo
    add_action('woocommerce_variation_options_pricing', 'rj_vai_add_variation_field', 10, 3);
    
    // Variation data save karo
    add_action('woocommerce_save_product_variation', 'rj_vai_save_variation_field', 10, 2);
    
    // Frontend mein variation data load karo
    add_filter('woocommerce_available_variation', 'rj_vai_add_variation_data_to_frontend', 10, 3);
}
add_action('plugins_loaded', 'rj_vai_init');

/**
 * Variation mein Additional Information field add karo
 * 
 * @param int $loop - Variation index
 * @param array $variation_data - Variation ka data
 * @param WP_Post $variation - Variation post object
 */
function rj_vai_add_variation_field($loop, $variation_data, $variation) {
    $variation_id = $variation->ID;
    $additional_info = get_post_meta($variation_id, '_rj_additional_information', true);
    
    woocommerce_wp_textarea_input(
        array(
            'id'            => '_rj_additional_information[' . $loop . ']',
            'name'          => '_rj_additional_information[' . $loop . ']',
            'label'         => __('Additional Information', 'rj-variation-additional-info'),
            'placeholder'   => __('Variation ke baare mein extra information yahan likho...', 'rj-variation-additional-info'),
            'description'   => __('Yeh information variation ke saath store hogi', 'rj-variation-additional-info'),
            'desc_tip'      => true,
            'value'         => $additional_info,
            'wrapper_class' => 'form-row form-row-full',
        )
    );
}

/**
 * Variation Additional Information save karo
 * 
 * @param int $variation_id - Variation ID
 * @param int $loop - Variation index
 */
function rj_vai_save_variation_field($variation_id, $loop) {
    if (isset($_POST['_rj_additional_information'][$loop])) {
        $additional_info = sanitize_textarea_field($_POST['_rj_additional_information'][$loop]);
        update_post_meta($variation_id, '_rj_additional_information', $additional_info);
    }
}

/**
 * Frontend variation data mein Additional Information add karo
 * 
 * @param array $variation_data - Variation data array
 * @param WC_Product $product - Parent product
 * @param WC_Product_Variation $variation - Variation object
 * @return array
 */
function rj_vai_add_variation_data_to_frontend($variation_data, $product, $variation) {
    $variation_id = $variation->get_id();
    $additional_info = get_post_meta($variation_id, '_rj_additional_information', true);
    
    $variation_data['rj_additional_information'] = $additional_info;
    
    return $variation_data;
}

/**
 * Helper Function: Variation ID se Additional Information fetch karo
 * 
 * Usage: $info = rj_vai_get_additional_info($variation_id);
 * 
 * @param int $variation_id - Product Variation ID
 * @return string|false - Additional Information ya false agar nahi mili
 */
function rj_vai_get_additional_info($variation_id) {
    if (empty($variation_id) || !is_numeric($variation_id)) {
        return false;
    }
    
    // Check karo ki yeh valid variation hai
    $variation = wc_get_product($variation_id);
    if (!$variation || !$variation->is_type('variation')) {
        return false;
    }
    
    return get_post_meta($variation_id, '_rj_additional_information', true);
}

/**
 * Helper Function: Parent Product ID se sabhi variations ki Additional Information fetch karo
 * 
 * Usage: $all_info = rj_vai_get_all_variations_info($product_id);
 * 
 * @param int $product_id - Parent Variable Product ID
 * @return array - Array of variation_id => additional_info
 */
function rj_vai_get_all_variations_info($product_id) {
    $result = array();
    
    if (empty($product_id) || !is_numeric($product_id)) {
        return $result;
    }
    
    $product = wc_get_product($product_id);
    if (!$product || !$product->is_type('variable')) {
        return $result;
    }
    
    $variation_ids = $product->get_children();
    
    foreach ($variation_ids as $variation_id) {
        $additional_info = get_post_meta($variation_id, '_rj_additional_information', true);
        if (!empty($additional_info)) {
            $result[$variation_id] = $additional_info;
        }
    }
    
    return $result;
}

/**
 * REST API Endpoint: Variation ID se Additional Information fetch karo
 */
function rj_vai_register_rest_routes() {
    register_rest_route('rj-vai/v1', '/variation/(?P<id>\d+)', array(
        'methods'             => 'GET',
        'callback'            => 'rj_vai_rest_get_variation_info',
        'permission_callback' => '__return_true',
        'args'                => array(
            'id' => array(
                'validate_callback' => function($param) {
                    return is_numeric($param);
                }
            ),
        ),
    ));
    
    register_rest_route('rj-vai/v1', '/product/(?P<id>\d+)/variations', array(
        'methods'             => 'GET',
        'callback'            => 'rj_vai_rest_get_all_variations_info',
        'permission_callback' => '__return_true',
        'args'                => array(
            'id' => array(
                'validate_callback' => function($param) {
                    return is_numeric($param);
                }
            ),
        ),
    ));
}
add_action('rest_api_init', 'rj_vai_register_rest_routes');

/**
 * REST API Callback: Single variation info
 */
function rj_vai_rest_get_variation_info($request) {
    $variation_id = $request['id'];
    $additional_info = rj_vai_get_additional_info($variation_id);
    
    if ($additional_info === false) {
        return new WP_Error('invalid_variation', 'Invalid variation ID', array('status' => 404));
    }
    
    return array(
        'variation_id'          => (int) $variation_id,
        'additional_information' => $additional_info,
    );
}

/**
 * REST API Callback: Product ke sabhi variations info
 */
function rj_vai_rest_get_all_variations_info($request) {
    $product_id = $request['id'];
    $variations_info = rj_vai_get_all_variations_info($product_id);
    
    if (empty($variations_info)) {
        return new WP_Error('invalid_product', 'Invalid product ID or no variations found', array('status' => 404));
    }
    
    return array(
        'product_id'  => (int) $product_id,
        'variations'  => $variations_info,
    );
}

/**
 * Shortcode: Variation ki Additional Information display karo
 * 
 * Usage: [rj_variation_info id="123"]
 */
function rj_vai_shortcode($atts) {
    $atts = shortcode_atts(array(
        'id' => 0,
    ), $atts, 'rj_variation_info');
    
    $variation_id = intval($atts['id']);
    if (empty($variation_id)) {
        return '';
    }
    
    $additional_info = rj_vai_get_additional_info($variation_id);
    if (empty($additional_info)) {
        return '';
    }
    
    return '<div class="rj-variation-additional-info">' . esc_html($additional_info) . '</div>';
}
add_shortcode('rj_variation_info', 'rj_vai_shortcode');

/**
 * HPOS Compatibility declare karo
 */
add_action('before_woocommerce_init', function() {
    if (class_exists(\Automattic\WooCommerce\Utilities\FeaturesUtil::class)) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__, true);
    }
});
