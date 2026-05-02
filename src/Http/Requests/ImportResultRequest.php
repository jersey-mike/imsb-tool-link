<?php

namespace JerseyMike\ImsbLink\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ImportResultRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // IMsb caps uploads at 15 MB; the result downloads are smaller
            // but we apply the same ceiling for symmetry.
            'file' => ['required', 'file', 'max:15360', 'mimes:csv,txt,xls,xlsx'],
        ];
    }
}
