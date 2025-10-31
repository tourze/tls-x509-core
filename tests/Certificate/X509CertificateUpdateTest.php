<?php

declare(strict_types=1);

namespace Tourze\TLSX509Core\Tests\Certificate;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tourze\TLSX509Core\Certificate\X509Certificate;

/**
 * X.509证书更新功能的单元测试
 *
 * @internal
 */
#[CoversClass(X509Certificate::class)]
final class X509CertificateUpdateTest extends TestCase
{
    /**
     * 测试证书被标记为将更新的情况
     */
    public function testCertificateMarkedForUpdate(): void
    {
        $certificate = new X509Certificate();

        // 初始状态下，证书不应该被标记为需要更新
        $this->assertFalse($certificate->isMarkedForUpdate());

        // 标记证书为需要更新
        $certificate->markForUpdate();
        $this->assertTrue($certificate->isMarkedForUpdate());

        // 清除更新标记
        $certificate->clearUpdateMark();
        $this->assertFalse($certificate->isMarkedForUpdate());
    }

    /**
     * 测试证书更新流程
     */
    public function testCertificateUpdateProcess(): void
    {
        $certificate = new X509Certificate();

        // 未标记为更新的证书不应该能更新
        $this->assertFalse($certificate->updateCertificate());

        // 标记证书为需要更新
        $certificate->markForUpdate();
        $this->assertTrue($certificate->isMarkedForUpdate());

        // 检查最后更新时间为空
        $this->assertNull($certificate->getLastUpdatedAt());

        // 执行更新
        $this->assertTrue($certificate->updateCertificate());

        // 更新后，标记应该被清除
        $this->assertFalse($certificate->isMarkedForUpdate());

        // 最后更新时间应该被设置
        $this->assertInstanceOf(\DateTimeImmutable::class, $certificate->getLastUpdatedAt());

        // 手动设置更新时间
        $specificTime = new \DateTimeImmutable('2023-01-01 12:00:00');
        $certificate->setLastUpdatedAt($specificTime);
        $this->assertEquals($specificTime, $certificate->getLastUpdatedAt());
    }

    /**
     * 测试自动更新功能
     */
    public function testAutomaticCertificateUpdate(): void
    {
        $certificate = new X509Certificate();

        // 初始状态下，自动更新应该被禁用
        $this->assertFalse($certificate->isAutoUpdateEnabled());

        // 启用自动更新
        $certificate->enableAutoUpdate();
        $this->assertTrue($certificate->isAutoUpdateEnabled());

        // 禁用自动更新
        $certificate->disableAutoUpdate();
        $this->assertFalse($certificate->isAutoUpdateEnabled());

        // 测试自动更新需求检查
        // 没有设置过期时间，不需要自动更新
        $this->assertFalse($certificate->needsAutomaticUpdate());

        // 启用自动更新，但证书仍未过期
        $certificate->enableAutoUpdate();
        $futureDate = new \DateTimeImmutable('+60 days');
        $certificate->setNotAfter($futureDate);
        $this->assertFalse($certificate->needsAutomaticUpdate());

        // 设置证书即将过期（20天后）
        $soonExpiring = new \DateTimeImmutable('+20 days');
        $certificate->setNotAfter($soonExpiring);
        $this->assertTrue($certificate->needsAutomaticUpdate());

        // 执行自动更新
        $this->assertTrue($certificate->performAutomaticUpdate());

        // 验证更新后的状态
        $this->assertFalse($certificate->isMarkedForUpdate());
        $this->assertInstanceOf(\DateTimeImmutable::class, $certificate->getLastUpdatedAt());

        // 测试禁用自动更新时不会自动更新
        $certificate->disableAutoUpdate();
        $certificate->setNotAfter(new \DateTimeImmutable('+10 days'));
        $this->assertFalse($certificate->performAutomaticUpdate());
    }

    /**
     * 测试清除更新标记方法
     */
    public function testClearUpdateMark(): void
    {
        $certificate = new X509Certificate();

        $certificate->markForUpdate();
        $this->assertTrue($certificate->isMarkedForUpdate());

        $certificate->clearUpdateMark();

        $this->assertFalse($certificate->isMarkedForUpdate());
    }

    /**
     * 测试禁用自动更新方法
     */
    public function testDisableAutoUpdate(): void
    {
        $certificate = new X509Certificate();

        $certificate->enableAutoUpdate();
        $this->assertTrue($certificate->isAutoUpdateEnabled());

        $certificate->disableAutoUpdate();

        $this->assertFalse($certificate->isAutoUpdateEnabled());
    }

    /**
     * 测试启用自动更新方法
     */
    public function testEnableAutoUpdate(): void
    {
        $certificate = new X509Certificate();

        $this->assertFalse($certificate->isAutoUpdateEnabled());

        $certificate->enableAutoUpdate();

        $this->assertTrue($certificate->isAutoUpdateEnabled());
    }

    /**
     * 测试标记更新方法
     */
    public function testMarkForUpdate(): void
    {
        $certificate = new X509Certificate();

        $this->assertFalse($certificate->isMarkedForUpdate());

        $certificate->markForUpdate();

        $this->assertTrue($certificate->isMarkedForUpdate());
    }

    /**
     * 测试检查是否需要自动更新方法
     */
    public function testNeedsAutomaticUpdate(): void
    {
        $certificate = new X509Certificate();

        // 自动更新未启用时返回false
        $this->assertFalse($certificate->needsAutomaticUpdate());

        // 启用自动更新但没有设置过期时间
        $certificate->enableAutoUpdate();
        $this->assertFalse($certificate->needsAutomaticUpdate());

        // 设置即将过期的时间（15天内）
        $nearExpiry = new \DateTimeImmutable('+15 days');
        $certificate->setNotAfter($nearExpiry);
        $this->assertTrue($certificate->needsAutomaticUpdate());

        // 设置较远的过期时间（60天内）
        $farExpiry = new \DateTimeImmutable('+60 days');
        $certificate->setNotAfter($farExpiry);
        $this->assertFalse($certificate->needsAutomaticUpdate());
    }

    /**
     * 测试执行自动更新方法
     */
    public function testPerformAutomaticUpdate(): void
    {
        $certificate = new X509Certificate();

        // 不需要自动更新时返回false
        $this->assertFalse($certificate->performAutomaticUpdate());

        // 设置需要自动更新的条件
        $certificate->enableAutoUpdate();
        $nearExpiry = new \DateTimeImmutable('+15 days');
        $certificate->setNotAfter($nearExpiry);

        // 执行自动更新
        $this->assertTrue($certificate->performAutomaticUpdate());

        // 验证更新后状态
        $this->assertFalse($certificate->isMarkedForUpdate());
        $this->assertInstanceOf(\DateTimeImmutable::class, $certificate->getLastUpdatedAt());
    }

    /**
     * 测试转换为PEM格式方法
     */
    public function testToPEM(): void
    {
        $certificate = new X509Certificate();

        $pemResult = $certificate->toPEM();

        $this->assertIsString($pemResult);
        $this->assertStringStartsWith('-----BEGIN CERTIFICATE-----', $pemResult);
        $this->assertStringEndsWith('-----END CERTIFICATE-----', $pemResult);
    }

    /**
     * 测试更新证书方法
     */
    public function testUpdateCertificate(): void
    {
        $certificate = new X509Certificate();

        // 未标记为更新时返回false
        $this->assertFalse($certificate->updateCertificate());

        // 标记为更新后执行更新
        $certificate->markForUpdate();
        $this->assertTrue($certificate->updateCertificate());

        // 验证更新后状态
        $this->assertFalse($certificate->isMarkedForUpdate());
        $this->assertInstanceOf(\DateTimeImmutable::class, $certificate->getLastUpdatedAt());
    }
}
