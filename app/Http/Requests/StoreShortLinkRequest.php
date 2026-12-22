<?php

namespace App\Http\Requests;

use App\Http\Controllers\ShortLinkController;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class StoreShortLinkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'original_url' => [
                'required',
                'string',
                'max:2048',
                'url:http,https',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $scheme = strtolower((string) parse_url((string) $value, PHP_URL_SCHEME));
                    if (! in_array($scheme, ['http', 'https'], true)) {
                        $fail('URL tujuan wajib menggunakan protokol http atau https.');
                    }
                },
            ],
            'custom_alias' => [
                'nullable',
                'string',
                'max:50',
                'regex:/^[A-Za-z0-9-]+$/',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if ($value !== null && in_array(strtolower((string) $value), ShortLinkController::RESERVED_CODES, true)) {
                        $fail('Alias kustom tersebut tidak dapat digunakan karena merupakan path sistem.');
                    }
                },
                'unique:short_links,code',
            ],
            'expires_at' => [
                'nullable',
                'date',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'original_url.required' => 'URL tujuan wajib diisi.',
            'original_url.url' => 'URL tujuan harus berupa URL valid dengan protokol http atau https.',
            'custom_alias.regex' => 'Alias kustom hanya boleh berisi huruf, angka, dan tanda hubung (-).',
            'custom_alias.unique' => 'Alias kustom sudah digunakan, silakan pilih alias lain.',
            'expires_at.date' => 'Format tanggal kedaluwarsa tidak valid.',
        ];
    }
}