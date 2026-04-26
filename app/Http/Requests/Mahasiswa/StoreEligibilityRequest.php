<?php

namespace App\Http\Requests\Mahasiswa;

use Illuminate\Foundation\Http\FormRequest;

class StoreEligibilityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isMahasiswa() ?? false;
    }

    public function rules(): array
    {
        return [
            'is_active_student' => ['required', 'in:ya,tidak'],
            'passed_methodology_course' => ['required', 'in:ya,tidak'],
            'minimum_gpa' => ['required', 'in:ya,tidak'],
            'minimum_credits' => ['required', 'in:ya,tidak'],
            'minimum_concentration_credits' => ['required', 'in:ya,tidak'],
            'declaration' => ['accepted'],
        ];
    }

    public function attributes(): array
    {
        return [
            'is_active_student' => 'status mahasiswa aktif',
            'passed_methodology_course' => 'kelulusan Metodologi Penelitian',
            'minimum_gpa' => 'IPK minimum',
            'minimum_credits' => 'jumlah SKS minimum',
            'minimum_concentration_credits' => 'jumlah SKS konsentrasi minimum',
            'declaration' => 'pernyataan kebenaran data',
        ];
    }

    public function messages(): array
    {
        return [
            '*.required' => 'Pilih jawaban untuk :attribute.',
            '*.in' => 'Pilihan untuk :attribute tidak valid.',
            'declaration.accepted' => 'Anda wajib menyetujui pernyataan kebenaran data.',
        ];
    }
}
