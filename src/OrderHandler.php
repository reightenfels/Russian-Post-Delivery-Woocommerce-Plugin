<?php
namespace pochtaRossiiDelivery;

class OrderHandler {
    public function __construct () {
        add_action('woocommerce_checkout_update_order_meta', [$this, 'updateOrderMeta'], 10, 2);
        add_action('woocommerce_checkout_order_processed', [$this, 'createRussianPostOrder']);
    }

    public function updateOrderMeta ($order_id, $data): void {
        $tariffDataPickup = WC()->session->get('pochta_rossii_tarification_pickup_result_data');
        $tariffDataCourier = WC()->session->get('pochta_rossii_tarification_courier_result_data');

        if ($tariffDataPickup) {
            update_post_meta($order_id, '_pochta_rossii_tarification_pickup_result_data', serialize($tariffDataPickup));
            WC()->session->set('pochta_rossii_tarification_pickup_result_data', null);
        }

        if ($tariffDataCourier) {
            update_post_meta($order_id, '_pochta_rossii_tarification_courier_result_data', serialize($tariffDataCourier));
            WC()->session->set('pochta_rossii_tarification_courier_result_data', null);
        }
    }

    public function createRussianPostOrder ($order_id): void {
        $order = wc_get_order($order_id);
        if (!$order) {
            error_log('PR: $order is null');
            return;
        } 

        $shipping_methods = $order->get_shipping_methods();
        if (empty($shipping_methods)) {
            error_log('PR: $shipping_methods is empty');
            return ;
        }

        $shipping_method = reset($shipping_methods);
        $shpping_method_id = $shipping_method->get_method_id();

        $pr_type = '';

        if ($shpping_method_id == 'pickup_pochta_rossii_shipping_method') {
            $pr_type = 'pickup';
        }
        elseif ($shpping_method_id == 'courier_pochta_rossii_shipping_method') {
            $pr_type = 'courier';
        }
        else {
            error_log('PR: shipping method is not a PR');
            return;
        }

        $tariff_data = get_post_meta($order_id, '_pochta_rossii_tarification_' . $pr_type .'_result_data', true) ? 
                        unserialize(get_post_meta($order_id, '_pochta_rossii_tarification_' . $pr_type . '_result_data', true)) :
                        array();
                        
        if (!$tariff_data) {
            error_log('PR: $tariff_data is null');
            return;
        }

        $shipment_type = $tariff_data['shipment_type'];
        $price = $tariff_data['price'] ?? 0;

        $shipping_method_obj = WC()->shipping()->get_shipping_methods()[$shpping_method_id];

        $guid_id = $shipping_method_obj->get_option('guidId');
        $guid_key = $shipping_method_obj->get_option('guidKey');

        if (!$guid_id || !$guid_key) {
            error_log('Не указаны GUID для Почты России');
            return;
        }

        $weightPerItem = $shipping_method_obj->get_option('weight');
        if (!$weightPerItem) {
            error_log('Не указан вес товара для доставки в настройках Почты России');
            return;
        }

        $totalQuantity = 0;
        foreach ($order->get_items() as $item) {
            $totalQuantity += $item->get_quantity();
        }

        $totalWeight = $weightPerItem * $totalQuantity;

        $fio = $order->get_billing_first_name() . ' ' . $order->get_billing_last_name();
        $phone = $order->get_billing_phone();
        $address = $order->get_billing_city() . ', ' . $order->get_billing_address_1();
        $zip = $order->get_billing_postcode();

        try {
            $order_lines = $this->createApiOrderLines($order, $weightPerItem);

            $api = new \pochtaRossiiDelivery\api\RussionPostApi($guid_id, $guid_key);
            $createOrderResult = $api->createOrder($order_id, $fio, $phone, $address, $zip, $totalWeight, $shipment_type, $price, $order_lines);

            error_log("✅ Заказ $order_id отправлен в Почту России");
        } catch (\Exception $e) {
            error_log("❌ Ошибка отправки заказа $order_id: " . $e->getMessage());
        }
    }

    public function createApiOrderLines ($order, $weightPerItem): array {
        $orderLines = array();

        $items = $order->get_items();

        foreach ($items as $item_id => $item) {
            $product = $item->get_product();

            if (!$product) {
                continue;
            }
            
            $code = $product->get_sku() ? $product->get_sku() : $product->get_id();
            $quantity = $item->get_quantity();
            $title = $product->get_title();
            $price = (int) round(($item->get_total() / $quantity) * 100);

            $orderLines[] = [
                'api_order_line_id' => $item_id,
                'api_order_type' => 'wordpress',
                'code' => $code,
                'quantity' => $quantity,
                'title' => $title,
                'value' => $price,
                'vat_rate' => -1,
                'weight' => $weightPerItem
            ];
        }

        return $orderLines;
    }
}
?>