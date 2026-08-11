<?php

namespace App\Http\Requests\Billing;

use App\Enums\WorkspacePlan;
use App\Models\Subscription;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class ChangePlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage', Subscription::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'plan' => ['required', new Enum(WorkspacePlan::class)],
        ];
    }
}
