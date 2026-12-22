@include('filament.users.profile-styles')

<dl class="user-profile-panel user-profile-contacts">
    <div>
        <dt>Почта</dt>
        <dd>
            @if ($user->email)
                <a href="mailto:{{ $user->email }}">{{ $user->email }}</a>
            @else
                —
            @endif
        </dd>
    </div>
    <div>
        <dt>Телефон</dt>
        <dd>
            @if ($user->phone)
                <a href="tel:{{ $user->phone }}">{{ $user->phone }}</a>
            @else
                —
            @endif
        </dd>
    </div>
    <div>
        <dt>Дата рождения</dt>
        <dd>{{ $user->birth_date?->format('d.m.Y') ?? '—' }}</dd>
    </div>
    <div>
        <dt>Город</dt>
        <dd>{{ $user->city?->name ?? '—' }}</dd>
    </div>
</dl>
