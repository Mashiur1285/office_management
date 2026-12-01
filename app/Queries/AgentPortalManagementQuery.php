<?php

namespace App\Queries;

use App\Models\Agent;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final readonly class AgentPortalManagementQuery
{
    public function handle(?string $search = null): LengthAwarePaginator
    {
        $search = trim((string) $search);

        return Agent::query()
            ->select(['id', 'user_id', 'name', 'mobile', 'district', 'services'])
            ->with(['user:id,email'])
            ->withCount('clients')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('mobile', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($userQuery) => $userQuery->where('email', 'like', "%{$search}%"));
                });
            })
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();
    }
}
