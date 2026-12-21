<x-filament-panels::page>
    <x-filament::section>
        <form wire:submit="checkBalance" class="space-y-4">
            {{ $this->form }}
            <x-filament::button type="submit">Проверить баланс</x-filament::button>
        </form>
    </x-filament::section>

    @if ($customerNotFound)
        <x-filament::section>Покупатель с таким номером не найден.</x-filament::section>
    @elseif ($result)
        <x-filament::section>
            <x-slot name="heading">{{ $result['name'] }}</x-slot>
            <p>Бонусный баланс — <strong>{{ $result['balance'] }} баллов</strong></p>
            <p>Доступно к списанию — <strong>{{ $result['limit'] }} баллов</strong></p>
            @if (! $result['enabled'])
                <p>Бонусная система выключена.</p>
            @else
                <p>Лимит рассчитан по сумме покупки. Точная скидка зависит от состава чека.</p>
            @endif
        </x-filament::section>
    @endif
</x-filament-panels::page>
