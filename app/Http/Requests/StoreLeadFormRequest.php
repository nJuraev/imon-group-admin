<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Domain\Client\Enums\InterestType;
use App\Domain\Client\Enums\LeadSource;
use App\Domain\Client\Enums\LeadStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLeadFormRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('leads.create');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:50',
            'email' => 'nullable|email|max:255',
            'interest_type' => ['required', Rule::enum(InterestType::class)],
            'project_id' => 'nullable|exists:projects,id',
            'property_id' => 'nullable|exists:properties,id',
            'budget_range' => 'nullable|array',
            'budget_range.min' => 'nullable|numeric|min:0',
            'budget_range.max' => 'nullable|numeric|min:0|gte:budget_range.min',
            'message' => 'nullable|string|max:2000',
            'source' => ['required', Rule::enum(LeadSource::class)],
            'status' => ['nullable', Rule::enum(LeadStatus::class)],
            'manager_id' => 'nullable|exists:users,id',
            'follow_up_date' => 'nullable|date|after_or_equal:today',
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
            'follow_up_date' => 'дата следующего контакта',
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
            'budget_range.max.gte' => 'Максимальный бюджет должен быть больше или равен минимальному',
            'follow_up_date.after_or_equal' => 'Дата следующего контакта не может быть в прошлом',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Устанавливаем статус по умолчанию, если не указан
        if (!$this->has('status')) {
            $this->merge([
                'status' => LeadStatus::NEW->value,
            ]);
        }

        // Устанавливаем источник по умолчанию, если не указан
        if (!$this->has('source')) {
            $this->merge([
                'source' => LeadSource::WEBSITE->value,
            ]);
        }
    }
}



