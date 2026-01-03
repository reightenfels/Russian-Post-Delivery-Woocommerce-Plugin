<?php
namespace pochtaRossiiDelivery\api;

class RussionPostApi {
    private $pickupTarificationUrl = 'https://widget.pochta.ru/api/pvz/pick_up_tariff_public';
    private $courierTarificationUrl = 'https://widget.pochta.ru/api/pvz/courier_tariff_public';
    private $createOrderUrl = 'https://cms.pochta.ru/api/cms/orders_public';

    private $guidId;
    private $guidKey;

    function __construct ($guidId, $guidKey) {
        $this->guidId = $guidId;
        $this->guidKey = $guidKey;
    }

    /**
     * Возвращает данные о тарифе доставки с самовывозом по указанному адресу
     * 
     * @param string $address
     * @param string $regionZip
     * @param string $zip
     * @param string $itemsPrice
     * @param string $totalWeight
     */
    public function getPickupTariffData ($address, $regionZip, $zip, $itemsPrice, $totalWeight) {
        $params = [
            "order" => [
                "account_id" => $this->guidId,
                "account_type" => "wordpress",
                "shipping_address" => [
                    "full_locality_name" => $address,
                    "location" => [
                        "region_zip" => $regionZip,
                        "zip" => $zip
                    ]
                ],
                "items_price" => $itemsPrice,
                "total_weight" => $totalWeight
            ]
        ];

        $ch = curl_init($this->pickupTarificationUrl);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);

        $res_json = curl_exec($ch);

        if (curl_error($ch)) {
            error_log(curl_error($ch));
        }

        curl_close($ch);

        $res = json_decode($res_json, true);

        return $res[0];
    }

    /**
     * Возвращает данные о тарифе доставки курьером по указанному адресу
     * 
     * @param string $address
     * @param string $regionZip
     * @param string $zip
     * @param string $itemsPrice
     * @param string $totalWeight
     */
    public function getCourierTariffData ($address, $regionZip, $zip, $itemsPrice, $totalWeight) {
        $params = [
            "order" => [
                "account_id" => $this->guidId,
                "account_type" => "wordpress",
                "shipping_address" => [
                    "full_locality_name" => $address,
                    "location" => [
                        "region_zip" => $regionZip,
                        "zip" => $zip
                    ]
                ],
                "items_price" => $itemsPrice,
                "total_weight" => $totalWeight
            ]
        ];

        $ch = curl_init($this->courierTarificationUrl);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);

        $res_json = curl_exec($ch);

        if (curl_error($ch)) {
            error_log(curl_error($ch));
        }

        curl_close($ch);

        $res = json_decode($res_json, true);

        return $res[0];
    }

    /**
     * Создает заказ
     * 
     * @param int $orderId
     * @param string $clientFio
     * @param string $clientPhone
     * @param string $address
     * @param string $zip
     * @param float $weight
     * @param string $shipmentType
     * @param float $price
     * @param array $orderLines
     */
    public function createOrder ($orderId, $clientFio, $clientPhone, $address, $zip, $weight, $shipmentType, $price, $orderLines) {
        $params = [
            "user" => [
                "guid_id" => $this->guidId,
                "guid_key" => $this->guidKey,
                "cms_version" => "1.3"
            ],
            "order" => [
                "api_order_id" => $orderId,
                "api_order_type" => "wordpress",
                "financial_status" => "paid",
                "fio_plugin" => $clientFio,
                "insr_value_plugin" => 3000,
                "order_lines" => $orderLines,
                "payment_plugin" => 3000,
                "phone_plugin" => $clientPhone,
                "shipment_address_plugin" => "$zip, $address",
                "shipment_index_plugin" => "$zip",
                "shipment_type" => $shipmentType,
                "shop_delivery_cost" => $price * 100,
                "weight" => $weight
            ]
        ];

        $ch = curl_init($this->createOrderUrl);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);

        $res_json = curl_exec($ch);

        if (curl_error($ch)) {
            error_log(curl_error($ch));
        }

        curl_close($ch);

        $res = json_decode($res_json, true);

        return $res;
    }   
}
?>