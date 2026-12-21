<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class SiteSetting extends Model
{
    protected $fillable = [
        'bonus_settings',
        'site_brand',
        'site_domain',
        'logo_path',
        'favicon_path',
        'primary_color',
        'secondary_color',
        'smtp_host',
        'smtp_port',
        'smtp_username',
        'smtp_password',
        'smtp_from_email',
        'smtp_from_name',
        'home_title',
        'home_description',
        'yandex_metrika_code',
        'custom_head_scripts',
        'yml_clean_before_generate',
    ];

    protected $casts = [
        'bonus_settings' => 'array',
        'smtp_port' => 'integer',
        'yml_clean_before_generate' => 'boolean',
    ];

    public function getLogoUrlAttribute(): ?string
    {
        return $this->logo_path
            ? url(Storage::disk('public')->url($this->logo_path))
            : null;
    }

    public function getFaviconUrlAttribute(): ?string
    {
        return $this->favicon_path
            ? url(Storage::disk('public')->url($this->favicon_path))
            : null;
    }
}
