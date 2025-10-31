<?php

declare(strict_types=1);

namespace Tourze\TLSX509Core\Certificate;

use Tourze\TLSX509Core\Exception\CertificateValidationException;

/**
 * 通用证书类
 *
 * 表示一个X.509证书，包含所有证书字段和验证方法
 */
abstract class Certificate
{
    /**
     * @var int|null 证书版本
     */
    private ?int $version = null;

    /**
     * @var string|null 序列号
     */
    private ?string $serialNumber = null;

    /**
     * @var string|null 签名算法
     */
    private ?string $signatureAlgorithm = null;

    /**
     * @var array<string, string>|null 颁发者信息
     */
    private ?array $issuer = null;

    /**
     * @var array<string, string>|null 主题信息
     */
    private ?array $subject = null;

    /**
     * @var \DateTimeImmutable|null 证书有效期开始时间
     */
    private ?\DateTimeImmutable $notBefore = null;

    /**
     * @var \DateTimeImmutable|null 证书有效期结束时间
     */
    private ?\DateTimeImmutable $notAfter = null;

    /**
     * @var string|null 公钥
     */
    private ?string $publicKey = null;

    /**
     * 获取证书版本
     */
    public function getVersion(): ?int
    {
        return $this->version;
    }

    /**
     * 设置证书版本
     *
     * @param int $version 证书版本
     *
     * @throws CertificateValidationException 当版本号无效时
     */
    public function setVersion(int $version): void
    {
        if ($version < 0) {
            throw new CertificateValidationException('无效的证书版本');
        }

        $this->version = $version;
    }

    /**
     * 获取序列号
     */
    public function getSerialNumber(): ?string
    {
        return $this->serialNumber;
    }

    /**
     * 设置序列号
     *
     * @param string $serialNumber 序列号
     */
    public function setSerialNumber(string $serialNumber): void
    {
        $this->serialNumber = $serialNumber;
    }

    /**
     * 获取签名算法
     */
    public function getSignatureAlgorithm(): ?string
    {
        return $this->signatureAlgorithm;
    }

    /**
     * 设置签名算法
     *
     * @param string $signatureAlgorithm 签名算法
     */
    public function setSignatureAlgorithm(string $signatureAlgorithm): void
    {
        $this->signatureAlgorithm = $signatureAlgorithm;
    }

    /**
     * 获取颁发者信息
     *
     * @return array<string, string>|null
     */
    public function getIssuer(): ?array
    {
        return $this->issuer;
    }

    /**
     * 设置颁发者信息
     *
     * @param array<string, string> $issuer 颁发者信息
     */
    public function setIssuer(array $issuer): void
    {
        $this->issuer = $issuer;
    }

    /**
     * 获取主题信息
     *
     * @return array<string, string>|null
     */
    public function getSubject(): ?array
    {
        return $this->subject;
    }

    /**
     * 设置主题信息
     *
     * @param array<string, string> $subject 主题信息
     */
    public function setSubject(array $subject): void
    {
        $this->subject = $subject;
    }

    /**
     * 获取证书有效期开始时间
     */
    public function getNotBefore(): ?\DateTimeImmutable
    {
        return $this->notBefore;
    }

    /**
     * 设置证书有效期开始时间
     *
     * @param \DateTimeImmutable $notBefore 有效期开始时间
     */
    public function setNotBefore(\DateTimeImmutable $notBefore): void
    {
        $this->notBefore = $notBefore;
    }

    /**
     * 获取证书有效期结束时间
     */
    public function getNotAfter(): ?\DateTimeImmutable
    {
        return $this->notAfter;
    }

    /**
     * 设置证书有效期结束时间
     *
     * @param \DateTimeImmutable $notAfter 有效期结束时间
     */
    public function setNotAfter(\DateTimeImmutable $notAfter): void
    {
        $this->notAfter = $notAfter;
    }

    /**
     * 获取公钥
     */
    public function getPublicKey(): ?string
    {
        return $this->publicKey;
    }

    /**
     * 设置公钥
     *
     * @param string $publicKey 公钥
     */
    public function setPublicKey(string $publicKey): void
    {
        $this->publicKey = $publicKey;
    }

    /**
     * 检查证书是否在有效期内
     *
     * @return bool 如果证书在有效期内则返回true
     */
    public function isValid(): bool
    {
        if (null === $this->notBefore || null === $this->notAfter) {
            return false;
        }

        $now = new \DateTimeImmutable();

        return $now >= $this->notBefore && $now <= $this->notAfter;
    }
}
