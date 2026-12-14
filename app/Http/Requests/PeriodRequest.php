<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PeriodRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'nama_periode' => ['required', 'string', 'max:100'],
            'tanggal_mulai' => ['required', 'date_format:Y-m-d\TH:i'],
            'tanggal_selesai' => ['required', 'date_format:Y-m-d\TH:i', 'after:tanggal_mulai'],
            'status' => ['sometimes', 'required', 'in:Aktif,Nonaktif'],
        ];
    }
}
