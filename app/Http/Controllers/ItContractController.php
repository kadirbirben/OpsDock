<?php

namespace App\Http\Controllers;

use App\Models\ItContract;
use App\Services\AuditService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ItContractController extends Controller
{
    public function index(Request $request)
    {
        $query = ItContract::query();

        // Arama (Belge No, Açıklama, Cari Adı)
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('document_no', 'ilike', "%{$search}%")
                  ->orWhere('document_description', 'ilike', "%{$search}%")
                  ->orWhere('vendor_name', 'ilike', "%{$search}%")
                  ->orWhere('vendor_no', 'ilike', "%{$search}%");
            });
        }

        // Durum Filtresi
        if ($status = $request->input('status')) {
            if ($status === 'expired') {
                $query->expired();
            } elseif ($status === 'expiring_soon') {
                $query->expiringSoon(30);
            } elseif ($status === 'active') {
                $query->active();
            }
        }

        // Belge Türü Filtresi
        if ($docType = $request->input('document_type')) {
            $query->where('document_type', $docType);
        }

        // Döviz Filtresi
        if ($currency = $request->input('currency')) {
            $query->where('currency', $currency);
        }

        $contracts = $query->orderBy('valid_to', 'asc')->paginate(20)->withQueryString();

        // KPI İstatistikleri
        $stats = [
            'total'          => ItContract::count(),
            'active'         => ItContract::active()->count(),
            'expiring_soon'  => ItContract::expiringSoon(30)->count(),
            'expired'        => ItContract::expired()->count(),
            'total_try'      => ItContract::where('currency', 'TRY')->sum('amount'),
            'total_usd'      => ItContract::where('currency', 'USD')->sum('amount'),
            'total_eur'      => ItContract::where('currency', 'EUR')->sum('amount'),
        ];

        $documentTypes = ItContract::select('document_type')->distinct()->whereNotNull('document_type')->pluck('document_type');
        $currencies = ItContract::select('currency')->distinct()->whereNotNull('currency')->pluck('currency');

        return view('contracts.index', compact('contracts', 'stats', 'documentTypes', 'currencies'));
    }

    public function create()
    {
        return view('contracts.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'document_no'          => 'required|string|max:120|unique:it_contracts,document_no',
            'document_description' => 'required|string|max:255',
            'vendor_name'          => 'required|string|max:255',
            'vendor_no'            => 'nullable|string|max:100',
            'company_code'         => 'nullable|string|max:50',
            'valid_from'           => 'nullable|date',
            'valid_to'             => 'nullable|date',
            'amount'               => 'nullable|numeric|min:0',
            'currency'             => 'required|string|max:10',
            'document_type'        => 'nullable|string|max:80',
            'license_type'         => 'nullable|string|max:80',
            'license_source'       => 'nullable|string|max:120',
            'quantity'             => 'nullable|integer|min:1',
            'status'               => 'required|string|in:active,cancelled',
            'notes'                => 'nullable|string',
        ]);

        $contract = ItContract::create($validated);

        AuditService::log(
            'contract.created',
            "Yeni IT sözleşmesi/lisansı oluşturuldu: {$contract->document_no} ({$contract->document_description})",
            'contracts',
            'info',
            $contract
        );

        return redirect()->route('contracts.index')->with('success', 'Sözleşme kaydı başarıyla oluşturuldu.');
    }

    public function show(ItContract $contract)
    {
        return view('contracts.show', compact('contract'));
    }

    public function edit(ItContract $contract)
    {
        return view('contracts.edit', compact('contract'));
    }

    public function update(Request $request, ItContract $contract)
    {
        $validated = $request->validate([
            'document_no'          => 'required|string|max:120|unique:it_contracts,document_no,' . $contract->id,
            'document_description' => 'required|string|max:255',
            'vendor_name'          => 'required|string|max:255',
            'vendor_no'            => 'nullable|string|max:100',
            'company_code'         => 'nullable|string|max:50',
            'valid_from'           => 'nullable|date',
            'valid_to'             => 'nullable|date',
            'amount'               => 'nullable|numeric|min:0',
            'currency'             => 'required|string|max:10',
            'document_type'        => 'nullable|string|max:80',
            'license_type'         => 'nullable|string|max:80',
            'license_source'       => 'nullable|string|max:120',
            'quantity'             => 'nullable|integer|min:1',
            'status'               => 'required|string|in:active,cancelled',
            'notes'                => 'nullable|string',
        ]);

        $contract->update($validated);

        AuditService::log(
            'contract.updated',
            "IT sözleşmesi güncellendi: {$contract->document_no}",
            'contracts',
            'info',
            $contract
        );

        return redirect()->route('contracts.index')->with('success', 'Sözleşme başarıyla güncellendi.');
    }

    public function destroy(ItContract $contract)
    {
        $docNo = $contract->document_no;
        $contract->delete();

        AuditService::log(
            'contract.deleted',
            "IT sözleşmesi silindi: {$docNo}",
            'contracts',
            'warning'
        );

        return redirect()->route('contracts.index')->with('success', 'Sözleşme kaydı silindi.');
    }
}
