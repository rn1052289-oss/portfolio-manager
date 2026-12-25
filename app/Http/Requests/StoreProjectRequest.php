<?php

namespace App\Http\Requests;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProjectRequest extends FormRequest
{
    /** 保存先のunsigned int列に収まる、区切りのよい上限。 */
    private const MAX_BUDGET = 4_000_000_000;

    /**
     * このリクエストを実行できるユーザーかを判定します。
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * 案件登録時のバリデーションルールです。
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'customer_id' => [
                'nullable',
                'integer',
                Rule::exists('customers', 'id')->where('user_id', $this->user()->id),
            ],

            'client_name' => ['required_without:customer_id', 'nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:500'],

            'cover_image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],

            'status' => ['required', 'in:not_started,in_progress,completed,paused'],

            'priority' => [
                'required',
                Rule::in(Project::PRIORITIES),
            ],

            'budget' => ['nullable', 'integer', 'min:0', 'max:'.self::MAX_BUDGET],
            'start_date' => ['nullable', 'date'],
            'deadline' => ['nullable', 'date', 'after_or_equal:start_date'],

            'category_id' => [
                'nullable',
                'integer',
                Rule::exists('categories', 'id')->where(function ($query) {
                    $query->where('user_id', $this->user()->id);
                }),
            ],

            'tag_ids' => ['nullable', 'array'],

            'tag_ids.*' => [
                'integer',
                Rule::exists('tags', 'id')->where(function ($query) {
                    $query->where('user_id', $this->user()->id);
                }),
            ],
        ];
    }

    /**
     * バリデーションエラー時に表示する項目名です。
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'title' => '案件名',
            'customer_id' => '顧客',
            'client_name' => 'クライアント名',
            'description' => '案件概要',
            'cover_image' => '案件画像',
            'status' => 'ステータス',
            'priority' => '優先度',
            'category_id' => 'カテゴリ',
            'budget' => '予算',
            'start_date' => '開始日',
            'deadline' => '納期',
        ];
    }

    /**
     * 独自のエラーメッセージです。
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'deadline.after_or_equal' => '納期は開始日以降の日付を指定してください。',
            'status.in' => 'ステータスの値が正しくありません。',
            'customer_id.exists' => '選択された顧客が見つかりません。',
            'client_name.required_without' => '顧客を選ぶか、クライアント名を入力してください。',
            'priority.required' => '優先度を選択してください。',
            'priority.in' => '優先度の値が正しくありません。',
            'category_id.exists' => '選択されたカテゴリが正しくありません。',
            'category_id.integer' => 'カテゴリの値が正しくありません。',
            'budget.min' => '予算は0円以上で入力してください。',
            'budget.max' => '予算は40億円以下で入力してください。',

            'cover_image.image' => '案件画像には有効な画像ファイルを指定してください。',
            'cover_image.mimes' => '案件画像はJPG、JPEG、PNG、WebP形式で指定してください。',
            'cover_image.max' => '案件画像は5MB以下で指定してください。',

            'tag_ids.array' => 'タグの形式が正しくありません。',
            'tag_ids.*.integer' => 'タグの値が正しくありません。',
            'tag_ids.*.exists' => '選択されたタグが見つからないか、使用できないタグです。',
        ];
    }
}
