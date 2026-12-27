<?php

namespace App\Http\Controllers\Curator;

use App\Http\Controllers\Controller;
use App\Models\Artwork;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class CurationController extends Controller
{
    public function queue()
    {
        return view('curator.queue', [
            'pending' => Artwork::with('artist')->where('status', 'submitted')->oldest()->get(),
            'approved' => Artwork::with('artist')->where('status', 'approved')->latest()->get(),
        ]);
    }

    public function decide(Request $request, Artwork $artwork)
    {
        $data = $request->validate([
            'decision' => 'required|in:approve,reject',
            'curator_note' => 'required_if:decision,reject|nullable|string|max:1000',
        ], ['curator_note.required_if' => 'Alasan penolakan wajib diisi agar seniman bisa memperbaiki.']);

        abort_unless($artwork->status === 'submitted', 409, 'Karya ini sudah diputuskan.');

        $artwork->update([
            'status' => $data['decision'] === 'approve' ? 'approved' : 'rejected',
            'curator_note' => $data['curator_note'] ?? null,
            'curated_by' => auth()->id(),
        ]);

        AuditLog::record('artwork.'.$data['decision'].'d', $artwork, ['note' => $data['curator_note'] ?? null]);

        return back()->with('status', 'Keputusan kurasi disimpan.');
    }
}
