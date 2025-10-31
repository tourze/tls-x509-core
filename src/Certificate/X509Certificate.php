<?php

declare(strict_types=1);

namespace Tourze\TLSX509Core\Certificate;

/**
 * X.509证书类
 *
 * 表示一个标准X.509格式的证书，包含所有证书字段和验证方法
 */
class X509Certificate extends Certificate
{
    /**
     * @var array<string, mixed>|null 扩展字段
     */
    private ?array $extensions = null;

    /**
     * @var string|null 签名
     */
    private ?string $signature = null;

    /**
     * @var array<int, string>|null 证书分发点
     */
    private ?array $crlDistributionPoints = null;

    /**
     * @var string|null OCSP响应器URL
     */
    private ?string $ocspResponderUrl = null;

    /**
     * @var array<int, string>|null OCSP URLs列表
     */
    private ?array $ocspURLs = null;

    /**
     * @var string|null 主题专有名称
     */
    private ?string $subjectDN = null;

    /**
     * @var string|null 颁发者专有名称
     */
    private ?string $issuerDN = null;

    /**
     * @var string|null 公钥的DER编码
     */
    private ?string $publicKeyDER = null;

    /**
     * @var bool 证书是否标记为需要更新
     */
    private bool $markedForUpdate = false;

    /**
     * @var \DateTimeImmutable|null 证书最后更新时间
     */
    private ?\DateTimeImmutable $lastUpdatedAt = null;

    /**
     * @var bool 是否启用自动更新
     */
    private bool $autoUpdateEnabled = false;

    /**
     * 获取证书扩展字段
     *
     * @return array<string, mixed>|null
     */
    public function getExtensions(): ?array
    {
        return $this->extensions;
    }

    /**
     * 设置证书扩展字段
     *
     * @param array<string, mixed> $extensions 扩展字段
     */
    public function setExtensions(array $extensions): void
    {
        $this->extensions = $extensions;
    }

    /**
     * 获取证书签名
     */
    public function getSignature(): ?string
    {
        return $this->signature;
    }

    /**
     * 设置证书签名
     *
     * @param string $signature 签名数据
     */
    public function setSignature(string $signature): void
    {
        $this->signature = $signature;
    }

    /**
     * 获取CRL分发点
     *
     * @return array<int, string>|null
     */
    public function getCRLDistributionPoints(): ?array
    {
        return $this->crlDistributionPoints;
    }

    /**
     * 设置CRL分发点
     *
     * @param array<int, string> $crlDistributionPoints CRL分发点
     */
    public function setCRLDistributionPoints(array $crlDistributionPoints): void
    {
        $this->crlDistributionPoints = $crlDistributionPoints;
    }

    /**
     * 获取OCSP响应器URL
     */
    public function getOCSPResponderUrl(): ?string
    {
        return $this->ocspResponderUrl;
    }

    /**
     * 设置OCSP响应器URL
     *
     * @param string $ocspResponderUrl OCSP响应器URL
     */
    public function setOCSPResponderUrl(string $ocspResponderUrl): void
    {
        $this->ocspResponderUrl = $ocspResponderUrl;
    }

    /**
     * 获取OCSP URLs列表
     *
     * @return array<int, string> 可用的OCSP URL列表
     */
    public function getOCSPURLs(): array
    {
        if (null === $this->ocspURLs) {
            $this->initializeOCSPURLs();
        }

        return $this->ocspURLs ?? [];
    }

    /**
     * 初始化OCSP URLs列表
     */
    private function initializeOCSPURLs(): void
    {
        $this->ocspURLs = [];
        $this->addResponderUrlToList();
        $this->addExtensionOCSPUrls();
    }

    /**
     * 添加单个OCSP响应器URL到列表中
     */
    private function addResponderUrlToList(): void
    {
        if (null !== $this->ocspResponderUrl) {
            $this->ocspURLs[] = $this->ocspResponderUrl;
        }
    }

    /**
     * 从证书扩展中添加OCSP URLs
     */
    private function addExtensionOCSPUrls(): void
    {
        // OID: 1.3.6.1.5.5.7.1.1 = Authority Information Access
        if (!$this->hasExtension('1.3.6.1.5.5.7.1.1')) {
            return;
        }

        $aia = $this->getExtension('1.3.6.1.5.5.7.1.1');
        if (!is_array($aia) || !isset($aia['ocsp'])) {
            return;
        }

        foreach ($aia['ocsp'] as $ocspUrl) {
            if (!in_array($ocspUrl, $this->ocspURLs ?? [], true)) {
                $this->ocspURLs[] = $ocspUrl;
            }
        }
    }

    /**
     * 设置OCSP URLs列表
     *
     * @param array<int, string> $ocspURLs OCSP URLs列表
     */
    public function setOCSPURLs(array $ocspURLs): void
    {
        $this->ocspURLs = $ocspURLs;
    }

    /**
     * 检查证书是否具有指定的扩展
     *
     * @param string $oid 扩展OID
     */
    public function hasExtension(string $oid): bool
    {
        if (null === $this->extensions) {
            return false;
        }

        return isset($this->extensions[$oid]);
    }

    /**
     * 获取指定的扩展字段
     *
     * @param string $oid 扩展OID
     *
     * @return mixed|null
     */
    public function getExtension(string $oid): mixed
    {
        if (!$this->hasExtension($oid)) {
            return null;
        }

        return $this->extensions[$oid] ?? null;
    }

    /**
     * 获取主题专有名称(DN)
     *
     * @param bool $derFormat 是否返回DER编码格式
     */
    public function getSubjectDN(bool $derFormat = false): ?string
    {
        if ($derFormat) {
            return $this->getSubjectDNDER();
        }

        return $this->subjectDN;
    }

    /**
     * 获取主题专有名称的DER编码
     *
     * @return string DER编码的主题DN
     */
    public function getSubjectDNDER(): string
    {
        // 简化实现，实际应该将文本格式的DN转换为DER编码
        // 这里假设已经有DER编码数据或者使用占位符
        return $this->subjectDN ?? 'subject-dn-der-placeholder';
    }

    /**
     * 设置主题专有名称(DN)
     *
     * @param string $subjectDN 主题专有名称
     */
    public function setSubjectDN(string $subjectDN): void
    {
        $this->subjectDN = $subjectDN;
    }

    /**
     * 获取颁发者专有名称(DN)
     *
     * @param bool $derFormat 是否返回DER编码格式
     */
    public function getIssuerDN(bool $derFormat = false): ?string
    {
        if ($derFormat) {
            return $this->getIssuerDNDER();
        }

        return $this->issuerDN;
    }

    /**
     * 获取颁发者专有名称的DER编码
     *
     * @return string DER编码的颁发者DN
     */
    public function getIssuerDNDER(): string
    {
        // 简化实现，实际应该将文本格式的DN转换为DER编码
        // 这里假设已经有DER编码数据或者使用占位符
        return $this->issuerDN ?? 'issuer-dn-der-placeholder';
    }

    /**
     * 设置颁发者专有名称(DN)
     *
     * @param string $issuerDN 颁发者专有名称
     */
    public function setIssuerDN(string $issuerDN): void
    {
        $this->issuerDN = $issuerDN;
    }

    /**
     * 获取公钥的DER编码
     */
    public function getPublicKeyDER(): ?string
    {
        return $this->publicKeyDER;
    }

    /**
     * 设置公钥的DER编码
     *
     * @param string $publicKeyDER 公钥的DER编码
     */
    public function setPublicKeyDER(string $publicKeyDER): void
    {
        $this->publicKeyDER = $publicKeyDER;
    }

    /**
     * 获取证书的PEM格式表示
     *
     * @return string PEM格式的证书
     */
    public function toPEM(): string
    {
        // 简化实现，返回一个基本的PEM结构
        return "-----BEGIN CERTIFICATE-----\n" .
            "MIIDXTCC... (certificate data)...\n" .
            '-----END CERTIFICATE-----';
    }

    /**
     * 检查证书是否标记为需要更新
     */
    public function isMarkedForUpdate(): bool
    {
        return $this->markedForUpdate;
    }

    /**
     * 将证书标记为需要更新
     */
    public function markForUpdate(): void
    {
        $this->markedForUpdate = true;
    }

    /**
     * 清除证书的更新标记
     */
    public function clearUpdateMark(): void
    {
        $this->markedForUpdate = false;
    }

    /**
     * 获取证书最后更新时间
     */
    public function getLastUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->lastUpdatedAt;
    }

    /**
     * 设置证书最后更新时间
     *
     * @param \DateTimeImmutable $lastUpdatedAt 最后更新时间
     */
    public function setLastUpdatedAt(\DateTimeImmutable $lastUpdatedAt): void
    {
        $this->lastUpdatedAt = $lastUpdatedAt;
    }

    /**
     * 检查是否启用自动更新
     */
    public function isAutoUpdateEnabled(): bool
    {
        return $this->autoUpdateEnabled;
    }

    /**
     * 启用自动更新
     */
    public function enableAutoUpdate(): void
    {
        $this->autoUpdateEnabled = true;
    }

    /**
     * 禁用自动更新
     */
    public function disableAutoUpdate(): void
    {
        $this->autoUpdateEnabled = false;
    }

    /**
     * 执行证书更新过程
     *
     * @return bool 更新是否成功
     */
    public function updateCertificate(): bool
    {
        if (!$this->markedForUpdate) {
            return false;
        }

        // 模拟更新过程
        $this->lastUpdatedAt = new \DateTimeImmutable();
        $this->markedForUpdate = false;

        return true;
    }

    /**
     * 检查证书是否需要自动更新
     */
    public function needsAutomaticUpdate(): bool
    {
        if (!$this->autoUpdateEnabled) {
            return false;
        }

        // 检查证书是否即将过期（例如，30天内过期）
        $notAfter = $this->getNotAfter();
        if (null === $notAfter) {
            return false;
        }

        $now = new \DateTimeImmutable();
        $expiryThreshold = $now->modify('+30 days');

        return $notAfter <= $expiryThreshold;
    }

    /**
     * 执行自动更新
     *
     * @return bool 自动更新是否成功
     */
    public function performAutomaticUpdate(): bool
    {
        if (!$this->needsAutomaticUpdate()) {
            return false;
        }

        // 标记为需要更新并执行更新
        $this->markForUpdate();

        return $this->updateCertificate();
    }
}
