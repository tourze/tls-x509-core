<?php

declare(strict_types=1);

namespace Tourze\TLSX509Core\Tests\Certificate;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tourze\TLSX509Core\Certificate\X509Certificate;

/**
 * X.509证书类的单元测试
 *
 * @internal
 */
#[CoversClass(X509Certificate::class)]
final class X509CertificateTest extends TestCase
{
    /**
     * 测试创建X509证书实例并获取扩展属性
     */
    public function testCreateCertificateAndGetExtensions(): void
    {
        $certificate = new X509Certificate();

        // 测试默认扩展属性
        $this->assertNull($certificate->getExtensions());
        $this->assertNull($certificate->getSignature());
        $this->assertNull($certificate->getCRLDistributionPoints());
        $this->assertNull($certificate->getOCSPResponderUrl());
    }

    /**
     * 测试设置和获取X509证书扩展属性
     */
    public function testSetAndGetExtensionProperties(): void
    {
        $certificate = new X509Certificate();

        // 设置扩展属性
        $extensions = [
            '2.5.29.15' => ['digitalSignature', 'keyEncipherment'], // Key Usage
            '2.5.29.17' => ['DNS:example.com', 'IP:192.168.1.1'],  // Subject Alternative Name
        ];
        $signature = 'DUMMY_SIGNATURE_DATA';
        $crlPoints = ['http://example.com/crl.pem'];
        $ocspUrl = 'http://ocsp.example.com';

        $certificate->setExtensions($extensions);
        $certificate->setSignature($signature);
        $certificate->setCRLDistributionPoints($crlPoints);
        $certificate->setOCSPResponderUrl($ocspUrl);

        // 验证属性是否正确设置
        $this->assertSame($extensions, $certificate->getExtensions());
        $this->assertSame($signature, $certificate->getSignature());
        $this->assertSame($crlPoints, $certificate->getCRLDistributionPoints());
        $this->assertSame($ocspUrl, $certificate->getOCSPResponderUrl());
    }

    /**
     * 测试扩展访问方法
     */
    public function testExtensionAccessMethods(): void
    {
        $certificate = new X509Certificate();

        // 测试空扩展
        $this->assertFalse($certificate->hasExtension('2.5.29.15'));
        $this->assertNull($certificate->getExtension('2.5.29.15'));

        // 设置扩展
        $extensions = [
            '2.5.29.15' => ['digitalSignature', 'keyEncipherment'], // Key Usage
            '2.5.29.17' => ['DNS:example.com', 'IP:192.168.1.1'],  // Subject Alternative Name
        ];

        $certificate->setExtensions($extensions);

        // 测试扩展访问
        $this->assertTrue($certificate->hasExtension('2.5.29.15'));
        $this->assertTrue($certificate->hasExtension('2.5.29.17'));
        $this->assertFalse($certificate->hasExtension('2.5.29.19')); // Basic Constraints

        $this->assertSame(['digitalSignature', 'keyEncipherment'], $certificate->getExtension('2.5.29.15'));
        $this->assertSame(['DNS:example.com', 'IP:192.168.1.1'], $certificate->getExtension('2.5.29.17'));
        $this->assertNull($certificate->getExtension('2.5.29.19'));
    }

    /**
     * 测试继承自Certificate类的方法
     */
    public function testInheritedMethods(): void
    {
        $certificate = new X509Certificate();

        // 测试基本Certificate类方法
        $certificate->setVersion(3);
        $this->assertSame(3, $certificate->getVersion());

        $now = new \DateTimeImmutable();
        $future = $now->modify('+1 year');

        $certificate->setNotBefore($now);
        $certificate->setNotAfter($future);

        $this->assertTrue($certificate->isValid());
    }

    /**
     * 测试证书转换为PEM格式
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
     * 测试证书更新标记功能
     */
    public function testMarkForUpdate(): void
    {
        $certificate = new X509Certificate();

        $this->assertFalse($certificate->isMarkedForUpdate());

        $certificate->markForUpdate();

        $this->assertTrue($certificate->isMarkedForUpdate());
    }

    /**
     * 测试清除更新标记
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
     * 测试启用自动更新
     */
    public function testEnableAutoUpdate(): void
    {
        $certificate = new X509Certificate();

        $this->assertFalse($certificate->isAutoUpdateEnabled());

        $certificate->enableAutoUpdate();

        $this->assertTrue($certificate->isAutoUpdateEnabled());
    }

    /**
     * 测试禁用自动更新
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
     * 测试执行证书更新
     */
    public function testUpdateCertificate(): void
    {
        $certificate = new X509Certificate();

        // 未标记为更新时应返回false
        $this->assertFalse($certificate->updateCertificate());

        // 标记为更新后应成功
        $certificate->markForUpdate();
        $this->assertTrue($certificate->updateCertificate());

        // 更新后标记应被清除
        $this->assertFalse($certificate->isMarkedForUpdate());

        // 更新时间应被设置
        $this->assertInstanceOf(\DateTimeImmutable::class, $certificate->getLastUpdatedAt());
    }

    /**
     * 测试检查是否需要自动更新
     */
    public function testNeedsAutomaticUpdate(): void
    {
        $certificate = new X509Certificate();

        // 未启用自动更新时返回false
        $this->assertFalse($certificate->needsAutomaticUpdate());

        // 启用自动更新但没有过期时间
        $certificate->enableAutoUpdate();
        $this->assertFalse($certificate->needsAutomaticUpdate());

        // 设置即将过期的证书
        $now = new \DateTimeImmutable();
        $nearExpiry = $now->modify('+15 days'); // 15天后过期，小于30天阈值

        $certificate->setNotAfter($nearExpiry);
        $this->assertTrue($certificate->needsAutomaticUpdate());

        // 设置较远的过期时间
        $farExpiry = $now->modify('+60 days'); // 60天后过期，大于30天阈值
        $certificate->setNotAfter($farExpiry);
        $this->assertFalse($certificate->needsAutomaticUpdate());
    }

    /**
     * 测试执行自动更新
     */
    public function testPerformAutomaticUpdate(): void
    {
        $certificate = new X509Certificate();

        // 不需要自动更新时返回false
        $this->assertFalse($certificate->performAutomaticUpdate());

        // 设置需要自动更新的条件
        $certificate->enableAutoUpdate();
        $now = new \DateTimeImmutable();
        $nearExpiry = $now->modify('+15 days'); // 即将过期
        $certificate->setNotAfter($nearExpiry);

        // 执行自动更新
        $this->assertTrue($certificate->performAutomaticUpdate());

        // 验证更新标记被清除
        $this->assertFalse($certificate->isMarkedForUpdate());

        // 验证更新时间被设置
        $this->assertInstanceOf(\DateTimeImmutable::class, $certificate->getLastUpdatedAt());
    }
}
