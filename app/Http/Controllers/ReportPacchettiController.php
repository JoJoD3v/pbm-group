<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\CustomerPacchetto;
use Closure;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class ReportPacchettiController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            function (Request $request, Closure $next) {
                abort_unless(in_array(Auth::user()->role, ['amministratore', 'sviluppatore']), 403);

                return $next($request);
            },
        ];
    }

    /**
     * Report acquisti pacchetti con viaggi utilizzati e residui.
     */
    public function index(Request $request)
    {
        $customers = Customer::whereHas('pacchetti')->get()->sortBy('display_name')->values();

        return view('reports.pacchetti.index', array_merge($this->buildReportData($request), [
            'customers' => $customers,
        ]));
    }

    public function pdf(Request $request)
    {
        $html = view('pdf.report_pacchetti', $this->buildReportData($request))->render();

        $options = new Options;
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isHtml5ParserEnabled', true);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="report_pacchetti_'.now()->format('Y-m-d').'.pdf"',
        ]);
    }

    /**
     * @return array{acquisti: Collection, filtri: array, totali: array}
     */
    private function buildReportData(Request $request): array
    {
        $filtri = $request->only(['customer_id', 'categoria', 'stato']);

        $acquisti = CustomerPacchetto::with([
            'customer',
            'pacchetto',
            'works' => fn ($q) => $q->orderBy('data_esecuzione'),
        ])
            ->withUtilizzati()
            ->when($filtri['customer_id'] ?? null, fn ($q, $id) => $q->where('customer_id', $id))
            ->when($filtri['categoria'] ?? null, fn ($q, $cat) => $q->whereHas('pacchetto', fn ($p) => $p->where('categoria', $cat)))
            ->orderByDesc('data_acquisto')
            ->get();

        if (($filtri['stato'] ?? null) === 'attivi') {
            $acquisti = $acquisti->filter(fn ($a) => $a->residuo > 0)->values();
        } elseif (($filtri['stato'] ?? null) === 'esauriti') {
            $acquisti = $acquisti->filter(fn ($a) => $a->residuo === 0)->values();
        }

        return [
            'acquisti' => $acquisti,
            'filtri' => $filtri,
            'totali' => [
                'acquistati' => $acquisti->sum('viaggi_acquistati'),
                'utilizzati' => $acquisti->sum('utilizzati'),
                'residui' => $acquisti->sum('residuo'),
                'incasso' => $acquisti->sum('prezzo_pagato'),
            ],
        ];
    }
}
