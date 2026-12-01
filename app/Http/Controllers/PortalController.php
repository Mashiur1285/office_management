<?php

namespace App\Http\Controllers;

use App\Models\Agent;
use App\Queries\AgentPortalManagementQuery;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PortalController extends Controller
{
    public function index(Request $request, AgentPortalManagementQuery $agents): Response
    {
        $search = trim((string) $request->query('search', ''));

        return Inertia::render('Portals/Index', [
            'agents' => $agents->handle($search ?: null)->through(
                fn (Agent $agent) => [
                    'id'            => $agent->id,
                    'name'          => $agent->name,
                    'mobile'        => $agent->mobile,
                    'district'      => $agent->district,
                    'services'      => $agent->services ?? [],
                    'clients_count' => $agent->clients_count,
                    'has_account'   => (bool) $agent->user_id,
                    'account_email' => $agent->user?->email,
                ],
            ),
            'filters' => [
                'search' => $search,
            ],
        ]);
    }
}
