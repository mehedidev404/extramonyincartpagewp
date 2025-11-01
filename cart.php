add_action('woocommerce_before_cart_totals', 'custom_shipping_mode_selector');
add_action('woocommerce_review_order_before_payment', 'custom_shipping_mode_selector');
function custom_shipping_mode_selector() {
    // Ensure session is started
    if (!WC()->session->has_session()) {
        WC()->session->set_customer_session_cookie(true);
    }
    
    // Get saved selection from session if available
    $selected = WC()->session->get('custom_shipping_mode', 'pickup');
    ?>
    <div class="custom-shipping-mode-box" style="border:2px dashed #ccc; padding:20px; border-radius:12px; margin-bottom:20px;">
        <h4 style="font-weight:600; margin-bottom:15px;">Choose shipping mode</h4>
        <label style="display:block; margin-bottom:10px; cursor:pointer;">
            <input type="radio" name="shipping_mode" value="pickup" <?php checked($selected, 'pickup'); ?>>
            <span style="margin-left:8px;">Store Pick Up <strong>– Free</strong></span>
        </label>
        <label style="display:block; cursor:pointer;">
            <input type="radio" name="shipping_mode" value="delivery" <?php checked($selected, 'delivery'); ?>>
            <span style="margin-left:8px;">Delivery at home (within 3–6 PM) <strong>– $10.00</strong></span>
        </label>
    </div>
    <?php
}

// Save selection in WooCommerce session
add_action('wp_ajax_set_shipping_mode', 'set_shipping_mode_ajax');
add_action('wp_ajax_nopriv_set_shipping_mode', 'set_shipping_mode_ajax');
function set_shipping_mode_ajax() {
    if (isset($_POST['mode'])) {
        WC()->session->set('custom_shipping_mode', sanitize_text_field($_POST['mode']));
        wp_send_json_success(); // Better response
    }
    wp_die();
}

// Apply fee based on stored session data
add_action('woocommerce_cart_calculate_fees', 'apply_delivery_fee');
function apply_delivery_fee() {
    if (is_admin() && !defined('DOING_AJAX')) {
        return;
    }
    
    $mode = WC()->session->get('custom_shipping_mode');
    if ($mode === 'delivery') {
        WC()->cart->add_fee(__('Delivery at home (within 3–6 PM)', 'woocommerce'), 10);
    }
}

// Auto-refresh total when changing option (works on cart + checkout)
add_action('wp_footer', 'refresh_cart_totals_script');
function refresh_cart_totals_script() {
    if (is_cart() || is_checkout()) : ?>
    <script type="text/javascript">
        jQuery(function($){
            $(document).on('change', 'input[name="shipping_mode"]', function(){
                var mode = $(this).val();
                
                // Show loading indicator
                $('body').addClass('processing');
                
                $.post('<?php echo admin_url('admin-ajax.php'); ?>', {
                    action: 'set_shipping_mode',
                    mode: mode
                }, function(){
                    <?php if (is_cart()) : ?>
                        // For cart page
                        $('[name="update_cart"]').prop('disabled', false).trigger('click');
                    <?php else : ?>
                        // For checkout page
                        $('body').trigger('update_checkout');
                    <?php endif; ?>
                });
            });
        });
    </script>
    <?php endif;
}
