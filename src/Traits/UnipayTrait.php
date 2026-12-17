<?php

declare(strict_types=1);

namespace Yansongda\Pay\Traits;

use Yansongda\Artful\Exception\InvalidConfigException;
use Yansongda\Artful\Exception\InvalidParamsException;
use Yansongda\Artful\Logger;
use Yansongda\Pay\CertManager;
use Yansongda\Pay\Config\UnipayConfig;
use Yansongda\Pay\Exception\Exception;
use Yansongda\Pay\Exception\InvalidSignException;
use Yansongda\Pay\Provider\Unipay;
use Yansongda\Supports\Collection;

use function Yansongda\Artful\get_radar_body;

trait UnipayTrait
{
    use ProviderConfigTrait;

    /**
     * 银联签名证书持有者标识（官方 acp-sdk 中 `UNIONPAY_CNNAME` 的校验值）。
     */
    private const UNIPAY_CERT_CN_NAME = '中国银联股份有限公司';

    /**
     * 报文中 `signPubKeyCert` 的最大长度（银联 PEM 证书实际 1~3 KiB）。
     */
    private const UNIPAY_MAX_CERT_LENGTH = 16384;

    /**
     * @throws InvalidParamsException
     */
    public static function getUnipayUrl(UnipayConfig $config, ?Collection $payload): string
    {
        $url = self::getRadarUrl($config, $payload);

        if (empty($url)) {
            throw new InvalidParamsException(Exception::PARAMS_UNIPAY_URL_MISSING, '参数异常: 银联 `_url` 参数缺失：你可能用错插件顺序，应该先使用 `业务插件`');
        }

        if (str_starts_with($url, 'http')) {
            return $url;
        }

        return Unipay::URL[$config->getMode()->value].$url;
    }

    /**
     * @throws InvalidParamsException
     */
    public static function getUnipayBody(?Collection $payload): string
    {
        $body = get_radar_body($payload);

        if (is_null($body)) {
            throw new InvalidParamsException(Exception::PARAMS_UNIPAY_BODY_MISSING, '参数异常: 银联 `_body` 参数缺失：你可能用错插件顺序，应该先使用 `AddPayloadBodyPlugin`');
        }

        return $body;
    }

    /**
     * @throws InvalidConfigException
     * @throws InvalidSignException
     */
    public static function verifyUnipaySign(UnipayConfig $config, string $contents, string $sign, ?string $signPublicKeyCert = null): void
    {
        if (empty($sign)) {
            throw new InvalidSignException(Exception::SIGN_EMPTY, '签名异常: 银联签名为空', func_get_args());
        }

        $public = $config->getUnipayPublicCertPath();

        if (empty($signPublicKeyCert) && empty($public)) {
            throw new InvalidConfigException(Exception::CONFIG_UNIPAY_INVALID, '配置异常： 缺少银联配置 -- [unipay_public_cert_path]');
        }

        $result = 1 === openssl_verify(
            hash('sha256', $contents),
            base64_decode($sign),
            CertManager::getPublicCert(self::getUnipayVerifyCert($config, $signPublicKeyCert, $public)),
            'sha256'
        );

        if (!$result) {
            throw new InvalidSignException(Exception::SIGN_ERROR, '签名异常: 验证银联签名失败', func_get_args());
        }
    }

    /**
     * 解析验签所用的银联证书。
     *
     * 报文中的 `signPubKeyCert` 由请求方完全控制，不能直接作为信任源：它只接受 PEM 证书文本，
     * 绝不当作文件路径 / URL 读取，也不写入 `CertManager` 静态缓存。按以下优先级处理
     * （参照银联官方 acp-sdk `CertUtil.verifyCertificate()` 的证书校验流程）：
     *
     * 1. 报文证书公钥与商户配置的验签证书一致：直接使用（兼容银联换证过渡期）；
     * 2. 配置了 `unipay_root_cert_path` 与 `unipay_middle_cert_path`：校验报文证书的
     *    有效期、证书链与持有者，全部通过后才使用；
     * 3. 其余情况（含报文证书不是 PEM 文本）：忽略报文证书，仅使用商户配置的 `unipay_public_cert_path`。
     *
     * @throws InvalidConfigException
     * @throws InvalidSignException
     */
    public static function getUnipayVerifyCert(UnipayConfig $config, ?string $signPublicKeyCert, ?string $configuredCert = null): string
    {
        $configuredCert = $configuredCert ?? $config->getUnipayPublicCertPath();

        if (empty($signPublicKeyCert)) {
            return (string) $configuredCert;
        }

        // 报文证书只接受 PEM 文本：绝不当作文件路径 / URL 读取，也不写入 CertManager 静态缓存
        if (!self::isUnipayPemCert($signPublicKeyCert)) {
            if (empty($configuredCert)) {
                throw new InvalidSignException(Exception::SIGN_UNIPAY_CERT_UNTRUSTED, '签名异常: 报文中的银联证书无法校验 -- 请配置 [unipay_public_cert_path]，或同时配置 [unipay_root_cert_path] 与 [unipay_middle_cert_path]');
            }

            Logger::warning('[Unipay] 报文中的 signPubKeyCert 不是 PEM 证书文本，已忽略并使用商户配置的验签证书', [
                'configured_cert' => $config->getUnipayPublicCertPath(),
            ]);

            return (string) $configuredCert;
        }

        if (!empty($configuredCert)
            && self::isSameUnipayPublicKey($signPublicKeyCert, CertManager::getPublicCert($configuredCert))) {
            return $signPublicKeyCert;
        }

        $rootCert = $config->getUnipayRootCertPath();
        $middleCert = $config->getUnipayMiddleCertPath();

        if (!empty($rootCert) && !empty($middleCert)) {
            self::assertUnipayCertTrusted($signPublicKeyCert, $rootCert, $middleCert);

            return $signPublicKeyCert;
        }

        if (empty($configuredCert)) {
            throw new InvalidSignException(Exception::SIGN_UNIPAY_CERT_UNTRUSTED, '签名异常: 报文中的银联证书无法校验 -- 请配置 [unipay_public_cert_path]，或同时配置 [unipay_root_cert_path] 与 [unipay_middle_cert_path]');
        }

        Logger::warning('[Unipay] 报文中的 signPubKeyCert 未通过信任校验，已忽略并使用商户配置的验签证书', [
            'configured_cert' => $config->getUnipayPublicCertPath(),
        ]);

        return (string) $configuredCert;
    }

    /**
     * @param array<string, mixed> $payload
     *
     * @throws InvalidConfigException
     */
    public static function getUnipaySignQra(UnipayConfig $config, array $payload): string
    {
        $key = $config->getMchSecretKey();

        if (empty($key)) {
            throw new InvalidConfigException(Exception::CONFIG_UNIPAY_INVALID, '配置异常: 缺少银联配置 -- [mch_secret_key]');
        }

        ksort($payload);

        $buff = '';

        foreach ($payload as $k => $v) {
            $buff .= ('sign' != $k && '' != $v && !is_array($v)) ? $k.'='.$v.'&' : '';
        }

        return strtoupper(md5($buff.'key='.$key));
    }

    /**
     * @param array<string, mixed> $destination
     *
     * @throws InvalidConfigException
     * @throws InvalidSignException
     */
    public static function verifyUnipaySignQra(UnipayConfig $config, array $destination): void
    {
        $sign = $destination['sign'] ?? null;

        if (empty($sign)) {
            throw new InvalidSignException(Exception::SIGN_EMPTY, '签名异常: 银联签名为空', $destination);
        }

        $key = $config->getMchSecretKey();

        if (empty($key)) {
            throw new InvalidConfigException(Exception::CONFIG_UNIPAY_INVALID, '配置异常: 缺少银联配置 -- [mch_secret_key]');
        }

        if (self::getUnipaySignQra($config, $destination) !== $sign) {
            throw new InvalidSignException(Exception::SIGN_ERROR, '签名异常: 验证银联签名失败', $destination);
        }
    }

    /**
     * 报文中的证书是否为 PEM 证书文本（拒绝路径 / URL / 超长内容）。
     */
    private static function isUnipayPemCert(string $cert): bool
    {
        $cert = ltrim($cert, "\xEF\xBB\xBF \t\n\r\0\x0B");

        return str_starts_with($cert, '-----BEGIN CERTIFICATE-----')
            && str_contains($cert, '-----END CERTIFICATE-----')
            && strlen($cert) <= self::UNIPAY_MAX_CERT_LENGTH;
    }

    /**
     * 校验报文证书是否可信：有效期 + 证书链 + 持有者。
     *
     * @throws InvalidConfigException
     * @throws InvalidSignException
     */
    private static function assertUnipayCertTrusted(string $cert, string $rootCert, string $middleCert): void
    {
        $rootCert = CertManager::getPublicCert($rootCert);
        $middleCert = CertManager::getPublicCert($middleCert);

        $certInfo = openssl_x509_parse($cert);
        $middleInfo = openssl_x509_parse($middleCert);
        $rootInfo = openssl_x509_parse($rootCert);

        if (false === $certInfo || false === $middleInfo || false === $rootInfo) {
            throw new InvalidConfigException(Exception::CONFIG_CERT_PARSE_FAILED, '配置异常: 解析银联证书失败');
        }

        foreach (['签名证书' => $certInfo, '中间证书' => $middleInfo, '根证书' => $rootInfo] as $name => $info) {
            if (!self::isCertInPeriod($info)) {
                throw new InvalidSignException(Exception::SIGN_UNIPAY_CERT_UNTRUSTED, '签名异常: 银联'.$name.'不在有效期内', [$info['name'] ?? '']);
            }
        }

        if ($certInfo['issuer'] !== $middleInfo['subject'] || $middleInfo['issuer'] !== $rootInfo['subject']) {
            throw new InvalidSignException(Exception::SIGN_UNIPAY_CERT_UNTRUSTED, '签名异常: 银联证书链不匹配', [$certInfo['issuer']]);
        }

        if (1 !== openssl_x509_verify($cert, $middleCert) || 1 !== openssl_x509_verify($middleCert, $rootCert)) {
            throw new InvalidSignException(Exception::SIGN_UNIPAY_CERT_UNTRUSTED, '签名异常: 银联证书链校验失败', [$certInfo['name'] ?? '']);
        }

        if (self::UNIPAY_CERT_CN_NAME !== self::getUnipayCertCnName($certInfo)) {
            throw new InvalidSignException(Exception::SIGN_UNIPAY_CERT_UNTRUSTED, '签名异常: 银联签名证书持有者不合法', [$certInfo['subject']['CN'] ?? '']);
        }
    }

    /**
     * 判断两个证书是否共用同一公钥（银联换证时公钥可能不变）。
     */
    private static function isSameUnipayPublicKey(string $certA, string $certB): bool
    {
        $keyA = @openssl_pkey_get_public($certA);
        $keyB = @openssl_pkey_get_public($certB);

        if (false === $keyA || false === $keyB) {
            return false;
        }

        $detailA = openssl_pkey_get_details($keyA);
        $detailB = openssl_pkey_get_details($keyB);

        if (false === $detailA || false === $detailB) {
            return false;
        }

        return hash_equals($detailA['key'], $detailB['key']);
    }

    /**
     * 证书是否处于有效期内。
     *
     * @param array<string, mixed> $info `openssl_x509_parse()` 的结果
     */
    private static function isCertInPeriod(array $info): bool
    {
        $now = time();

        return isset($info['validFrom_time_t'], $info['validTo_time_t'])
            && $info['validFrom_time_t'] <= $now
            && $now <= $info['validTo_time_t'];
    }

    /**
     * 提取证书持有者标识。
     *
     * 银联签名证书 CN 形如 `机构代码@机构号@中国银联股份有限公司@机构编号`，
     * 其中第 3 段为持有者名称（对齐官方 acp-sdk 的 `getIdentitiesFromCertficate()`）。
     *
     * @param array<string, mixed> $info `openssl_x509_parse()` 的结果
     */
    private static function getUnipayCertCnName(array $info): string
    {
        $cn = (string) ($info['subject']['CN'] ?? '');
        $parts = explode('@', $cn);

        return $parts[2] ?? $cn;
    }
}
