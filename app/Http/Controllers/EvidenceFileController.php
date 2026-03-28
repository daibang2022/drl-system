<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class EvidenceFileController extends Controller
{
    /**
     * Serve evidence file from storage
     */
    public function show(Request $request, $filename)
    {
        // 1. Determine paths
        // Input: "abc.jpg"
        // Storage Path: "evidence/abc.jpg"
        $pathWithPrefix = 'evidence/' . $filename;

        // 2. Check existence
        if (Storage::disk('public')->exists($pathWithPrefix)) {
            $storagePath = $pathWithPrefix;
        } elseif (Storage::disk('public')->exists($filename)) {
            $storagePath = $filename;
        } else {
            abort(404, 'File not found');
        }

        $fullPath = Storage::disk('public')->path($storagePath);
        $mime = mime_content_type($fullPath);

        // 3. Lookup Original Name (Robust)
        // Cases: "evidence/abc.jpg" OR "abc.jpg"
        $originalName = basename($fullPath);

        try {
            $record = \App\Models\StudentSelfAssessment::where(function ($q) use ($pathWithPrefix, $filename) {
                $q->where('evidence_file', $pathWithPrefix)
                    ->orWhere('evidence_file', $filename)
                    ->orWhere('evidence_file', 'like', "%/$filename");
            })->orderByDesc('id')->first();

            if ($record && !empty($record->evidence_file_name)) {
                $originalName = $record->evidence_file_name;
            } else {
                // Keep hashed name if not found, or prefix it
                // $originalName = "unknown_" . $originalName; 
            }
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("Evidence Lookup Error: " . $e->getMessage());
        }

        // 4. Return with Unicode Filename Support
        return response()->file($fullPath, [
            'Content-Type' => $mime,
            'Content-Disposition' => "inline; filename*=UTF-8''" . rawurlencode($originalName)
        ]);
    }
}
