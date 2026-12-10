<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
declare(strict_types=1);

namespace Hryvinskyi\InvisibleCaptcha\Test\Unit\Model\Http;

use Hryvinskyi\ClientAddress\Api\ClientAddressInterface;
use Hryvinskyi\InvisibleCaptcha\Model\Http\ClientIpResolver;
use Magento\Framework\App\Request\Http as HttpRequest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The client IP of the current request is the store's visitor address, never a forwarding header the visitor can
 * write; a request built elsewhere (the rule tester's) has the connecting address it was built with.
 */
class ClientIpResolverTest extends TestCase
{
    private const VISITOR = '198.51.100.20';

    /**
     * Forwarding headers a visitor writes when no proxy overwrites them
     */
    private const VISITOR_WRITTEN_HEADERS = [
        'HTTP_CF_CONNECTING_IP' => '192.0.2.1',
        'HTTP_X_REAL_IP' => '192.0.2.2',
        'HTTP_X_FORWARDED_FOR' => '192.0.2.3, 10.0.0.1',
        'REMOTE_ADDR' => '10.0.0.1',
    ];

    /**
     * @return void
     */
    public function testTheCurrentRequestHasTheStoresVisitorAddressWhateverItsHeadersSay(): void
    {
        $current = $this->request(self::VISITOR_WRITTEN_HEADERS);
        $resolver = new ClientIpResolver($current, $this->visitorAddress(self::VISITOR));

        self::assertSame(self::VISITOR, $resolver->resolve());
        self::assertSame(self::VISITOR, $resolver->resolveFrom($current));
    }

    /**
     * @param array<string, string> $server The server values of the request built elsewhere
     * @param string $expected
     * @return void
     */
    #[DataProvider('requestsBuiltElsewhere')]
    public function testARequestBuiltElsewhereHasTheConnectingAddressItWasBuiltWith(
        array $server,
        string $expected
    ): void {
        $resolver = new ClientIpResolver($this->request([]), $this->visitorAddress(self::VISITOR));

        self::assertSame($expected, $resolver->resolveFrom($this->request($server)));
    }

    /**
     * @return array<string, array{array<string, string>, string}>
     */
    public static function requestsBuiltElsewhere(): array
    {
        return [
            'a connecting address' => [['REMOTE_ADDR' => '203.0.113.9'], '203.0.113.9'],
            'forwarding headers are not read' => [
                [
                    'HTTP_X_FORWARDED_FOR' => '192.0.2.3',
                    'HTTP_X_REAL_IP' => '192.0.2.2',
                    'REMOTE_ADDR' => '203.0.113.9',
                ],
                '203.0.113.9',
            ],
            'no connecting address' => [['HTTP_X_REAL_IP' => '192.0.2.2'], ''],
            'a connecting address that is no address' => [['REMOTE_ADDR' => 'not-an-ip'], ''],
        ];
    }

    /**
     * An HTTP request carrying the given server values
     *
     * @param array<string, string> $server
     * @return HttpRequest
     */
    private function request(array $server): HttpRequest
    {
        $request = $this->createMock(HttpRequest::class);
        $request->method('getServer')->willReturnCallback(
            static fn (?string $name = null, mixed $default = null): mixed => $server[$name ?? ''] ?? $default
        );

        return $request;
    }

    /**
     * The store's answer for the visitor of the current request
     *
     * @param string $address
     * @return ClientAddressInterface
     */
    private function visitorAddress(string $address): ClientAddressInterface
    {
        $clientAddress = $this->createMock(ClientAddressInterface::class);
        $clientAddress->method('current')->willReturn($address);

        return $clientAddress;
    }
}
