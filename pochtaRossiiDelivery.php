<?php
/*
 * Plugin Name: Плагин доставки почтой России от CrazyStudio
 * Description: Плагин доставки почтой России
 * Version: 2.0.0
 * Author: CrazyStudio
 */

spl_autoload_register(function ($class) {
    if (strpos($class, 'pochtaRossiiDelivery\\') === 0) {        
        $relative_class = substr($class, strlen('pochtaRossiiDelivery\\'));

        $file = plugin_dir_path(__FILE__) . 'src/' . str_replace('\\', DIRECTORY_SEPARATOR, $relative_class) . '.php';

        if (file_exists($file)) {
            require_once $file;
        }
    }
});

add_filter('woocommerce_shipping_methods', function ($methods) {
    $methods['pickup_pochta_rossii_shipping_method'] = 'pochtaRossiiDelivery\shippingMethods\PickupPRShippingMethod';
    $methods['courier_pochta_rossii_shipping_method'] = 'pochtaRossiiDelivery\shippingMethods\CourierPRShippingMethod';
    
    return $methods;
});

add_action('plugins_loaded', function () {
    if (class_exists('WC_Order')) {
        new \pochtaRossiiDelivery\OrderHandler();
    }
});
?>