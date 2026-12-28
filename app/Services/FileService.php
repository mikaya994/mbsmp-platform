<?php

namespace App\Services;

use App\Models\Attachment;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FileService
{
    public const ALLOWED_EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx', 'xls', 'xlsx'];
    public const MAX_KB = 5120; // 5 MB default

    public static function storeUploaded(UploadedFile $file, int $businessId, ?int $submissionId, string $type, ?int $jobId = null, ?int $uploadedBy = null, bool $customerVisible = false): Attachment
    {
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'bin');
        $name = Str::random(24) . '.' . $extension;
        $dir = 'private/businesses/' . $businessId . '/submissions/' . ($submissionId ?? 'loose') . '/' . $type;
        $path = $file->storeAs($dir, $name, 'local');

        return Attachment::create([
            'business_id' => $businessId,
            'submission_id' => $submissionId,
            'job_id' => $jobId,
            'uploaded_by' => $uploadedBy,
            'type' => $type,
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 180),
            'path' => $path,
            'mime' => $file->getMimeType(),
            'size' => $file->getSize(),
            'customer_visible' => $customerVisible,
        ]);
    }

    public static function storeSignature(string $dataUrl, int $businessId, int $submissionId, ?int $fieldId = null): ?Attachment
    {
        if (! preg_match('/^data:image\/png;base64,(.+)$/', $dataUrl, $m)) {
            return null;
        }
        $binary = base64_decode($m[1], true);
        if ($binary === false || strlen($binary) < 100) {
            return null;
        }
        $path = 'private/businesses/' . $businessId . '/submissions/' . $submissionId . '/signature/' . Str::random(24) . '.png';
        Storage::disk('local')->put($path, $binary);

        return Attachment::create([
            'business_id' => $businessId,
            'submission_id' => $submissionId,
            'type' => 'signature',
            'original_name' => 'signature.png',
            'path' => $path,
            'mime' => 'image/png',
            'size' => strlen($binary),
            'customer_visible' => true,
        ]);
    }

    public static function delete(Attachment $attachment): void
    {
        if ($attachment->path && Storage::disk('local')->exists($attachment->path)) {
            Storage::disk('local')->delete($attachment->path);
        }
        $attachment->delete();
    }

    public static function download(Attachment $attachment)
    {
        $disk = Storage::disk('local');
        if (! $disk->exists($attachment->path)) {
            abort(404, 'File not found');
        }

        return $disk->download($attachment->path, $attachment->original_name);
    }
}
