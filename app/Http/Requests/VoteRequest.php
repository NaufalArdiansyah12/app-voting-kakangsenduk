<?php

namespace App\Http\Requests;

use App\Models\VoteOrder;
use Illuminate\Foundation\Http\FormRequest;

class VoteRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'kontestan_id' => ['required', 'integer', 'min:1'],
            'checkout_id' => ['required', 'uuid'],
            'quantity' => ['required', 'integer', 'min:1', 'max:'.VoteOrder::MAX_QUANTITY],
            'supporter' => ['nullable', 'string', 'max:40'],
            'comment' => ['nullable', 'string', 'max:280'],
            'gross_amount' => ['prohibited'],
            'user_id' => ['prohibited'],
            'periode_id' => ['prohibited'],
            'kategori' => ['prohibited'],
        ];
    }
}
