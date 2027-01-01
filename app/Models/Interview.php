<?php

namespace App\Models;

use Database\Factories\InterviewFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * 一次面試提問的記錄：對方說明的職缺、問答，以及只給本人看的媒合分析
 *
 * @phpstan-type Entry array{kind: 'vacancy'|'question', question: string, answer: string, sources?: list<int>}
 * @phpstan-type Assessment array{summary: string, requirements: list<array{text: string, status: 'met'|'partial'|'missing', evidence: string}>, terms: list<string>, prepare: list<string>}
 *
 * @property array{fields: array<string, string>, declined: list<string>} $vacancy
 * @property list<Entry> $entries
 * @property Assessment|null $assessment
 * @property array{name: string, email: string}|null $contact
 * @property int|null $interview_link_id 透過哪個連結來的；本人登入時在現場進行的是 null
 * @property bool $is_by_agent 由對方的 AI 代問
 * @property Carbon|null $ended_at
 * @property Carbon|null $notified_at
 * @property Carbon|null $replied_at
 * @property Carbon|null $thanks_due_at 訪談結束時依當時的設定決定，之後改設定不影響已告知對方的期限
 * @property Carbon|null $thanked_at
 */
class Interview extends Model
{
    /** @use HasFactory<InterviewFactory> */
    use HasFactory;

    /** What has to be known about a vacancy before it counts as described. */
    public const VACANCY_FIELDS = [
        'position' => '職務',
        'duties' => '主要工作',
        'requirements' => '必要條件',
        'company' => '公司',
        'location' => '地點與工作方式',
        'salary' => '薪資範圍',
    ];

    /** An interviewer may keep these to themselves; the rest must be answered. */
    public const MAY_DECLINE = ['company', 'location', 'salary'];

    protected $fillable = ['vacancy', 'entries', 'assessment', 'contact', 'ended_at', 'notified_at', 'replied_at', 'thanks_due_at', 'thanked_at'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'vacancy' => 'encrypted:array',
            'entries' => 'encrypted:array',
            'assessment' => 'encrypted:array',
            'contact' => 'encrypted:array',
            'is_by_agent' => 'boolean',
            'ended_at' => 'datetime',
            'notified_at' => 'datetime',
            'replied_at' => 'datetime',
            'thanks_due_at' => 'datetime',
            'thanked_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<InterviewLink, $this>
     */
    public function link(): BelongsTo
    {
        return $this->belongsTo(InterviewLink::class, 'interview_link_id');
    }

    /**
     * @return list<string> Keys of VACANCY_FIELDS still to be asked about.
     */
    public function missingFields(): array
    {
        return array_values(array_filter(array_keys(self::VACANCY_FIELDS), fn (string $field): bool => ! isset($this->vacancy['fields'][$field])
            && ! in_array($field, array_intersect($this->vacancy['declined'], self::MAY_DECLINE), true)));
    }

    public function isVacancyComplete(): bool
    {
        return $this->missingFields() === [];
    }

    /**
     * @param  Entry  $entry
     */
    public function addEntry(array $entry): void
    {
        $this->entries = [...$this->entries, $entry];
    }

    /**
     * @return list<string> What the interviewer asked about the candidate.
     */
    public function questions(): array
    {
        return array_column(array_filter($this->entries, fn (array $entry): bool => $entry['kind'] === 'question'), 'question');
    }

    /**
     * @param  'vacancy'|'question'  $kind
     */
    public function countEntries(string $kind): int
    {
        return count(array_keys(array_column($this->entries, 'kind'), $kind, true));
    }

    /**
     * How many of the vacancy's requirements the résumé covers; a partial match counts for half.
     */
    public function matchPercent(): ?int
    {
        $statuses = array_count_values(array_column($this->assessment['requirements'] ?? [], 'status'));
        $total = array_sum($statuses);

        return $total === 0 ? null : (int) round((($statuses['met'] ?? 0) + ($statuses['partial'] ?? 0) / 2) / $total * 100);
    }
}
