<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreCookReportRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * 写真と一言はどちらも必須。写真の形式・サイズはレシピの画像と同じ条件にする。
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'image' => ['required', ...StoreRecipeRequest::IMAGE_RULES],
            'comment' => ['required', 'string', 'max:200'],
        ];
    }
}
