<?php

declare(strict_types=1);

namespace Tourze\TLSX509Core\Tests\Exception;

use PHPUnit\Framework\Attributes\CoversClass;
use Tourze\PHPUnitBase\AbstractExceptionTestCase;
use Tourze\TLSX509Core\Exception\CertificateException;
use Tourze\TLSX509Core\Exception\ParserException;

/**
 * ParserException 的单元测试
 *
 * @internal
 */
#[CoversClass(ParserException::class)]
final class ParserExceptionTest extends AbstractExceptionTestCase
{
    /**
     * 测试创建异常实例
     */
    public function testCanBeCreated(): void
    {
        $exception = new ParserException('test');
        $this->assertInstanceOf(ParserException::class, $exception);
        $this->assertInstanceOf(CertificateException::class, $exception);
        $this->assertInstanceOf(\Exception::class, $exception);
    }

    /**
     * 测试继承关系
     */
    public function testInheritance(): void
    {
        $exception = new ParserException('Parser failed');

        // 确认继承自 CertificateException
        $this->assertInstanceOf(CertificateException::class, $exception);
    }

    /**
     * 测试带消息的异常
     */
    public function testWithMessage(): void
    {
        $message = 'Failed to parse certificate';
        $exception = new ParserException($message);

        $this->assertEquals($message, $exception->getMessage());
    }

    /**
     * 测试带错误码的异常
     */
    public function testWithCode(): void
    {
        $message = 'Parse error';
        $code = 3001;
        $exception = new ParserException($message, $code);

        $this->assertEquals($message, $exception->getMessage());
        $this->assertEquals($code, $exception->getCode());
    }

    /**
     * 测试带前一个异常的异常
     */
    public function testWithPreviousException(): void
    {
        $previous = new \UnexpectedValueException('Unexpected format');
        $exception = new ParserException('Parse failed', 0, $previous);

        $this->assertSame($previous, $exception->getPrevious());
    }
}
