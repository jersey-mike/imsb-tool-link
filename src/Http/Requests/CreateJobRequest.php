<?php

namespace JerseyMike\ImsbLink\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateJobRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'exportable' => ['required', 'string'],
            'name'       => ['nullable', 'string', 'max:255'],
        ];
    }

    /** Resolve the configured exportable key to a model class. */
    public function modelClass(): string
    {
        $key = (string) $this->input('exportable');
        $map = (array) config('imsb.exportables', []);

        if (!isset($map[$key])) {
            abort(422, "Unknown exportable '{$key}'.");
        }

        return $map[$key];
    }
}
