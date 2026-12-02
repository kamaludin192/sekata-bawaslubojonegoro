<?php

namespace App\Infrastructure\Security;

use App\Contracts\ClockInterface;
use InvalidArgumentException;

final readonly class TotpAuthenticator
{
    private const BASE32_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    private const PERIOD_SECONDS = 30;

    private const DIGITS = 6;

    public function __construct(
        private ClockInterface $clock,
    ) {}

    public function generateSecret(int $byteLength = 20): string
    {
        $bytes = random_bytes($byteLength);

        return $this->base32Encode($bytes);
    }

    public function buildOtpAuthUri(string $issuer, string $accountEmail, string $secret): string
    {
        $encodedIssuer = rawurlencode($issuer);
        $encodedLabel = rawurlencode($issuer.':'.$accountEmail);

        return "otpauth://totp/{$encodedLabel}?secret={$secret}&issuer={$encodedIssuer}&algorithm=SHA1&digits="
            .self::DIGITS.'&period='.self::PERIOD_SECONDS;
    }

    public function currentStep(): int
    {
        return (int) floor($this->clock->now()->getTimestamp() / self::PERIOD_SECONDS);
    }

    public function codeForStep(string $secret, int $step): string
    {
        $key = $this->base32Decode($secret);
        $binaryStep = pack('N*', 0).pack('N*', $step);
        $hash = hash_hmac('sha1', $binaryStep, $key, true);

        $offset = ord($hash[strlen($hash) - 1]) & 0x0F;
        $truncated = (
            ((ord($hash[$offset]) & 0x7F) << 24) |
            ((ord($hash[$offset + 1]) & 0xFF) << 16) |
            ((ord($hash[$offset + 2]) & 0xFF) << 8) |
            (ord($hash[$offset + 3]) & 0xFF)
        );

        $otp = $truncated % (10 ** self::DIGITS);

        return str_pad((string) $otp, self::DIGITS, '0', STR_PAD_LEFT);
    }

    /**
     * Verify a 6-digit TOTP code within ±$toleranceSteps (default ±30 seconds)
     * and return the matched integer time-step for anti-replay persistence.
     */
    public function verifyWithTolerance(string $secret, string $code, int $toleranceSteps = 1): ?int
    {
        $normalizedCode = preg_replace('/\s+/', '', trim($code)) ?? '';
        if (preg_match('/^\d{6}$/', $normalizedCode) !== 1) {
            return null;
        }

        $currentStep = $this->currentStep();

        for ($offset = -$toleranceSteps; $offset <= $toleranceSteps; $offset++) {
            $candidateStep = $currentStep + $offset;
            if ($candidateStep < 0) {
                continue;
            }

            if (hash_equals($this->codeForStep($secret, $candidateStep), $normalizedCode)) {
                return $candidateStep;
            }
        }

        return null;
    }

    private function base32Encode(string $data): string
    {
        $bits = '';
        $length = strlen($data);
        for ($i = 0; $i < $length; $i++) {
            $bits .= str_pad(decbin(ord($data[$i])), 8, '0', STR_PAD_LEFT);
        }

        $encoded = '';
        $bitLen = strlen($bits);
        for ($i = 0; $i < $bitLen; $i += 5) {
            $chunk = str_pad(substr($bits, $i, 5), 5, '0', STR_PAD_RIGHT);
            $encoded .= self::BASE32_ALPHABET[bindec($chunk)];
        }

        return $encoded;
    }

    private function base32Decode(string $secret): string
    {
        $clean = strtoupper(rtrim(preg_replace('/\s+/', '', $secret) ?? '', '='));
        if ($clean === '') {
            throw new InvalidArgumentException('Secret Base32 TOTP tidak boleh kosong.');
        }

        $bits = '';
        $length = strlen($clean);
        for ($i = 0; $i < $length; $i++) {
            $pos = strpos(self::BASE32_ALPHABET, $clean[$i]);
            if ($pos === false) {
                throw new InvalidArgumentException('Karakter Base32 TOTP tidak valid.');
            }
            $bits .= str_pad(decbin($pos), 5, '0', STR_PAD_LEFT);
        }

        $bytes = '';
        $byteCount = intdiv(strlen($bits), 8);
        for ($i = 0; $i < $byteCount; $i++) {
            $bytes .= chr((int) bindec(substr($bits, $i * 8, 8)));
        }

        return $bytes;
    }
}
