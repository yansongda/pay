<?php

declare(strict_types=1);

namespace Yansongda\Pay\Provider;

use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Psr7\ServerRequest;
use Psr\Http\Message\MessageInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Yansongda\Artful\Artful;
use Yansongda\Artful\Exception\ContainerException;
use Yansongda\Artful\Exception\InvalidParamsException;
use Yansongda\Artful\Exception\ServiceNotFoundException;
use Yansongda\Artful\Rocket;
use Yansongda\Pay\Action\WechatAction;
use Yansongda\Pay\Contract\ProviderInterface;
use Yansongda\Pay\Enum\PayMode;
use Yansongda\Pay\Event;
use Yansongda\Pay\Event\CallbackReceived;
use Yansongda\Pay\Event\MethodCalled;
use Yansongda\Pay\Pay;
use Yansongda\Pay\Plugin\Wechat\V3\CallbackPlugin;
use Yansongda\Pay\Plugin\Wechat\Virtual\CallbackPlugin as VirtualCallbackPlugin;
use Yansongda\Pay\Shortcut\Wechat\PayScoreShortcut;
use Yansongda\Supports\Collection;
use Yansongda\Supports\Str;

/**
 * @method Collection|Rocket app(array<string, mixed> $order)      APP 支付
 * @method Collection|Rocket mini(array<string, mixed> $order)     小程序支付
 * @method Collection|Rocket mp(array<string, mixed> $order)       公众号支付
 * @method Collection|Rocket scan(array<string, mixed> $order)     扫码支付（摄像头，主动扫）
 * @method Collection|Rocket h5(array<string, mixed> $order)       H5 支付
 * @method Collection|Rocket transfer(array<string, mixed> $order) 帐户转账
 * @method Collection|Rocket virtual(array<string, mixed> $order)  虚拟支付
 * @method Collection|Rocket oauth(array<string, mixed> $order)    OAuth 用户身份
 * @method Collection|Rocket papay(array<string, mixed> $order)    委托代扣（签约/支付中签约/代扣）
 * @method Collection|Rocket pos(array<string, mixed> $order)      刷卡支付（付款码）
 * @method Collection|Rocket redpack(array<string, mixed> $order)  现金红包
 * @method Collection|Rocket payscore(array<string, mixed> $order) 支付分（服务订单/商户预授权）
 */
class Wechat implements ProviderInterface
{
    public const AUTH_TAG_LENGTH_BYTE = 16;

    public const MCH_SECRET_KEY_LENGTH_BYTE = 32;

    /**
     * 验签遇到未知证书序列号时，两次重新下载平台证书的最小间隔（秒）.
     */
    public const PUBLIC_CERTS_RELOAD_INTERVAL = 60;

    public const URL = [
        PayMode::NORMAL->value => 'https://api.mch.weixin.qq.com',
        PayMode::SANDBOX->value => 'https://api.mch.weixin.qq.com/sandboxnew',
        PayMode::SERVICE->value => 'https://api.mch.weixin.qq.com',
    ];

    public const URL_OPENAPI = 'https://api.weixin.qq.com';

    /**
     * @param array<int, mixed> $params
     *
     * @throws ContainerException
     * @throws InvalidParamsException
     * @throws ServiceNotFoundException
     */
    public function __call(string $shortcut, array $params): Collection|MessageInterface|Rocket|null
    {
        $plugin = '\Yansongda\Pay\Shortcut\Wechat\\'.Str::studly($shortcut).'Shortcut';

        return Artful::shortcut($plugin, ...$params);
    }

    /**
     * @throws ContainerException
     * @throws InvalidParamsException
     */
    public function pay(array $plugins, array $params): Collection|MessageInterface|Rocket|null
    {
        return Artful::artful($plugins, $params);
    }

    /**
     * @throws ContainerException
     * @throws InvalidParamsException
     * @throws ServiceNotFoundException
     */
    public function query(array $order): Collection|Rocket
    {
        Event::dispatch(new MethodCalled(Pay::PROVIDER_WECHAT, __METHOD__, $order, null));

        return $this->__call('query', [$order]);
    }

    /**
     * @throws ContainerException
     * @throws InvalidParamsException
     * @throws ServiceNotFoundException
     */
    public function cancel(array $order): Collection|Rocket
    {
        Event::dispatch(new MethodCalled(Pay::PROVIDER_WECHAT, __METHOD__, $order, null));

        return $this->__call('cancel', [$order]);
    }

    /**
     * @throws ContainerException
     * @throws InvalidParamsException
     * @throws ServiceNotFoundException
     */
    public function close(array $order): Collection|Rocket
    {
        Event::dispatch(new MethodCalled(Pay::PROVIDER_WECHAT, __METHOD__, $order, null));

        $this->__call('close', [$order]);

        return new Collection();
    }

    /**
     * @throws ContainerException
     * @throws InvalidParamsException
     * @throws ServiceNotFoundException
     */
    public function refund(array $order): Collection|Rocket
    {
        Event::dispatch(new MethodCalled(Pay::PROVIDER_WECHAT, __METHOD__, $order, null));

        return $this->__call('refund', [$order]);
    }

    /**
     * @param array<string, mixed> $order
     *
     * @throws ContainerException
     * @throws InvalidParamsException
     * @throws ServiceNotFoundException
     */
    public function payscore(array $order): Collection|Rocket
    {
        Event::dispatch(new MethodCalled(Pay::PROVIDER_WECHAT, __METHOD__, $order, null));

        return Artful::shortcut(PayScoreShortcut::class, $order);
    }

    /**
     * @throws ContainerException
     * @throws InvalidParamsException
     */
    public function callback(array|ServerRequestInterface|null $contents = null, ?array $params = null): Collection|Rocket
    {
        $request = $this->getCallbackParams($contents);

        Event::dispatch(new CallbackReceived(Pay::PROVIDER_WECHAT, clone $request, $params, null));

        $action = ($params ?? [])['_action'] ?? null;

        $plugin = match ($action) {
            WechatAction::CALLBACK_VIRTUAL => VirtualCallbackPlugin::class,
            default => CallbackPlugin::class,
        };

        return $this->pay(
            [$plugin],
            ['_request' => $request, '_params' => $params]
        );
    }

    /**
     * @param array<string, mixed> $params
     */
    public function success(array $params = []): ResponseInterface
    {
        $action = $params['_action'] ?? null;

        if (WechatAction::SUCCESS_PAYSCORE === $action) {
            return new Response(204, ['Content-Type' => 'application/json'], '');
        }

        [$contentType, $body] = match ($action) {
            WechatAction::SUCCESS_VIRTUAL => match ($params['_format'] ?? null) {
                'json' => ['application/json', json_encode(['ErrCode' => 0, 'ErrMsg' => 'success'])],
                default => ['application/xml', '<xml><ErrCode>0</ErrCode><ErrMsg>success</ErrMsg></xml>'],
            },
            default => ['application/json', json_encode(['code' => 'SUCCESS', 'message' => '成功'])],
        };

        return new Response(200, ['Content-Type' => $contentType], $body);
    }

    /**
     * @param null|array<string, mixed>|ServerRequestInterface $contents
     */
    protected function getCallbackParams(array|ServerRequestInterface|null $contents = null): ServerRequestInterface
    {
        if (is_array($contents) && isset($contents['body'], $contents['headers'])) {
            return new ServerRequest('POST', 'http://localhost', $contents['headers'], $contents['body']);
        }

        if (is_array($contents)) {
            return new ServerRequest('POST', 'http://localhost', [], json_encode($contents));
        }

        if ($contents instanceof ServerRequestInterface) {
            return $contents;
        }

        return ServerRequest::fromGlobals();
    }
}
