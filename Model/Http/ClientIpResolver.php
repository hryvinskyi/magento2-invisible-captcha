<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
declare(strict_types=1);

namespace Hryvinskyi\InvisibleCaptcha\Model\Http;

use Hryvinskyi\ClientAddress\Api\ClientAddressInterface;
use Hryvinskyi\InvisibleCaptcha\Api\Http\ClientIpResolverInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\HTTP\PhpEnvironment\Request as HttpRequest;

/**
 * The client IP route protection and form verification judge a request by
 *
 * The current request has the store's visitor address: the value of the one header the store names as set by its
 * proxy, else the address Magento resolves. No forwarding header is read here, because a visitor writes any header
 * that no proxy in front of the store overwrites.
 *
 * A request built elsewhere, such as the rule tester's simulated one, has the connecting address it was built with.
 */
class ClientIpResolver implements ClientIpResolverInterface
{
    /**
     * The server value that holds the address a request was received from
     */
    private const CONNECTING_ADDRESS = 'REMOTE_ADDR';

    /**
     * @param RequestInterface $request The current request
     * @param ClientAddressInterface $clientAddress The store's visitor address of the current request
     */
    public function __construct(
        private readonly RequestInterface $request,
        private readonly ClientAddressInterface $clientAddress
    ) {
    }

    /**
     * @inheritDoc
     */
    public function resolve(): string
    {
        return $this->clientAddress->current();
    }

    /**
     * @inheritDoc
     */
    public function resolveFrom(RequestInterface $request): string
    {
        if ($request === $this->request) {
            return $this->resolve();
        }
        $address = $request instanceof HttpRequest ? $request->getServer(self::CONNECTING_ADDRESS) : null;

        return is_string($address) && filter_var($address, FILTER_VALIDATE_IP) !== false ? $address : '';
    }
}
