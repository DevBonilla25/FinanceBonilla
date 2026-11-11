<?php

namespace Tests\Unit;

use App\Enums\CollectionActionResult;
use App\Enums\CollectionPaymentMethod;
use App\Enums\CollectionVerificationStatus;
use App\Enums\PaymentPromiseStatus;
use App\Enums\PortfolioCutoffStatus;
use PHPUnit\Framework\TestCase;

class EnumPresentationTest extends TestCase
{
    public function test_displays_business_states_in_spanish_with_semantic_colors(): void
    {
        $this->assertSame('Confirmado', CollectionVerificationStatus::Confirmed->getLabel());
        $this->assertSame('success', CollectionVerificationStatus::Confirmed->getColor());
        $this->assertSame('Rechazado', CollectionVerificationStatus::Rejected->getLabel());
        $this->assertSame('danger', CollectionVerificationStatus::Rejected->getColor());
        $this->assertSame('Cumplida', PaymentPromiseStatus::Fulfilled->getLabel());
        $this->assertSame('success', PaymentPromiseStatus::Fulfilled->getColor());
        $this->assertSame('Cancelada', PaymentPromiseStatus::Cancelled->getLabel());
        $this->assertSame('danger', PaymentPromiseStatus::Cancelled->getColor());
        $this->assertSame('Conciliado', PortfolioCutoffStatus::Reconciled->getLabel());
        $this->assertSame('success', PortfolioCutoffStatus::Reconciled->getColor());
    }

    public function test_displays_collection_results_and_payment_methods_in_spanish(): void
    {
        $this->assertSame('Pago reportado', CollectionActionResult::PaymentReported->getLabel());
        $this->assertSame('Depósito directo', CollectionPaymentMethod::Deposit->getLabel());
        $this->assertSame('Cheque', CollectionPaymentMethod::Check->getLabel());
    }
}
