<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateNewsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $newsId = $this->route('id');

        return [
            'title' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:news,slug,' . $newsId,
            'content' => 'required|string',
            'excerpt' => 'nullable|string',
            'category' => 'required|in:company_news,promotions,events',
            'is_featured' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
            'published_at' => 'nullable|date',
            'featured_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120', // 5MB max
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
            'title' => 'название',
            'slug' => 'URL-slug',
            'content' => 'содержание',
            'excerpt' => 'краткое описание',
            'category' => 'категория',
            'is_featured' => 'рекомендуемая',
            'is_active' => 'активна',
            'published_at' => 'дата публикации',
            'featured_image' => 'главное изображение',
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
            'title.required' => 'Поле :attribute обязательно для заполнения',
            'title.max' => 'Поле :attribute не может быть длиннее :max символов',
            'slug.unique' => 'Новость с таким URL уже существует',
            'content.required' => 'Поле :attribute обязательно для заполнения',
            'category.required' => 'Поле :attribute обязательно для заполнения',
            'category.in' => 'Выбранная :attribute недействительна',
            'featured_image.image' => 'Файл должен быть изображением',
            'featured_image.mimes' => 'Изображение должно быть в формате: jpeg, png, jpg или webp',
            'featured_image.max' => 'Размер изображения не должен превышать 5MB',
        ];
    }
}

