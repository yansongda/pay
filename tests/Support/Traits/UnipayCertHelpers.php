<?php

declare(strict_types=1);

namespace Yansongda\Pay\Tests\Support\Traits;

use Yansongda\Pay\Config\UnipayConfig;

/**
 * Unipay Trait 测试 Helper。
 *
 * 构造银联验签材料：按银联规则（SHA256 摘要 + RSA）签名、生成攻击者自签证书，
 * 以及最小可用的 UnipayConfig。
 */
trait UnipayCertHelpers
{
    /**
     * 按银联规则签名：对内容 SHA256 摘要后用 RSA 私钥签名，返回 base64 签名值.
     */
    protected function unipaySign(string $contents, string $privateKeyPath): string
    {
        $privateKey = (string) file_get_contents($privateKeyPath);

        openssl_sign(hash('sha256', $contents), $sign, $privateKey, 'sha256');

        return base64_encode((string) $sign);
    }

    /**
     * 生成一对密钥 + 自签证书（模拟攻击者伪造的材料）.
     *
     * @return array{private_key: string, cert: string}
     */
    protected function unipaySelfSignedCert(string $commonName = 'attacker'): array
    {
        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        $csr = openssl_csr_new(['commonName' => $commonName], $key);
        $cert = openssl_csr_sign($csr, null, $key, 365);

        openssl_pkey_export($key, $privateKey);
        openssl_x509_export($cert, $certPem);

        return ['private_key' => (string) $privateKey, 'cert' => (string) $certPem];
    }

    /**
     * 使用自签私钥按银联规则签名.
     */
    protected function unipaySignWith(string $contents, string $privateKey): string
    {
        openssl_sign(hash('sha256', $contents), $sign, $privateKey, 'sha256');

        return base64_encode((string) $sign);
    }

    /**
     * 构造最小可用 UnipayConfig.
     *
     * @param array<string, mixed> $overrides
     */
    protected function unipayConfig(array $overrides = []): UnipayConfig
    {
        return new UnipayConfig(array_merge([
            'mch_secret_key' => 'foo',
            'unipay_public_cert_path' => cert_path('unipay-chain/leaf.cer'),
        ], $overrides));
    }
}
