<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobApplication extends Model
{
    use HasFactory;

    protected $table = 'job_applications';

    public const STATUS_SUBMITTED = 'submitted';
    public const STATUS_UNDER_REVIEW = 'under_review';
    public const STATUS_SHORTLISTED = 'shortlisted';
    public const STATUS_INTERVIEW = 'interview';
    public const STATUS_ACCEPTED = 'accepted';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_WITHDRAWN = 'withdrawn';

    public const STATUSES = [
        self::STATUS_SUBMITTED => 'Submitted',
        self::STATUS_UNDER_REVIEW => 'Under Review',
        self::STATUS_SHORTLISTED => 'Shortlisted',
        self::STATUS_INTERVIEW => 'Interview Invitation',
        self::STATUS_ACCEPTED => 'Accepted',
        self::STATUS_REJECTED => 'Rejected',
        self::STATUS_WITHDRAWN => 'Withdrawn',
    ];

    protected $fillable = [
        'job_listing_id',
        'user_id',
        'student_id',
        'full_name',
        'email',
        'phone',
        'resume_path',
        'cover_letter',
        'portfolio_url',
        'linkedin_url',
        'status',
        'notes',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
        ];
    }

    public function job(): BelongsTo
    {
        return $this->belongsTo(JobListing::class, 'job_listing_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_SUBMITTED => 'bg-primary-subtle text-primary border border-primary-subtle',
            self::STATUS_UNDER_REVIEW => 'bg-warning-subtle text-warning border border-warning-subtle',
            self::STATUS_SHORTLISTED => 'bg-info-subtle text-info border border-info-subtle',
            self::STATUS_INTERVIEW => 'bg-purple-subtle text-purple border border-purple-subtle',
            self::STATUS_ACCEPTED => 'bg-success-subtle text-success border border-success-subtle',
            self::STATUS_REJECTED => 'bg-danger-subtle text-danger border border-danger-subtle',
            self::STATUS_WITHDRAWN => 'bg-secondary text-white',
            default => 'bg-secondary-subtle text-secondary',
        };
    }
}

