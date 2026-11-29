<?php

namespace App\Http\Requests;

use App\Models\CafePlan;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validasi POST /api/plans — aturan lengkap ada di PRD.md */
class CafePlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $userId = $this->user()->id;

        return [
            'cafe_id' => [
                'required',
                'integer',
                // AC7: kafe harus milik pengguna yang sedang login
                Rule::exists('cafes', 'id')->where('user_id', $userId),
                // AC6: satu kafe hanya satu rencana (juga dijaga UNIQUE di database)
                Rule::unique('cafe_plans', 'cafe_id'),
            ],
            'planned_on' => [
                'required',
                'date_format:Y-m-d',
                // AC3: tidak boleh sebelum hari ini
                'after_or_equal:today',
                // AC6: satu tanggal hanya satu rencana per pengguna (juga dijaga UNIQUE di database)
                Rule::unique('cafe_plans', 'planned_on')->where('user_id', $userId),
            ],
            'note' => ['nullable', 'string', 'max:100'],
        ];
    }

    /** Aturan yang butuh data lain, dicek setelah aturan dasar di atas lolos */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                // AC2: hanya kafe wishlist yang bisa direncanakan
                $cafe = $this->user()->cafes()->find($this->input('cafe_id'));
                if ($cafe->status !== 'wishlist') {
                    $validator->errors()->add('cafe_id', 'Kafe yang sudah pernah dikunjungi tidak bisa direncanakan.');

                    return;
                }

                // AC4 & AC5: maksimal 3 rencana yang tanggalnya belum lewat
                if ($this->user()->plans()->active()->count() >= CafePlan::MAX_ACTIVE) {
                    $validator->errors()->add(
                        'planned_on',
                        'Maksimal '.CafePlan::MAX_ACTIVE.' rencana mampir yang belum lewat. Hapus salah satu dulu.'
                    );
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'cafe_id.required' => 'Pilih kafe yang mau direncanakan.',
            'cafe_id.exists' => 'Kafe tidak ditemukan.',
            'cafe_id.unique' => 'Kafe ini sudah ada di rencana mampir.',
            'planned_on.required' => 'Tanggal rencana wajib diisi.',
            'planned_on.date_format' => 'Format tanggal harus YYYY-MM-DD.',
            'planned_on.after_or_equal' => 'Tanggal rencana tidak boleh sebelum hari ini.',
            'planned_on.unique' => 'Tanggal ini sudah dipakai rencana lain.',
            'note.max' => 'Catatan maksimal 100 karakter.',
        ];
    }
}
