<?php

declare(strict_types=1);

use Yansongda\Artful\Artful;
use Yansongda\Artful\Contract\ConfigInterface;
use Yansongda\Artful\Exception\InvalidConfigException;
use Yansongda\Artful\Exception\InvalidParamsException;
use Yansongda\Pay\CertManager;
use Yansongda\Pay\Config\UnipayConfig;
use Yansongda\Pay\Enum\PayMode;
use Yansongda\Pay\Exception\Exception;
use Yansongda\Pay\Exception\InvalidSignException;
use Yansongda\Supports\Collection;
use Yansongda\Pay\Tests\Stubs\UnipayTraitStub;
use Yansongda\Pay\Tests\Support\Traits\UnipayCertHelpers;

uses(UnipayCertHelpers::class);

it('银联验签', function () {
    $contents = "accNo=ORRSXWY1kMr8UJNxGx9xKPuO0Uhm8JT8aQV3sWswJfIsj/grkjauH4soyAtiqB9XwQotZOwmUAs/pkMupUkfiX9npdFGGEUEc5gqq+lcEwyD7tLmd2WBzRvcEvvjAKMKwTCFDxmQbIrP48ocIVhPoZ87ZQtQM5MIyJYedrzPRlt6BzRddUPGU1gJwDA8APDx3iyNl8EAfenJw7DUDZimmhbE1VSRmQm/iqgJurI7juq/6ztDHZHv4ys1eN9JYkwhcKxCjsWpwXTSy0PGvDXhsAZsDuNXHsjI8JLhHXvTDaU2+gc289LZPiwpr4Ah/reIuPWrIHubchYm2XTqQlUAaw==&accessType=0&bizType=000201&currencyCode=156&encoding=utf-8&exchangeRate=0&merId=777290058167151&orderId=yansongda20220908132206&queryId=782209081322060674028&respCode=00&respMsg=success&settleAmt=1&settleCurrencyCode=156&settleDate=0908&signMethod=01&signPubKeyCert=-----BEGIN CERTIFICATE-----\r
MIIEYzCCA0ugAwIBAgIFEDkwhTQwDQYJKoZIhvcNAQEFBQAwWDELMAkGA1UEBhMC\r
Q04xMDAuBgNVBAoTJ0NoaW5hIEZpbmFuY2lhbCBDZXJ0aWZpY2F0aW9uIEF1dGhv\r
cml0eTEXMBUGA1UEAxMOQ0ZDQSBURVNUIE9DQTEwHhcNMjAwNzMxMDExOTE2WhcN\r
MjUwNzMxMDExOTE2WjCBljELMAkGA1UEBhMCY24xEjAQBgNVBAoTCUNGQ0EgT0NB\r
MTEWMBQGA1UECxMNTG9jYWwgUkEgT0NBMTEUMBIGA1UECxMLRW50ZXJwcmlzZXMx\r
RTBDBgNVBAMMPDA0MUA4MzEwMDAwMDAwMDgzMDQwQOS4reWbvemTtuiBlOiCoeS7\r
veaciemZkOWFrOWPuEAwMDAxNjQ5NTCCASIwDQYJKoZIhvcNAQEBBQADggEPADCC\r
AQoCggEBAMHNa81t44KBfUWUgZhb1YTx3nO9DeagzBO5ZEE9UZkdK5+2IpuYi48w\r
eYisCaLpLuhrwTced19w2UR5hVrc29aa2TxMvQH9s74bsAy7mqUJX+mPd6KThmCr\r
t5LriSQ7rDlD0MALq3yimLvkEdwYJnvyzA6CpHntP728HIGTXZH6zOL0OAvTnP8u\r
RCHZ8sXJPFUkZcbG3oVpdXQTJVlISZUUUhsfSsNdvRDrcKYY+bDWTMEcG8ZuMZzL\r
g0N+/spSwB8eWz+4P87nGFVlBMviBmJJX8u05oOXPyIcZu+CWybFQVcS2sMWDVZy\r
sPeT3tPuBDbFWmKQYuu+gT83PM3G6zMCAwEAAaOB9DCB8TAfBgNVHSMEGDAWgBTP\r
cJ1h6518Lrj3ywJA9wmd/jN0gDBIBgNVHSAEQTA/MD0GCGCBHIbvKgEBMDEwLwYI\r
KwYBBQUHAgEWI2h0dHA6Ly93d3cuY2ZjYS5jb20uY24vdXMvdXMtMTQuaHRtMDkG\r
A1UdHwQyMDAwLqAsoCqGKGh0dHA6Ly91Y3JsLmNmY2EuY29tLmNuL1JTQS9jcmw3\r
NTAwMy5jcmwwCwYDVR0PBAQDAgPoMB0GA1UdDgQWBBTmzk7XEM/J/sd+wPrMils3\r
9rJ2/DAdBgNVHSUEFjAUBggrBgEFBQcDAgYIKwYBBQUHAwQwDQYJKoZIhvcNAQEF\r
BQADggEBAJLbXxbJaFngROADdNmNUyVxPtbAvK32Ia0EjgDh/vjn1hpRNgvL4flH\r
NsGNttCy8afLJcH8UnFJyGLas8v/P3UKXTJtgrOj1mtothv7CQa4LUYhzrVw3UhL\r
4L1CTtmE6D1Kf3+c2Fj6TneK+MoK9AuckySjK5at6a2GQi18Y27gVF88Nk8bp1lJ\r
vzOwPKd8R7iGFotuF4/8GGhBKR4k46EYnKCodyIhNpPdQfpaN5AKeS7xeLSbFvPJ\r
HYrtBsI48jUK/WKtWBJWhFH+Gty+GWX0e5n2QHXHW6qH62M0lDo7OYeyBvG1mh9u\r
Q0C300Eo+XOoO4M1WvsRBAF13g9RPSw=\r
-----END CERTIFICATE-----&traceNo=067402&traceTime=0908132206&txnAmt=1&txnSubType=01&txnTime=20220908132206&txnType=01&version=5.1.0";
    $sign = 'JeA4S2+6TbGo9yjXDUvV5A2E3oJbunoCcZ66exN6xR3OH/5PNDK1VSV1Mq7XhVdxzkTeREUveiOYHalqoagRkh71nsHVvruwGbk6azygXSaawuO5tF67UIqNd4Mbufwh1KhbVpEkKbOETUvRhFcdon0fulE97I83eMSk52INHt8E1xk8NdbhyUadSlp+Uv30AKx70PpQbTGmVS3PJfd+Whj0b7LnvZKeC+BS1kUOtIKlcZO+gBoTigvCIJqj51kBrcBCs+x+VaeGm7EYBBhGSERpfQhQ4n+eJBwLdBeZ0/dNbo3iELjvVMx0n9KoW4klvUJhaH5LALA8pV02SbZv4Q==';

    UnipayTraitStub::verifyUnipaySign(UnipayTraitStub::getProviderConfig('unipay'), $contents, $sign);

    expect(true)->toBeTrue();

    Artful::get(ConfigInterface::class)->set('unipay.default.unipay_public_cert_path', null);
    UnipayTraitStub::verifyUnipaySign(new UnipayConfig(['mch_secret_key' => 'foo']), $contents, $sign);
})->throws(InvalidConfigException::class, '配置异常： 缺少银联配置 -- [unipay_public_cert_path]', Exception::CONFIG_UNIPAY_INVALID);

it('银联验签为空', function () {
    UnipayTraitStub::verifyUnipaySign(new UnipayConfig(['mch_secret_key' => 'foo']), '', '');
})->throws(InvalidSignException::class, '签名异常: 银联签名为空', Exception::SIGN_EMPTY);

it('获取银联 URL', function () {
    $config = new UnipayConfig(['mch_secret_key' => 'foo']);

    expect(UnipayTraitStub::getUnipayUrl($config, new Collection(['_url' => 'https://yansongda.cn'])))->toEqual('https://yansongda.cn');
    expect(UnipayTraitStub::getUnipayUrl($config, new Collection(['_url' => '/api/v1/yansongda'])))->toEqual('https://gateway.95516.com/api/v1/yansongda');
    expect(UnipayTraitStub::getUnipayUrl(new UnipayConfig(['mch_secret_key' => 'foo', 'mode' => PayMode::SERVICE]), new Collection(['_service_url' => '/api/v1/service/yansongda'])))->toEqual('https://gateway.95516.com/api/v1/service/yansongda');
    expect(UnipayTraitStub::getUnipayUrl(new UnipayConfig(['mch_secret_key' => 'foo', 'mode' => PayMode::SERVICE]), new Collection(['_url' => '/foo', '_service_url' => '/api/v1/service/yansongda'])))->toEqual('https://gateway.95516.com/api/v1/service/yansongda');

    UnipayTraitStub::getUnipayUrl($config, new Collection([]));
})->throws(InvalidParamsException::class, null, Exception::PARAMS_UNIPAY_URL_MISSING);

it('获取银联请求 body', function () {
    expect(UnipayTraitStub::getUnipayBody(new Collection(['_body' => 'https://yansongda.cn'])))->toEqual('https://yansongda.cn');

    UnipayTraitStub::getUnipayBody(new Collection([]));
})->throws(InvalidParamsException::class, null, Exception::PARAMS_UNIPAY_BODY_MISSING);

it('获取银联 QRA 签名', function () {
    $config = UnipayTraitStub::getProviderConfig('unipay', ['_config' => 'qra']);

    $payload = [
        'out_trade_no' => 'pos-qra-20240106163401',
        'body' => '测试商品',
        'total_fee' => 1,
        'mch_create_ip' => '127.0.0.1',
        'auth_code' => '131969896307360385',
        'op_device_id' => '123',
        'terminal_info' => json_encode([
            'device_type' => '07',
            'terminal_id' => '123',
        ]),
        'service' => 'unified.trade.micropay',
        'charset' => 'UTF-8',
        'sign_type' => 'MD5',
        'mch_id' => 'QRA29045311KKR1',
        'nonce_str' => 'UhxOr4kzerPGku9wCaVQyfd1zisoAnAm',
    ];

    expect(UnipayTraitStub::getUnipaySignQra($config, $payload))->toEqual('DB571C2F75C657B42485CD07470F0FB9');

    UnipayTraitStub::getUnipaySignQra(new UnipayConfig(['mch_cert_path' => 'foo', 'mch_cert_password' => 'bar']), $payload);
})->throws(InvalidConfigException::class, null, Exception::CONFIG_UNIPAY_INVALID);

it('银联 QRA 验签', function () {
    $payload = [
        'charset' => 'UTF-8',
        'code' => '9999999',
        'err_code' => 'NOAUTH',
        'err_msg' => '此商家涉嫌违规，收款功能已被限制，暂无法支付。商家可以登录微信商户平台/微信支付商家助手小程序查看原因和解决方案。',
        'mch_id' => 'QRA29045311KKR1',
        'need_query' => 'N',
        'nonce_str' => 'UhxOr4kzerPGku9wCaVQyfd1zisoAnAm',
        'result_code' => '1',
        'sign' => '4B9B2AA73A05CBC32CFDCB4456E12EBA',
        'sign_type' => 'MD5',
        'status' => '0',
        'transaction_id' => '95516000379952690603566602920171',
        'version' => '2.0',
    ];

    /** @var UnipayConfig $config */
    $config = UnipayTraitStub::getProviderConfig('unipay', ['_config' => 'qra']);

    UnipayTraitStub::verifyUnipaySignQra($config, $payload);
    expect(true)->toBeTrue();

    UnipayTraitStub::verifyUnipaySignQra(new UnipayConfig(['mch_cert_path' => 'foo', 'mch_cert_password' => 'bar']), $payload);
})->throws(InvalidConfigException::class, null, Exception::CONFIG_UNIPAY_INVALID);

it('银联 QRA 验签失败', function () {
    $payload = [
        'charset' => 'UTF-8',
        'code' => '9999999',
        'err_code' => 'NOAUTH',
        'err_msg' => '此商家涉嫌违规，收款功能已被限制，暂无法支付。商家可以登录微信商户平台/微信支付商家助手小程序查看原因和解决方案。',
        'mch_id' => 'QRA29045311KKR1',
        'need_query' => 'N',
        'nonce_str' => 'UhxOr4kzerPGku9wCaVQyfd1zisoAnAm',
        'result_code' => '1',
        'sign' => '4B9B2AA73A05CBC32CFDCB4456E12EB1',
        'sign_type' => 'MD5',
        'status' => '0',
        'transaction_id' => '95516000379952690603566602920171',
        'version' => '2.0',
    ];

    /** @var UnipayConfig $config */
    $config = UnipayTraitStub::getProviderConfig('unipay', ['_config' => 'qra']);

    UnipayTraitStub::verifyUnipaySignQra($config, $payload);
})->throws(InvalidSignException::class, null, Exception::SIGN_ERROR);

it('银联 QRA 验签为空', function () {
    $payload = [
        'charset' => 'UTF-8',
        'code' => '9999999',
        'err_code' => 'NOAUTH',
        'err_msg' => '此商家涉嫌违规，收款功能已被限制，暂无法支付。商家可以登录微信商户平台/微信支付商家助手小程序查看原因和解决方案。',
        'mch_id' => 'QRA29045311KKR1',
        'need_query' => 'N',
        'nonce_str' => 'UhxOr4kzerPGku9wCaVQyfd1zisoAnAm',
        'result_code' => '1',
        'sign_type' => 'MD5',
        'status' => '0',
        'transaction_id' => '95516000379952690603566602920171',
        'version' => '2.0',
    ];

    /** @var UnipayConfig $config */
    $config = UnipayTraitStub::getProviderConfig('unipay', ['_config' => 'qra']);

    UnipayTraitStub::verifyUnipaySignQra($config, $payload);
})->throws(InvalidSignException::class, null, Exception::SIGN_EMPTY);

it('银联报文证书与配置验签证书公钥一致时正常验签', function () {
    $contents = 'orderId=yansongda&respCode=00&txnAmt=1';
    $sign = $this->unipaySign($contents, cert_path('unipay-chain/leaf.key'));

    UnipayTraitStub::verifyUnipaySign(
        $this->unipayConfig(),
        $contents,
        $sign,
        (string) file_get_contents(cert_path('unipay-chain/leaf.cer'))
    );

    // 报文证书公钥与配置一致：即便未配置根/中间证书也应通过
    expect(true)->toBeTrue();
});

it('银联报文证书被攻击者自签时被忽略并验签失败', function () {
    $contents = 'orderId=yansongda&respCode=00&txnAmt=1';
    $attacker = $this->unipaySelfSignedCert();
    $sign = $this->unipaySignWith($contents, $attacker['private_key']);

    // 商户配置的是真实验签证书，攻击者用自签证书 + 自签私钥伪造
    UnipayTraitStub::verifyUnipaySign($this->unipayConfig(), $contents, $sign, $attacker['cert']);
})->throws(InvalidSignException::class, null, Exception::SIGN_ERROR);

it('银联报文证书未通过证书链校验时被拒绝', function () {
    $contents = 'orderId=yansongda&respCode=00&txnAmt=1';
    $attacker = $this->unipaySelfSignedCert();
    $sign = $this->unipaySignWith($contents, $attacker['private_key']);

    $config = $this->unipayConfig([
        'unipay_root_cert_path' => cert_path('unipay-chain/root.cer'),
        'unipay_middle_cert_path' => cert_path('unipay-chain/middle.cer'),
    ]);

    UnipayTraitStub::verifyUnipaySign($config, $contents, $sign, $attacker['cert']);
})->throws(InvalidSignException::class, null, Exception::SIGN_UNIPAY_CERT_UNTRUSTED);

it('银联报文证书通过根证书与中间证书校验后正常验签', function () {
    $contents = 'orderId=yansongda&respCode=00&txnAmt=1';
    $sign = $this->unipaySign($contents, cert_path('unipay-chain/leaf.key'));

    $config = new UnipayConfig([
        'mch_secret_key' => 'foo',
        // 报文证书与配置证书不一致，但可由根证书 + 中间证书推导出信任链
        'unipay_public_cert_path' => cert_path('unipayCertPublicKey.cer'),
        'unipay_root_cert_path' => cert_path('unipay-chain/root.cer'),
        'unipay_middle_cert_path' => cert_path('unipay-chain/middle.cer'),
    ]);

    UnipayTraitStub::verifyUnipaySign($config, $contents, $sign, (string) file_get_contents(cert_path('unipay-chain/leaf.cer')));

    expect(true)->toBeTrue();
});

it('银联未配置验签证书且未配置根与中间证书时拒绝报文证书', function () {
    $contents = 'orderId=yansongda&respCode=00&txnAmt=1';
    $sign = $this->unipaySign($contents, cert_path('unipay-chain/leaf.key'));

    UnipayTraitStub::verifyUnipaySign(
        new UnipayConfig(['mch_secret_key' => 'foo']),
        $contents,
        $sign,
        (string) file_get_contents(cert_path('unipay-chain/leaf.cer'))
    );
})->throws(InvalidSignException::class, null, Exception::SIGN_UNIPAY_CERT_UNTRUSTED);

it('银联报文证书已过期时被拒绝', function () {
    $config = $this->unipayConfig([
        'unipay_root_cert_path' => cert_path('unipay-chain/root.cer'),
        'unipay_middle_cert_path' => cert_path('unipay-chain/middle.cer'),
    ]);

    UnipayTraitStub::verifyUnipaySign($config, 'orderId=yansongda', 'c2ln', (string) file_get_contents(cert_path('unipay-chain/expired.cer')));
})->throws(InvalidSignException::class, '签名异常: 银联签名证书不在有效期内', Exception::SIGN_UNIPAY_CERT_UNTRUSTED);

it('银联报文证书持有者不是银联时被拒绝', function () {
    $config = $this->unipayConfig([
        'unipay_root_cert_path' => cert_path('unipay-chain/root.cer'),
        'unipay_middle_cert_path' => cert_path('unipay-chain/middle.cer'),
    ]);

    UnipayTraitStub::verifyUnipaySign($config, 'orderId=yansongda', 'c2ln', (string) file_get_contents(cert_path('unipay-chain/wrong-cn.cer')));
})->throws(InvalidSignException::class, '签名异常: 银联签名证书持有者不合法', Exception::SIGN_UNIPAY_CERT_UNTRUSTED);

it('银联报文证书链 DN 衔接不上时被拒绝', function () {
    $config = $this->unipayConfig([
        'unipay_root_cert_path' => cert_path('unipay-chain/root.cer'),
        'unipay_middle_cert_path' => cert_path('unipay-chain/middle.cer'),
    ]);

    // 中间证书冒充签名证书：issuer/subject 对不上
    UnipayTraitStub::verifyUnipaySign($config, 'orderId=yansongda', 'c2ln', (string) file_get_contents(cert_path('unipay-chain/middle.cer')));
})->throws(InvalidSignException::class, '签名异常: 银联证书链不匹配', Exception::SIGN_UNIPAY_CERT_UNTRUSTED);

it('银联报文证书链签名校验失败时被拒绝', function () {
    $config = $this->unipayConfig([
        'unipay_root_cert_path' => cert_path('unipay-chain/root.cer'),
        'unipay_middle_cert_path' => cert_path('unipay-chain/middle.cer'),
    ]);

    // DN 与中间证书完全一致的自签证书：DN 能对上，但签名验不过
    UnipayTraitStub::verifyUnipaySign($config, 'orderId=yansongda', 'c2ln', (string) file_get_contents(cert_path('unipay-chain/fake-middle.cer')));
})->throws(InvalidSignException::class, '签名异常: 银联证书链校验失败', Exception::SIGN_UNIPAY_CERT_UNTRUSTED);

it('银联根证书无法解析时抛出配置异常', function () {
    $config = $this->unipayConfig([
        // 报文证书与配置证书不同，才会进入证书链校验
        'unipay_public_cert_path' => cert_path('unipayCertPublicKey.cer'),
        'unipay_root_cert_path' => 'not-a-cert',
        'unipay_middle_cert_path' => cert_path('unipay-chain/middle.cer'),
    ]);

    UnipayTraitStub::verifyUnipaySign($config, 'orderId=yansongda', 'c2ln', (string) file_get_contents(cert_path('unipay-chain/leaf.cer')));
})->throws(InvalidConfigException::class, '配置异常: 解析银联证书失败', Exception::CONFIG_CERT_PARSE_FAILED);

it('银联未配置验签证书但配置了根与中间证书时使用报文证书', function () {
    $contents = 'orderId=yansongda&respCode=00&txnAmt=1';
    $sign = $this->unipaySign($contents, cert_path('unipay-chain/leaf.key'));

    $config = new UnipayConfig([
        'mch_secret_key' => 'foo',
        'unipay_root_cert_path' => cert_path('unipay-chain/root.cer'),
        'unipay_middle_cert_path' => cert_path('unipay-chain/middle.cer'),
    ]);

    UnipayTraitStub::verifyUnipaySign($config, $contents, $sign, (string) file_get_contents(cert_path('unipay-chain/leaf.cer')));

    expect(true)->toBeTrue();
});


it('银联报文证书 CN 不含机构信息时被拒绝', function () {
    $config = $this->unipayConfig([
        'unipay_root_cert_path' => cert_path('unipay-chain/root.cer'),
        'unipay_middle_cert_path' => cert_path('unipay-chain/middle.cer'),
    ]);

    UnipayTraitStub::verifyUnipaySign($config, 'orderId=yansongda', 'c2ln', (string) file_get_contents(cert_path('unipay-chain/plain-cn.cer')));
})->throws(InvalidSignException::class, '签名异常: 银联签名证书持有者不合法', Exception::SIGN_UNIPAY_CERT_UNTRUSTED);

it('银联配置证书无法解析但报文证书链可信时正常验签', function () {
    $contents = 'orderId=yansongda&respCode=00&txnAmt=1';
    $sign = $this->unipaySign($contents, cert_path('unipay-chain/leaf.key'));

    $config = $this->unipayConfig([
        'unipay_public_cert_path' => 'not-a-cert',
        'unipay_root_cert_path' => cert_path('unipay-chain/root.cer'),
        'unipay_middle_cert_path' => cert_path('unipay-chain/middle.cer'),
    ]);

    UnipayTraitStub::verifyUnipaySign($config, $contents, $sign, (string) file_get_contents(cert_path('unipay-chain/leaf.cer')));

    expect(true)->toBeTrue();
});

it('银联解析验签证书时默认取配置的验签证书', function () {
    expect(UnipayTraitStub::getUnipayVerifyCert($this->unipayConfig(), null))
        ->toEqual(cert_path('unipay-chain/leaf.cer'));
});

it('银联报文证书与配置验签证书公钥一致时直接返回报文证书', function () {
    $pem = (string) file_get_contents(cert_path('unipay-chain/leaf.cer'));

    expect(UnipayTraitStub::getUnipayVerifyCert($this->unipayConfig(), $pem))->toEqual($pem);
});

it('银联报文证书为本地文件路径时被忽略且不读取该文件', function () {
    $contents = 'orderId=yansongda&respCode=00&txnAmt=1';
    $attacker = $this->unipaySelfSignedCert();
    $path = sys_get_temp_dir().'/'.uniqid('unipay-cert-path-', true).'.pem';
    file_put_contents($path, $attacker['cert']);

    try {
        $sign = $this->unipaySignWith($contents, $attacker['private_key']);

        // 若报文证书被当作路径读取，攻击者签名就会验签通过；此处必须验签失败（回落商户配置证书）
        expect(fn () => UnipayTraitStub::verifyUnipaySign($this->unipayConfig(), $contents, $sign, $path))
            ->toThrow(InvalidSignException::class, null, Exception::SIGN_ERROR);

        $property = (new ReflectionClass(CertManager::class))->getProperty('cache');

        expect(array_keys($property->getValue()))->not->toContain('public_'.sha1($path));
    } finally {
        @unlink($path);
    }
});

it('银联报文证书为 file:// 路径时被忽略', function () {
    $contents = 'orderId=yansongda&respCode=00&txnAmt=1';
    $attacker = $this->unipaySelfSignedCert();
    $path = sys_get_temp_dir().'/'.uniqid('unipay-cert-file-', true).'.pem';
    file_put_contents($path, $attacker['cert']);

    try {
        $sign = $this->unipaySignWith($contents, $attacker['private_key']);

        expect(fn () => UnipayTraitStub::verifyUnipaySign($this->unipayConfig(), $contents, $sign, 'file://'.$path))
            ->toThrow(InvalidSignException::class, null, Exception::SIGN_ERROR);
    } finally {
        @unlink($path);
    }
});

it('银联报文证书为 ftp:// URL 时不发起连接', function () {
    $server = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
    $name = (string) stream_socket_get_name($server, false);
    $port = (int) substr($name, strrpos($name, ':') + 1);
    $previous = ini_set('default_socket_timeout', '2');

    try {
        $contents = 'orderId=yansongda&respCode=00&txnAmt=1';
        $sign = $this->unipaySign($contents, cert_path('unipay-chain/leaf.key'));

        // 报文证书是 URL -> 被忽略，仅使用商户配置的证书验签（签名本身合法，因此通过）
        UnipayTraitStub::verifyUnipaySign($this->unipayConfig(), $contents, $sign, "ftp://127.0.0.1:{$port}/x");

        $read = [$server];
        $write = null;
        $except = null;

        expect(stream_select($read, $write, $except, 0))->toBe(0);
    } finally {
        if (false !== $previous) {
            ini_set('default_socket_timeout', $previous);
        }

        fclose($server);
    }
})->skip(!filter_var(ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOLEAN), 'allow_url_fopen 未开启时容器无法观察连接');

it('银联报文证书超过长度上限时被忽略', function () {
    $contents = 'orderId=yansongda&respCode=00&txnAmt=1';
    $sign = $this->unipaySign($contents, cert_path('unipay-chain/leaf.key'));
    $pem = "-----BEGIN CERTIFICATE-----\n".str_repeat('A', 20000)."\n-----END CERTIFICATE-----";

    // 超长报文证书被忽略 -> 使用商户配置的证书验签（签名合法，因此通过）
    UnipayTraitStub::verifyUnipaySign($this->unipayConfig(), $contents, $sign, $pem);

    expect(true)->toBeTrue();
});

it('银联报文证书不写入静态缓存', function () {
    $contents = 'orderId=yansongda&respCode=00&txnAmt=1';
    $sign = $this->unipaySign($contents, cert_path('unipay-chain/leaf.key'));

    $property = (new ReflectionClass(CertManager::class))->getProperty('cache');

    // 预热：配置的验签证书读取后会进入缓存
    UnipayTraitStub::verifyUnipaySign($this->unipayConfig(), $contents, $sign);

    $before = count($property->getValue());

    for ($i = 0; $i < 50; ++$i) {
        $pem = "-----BEGIN CERTIFICATE-----\n".str_repeat('A', 1024).$i."\n-----END CERTIFICATE-----";

        UnipayTraitStub::verifyUnipaySign($this->unipayConfig(), $contents, $sign, $pem);
    }

    expect(count($property->getValue()))->toBe($before);
});

it('银联报文证书非 PEM 且未配置验签证书时抛出证书不可信异常', function () {
    expect(fn () => UnipayTraitStub::getUnipayVerifyCert(new UnipayConfig(['mch_secret_key' => 'foo']), '/etc/hosts'))
        ->toThrow(InvalidSignException::class, null, Exception::SIGN_UNIPAY_CERT_UNTRUSTED);
});

it('银联报文证书缺少 END 标记时被忽略', function () {
    $contents = 'orderId=yansongda&respCode=00&txnAmt=1';
    $sign = $this->unipaySign($contents, cert_path('unipay-chain/leaf.key'));

    // 只有 BEGIN 标记、缺少 END 标记 -> 视为非 PEM，回落商户配置的验签证书（签名合法，因此通过）
    UnipayTraitStub::verifyUnipaySign($this->unipayConfig(), $contents, $sign, "-----BEGIN CERTIFICATE-----\nAAAA");

    expect(true)->toBeTrue();
});

