<?php

declare(strict_types=1);

namespace Tourze\TLSX509Core\Tests\Exception;

use PHPUnit\Framework\Attributes\CoversClass;
use Tourze\PHPUnitBase\AbstractExceptionTestCase;
use Tourze\TLSX509Core\Exception\CertificateValidationException;

/**
 * 证书验证异常测试类
 *
 * @internal
 */
#[CoversClass(CertificateValidationException::class)]
final class CertificateValidationExceptionTest extends AbstractExceptionTestCase
{
    /**
     * 测试异常类可以正确实例化
     */
    public function testCanBeInstantiated(): void
    {
        $message = '测试异常消息';
        $code = 123;
        $previous = new \RuntimeException('前一个异常');

        $exception = new CertificateValidationException($message, $code, $previous);

        self::assertSame($message, $exception->getMessage());
        self::assertSame($code, $exception->getCode());
        self::assertSame($previous, $exception->getPrevious());
    }

    /**
     * 测试异常类的基本属性
     */
    public function testExceptionProperties(): void
    {
        $message = '测试异常消息';
        $exception = new CertificateValidationException($message);

        // 验证异常消息正确设置
        self::assertSame($message, $exception->getMessage());

        // 验证异常类的基本属性类型
        self::assertIsString($exception->getMessage());
        self::assertIsInt($exception->getCode());
    }

    /**
     * 测试异常类可以不带参数实例化
     */
    public function testCanBeInstantiatedWithoutArguments(): void
    {
        $exception = new CertificateValidationException();

        self::assertSame('', $exception->getMessage());
        self::assertSame(0, $exception->getCode());
        self::assertNull($exception->getPrevious());
    }
}
