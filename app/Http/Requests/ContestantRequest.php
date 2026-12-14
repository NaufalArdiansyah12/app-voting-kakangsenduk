<?php

namespace App\Http\Requests;

use App\Models\Kontestan;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ContestantRequest extends FormRequest
{
    public function authorize(): bool
    {
        $contestant = $this->route('kontestan');

        return $contestant
            ? $this->user()->can('update', $contestant)
            : $this->user()->can('manage', Kontestan::class);
    }

    public function rules(): array
    {
        $uniqueNumber = Rule::unique('kontestan', 'nomor_peserta')->where(
            fn (Builder $query) => $query->where('periode_id', $this->integer('periode_id'))
                ->where('kategori', is_string($this->input('kategori')) ? $this->input('kategori') : ''),
        );

        if ($contestant = $this->route('kontestan')) {
            $uniqueNumber->ignore($contestant);
        }

        return [
            'periode_id' => ['required', 'integer', 'exists:periode_voting,id'],
            'nomor_peserta' => ['required', 'string', 'max:10', $uniqueNumber],
            'nama' => ['required', 'string', 'max:100'],
            'kategori' => ['required', 'in:Kakang,Senduk'],
            'asal_instansi' => ['required', 'string', 'max:150'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date_format:Y-m-d'],
            'visi' => ['nullable', 'string', 'max:10000'],
            'misi' => ['nullable', 'string', 'max:10000'],
            'prestasi' => ['nullable', 'string', 'max:10000'],
            'deskripsi' => ['nullable', 'string', 'max:10000'],
        ];
    }
}
