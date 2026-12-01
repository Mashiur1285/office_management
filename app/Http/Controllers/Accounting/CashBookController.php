<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Services\CashBook;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CashBookController extends Controller
{
    public function __construct(private readonly CashBook $cashBook)
    {
    }

    public function index(Request $request): Response
    {
        $from = $request->input('from');
        $to   = $request->input('to');

        return Inertia::render('Accounting/CashBook/Index', [
            'summary'   => $this->cashBook->summary($from, $to),
            'byMethod'  => $this->cashBook->byMethod($from, $to),
            'entries'   => $this->cashBook->entries($from, $to),
            'filters'   => ['from' => $from, 'to' => $to],
        ]);
    }
}
