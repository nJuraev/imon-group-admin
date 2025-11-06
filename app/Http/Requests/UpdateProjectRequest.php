<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProjectRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // TODO: Добавить проверку прав доступа когда будет система permissions
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'description' => 'nullable|string|max:5000',
            'address' => 'nullable|string|max:500',
            'delivery_quarter' => 'nullable|string|max:50',
            'price_from' => 'nullable|numeric|min:0',
            'budget' => 'nullable|numeric|min:0',
            'class_type' => 'nullable|string|in:economy,comfort,comfort_plus,business,premium',
            'building_type' => 'nullable|string|in:panel,brick,monolith,frame',
            'ceiling_height' => 'nullable|numeric|min:0|max:10',
            'apartments_count' => 'nullable|integer|min:0',
            'start_date' => 'nullable|date',
            'planned_end_date' => 'nullable|date',
            'location_coordinates' => 'nullable|array',
            'location_coordinates.lat' => 'nullable|numeric|min:-90|max:90',
            'location_coordinates.lng' => 'nullable|numeric|min:-180|max:180',
            'city_id' => 'nullable|integer|exists:cities,id',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'description.max' => 'Описание не может быть длиннее 5000 символов',
            'address.max' => 'Адрес не может быть длиннее 500 символов',
            'price_from.numeric' => 'Цена должна быть числом',
            'price_from.min' => 'Цена не может быть отрицательной',
            'budget.numeric' => 'Бюджет должен быть числом',
            'budget.min' => 'Бюджет не может быть отрицательным',
            'class_type.in' => 'Указан некорректный класс недвижимости',
            'building_type.in' => 'Указан некорректный тип здания',
            'ceiling_height.numeric' => 'Высота потолков должна быть числом',
            'ceiling_height.min' => 'Высота потолков не может быть отрицательной',
            'ceiling_height.max' => 'Высота потолков слишком большая',
            'apartments_count.integer' => 'Количество квартир должно быть целым числом',
            'apartments_count.min' => 'Количество квартир не может быть отрицательным',
            'start_date.date' => 'Некорректная дата начала',
            'planned_end_date.date' => 'Некорректная плановая дата окончания',
            'location_coordinates.lat.min' => 'Широта должна быть между -90 и 90',
            'location_coordinates.lat.max' => 'Широта должна быть между -90 и 90',
            'location_coordinates.lng.min' => 'Долгота должна быть между -180 и 180',
            'location_coordinates.lng.max' => 'Долгота должна быть между -180 и 180',
            'city_id.exists' => 'Выбран несуществующий город',
        ];
    }
}

