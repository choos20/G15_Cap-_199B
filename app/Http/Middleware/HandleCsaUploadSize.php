<?php

namespace App\Http\Middleware;

use App\Support\CsaUploadLimits;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class HandleCsaUploadSize
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->isMethod('POST') && preg_match('~^projects/(\d+)/csa-compliance$~', $request->path(), $match)) {
            $limits = app(CsaUploadLimits::class);
            $maximum = $limits->current()['post_bytes'];
            if ($maximum > 0 && (int) $request->server('CONTENT_LENGTH') > $maximum) {
                $message = 'The server rejected the complete upload request because it exceeds its total request limit ('.$limits->label($maximum).'). No documents were saved. Try fewer files per draft. Existing attachments are unchanged; select all new files again if you reload.';
                Log::warning('csa.upload_request_rejected', [
                    'project_id' => (int) $match[1], 'reason' => 'post_max_size',
                    'content_length' => $request->server('CONTENT_LENGTH'), 'runtime' => $limits->diagnostics(),
                ]);
                if ($request->expectsJson()) {
                    return response()->json(['message' => $message, 'errors' => ['compliance' => [$message]]], 413);
                }

                return response()->view('errors.csa-upload', ['uploadMessage' => $message, 'projectId' => $match[1]], 413);
            }
        }

        return $next($request);
    }
}
