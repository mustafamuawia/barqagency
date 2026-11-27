<?php

namespace App\Http\Controllers\Api\V1\FlightSearch;

use App\Exceptions\DuffelBookingUncertainException;
use App\Exceptions\DuffelDuplicateBookingException;
use App\Exceptions\DuffelOfferExpiredException;
use App\Exceptions\InsufficientWalletBalanceException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\FlightSearch\BookDuffelOfferRequest;
use App\Models\DuffelBookingAttempt;
use App\Models\Order;
use App\Services\FlightSearch\DuffelClient;
use App\Services\FlightSearch\DuffelOrderService;
use App\Services\FlightSearch\FlightSearchService;
use App\Services\Pdf\PdfRenderer;
use App\Traits\AuthorizesAgencyOwnership;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class DuffelBookingController extends Controller
{
    use AuthorizesAgencyOwnership;

    public function __construct(
        private readonly DuffelOrderService $duffelOrderService,
        private readonly DuffelClient $duffelClient,
        private readonly PdfRenderer $pdfRenderer,
    ) {}

    public function offerDetails(Request $request, string $offerId)
    {
        $cached = Cache::get('duffel_offer:' . $offerId);
        if (!$cached) {
            return response()->json(['message' => 'انتهت صلاحية العرض', 'expired' => true], 409);
        }

        try {
            $offer = $this->duffelClient->getOfferDetails($offerId);
        } catch (\App\Exceptions\DuffelOfferExpiredException) {
            Cache::forget('duffel_offer:' . $offerId);
            return response()->json(['message' => 'انتهت صلاحية العرض', 'expired' => true], 409);
        } catch (\Throwable $e) {
            return response()->json(['message' => 'تعذر جلب تفاصيل العرض'], 502);
        }

        $services = collect($offer['available_services'] ?? [])->map(fn ($s) => [
            'id' => $s['id'],
            'type' => $s['type'] ?? null,
            'total_amount' => $s['total_amount'] ?? null,
            'total_currency' => $s['total_currency'] ?? null,
            'maximum_quantity' => $s['maximum_quantity'] ?? 1,
            'passenger_ids' => $s['passenger_ids'] ?? [],
            'segment_ids' => $s['segment_ids'] ?? [],
            'metadata' => $s['metadata'] ?? null,
        ])->values();

        $seatMaps = [];
        try {
            $rawMaps = $this->duffelClient->getSeatMaps($offerId);
            foreach ($rawMaps as $map) {
                $cabins = [];
                foreach ($map['cabins'] ?? [] as $cabin) {
                    $rows = [];
                    foreach ($cabin['rows'] ?? [] as $row) {
                        $sections = [];
                        foreach ($row['sections'] ?? [] as $section) {
                            $elements = [];
                            foreach ($section['elements'] ?? [] as $el) {
                                $elements[] = [
                                    'type' => $el['type'] ?? null,
                                    'designator' => $el['designator'] ?? null,
                                    'available_services' => array_map(fn ($svc) => [
                                        'id' => $svc['id'],
                                        'passenger_id' => $svc['passenger_id'] ?? null,
                                        'total_amount' => $svc['total_amount'] ?? null,
                                        'total_currency' => $svc['total_currency'] ?? null,
                                    ], $el['available_services'] ?? []),
                                    'disclosures' => $el['disclosures'] ?? [],
                                ];
                            }
                            $sections[] = ['elements' => $elements];
                        }
                        $rows[] = ['sections' => $sections];
                    }
                    $cabins[] = [
                        'cabin_class' => $cabin['cabin_class'] ?? null,
                        'deck' => $cabin['deck'] ?? 0,
                        'wings' => $cabin['wings'] ?? null,
                        'rows' => $rows,
                    ];
                }
                $seatMaps[] = [
                    'slice_id' => $map['slice_id'] ?? null,
                    'segment_id' => $map['segment_id'] ?? null,
                    'cabins' => $cabins,
                ];
            }
        } catch (\Throwable) {
            // Seat maps not available — not a blocking error
        }

        // Cache all available service prices (baggage + seats) so the booking
        // flow can compute the correct Duffel payment total server-side.
        $servicePrices = [];
        foreach ($services as $s) {
            if ($s['id'] && $s['total_amount'] !== null) {
                $servicePrices[$s['id']] = [
                    'amount'   => $s['total_amount'],
                    'currency' => $s['total_currency'],
                ];
            }
        }
        foreach ($seatMaps as $map) {
            foreach ($map['cabins'] as $cabin) {
                foreach ($cabin['rows'] as $row) {
                    foreach ($row['sections'] as $section) {
                        foreach ($section['elements'] as $el) {
                            foreach ($el['available_services'] ?? [] as $svc) {
                                if ($svc['id'] && $svc['total_amount'] !== null) {
                                    $servicePrices[$svc['id']] = [
                                        'amount'   => $svc['total_amount'],
                                        'currency' => $svc['total_currency'],
                                    ];
                                }
                            }
                        }
                    }
                }
            }
        }
        if (!empty($servicePrices)) {
            Cache::put('duffel_services:' . $offerId, $servicePrices, now()->addMinutes(30));
        }

        return response()->json([
            'offer_id' => $offerId,
            'services' => $services,
            'seat_maps' => $seatMaps,
            'conditions' => $offer['conditions'] ?? null,
            'payment_requirements' => $offer['payment_requirements'] ?? null,
        ]);
    }

    public function book(BookDuffelOfferRequest $request)
    {
        try {
            $result = $this->duffelOrderService->book($request->user(), $request->validated());
        } catch (DuffelDuplicateBookingException $e) {
            return response()->json([
                'message'   => $e->getMessage(),
                'duplicate' => true,
            ], 409);
        } catch (DuffelOfferExpiredException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'expired' => true,
            ], 409);
        } catch (DuffelBookingUncertainException $e) {
            // 202 ≠ failure. The booking status is UNKNOWN — Duffel may have confirmed it.
            // The frontend must NOT allow an immediate retry; the user should wait for
            // reconciliation (automated) or check the booking_attempt_id status endpoint.
            return response()->json([
                'status'              => 'uncertain',
                'message'             => $e->getMessage(),
                'booking_attempt_id'  => $e->getAttemptUuid(),
                'retry_after_seconds' => 30,
            ], 202);
        } catch (InsufficientWalletBalanceException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 502);
        }

        return response()->json([
            'message' => 'تم الحجز بنجاح',
            'booking' => $result,
        ], 201);
    }

    /**
     * Poll the status of an uncertain booking attempt.
     * The frontend should call this endpoint after receiving a 202 response.
     */
    public function bookingAttemptStatus(Request $request, string $uuid)
    {
        $agencyId = $this->agencyIdFor($request->user());

        $attempt = DuffelBookingAttempt::where('uuid', $uuid)
            ->where('agency_id', $agencyId)
            ->firstOrFail();

        return response()->json([
            'uuid'           => $attempt->uuid,
            'status'         => $attempt->status,
            'order_number'   => $attempt->order?->order_number,
            'created_at'     => $attempt->created_at,
            'resolved_at'    => $attempt->resolved_at,
            'within_window'  => $attempt->isWithinIdempotencyWindow(),
        ]);
    }

    public function cancel(Request $request, Order $order)
    {
        $result = $this->duffelOrderService->cancel($request->user(), $order);

        return response()->json([
            'message' => 'تم إلغاء الحجز بنجاح',
            'refund' => $result,
        ]);
    }

    public function ticket(Request $request, Order $order)
    {
        if ($request->user()->isAgency()) {
            $agencyId = $request->user()->agencies()->first()?->id;
            if ($agencyId !== $order->agency_id) {
                abort(403);
            }
        }

        $duffelOrderId = $order->metadata['duffel_order_id'] ?? null;
        if (!$duffelOrderId) {
            return response()->json(['message' => 'هذا الطلب لم يتم حجزه عبر Duffel'], 422);
        }

        $ticket = $this->duffelOrderService->fetchTicket($duffelOrderId, $order);

        return response()->json($ticket);
    }

    public function ticketPdf(Request $request, Order $order)
    {
        if ($request->user()->isAgency()) {
            $agencyId = $request->user()->agencies()->first()?->id;
            if ($agencyId !== $order->agency_id) {
                abort(403);
            }
        }

        $duffelOrderId = $order->metadata['duffel_order_id'] ?? null;
        if (!$duffelOrderId) {
            abort(422, 'هذا الطلب لم يتم حجزه عبر Duffel');
        }

        $ticket = $this->duffelOrderService->fetchTicket($duffelOrderId, $order);

        $filename = 'ticket-' . ($ticket['booking_reference'] ?? $order->order_number) . '.pdf';

        return $this->pdfRenderer->render('reports.duffel-ticket', compact('ticket'), $filename);
    }
}
