<?php

namespace App\Queries;

use App\Models\Airline;
use Illuminate\Database\Eloquent\Collection;

final class AirlineDirectoryQuery
{
    public function list(?string $search = null): Collection
    {
        return Airline::query()
            ->when($search !== null && trim($search) !== '', function ($query) use ($search) {
                $query->where('name', 'like', '%' . trim($search) . '%');
            })
            ->orderBy('name')
            ->get(['id', 'name']);
    }
}
