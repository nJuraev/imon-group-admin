<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Form request for importing Marzipano virtual tour ZIP files
 */
final class ImportVirtualTourRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return auth('sanctum')->check() && auth('sanctum')->user()->can('projects.edit');
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'tour_file' => 'required|file|mimes:zip|max:524288', // 512MB max
            'project_id' => 'required|integer|exists:projects,id',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'tour_file.required' => 'Файл тура обязателен',
            'tour_file.file' => 'Пожалуйста загрузьте валидный файл',
            'tour_file.mimes' => 'Файл должен быть в формате ZIP',
            'tour_file.max' => 'Размер файла не должен превышать 512MB',
            'project_id.required' => 'ID проекта обязателен',
            'project_id.exists' => 'Проект не найден',
        ];
    }
}

