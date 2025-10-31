<?php

declare(strict_types=1);

namespace Tourze\TLSX509Core\Tests\Extractor;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tourze\TLSX509Core\Certificate\X509Certificate;
use Tourze\TLSX509Core\Exception\ExtractorException;
use Tourze\TLSX509Core\Extractor\CertificateFieldExtractor;

/**
 * 证书字段提取器的测试类
 *
 * @internal
 */
#[CoversClass(CertificateFieldExtractor::class)]
final class CertificateFieldExtractorTest extends TestCase
{
    /**
     * 测试从证书中提取基本字段
     */
    public function testExtractBasicFields(): void
    {
        // 创建一个假的ASN.1结构
        $certificateData = [
            'tbsCertificate' => [
                'version' => 2, // X.509v3
                'serialNumber' => '12345678',
                'signature' => [
                    'algorithm' => 'sha256WithRSAEncryption',
                ],
                'issuer' => [
                    'rdnSequence' => [
                        ['type' => '2.5.4.3', 'value' => 'Test CA'], // CN
                        ['type' => '2.5.4.10', 'value' => 'Test Organization'], // O
                    ],
                ],
                'validity' => [
                    'notBefore' => '220101000000Z', // 2022-01-01 00:00:00 UTC
                    'notAfter' => '230101000000Z', // 2023-01-01 00:00:00 UTC
                ],
                'subject' => [
                    'rdnSequence' => [
                        ['type' => '2.5.4.3', 'value' => 'example.com'], // CN
                        ['type' => '2.5.4.10', 'value' => 'Example Inc'], // O
                    ],
                ],
                'subjectPublicKeyInfo' => [
                    'algorithm' => [
                        'algorithm' => '1.2.840.113549.1.1.1', // RSA
                    ],
                    'subjectPublicKey' => 'TEST_PUBLIC_KEY',
                ],
            ],
            'signatureAlgorithm' => [
                'algorithm' => 'sha256WithRSAEncryption',
            ],
            'signature' => 'TEST_SIGNATURE',
        ];

        $extractor = new CertificateFieldExtractor();
        $certificate = new X509Certificate();

        $extractor->extractFields($certificateData, $certificate);

        // 验证字段是否正确提取
        $this->assertEquals(3, $certificate->getVersion());
        $this->assertEquals('12345678', $certificate->getSerialNumber());
        $this->assertEquals('sha256WithRSAEncryption', $certificate->getSignatureAlgorithm());

        // 验证名称字段
        $issuer = $certificate->getIssuer();
        $this->assertIsArray($issuer);
        $this->assertEquals('Test CA', $issuer['CN'] ?? null);
        $this->assertEquals('Test Organization', $issuer['O'] ?? null);

        $subject = $certificate->getSubject();
        $this->assertIsArray($subject);
        $this->assertEquals('example.com', $subject['CN'] ?? null);
        $this->assertEquals('Example Inc', $subject['O'] ?? null);

        // 验证日期
        $notBefore = $certificate->getNotBefore();
        $notAfter = $certificate->getNotAfter();

        $this->assertInstanceOf(\DateTimeImmutable::class, $notBefore);
        $this->assertInstanceOf(\DateTimeImmutable::class, $notAfter);

        $this->assertEquals('2022-01-01', $notBefore->format('Y-m-d'));
        $this->assertEquals('2023-01-01', $notAfter->format('Y-m-d'));
    }

    /**
     * 测试时间和日期处理
     */
    public function testDateTimeProcessing(): void
    {
        $extractor = new CertificateFieldExtractor();

        // UTC时间格式
        $utcTime = '220101000000Z'; // 2022-01-01 00:00:00 UTC
        $dateTime = $extractor->parseTime($utcTime);

        $this->assertInstanceOf(\DateTimeImmutable::class, $dateTime);
        $this->assertEquals('2022-01-01', $dateTime->format('Y-m-d'));
        $this->assertEquals('00:00:00', $dateTime->format('H:i:s'));

        // 通用时间格式
        $generalizedTime = '20220101000000Z'; // 2022-01-01 00:00:00 UTC
        $dateTime = $extractor->parseTime($generalizedTime);

        $this->assertInstanceOf(\DateTimeImmutable::class, $dateTime);
        $this->assertEquals('2022-01-01', $dateTime->format('Y-m-d'));
        $this->assertEquals('00:00:00', $dateTime->format('H:i:s'));

        // 本地时间格式（带时区）
        $localTime = '20220101000000+0800'; // 2022-01-01 00:00:00 +0800
        $dateTime = $extractor->parseTime($localTime);

        $this->assertInstanceOf(\DateTimeImmutable::class, $dateTime);
        // 转换为UTC后应该是2021-12-31 16:00:00
        $this->assertEquals('2021-12-31 16:00:00', $dateTime->format('Y-m-d H:i:s'));
    }

    /**
     * 测试各种编码的处理
     */
    public function testEncodingHandling(): void
    {
        $extractor = new CertificateFieldExtractor();

        // 测试PrintableString编码
        $printableValue = 'Test String';
        $decodedValue = $extractor->decodeString(['type' => 'printableString', 'value' => $printableValue]);
        $this->assertEquals($printableValue, $decodedValue);

        // 测试UTF8String编码
        $utf8Value = '测试字符串';
        $decodedValue = $extractor->decodeString(['type' => 'utf8String', 'value' => $utf8Value]);
        $this->assertEquals($utf8Value, $decodedValue);

        // 测试IA5String编码 (ASCII)
        $ia5Value = 'email@example.com';
        $decodedValue = $extractor->decodeString(['type' => 'ia5String', 'value' => $ia5Value]);
        $this->assertEquals($ia5Value, $decodedValue);
    }

    /**
     * 测试异常情况
     */
    public function testExceptionHandling(): void
    {
        $extractor = new CertificateFieldExtractor();

        $this->expectException(ExtractorException::class);
        $this->expectExceptionMessage('无效的时间格式');

        $extractor->parseTime('invalid-time-format');
    }

    /**
     * 测试解码字符串功能
     */
    public function testDecodeString(): void
    {
        $extractor = new CertificateFieldExtractor();

        // 测试PrintableString编码
        $printableString = ['type' => 'printableString', 'value' => 'Test String'];
        $result = $extractor->decodeString($printableString);
        $this->assertEquals('Test String', $result);

        // 测试UTF-8编码
        $utf8String = ['type' => 'utf8String', 'value' => '测试字符串'];
        $result = $extractor->decodeString($utf8String);
        $this->assertEquals('测试字符串', $result);

        // 测试IA5String编码
        $ia5String = ['type' => 'ia5String', 'value' => 'email@example.com'];
        $result = $extractor->decodeString($ia5String);
        $this->assertEquals('email@example.com', $result);

        // 测试BMPString编码
        $bmpString = ['type' => 'bmpString', 'value' => 'Unicode String'];
        $result = $extractor->decodeString($bmpString);
        $this->assertEquals('Unicode String', $result);

        // 测试TeletexString编码
        $teletexString = ['type' => 'teletexString', 'value' => 'Teletex String'];
        $result = $extractor->decodeString($teletexString);
        $this->assertEquals('Teletex String', $result);

        // 测试T61String编码
        $t61String = ['type' => 't61String', 'value' => 'T61 String'];
        $result = $extractor->decodeString($t61String);
        $this->assertEquals('T61 String', $result);

        // 测试未知类型
        $unknownString = ['type' => 'unknownType', 'value' => 'Unknown String'];
        $result = $extractor->decodeString($unknownString);
        $this->assertEquals('Unknown String', $result);

        // 测试没有类型字段
        $noTypeString = ['value' => 'No Type String'];
        $result = $extractor->decodeString($noTypeString);
        $this->assertEquals('No Type String', $result);

        // 测试没有值字段
        $noValueString = ['type' => 'printableString'];
        $result = $extractor->decodeString($noValueString);
        $this->assertEquals('', $result);
    }

    /**
     * 测试提取字段功能
     */
    public function testExtractFields(): void
    {
        $extractor = new CertificateFieldExtractor();
        $certificate = new X509Certificate();

        // 测试完整的证书数据
        $certificateData = [
            'tbsCertificate' => [
                'version' => 2,
                'serialNumber' => 'ABCD1234',
                'signature' => ['algorithm' => 'sha256WithRSAEncryption'],
                'issuer' => [
                    'rdnSequence' => [
                        ['type' => '2.5.4.3', 'value' => 'Test CA'],
                        ['type' => '2.5.4.10', 'value' => 'Test Org'],
                        ['type' => '2.5.4.6', 'value' => 'US'],
                    ],
                ],
                'validity' => [
                    'notBefore' => '220101120000Z',
                    'notAfter' => '240101120000Z',
                ],
                'subject' => [
                    'rdnSequence' => [
                        ['type' => '2.5.4.3', 'value' => 'example.com'],
                        ['type' => '2.5.4.10', 'value' => 'Example Corp'],
                    ],
                ],
                'subjectPublicKeyInfo' => [
                    'algorithm' => ['algorithm' => '1.2.840.113549.1.1.1'],
                    'subjectPublicKey' => 'MOCK_PUBLIC_KEY_DATA',
                ],
            ],
            'signatureAlgorithm' => ['algorithm' => 'sha256WithRSAEncryption'],
            'signature' => 'MOCK_SIGNATURE_DATA',
        ];

        $extractor->extractFields($certificateData, $certificate);

        // 验证提取的字段
        $this->assertEquals(3, $certificate->getVersion());
        $this->assertEquals('ABCD1234', $certificate->getSerialNumber());
        $this->assertEquals('sha256WithRSAEncryption', $certificate->getSignatureAlgorithm());

        // 验证颁发者信息
        $issuer = $certificate->getIssuer();
        $this->assertIsArray($issuer);
        $this->assertEquals('Test CA', $issuer['CN'] ?? null);
        $this->assertEquals('Test Org', $issuer['O'] ?? null);
        $this->assertEquals('US', $issuer['C'] ?? null);

        // 验证主体信息
        $subject = $certificate->getSubject();
        $this->assertIsArray($subject);
        $this->assertEquals('example.com', $subject['CN'] ?? null);
        $this->assertEquals('Example Corp', $subject['O'] ?? null);

        // 验证时间
        $notBefore = $certificate->getNotBefore();
        $notAfter = $certificate->getNotAfter();
        $this->assertInstanceOf(\DateTimeImmutable::class, $notBefore);
        $this->assertInstanceOf(\DateTimeImmutable::class, $notAfter);
        $this->assertEquals('2022-01-01 12:00:00', $notBefore->format('Y-m-d H:i:s'));
        $this->assertEquals('2024-01-01 12:00:00', $notAfter->format('Y-m-d H:i:s'));

        // 验证公钥
        $this->assertEquals('MOCK_PUBLIC_KEY_DATA', $certificate->getPublicKey());
    }

    /**
     * 测试提取字段异常处理
     */
    public function testExtractFieldsExceptionHandling(): void
    {
        $extractor = new CertificateFieldExtractor();
        $certificate = new X509Certificate();

        // 测试缺少tbsCertificate字段
        $this->expectException(ExtractorException::class);
        $this->expectExceptionMessage('缺少tbsCertificate字段');

        $extractor->extractFields([], $certificate);
    }

    /**
     * 测试时间解析功能
     */
    public function testParseTime(): void
    {
        $extractor = new CertificateFieldExtractor();

        // 测试UTCTime格式 (50年规则)
        $utcTime1 = '490101120000Z'; // 应该解释为2049年
        $result1 = $extractor->parseTime($utcTime1);
        $this->assertEquals('2049-01-01 12:00:00', $result1->format('Y-m-d H:i:s'));

        $utcTime2 = '500101120000Z'; // 应该解释为1950年
        $result2 = $extractor->parseTime($utcTime2);
        $this->assertEquals('1950-01-01 12:00:00', $result2->format('Y-m-d H:i:s'));

        // 测试GeneralizedTime UTC格式
        $generalizedTime = '20220615143000Z';
        $result3 = $extractor->parseTime($generalizedTime);
        $this->assertEquals('2022-06-15 14:30:00', $result3->format('Y-m-d H:i:s'));

        // 测试GeneralizedTime带时区格式
        $timeWithTZ = '20220615143000+0530'; // +05:30 时区
        $result4 = $extractor->parseTime($timeWithTZ);
        // 转换为UTC: 14:30 - 05:30 = 09:00
        $this->assertEquals('2022-06-15 09:00:00', $result4->format('Y-m-d H:i:s'));

        $timeWithNegTZ = '20220615143000-0800'; // -08:00 时区
        $result5 = $extractor->parseTime($timeWithNegTZ);
        // 转换为UTC: 14:30 + 08:00 = 22:30
        $this->assertEquals('2022-06-15 22:30:00', $result5->format('Y-m-d H:i:s'));
    }

    /**
     * 测试时间解析异常情况
     */
    public function testParseTimeExceptions(): void
    {
        $extractor = new CertificateFieldExtractor();

        // 测试完全无效的时间格式
        $this->expectException(ExtractorException::class);
        $this->expectExceptionMessage('无效的时间格式');
        $extractor->parseTime('invalid-format');
    }
}
