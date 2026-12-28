<?php

namespace Tests\Feature;

use App\Enums\Exports\ExportStatus;
use App\Enums\Webhooks\WebhookStatus;
use App\Models\Export;
use App\Models\User;
use App\Models\WebhookEvent;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * A status change and its job are saved together, so a queue failure never leaves a record stuck.
 */
class QueueFailureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['queue.default' => 'database']);
    }

    public function test_an_event_stays_retryable_when_its_retry_cannot_be_queued(): void
    {
        $shop = User::factory()->create();
        $event = WebhookEvent::factory()->for($shop, 'shop')->failed()->create();
        $this->actingAs($shop)->withoutMiddleware();

        Schema::rename('jobs', 'jobs_unavailable');
        $this->post(route('webhook-events.retry', $event->id))->assertServerError();
        $this->assertSame(WebhookStatus::Failed, $event->refresh()->status);

        Schema::rename('jobs_unavailable', 'jobs');
        $this->post(route('webhook-events.retry', $event->id))->assertRedirect();
        $this->assertSame(WebhookStatus::Queued, $event->refresh()->status);
        $this->assertDatabaseCount('jobs', 1);
    }

    public function test_an_export_stays_running_when_its_csv_job_cannot_be_queued(): void
    {
        $export = Export::factory()->create();
        $operation = ['status' => 'COMPLETED', 'errorCode' => null, 'objectCount' => '5', 'url' => 'https://example.com/file.jsonl'];

        Schema::rename('jobs', 'jobs_unavailable');
        try {
            $export->applyBulkOperation($operation);
            $this->fail('Queuing the CSV job should have failed.');
        } catch (QueryException) {
            $this->assertSame(ExportStatus::Running, $export->refresh()->status);
        }

        Schema::rename('jobs_unavailable', 'jobs');
        $export->applyBulkOperation($operation);
        $this->assertSame(ExportStatus::Processing, $export->refresh()->status);
        $this->assertDatabaseCount('jobs', 1);
    }
}
