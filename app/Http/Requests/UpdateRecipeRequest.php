<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\NormalizesRecipeDraft;
use App\Models\Recipe;
use App\Models\StepImage;
use App\Rules\MaxTotalStepImages;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateRecipeRequest extends FormRequest
{
    use NormalizesRecipeDraft;

    /**
     * 保存時に JPEG へ再エンコードするので、GD で読める形式だけを受け付ける（HEIC は不可）。
     * 縦横の上限は、展開時のメモリ（1px あたり約4バイト）が memory_limit に収まるようにするため。
     */
    private const IMAGE_RULES = ['mimes:jpeg,png,webp', 'max:5120', 'dimensions:max_width=6000,max_height=6000'];

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * 公開として保存するか。公開済みのレシピは下書きに戻せないため、常に公開として扱う。
     */
    public function publishes(): bool
    {
        return $this->recipe()->isPublished() || $this->boolean('publish');
    }

    /**
     * Get the validation rules that apply to the request.
     * 下書きはタイトル以外を必須にしない。型・上限のチェックは下書きでも同じにする。
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $required = $this->publishes() ? 'required' : 'nullable';
        // 完成写真は保存済みなら送り直さなくてよい
        $imageRequired = $this->publishes() && $this->recipe()->recipe_image_path === null ? 'required' : 'nullable';

        return [
            'publish' => ['boolean'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'recipe_image' => [$imageRequired, ...self::IMAGE_RULES],
            'cooking_time' => [$required, 'integer', 'min:1', 'max:1440'],
            'servings' => [$required, 'integer', 'min:1', 'max:100'],
            'ingredients' => [$required, 'array', $this->publishes() ? 'min:1' : 'min:0', 'max:50'],
            'ingredients.*.name' => [$required, 'string', 'max:255'],
            'ingredients.*.quantity' => [$required, 'string', 'max:255'],
            'steps' => [$required, 'array', $this->publishes() ? 'min:1' : 'min:0', 'max:50', new MaxTotalStepImages],
            'steps.*.description' => [$required, 'string', 'max:2000'],
            'steps.*.images' => ['nullable', 'array', 'max:3'],
            'steps.*.images.*' => self::IMAGE_RULES,
            // 残す既存の手順画像。このレシピの画像だけを受け付け、同じ画像を2か所に置くことはできない
            'steps.*.kept_image_ids' => ['nullable', 'array', 'max:3'],
            'steps.*.kept_image_ids.*' => [
                'integer',
                'distinct',
                Rule::exists(StepImage::class, 'id')->whereIn('step_id', $this->recipe()->steps()->pluck('id')->all()),
            ],
        ];
    }

    /**
     * 1手順あたりの画像の上限（3枚）を、残す既存画像と新しい画像の合計で判定する。
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                foreach ((array) ($validator->getData()['steps'] ?? []) as $index => $step) {
                    if (! is_array($step)) {
                        continue;
                    }

                    $count = count((array) ($step['images'] ?? [])) + count((array) ($step['kept_image_ids'] ?? []));

                    if ($count > 3) {
                        $validator->errors()->add("steps.{$index}.images", '手順の画像は1手順3枚までにしてください。');
                    }
                }
            },
        ];
    }

    private function recipe(): Recipe
    {
        /** @var Recipe */
        return $this->route('recipe');
    }
}
