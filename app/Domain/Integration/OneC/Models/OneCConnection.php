<?php

declare(strict_types=1);

namespace App\Domain\Integration\OneC\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Facades\Crypt;

class OneCConnection extends Model
{
    protected $table = 'onec_connections';

    protected $fillable = [
        'project_code',
        'project_name',
        'base_url',
        'username',
        'password_encrypted',
        'timeout',
        'is_active',
        'last_successful_connection',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'timeout' => 'integer',
        'last_successful_connection' => 'datetime',
    ];

    /**
     * Автоматическое шифрование/дешифрование пароля
     */
    protected function password(): Attribute
    {
        return Attribute::make(
            get: fn(?string $value) => $value ? Crypt::decryptString($this->password_encrypted) : null,
            set: fn(string $value) => [
                'password_encrypted' => Crypt::encryptString($value)
            ]
        );
    }

    /**
     * Получить активное подключение по коду проекта
     */
    public static function getActiveByProjectCode(string $projectCode): ?self
    {
        return self::where('project_code', $projectCode)
            ->where('is_active', true)
            ->first();
    }

    /**
     * Получить все активные подключения
     */
    public static function getAllActive(): \Illuminate\Database\Eloquent\Collection
    {
        return self::where('is_active', true)->get();
    }

    /**
     * Обновить время последнего успешного подключения
     */
    public function updateLastConnection(): void
    {
        $this->update(['last_successful_connection' => now()]);
    }

    /**
     * Проверить, активно ли подключение
     */
    public function isActive(): bool
    {
        return $this->is_active;
    }
}
