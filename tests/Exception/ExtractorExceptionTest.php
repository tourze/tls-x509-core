<?php

declare(strict_types=1);

namespace Tourze\TLSX509Core\Tests\Exception;

use PHPUnit\Framework\Attributes\CoversClass;
use Tourze\PHPUnitBase\AbstractExceptionTestCase;
use Tourze\TLSX509Core\Exception\CertificateException;
use Tourze\TLSX509Core\Exception\ExtractorException;

/**
 * ExtractorException 的单元测试
 *
 * @internal
 */
#[CoversClass(ExtractorException::class)]
final class ExtractorExceptionTest extends AbstractExceptionTestCase
{
    /**
     * 测试创建异常实例
     */
    public function testCanBeCreated(): void
    {
        $exception = new ExtractorException('test');
        $this->assertInstanceOf(ExtractorException::class, $exception);
        $this->assertInstanceOf(CertificateException::class, $exception);
        $this->assertInstanceOf(\Exception::class, $exception);
    }

    /**
     * 测试继承关系
     */
    public function testInheritance(): void
    {
        $exception = new ExtractorException('Extractor failed');

        // 确认继承自 CertificateException
        $this->assertInstanceOf(CertificateException::class, $exception);
    }

    /**
     * 测试带消息的异常
     */
    public function testWithMessage(): void
    {
        $message = 'Failed to extract certificate field';
        $exception = new ExtractorException($message);

        $this->assertEquals($message, $exception->getMessage());
    }

    /**
     * 测试带错误码的异常
     */
    public function testWithCode(): void
    {
        $message = 'Extraction error';
        $code = 2001;
        $exception = new ExtractorException($message, $code);

        $this->assertEquals($message, $exception->getMessage());
        $this->assertEquals($code, $exception->getCode());
    }

    /**
     * 测试带前一个异常的异常
     */
    public function testWithPreviousException(): void
    {
        $previous = new \InvalidArgumentException('Invalid field');
        $exception = new ExtractorException('Extraction failed', 0, $previous);

        $this->assertSame($previous, $exception->getPrevious());
    }
}
