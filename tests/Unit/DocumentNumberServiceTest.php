<?php

namespace Tests\Unit;

use App\Services\DocumentNumberService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DocumentNumberServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_next_formatted_increments_sequence_atomically(): void
    {
        $service = app(DocumentNumberService::class);

        $this->assertSame('ORC-202603-0001', $service->nextFormatted('ORC', '202603'));
        $this->assertSame('ORC-202603-0002', $service->nextFormatted('ORC', '202603'));

        $this->assertDatabaseHas('document_sequences', [
            'name' => 'ORC-202603',
            'last_number' => 2,
        ]);
    }

    public function test_next_formatted_continues_from_existing_sequence(): void
    {
        DB::table('document_sequences')->insert([
            'name' => 'FR-202603',
            'last_number' => 41,
        ]);

        $service = app(DocumentNumberService::class);

        $this->assertSame('FR-202603-0042', $service->nextFormatted('FR', '202603'));
    }
}
