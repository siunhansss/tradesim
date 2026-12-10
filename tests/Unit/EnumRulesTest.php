<?php

namespace Tests\Unit;

use App\Enums\AlertCondition;
use App\Enums\LedgerType;
use App\Enums\OrderStatus;
use PHPUnit\Framework\TestCase;

/** Quy tắc trong Enum (đặc tả mục 13.4: unit test cho Enum chuyển trạng thái). */
class EnumRulesTest extends TestCase
{
    public function test_order_status_transitions_follow_state_diagram(): void
    {
        $allowed = [
            'pending' => ['partially_filled', 'filled', 'cancelled', 'rejected'],
            'partially_filled' => ['partially_filled', 'filled', 'cancelled'],
            'filled' => [],
            'cancelled' => [],
            'rejected' => [],
        ];

        foreach (OrderStatus::cases() as $from) {
            foreach (OrderStatus::cases() as $to) {
                $this->assertSame(
                    in_array($to->value, $allowed[$from->value], true),
                    $from->canTransitionTo($to),
                    "{$from->value} -> {$to->value}",
                );
            }
        }
    }

    public function test_only_pending_and_partial_orders_are_open(): void
    {
        $open = array_values(array_filter(OrderStatus::cases(), fn (OrderStatus $s) => $s->isOpen()));

        $this->assertSame([OrderStatus::Pending, OrderStatus::PartiallyFilled], $open);
    }

    public function test_hold_and_release_only_affect_reserved_cash(): void
    {
        foreach (LedgerType::cases() as $type) {
            $this->assertSame(in_array($type, [LedgerType::Hold, LedgerType::Release], true), $type->affectsReservedOnly(), $type->value);
        }
    }

    public function test_alert_conditions(): void
    {
        $this->assertTrue(AlertCondition::AtOrAbove->isMet(26_000, 26_000));
        $this->assertTrue(AlertCondition::AtOrAbove->isMet(26_050, 26_000));
        $this->assertFalse(AlertCondition::AtOrAbove->isMet(25_950, 26_000));
        $this->assertTrue(AlertCondition::AtOrBelow->isMet(26_000, 26_000));
        $this->assertFalse(AlertCondition::AtOrBelow->isMet(26_050, 26_000));
    }
}
