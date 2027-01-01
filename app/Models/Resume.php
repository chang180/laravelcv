<?php

namespace App\Models;

use App\Support\CareerDocument;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * 履歷模型
 * 用於管理使用者的履歷資料
 */
class Resume extends Model
{
    use HasFactory;

    /**
     * 可批量賦值的屬性
     *
     * @var array<string>
     */
    protected $fillable = [
        'user_id',
        'title',
        'headline',
        'slug',
        'template',
        'summary',
        'contact',
        'skills',
        'languages',
        'certifications',
        'experience',
        'education',
        'is_public',
        'views',
    ];

    /**
     * 應該被轉換成原生類型的屬性
     *
     * @var array<string, string>
     */
    protected $casts = [
        'contact' => 'array',
        'experience' => 'array',
        'education' => 'array',
        'skills' => 'array',
        'languages' => 'array',
        'certifications' => 'array',
        'is_public' => 'boolean',
    ];

    /**
     * 獲取擁有此履歷的使用者
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function versions(): HasMany
    {
        return $this->hasMany(ResumeVersion::class);
    }

    /**
     * Record the saved state. Consecutive autosaves share one version.
     */
    public function recordVersion(string $event = 'manual'): ResumeVersion
    {
        $snapshot = $this->currentSnapshot();
        $attributes = ['event' => Str::limit($event, 200, ''), 'title' => (string) $snapshot['title'], 'snapshot' => $snapshot];
        $latest = $this->versions()->latest('id')->first();

        // Saving without changing anything is not a version worth keeping.
        if ($latest && $latest->snapshot == $snapshot) {
            return $latest;
        }

        if ($latest && $latest->event === $event && str_ends_with($event, '.autosaved') && $latest->created_at->isAfter(now()->subMinutes(15))) {
            $latest->update($attributes);

            return $latest;
        }

        return $this->versions()->create($attributes);
    }

    /**
     * The latest versions, each with what it changed compared to the one before.
     *
     * @return Collection<int, array{version: ResumeVersion, changes: list<array<string, mixed>>, summary: string}>
     */
    public function history(int $limit): Collection
    {
        $versions = $this->versions()->latest('id')->limit($limit + 1)->get();

        return $versions->take($limit)->map(function (ResumeVersion $version, int $index) use ($versions): array {
            $previous = $versions->get($index + 1);
            // Versions from before projects were included say nothing about them.
            $comparable = $previous !== null && isset($previous->snapshot['projects']) === isset($version->snapshot['projects']);
            $changes = $comparable
                ? CareerDocument::diff(CareerDocument::normalizeSnapshot($previous->snapshot), CareerDocument::normalizeSnapshot($version->snapshot))
                : [];

            return [
                'version' => $version,
                'changes' => $changes,
                'summary' => $changes === [] ? $version->label() : CareerDocument::summarize($changes),
            ];
        });
    }

    /**
     * Update the newest version after a change that is not worth its own entry, such as an image.
     */
    public function refreshLatestVersion(): void
    {
        $this->versions()->latest('id')->first()?->update(['snapshot' => $this->currentSnapshot()]);
    }

    /**
     * Make sure the state before a change can be restored, even if it was never recorded.
     */
    public function keepCurrentState(): void
    {
        $latest = $this->versions()->latest('id')->first();

        if ($latest?->snapshot != $this->currentSnapshot()) {
            $this->recordVersion('before-change');
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function currentSnapshot(): array
    {
        return CareerDocument::fromUser($this->user()->firstOrFail())->toArray();
    }

    /**
     * 增加履歷瀏覽數（帶防刷機制）
     *
     * @return bool 是否成功增加瀏覽數
     */
    public function incrementViewsWithTracking(string $ipAddress, string $userAgent = ''): bool
    {
        // 檢查是否應該計入瀏覽數
        if (! ViewTracking::shouldCountView($ipAddress, 'resume', $this->id)) {
            return false;
        }

        // 記錄瀏覽
        ViewTracking::recordView($ipAddress, $userAgent, 'resume', $this->id);

        // 增加瀏覽數
        $this->increment('views');

        return true;
    }
}
