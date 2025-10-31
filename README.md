# TLS-X509-Core

[English](README.md) | [中文](README.zh-CN.md)

[![Latest Version](https://img.shields.io/packagist/v/tourze/tls-x509-core.svg?style=flat-square)](https://packagist.org/packages/tourze/tls-x509-core)
[![License](https://img.shields.io/badge/license-MIT-blue.svg?style=flat-square)](LICENSE)
[![PHP Version Require](https://img.shields.io/packagist/php-v/tourze/tls-x509-core.svg?style=flat-square)](https://packagist.org/packages/tourze/tls-x509-core)
[![Coverage Status](https://img.shields.io/scrutinizer/coverage/g/tourze/tls-x509-core.svg?style=flat-square)](https://scrutinizer-ci.com/g/tourze/tls-x509-core/?branch=master)

A PHP library providing X.509 certificate core functionality for TLS protocol implementations.

## Features

- **Certificate Parsing**: Parse X.509 certificates from PEM and DER formats
- **Field Extraction**: Extract certificate fields, extensions, and metadata
- **Certificate Validation**: Validate certificate validity periods and structure
- **Format Conversion**: Convert between PEM and DER certificate formats
- **Extension Support**: Access X.509 certificate extensions including OCSP URLs and CRL distribution points
- **Automatic Updates**: Support for certificate auto-renewal and update tracking

## Installation

```bash
composer require tourze/tls-x509-core
```

### Requirements

- PHP 8.1 or higher
- ext-hash extension

## Quick Start

### Parsing a Certificate

```php
<?php

use Tourze\TLSX509Core\Parser\CertificateParser;

$parser = new CertificateParser();

// Parse PEM format certificate
$pemData = '-----BEGIN CERTIFICATE-----
MIIDXTCC...'
$certificate = $parser->parsePEM($pemData);

// Access certificate information
echo $certificate->getSerialNumber();
echo $certificate->getSubjectDN();
echo $certificate->getIssuerDN();

// Check validity
if ($certificate->isValid()) {
    echo "Certificate is valid";
}
```

### Working with Certificate Extensions

```php
<?php

use Tourze\TLSX509Core\Certificate\X509Certificate;

$certificate = new X509Certificate();

// Set extensions
$certificate->setExtensions([
    '1.3.6.1.5.5.7.1.1' => ['ocsp' => ['http://ocsp.example.com']]
]);

// Check for extensions
if ($certificate->hasExtension('1.3.6.1.5.5.7.1.1')) {
    $extension = $certificate->getExtension('1.3.6.1.5.5.7.1.1');
}

// Get OCSP URLs
$ocspUrls = $certificate->getOCSPURLs();
```

### Certificate Updates

```php
<?php

use Tourze\TLSX509Core\Certificate\X509Certificate;

$certificate = new X509Certificate();

// Enable automatic updates
$certificate->enableAutoUpdate();

// Check if update is needed
if ($certificate->needsAutomaticUpdate()) {
    $certificate->performAutomaticUpdate();
}

// Manual update marking
$certificate->markForUpdate();
$certificate->updateCertificate();
```

### Format Conversion

```php
<?php

use Tourze\TLSX509Core\Parser\CertificateParser;

$parser = new CertificateParser();

// Convert PEM to DER
$pemData = '-----BEGIN CERTIFICATE-----...';
$derData = $parser->pemToDer($pemData);

// Convert DER to PEM
$pemData = $parser->derToPem($derData);
```

## API Documentation

### Certificate Classes

- `Certificate` - Base certificate class with common fields
- `X509Certificate` - Extended X.509 certificate with advanced features
- `CertificateInterface` - Interface defining certificate contracts

### Parser Classes

- `CertificateParser` - Main parser for PEM/DER certificate formats

### Extractor Classes

- `CertificateFieldExtractor` - Extracts fields from parsed certificate data

### Exception Classes

- `CertificateException` - General certificate-related exceptions
- `ParserException` - Certificate parsing exceptions
- `ExtractorException` - Field extraction exceptions

## Contributing

Contributions are welcome! Please feel free to submit a Pull Request.

## License

The MIT License (MIT). Please see [License File](LICENSE) for more information.
