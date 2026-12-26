<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class DocumentNumberService
{
    /**
     * Incrementa e devolve o próximo número de uma sequência de forma atómica.
     */
    public function next(string $name): int
    {
        return DB::transaction(function () use ($name): int {
            DB::table('document_sequences')->insertOrIgnore([
                'name' => $name,
                'last_number' => 0,
            ]);

            $row = DB::table('document_sequences')
                ->where('name', $name)
                ->lockForUpdate()
                ->first();

            $next = ((int) ($row->last_number ?? 0)) + 1;

            DB::table('document_sequences')
                ->where('name', $name)
                ->update(['last_number' => $next]);

            return $next;
        });
    }

    public function nextFormatted(string $prefix, string $period, int $pad = 4): string
    {
        $number = $this->next("{$prefix}-{$period}");

        return sprintf('%s-%s-%s', $prefix, $period, str_pad((string) $number, $pad, '0', STR_PAD_LEFT));
    }
}
