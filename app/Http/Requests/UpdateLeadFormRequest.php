<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Domain\Client\Enums\InterestType;
use App\Domain\Client\Enums\LeadSource;
use App\Domain\Client\Enums\LeadStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLeadFormRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('leads.edit');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => 'sometimes|required|string|max:255',
            'phone' => 'sometimes|required|string|max:50',
            'email' => 'nullable|email|max:255',
            'interest_type' => ['sometimes', 'required', Rule::enum(InterestType::class)],
            'project_id' => 'nullable|exists:projects,id',
            'property_id' => 'nullable|exists:properties,id',
            'budget_range' => 'nullable|array',
            'budget_range.min' => 'nullable|numeric|min:0',
            'budget_range.max' => 'nullable|numeric|min:0|gte:budget_range.min',
            'message' => 'nullable|string|max:2000',
            'source' => ['sometimes', 'required', Rule::enum(LeadSource::class)],
            'status' => ['sometimes', 'required', Rule::enum(LeadStatus::class)],
            'manager_id' => 'nullable|exists:users,id',
            'client_id' => 'nullable|exists:clients,id',
            'follow_up_date' => 'nullable|date',
            'contacted_at' => 'nullable|date',
            'converted_at' => 'nullable|date',
            'notes' => 'nullable|string|max:5000',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'имя',
            'phone' => 'телефон',
            'email' => 'email',
            'interest_type' => 'тип интереса',
            'project_id' => 'проект',
            'property_id' => 'недвижимость',
            'budget_range' => 'бюджет',
            'budget_range.min' => 'минимальный бюджет',
            'budget_range.max' => 'максимальный бюджет',
            'message' => 'сообщение',
            'source' => 'источник',
            'status' => 'статус',
            'manager_id' => 'менеджер',
            'client_id' => 'клиент',
            'follow_up_date' => 'дата следующего контакта',
            'contacted_at' => 'дата контакта',
            'converted_at' => 'дата конвертации',
            'notes' => 'примечания',
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Поле :attribute обязательно для заполнения',
            'phone.required' => 'Поле :attribute обязательно для заполнения',
            'email.email' => 'Поле :attribute должно быть корректным email адресом',
            'interest_type.required' => 'Поле :attribute обязательно для заполнения',
            'source.required' => 'Поле :attribute обязательно для заполнения',
            'status.required' => 'Поле :attribute обязательно для заполнения',
            'budget_range.max.gte' => 'Максимальный бюджет должен быть больше или равен минимальному',
        ];
    }
}



