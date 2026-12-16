<?php

namespace App\Filament\Resources\AuditLogs;

use App\Filament\Resources\AuditLogs\Pages\ListAuditLogs;
use App\Filament\Resources\AuditLogs\Tables\AuditLogsTable;
use App\Models\AuditLog;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class AuditLogResource extends Resource
{
    protected static ?string $model = AuditLog::class;

    protected static ?string $modelLabel = 'Log de Auditoría';
    protected static ?string $pluralModelLabel = 'Logs de Auditoría';

    protected static string|\UnitEnum|null $navigationGroup = 'Seguridad';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-magnifying-glass';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                \Filament\Schemas\Components\Section::make('Detalles del Registro')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        \Filament\Forms\Components\TextInput::make('created_at')
                            ->label('Fecha/Hora')
                            ->disabled(),
                        \Filament\Forms\Components\TextInput::make('user_name_display')
                            ->label('Usuario')
                            ->formatStateUsing(fn ($record) => $record?->user?->name ?? 'Sistema / Seeder')
                            ->disabled(),
                        \Filament\Forms\Components\TextInput::make('action')
                            ->label('Acción')
                            ->disabled(),
                        \Filament\Forms\Components\TextInput::make('auditable_type_display')
                            ->label('Módulo')
                            ->formatStateUsing(fn ($record) => $record ? class_basename($record->auditable_type) : '')
                            ->disabled(),
                        \Filament\Forms\Components\TextInput::make('auditable_id')
                            ->label('ID del Registro')
                            ->disabled(),
                        \Filament\Forms\Components\TextInput::make('ip_address')
                            ->label('Dirección IP')
                            ->disabled(),
                        \Filament\Forms\Components\Textarea::make('old_values')
                            ->label('Valores Anteriores')
                            ->formatStateUsing(fn ($state) => is_array($state) ? json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : '')
                            ->rows(15)
                            ->disabled()
                            ->columnSpan(1),
                        \Filament\Forms\Components\Textarea::make('new_values')
                            ->label('Valores Nuevos')
                            ->formatStateUsing(fn ($state) => is_array($state) ? json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : '')
                            ->rows(15)
                            ->disabled()
                            ->columnSpan(1),
                    ])
            ]);
    }

    public static function table(Table $table): Table
    {
        return AuditLogsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAuditLogs::route('/'),
        ];
    }
}
