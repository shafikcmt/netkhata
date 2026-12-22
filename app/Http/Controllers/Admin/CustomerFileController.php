<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Services\CustomerImport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CustomerFileController extends Controller
{
    public function form(): Response
    {
        return Inertia::render('admin/customers/import', ['maxRows' => CustomerImport::MAX_ROWS]);
    }

    public function store(Request $request, CustomerImport $import): RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'max:1024', 'extensions:csv,txt'], 'bill_now' => ['boolean']]);
        $added = $import->run($request->file('file')->get(), $request->boolean('bill_now'));

        return to_route('admin.customers.index')->with('success', "{$added} জন কাস্টমার যোগ হয়েছে।");
    }

    public function sample()
    {
        return $this->csv('customers-sample.csv', [
            CustomerImport::COLUMNS,
            ['করিম উদ্দিন', '01712345678', 'বেসিক', 'বাজার রোড', '', 'karim', '10', 'দোকান ৪', '500', ''],
        ]);
    }

    public function export()
    {
        $rows = [['name', 'phone', 'package', 'zone', 'router', 'pppoe_username', 'billing_day', 'address', 'due', 'line', 'active']];
        foreach (Customer::with('package', 'zone', 'router')->orderBy('name')->get() as $c) {
            $rows[] = [$c->name, $c->phone, $c->package->name, $c->zone?->name, $c->router?->name, $c->pppoe_username,
                $c->billing_day, $c->address, number_format($c->due() / 100, 2, '.', ''), $c->line_status, $c->active ? 'yes' : 'no'];
        }

        return $this->csv('customers-'.now()->format('Y-m-d').'.csv', $rows);
    }

    private function csv(string $name, array $rows)
    {
        $file = fopen('php://temp', 'r+');
        fwrite($file, "\xEF\xBB\xBF"); // so Excel reads Bengali correctly
        foreach ($rows as $row) {
            // A leading = + - @ would run as a formula in a spreadsheet.
            fputcsv($file, array_map(fn ($v) => preg_match('/\A[=+\-@\t\r]/', (string) $v) ? "'$v" : $v, $row), escape: '');
        }
        rewind($file);

        return response(stream_get_contents($file), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"$name\"",
        ]);
    }
}
