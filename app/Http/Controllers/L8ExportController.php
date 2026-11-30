<?php

namespace App\Http\Controllers;

use App\Exports\L8Export;
use App\Models\Aktiviti;
use App\Models\WaranJawatan;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class L8ExportController extends Controller
{
    public function export(Request $request): BinaryFileResponse
    {
        $validated = $request->validate([
            'program_id' => ['required', 'integer', 'exists:programs,id'],
            'aktiviti_id' => ['required', 'integer', 'exists:aktivitis,id'],
            'ptj_id' => ['nullable', 'integer', 'exists:ptjs,id'],
        ]);
        $programId = (int) $validated['program_id'];
        $aktivitiId = (int) $validated['aktiviti_id'];

        if (! Aktiviti::query()
            ->whereKey($aktivitiId)
            ->where('program_id', $programId)
            ->exists()) {
            throw ValidationException::withMessages([
                'aktiviti_id' => 'The selected activity does not belong to the selected program.',
            ]);
        }

        $user = $request->user();
        $ptjId = $user && $user->isPtjScoped()
            ? (int) $user->ptj_id
            : (filled($validated['ptj_id'] ?? null) ? (int) $validated['ptj_id'] : null);

        $waranQuery = WaranJawatan::query()
            ->listed()
            ->where('aktiviti_id', $aktivitiId)
            ->where(fn ($query) => $query->whereNull('status')->orWhere('status', '!=', 'removed'));

        if ($ptjId !== null) {
            $waranQuery->where('ptj_id', $ptjId);
        }

        $hasActiveWaran = $waranQuery->exists();

        if (! $hasActiveWaran) {
            throw ValidationException::withMessages([
                'aktiviti_id' => 'The selected activity has no active waran rows.',
            ]);
        }

        return Excel::download(
            new L8Export($aktivitiId, $ptjId),
            'Kedudukan Perjawatan Dan Pengisian Mengikut Program - Aktiviti.xlsx'
        );
    }
}
