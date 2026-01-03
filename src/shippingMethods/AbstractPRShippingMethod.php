<?php
namespace pochtaRossiiDelivery\shippingMethods;

abstract class AbstractPRShippingMethod extends \WC_Shipping_Method {
    /**
     * Конструктор класса
     */
    public function __construct($instanceId = 0) {
        parent::__construct($instanceId);
        $this->init();
    }

    /**
     * Инициализируем настройки
    */
    function init() {
        // API настроек
        $this->init_form_fields(); // Мы можем перезаписать этот метод, чтобы добавить свои настройки
        $this->init_settings(); // This is part of the settings API. Loads settings you previously init.

        // Сохраняем настройки
        add_action( 'woocommerce_update_options_shipping_' . $this->id, array( $this, 'process_admin_options' ) );
    }

    function init_form_fields() { 
        $this->form_fields = array(
            'enabled' => array(
                    'title' => 'Enable',
                    'type' => 'checkbox',
                    'description' => 'Включить способ доставки',
                    'default' => 'yes'
                    ),
            'title' => array(
                'title' => 'Название',
                    'type' => 'text',
                    'description' => 'Название, отображаемое на сайте',
                    'default' => ''
                    ),
            'guidId' => array(
                'title' => 'Значение GuidID для API',
                    'type' => 'text',
                    'description' => 'Значение GuidID для API',
                    'default' => ''
                    ),
            'guidKey' => array(
                'title' => 'Значение GuidKey для API',
                    'type' => 'text',
                    'description' => 'Значение GuidKey для API',
                    'default' => ''
                    ),
            'weight' => array(
                'title' => 'Средний вес 1 товара, граммы',
                    'type' => 'number',
                    'description' => 'Вес товара',
                    'default' => 200
                    ),
        );
    }

    /**
     * Расчёт стоимости доставки
     */
    public function calculate_shipping( $package = array() ) {
        $cost = $this->calculate_cost_based_on_address($package);

        if ($cost <= 0) {
            return;
        }

        $rate = array( 
            'id'       => $this->id,
            'label'    => $this->title,
            'cost'     => $this->calculate_cost_based_on_address($package),
            'calc_tax' => 'per_item',
        );

        $this->add_rate($rate);
    }

    protected function calculate_cost_based_on_address($package): float {
        $guidId = $this->get_option('guidId');
        $guidKey = $this->get_option('guidKey');

        $russian_post_api = new \pochtaRossiiDelivery\api\RussionPostApi($guidId, $guidKey);

        $cart_total = $package['contents_cost'];

        $destination = $package['destination'];
        $address_1   = $destination['address_1'];
        $city        = $destination['city'];
        $state       = $destination['state'];
        $postcode    = $destination['postcode'];
        $country     = $destination['country'];

        $total_weight = (float)$this->get_option('weight') * WC()->cart->get_cart_contents_count();

        $address = $city . ', ' . $address_1;

        $tarification = NULL;

        $type = '';
        
        if ($this->id == 'pickup_pochta_rossii_shipping_method') {
            $tarification = $russian_post_api->getPickupTariffData($address, $postcode, $postcode, $cart_total, $total_weight);
            $type = 'pickup';
        }
        elseif($this->id == 'courier_pochta_rossii_shipping_method') {
            $tarification = $russian_post_api->getCourierTariffData($address, $postcode, $postcode, $cart_total, $total_weight);
            $type = 'courier';
        }

        $cost = $tarification['price'];

        $tariff_data = [
            'price' => $cost,
            'shipment_type' => $tarification['shipment_type']
        ];

        $wc_session_name = 'pochta_rossii_tarification_' . $type . '_result_data';

        WC()->session->set($wc_session_name, $tariff_data);

        if (get_current_user_id() == 3) {
            return 0;
        }

        return $cost;
    }

    public abstract function get_tariff_type (): string;
}
?>