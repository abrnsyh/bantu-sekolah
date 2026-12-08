<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use App\Enums\BuildingType;
use App\Enums\Electricity;
use App\Enums\FatherJob;
use App\Enums\HouseStatus;
use App\Enums\ParentStatus;
use Database\Factories\ApplicationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Application extends Model
{
    /** @use HasFactory<ApplicationFactory> */
    use HasFactory;

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'student_id',
        'created_by',
        'academic_year',
        'status',
        'total_income',
        'family_members',
        'school_children',
        'parent_status',
        'father_job',
        'house_status',
        'building_type',
        'electricity',
        'submitted_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ApplicationStatus::class,
            'total_income' => 'integer',
            'family_members' => 'integer',
            'school_children' => 'integer',
            'parent_status' => ParentStatus::class,
            'father_job' => FatherJob::class,
            'house_status' => HouseStatus::class,
            'building_type' => BuildingType::class,
            'electricity' => Electricity::class,
            'submitted_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<Document, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    /**
     * @return HasOne<ScoreResult, $this>
     */
    public function scoreResult(): HasOne
    {
        return $this->hasOne(ScoreResult::class);
    }

    /**
     * @return HasOne<Assessment, $this>
     */
    public function assessment(): HasOne
    {
        return $this->hasOne(Assessment::class);
    }

    /**
     * @return HasOne<HomeSurvey, $this>
     */
    public function homeSurvey(): HasOne
    {
        return $this->hasOne(HomeSurvey::class);
    }

    /**
     * @return HasOne<FinalDecision, $this>
     */
    public function finalDecision(): HasOne
    {
        return $this->hasOne(FinalDecision::class);
    }

    /**
     * @return HasMany<AuditLog, $this>
     */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }
}
