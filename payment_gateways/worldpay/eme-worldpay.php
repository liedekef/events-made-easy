<?php

function eme_generate_worldpay_signature($md5_secret,$params_arr,$instId,$cartId,$currency,$amount) {
    $available = [
    'instId' => $instId,
    'cartId' => $cartId,
    'currency' => $currency,
    'amount' => $amount
    ];
    $parameters = [];
    foreach ($params_arr as $param) {
        $param = trim($param);
        if (array_key_exists($param, $available)) {
            $parameters[] = $available[$param];
        }
    }
    return md5((string) $md5_secret.':'.implode(':', $parameters));
}

?>
