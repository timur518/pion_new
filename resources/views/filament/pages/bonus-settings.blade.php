<x-filament-panels::page>
    <form wire:submit="save">
        {{ $this->form }}

        <div class="fi-form-actions" style="margin-top: 1.5rem;">
            <x-filament::button type="submit">Сохранить настройки</x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
