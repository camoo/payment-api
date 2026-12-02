<?php

declare(strict_types=1);

namespace Camoo\Payment\Tests\Api;

use Camoo\Http\Curl\Domain\Response\ResponseInterface;
use Camoo\Payment\Api\PaymentApi;
use Camoo\Payment\Enum\Endpoint;
use Camoo\Payment\Exception\ApiException;
use Camoo\Payment\Http\Client;
use Camoo\Payment\Models\Payment;
use Camoo\Payment\ValueObject\Money;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(PaymentApi::class)] final class PaymentApiTest extends TestCase
{
    public function testCashoutSuccess(): void
    {
        $mockClient = $this->createMock(Client::class);
        $mockResponse = $this->createMock(ResponseInterface::class);

        // 1) Expect a POST call to CASH_OUT endpoint with specific payload
        $mockClient->expects($this->once())
            ->method('post')
            ->with(
                $this->equalTo(Endpoint::CASH_OUT),
                $this->equalTo(['foo' => 'bar'])
            )
            ->willReturn($mockResponse);

        // 2) Mock handleRequestResponse to return an array that includes 'cashOut' and top-level Payment fields
        $mockClient->expects($this->once())
            ->method('handleRequestResponse')
            ->with($this->equalTo($mockResponse))
            ->willReturn([
                // The presence of 'cashOut' ensures no ApiException is thrown
                'cashOut' => [
                    'id' => 'a123',
                    'amount' => 1000,
                    'currency' => 'XAF',
                    'created_at' => time(),
                    'network' => 'MTN',
                    'status' => 'success',
                ],

            ]);

        $paymentApi = new PaymentApi($mockClient);
        $payment = $paymentApi->cashout(['foo' => 'bar']);

        // Verify we got a valid Payment model back
        $this->assertInstanceOf(Payment::class, $payment);
        $this->assertSame('a123', $payment->id);
        $this->assertInstanceOf(Money::class, $payment->amount);
        $this->assertSame(1000.0, $payment->amount->amount);
        $this->assertSame('XAF', $payment->amount->currency->value);
        $this->assertSame('MTN', $payment->network);
        $this->assertSame('success', $payment->status);
    }

    public function testCashoutThrowsExceptionOnMissingCashOutData(): void
    {
        $mockClient = $this->createMock(Client::class);
        $mockResponse = $this->createMock(ResponseInterface::class);

        $mockClient->expects($this->once())
            ->method('post')
            ->with($this->equalTo(Endpoint::CASH_OUT), $this->equalTo([]))
            ->willReturn($mockResponse);

        // Missing 'cashOut' key => triggers exception
        $mockClient->expects($this->once())
            ->method('handleRequestResponse')
            ->willReturn([
                'id' => 'b123',
                'amount' => 1000,
                'currency' => 'XAF',
                'created_at' => time(),
                'network' => 'MTN',
                'status' => 'success',
            ]);

        $paymentApi = new PaymentApi($mockClient);

        $this->expectException(ApiException::class);
        $this->expectExceptionMessage('Invalid cashOut data in response');

        // Should throw an exception
        $paymentApi->cashout([]);
    }

    public function testVerifySuccess(): void
    {
        $mockClient = $this->createMock(Client::class);
        $mockResponse = $this->createMock(ResponseInterface::class);

        // 1) Expect a GET call to VERIFY endpoint with ['id' => 'TX123']
        $mockClient->expects($this->once())
            ->method('get')
            ->with(
                $this->equalTo(Endpoint::VERIFY),
                $this->equalTo(['id' => 'TX123'])
            )
            ->willReturn($mockResponse);

        // 2) Mock handleRequestResponse to return an array that includes 'verify' and top-level Payment fields
        $mockClient->expects($this->once())
            ->method('handleRequestResponse')
            ->willReturn([
                'verify' => [
                    'id' => 'c999',
                    'external_reference' => 'ORD-999',
                    'amount' => 2500,
                    'currency' => 'XAF',
                    'fees' => 75,
                    'net_amount' => 2425,
                    'created_at' => time(),
                    'network' => 'ORANGE',
                    'status' => 'pending',
                    'phone_number' => '237690000001',
                    'country' => 'CM',
                    'completed_at' => null,
                    'notified_at' => '2026-01-02T23:14:03+01:00',
                ],

            ]);

        $paymentApi = new PaymentApi($mockClient);
        $payment = $paymentApi->verify('TX123');

        $this->assertInstanceOf(Payment::class, $payment);
        $this->assertSame('c999', $payment->id);
        $this->assertSame('ORD-999', $payment->externalReference);
        $this->assertSame(2500.0, $payment->amount->amount);
        $this->assertSame(75.0, $payment->fees);
        $this->assertSame(2425.0, $payment->netAmount);
        $this->assertSame('XAF', $payment->amount->currency->value);
        $this->assertSame('ORANGE', $payment->network);
        $this->assertSame('pending', $payment->status);
        $this->assertSame('237690000001', $payment->phoneNumber);
        $this->assertSame('CM', $payment->country);
        $this->assertNull($payment->completedAt);
        $this->assertSame('2026-01-02T22:14:03+00:00', $payment->notifiedAt?->format(\DateTimeInterface::ATOM));
    }

    public function testVerifyThrowsExceptionOnMissingVerifyData(): void
    {
        $mockClient = $this->createMock(Client::class);
        $mockResponse = $this->createMock(ResponseInterface::class);

        $mockClient->expects($this->once())
            ->method('get')
            ->with($this->equalTo(Endpoint::VERIFY), $this->equalTo(['id' => 'TX123']))
            ->willReturn($mockResponse);

        // Missing 'verify' key => triggers exception
        $mockClient->expects($this->once())
            ->method('handleRequestResponse')
            ->willReturn([
                'id' => 999,
                'amount' => 2500,
                'currency' => 'XAF',
                'created_at' => time(),
                'network' => 'ORANGE',
                'status' => 'pending',
            ]);

        $paymentApi = new PaymentApi($mockClient);

        $this->expectException(ApiException::class);
        $this->expectExceptionMessage('Invalid verify data in response');

        $paymentApi->verify('TX123');
    }
}
