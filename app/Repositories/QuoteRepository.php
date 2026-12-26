<?php

namespace App\Repositories;

use App\Models\Quote;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class QuoteRepository
{
    public function paginateForAdmin(?string $search = null, ?string $status = null): LengthAwarePaginator
    {
        return Quote::query()
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($search, fn ($query) => $query->where(function ($searchQuery) use ($search): void {
                $searchQuery
                    ->whereLike('number', "%{$search}%")
                    ->orWhereLike('title', "%{$search}%")
                    ->orWhereLike('client_name', "%{$search}%");
            }))
            ->latest('issue_date')
            ->paginate(12)
            ->withQueryString();
    }
}
