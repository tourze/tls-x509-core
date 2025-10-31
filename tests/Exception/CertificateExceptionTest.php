<?php

declare(strict_types=1);

namespace Tourze\TLSX509Core\Tests\Exception;

use PHPUnit\Framework\Attributes\CoversClass;
use Tourze\PHPUnitBase\AbstractExceptionTestCase;
use Tourze\TLSX509Core\Exception\CertificateValidationException;

/**
 * CertificateValidationException 的单元测试
 *
 * @internal
 */
#[CoversClass(CertificateValidationException::class)]
final class CertificateExceptionTest extends AbstractExceptionTestCase
{
    /**
     * 测试创建异常实例
     */
    public function testCanBeCreated(): void
    {
        $exception = new CertificateValidationException('test');
        $this->assertInstanceOf(CertificateValidationException::class, $exception);
        $this->assertInstanceOf(\Exception::class, $exception);
    }

    /**
     * 测试带消息的异常
     */
    public function testWithMessage(): void
    {
        $message = 'Certificate error occurred';
        $exception = new CertificateValidationException($message);

        $this->assertEquals($message, $exception->getMessage());
    }

    /**
     * 测试带错误码的异常
     */
    public function testWithCode(): void
    {
        $message = 'Certificate error';
        $code = 1001;
        $exception = new CertificateValidationException($message, $code);

        $this->assertEquals($message, $exception->getMessage());
        $this->assertEquals($code, $exception->getCode());
    }

    /**
     * 测试带前一个异常的异常
     */
    public function testWithPreviousException(): void
    {
        $previous = new \RuntimeException('Previous error');
        $exception = new CertificateValidationException('Certificate error', 0, $previous);

        $this->assertSame($previous, $exception->getPrevious());
    }
}
