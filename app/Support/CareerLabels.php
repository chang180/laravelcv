<?php

namespace App\Support;

class CareerLabels
{
    /** @var array<string, string> */
    public const FIELDS = [
        'title' => '標題',
        'headline' => '專業定位',
        'summary' => '簡介',
        'template' => '版型',
        'location' => '所在地',
        'email' => '聯絡信箱',
        'website' => '網站',
        'github' => 'GitHub',
        'cake' => 'Cake 履歷',
        'linkedin' => 'LinkedIn',
        'company' => '公司',
        'position' => '職稱',
        'start_date' => '開始日期',
        'end_date' => '結束日期',
        'current' => '目前在職',
        'description' => '說明',
        'technologies' => '技術',
        'role' => '負責角色',
        'highlights' => '重點',
        'category' => '類別',
        'tags' => '標籤',
        'url' => '網址',
        'github_url' => '原始碼網址',
        'media_type' => '媒體類型',
        'media_url' => '媒體網址',
        'completion_date' => '完成日期',
        'is_featured' => '精選',
        'is_published' => '公開顯示',
        'contact.email' => '聯絡信箱',
        'contact.website' => '網站',
        'contact.github' => 'GitHub',
        'contact.cake' => 'Cake 履歷',
        'contact.linkedin' => 'LinkedIn',
        'contact.location' => '所在地',
        'education.*.school' => '學校',
        'education.*.start_date' => '開始日期',
        'education.*.end_date' => '結束日期',
        'certifications.*.name' => '證照名稱',
        'certifications.*.issued_at' => '取得日期',
        'certifications.*.url' => '證照網址',
        'languages.*.name' => '語言',
    ];

    public static function for(string $field): string
    {
        return self::FIELDS[$field] ?? $field;
    }
}
