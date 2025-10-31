<?php

declare(strict_types=1);

namespace Tourze\TLSX509Core\Tests\Certificate;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tourze\TLSX509Core\Certificate\X509Certificate;
use Tourze\TLSX509Core\Exception\CertificateValidationException;

/**
 * 通用证书类的单元测试
 *
 * @internal
 */
#[CoversClass(X509Certificate::class)]
final class CertificateTest extends TestCase
{
    /**
     * 测试创建证书实例并获取基本属性
     */
    public function testCreateCertificateAndGetBasicProperties(): void
    {
        $certificate = new X509Certificate();

        // 测试默认属性
        $this->assertNull($certificate->getVersion());
        $this->assertNull($certificate->getSerialNumber());
        $this->assertNull($certificate->getSignatureAlgorithm());
        $this->assertNull($certificate->getIssuer());
        $this->assertNull($certificate->getSubject());
        $this->assertNull($certificate->getNotBefore());
        $this->assertNull($certificate->getNotAfter());
        $this->assertNull($certificate->getPublicKey());
        $this->assertFalse($certificate->isValid());
    }

    /**
     * 测试设置和获取证书属性
     */
    public function testSetAndGetProperties(): void
    {
        $certificate = new X509Certificate();

        // 设置基本属性
        $now = new \DateTimeImmutable();
        $future = $now->modify('+1 year');

        $certificate->setVersion(3);
        $certificate->setSerialNumber('1234567890');
        $certificate->setSignatureAlgorithm('sha256WithRSAEncryption');
        $certificate->setIssuer(['CN' => 'Test CA']);
        $certificate->setSubject(['CN' => 'example.com']);
        $certificate->setNotBefore($now);
        $certificate->setNotAfter($future);
        $certificate->setPublicKey('DUMMY_PUBLIC_KEY');

        // 验证属性是否正确设置
        $this->assertSame(3, $certificate->getVersion());
        $this->assertSame('1234567890', $certificate->getSerialNumber());
        $this->assertSame('sha256WithRSAEncryption', $certificate->getSignatureAlgorithm());
        $this->assertSame(['CN' => 'Test CA'], $certificate->getIssuer());
        $this->assertSame(['CN' => 'example.com'], $certificate->getSubject());
        $this->assertSame($now, $certificate->getNotBefore());
        $this->assertSame($future, $certificate->getNotAfter());
        $this->assertSame('DUMMY_PUBLIC_KEY', $certificate->getPublicKey());
    }

    /**
     * 测试证书有效期验证
     */
    public function testValidityPeriod(): void
    {
        $certificate = new X509Certificate();

        // 设置过期的证书
        $pastStart = new \DateTimeImmutable('-2 years');
        $pastEnd = new \DateTimeImmutable('-1 year');

        $certificate->setNotBefore($pastStart);
        $certificate->setNotAfter($pastEnd);

        $this->assertFalse($certificate->isValid());

        // 设置有效的证书
        $now = new \DateTimeImmutable();
        $future = $now->modify('+1 year');

        $certificate->setNotBefore($now);
        $certificate->setNotAfter($future);

        $this->assertTrue($certificate->isValid());

        // 设置未来的证书
        $futureStart = new \DateTimeImmutable('+1 day');
        $futureEnd = new \DateTimeImmutable('+2 years');

        $certificate->setNotBefore($futureStart);
        $certificate->setNotAfter($futureEnd);

        $this->assertFalse($certificate->isValid());
    }

    /**
     * 测试错误处理
     */
    public function testExceptionHandling(): void
    {
        $certificate = new X509Certificate();

        $this->expectException(CertificateValidationException::class);
        $this->expectExceptionMessage('无效的证书版本');

        $certificate->setVersion(-1);
    }

    /**
     * 测试证书更新标记功能
     */
    public function testUpdateMark(): void
    {
        $certificate = new X509Certificate();

        // 初始状态应该没有标记
        $this->assertFalse($certificate->isMarkedForUpdate());

        // 标记为需要更新
        $certificate->markForUpdate();
        $this->assertTrue($certificate->isMarkedForUpdate());

        // 清除更新标记
        $certificate->clearUpdateMark();
        $this->assertFalse($certificate->isMarkedForUpdate());
    }

    /**
     * 测试自动更新开关功能
     */
    public function testAutoUpdateToggle(): void
    {
        $certificate = new X509Certificate();

        // 初始状态应该是禁用自动更新
        $this->assertFalse($certificate->isAutoUpdateEnabled());

        // 启用自动更新
        $certificate->enableAutoUpdate();
        $this->assertTrue($certificate->isAutoUpdateEnabled());

        // 禁用自动更新
        $certificate->disableAutoUpdate();
        $this->assertFalse($certificate->isAutoUpdateEnabled());
    }

    /**
     * 测试自动更新需求检查
     */
    public function testNeedsAutomaticUpdate(): void
    {
        $certificate = new X509Certificate();

        // 未启用自动更新时，不需要自动更新
        $this->assertFalse($certificate->needsAutomaticUpdate());

        // 启用自动更新但没有设置过期时间
        $certificate->enableAutoUpdate();
        $this->assertFalse($certificate->needsAutomaticUpdate());

        // 设置即将过期的证书（20天后过期）
        $now = new \DateTimeImmutable();
        $soonExpire = $now->modify('+20 days');
        $certificate->setNotBefore($now);
        $certificate->setNotAfter($soonExpire);

        // 应该需要自动更新（因为30天内过期）
        $this->assertTrue($certificate->needsAutomaticUpdate());

        // 设置远期过期的证书（60天后过期）
        $farExpire = $now->modify('+60 days');
        $certificate->setNotAfter($farExpire);

        // 不应该需要自动更新
        $this->assertFalse($certificate->needsAutomaticUpdate());
    }

    /**
     * 测试证书更新功能
     */
    public function testUpdateCertificate(): void
    {
        $certificate = new X509Certificate();

        // 未标记为需要更新时，更新应该失败
        $this->assertFalse($certificate->updateCertificate());

        // 标记为需要更新后，更新应该成功
        $certificate->markForUpdate();
        $this->assertTrue($certificate->updateCertificate());

        // 更新后标记应该被清除
        $this->assertFalse($certificate->isMarkedForUpdate());

        // 应该设置了最后更新时间
        $this->assertInstanceOf(\DateTimeImmutable::class, $certificate->getLastUpdatedAt());
    }

    /**
     * 测试自动更新执行
     */
    public function testPerformAutomaticUpdate(): void
    {
        $certificate = new X509Certificate();

        // 不满足自动更新条件时，执行应该失败
        $this->assertFalse($certificate->performAutomaticUpdate());

        // 启用自动更新并设置即将过期的证书
        $certificate->enableAutoUpdate();
        $now = new \DateTimeImmutable();
        $soonExpire = $now->modify('+20 days');
        $certificate->setNotBefore($now);
        $certificate->setNotAfter($soonExpire);

        // 现在应该可以执行自动更新
        $this->assertTrue($certificate->performAutomaticUpdate());

        // 自动更新后，证书应该有最后更新时间
        $this->assertInstanceOf(\DateTimeImmutable::class, $certificate->getLastUpdatedAt());
    }

    /**
     * 测试PEM格式转换
     */
    public function testToPEM(): void
    {
        $certificate = new X509Certificate();

        $pemResult = $certificate->toPEM();

        // 验证PEM格式结构
        $this->assertIsString($pemResult);
        $this->assertStringStartsWith('-----BEGIN CERTIFICATE-----', $pemResult);
        $this->assertStringEndsWith('-----END CERTIFICATE-----', $pemResult);
        $this->assertStringContainsString('MIIDXTCC', $pemResult);
    }

    /**
     * 测试清除更新标记
     */
    public function testClearUpdateMark(): void
    {
        $certificate = new X509Certificate();

        // 先标记为需要更新
        $certificate->markForUpdate();
        $this->assertTrue($certificate->isMarkedForUpdate());

        // 清除更新标记
        $certificate->clearUpdateMark();
        $this->assertFalse($certificate->isMarkedForUpdate());
    }

    /**
     * 测试禁用自动更新
     */
    public function testDisableAutoUpdate(): void
    {
        $certificate = new X509Certificate();

        // 先启用自动更新
        $certificate->enableAutoUpdate();
        $this->assertTrue($certificate->isAutoUpdateEnabled());

        // 禁用自动更新
        $certificate->disableAutoUpdate();
        $this->assertFalse($certificate->isAutoUpdateEnabled());
    }

    /**
     * 测试启用自动更新
     */
    public function testEnableAutoUpdate(): void
    {
        $certificate = new X509Certificate();

        // 初始状态应该是禁用的
        $this->assertFalse($certificate->isAutoUpdateEnabled());

        // 启用自动更新
        $certificate->enableAutoUpdate();
        $this->assertTrue($certificate->isAutoUpdateEnabled());
    }

    /**
     * 测试标记为需要更新
     */
    public function testMarkForUpdate(): void
    {
        $certificate = new X509Certificate();

        // 初始状态应该没有标记
        $this->assertFalse($certificate->isMarkedForUpdate());

        // 标记为需要更新
        $certificate->markForUpdate();
        $this->assertTrue($certificate->isMarkedForUpdate());
    }
}
