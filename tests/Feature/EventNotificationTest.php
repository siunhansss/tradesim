<?php

namespace Tests\Feature;

use App\Events\OrderCancelled;
use App\Events\OrderFilled;
use App\Events\PricesUpdated;
use App\Jobs\EvaluatePriceAlerts;
use App\Listeners\QueuePriceAlertEvaluation;
use App\Listeners\SendOrderCancelledNotification;
use App\Listeners\SendOrderFilledNotification;
use App\Models\Order;
use App\Models\PriceAlert;
use App\Models\Stock;
use App\Models\User;
use App\Notifications\PriceAlertTriggered;
use App\Services\PriceEngine;
use App\Services\SessionCloser;
use App\Services\WalletService;
use Database\Seeders\MarketSettingSeeder;
use Illuminate\Events\CallQueuedListener;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Event, Queue và Notification (quy trình 5.7, đặc tả mục 14.3, tiêu chí mục 11):
 * thông báo khớp/hủy lệnh qua Event + Queue, cảnh báo giá qua ứng dụng và email.
 */
class EventNotificationTest extends TestCase
{
    use RefreshDatabase;

    private User $trader;

    private Stock $stock;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(MarketSettingSeeder::class);
        $this->stock = Stock::factory()->create(['symbol' => 'HPG', 'reference_price' => 26_000, ...Stock::priceBand(26_000), 'last_price' => 26_000]);
        $this->trader = User::factory()->create();
        app(WalletService::class)->openWithInitialCapital($this->trader);
    }

    private function order(array $data): void
    {
        $this->actingAs($this->trader)->post('/orders', [
            'stock_id' => $this->stock->id, 'side' => 'buy', 'type' => 'MP', 'quantity' => 1000, 'request_key' => (string) Str::uuid(), ...$data,
        ])->assertSessionHas('success');
    }

    public function test_order_notification_listeners_run_on_queue(): void
    {
        Queue::fake();

        $this->order([]);
        Queue::assertPushed(CallQueuedListener::class, fn ($job) => $job->class === SendOrderFilledNotification::class);

        $this->order(['type' => 'LO', 'limit_price' => 25_000]);
        $this->actingAs($this->trader)->delete('/orders/'.Order::query()->latest('id')->value('id'))->assertSessionHas('success');
        Queue::assertPushed(CallQueuedListener::class, fn ($job) => $job->class === SendOrderCancelledNotification::class);
    }

    public function test_filled_and_cancelled_orders_create_notifications_without_balances(): void
    {
        $this->order([]);
        $this->order(['type' => 'LO', 'limit_price' => 25_000]);
        $this->actingAs($this->trader)->delete('/orders/'.Order::query()->latest('id')->value('id'));

        $kinds = $this->trader->notifications()->get()->pluck('data.kind')->all();
        $this->assertContains('order_filled', $kinds);
        $this->assertContains('order_cancelled', $kinds);
        $this->assertDatabaseHas('audit_logs', ['action' => 'order.fill']);

        // BR-20: không chứa số dư.
        foreach ($this->trader->notifications as $n) {
            $this->assertStringNotContainsString('100.000.000', $n->data['message']);
            $this->assertStringNotContainsStringIgnoringCase('số dư', $n->data['message']);
        }

        $this->actingAs($this->trader)->get('/notifications')->assertOk()->assertSee('Hủy lệnh');
    }

    public function test_session_close_cancellation_is_flagged_as_system(): void
    {
        Event::fake([OrderCancelled::class]);
        $this->order(['type' => 'LO', 'limit_price' => 25_000]);

        app(SessionCloser::class)->close('test');

        Event::assertDispatched(OrderCancelled::class, fn (OrderCancelled $e) => $e->bySystem && $e->reason === 'Hết phiên giao dịch');
    }

    public function test_single_notification_is_marked_read_and_redirects_inside_app(): void
    {
        $this->order([]);
        $n = $this->trader->notifications()->sole();

        $this->actingAs($this->trader)->patch("/notifications/{$n->id}")->assertRedirect('/orders');
        $this->assertNotNull($n->fresh()->read_at);

        $other = User::factory()->create();
        $this->actingAs($other)->patch("/notifications/{$n->id}")->assertNotFound();
    }

    public function test_price_tick_dispatches_event_and_queues_alert_check_for_changed_stocks(): void
    {
        Event::fake([PricesUpdated::class, OrderFilled::class]);
        app(PriceEngine::class)->tick('test');
        Event::assertDispatched(PricesUpdated::class, fn ($e) => $e->stockIds === [$this->stock->id]);

        Queue::fake();
        (new QueuePriceAlertEvaluation)->handle(new PricesUpdated([$this->stock->id]));
        Queue::assertPushed(EvaluatePriceAlerts::class, fn ($job) => $job->stockIds === [$this->stock->id]);
    }

    public function test_price_alert_is_sent_in_app_and_by_email_once(): void
    {
        Notification::fake();
        PriceAlert::query()->create(['user_id' => $this->trader->id, 'stock_id' => $this->stock->id, 'condition' => 'gte', 'target_price' => 25_000, 'status' => 'active']);

        (new EvaluatePriceAlerts([$this->stock->id]))->handle();
        (new EvaluatePriceAlerts([$this->stock->id]))->handle();

        Notification::assertSentToTimes($this->trader, PriceAlertTriggered::class, 1);
        Notification::assertSentTo($this->trader, PriceAlertTriggered::class, function (PriceAlertTriggered $n, array $channels) {
            $mail = $n->toMail($this->trader);

            return $channels === ['database', 'mail']
                && str_contains($mail->subject, 'HPG')
                && ! str_contains(implode(' ', $mail->introLines), 'số dư');
        });
    }

    public function test_alert_job_only_checks_given_stocks(): void
    {
        $other = Stock::factory()->create(['symbol' => 'FPT', 'reference_price' => 100_000, ...Stock::priceBand(100_000), 'last_price' => 100_000]);
        PriceAlert::query()->create(['user_id' => $this->trader->id, 'stock_id' => $other->id, 'condition' => 'gte', 'target_price' => 1, 'status' => 'active']);

        (new EvaluatePriceAlerts([$this->stock->id]))->handle();
        $this->assertSame('active', PriceAlert::query()->sole()->status->value);
    }
}
