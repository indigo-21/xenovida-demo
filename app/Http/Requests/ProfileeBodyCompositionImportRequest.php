<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates the uploaded Tanita file (type and size). Its structure is checked by TanitaFileParser.
 */
class ProfileeBodyCompositionImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'extensions:csv,xlsx,xls', 'mimes:csv,txt,xlsx,xls', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'file.required' => 'Choose a Tanita MC-780 file to import.',
            'file.file' => 'The upload failed. Please try again.',
            'file.extensions' => 'Unsupported file type. Upload a .csv, .xlsx or .xls file.',
            'file.mimes' => 'The file content is not a CSV or Excel spreadsheet.',
            'file.max' => 'The file is larger than 5 MB.',
            'file.uploaded' => 'The upload failed (the file may be too large for the server).',
        ];
    }
}
