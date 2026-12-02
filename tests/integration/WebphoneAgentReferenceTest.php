<?php

/**
 * Copyright 2026 Picallex Holding Group. All rights reserved.
 */

declare(strict_types=1);

use Cloudpbx\Sdk\Webphone;
use PHPUnit\Framework\TestCase;

final class WebphoneAgentReferenceTest extends TestCase
{
    private const DOMAIN = 'test.myflexpbx.com';
    private const PATH = '/api/v1/management/vendor/picallex/agent_references';

    public function testSyncAgentReferencesSendsTheSnapshot(): void
    {
        $agents = [
            ['extension' => '1001', 'username' => 'jperez', 'active' => true],
            ['extension' => '1002', 'username' => 'mlopez', 'active' => false],
        ];
        $summary = ['domain' => self::DOMAIN, 'updated' => ['1001'], 'cleared_inactive' => ['1002']];

        $protocol = $this->createMock(\Cloudpbx\Sdk\Protocol::class);
        $protocol->method('prepareQuery')->willReturnArgument(0);
        $protocol->expects($this->once())
            ->method('update')
            ->with(self::PATH, ['domain' => self::DOMAIN, 'agents' => $agents, 'force' => false])
            ->willReturn($summary);

        $webphone = Webphone::fromTransport($protocol);

        $this->assertSame($summary, $webphone->syncAgentReferences(self::DOMAIN, $agents));
    }

    public function testSyncAgentReferencesForwardsForce(): void
    {
        $protocol = $this->createMock(\Cloudpbx\Sdk\Protocol::class);
        $protocol->method('prepareQuery')->willReturnArgument(0);
        $protocol->expects($this->once())
            ->method('update')
            ->with(self::PATH, ['domain' => self::DOMAIN, 'agents' => [], 'force' => true])
            ->willReturn([]);

        $webphone = Webphone::fromTransport($protocol);

        $this->assertSame([], $webphone->syncAgentReferences(self::DOMAIN, [], true));
    }

    public function testSyncAgentReferencesRejectsAnAgentWithoutExtension(): void
    {
        $protocol = $this->createMock(\Cloudpbx\Sdk\Protocol::class);
        $protocol->expects($this->never())->method('update');

        $webphone = Webphone::fromTransport($protocol);

        $this->expectException(\InvalidArgumentException::class);
        $webphone->syncAgentReferences(self::DOMAIN, [['username' => 'jperez', 'active' => true]]);
    }

    public function testSyncAgentReferencesRejectsAnAgentWithoutActiveFlag(): void
    {
        $protocol = $this->createMock(\Cloudpbx\Sdk\Protocol::class);
        $protocol->expects($this->never())->method('update');

        $webphone = Webphone::fromTransport($protocol);

        $this->expectException(\InvalidArgumentException::class);
        $webphone->syncAgentReferences(self::DOMAIN, [['extension' => '1001', 'username' => 'jperez']]);
    }
}
