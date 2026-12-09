<?php

namespace App\Filament\Widgets;

use App\Enums\AssessmentDecision;
use App\Enums\UserRole;
use App\Models\Assessment;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Support\Str;

class RecentAssessments extends TableWidget
{
    protected static ?int $sort = 12;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return in_array(auth()->user()?->role, [UserRole::Asesor, UserRole::Admin], true);
    }

    protected function getTableHeading(): string
    {
        return 'Asesmen Terbaru';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(Assessment::query()
                ->with(['application.student', 'assessor'])
                ->orderByDesc('id')
                ->limit(10))
            ->defaultSort('id', 'desc')
            ->defaultKeySort(false)
            ->paginated(false)
            ->emptyStateHeading('Belum ada asesmen')
            ->columns([
                TextColumn::make('application.student.name')
                    ->label('Nama'),
                TextColumn::make('decision')
                    ->label('Keputusan')
                    ->badge()
                    ->formatStateUsing(fn (AssessmentDecision|string $state): string => match (
                        $state instanceof AssessmentDecision ? $state : AssessmentDecision::from($state)
                    ) {
                        AssessmentDecision::LanjutSurvei => 'Lanjut Survei',
                        AssessmentDecision::Tolak => 'Tolak',
                    })
                    ->color(fn (AssessmentDecision|string $state): string => (
                        $state instanceof AssessmentDecision ? $state : AssessmentDecision::from($state)
                    ) === AssessmentDecision::LanjutSurvei ? 'success' : 'danger'),
                IconColumn::make('is_override')
                    ->label('Override')
                    ->boolean(),
                TextColumn::make('notes')
                    ->label('Catatan')
                    ->formatStateUsing(fn (?string $state): string => Str::limit((string) $state, 60)),
                TextColumn::make('assessor.name')
                    ->label('Asesor'),
            ]);
    }
}
