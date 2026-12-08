<?php

namespace App\Models;

use App\Enums\ScoreCategory;
use Database\Factories\ScoreResultFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScoreResult extends Model
{
    /** @use HasFactory<ScoreResultFactory> */
    use HasFactory;

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'application_id',
        'total_score',
        'category',
        'breakdown',
        'flags',
        'scored_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total_score' => 'decimal:1',
            'category' => ScoreCategory::class,
            'breakdown' => 'array',
            'flags' => 'array',
            'scored_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Application, $this>
     */
    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }
}
