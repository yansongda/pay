<?php

declare(strict_types=1);

use Yansongda\Artful\Rocket;
use Yansongda\Pay\Exception\Exception;
use Yansongda\Pay\Exception\InvalidSignException;
use Yansongda\Pay\Plugin\Alipay\V2\AppCallbackPlugin;

it('签名参数为数组', function () {
    $plugin = new AppCallbackPlugin();

    $rocket = (new Rocket())->setParams([
        'alipay_trade_app_pay_response' => ['out_trade_no' => '1703141270', 'total_amount' => '0.01'],
        'sign' => ['x'],
    ]);

    $plugin->assembly($rocket, fn ($rocket) => $rocket);
})->throws(InvalidSignException::class, null, Exception::SIGN_EMPTY);

it('签名为空', function () {
    $plugin = new AppCallbackPlugin();

    $rocket = (new Rocket())->setParams([
        'alipay_trade_app_pay_response' => ['out_trade_no' => '1703141270', 'total_amount' => '0.01'],
    ]);

    $plugin->assembly($rocket, fn ($rocket) => $rocket);
})->throws(InvalidSignException::class, null, Exception::SIGN_EMPTY);
