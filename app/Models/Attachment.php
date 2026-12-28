<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attachment extends Model
{
    use BelongsToBusiness;

    protected $fillable = [
        'business_id', 'submission_id', 'job_id', 'uploaded_by', 'type', 'original_name',
        'path', 'mime', 'size', 'customer_visible',
    ];

    protected $casts = ['customer_visible' => 'boolean'];

    public function submission(): BelongsTo
    {
        return $this->belongsTo(FormSubmission::class, 'submission_id');
    }

    public function job(): BelongsTo
    {
        return $this->belongsTo(Job::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
