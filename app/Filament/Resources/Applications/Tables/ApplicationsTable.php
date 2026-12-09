<?php

namespace App\Filament\Resources\Applications\Tables;

use App\Enums\ApplicationStatus;
use App\Services\ApplicationImporter;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Throwable;

class ApplicationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('id')
                    ->label('ID')
                    ->formatStateUsing(fn (int $state): string => '#'.$state)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('student.name')
                    ->label('Nama')
                    ->searchable(),
                TextColumn::make('student.nisn')
                    ->label('NISN')
                    ->searchable(),
                TextColumn::make('student.class_name')
                    ->label('Kelas')
                    ->searchable(),
                TextColumn::make('academic_year')
                    ->label('Tahun Ajaran')
                    ->searchable(),
                TextColumn::make('creator.name')
                    ->label('Sumber')
                    ->placeholder('Portal siswa'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge(),
                TextColumn::make('scoreResult.total_score')
                    ->label('Skor')
                    ->numeric(decimalPlaces: 1)
                    ->sortable()
                    ->placeholder('—'),
                TextColumn::make('scoreResult.category')
                    ->label('Kategori')
                    ->badge()
                    ->placeholder('—'),
                TextColumn::make('submitted_at')
                    ->label('Dikirim Pada')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(ApplicationStatus::class),
            ])
            ->headerActions([
                Action::make('import')
                    ->label('Import')
                    ->icon(Heroicon::ArrowUpTray)
                    ->modalHeading('Import Aplikasi')
                    ->modalSubmitActionLabel('Import')
                    ->schema([
                        FileUpload::make('file')
                            ->label('File CSV')
                            ->acceptedFileTypes([
                                'text/csv',
                                'text/x-csv',
                                'application/csv',
                                'application/x-csv',
                                'text/comma-separated-values',
                                'text/x-comma-separated-values',
                                'text/plain',
                                'application/vnd.ms-excel',
                            ])
                            ->disk('local')
                            ->directory('imports')
                            ->visibility('private')
                            ->required(),
                    ])
                    ->action(function (array $data): void {
                        $file = $data['file'] ?? null;
                        $storedPath = is_string($file) ? $file : null;

                        if ($file instanceof TemporaryUploadedFile) {
                            $path = $file->getRealPath();
                        } elseif ($storedPath !== null) {
                            $path = Storage::disk('local')->path($storedPath);
                        } else {
                            $path = false;
                        }

                        if ($path === false) {
                            Notification::make()
                                ->title('Import gagal')
                                ->body('File CSV tidak valid.')
                                ->danger()
                                ->send();

                            return;
                        }

                        try {
                            $report = app(ApplicationImporter::class)->import(
                                $path,
                                (int) auth()->id(),
                            );
                        } catch (InvalidArgumentException $exception) {
                            Notification::make()
                                ->title('Import gagal')
                                ->body(e($exception->getMessage()))
                                ->danger()
                                ->send();

                            return;
                        } catch (Throwable $exception) {
                            report($exception);

                            Notification::make()
                                ->title('Import gagal')
                                ->body('File CSV tidak dapat diproses.')
                                ->danger()
                                ->send();

                            return;
                        } finally {
                            if ($storedPath !== null) {
                                Storage::disk('local')->delete($storedPath);
                            }
                        }

                        $lines = [
                            'Berhasil: '.$report['succeeded'],
                            'Gagal: '.$report['failed'],
                            'Draft: '.$report['drafts'],
                        ];

                        if ($report['failures'] !== []) {
                            $lines[] = '<strong>Baris gagal:</strong>';

                            foreach ($report['failures'] as $failure) {
                                $lines[] = 'Baris '.$failure['row'].': '.e($failure['reason']);
                            }
                        }

                        if ($report['draftRows'] !== []) {
                            $lines[] = '<strong>Draft:</strong>';

                            foreach ($report['draftRows'] as $draftRow) {
                                $lines[] = 'Baris '.$draftRow['row'].': '.e($draftRow['reason']);
                            }
                        }

                        $notification = Notification::make()
                            ->title('Import selesai')
                            ->body(implode('<br>', $lines))
                            ->persistent();

                        if ($report['failed'] > 0) {
                            $notification->danger();
                        } elseif ($report['drafts'] > 0) {
                            $notification->warning();
                        } else {
                            $notification->success();
                        }

                        $notification->send();
                    }),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ]);
    }
}
