<?php

namespace App\Support;

class ResumeTemplates
{
    public const DEFAULT = 'classic';

    /**
     * @return array<string, array{key: string, name: string, description: string, sections: list<string>}>
     */
    public static function all(): array
    {
        return [
            'classic' => [
                'key' => 'classic',
                'name' => '經典',
                'description' => '工作經驗在前，適合多數投遞。',
                'sections' => ['summary', 'experience', 'projects', 'skills', 'background'],
            ],
            'modern' => [
                'key' => 'modern',
                'name' => '作品優先',
                'description' => '技能與作品在前，適合用作品說話。',
                'sections' => ['summary', 'skills', 'projects', 'experience', 'background'],
            ],
            'compact' => [
                'key' => 'compact',
                'name' => '精簡',
                'description' => '行距緊湊、不放圖片，列印頁數較少。',
                'sections' => ['summary', 'experience', 'projects', 'skills', 'background'],
            ],
        ];
    }

    public static function isValid(?string $key): bool
    {
        return array_key_exists((string) $key, self::all());
    }

    /**
     * @return array{key: string, name: string, description: string, sections: list<string>}
     */
    public static function resolve(?string $key): array
    {
        return self::all()[$key] ?? self::all()[self::DEFAULT];
    }

    /**
     * @return array<int, string>
     */
    public static function keys(): array
    {
        return array_keys(self::all());
    }
}
