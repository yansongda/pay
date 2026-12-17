# 接收银联回调

|   方法名    |               参数               |    返回值     |
|:--------:|:------------------------------:|:----------:|
| callback | 无/array/ServerRequestInterface | Collection |

## 例子

```php
Pay::config($this->config);

// 是的，你没有看错，就是这么简单！
$result = Pay::unipay()->callback();
```

## 参数

### 第一个参数

#### `null`

如果您没有传参，或传 `null` 则 `yansongda/pay` 会自动识别支付宝的回调请求并处理，通过 `Collection` 实例返回支付宝的处理参数

:::warning
建议仅在 php-fpm 下使用，swoole 方式请使用 `ServerRequestInterface` 参数传递方式
:::

#### `ServerRequestInterface`

推荐在 swoole 环境下传递此参数，传递此参数后， yansongda/pay 会自动进行后续处理

#### `array`

也可以自行解析请求参数，传递一个 array 会自动进行后续处理

### 第二个参数

第二个参数主要是传递相关自定义变量的，类似于 `web()` 中的 `_config` / `_method` 等参数。

例如，如果你想在回调的时候使用非默认配置，则可以 `Pay::unipay()->callback(null, ['_config' => 'yansongda'])` 切换为 `yansongda` 这个租户的配置信息。

## 证书信任策略

银联回调报文中会携带 `signPubKeyCert`（银联签名证书）。该字段由请求方控制，因此 SDK 不会直接把它当作信任源，而是按以下优先级处理：

1. 报文证书公钥与 `unipay_public_cert_path` 配置的证书一致：直接使用该证书验签；
2. 同时配置了 `unipay_root_cert_path` 与 `unipay_middle_cert_path`：校验报文证书的**有效期**、**证书链**（中间证书 → 根证书）与**持有者**（CN 中的 `中国银联股份有限公司`），全部通过后才使用；
3. 其余情况：忽略报文证书，仅使用 `unipay_public_cert_path` 验签。

报文中的 `signPubKeyCert` 只接受 **PEM 证书文本**（`-----BEGIN CERTIFICATE-----` 开头、不超过 16 KiB）；
路径、URL 或其它内容一律忽略（走上述第 3 条），既不会当作文件读取，也不会写入证书缓存。

:::warning
若只配置了 `unipay_public_cert_path`，银联换发新证书后请及时更新证书文件，否则回调验签会失败。
:::

```php
Pay::config([
    'unipay' => [
        'default' => [
            // ...
            'unipay_public_cert_path' => __DIR__.'/Cert/acp_prod_verify_sign.cer',
            // 选填：同时配置根证书与中间证书后，银联换证期可自动跟随报文证书
            'unipay_root_cert_path' => __DIR__.'/Cert/acp_prod_root.cer',
            'unipay_middle_cert_path' => __DIR__.'/Cert/acp_prod_middle.cer',
        ],
    ],
]);
```
