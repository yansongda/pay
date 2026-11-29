<?php

declare(strict_types=1);

namespace Yansongda\Pay\Config;

use Yansongda\Artful\Exception\InvalidConfigException;
use Yansongda\Pay\Exception\Exception;

class UnipayConfig extends AbstractConfig
{
    private string $mchCertPath = '';
    private string $mchCertPassword = '';
    private ?string $unipayPublicCertPath = null;
    private ?string $unipayRootCertPath = null;
    private ?string $unipayMiddleCertPath = null;
    private ?string $mchSecretKey = null;
    private ?string $notifyUrl = null;
    private ?string $mchId = null;
    private ?string $returnUrl = null;

    public function setMchCertPath(string $value): void
    {
        $this->mchCertPath = $value;
    }

    public function setMchCertPassword(string $value): void
    {
        $this->mchCertPassword = $value;
    }

    public function setUnipayPublicCertPath(?string $value): void
    {
        $this->unipayPublicCertPath = $value;
    }

    public function setUnipayRootCertPath(?string $value): void
    {
        $this->unipayRootCertPath = $value;
    }

    public function setUnipayMiddleCertPath(?string $value): void
    {
        $this->unipayMiddleCertPath = $value;
    }

    public function setMchSecretKey(?string $value): void
    {
        $this->mchSecretKey = $value;
    }

    public function setNotifyUrl(?string $value): void
    {
        $this->notifyUrl = $value;
    }

    public function setMchId(?string $value): void
    {
        $this->mchId = $value;
    }

    public function setReturnUrl(?string $value): void
    {
        $this->returnUrl = $value;
    }

    public function getMchCertPath(): string
    {
        return $this->mchCertPath;
    }

    public function getMchCertPassword(): string
    {
        return $this->mchCertPassword;
    }

    public function getUnipayPublicCertPath(): ?string
    {
        return $this->unipayPublicCertPath;
    }

    /**
     * 银联根证书（验签证书链信任锚），与 `unipay_middle_cert_path` 同时配置后
     * 才会校验回调报文中携带的 `signPubKeyCert`。
     */
    public function getUnipayRootCertPath(): ?string
    {
        return $this->unipayRootCertPath;
    }

    /**
     * 银联中间证书（验签证书链的中间 CA）。
     */
    public function getUnipayMiddleCertPath(): ?string
    {
        return $this->unipayMiddleCertPath;
    }

    public function getMchSecretKey(): ?string
    {
        return $this->mchSecretKey;
    }

    public function getNotifyUrl(): ?string
    {
        return $this->notifyUrl;
    }

    public function getMchId(): ?string
    {
        return $this->mchId;
    }

    public function getReturnUrl(): ?string
    {
        return $this->returnUrl;
    }

    /**
     * @throws InvalidConfigException 缺少必要配置参数
     */
    protected function validateRequired(): void
    {
        if (!empty($this->mchSecretKey)) {
            return;
        }

        $this->validateNotEmpty(
            ['mchCertPath', 'mchCertPassword'],
            Exception::CONFIG_UNIPAY_INVALID,
            '配置异常: 缺少银联配置'
        );
    }
}
