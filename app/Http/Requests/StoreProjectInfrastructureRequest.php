<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreProjectInfrastructureRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type' => 'nullable|string|in:shop,gym,park,school,hospital,transport,restaurant,entertainment,other',
            'name' => 'required|string|max:255',
            'address' => 'nullable|string|max:500',
            'lat' => 'nullable|numeric|min:-90|max:90',
            'lng' => 'nullable|numeric|min:-180|max:180',
            'distance_meters' => 'required|integer|min:0',
            'icon' => 'required|string|max:100',
            'description' => 'nullable|string|max:2000',
            'website_url' => 'nullable|url|max:255',
            'phone' => 'nullable|string|max:50',
            'working_hours' => 'nullable|array',
            'rating' => 'nullable|numeric|min:0|max:5',
            'is_featured' => 'nullable|boolean',
        ];
    }
}


