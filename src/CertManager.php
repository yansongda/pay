<?php

declare(strict_types=1);

namespace Yansongda\Pay;

use Yansongda\Artful\Exception\InvalidConfigException;
use Yansongda\Pay\Exception\Exception;
use Yansongda\Supports\Str;

class CertManager
{
    /**
     * 证书文件大小上限（银联/微信/支付宝证书 PEM 实际 1~3 KiB）。
     */
    private const MAX_CERT_FILE_SIZE = 65536;

    /**
     * 文件内容/证书解析结果缓存.
     *
     * 键格式: {type}_{sha1($key)}，如 "public_info_a1b2c3..."
     * 用于缓存: 证书文件内容、解析后的证书信息、支付宝 SN、银联证书 ID 等
     * 避免重复读取文件和重复解析证书.
     *
     * @var array<string, mixed>
     */
    private static array $cache = [];

    /**
     * 微信平台证书缓存.
     *
     * 结构: [$tenant][$serialNo] = $certContent
     * 用于: 微信回调验签时，根据证书序列号快速查找对应公钥证书
     * 支持多租户隔离，每个租户的证书缓存独立.
     *
     * @var array<string, array<string, string>>
     */
    private static array $wechatCerts = [];

    /**
     * 微信平台证书最近一次重新下载的时间.
     *
     * 结构: [$tenant] = unix 时间戳
     * 用于: 验签遇到未知证书序列号时限制重新下载的频率，
     * 避免每个携带任意 Wechatpay-Serial 的伪造回调都触发一次出站请求.
     *
     * @var array<string, int>
     */
    private static array $wechatCertsReloadedAt = [];

    public static function getPublicCert(string $key): string
    {
        $path = self::localCertPath($key);

        // 非本地文件：按「证书内容」原样返回，且不进入静态缓存（避免请求方可控字符串撑爆缓存）
        if (null === $path) {
            return $key;
        }

        return self::getCachedContent('public', $path, fn (string $k): string => (string) file_get_contents($k));
    }

    public static function getPrivateCert(string $key): string
    {
        $path = self::localCertPath($key);

        if (null !== $path) {
            return self::getCachedContent('private', $path, fn (string $k): string => (string) file_get_contents($k));
        }

        if (Str::startsWith($key, '-----BEGIN PRIVATE KEY-----')) {
            return $key;
        }

        return "-----BEGIN RSA PRIVATE KEY-----\n"
            .wordwrap($key, 64, "\n", true)
            ."\n-----END RSA PRIVATE KEY-----";
    }

    /**
     * 获取并缓存公钥证书解析结果。
     *
     * @return array<string, mixed>
     *
     * @throws InvalidConfigException 证书解析失败
     */
    public static function getPublicCertInfo(string $key): array
    {
        return self::getCachedContent('public_info', $key, function (string $k): array {
            $info = openssl_x509_parse(self::getPublicCert($k));

            if (false === $info) {
                throw new InvalidConfigException(Exception::CONFIG_CERT_PARSE_FAILED, '配置异常: 解析证书失败');
            }

            return $info;
        });
    }

    /**
     * 获取支付宝应用公钥证书序列号.
     *
     * @throws InvalidConfigException 证书解析失败
     */
    public static function alipayGetAppCertSn(string $key): string
    {
        return self::getCachedContent('alipay_app_cert_sn', $key, function (string $k): string {
            $ssl = self::getPublicCertInfo($k);

            return self::alipayGetCertSn($ssl['issuer'] ?? [], $ssl['serialNumber'] ?? '');
        });
    }

    /**
     * 获取支付宝根证书序列号.
     *
     * @throws InvalidConfigException 证书解析失败
     */
    public static function alipayGetRootCertSn(string $key): string
    {
        return self::getCachedContent('alipay_root_cert_sn', $key, function (string $k): string {
            $sn = '';
            $exploded = explode('-----END CERTIFICATE-----', self::getPublicCert($k));

            foreach ($exploded as $cert) {
                if (empty(trim($cert))) {
                    continue;
                }

                $ssl = openssl_x509_parse($cert.'-----END CERTIFICATE-----');

                if (false === $ssl) {
                    throw new InvalidConfigException(Exception::CONFIG_CERT_PARSE_FAILED, '配置异常: 解析 `alipay_root_cert` 失败');
                }

                $detail = self::alipayFormatCert($ssl);

                if ('sha1WithRSAEncryption' == $detail['signatureTypeLN'] || 'sha256WithRSAEncryption' == $detail['signatureTypeLN']) {
                    $sn .= self::alipayGetCertSn($detail['issuer'], $detail['serialNumber']).'_';
                }
            }

            return substr($sn, 0, -1);
        });
    }

    /**
     * 获取 PKCS12 证书内容（银联/翼支付等共用）.
     *
     * @return array<string, string>
     *
     * @throws InvalidConfigException 证书读取失败
     */
    public static function getPkcs12Certs(string $path, string $password): array
    {
        return self::getCachedContent('pkcs12', $path.$password, function () use ($path, $password): array {
            $content = is_file($path) ? file_get_contents($path) : $path;
            $certs = [];

            if (false === openssl_pkcs12_read($content, $certs, $password)) {
                throw new InvalidConfigException(Exception::CONFIG_CERT_PARSE_FAILED, '配置异常: 读取证书失败，确认参数是否正确');
            }

            return $certs;
        });
    }

    /**
     * 获取银联 PKCS12 证书内容.
     *
     * @return array<string, string>
     *
     * @throws InvalidConfigException 证书读取失败
     */
    public static function unipayGetPkcs12Certs(string $path, string $password): array
    {
        return self::getPkcs12Certs($path, $password);
    }

    /**
     * 获取银联证书序列号.
     *
     * @throws InvalidConfigException 证书解析失败
     */
    public static function unipayGetCertId(string $key, string $password): string
    {
        return self::getCachedContent('unipay_cert_id', $key.$password, function () use ($key, $password): string {
            $certs = self::unipayGetPkcs12Certs($key, $password);
            $ssl = openssl_x509_parse($certs['cert'] ?? '');

            if (false === $ssl) {
                throw new InvalidConfigException(Exception::CONFIG_CERT_PARSE_FAILED, '配置异常: 解析证书失败，请检查参数是否正确');
            }

            return $ssl['serialNumber'] ?? '';
        });
    }

    public static function clearCache(): void
    {
        self::$cache = [];
        self::$wechatCerts = [];
        self::$wechatCertsReloadedAt = [];
    }

    /**
     * 记录微信平台证书重新下载的时间.
     */
    public static function wechatSetCertsReloadedAt(string $tenant, int $time): void
    {
        self::$wechatCertsReloadedAt[$tenant] = $time;
    }

    /**
     * 获取微信平台证书最近一次重新下载的时间，未下载过时为 null.
     */
    public static function wechatGetCertsReloadedAt(string $tenant): ?int
    {
        return self::$wechatCertsReloadedAt[$tenant] ?? null;
    }

    /**
     * 设置微信平台证书缓存.
     */
    public static function wechatSetCertBySerial(string $tenant, string $serialNo, string $cert): void
    {
        self::$wechatCerts[$tenant][$serialNo] = $cert;
    }

    /**
     * 获取微信平台证书缓存.
     */
    public static function wechatGetCertBySerial(string $tenant, string $serialNo): ?string
    {
        return self::$wechatCerts[$tenant][$serialNo] ?? null;
    }

    /**
     * 获取所有微信平台证书缓存.
     *
     * @return array<string, string>
     */
    public static function wechatGetAllCertsBySerial(string $tenant): array
    {
        return self::$wechatCerts[$tenant] ?? [];
    }

    /**
     * 仅接受本地普通文件路径。
     *
     * 拒绝所有 stream wrapper（`ftp://`、`http://`、`php://` 等）与 UNC 路径（`\\host\share`），
     * 防止证书配置或报文值被当作远程 URL / 网络路径读取；`file://` 前缀视为本地并规范化为裸路径；
     * 超过大小上限的文件不视为证书文件，避免超大文件读入内存。
     */
    private static function localCertPath(string $key): ?string
    {
        $path = str_starts_with($key, 'file://') ? substr($key, 7) : $key;

        if ('' === $path || str_contains($path, '://') || str_starts_with($path, '\\\\') || str_contains($path, "\0")) {
            return null;
        }

        if (!is_file($path) || filesize($path) > self::MAX_CERT_FILE_SIZE) {
            return null;
        }

        return $path;
    }

    private static function getCachedContent(string $type, string $key, callable $loader): mixed
    {
        $cacheKey = $type.'_'.sha1($key);

        if (isset(self::$cache[$cacheKey])) {
            return self::$cache[$cacheKey];
        }

        self::$cache[$cacheKey] = $loader($key);

        return self::$cache[$cacheKey];
    }

    /**
     * @param array<string, mixed> $issuer
     */
    private static function alipayGetCertSn(array $issuer, string $serialNumber): string
    {
        return md5(self::alipayArrayToString(array_reverse($issuer)).$serialNumber);
    }

    /**
     * @param array<string, mixed> $array
     */
    private static function alipayArrayToString(array $array): string
    {
        $string = [];

        foreach ($array as $key => $value) {
            $string[] = $key.'='.$value;
        }

        return implode(',', $string);
    }

    /**
     * @param array<string, mixed> $ssl
     *
     * @return array<string, mixed>
     */
    private static function alipayFormatCert(array $ssl): array
    {
        if (str_starts_with($ssl['serialNumber'] ?? '', '0x')) {
            $ssl['serialNumber'] = self::alipayHexToDec($ssl['serialNumberHex'] ?? '');
        }

        return $ssl;
    }

    private static function alipayHexToDec(string $hex): string
    {
        $dec = '0';
        $len = strlen($hex);

        for ($i = 1; $i <= $len; ++$i) {
            $dec = bcadd(
                $dec,
                bcmul(strval(hexdec($hex[$i - 1])), bcpow('16', strval($len - $i), 0), 0),
                0
            );
        }

        return $dec;
    }
}
