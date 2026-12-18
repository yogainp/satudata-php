<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DataRequestApiController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'type' => ['required', 'string', 'in:request,correction,release_notify'],
            'dataset_slug' => ['nullable', 'string', 'max:255'],
            'release_item_id' => ['nullable', 'string', 'max:120'],
            'subject' => ['required', 'string', 'min:4', 'max:255'],
            'requester_name' => ['required', 'string', 'min:2', 'max:150'],
            'requester_email' => ['required', 'email', 'max:190'],
            'organization' => ['nullable', 'string', 'max:200'],
            'description' => ['required', 'string', 'min:10', 'max:3000'],
        ]);

        $prefix = match ($validated['type']) {
            'correction' => 'KOR',
            'release_notify' => 'RLS',
            default => 'REQ',
        };
        $ticketCode = $prefix.'-'.now()->format('ym').'-'.strtoupper(Str::random(5));

        $id = DB::table('data_requests')->insertGetId([
            'ticket_code' => $ticketCode,
            'type' => $validated['type'],
            'dataset_slug' => $validated['dataset_slug'] ?? null,
            'release_item_id' => $validated['release_item_id'] ?? null,
            'subject' => trim($validated['subject']),
            'requester_name' => trim($validated['requester_name']),
            'requester_email' => strtolower(trim($validated['requester_email'])),
            'organization' => ! empty($validated['organization']) ? trim($validated['organization']) : null,
            'description' => trim($validated['description']),
            'status' => 'open',
            'ip_address' => $request->ip(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Permintaan/laporan Anda berhasil dicatat oleh tim Walidata.',
            'data' => [
                'id' => $id,
                'ticket_code' => $ticketCode,
                'type' => $validated['type'],
                'status' => 'open',
            ],
        ], 201);
    }

    public function index(Request $request)
    {
        $query = DB::table('data_requests')->orderByDesc('created_at');

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        if ($type = $request->query('type')) {
            $query->where('type', $type);
        }

        $rows = $query->limit(100)->get();

        return response()->json([
            'status' => 'success',
            'total' => $rows->count(),
            'data' => $rows,
        ]);
    }

    public function update(Request $request, int $id)
    {
        $validated = $request->validate([
            'status' => ['required', 'string', 'in:open,in_review,resolved,rejected'],
            'admin_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $updated = DB::table('data_requests')->where('id', $id)->update([
            'status' => $validated['status'],
            'admin_note' => $validated['admin_note'] ?? null,
            'updated_at' => now(),
        ]);

        if (! $updated) {
            return response()->json(['status' => 'error', 'message' => 'Tiket tidak ditemukan'], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => DB::table('data_requests')->where('id', $id)->first(),
        ]);
    }
}
