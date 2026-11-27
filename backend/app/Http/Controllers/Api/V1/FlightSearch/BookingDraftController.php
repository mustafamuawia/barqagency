<?php

namespace App\Http\Controllers\Api\V1\FlightSearch;

use App\Http\Controllers\Controller;
use App\Models\BookingDraft;
use App\Traits\AuthorizesAgencyOwnership;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookingDraftController extends Controller
{
    use AuthorizesAgencyOwnership;

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = BookingDraft::query()
            ->with('creator:id,name')
            ->orderByDesc('updated_at');

        if ($user->isAdmin()) {
            if ($request->has('agency_id')) {
                $query->where('agency_id', $request->input('agency_id'));
            }
        } else {
            $query->where('agency_id', $this->agencyIdFor($user));
        }

        $drafts = $query->get()->map(fn (BookingDraft $d) => [
            'id'             => $d->id,
            'uuid'           => $d->uuid,
            'offer_id'       => $d->offer_id,
            'current_step'   => $d->current_step,
            'offer_data'     => $d->offer_data,
            'search_context' => $d->search_context,
            'passengers'     => $d->passengers,
            'expired'        => $d->isExpired(),
            'creator'        => $d->creator?->name,
            'created_at'     => $d->created_at,
            'updated_at'     => $d->updated_at,
        ]);

        return response()->json(['drafts' => $drafts]);
    }

    public function show(BookingDraft $draft, Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user->isAdmin() && $draft->agency_id !== $this->agencyIdFor($user)) {
            abort(403);
        }

        return response()->json([
            'draft' => [
                'id'                => $draft->id,
                'uuid'              => $draft->uuid,
                'offer_id'          => $draft->offer_id,
                'current_step'      => $draft->current_step,
                'offer_data'        => $draft->offer_data,
                'search_context'    => $draft->search_context,
                'passengers'        => $draft->passengers,
                'selected_services' => $draft->selected_services,
                'selected_seats'    => $draft->selected_seats,
                'expired'           => $draft->isExpired(),
                'creator'           => $draft->creator?->name,
                'created_at'        => $draft->created_at,
                'updated_at'        => $draft->updated_at,
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'offer_id'          => 'required|string',
            'current_step'      => 'required|integer|min:0|max:5',
            'offer_data'        => 'required|array',
            'search_context'    => 'nullable|array',
            'passengers'        => 'nullable|array',
            'selected_services' => 'nullable|array',
            'selected_seats'    => 'nullable|array',
        ]);

        $user = $request->user();

        // Upsert: one draft per offer per user
        $draft = BookingDraft::updateOrCreate(
            [
                'offer_id'   => $data['offer_id'],
                'created_by' => $user->id,
            ],
            [
                'agency_id'         => $this->agencyIdFor($user),
                'current_step'      => $data['current_step'],
                'offer_data'        => $data['offer_data'],
                'search_context'    => $data['search_context'] ?? null,
                'passengers'        => $data['passengers'] ?? null,
                'selected_services' => $data['selected_services'] ?? null,
                'selected_seats'    => $data['selected_seats'] ?? null,
                'expires_at'        => now()->addHours(24),
            ]
        );

        return response()->json([
            'draft_id' => $draft->id,
            'uuid'     => $draft->uuid,
        ], 201);
    }

    public function destroy(BookingDraft $draft, Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user->isAdmin() && $draft->agency_id !== $this->agencyIdFor($user)) {
            abort(403);
        }

        $draft->delete();

        return response()->json(['message' => 'Draft deleted']);
    }
}
