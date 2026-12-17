<?php

namespace App\Http\Controllers\Host;

use App\Actions\Plans\PlanLimitReached;
use App\Actions\Plans\PlanLimits;
use App\Http\Controllers\Controller;
use App\Support\IslandImporter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Concerns\ToArray;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Facades\Excel;

/** Agencies with many islands upload one CSV or Excel file. Rows become DRAFTS of the host's own account: nothing goes live without the normal review. */
class ImportController extends Controller
{
    /** Rows allowed in one file, so one upload cannot flood the review queue. */
    public const MAX_ROWS = 50;

    public function show()
    {
        return view('host.import', ['report' => null, 'maxRows' => self::MAX_ROWS]);
    }

    public function template()
    {
        $lines = [implode(',', IslandImporter::COLUMNS)];
        foreach (IslandImporter::EXAMPLES as $row) {
            $lines[] = implode(',', array_map(fn ($v) => '"'.str_replace('"', '""', (string) $v).'"', $row));
        }

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/csv; charset=utf-8', 'Content-Disposition' => 'attachment; filename="islands-template.csv"']);
    }

    public function store(Request $request, IslandImporter $importer)
    {
        $request->validate(['file' => 'required|file|mimes:csv,txt,xlsx|max:2048', 'check_only' => 'nullable|boolean']);

        $path = $request->file('file')->store('imports', 'local');
        $full = Storage::disk('local')->path($path);

        try {
            $rows = count(Excel::toArray(new class implements ToArray, WithHeadingRow
            {
                public function array(array $array): void {}
            }, $full)[0] ?? []);

            if ($rows > self::MAX_ROWS) {
                return back()->withErrors(['file' => 'A file can hold up to '.self::MAX_ROWS.' islands ('.$rows.' found). Split it and upload it in parts.']);
            }

            if (! $request->boolean('check_only')) {
                try {
                    // Only rows that would really be created count (duplicates and rows with problems do not).
                    app(PlanLimits::class)->assertCanAdd($request->user()->host, $importer->run($full, true, $request->user()->host->id)['summary']['valid']);
                } catch (PlanLimitReached $e) {
                    return back()->withErrors(['file' => $e->getMessage()]);
                }
            }

            $report = $importer->run($full, $request->boolean('check_only'), $request->user()->host->id);
        } finally {
            Storage::disk('local')->delete($path);
        }

        return view('host.import', ['report' => $report, 'maxRows' => self::MAX_ROWS, 'checkOnly' => $request->boolean('check_only')]);
    }
}
