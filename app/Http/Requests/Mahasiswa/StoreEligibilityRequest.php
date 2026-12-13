<?php

namespace App\Http\Requests\Mahasiswa;

use Illuminate\Foundation\Http\FormRequest;

class StoreEligibilityRequest extends FormRequest
{
    /** Syarat memulai skripsi. Syarat SKS, IPK, dan nilai diperiksa dari DataAkademik. */
    public const QUESTIONS = [
        'is_active_student' => 'Apakah Anda mahasiswa aktif?',
        'has_pa_recommendation' => 'Apakah Anda sudah mendapat rekomendasi Dosen Pembimbing Akademik (Lampiran 1)?',
        'thesis_course_in_krs' => 'Apakah Mata Kuliah Skripsi sudah tercantum di KRS Anda?',
    ];

    /** Label singkat untuk pesan validasi dan halaman admin. */
    public const LABELS = [
        'is_active_student' => 'Status mahasiswa aktif',
        'has_pa_recommendation' => 'Rekomendasi Pembimbing Akademik',
        'thesis_course_in_krs' => 'Mata Kuliah Skripsi di KRS',
    ];

    public function authorize(): bool
    {
        return $this->user()?->isMahasiswa() ?? false;
    }

    public function rules(): array
    {
        return array_fill_keys(array_keys(self::QUESTIONS), ['required', 'in:ya,tidak'])
            + ['declaration' => ['accepted']];
    }

    public function attributes(): array
    {
        return self::LABELS + ['declaration' => 'pernyataan kebenaran data'];
    }

    public function messages(): array
    {
        return [
            '*.required' => 'Pilih jawaban untuk :attribute.',
            '*.in' => 'Pilihan untuk :attribute tidak valid.',
            'declaration.accepted' => 'Anda wajib menyetujui pernyataan kebenaran data.',
        ];
    }

    /** @return array<string, string> */
    public function answers(): array
    {
        return $this->safe()->only(array_keys(self::QUESTIONS));
    }
}
