<?php

namespace App\Models;

use App\Services\VatService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Course extends Model
{
    protected $fillable = [
        'instructor_id',
        'category_id',
        'title',
        'slug',
        'description',
        'content',
        'price',
        'level',
        'language',
        'duration_hours',
        'image',
        'is_published',
        'is_featured',
        'meta_title',
        'meta_description',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'duration_hours' => 'integer',
            'is_published' => 'boolean',
            'is_featured' => 'boolean',
        ];
    }

    public function scopePublished($query)
    {
        return $query->where('is_published', true);
    }

    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    public function isFree(): bool
    {
        return (float) $this->price <= 0;
    }

    public function lessonsCount(): int
    {
        return (int) $this->lessons()->count();
    }

    public function levelLabel(): string
    {
        return match ($this->level) {
            'beginner' => 'مبتدئ',
            'intermediate' => 'متوسط',
            'advanced' => 'متقدم',
            default => $this->level,
        };
    }

    public function sections(): HasMany
    {
        return $this->hasMany(CourseSection::class)->orderBy('sort_order');
    }

    public function lessons(): HasManyThrough
    {
        return $this->hasManyThrough(Lesson::class, CourseSection::class, 'course_id', 'section_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(CourseCategory::class);
    }

    public function instructor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'instructor_id');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /** VAT-inclusive display price (price in DB is VAT-exclusive). */
    public function grossPrice(): float
    {
        return VatService::grossFromNet((float) $this->price);
    }

    public function averageRating(): float
    {
        $average = $this->reviews()->avg('rating');

        return $average === null ? 0.0 : round((float) $average, 1);
    }

    public function studentsCount(): int
    {
        return $this->enrollments()->count();
    }
}
