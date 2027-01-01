<?php

namespace App\Models;

use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * 作品集項目模型
 *
 * @property int $id 項目ID
 * @property int $user_id 用戶ID
 * @property string $title 項目標題
 * @property string|null $summary 一句話摘要
 * @property string|null $description 項目描述
 * @property string|null $role 負責角色
 * @property array|null $highlights 重點
 * @property bool $is_published 是否公開顯示
 * @property string|null $thumbnail 縮略圖路徑
 * @property string|null $media_type 多媒體類型
 * @property string|null $media_url 多媒體連結
 * @property string|null $category 分類
 * @property string|null $url 項目鏈接
 * @property string|null $github_url GitHub鏈接
 * @property array|null $technologies 使用的技術
 * @property array|null $tags 作品標籤
 * @property Carbon|null $completion_date 完成日期
 * @property bool $is_featured 是否為特色項目
 * @property int $order 排序順序
 * @property Carbon $created_at 創建時間
 * @property Carbon $updated_at 更新時間
 * @property-read User $user 關聯的用戶
 */
class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory;

    /** @var array<string, string> */
    public const MEDIA_TYPES = ['video' => '影片', 'audio' => '音訊'];

    /**
     * 可以批量賦值的屬性
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'title',
        'summary',
        'description',
        'role',
        'highlights',
        'thumbnail',
        'media_type',
        'media_url',
        'category',
        'url',
        'github_url',
        'technologies',
        'tags',
        'completion_date',
        'is_featured',
        'is_published',
        'order',
        'views',
    ];

    /**
     * 需要轉換的屬性
     *
     * @var array<string, string>
     */
    protected $casts = [
        'highlights' => 'array',
        'technologies' => 'array',
        'tags' => 'array',
        'completion_date' => 'date',
        'is_featured' => 'boolean',
        'is_published' => 'boolean',
    ];

    /**
     * 獲取擁有此項目的用戶
     *
     * @return BelongsTo
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Whether any text an employer can see contains the search term.
     */
    public function matches(string $search): bool
    {
        return collect([$this->title, $this->summary, $this->description, $this->role, $this->category])
            ->merge($this->highlights ?? [])
            ->merge($this->technologies ?? [])
            ->merge($this->tags ?? [])
            ->contains(fn (?string $value): bool => mb_stripos((string) $value, $search) !== false);
    }

    /**
     * The YouTube video id, when the media link is a YouTube video.
     */
    public function youtubeId(): ?string
    {
        return $this->media_type === 'video' && preg_match('~(?:youtube\.com/watch\?v=|youtu\.be/)([\w-]+)~', (string) $this->media_url, $match)
            ? $match[1]
            : null;
    }

    /**
     * 獲取項目縮略圖的URL
     *
     * @return string
     */
    public function getThumbnailUrl()
    {
        if ($this->thumbnail) {
            return Storage::disk('public')->url($this->thumbnail);
        }

        return null;
    }

    /**
     * 獲取格式化的完成日期
     *
     * @param  string  $format
     * @return string|null
     */
    public function getFormattedCompletionDate($format = 'Y-m-d')
    {
        return $this->completion_date ? $this->completion_date->format($format) : null;
    }

    /**
     * @param  Builder<Project>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /**
     * @param  Builder<Project>  $query
     */
    #[Scope]
    protected function inDisplayOrder(Builder $query): void
    {
        $query->orderBy('order')->orderByDesc('created_at')->orderByDesc('id');
    }

    /**
     * 增加項目瀏覽數（帶防刷機制）
     *
     * @return bool 是否成功增加瀏覽數
     */
    public function incrementViewsWithTracking(string $ipAddress, string $userAgent = ''): bool
    {
        // 檢查是否應該計入瀏覽數
        if (! ViewTracking::shouldCountView($ipAddress, 'project', $this->id)) {
            return false;
        }

        // 記錄瀏覽
        ViewTracking::recordView($ipAddress, $userAgent, 'project', $this->id);

        // 增加瀏覽數
        $this->increment('views');

        return true;
    }
}
