<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Domain\Financial\Models\SalesOffice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SalesOfficeController extends Controller
{
    /**
     * Display a listing of sales offices.
     */
    public function index(Request $request): JsonResponse
    {
        $query = SalesOffice::query();

        // Поиск по названию или адресу
        if ($request->has('q') && $request->get('q')) {
            $search = $request->get('q');
            $query->where('name', 'ILIKE', "%{$search}%")
                ->orWhere('address', 'ILIKE', "%{$search}%");
        }

        // Фильтр по статусу главного офиса
        if ($request->has('is_main') && $request->get('is_main') !== null) {
            $query->where('is_main', $request->get('is_main'));
        }

        // Сортировка
        if ($request->has('sortBy') && $request->get('sortBy')) {
            $direction = $request->get('orderBy') === 'desc' ? 'desc' : 'asc';
            $query->orderBy($request->get('sortBy'), $direction);
        } else {
            $query->orderBy('created_at', 'desc');
        }

        // Пагинация
        $itemsPerPage = (int) $request->get('itemsPerPage', 10);
        if ($itemsPerPage === -1) {
            $offices = $query->get();
            $total = $offices->count();
        } else {
            $page = (int) $request->get('page', 1);
            $offices = $query->paginate($itemsPerPage, ['*'], 'page', $page);
            $total = $offices->total();
            $offices = $offices->items();
        }

        return response()->json([
            'data' => $offices,
            'total' => $total,
        ]);
    }

    /**
     * Store a newly created sales office.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'address' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'coordinates' => 'nullable|array',
            'coordinates.lat' => 'nullable|numeric',
            'coordinates.lng' => 'nullable|numeric',
            'is_main' => 'nullable|boolean',
            'working_hours' => 'nullable|array',
        ]);

        $office = SalesOffice::create($validated);

        return response()->json($office, 201);
    }

    /**
     * Display the specified sales office.
     */
    public function show(SalesOffice $salesOffice): JsonResponse
    {
        return response()->json($salesOffice);
    }

    /**
     * Update the specified sales office.
     */
    public function update(Request $request, SalesOffice $salesOffice): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'address' => 'sometimes|required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'coordinates' => 'nullable|array',
            'coordinates.lat' => 'nullable|numeric',
            'coordinates.lng' => 'nullable|numeric',
            'is_main' => 'nullable|boolean',
            'working_hours' => 'nullable|array',
        ]);

        $salesOffice->update($validated);

        return response()->json($salesOffice);
    }

    /**
     * Remove the specified sales office.
     */
    public function destroy(SalesOffice $salesOffice): JsonResponse
    {
        $salesOffice->delete();

        return response()->json(['message' => 'Sales office deleted successfully']);
    }
}
