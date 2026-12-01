<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class FormController extends Controller
{
    /**
     * Download the blank MAIJ Zakat Assistance Form.
     */
    public function borangBantuan(Request $request): BinaryFileResponse
    {
        $path = (string) config('forms.maij_borang.path');
        $filename = (string) config('forms.maij_borang.filename', 'Borang-Bantuan-MAIJ.pdf');

        abort_unless($path !== '' && is_file($path), 404, __('forms.borang_bantuan.not_available'));

        AuditLogger::formTemplateDownloaded(auth('portal')->user(), $request, basename($path));

        return response()->download($path, $filename, [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
