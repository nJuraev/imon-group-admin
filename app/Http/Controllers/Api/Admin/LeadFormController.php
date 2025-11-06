<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Domain\Client\Models\Client;
use App\Domain\Client\Models\LeadForm;
use App\Domain\Client\Enums\LeadStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLeadFormRequest;
use App\Http\Requests\UpdateLeadFormRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class LeadFormController extends Controller
{
    /**
     * Display a listing of lead forms.
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = $request->input('per_page', 15);
        $search = $request->input('search');
        $status = $request->input('status');
        $source = $request->input('source');
        $interestType = $request->input('interest_type');
        $projectId = $request->input('project_id');
        $managerId = $request->input('manager_id');
        $onlyOwn = $request->input('only_own', false);
        $showAvailable = $request->input('show_available', false);

        $query = LeadForm::query()
            ->with(['project', 'property', 'manager', 'client'])
            ->latest();

        // Для менеджеров по умолчанию показываем доступные новые заявки
        if (!$request->user()->can('leads.view_all')) {
            if ($showAvailable) {
                // Показать доступные для взятия в работу (новые без менеджера)
                $query->availableForTaking();
            } else {
                // Показать только свои заявки
                $query->where('manager_id', $request->user()->id);
            }
        }

        // Search by name, phone, email
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Filter by status
        if ($status) {
            $query->where('status', $status);
        }

        // Filter by source
        if ($source) {
            $query->where('source', $source);
        }

        // Filter by interest type
        if ($interestType) {
            $query->where('interest_type', $interestType);
        }

        // Filter by project
        if ($projectId) {
            $query->where('project_id', $projectId);
        }

        // Filter by manager (только для админов/директоров)
        if ($managerId && $request->user()->can('leads.view_all')) {
            $query->where('manager_id', $managerId);
        }

        $leads = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $leads->items(),
            'meta' => [
                'current_page' => $leads->currentPage(),
                'last_page' => $leads->lastPage(),
                'per_page' => $leads->perPage(),
                'total' => $leads->total(),
            ]
        ]);
    }

    /**
     * Store a newly created lead form.
     */
    public function store(StoreLeadFormRequest $request): JsonResponse
    {
        try {
            DB::beginTransaction();

            $data = $request->validated();

            $lead = LeadForm::create($data);

            DB::commit();

            $lead->load(['project', 'property', 'manager', 'client']);

            return response()->json([
                'success' => true,
                'message' => 'Заявка успешно создана',
                'data' => $lead
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error(__METHOD__ . ' - Failed to create lead form', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ошибка при создании заявки: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified lead form.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        try {
            $lead = LeadForm::with(['project', 'property', 'manager', 'client'])
                ->findOrFail($id);

            // Check permission
            if (!$request->user()->can('leads.view_all') && $lead->manager_id !== $request->user()->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'У вас нет доступа к этой заявке'
                ], 403);
            }

            return response()->json([
                'success' => true,
                'data' => $lead
            ]);

        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Failed to fetch lead form', [
                'lead_id' => $id,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Заявка не найдена'
            ], 404);
        }
    }

    /**
     * Update the specified lead form.
     */
    public function update(UpdateLeadFormRequest $request, int $id): JsonResponse
    {
        try {
            DB::beginTransaction();

            $lead = LeadForm::findOrFail($id);

            // Check permission
            if (!$request->user()->can('leads.view_all') && $lead->manager_id !== $request->user()->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'У вас нет доступа к этой заявке'
                ], 403);
            }

            $data = $request->validated();
            $lead->update($data);

            DB::commit();

            $lead->load(['project', 'property', 'manager', 'client']);

            return response()->json([
                'success' => true,
                'message' => 'Заявка успешно обновлена',
                'data' => $lead
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error(__METHOD__ . ' - Failed to update lead form', [
                'lead_id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ошибка при обновлении заявки: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified lead form.
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        try {
            $lead = LeadForm::findOrFail($id);

            // Check permission
            if (!$request->user()->can('leads.view_all') && $lead->manager_id !== $request->user()->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'У вас нет доступа к этой заявке'
                ], 403);
            }

            $lead->delete();

            return response()->json([
                'success' => true,
                'message' => 'Заявка успешно удалена'
            ]);

        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Failed to delete lead form', [
                'lead_id' => $id,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ошибка при удалении заявки: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Assign lead to a manager.
     */
    public function assign(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'manager_id' => 'required|exists:users,id'
        ]);

        try {
            $lead = LeadForm::findOrFail($id);

            if (!$request->user()->can('leads.assign')) {
                return response()->json([
                    'success' => false,
                    'message' => 'У вас нет прав на назначение заявок'
                ], 403);
            }

            $lead->assignToManager(\App\Domain\User\Models\User::findOrFail($request->manager_id));

            $lead->load(['project', 'property', 'manager', 'client']);

            return response()->json([
                'success' => true,
                'message' => 'Менеджер успешно назначен',
                'data' => $lead
            ]);

        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Failed to assign lead', [
                'lead_id' => $id,
                'manager_id' => $request->manager_id,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ошибка при назначении менеджера: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Take lead in work by manager.
     */
    public function takeInWork(Request $request, int $id): JsonResponse
    {
        try {
            $lead = LeadForm::findOrFail($id);
            $user = $request->user();

            // Проверка прав
            if (!$user->can('leads.edit')) {
                return response()->json([
                    'success' => false,
                    'message' => 'У вас нет прав на взятие заявок в работу'
                ], 403);
            }

            // Проверка, можно ли взять заявку
            if (!$lead->canBeTakenInWork()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Эта заявка уже взята в работу или имеет другой статус'
                ], 422);
            }

            // Проверка, есть ли у менеджера активная заявка в работе
            $hasActiveLeadInProgress = LeadForm::where('manager_id', $user->id)
                ->where('status', LeadStatus::IN_PROGRESS->value)
                ->exists();

            if ($hasActiveLeadInProgress) {
                return response()->json([
                    'success' => false,
                    'message' => 'У вас уже есть заявка в работе. Переведите её в другой статус (На паузе, Связались и т.д.) перед тем как взять новую'
                ], 422);
            }

            $lead->takeInWork($user);
            $lead->load(['project', 'property', 'manager', 'client']);

            return response()->json([
                'success' => true,
                'message' => 'Заявка успешно взята в работу',
                'data' => $lead
            ]);

        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Failed to take lead in work', [
                'lead_id' => $id,
                'user_id' => $request->user()->id,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ошибка при взятии заявки в работу: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Put lead on hold.
     */
    public function putOnHold(Request $request, int $id): JsonResponse
    {
        try {
            $lead = LeadForm::findOrFail($id);

            // Check permission
            if (!$request->user()->can('leads.view_all') && $lead->manager_id !== $request->user()->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'У вас нет доступа к этой заявке'
                ], 403);
            }

            $lead->putOnHold();
            $lead->load(['project', 'property', 'manager', 'client']);

            return response()->json([
                'success' => true,
                'message' => 'Заявка переведена на паузу',
                'data' => $lead
            ]);

        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Failed to put lead on hold', [
                'lead_id' => $id,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ошибка при переводе заявки на паузу: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Mark lead as qualified (ready for sale).
     */
    public function markQualified(Request $request, int $id): JsonResponse
    {
        try {
            $lead = LeadForm::findOrFail($id);

            // Check permission
            if (!$request->user()->can('leads.view_all') && $lead->manager_id !== $request->user()->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'У вас нет доступа к этой заявке'
                ], 403);
            }

            $lead->markAsQualified();
            $lead->load(['project', 'property', 'manager', 'client']);

            return response()->json([
                'success' => true,
                'message' => 'Заявка переведена в статус "Готов к продаже"',
                'data' => $lead
            ]);

        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Failed to mark lead as qualified', [
                'lead_id' => $id,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ошибка при обновлении статуса: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Mark lead as sold and create client.
     */
    public function markSold(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'client_id' => 'required|exists:clients,id'
        ]);

        try {
            $lead = LeadForm::findOrFail($id);

            if (!$request->user()->can('leads.convert')) {
                return response()->json([
                    'success' => false,
                    'message' => 'У вас нет прав на оформление продаж'
                ], 403);
            }

            $client = Client::findOrFail($request->client_id);
            $lead->markAsSold($client);

            $lead->load(['project', 'property', 'manager', 'client']);

            return response()->json([
                'success' => true,
                'message' => 'Заявка успешно переведена в статус "Продана"',
                'data' => $lead
            ]);

        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Failed to mark lead as sold', [
                'lead_id' => $id,
                'client_id' => $request->client_id,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ошибка при оформлении продажи: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get statistics for leads.
     */
    public function statistics(Request $request): JsonResponse
    {
        try {
            $query = LeadForm::query();

            // Filter by manager if not admin
            if (!$request->user()->can('leads.view_all')) {
                $query->where('manager_id', $request->user()->id);
            }

            $stats = [
                'total' => $query->count(),
                'new' => (clone $query)->where('status', LeadStatus::NEW->value)->count(),
                'in_progress' => (clone $query)->where('status', LeadStatus::IN_PROGRESS->value)->count(),
                'on_hold' => (clone $query)->where('status', LeadStatus::ON_HOLD->value)->count(),
                'qualified' => (clone $query)->where('status', LeadStatus::QUALIFIED->value)->count(),
                'sold' => (clone $query)->where('status', LeadStatus::SOLD->value)->count(),
                'rejected' => (clone $query)->where('status', LeadStatus::REJECTED->value)->count(),
                'overdue' => (clone $query)->overdue()->count(),
                'available_for_taking' => LeadForm::availableForTaking()->count(),
            ];

            return response()->json([
                'success' => true,
                'data' => $stats
            ]);

        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Failed to get lead statistics', [
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ошибка при получении статистики'
            ], 500);
        }
    }
}

