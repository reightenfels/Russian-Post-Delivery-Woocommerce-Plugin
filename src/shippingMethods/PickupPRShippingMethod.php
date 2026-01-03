<?php
namespace pochtaRossiiDelivery\shippingMethods;

class PickupPRShippingMethod extends \pochtaRossiiDelivery\shippingMethods\AbstractPRShippingMethod {
    public function __construct ($instance_id = 0) {
        $this->id = 'pickup_pochta_rossii_shipping_method';
        $this->title = 'Доставка почтой России (самовывоз)';
        $this->method_description = 'Плагин доставки почтой России: самовывоз';
        $this->method_title = 'Доставка почтой России (самовывоз)';
        $this->enabled = 'yes';
        parent::__construct($instance_id);
    }

    public function get_tariff_type (): string {
        return 'pickup';
    }
}
?>