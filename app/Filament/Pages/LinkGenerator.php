<?php

namespace App\Filament\Pages;

use App\Models\City;
use App\Models\SiteSetting;
use Filament\Pages\Page;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Illuminate\Support\Facades\Auth;

class LinkGenerator extends Page
{
    use HasPageShield;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-link';
    protected static ?string $navigationLabel = 'Генератор ссылок';
    protected static ?string $title = 'Генератор ссылок';
    protected static string|\UnitEnum|null $navigationGroup = 'Маркетинг';
    protected static ?int $navigationSort = 5;

    protected string $view = 'filament.pages.link-generator';

    public ?int $selectedCityId = null;
    public string $selectedResource = '';
    public string $generatedLink = '';

    // Генератор для рекламного поста
    public string $adSocialNetwork = '';
    public string $adPostId = '';
    public string $adGeneratedLink = '';

    /**
     * Конфигурация ресурсов для быстрого генератора
     */
    public static function getResourcesConfig(): array
    {
        return [
            'igdm'    => 'Личная переписка Instagram',
            'tgdm'    => 'Личная переписка Telegram',
            'maxdm'   => 'Личная переписка Max',
            'vkdm'   => 'Личная переписка VK',
            'yamaps'  => 'Яндекс Карты',
            'ig'      => 'Профиль Instagram',
            'vk'      => 'Профиль VK',
            'tg'      => 'Профиль Telegram',
            'tg_post' => 'Telegram пост',
            'ya_direct' => 'Яндекс Директ',
        ];
    }

    /**
     * Конфигурация готовых ссылок (label, params)
     */
    public static function getLinksConfig(): array
    {
        return [
            ['label' => 'Прямая ссылка на сайт', 'params' => []],
            ['label' => 'Личная переписка Instagram', 'params' => ['from' => 'igdm']],
            ['label' => 'Личная переписка Telegram', 'params' => ['from' => 'tgdm']],
            ['label' => 'Личная переписка Max', 'params' => ['from' => 'maxdm']],
            ['label' => 'Личная переписка VK', 'params' => ['from' => 'vkdm']],
            ['label' => 'Яндекс Карты', 'params' => ['from' => 'yamaps']],
            ['label' => 'Профиль Instagram', 'params' => ['from' => 'ig']],
            ['label' => 'Профиль VK', 'params' => ['from' => 'vk']],
            ['label' => 'Профиль Telegram', 'params' => ['from' => 'tg']],
            ['label' => 'Telegram пост', 'params' => ['utm_source' => 'tg', 'utm_campaign' => 'post']],
            ['label' => 'Яндекс Директ', 'params' => [
                'utm_source' => 'yandex',
                'utm_medium' => 'cpc',
                'utm_campaign' => '{campaign}',
                'utm_content' => '{ad_id}',
                'utm_term' => '{keyword}',
            ]],
        ];
    }

    public function mount(): void
    {
        $user = Auth::user();

        // Для city_admin - автоматически берём его город
        if ($user->city_id) {
            $this->selectedCityId = $user->city_id;
        } else {
            // Для super_admin - первый активный город
            $firstCity = City::where('is_active', true)->orderBy('sort_order')->first();
            $this->selectedCityId = $firstCity?->id;
        }
    }

    /**
     * Соцсети для генератора рекламных постов
     */
    public static function getAdSocialNetworks(): array
    {
        return [
            'tg'  => 'Telegram',
            'ig'  => 'Instagram',
            'vk'  => 'VK',
            'max' => 'Max',
        ];
    }

    public function updatedSelectedCityId(): void
    {
        $this->updateGeneratedLink();
        $this->updateAdGeneratedLink();
    }

    public function updatedSelectedResource(): void
    {
        $this->updateGeneratedLink();
    }

    public function updatedAdSocialNetwork(): void
    {
        $this->updateAdGeneratedLink();
    }

    public function updatedAdPostId(): void
    {
        $this->updateAdGeneratedLink();
    }

    protected function updateAdGeneratedLink(): void
    {
        if (!$this->selectedCityId || !$this->adSocialNetwork || !$this->adPostId) {
            $this->adGeneratedLink = '';
            return;
        }

        $params = [
            'utm_source' => $this->adSocialNetwork,
            'utm_campaign' => trim($this->adPostId),
        ];

        $this->adGeneratedLink = $this->buildUrl($params);
    }

    protected function updateGeneratedLink(): void
    {
        if (!$this->selectedCityId || !$this->selectedResource) {
            $this->generatedLink = '';
            return;
        }

        $params = match ($this->selectedResource) {
            'igdm'      => ['from' => 'igdm'],
            'tgdm'      => ['from' => 'tgdm'],
            'maxdm'     => ['from' => 'maxdm'],
            'vkdm'      => ['from' => 'vkdm'],
            'yamaps'    => ['from' => 'yamaps'],
            'ig'        => ['from' => 'ig'],
            'vk'        => ['from' => 'vk'],
            'tg'        => ['from' => 'tg'],
            'tg_post'   => ['utm_source' => 'tg', 'utm_campaign' => 'post'],
            'ya_direct' => [
                'utm_source' => 'yandex',
                'utm_medium' => 'cpc',
                'utm_campaign' => '{campaign}',
                'utm_content' => '{ad_id}',
                'utm_term' => '{keyword}',
            ],
            default => [],
        };

        $this->generatedLink = $this->buildUrl($params);
    }

    public function getBaseUrl(): string
    {
        $settings = SiteSetting::first();
        $domain = $settings?->site_domain ?? 'https://pionflo.ru';

        // Убираем trailing slash
        return rtrim($domain, '/');
    }

    public function buildUrl(array $params = []): string
    {
        $city = City::find($this->selectedCityId);
        if (!$city) return '';

        $base = $this->getBaseUrl();

        // Используем slug если есть, иначе ?city=id
        if ($city->slug) {
            $url = $base . '/' . $city->slug;
        } else {
            $params = array_merge(['city' => $city->id], $params);
            $url = $base;
        }

        if (!empty($params)) {
            $url .= '?' . urldecode(http_build_query($params));
        }

        return $url;
    }

    public function getCities(): array
    {
        return City::where('is_active', true)
            ->orderBy('sort_order')
            ->pluck('name', 'id')
            ->toArray();
    }

    public function getSelectedCityName(): string
    {
        if (!$this->selectedCityId) return '';
        $city = City::find($this->selectedCityId);
        return $city?->name ?? '';
    }

    public function isSuperAdmin(): bool
    {
        return Auth::user()?->hasRole('super_admin') ?? false;
    }
}
