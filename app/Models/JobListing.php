<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JobListing extends Model
{
    use HasFactory;

    protected $table = 'job_listings';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_CLOSED = 'closed';

    public const EMPLOYMENT_TYPES = ['Full Time', 'Part Time', 'Internship', 'Contract', 'Remote', 'Other'];

    public const WORK_MODE_REMOTE = 'remote';
    public const WORK_MODE_ONSITE = 'on-site';
    public const WORK_MODE_HYBRID = 'hybrid';

    public const WORK_MODES = [
        self::WORK_MODE_REMOTE => 'Remote',
        self::WORK_MODE_ONSITE => 'On-site / Physical Office',
        self::WORK_MODE_HYBRID => 'Hybrid',
    ];

    public const INTERNSHIP_CATEGORIES = [
        'Software Engineering Intern',
        'Web Development Intern',
        'Frontend Developer Intern',
        'Backend Developer Intern',
        'Mobile App Development Intern',
        'Networking Intern',
        'Cybersecurity Intern',
        'AI / Machine Learning Intern',
        'Data Analyst Intern',
        'UI/UX Design Intern',
        'Digital Marketing Intern',
        'IT Support Intern',
        'Research Intern',
        'Other',
    ];

    protected $fillable = [
        'posted_by', 'title', 'company', 'company_logo', 'description', 'employment_type',
        'work_mode', 'is_paid', 'duration', 'skills_required', 'category',
        'location', 'country', 'salary', 'application_url', 'application_email',
        'deadline', 'status',
    ];

    protected function casts(): array
    {
        return [
            'deadline' => 'date',
            'is_paid' => 'boolean',
        ];
    }

    public function poster(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(JobApplication::class, 'job_listing_id');
    }

    public function isInternship(): bool
    {
        return strcasecmp($this->employment_type, 'Internship') === 0;
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }

    public function getIsPublishedAttribute(): bool
    {
        return $this->isPublished();
    }

    public function hasUserApplied(?int $userId): bool
    {
        if (! $userId) {
            return false;
        }

        return $this->applications()->where('user_id', $userId)->exists();
    }

    public function getWorkModeLabelAttribute(): string
    {
        return self::WORK_MODES[$this->work_mode] ?? ucfirst($this->work_mode ?? 'on-site');
    }

    public function getPaidLabelAttribute(): string
    {
        return $this->is_paid ? 'Paid Internship' : 'Unpaid / Academic';
    }

    public function getSkillsArrayAttribute(): array
    {
        if (empty($this->skills_required)) {
            return [];
        }

        return array_values(array_filter(array_map('trim', explode(',', $this->skills_required))));
    }

    public function scopePublished($query)
    {
        return $query->where('status', self::STATUS_PUBLISHED);
    }

    public function scopeInternships($query)
    {
        return $query->where('employment_type', 'Internship');
    }

    public function scopeWorkMode($query, string $mode)
    {
        return $query->where('work_mode', $mode);
    }
}
