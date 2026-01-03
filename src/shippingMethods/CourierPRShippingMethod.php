<?php
namespace pochtaRossiiDelivery\shippingMethods;

class CourierPRShippingMethod extends \pochtaRossiiDelivery\shippingMethods\AbstractPRShippingMethod {
    public function __construct ($instance_id = 0) {
        $this->id = 'courier_pochta_rossii_shipping_method';
        $this->title = 'Доставка почтой России (курьер)';
        $this->method_description = 'Плагин доставки почтой России: курьерская доставка';
        $this->method_title = 'Доставка почтой России (курьер)';
        $this->enabled = 'yes';
        parent::__construct($instance_id);
    }

    public function get_tariff_type (): string {
        return 'courier';
    }
}
?>