<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Domain\Financial\Models\PaymentPlan;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class PaymentPlanController extends Controller
{
    /**
     * Get paginated list of payment plans with filters
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $query = PaymentPlan::query()
                ->with([
                    'client:id,full_name,phone,email',
                    'sale' => function ($query) {
                        $query->select('id', 'project_id', 'property_id', 'final_price', 'remaining_balance', 'sale_date', 'contract_number', 'status', 'expected_completion_date', 'contract_signed_at', 'notes', 'manager_id')
                            ->with([
                                'project:id,title,address',
                                'property:id,external_id,property_type,area,floor',
                                'manager:id,name'
                            ]);
                    },
                    'projectInstallmentPlan:id,name,description'
                ]);

            // Filter by client (search in full_name)
            if ($request->filled('search')) {
                $search = $request->input('search');
                $query->whereHas('client', function ($q) use ($search) {
                    $q->where('full_name', 'ILIKE', "%{$search}%");
                });
            }

            // Filter by project
            if ($request->filled('project_id')) {
                $query->whereHas('sale', function ($q) use ($request) {
                    $q->where('project_id', $request->input('project_id'));
                });
            }

            // Filter by status (sale status)
            if ($request->filled('status')) {
                $query->whereHas('sale', function ($q) use ($request) {
                    $q->where('status', $request->input('status'));
                });
            }

            // Pagination
            $perPage = $request->input('per_page', 25);
            $paymentPlans = $query->orderBy('created_at', 'desc')->paginate($perPage);

            // Transform data
            $data = $paymentPlans->through(function (PaymentPlan $plan) {
                $sale = $plan->sale;
                $totalPaid = $plan->calculateTotalPaid();
                $remainingBalance = $plan->calculateRemainingBalance();

                return [
                    'id' => $plan->id,
                    'client' => [
                        'id' => $plan->client->id,
                        'full_name' => $plan->client->full_name,
                        'phone' => $plan->client->phone,
                        'email' => $plan->client->email,
                    ],
                    'project' => [
                        'id' => $sale->project->id,
                        'title' => $sale->project->title,
                        'address' => $sale->project->address,
                    ],
                    'property' => [
                        'external_id' => $sale->property->external_id,
                        'type' => $sale->property->property_type->value,
                        'area' => (float) $sale->property->area,
                        'floor' => $sale->property->floor,
                    ],
                    'final_price' => (float) $sale->final_price,
                    'total_paid' => $totalPaid,
                    'remaining_balance' => $remainingBalance,
                    'expected_end_date' => $plan->expected_end_date->format('Y-m-d'),
                    'status' => $sale->status->value,
                    'sale_date' => $sale->sale_date->format('Y-m-d'),
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $data,
            ]);
        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Error fetching payment plans', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error fetching payment plans',
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Get detailed information about a specific payment plan
     */
    public function show(PaymentPlan $paymentPlan): JsonResponse
    {
        try {
            $paymentPlan->load([
                'client:id,full_name,phone,email',
                'sale' => function ($query) {
                    $query->with([
                        'project:id,title,address',
                        'property:id,external_id,property_type,area,floor,block_id',
                        'property.block:id,name',
                        'manager:id,name'
                    ]);
                },
                'projectInstallmentPlan:id,name,description',
                'paymentSchedules' => function ($query) {
                    $query->orderBy('payment_number');
                }
            ]);

            $sale = $paymentPlan->sale;
            $totalPaid = $paymentPlan->calculateTotalPaid();
            $remainingBalance = $paymentPlan->calculateRemainingBalance();
            $downPaymentAmount = $paymentPlan->calculateDownPaymentAmount();
            $financedAmount = $paymentPlan->calculateFinancedAmount();
            $hasOverduePayments = $paymentPlan->hasOverduePayments();
            $totalPenalties = $hasOverduePayments ? $paymentPlan->calculateTotalPenalties() : 0;

            // Calculate payment progress percentage
            $paymentProgress = $sale->final_price > 0
                ? round(($totalPaid / $sale->final_price) * 100, 2)
                : 0;

            $data = [
                'id' => $paymentPlan->id,
                'contract_number' => $sale->contract_number,
                'client' => [
                    'id' => $paymentPlan->client->id,
                    'full_name' => $paymentPlan->client->full_name,
                    'phone' => $paymentPlan->client->phone,
                    'email' => $paymentPlan->client->email,
                ],
                'manager' => [
                    'id' => $sale->manager->id,
                    'name' => $sale->manager->name,
                ],
                'project' => [
                    'id' => $sale->project->id,
                    'title' => $sale->project->title,
                    'address' => $sale->project->address,
                ],
                'property' => [
                    'external_id' => $sale->property->external_id,
                    'type' => $sale->property->property_type->value,
                    'area' => (float) $sale->property->area,
                    'floor' => $sale->property->floor,
                    'block' => $sale->property->block?->name,
                ],
                'payment_plan' => [
                    'template_name' => $paymentPlan->projectInstallmentPlan->name,
                    'description' => $paymentPlan->projectInstallmentPlan->description,
                    'duration_months' => $paymentPlan->duration_months,
                    'start_date' => $paymentPlan->start_date->format('Y-m-d'),
                    'expected_end_date' => $paymentPlan->expected_end_date->format('Y-m-d'),
                    'down_payment_percent' => (float) $paymentPlan->down_payment_percent,
                    'price_per_sqm' => (float) $paymentPlan->price_per_sqm,
                    'monthly_payment_amount' => (float) $paymentPlan->monthly_payment_amount,
                ],
                'final_price' => (float) $sale->final_price,
                'sale_date' => $sale->sale_date->format('Y-m-d'),
                'contract_signed_at' => $sale->contract_signed_at?->format('Y-m-d'),
                'expected_completion_date' => $sale->expected_completion_date?->format('Y-m-d'),
                'status' => $sale->status->value,
                'notes' => $sale->notes,
                'statistics' => [
                    'payment_progress' => $paymentProgress,
                    'total_paid' => $totalPaid,
                    'remaining_balance' => $remainingBalance,
                    'down_payment_amount' => $downPaymentAmount,
                    'financed_amount' => $financedAmount,
                    'has_overdue_payments' => $hasOverduePayments,
                    'total_penalties' => $totalPenalties,
                ],
                'payment_schedules' => $paymentPlan->paymentSchedules->map(function ($schedule) {
                    return [
                        'id' => $schedule->id,
                        'payment_number' => $schedule->payment_number,
                        'scheduled_date' => $schedule->scheduled_date->format('Y-m-d'),
                        'due_date' => $schedule->due_date->format('Y-m-d'),
                        'payment_type' => $schedule->payment_type->value,
                        'scheduled_amount' => (float) $schedule->scheduled_amount,
                        'paid_amount' => (float) $schedule->paid_amount,
                        'remaining_amount' => (float) $schedule->remaining_amount,
                        'overdue_days' => $schedule->overdue_days,
                        'status' => $schedule->status->value,
                    ];
                }),
            ];

            return response()->json([
                'success' => true,
                'data' => $data,
            ]);
        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Error fetching payment plan details', [
                'payment_plan_id' => $paymentPlan->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error fetching payment plan details',
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}

