<?php

declare(strict_types=1);

namespace App\Domain\Shared\Exceptions;

use RuntimeException;
use Throwable;

final class ProviderException extends RuntimeException
{
    public const TYPE_DISALLOWED_HOST = 'disallowed_host';
    public const TYPE_TIMEOUT = 'timeout';
    public const TYPE_CONNECTION = 'connection';
    public const TYPE_RATE_LIMITED = 'rate_limited';
    public const TYPE_NOT_FOUND = 'not_found';
    public const TYPE_CLIENT_ERROR = 'client_error';
    public const TYPE_SERVER_ERROR = 'server_error';
    public const TYPE_INVALID_JSON = 'invalid_json';
    public const TYPE_CONTRACT_VIOLATION = 'contract_violation';
    public const TYPE_UNEXPECTED_STATUS = 'unexpected_status';

    public function __construct(
        public readonly string $errorType,
        public readonly string $provider,
        public readonly string $endpointPath,
        string $message,
        public readonly ?int $httpStatus = null,
        public readonly ?int $retryAfterSeconds = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $httpStatus ?? 0, $previous);
    }

    public static function disallowedHost(string $provider, string $endpointPath): self
    {
        return new self(
            self::TYPE_DISALLOWED_HOST,
            $provider,
            $endpointPath,
            'URL provider ditolak karena tidak memenuhi kebijakan keamanan allowlist HTTPS.'
        );
    }

    public static function timeout(string $provider, string $endpointPath, ?Throwable $previous = null): self
    {
        return new self(
            self::TYPE_TIMEOUT,
            $provider,
            $endpointPath,
            'Permintaan ke provider melebihi batas waktu.',
            null,
            null,
            $previous
        );
    }

    public static function connection(string $provider, string $endpointPath, ?Throwable $previous = null): self
    {
        return new self(
            self::TYPE_CONNECTION,
            $provider,
            $endpointPath,
            'Gagal terhubung ke provider.',
            null,
            null,
            $previous
        );
    }

    public static function rateLimited(
        string $provider,
        string $endpointPath,
        ?int $httpStatus = null,
        ?int $retryAfterSeconds = null,
    ): self {
        return new self(
            self::TYPE_RATE_LIMITED,
            $provider,
            $endpointPath,
            'Batas frekuensi permintaan provider tercapai. Silakan coba lagi beberapa saat.',
            $httpStatus,
            $retryAfterSeconds
        );
    }

    public static function notFound(string $provider, string $endpointPath): self
    {
        return new self(
            self::TYPE_NOT_FOUND,
            $provider,
            $endpointPath,
            'Data tidak ditemukan pada provider.',
            404
        );
    }

    public static function clientError(string $provider, string $endpointPath, int $status): self
    {
        return new self(
            self::TYPE_CLIENT_ERROR,
            $provider,
            $endpointPath,
            "Provider mengembalikan status kesalahan klien ({$status}).",
            $status
        );
    }

    public static function serverError(string $provider, string $endpointPath, int $status): self
    {
        return new self(
            self::TYPE_SERVER_ERROR,
            $provider,
            $endpointPath,
            "Provider sedang mengalami gangguan server ({$status}).",
            $status
        );
    }

    public static function invalidJson(string $provider, string $endpointPath, string $reason, ?Throwable $previous = null): self
    {
        return new self(
            self::TYPE_INVALID_JSON,
            $provider,
            $endpointPath,
            "Respons provider tidak valid ({$reason}).",
            null,
            null,
            $previous
        );
    }

    public static function contractViolation(string $provider, string $endpointPath, string $reason): self
    {
        return new self(
            self::TYPE_CONTRACT_VIOLATION,
            $provider,
            $endpointPath,
            "Struktur data provider tidak sesuai kontrak ({$reason})."
        );
    }

    public static function unexpectedStatus(string $provider, string $endpointPath, int $status): self
    {
        return new self(
            self::TYPE_UNEXPECTED_STATUS,
            $provider,
            $endpointPath,
            "Provider mengembalikan status HTTP tidak terduga ({$status}).",
            $status
        );
    }
}