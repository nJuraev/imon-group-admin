<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Domain\Construction\Models\Project;
use App\Domain\Financial\Models\Sale;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class ProjectSalesController extends Controller
{
    /**
     * Get sales (clients) for a project
     */
    public function index(Project $project): JsonResponse
    {
        try {
            $sales = $project->sales()
                ->with(['client', 'property', 'paymentPlan'])
                ->orderBy('created_at', 'desc')
                ->get()
                ->map(function (Sale $sale) {
                    return [
                        'id' => $sale->id,
                        'status' => $sale->status?->value ?? $sale->status,
                        'client' => [
                            'id' => $sale->client?->id,
                            'name' => $sale->client?->name,
                            'phone' => $sale->client?->phone,
                            'email' => $sale->client?->email,
                        ],
                        'property' => [
                            'id' => $sale->property?->id,
                            'name' => $sale->property?->name,
                        ],
                        'final_price' => (float) $sale->final_price,
                        'total_price' => (float) $sale->total_price,
                        'discount_amount' => (float) ($sale->discount_amount ?? 0),
                        'remaining_balance' => (float) ($sale->remaining_balance ?? 0),
                        'sale_date' => $sale->sale_date?->format('Y-m-d'),
                        'contract_number' => $sale->contract_number,
                        'created_at' => $sale->created_at?->format('Y-m-d H:i:s'),
                    ];
                });

            return response()->json([
                'success' => true,
                'data' => $sales,
            ]);
        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Error fetching project sales', [
                'project_id' => $project->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error fetching sales',
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
