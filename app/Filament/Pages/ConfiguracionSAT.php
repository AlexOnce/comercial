<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;
use App\Models\Configuracion;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Schemas\Schema;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;

class ConfiguracionSAT extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';
    protected string $view = 'filament.pages.configuracion-sat';
    protected static ?string $slug = 'configuracion-sat';
    protected static ?string $title = 'Configuración General SAT';
    protected static ?string $navigationLabel = 'Configuración SAT';
    protected static \UnitEnum|string|null $navigationGroup = 'Servicios SAT';
    protected static ?int $navigationSort = 3;

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() || auth()->user()?->isSat() || auth()->user()?->isConsulta();
    }

    public ?array $data = [];

    public function mount()
    {
        $this->form->fill([
            'tipo_cambio_dolar' => Configuracion::getVal('tipo_cambio_dolar', '6.9600'),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Parámetros de Conversión Monetaria')
                    ->description('Defina el tipo de cambio oficial para las conversiones automáticas entre dólares (USD) y bolivianos (BOB).')
                    ->icon('heroicon-o-currency-dollar')
                    ->schema([
                        TextInput::make('tipo_cambio_dolar')
                            ->label('Tipo de Cambio (USD ➝ BOB)')
                            ->numeric()
                            ->required()
                            ->placeholder('Ej: 6.9600')
                            ->helperText('Este valor será utilizado por el sistema para calcular el equivalente en Bolivianos de las tarifas en Dólares.'),
                    ])
            ])
            ->statePath('data');
    }

    public function save()
    {
        $state = $this->form->getState();
        Configuracion::setVal('tipo_cambio_dolar', $state['tipo_cambio_dolar']);

        $this->dispatch('swal', [
            'title' => '¡Configuración Guardada!',
            'text' => 'El tipo de cambio ha sido actualizado correctamente.',
            'icon' => 'success',
            'confirmButtonColor' => '#1d4ed8',
        ]);
    }
}
