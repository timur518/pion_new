<?php

namespace App\Filament\Pages;

use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Carbon\Carbon;
use Filament\Pages\Page;

class Ostrovskogo35Report extends Page
{
    use HasPageShield;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar';
    protected static ?string $navigationLabel = 'Отчет Островского 35';
    protected static ?string $title = 'Отчет Островского 35';
    protected static string|\UnitEnum|null $navigationGroup = 'Отчеты';
    protected static ?int $navigationSort = 4;
    protected static ?string $slug = 'ostrovskogo-35-report';

    protected string $view = 'filament.pages.ostrovskogo-35-report';

    public array $metricCards = [];
    public array $revenueChart = [];
    public array $salesSources = [];
    public array $adsPlacementsChart = [];
    public array $adsEfficiencyChart = [];
    public array $returnsTable = [];
    public array $reviewsChart = [];
    public array $ratingChart = [];
    public string $storeName = 'Островского 35';

    public function mount(): void
    {
        $this->buildDemoData();
    }

    protected function buildDemoData(): void
    {
        $months = [];
        $labels = [];

        for ($offset = 5; $offset >= 0; $offset--) {
            $month = Carbon::now()->subMonthsNoOverflow($offset)->startOfMonth();
            $months[] = $month;
            $labels[] = $this->monthLabel($month);
        }

        $revenueTotal = [];
        $revenueOnline = [];
        $revenueOffline = [];
        $revenueReturns = [];
        $revenueCancellations = [];
        $adsPlacements = [];
        $adCost = [];
        $adRevenue = [];
        $reviewsCounts = [];
        $ratings = [];

        $rating = 4.62;
        $reviewsBase = 78;

        foreach ($months as $index => $month) {
            $total = random_int(435000, 682000);
            $onlineShare = random_int(58, 77) / 100;
            $online = (int) round($total * $onlineShare);
            $offline = $total - $online;
            $returns = random_int(12000, 36000);
            $cancellations = random_int(7000, 22000);
            $placements = random_int(7, 22);
            $cost = (int) round($total * (random_int(28, 42) / 100));
            $mediaRevenue = (int) round($cost * (random_int(185, 285) / 100));
            $reviewsBase += random_int(11, 27);
            $rating = round(min(4.98, max(4.38, $rating + (random_int(-3, 10) / 100))), 2);

            $revenueTotal[] = $total;
            $revenueOnline[] = $online;
            $revenueOffline[] = $offline;
            $revenueReturns[] = $returns;
            $revenueCancellations[] = $cancellations;
            $adsPlacements[] = $placements;
            $adCost[] = $cost;
            $adRevenue[] = $mediaRevenue;
            $reviewsCounts[] = $reviewsBase;
            $ratings[] = $rating;
        }

        $onlineSalesCount = random_int(1040, 1480);
        $offlineSalesCount = random_int(520, 860);
        $totalSalesCount = $onlineSalesCount + $offlineSalesCount;
        $returnCount = random_int(18, 41);
        $igStories = random_int(38, 64);
        $igPosts = random_int(9, 16);
        $vkStories = random_int(12, 28);
        $vkPosts = random_int(6, 13);
        $tgStories = random_int(14, 30);
        $whatsAppStories = random_int(5, 12);
        $yandexReviews = end($reviewsCounts) ?: 0;
        $ratingDelta = round(end($ratings) - ($ratings[0] ?? 0), 2);

        $this->metricCards = [
            ['label' => 'Общая выручка', 'value' => $this->money(array_sum($revenueTotal)), 'note' => 'за 6 месяцев', 'accent' => 'rose'],
            ['label' => 'Кол-во продаж', 'value' => number_format($totalSalesCount, 0, ',', ' '), 'note' => 'за 6 месяцев', 'accent' => 'blue'],
            ['label' => 'Онлайн / Оффлайн', 'value' => $onlineSalesCount . ' / ' . $offlineSalesCount, 'note' => round(($onlineSalesCount / $totalSalesCount) * 100) . '% / ' . round(($offlineSalesCount / $totalSalesCount) * 100) . '%', 'accent' => 'amber'],
            ['label' => 'Кол-во возвратов', 'value' => number_format($returnCount, 0, ',', ' '), 'note' => 'шт.', 'accent' => 'red'],
            ['label' => 'Кол-во Instagram историй', 'value' => number_format($igStories, 0, ',', ' '), 'note' => 'за 6 месяцев', 'accent' => 'pink'],
            ['label' => 'Кол-во Instagram постов', 'value' => number_format($igPosts, 0, ',', ' '), 'note' => 'за 6 месяцев', 'accent' => 'pink'],
            ['label' => 'Кол-во VK историй', 'value' => number_format($vkStories, 0, ',', ' '), 'note' => 'за 6 месяцев', 'accent' => 'indigo'],
            ['label' => 'Кол-во VK постов', 'value' => number_format($vkPosts, 0, ',', ' '), 'note' => 'за 6 месяцев', 'accent' => 'indigo'],
            ['label' => 'Кол-во Telegram историй', 'value' => number_format($tgStories, 0, ',', ' '), 'note' => 'за 6 месяцев', 'accent' => 'cyan'],
            ['label' => 'Количество ватсап историй', 'value' => number_format($whatsAppStories, 0, ',', ' '), 'note' => 'за 6 месяцев', 'accent' => 'green'],
            ['label' => 'Кол-во отзывов на Яндексе', 'value' => number_format($yandexReviews, 0, ',', ' '), 'note' => 'на текущий момент', 'accent' => 'yellow'],
            ['label' => 'Изменение рейтинга', 'value' => ($ratingDelta > 0 ? '+' : '') . number_format($ratingDelta, 2, '.', ' '), 'note' => number_format(end($ratings), 2, '.', ' ') . ' / 5', 'accent' => 'emerald'],
        ];

        $this->revenueChart = [
            'labels' => $labels,
            'datasets' => [
                [
                    'label' => 'Выручка всего',
                    'data' => $revenueTotal,
                    'borderColor' => '#cf0025',
                    'backgroundColor' => 'rgba(207, 0, 37, 0.12)',
                    'fill' => true,
                    'tension' => 0.35,
                ],
                [
                    'label' => 'Онлайн продажи',
                    'data' => $revenueOnline,
                    'borderColor' => '#f97316',
                    'backgroundColor' => 'rgba(249, 115, 22, 0.08)',
                    'fill' => false,
                    'tension' => 0.35,
                ],
                [
                    'label' => 'Оффлайн продажи',
                    'data' => $revenueOffline,
                    'borderColor' => '#2563eb',
                    'backgroundColor' => 'rgba(37, 99, 235, 0.08)',
                    'fill' => false,
                    'tension' => 0.35,
                ],
                [
                    'label' => 'Возвраты',
                    'data' => $revenueReturns,
                    'borderColor' => '#10b981',
                    'backgroundColor' => 'rgba(16, 185, 129, 0.08)',
                    'fill' => false,
                    'tension' => 0.35,
                ],
                [
                    'label' => 'Отмены',
                    'data' => $revenueCancellations,
                    'borderColor' => '#6b7280',
                    'backgroundColor' => 'rgba(107, 114, 128, 0.08)',
                    'fill' => false,
                    'tension' => 0.35,
                ],
            ],
        ];

        $this->salesSources = [
            ['source' => 'Instagram Reels', 'utm_source' => 'instagram', 'utm_medium' => 'social', 'utm_campaign' => 'reels_autumn', 'utm_content' => 'ostrovskogo-35-ig-01', 'orders' => 184, 'revenue' => 286500, 'avg_check' => 1557],
            ['source' => 'VK пост', 'utm_source' => 'vk', 'utm_medium' => 'social', 'utm_campaign' => 'flowers_launch', 'utm_content' => 'vk-post-05', 'orders' => 96, 'revenue' => 128400, 'avg_check' => 1338],
            ['source' => 'Telegram канал', 'utm_source' => 'telegram', 'utm_medium' => 'social', 'utm_campaign' => 'channel_drop', 'utm_content' => 'tg-story-12', 'orders' => 72, 'revenue' => 94400, 'avg_check' => 1311],
            ['source' => 'Яндекс Директ', 'utm_source' => 'yandex', 'utm_medium' => 'cpc', 'utm_campaign' => 'search_bouquets', 'utm_content' => 'kw-rose', 'utm_term' => 'букет роз', 'orders' => 141, 'revenue' => 231700, 'avg_check' => 1644],
            ['source' => 'Яндекс Карты', 'utm_source' => 'yandex_maps', 'utm_medium' => 'referral', 'utm_campaign' => 'listing', 'utm_content' => 'map-card', 'orders' => 57, 'revenue' => 81200, 'avg_check' => 1425],
            ['source' => 'WhatsApp', 'utm_source' => 'whatsapp', 'utm_medium' => 'messenger', 'utm_campaign' => 'returning_clients', 'utm_content' => 'wa-story-03', 'orders' => 39, 'revenue' => 60400, 'avg_check' => 1549],
        ];

        $this->adsPlacementsChart = [
            'labels' => $labels,
            'datasets' => [
                [
                    'label' => 'Рекламные размещения',
                    'data' => $adsPlacements,
                    'backgroundColor' => '#cf0025',
                    'borderRadius' => 8,
                ],
            ],
        ];

        $this->adsEfficiencyChart = [
            'labels' => $labels,
            'datasets' => [
                [
                    'label' => 'Себестоимость',
                    'data' => $adCost,
                    'borderColor' => '#f97316',
                    'backgroundColor' => 'rgba(249, 115, 22, 0.10)',
                    'fill' => false,
                    'tension' => 0.35,
                ],
                [
                    'label' => 'Выручка',
                    'data' => $adRevenue,
                    'borderColor' => '#2563eb',
                    'backgroundColor' => 'rgba(37, 99, 235, 0.10)',
                    'fill' => false,
                    'tension' => 0.35,
                ],
            ],
        ];

        $returnReasons = [
            ['Не подошёл размер', 'Попросили заменить композицию'],
            ['Повреждение при доставке', 'Курьер привёз коробку с замятием'],
            ['Передумали', 'Клиент отменил после звонка'],
            ['Не устроил цвет', 'Ждали более тёплый оттенок'],
            ['Дублирование заказа', 'Оформили повторно через менеджера'],
        ];

        $this->returnsTable = [];
        foreach (array_reverse(range(1, 5)) as $index) {
            $reason = $returnReasons[$index - 1];

            $this->returnsTable[] = [
                'order' => 'OS-' . random_int(34800, 35999),
                'amount' => random_int(2980, 9680),
                'reason' => $reason[0],
                'comment' => $reason[1],
            ];
        }

        $this->reviewsChart = [
            'labels' => $labels,
            'datasets' => [
                [
                    'label' => 'Отзывы на Яндекс Картах',
                    'data' => $reviewsCounts,
                    'backgroundColor' => '#f59e0b',
                    'borderRadius' => 8,
                ],
            ],
        ];

        $this->ratingChart = [
            'labels' => $labels,
            'datasets' => [
                [
                    'label' => 'Рейтинг организации',
                    'data' => $ratings,
                    'borderColor' => '#10b981',
                    'backgroundColor' => 'rgba(16, 185, 129, 0.10)',
                    'fill' => false,
                    'tension' => 0.35,
                ],
            ],
        ];
    }

    protected function monthLabel(Carbon $date): string
    {
        $months = [
            1 => 'янв.',
            2 => 'фев.',
            3 => 'мар.',
            4 => 'апр.',
            5 => 'май',
            6 => 'июн.',
            7 => 'июл.',
            8 => 'авг.',
            9 => 'сен.',
            10 => 'окт.',
            11 => 'ноя.',
            12 => 'дек.',
        ];

        return $months[(int) $date->format('n')] . ' ' . $date->format('Y');
    }

    protected function money(int|float $value): string
    {
        return number_format($value, 0, ',', ' ') . ' ₽';
    }
}
