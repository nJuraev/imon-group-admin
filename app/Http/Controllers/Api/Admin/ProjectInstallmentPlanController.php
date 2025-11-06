<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Construction\Models\Project;
use App\Domain\Financial\Models\ProjectInstallmentPlan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class ProjectInstallmentPlanController extends Controller
{
    /**
     * Get all installment plans for a project
     */
    public function index(Project $project): JsonResponse
    {
        try {
            $plans = $project->installmentPlans()
                ->ordered()
                ->get();

            return response()->json([
                'success' => true,
                'data' => $plans,
            ]);
        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Failed to fetch installment plans', [
                'project_id' => $project->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch installment plans',
            ], 500);
        }
    }

    /**
     * Create a new installment plan for a project
     */
    public function store(Request $request, Project $project): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'down_payment_percent' => 'required|numeric|min:0|max:100',
            'price_per_sqm' => 'required|numeric|min:0',
            'duration_months' => 'required|integer|min:0',
            'is_active' => 'boolean',
            'min_area' => 'nullable|numeric|min:0',
            'description' => 'nullable|string',
            'sort_order' => 'nullable|integer',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            DB::beginTransaction();

            // Get the next sort order if not provided
            $sortOrder = $request->input('sort_order');
            if ($sortOrder === null) {
                $maxSortOrder = $project->installmentPlans()->max('sort_order');
                $sortOrder = ($maxSortOrder ?? -1) + 1;
            }

            $plan = $project->installmentPlans()->create([
                'name' => $request->input('name'),
                'down_payment_percent' => $request->input('down_payment_percent'),
                'price_per_sqm' => $request->input('price_per_sqm'),
                'duration_months' => $request->input('duration_months'),
                'is_active' => $request->input('is_active', true),
                'min_area' => $request->input('min_area'),
                'description' => $request->input('description'),
                'sort_order' => $sortOrder,
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Installment plan created successfully',
                'data' => $plan,
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            
            Log::error(__METHOD__ . ' - Failed to create installment plan', [
                'project_id' => $project->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to create installment plan',
            ], 500);
        }
    }

    /**
     * Update an installment plan
     */
    public function update(Request $request, Project $project, ProjectInstallmentPlan $plan): JsonResponse
    {
        // Verify the plan belongs to the project
        if ($plan->project_id !== $project->id) {
            return response()->json([
                'success' => false,
                'message' => 'Plan does not belong to this project',
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|required|string|max:255',
            'down_payment_percent' => 'sometimes|required|numeric|min:0|max:100',
            'price_per_sqm' => 'sometimes|required|numeric|min:0',
            'duration_months' => 'sometimes|required|integer|min:0',
            'is_active' => 'sometimes|boolean',
            'min_area' => 'nullable|numeric|min:0',
            'description' => 'nullable|string',
            'sort_order' => 'nullable|integer',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $plan->update($request->only([
                'name',
                'down_payment_percent',
                'price_per_sqm',
                'duration_months',
                'is_active',
                'min_area',
                'description',
                'sort_order',
            ]));

            return response()->json([
                'success' => true,
                'message' => 'Installment plan updated successfully',
                'data' => $plan->fresh(),
            ]);
        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Failed to update installment plan', [
                'plan_id' => $plan->id,
                'project_id' => $project->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to update installment plan',
            ], 500);
        }
    }

    /**
     * Delete an installment plan
     */
    public function destroy(Project $project, ProjectInstallmentPlan $plan): JsonResponse
    {
        // Verify the plan belongs to the project
        if ($plan->project_id !== $project->id) {
            return response()->json([
                'success' => false,
                'message' => 'Plan does not belong to this project',
            ], 403);
        }

        try {
            // Check if plan is used in any sales
            $salesCount = $plan->sales()->count();
            if ($salesCount > 0) {
                return response()->json([
                    'success' => false,
                    'message' => "Cannot delete plan. It is used in {$salesCount} sale(s)",
                ], 422);
            }

            $plan->delete();

            return response()->json([
                'success' => true,
                'message' => 'Installment plan deleted successfully',
            ]);
        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Failed to delete installment plan', [
                'plan_id' => $plan->id,
                'project_id' => $project->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to delete installment plan',
            ], 500);
        }
    }

    /**
     * Reorder installment plans
     */
    public function reorder(Request $request, Project $project): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'plans' => 'required|array',
            'plans.*.id' => 'required|integer|exists:project_installment_plans,id',
            'plans.*.sort_order' => 'required|integer',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            DB::beginTransaction();

            foreach ($request->input('plans') as $planData) {
                ProjectInstallmentPlan::where('id', $planData['id'])
                    ->where('project_id', $project->id)
                    ->update(['sort_order' => $planData['sort_order']]);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Plans reordered successfully',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            
            Log::error(__METHOD__ . ' - Failed to reorder installment plans', [
                'project_id' => $project->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to reorder plans',
            ], 500);
        }
    }
}

