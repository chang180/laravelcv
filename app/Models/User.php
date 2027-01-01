<?php

namespace App\Models;

use App\Support\InterviewMode;
use App\Support\InterviewTopic;
// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\DatabaseNotificationCollection;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Passport\Contracts\OAuthenticatable;
use Laravel\Passport\HasApiTokens;

/**
 * 使用者模型
 *
 * 此模型用於管理系統中的使用者資料
 *
 * @property int $id 使用者ID
 * @property string $name 使用者名稱
 * @property string|null $slug 使用者唯一標識符
 * @property InterviewMode $interview_mode 公開履歷的提問方式
 * @property int $questions_per_interview 每次訪談最多回答幾題
 * @property bool $ai_edits_notes 站內助理可以提議修改記憶
 * @property int|null $thanks_after_days 幾天沒有聯絡提問者就代寄感謝函；null 為不寄
 * @property string $email 電子郵件
 * @property string|null $avatar 使用者頭像路徑
 * @property string $password 密碼(已加密)
 * @property Carbon|null $password_set_at 密碼設定時間
 * @property string|null $google_id Google 帳號 ID
 * @property string|null $google_avatar Google 頭像 URL
 * @property Carbon|null $google_linked_at Google 綁定時間
 * @property Carbon|null $email_verified_at 郵件驗證時間
 * @property string|null $remember_token 記住登入token
 * @property Carbon $created_at 建立時間
 * @property Carbon $updated_at 更新時間
 * @property-read Resume|null $resume 關聯的履歷資料
 * @property-read Collection<Project> $projects 關聯的作品集項目
 * @property-read DatabaseNotificationCollection $notifications 通知集合
 */
class User extends Authenticatable implements OAuthenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * 可批量寫入的欄位
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'password_set_at',
        'avatar',
        'slug',
        'google_id',
        'google_avatar',
        'google_linked_at',
        'interview_mode',
        'questions_per_interview',
        'ai_edits_notes',
        'thanks_after_days',
    ];

    /**
     * @var array<string, string>
     */
    protected $attributes = [
        'interview_mode' => 'vacancy-first',
        'questions_per_interview' => 20,
        'ai_edits_notes' => true,
    ];

    /**
     * 序列化時要隱藏的欄位
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * 需要自動轉換的欄位類型
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'google_linked_at' => 'datetime',
            'password_set_at' => 'datetime',
            'password' => 'hashed',
            'interview_mode' => InterviewMode::class,
            'ai_edits_notes' => 'boolean',
        ];
    }

    /**
     * 模型啟動時的鉤子方法
     *
     * @return void
     */
    protected static function boot()
    {
        parent::boot();

        // 創建用戶時自動生成 slug
        static::creating(function ($user) {
            if (empty($user->slug)) {
                $user->slug = (Str::slug($user->name) ?: 'cv').'-'.Str::lower(Str::random(5));
            }
        });
    }

    /**
     * 取得使用者關聯的履歷
     * 一個使用者只能有一份履歷
     *
     * @return HasOne<Resume>
     */
    public function resume()
    {
        return $this->hasOne(Resume::class);
    }

    /**
     * 取得使用者關聯的作品集項目
     * 一個使用者可以有多個作品集項目
     *
     * @return HasMany<Project>
     */
    public function projects()
    {
        return $this->hasMany(Project::class);
    }

    /**
     * @return HasOne<AiCredential, $this>
     */
    public function aiCredential(): HasOne
    {
        return $this->hasOne(AiCredential::class);
    }

    /**
     * @return HasMany<Interview, $this>
     */
    public function interviews(): HasMany
    {
        return $this->hasMany(Interview::class);
    }

    /**
     * @return list<InterviewTopic> Common interview questions the user still has to prepare.
     */
    public function missingInterviewTopics(): array
    {
        $prepared = $this->careerNotes()->whereNotNull('topic')->get()->pluck('topic')->all();

        return array_values(array_filter(InterviewTopic::required(), fn (InterviewTopic $topic): bool => ! in_array($topic, $prepared, true)));
    }

    /**
     * @return HasMany<CareerNote, $this>
     */
    public function careerNotes(): HasMany
    {
        return $this->hasMany(CareerNote::class);
    }

    /**
     * @return HasOne<AiConversation, $this>
     */
    public function aiConversation(): HasOne
    {
        return $this->hasOne(AiConversation::class);
    }

    /**
     * @return HasMany<InterviewLink, $this>
     */
    public function interviewLinks(): HasMany
    {
        return $this->hasMany(InterviewLink::class);
    }

    /**
     * @return HasMany<AgentConnection, $this>
     */
    public function agentConnections(): HasMany
    {
        return $this->hasMany(AgentConnection::class);
    }

    /**
     * 取得使用者名稱的縮寫
     */
    public function initials(): string
    {
        $words = explode(' ', $this->name);
        $initials = '';

        foreach ($words as $word) {
            $initials .= mb_substr($word, 0, 1);
        }

        return mb_strtoupper($initials);
    }

    /**
     * 取得使用者頭像的 URL；沒有設定時為 null，由畫面顯示姓名縮寫
     */
    public function avatarUrl(): ?string
    {
        return $this->avatar ? Storage::disk('public')->url($this->avatar) : $this->google_avatar;
    }

    /**
     * 判斷使用者是否有頭像
     */
    public function hasAvatar(): bool
    {
        return ! empty($this->avatar);
    }
}
