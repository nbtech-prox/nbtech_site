<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_sequences', function (Blueprint $table): void {
            $table->string('name')->primary();
            $table->unsignedBigInteger('last_number')->default(0);
        });

        $sequences = [];

        $register = static function (?string $value) use (&$sequences): void {
            if (! is_string($value) || ! preg_match('/^([A-Z]+)-(\d{6})-(\d+)$/', $value, $matches)) {
                return;
            }

            $name = $matches[1].'-'.$matches[2];
            $sequences[$name] = max($sequences[$name] ?? 0, (int) $matches[3]);
        };

        DB::table('quotes')
            ->select('number', 'proforma_number', 'invoice_receipt_number')
            ->orderBy('id')
            ->get()
            ->each(function ($quote) use ($register): void {
                $register($quote->number);
                $register($quote->proforma_number);
                $register($quote->invoice_receipt_number);
            });

        foreach ($sequences as $name => $lastNumber) {
            DB::table('document_sequences')->insert([
                'name' => $name,
                'last_number' => $lastNumber,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('document_sequences');
    }
};
