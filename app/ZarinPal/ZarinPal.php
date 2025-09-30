<?php

    namespace App\ZarinPal;

    use App\ZarinPal\Curl;
    use OpenApi\Annotations\Post;

    class ZarinPal{
        private static $merchant_id = "584c1c09-2f4e-434b-946a-929e46ef06c2";
        private static $callback_url = "http://localhost:8000/api/Payment/Port/factor";
        private static $url_auth = "https://sandbox.zarinpal.com/pg/v4/payment/request.json";
        private static $url_pay = "https://sandbox.zarinpal.com/pg/StartPay/";
        private static $url_verify = "https://sandbox.zarinpal.com/pg/v4/payment/verify.json";

        public static function pay(string $amount, string $description = "no description"){
            $result = Curl::sendRequest(
                url:self::$url_auth,
                post_fields:[
                    "merchant_id" => self::$merchant_id,
                    "amount" => $amount,
                    "callback_url" => self::$callback_url,
                    "description" => $description,
                ]
            );
            
            $result = json_decode($result, true);

            return self::$url_pay . $result['data']['authority'];
        }

        public static function verify(int $amount, string $authority){
            $result = Curl::sendRequest(
                url : self::$url_verify,
                post_fields: [
                    "merchant_id" => self::$merchant_id,
                    "amount" => $amount,
                    "authority" => $authority
                ]
            );

            return json_decode($result, true);
        }
    }
