<?php

declare(strict_types=1);

namespace Camoo\Payment\Models;

use Camoo\Payment\Enum\Currency;
use Camoo\Payment\Exception\InvalidArgumentException;
use Camoo\Payment\ValueObject\Money;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Exception;

final class Account implements ModelInterface
{
    private const TIME_ZONE = 'UTC';

    public function __construct(
        public readonly Money $balance,
        public readonly DateTimeInterface $viewedAt
    ) {
    }

    /** @param array<string, mixed> $data
     * @throws Exception
     */
    public static function fromArray(array $data): self
    {
        $account = $data['account'] ?? null;
        if (!is_array($account)) {
            throw new InvalidArgumentException('Missing required field "account" for Account creation.');
        }

        $balance = $account['balance'] ?? 0.0;
        if (!is_numeric($balance)) {
            throw new InvalidArgumentException('Field "balance" must be numeric.');
        }

        $date = $account['date'] ?? null;
        if (!is_string($date) || trim($date) === '') {
            throw new InvalidArgumentException('Missing required field "date" for Account creation.');
        }

        return new self(
            new Money(
                amount: (float)$balance,
                currency: Currency::from((string)($account['currency'] ?? 'XAF'))
            ),
            (new DateTimeImmutable($date))->setTimezone(new DateTimeZone(self::TIME_ZONE))
        );
    }

    public function toArray(): array
    {
        return [
            'balance' => [
                'amount' => $this->balance->amount,
                'currency' => $this->balance->currency->value,
            ],
            'viewedAt' => $this->viewedAt->format('Y-m-d H:i:s'),
        ];
    }
}
