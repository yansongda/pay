<?php

declare(strict_types=1);

use Yansongda\Artful\Exception\InvalidConfigException;
use Yansongda\Pay\CertManager;

beforeEach(function () {
    CertManager::clearCache();
});

describe('getPublicCert', function () {
    it('从文件获取', function () {
        $path = cert_path('alipayPublicCert.crt');

        expect(CertManager::getPublicCert($path))->toBe(file_get_contents($path));
    });

    it('从字符串获取', function () {
        $content = file_get_contents(cert_path('alipayPublicCert.crt'));

        expect(CertManager::getPublicCert($content))->toBe($content);
    });

    it('缓存命中', function () {
        $source = cert_path('alipayPublicCert.crt');
        $path = sys_get_temp_dir().'/'.uniqid('cert-manager-public-', true).'.crt';

        copy($source, $path);

        try {
            $first = CertManager::getPublicCert($path);
            file_put_contents($path, 'changed-cert-content');

            expect(CertManager::getPublicCert($path))->toBe($first);
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
    });
});

describe('getPublicCertInfo', function () {
    it('从文件获取', function () {
        $path = cert_path('alipayAppPublicCert.crt');
        $expected = openssl_x509_parse(file_get_contents($path));

        expect($expected)->toBeArray();
        expect(CertManager::getPublicCertInfo($path))->toBe($expected);
    });

    it('从字符串获取', function () {
        $content = file_get_contents(cert_path('alipayAppPublicCert.crt'));
        $expected = openssl_x509_parse($content);

        expect($expected)->toBeArray();
        expect(CertManager::getPublicCertInfo($content))->toBe($expected);
    });

    it('缓存命中', function () {
        $source = cert_path('alipayAppPublicCert.crt');
        $changed = file_get_contents(cert_path('wechatPublicKey.crt'));
        $path = sys_get_temp_dir().'/'.uniqid('cert-manager-public-info-', true).'.crt';

        copy($source, $path);

        try {
            $first = CertManager::getPublicCertInfo($path);
            file_put_contents($path, $changed);

            expect(CertManager::getPublicCertInfo($path))->toBe($first);
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
    });

    it('清空缓存后重新获取', function () {
        $source = cert_path('alipayAppPublicCert.crt');
        $changed = file_get_contents(cert_path('wechatPublicKey.crt'));
        $path = sys_get_temp_dir().'/'.uniqid('cert-manager-public-info-clear-', true).'.crt';

        copy($source, $path);

        try {
            $first = CertManager::getPublicCertInfo($path);
            file_put_contents($path, $changed);

            CertManager::clearCache();

            $second = CertManager::getPublicCertInfo($path);

            expect($second)->not->toBe($first);
            expect($second)->toBe(openssl_x509_parse($changed));
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
    });

    it('证书非法时抛出异常', function () {

        CertManager::getPublicCertInfo('invalid-cert-content');
    })->throws(InvalidConfigException::class, '配置异常: 解析证书失败');
});

describe('alipayGetAppCertSn', function () {
    it('从文件获取', function () {
        $path = cert_path('alipayAppPublicCert.crt');

        expect(CertManager::alipayGetAppCertSn($path))->toBe('e90dd23a37c5c7b616e003970817ff82');
    });

    it('从字符串获取', function () {
        $content = file_get_contents(cert_path('alipayAppPublicCert.crt'));

        expect(CertManager::alipayGetAppCertSn($content))->toBe('e90dd23a37c5c7b616e003970817ff82');
    });

    it('缓存命中', function () {
        $source = cert_path('alipayAppPublicCert.crt');
        $path = sys_get_temp_dir().'/'.uniqid('cert-manager-alipay-app-sn-', true).'.crt';

        copy($source, $path);

        try {
            $first = CertManager::alipayGetAppCertSn($path);
            file_put_contents($path, 'changed-cert-content');

            expect(CertManager::alipayGetAppCertSn($path))->toBe($first);
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
    });

    it('多租户隔离', function () {
        $path1 = cert_path('alipayAppPublicCert.crt');
        $path2 = cert_path('alipayPublicCert.crt');

        $sn1 = CertManager::alipayGetAppCertSn($path1);
        $sn2 = CertManager::alipayGetAppCertSn($path2);

        expect($sn2)->not->toBe($sn1);
        expect(CertManager::alipayGetAppCertSn($path1))->toBe($sn1);
        expect(CertManager::alipayGetAppCertSn($path2))->toBe($sn2);
    });
});

describe('alipayGetRootCertSn', function () {
    it('从文件获取', function () {
        $path = cert_path('alipayRootCert.crt');

        expect(CertManager::alipayGetRootCertSn($path))->toBe('687b59193f3f462dd5336e5abf83c5d8_02941eef3187dddf3d3b83462e1dfcf6');
    });

    it('从字符串获取', function () {
        $content = file_get_contents(cert_path('alipayRootCert.crt'));

        expect(CertManager::alipayGetRootCertSn($content))->toBe('687b59193f3f462dd5336e5abf83c5d8_02941eef3187dddf3d3b83462e1dfcf6');
    });

    it('缓存命中', function () {
        $source = cert_path('alipayRootCert.crt');
        $path = sys_get_temp_dir().'/'.uniqid('cert-manager-alipay-root-sn-', true).'.crt';

        copy($source, $path);

        try {
            $first = CertManager::alipayGetRootCertSn($path);
            file_put_contents($path, 'changed-cert-content');

            expect(CertManager::alipayGetRootCertSn($path))->toBe($first);
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
    });
});

describe('getPrivateCert', function () {
    it('从文件获取', function () {
        $path = cert_path('wechatAppPrivateKey.pem');

        expect(CertManager::getPrivateCert($path))->toBe(file_get_contents($path));
    });

    it('从字符串获取', function () {
        $key = file_get_contents(cert_path('wechatAppPrivateKey.pem'));
        $key = preg_replace('/-----BEGIN PRIVATE KEY-----|-----END PRIVATE KEY-----|\s+/', '', $key);

        $expected = "-----BEGIN RSA PRIVATE KEY-----\n"
            .wordwrap($key, 64, "\n", true)
            ."\n-----END RSA PRIVATE KEY-----";

        expect(CertManager::getPrivateCert($key))->toBe($expected);
    });
});

describe('clearCache', function () {
    it('清空缓存', function () {
        $source = cert_path('alipayPublicCert.crt');
        $path = sys_get_temp_dir().'/'.uniqid('cert-manager-clear-', true).'.crt';

        copy($source, $path);

        try {
            $first = CertManager::getPublicCert($path);
            file_put_contents($path, 'changed-cert-content');

            CertManager::clearCache();

            expect(CertManager::getPublicCert($path))->not->toBe($first);
            expect(CertManager::getPublicCert($path))->toBe('changed-cert-content');
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
    });

    it('清除微信证书', function () {
        CertManager::wechatSetCertBySerial('default', 'serial-1', 'cert-content');

        expect(CertManager::wechatGetCertBySerial('default', 'serial-1'))->not->toBeNull();

        CertManager::clearCache();

        expect(CertManager::wechatGetCertBySerial('default', 'serial-1'))->toBeNull();
    });

    it('使支付宝与银联缓存失效', function () {
        $path = cert_path('alipayAppPublicCert.crt');

        $sn1 = CertManager::alipayGetAppCertSn($path);
        CertManager::clearCache();
        $sn2 = CertManager::alipayGetAppCertSn($path);

        expect($sn2)->toBe($sn1);

        $rootPath = cert_path('alipayRootCert.crt');
        $rootSn1 = CertManager::alipayGetRootCertSn($rootPath);
        CertManager::clearCache();
        $rootSn2 = CertManager::alipayGetRootCertSn($rootPath);

        expect($rootSn2)->toBe($rootSn1);

        $pfxPath = cert_path('unipayAppCert.pfx');
        $password = '000000';

        if (is_file($pfxPath)) {
            $certs1 = CertManager::unipayGetPkcs12Certs($pfxPath, $password);
            $certId1 = CertManager::unipayGetCertId($pfxPath, $password);

            CertManager::clearCache();

            $certs2 = CertManager::unipayGetPkcs12Certs($pfxPath, $password);
            $certId2 = CertManager::unipayGetCertId($pfxPath, $password);

            expect($certs2)->toBe($certs1);
            expect($certId2)->toBe($certId1);
        }
    });
});

describe('unipayGetPkcs12Certs', function () {
    it('从文件获取', function () {
        $path = cert_path('unipayAppCert.pfx');
        $certs = CertManager::unipayGetPkcs12Certs($path, '000000');

        expect($certs)->toHaveKey('cert');
        expect($certs)->toHaveKey('pkey');
    });

    it('缓存命中', function () {
        $path = cert_path('unipayAppCert.pfx');

        $first = CertManager::unipayGetPkcs12Certs($path, '000000');
        $second = CertManager::unipayGetPkcs12Certs($path, '000000');

        expect($second)->toBe($first);
    });

    it('密码错误抛出异常', function () {

        CertManager::unipayGetPkcs12Certs(cert_path('unipayAppCert.pfx'), 'wrong_password');
    })->throws(InvalidConfigException::class, '配置异常: 读取证书失败，确认参数是否正确');
});

describe('unipayGetCertId', function () {
    it('从文件获取', function () {
        $path = cert_path('unipayAppCert.pfx');

        expect(CertManager::unipayGetCertId($path, '000000'))->toBe('69903319369');
    });

    it('缓存命中', function () {
        $path = cert_path('unipayAppCert.pfx');

        $first = CertManager::unipayGetCertId($path, '000000');
        $second = CertManager::unipayGetCertId($path, '000000');

        expect($second)->toBe($first);
    });

    it('非法证书抛出异常', function () {

        CertManager::unipayGetCertId('not-a-real-pkcs12-content', '000000');
    })->throws(InvalidConfigException::class, '配置异常: 读取证书失败，确认参数是否正确');
});

describe('getPublicCert 路径安全', function () {
    it('拒绝 ftp:// 等 stream wrapper 且不发起连接', function () {
        $server = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
        $name = (string) stream_socket_get_name($server, false);
        $port = (int) substr($name, strrpos($name, ':') + 1);
        $previous = ini_set('default_socket_timeout', '2');

        try {
            $url = "ftp://127.0.0.1:{$port}/cert.pem";

            expect(CertManager::getPublicCert($url))->toBe($url);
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
    })->skip(!filter_var(ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOLEAN), 'allow_url_fopen 未开启时无法观察连接');

    it('file:// 前缀仍按本地文件读取', function () {
        $path = cert_path('alipayPublicCert.crt');

        expect(CertManager::getPublicCert('file://'.$path))->toBe(file_get_contents($path));
    });

    it('拒绝 UNC 路径与含 NUL 字节的字符串', function () {
        $unc = '\\\\server\\share\\cert.crt';
        $nul = "-----BEGIN CERTIFICATE-----\0x";

        expect(CertManager::getPublicCert($unc))->toBe($unc);
        expect(CertManager::getPublicCert($nul))->toBe($nul);
    });

    it('超过 64 KiB 的文件不被读取', function () {
        $path = sys_get_temp_dir().'/'.uniqid('cert-manager-big-', true).'.crt';
        file_put_contents($path, str_repeat('A', 65537));

        try {
            expect(CertManager::getPublicCert($path))->toBe($path);

            $property = (new ReflectionClass(CertManager::class))->getProperty('cache');

            expect(array_keys($property->getValue()))->not->toContain('public_'.sha1($path));
        } finally {
            @unlink($path);
        }
    });

    it('证书内容透传不进入静态缓存', function () {
        $property = (new ReflectionClass(CertManager::class))->getProperty('cache');
        $before = count($property->getValue());

        for ($i = 0; $i < 20; ++$i) {
            $content = "-----BEGIN CERTIFICATE-----\n".str_repeat('A', 1024).$i."\n-----END CERTIFICATE-----";

            expect(CertManager::getPublicCert($content))->toBe($content);
        }

        expect(count($property->getValue()))->toBe($before);
    });
});

describe('getPrivateCert 路径安全', function () {
    it('原样返回 PKCS#8 PEM 文本', function () {
        $key = file_get_contents(cert_path('wechatAppPrivateKey.pem'));

        expect(CertManager::getPrivateCert($key))->toBe($key);
    });

    it('拒绝 stream wrapper 与超大文件，按私钥内容包装', function () {
        expect(CertManager::getPrivateCert('ftp://127.0.0.1:1/x'))->toContain('-----BEGIN RSA PRIVATE KEY-----');

        $path = sys_get_temp_dir().'/'.uniqid('cert-manager-big-key-', true).'.pem';
        file_put_contents($path, str_repeat('A', 65537));

        try {
            expect(CertManager::getPrivateCert($path))->toContain('-----BEGIN RSA PRIVATE KEY-----');
        } finally {
            @unlink($path);
        }
    });

    it('file:// 前缀仍按本地文件读取私钥', function () {
        $path = cert_path('wechatAppPrivateKey.pem');

        expect(CertManager::getPrivateCert('file://'.$path))->toBe(file_get_contents($path));
    });
});

