# tls-x509-core

[English](README.md) | [中文](README.zh-CN.md)

[![Latest Version](https://img.shields.io/packagist/v/tourze/tls-x509-core.svg?style=flat-square)](https://packagist.org/packages/tourze/tls-x509-core)
[![License](https://img.shields.io/badge/license-MIT-blue.svg?style=flat-square)](LICENSE)
[![PHP Version Require](https://img.shields.io/packagist/php-v/tourze/tls-x509-core.svg?style=flat-square)](https://packagist.org/packages/tourze/tls-x509-core)
[![Coverage Status](https://img.shields.io/scrutinizer/coverage/g/tourze/tls-x509-core.svg?style=flat-square)](https://scrutinizer-ci.com/g/tourze/tls-x509-core/?branch=master)

一个为 TLS 协议实现提供 X.509 证书核心功能的 PHP 库。

## 特性

- **证书解析**: 从 PEM 和 DER 格式解析 X.509 证书
- **字段提取**: 提取证书字段、扩展和元数据
- **证书验证**: 验证证书有效期和结构
- **格式转换**: 在 PEM 和 DER 证书格式之间转换
- **扩展支持**: 访问 X.509 证书扩展，包括 OCSP URL 和 CRL 分发点
- **自动更新**: 支持证书自动更新和更新跟踪

## 安装

```bash
composer require tourze/tls-x509-core
```

### 系统要求

- PHP 8.1 或更高版本
- ext-hash 扩展

## 快速开始

### 解析证书

```php
<?php

use Tourze\TLSX509Core\Parser\CertificateParser;

$parser = new CertificateParser();

// 解析 PEM 格式证书
$pemData = '-----BEGIN CERTIFICATE-----
MIIDXTCC...'
$certificate = $parser->parsePEM($pemData);

// 访问证书信息
echo $certificate->getSerialNumber();
echo $certificate->getSubjectDN();
echo $certificate->getIssuerDN();

// 检查有效性
if ($certificate->isValid()) {
    echo "证书有效";
}
```

### 处理证书扩展

```php
<?php

use Tourze\TLSX509Core\Certificate\X509Certificate;

$certificate = new X509Certificate();

// 设置扩展
$certificate->setExtensions([
    '1.3.6.1.5.5.7.1.1' => ['ocsp' => ['http://ocsp.example.com']]
]);

// 检查扩展
if ($certificate->hasExtension('1.3.6.1.5.5.7.1.1')) {
    $extension = $certificate->getExtension('1.3.6.1.5.5.7.1.1');
}

// 获取 OCSP URL
$ocspUrls = $certificate->getOCSPURLs();
```

### 证书更新

```php
<?php

use Tourze\TLSX509Core\Certificate\X509Certificate;

$certificate = new X509Certificate();

// 启用自动更新
$certificate->enableAutoUpdate();

// 检查是否需要更新
if ($certificate->needsAutomaticUpdate()) {
    $certificate->performAutomaticUpdate();
}

// 手动标记更新
$certificate->markForUpdate();
$certificate->updateCertificate();
```

### 格式转换

```php
<?php

use Tourze\TLSX509Core\Parser\CertificateParser;

$parser = new CertificateParser();

// 将 PEM 转换为 DER
$pemData = '-----BEGIN CERTIFICATE-----...';
$derData = $parser->pemToDer($pemData);

// 将 DER 转换为 PEM
$pemData = $parser->derToPem($derData);
```

## API 文档

### 证书类

- `Certificate` - 具有公共字段的基本证书类
- `X509Certificate` - 具有高级功能的扩展 X.509 证书类
- `CertificateInterface` - 定义证书契约的接口

### 解析器类

- `CertificateParser` - PEM/DER 证书格式的主要解析器

### 提取器类

- `CertificateFieldExtractor` - 从已解析的证书数据中提取字段

### 异常类

- `CertificateException` - 一般证书相关异常
- `ParserException` - 证书解析异常
- `ExtractorException` - 字段提取异常

## 贡献

欢迎贡献！请随时提交 Pull Request。

## 许可证

MIT 许可证。请查看 [许可证文件](LICENSE) 以获取更多信息。
