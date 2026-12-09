<?php

namespace App\Http\Requests;

use App\Services\ApplicationValidation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StudentApplicationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = ApplicationValidation::portalRules();

        $parentStatus = $this->input('parent_status');

        if (is_string($parentStatus) && ! ApplicationValidation::fatherJobIsRequired($parentStatus)) {
            $rules['father_job'] = ApplicationValidation::applicationFieldRules()['father_job'];
        }

        $rules['website'] = ['prohibited'];

        foreach (['sktm', 'kk', 'surat_penghasilan'] as $document) {
            $rules[$document] = ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'];
        }

        return $rules;
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (ApplicationValidation::schoolChildrenExceedsFamilyMembers($this->all())) {
                    $validator->errors()->add(
                        'school_children',
                        'Jumlah anak sekolah tidak boleh melebihi jumlah anggota keluarga.',
                    );
                }
            },
        ];
    }
}
