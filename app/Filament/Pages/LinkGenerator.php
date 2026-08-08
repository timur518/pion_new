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
     * Единый источник правды по ресурсам.
     * Все ссылки используют стандартные UTM-метки (utm_source / utm_medium / utm_campaign),
     * без нестандартного параметра from.
     */
    public static function getResourceDefinitions(): array
    {
        return [
            'igdm' => [
                'label'  => 'Личная переписка Instagram',
                'params' => ['utm_source' => 'instagram', 'utm_medium' => 'messenger', 'utm_campaign' => 'direct'],
            ],
            'tgdm' => [
                'label'  => 'Личная переписка Telegram',
                'params' => ['utm_source' => 'telegram', 'utm_medium' => 'messenger', 'utm_campaign' => 'direct'],
            ],
            'maxdm' => [
                'label'  => 'Личная переписка Max',
                'params' => ['utm_source' => 'max', 'utm_medium' => 'messenger', 'utm_campaign' => 'direct'],
            ],
            'vkdm' => [
                'label'  => 'Личная переписка VK',
                'params' => ['utm_source' => 'vk', 'utm_medium' => 'messenger', 'utm_campaign' => 'direct'],
            ],
            'yamaps' => [
                'label'  => 'Яндекс Карты',
                'params' => ['utm_source' => 'yandex_maps', 'utm_medium' => 'referral', 'utm_campaign' => 'listing'],
            ],
            'ig' => [
                'label'  => 'Профиль Instagram',
                'params' => ['utm_source' => 'instagram', 'utm_medium' => 'social', 'utm_campaign' => 'profile'],
            ],
            'vk' => [
                'label'  => 'Профиль VK',
                'params' => ['utm_source' => 'vk', 'utm_medium' => 'social', 'utm_campaign' => 'profile'],
            ],
            'tg' => [
                'label'  => 'Профиль Telegram',
                'params' => ['utm_source' => 'telegram', 'utm_medium' => 'social', 'utm_campaign' => 'profile'],
            ],
            'tg_post' => [
                'label'  => 'Telegram пост',
                'params' => ['utm_source' => 'telegram', 'utm_medium' => 'social', 'utm_campaign' => 'post'],
            ],
            'ya_direct' => [
                'label'  => 'Яндекс Директ',
                'params' => [
                    'utm_source'   => 'yandex',
                    'utm_medium'   => 'cpc',
                    'utm_campaign' => '{campaign}',
                    'utm_content'  => '{ad_id}',
                    'utm_term'     => '{keyword}',
                ],
            ],
        ];
    }

    /**
     * Конфигурация ресурсов для быстрого генератора (key => label)
     */
    public static function getResourcesConfig(): array
    {
        return array_map(fn ($def) => $def['label'], static::getResourceDefinitions());
    }

    /**
     * Конфигурация готовых ссылок (label, params)
     */
    public static function getLinksConfig(): array
    {
        $links = [
            ['label' => 'Прямая ссылка на сайт', 'params' => []],
        ];

        foreach (static::getResourceDefinitions() as $def) {
            $links[] = ['label' => $def['label'], 'params' => $def['params']];
        }

        return $links;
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
     * Соцсети для генератора рекламных постов (key = utm_source)
     */
    public static function getAdSocialNetworks(): array
    {
        return [
            'telegram'  => 'Telegram',
            'instagram' => 'Instagram',
            'vk'        => 'VK',
            'max'       => 'Max',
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
            'utm_medium' => 'social',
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

        $params = static::getResourceDefinitions()[$this->selectedResource]['params'] ?? [];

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
