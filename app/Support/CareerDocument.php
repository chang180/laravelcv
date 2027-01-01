<?php

namespace App\Support;

use App\Models\Project;
use App\Models\Resume;
use App\Models\ResumeVersion;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * One user's résumé and portfolio as a single editable document.
 *
 * The editor, the built-in assistant and connected agents all change career data
 * through this class, so they share the same validation and version history.
 *
 * @phpstan-type CareerData array{title: string, headline: string, summary: string, template: string, contact: array<string, string>, skills: list<array{name: string, items: list<string>}>, experience: list<array<string, mixed>>, education: list<array<string, string>>, certifications: list<array<string, string>>, languages: list<array<string, string>>, projects: list<array<string, mixed>>}
 */
class CareerDocument
{
    public const CONTACT_FIELDS = ['location', 'email', 'website', 'github', 'cake', 'linkedin'];

    private const BASIC_FIELDS = ['title', 'headline', 'summary', 'template', 'contact'];

    private const PROJECT_TEXT_FIELDS = ['title', 'summary', 'description', 'role', 'category', 'url', 'github_url', 'media_type', 'media_url', 'completion_date'];

    /**
     * @param  CareerData  $data
     */
    private function __construct(private readonly User $user, private array $data) {}

    public static function fromUser(User $user): self
    {
        $resume = $user->resume()->firstOrFail();

        return new self($user, [
            ...self::normalizeResume($resume->attributesToArray()),
            'projects' => $user->projects()->inDisplayOrder()->get()->map(self::projectToArray(...))->all(),
        ]);
    }

    /**
     * @param  CareerData  $data
     */
    public static function fromArray(User $user, array $data): self
    {
        return new self($user, $data);
    }

    /**
     * @return CareerData
     */
    public function toArray(): array
    {
        return $this->data;
    }

    public function hash(): string
    {
        return hash('xxh128', (string) json_encode($this->data));
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function updateBasics(array $input): void
    {
        $valid = $this->validate(Arr::only($input, self::BASIC_FIELDS), [
            'title' => ['sometimes', 'nullable', 'string', 'max:255'],
            'headline' => ['sometimes', 'nullable', 'string', 'max:255'],
            'summary' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'template' => ['sometimes', 'required', Rule::in(ResumeTemplates::keys())],
            'contact' => ['sometimes', 'array:'.implode(',', self::CONTACT_FIELDS)],
            'contact.location' => ['nullable', 'string', 'max:120'],
            'contact.email' => ['nullable', 'email', 'max:255'],
            'contact.website' => ['nullable', 'url:http,https', 'max:500'],
            'contact.github' => ['nullable', 'url:http,https', 'max:500'],
            'contact.cake' => ['nullable', 'url:http,https', 'max:500'],
            'contact.linkedin' => ['nullable', 'url:http,https', 'max:500'],
        ]);

        if (isset($valid['contact'])) {
            $valid['contact'] = [...$this->data['contact'], ...self::strings($valid['contact'])];
        }

        $this->data = [...$this->data, ...array_map(fn (mixed $value): mixed => $value ?? '', $valid)];
    }

    /**
     * @param  array<int, mixed>  $groups
     */
    public function setSkills(array $groups): void
    {
        $this->validate(['skills' => $groups], [
            'skills' => ['array', 'max:20'],
            'skills.*.name' => ['nullable', 'string', 'max:60'],
            'skills.*.items' => ['array', 'max:60'],
            'skills.*.items.*' => ['nullable', 'string', 'max:80'],
        ]);

        $this->data['skills'] = self::normalizeSkills($groups);
    }

    /**
     * Create an entry, or change the given fields of an existing one.
     *
     * @param  array<string, mixed>  $input
     */
    public function saveExperience(array $input): string
    {
        $index = $this->findIndex('experience', $input['id'] ?? null);
        $entry = $this->validate([...($index === null ? [] : $this->data['experience'][$index]), ...$input], [
            'company' => ['required', 'string', 'max:255'],
            'position' => ['required', 'string', 'max:255'],
            'start_date' => ['required', self::dateRule()],
            'end_date' => ['nullable', self::dateRule()],
            'current' => ['nullable', 'boolean'],
            'description' => ['nullable', 'string', 'max:10000'],
            'technologies' => ['nullable', 'array', 'max:40'],
            'technologies.*' => ['nullable', 'string', 'max:80'],
        ]);

        if (! ($entry['current'] ?? false) && filled($entry['end_date'] ?? null) && $entry['end_date'] < $entry['start_date']) {
            throw ValidationException::withMessages(['end_date' => '結束日期不能早於開始日期。']);
        }

        $id = $index === null ? 'exp-'.Str::lower(Str::random(8)) : $this->data['experience'][$index]['id'];
        $this->data['experience'][$index ?? count($this->data['experience'])] = self::normalizeExperience([...$entry, 'id' => $id]);
        $this->data['experience'] = ResumeExperience::sort($this->data['experience']);

        return $id;
    }

    public function removeExperience(string $id): void
    {
        $index = $this->findIndex('experience', $id);
        unset($this->data['experience'][$index]);
        $this->data['experience'] = array_values($this->data['experience']);
    }

    /**
     * Replace the whole work history, as the editor form does.
     *
     * @param  array<int, array<string, mixed>>  $entries
     */
    public function setExperience(array $entries): void
    {
        $known = $this->data['experience'];
        $this->data['experience'] = [];

        foreach (array_values($entries) as $position => $entry) {
            try {
                $this->saveExperience(Arr::except($entry, 'id'));
            } catch (ValidationException $exception) {
                $this->data['experience'] = $known;

                throw ValidationException::withMessages(Arr::prependKeysWith($exception->errors(), "experience.{$position}."));
            }
        }

        $this->data['experience'] = array_map(function (array $entry) use ($known): array {
            $match = Arr::first($known, fn (array $old): bool => $old['company'] === $entry['company'] && $old['start_date'] === $entry['start_date']);

            return ['id' => $match['id'] ?? $entry['id']] + $entry;
        }, $this->data['experience']);
    }

    /**
     * @param  array<int, mixed>  $entries
     */
    public function setEducation(array $entries): void
    {
        $this->setList('education', $entries, [
            'school' => ['required', 'string', 'max:255'],
            'degree' => ['nullable', 'string', 'max:255'],
            'field' => ['nullable', 'string', 'max:255'],
            'start_date' => ['nullable', self::dateRule()],
            'end_date' => ['nullable', self::dateRule()],
            'description' => ['nullable', 'string', 'max:5000'],
        ]);
    }

    /**
     * @param  array<int, mixed>  $entries
     */
    public function setCertifications(array $entries): void
    {
        $this->setList('certifications', $entries, [
            'name' => ['required', 'string', 'max:255'],
            'issuer' => ['nullable', 'string', 'max:255'],
            'issued_at' => ['nullable', self::dateRule()],
            'url' => ['nullable', 'url:http,https', 'max:500'],
        ]);
    }

    /**
     * @param  array<int, mixed>  $entries
     */
    public function setLanguages(array $entries): void
    {
        $this->setList('languages', $entries, [
            'name' => ['required', 'string', 'max:80'],
            'level' => ['nullable', 'string', 'max:80'],
        ]);

        foreach ($this->data['languages'] as &$language) {
            $language['level'] = $language['level'] ?: '基礎';
        }
    }

    /**
     * Create a project, or change the given fields of an existing one.
     *
     * @param  array<string, mixed>  $input
     */
    public function saveProject(array $input): string
    {
        $index = $this->findIndex('projects', $input['id'] ?? null);
        $current = $index === null ? null : $this->data['projects'][$index];
        $valid = $this->validate([...($current ?? []), ...$input], [
            'title' => ['required', 'string', 'max:255'],
            'summary' => ['nullable', 'string', 'max:300'],
            'description' => ['nullable', 'string', 'max:20000'],
            'role' => ['nullable', 'string', 'max:255'],
            'highlights' => ['nullable', 'array', 'max:12'],
            'highlights.*' => ['nullable', 'string', 'max:500'],
            'category' => ['nullable', 'string', 'max:100'],
            'technologies' => ['nullable', 'array', 'max:40'],
            'technologies.*' => ['nullable', 'string', 'max:80'],
            'tags' => ['nullable', 'array', 'max:40'],
            'tags.*' => ['nullable', 'string', 'max:80'],
            'url' => ['nullable', 'url:http,https', 'max:500'],
            'github_url' => ['nullable', 'url:http,https', 'max:500'],
            'media_type' => ['nullable', Rule::in(array_keys(Project::MEDIA_TYPES))],
            'media_url' => ['nullable', 'url:http,https', 'max:500'],
            'completion_date' => ['nullable', self::dateRule()],
            'is_featured' => ['nullable', 'boolean'],
            'is_published' => ['nullable', 'boolean'],
        ]);

        $id = $current['id'] ?? 'new-'.Str::lower(Str::random(8));
        $this->data['projects'][$index ?? count($this->data['projects'])] = self::normalizeProject([
            ...$valid,
            'id' => $id,
            'thumbnail' => $current['thumbnail'] ?? '',
            'is_published' => $valid['is_published'] ?? true,
        ]);

        return $id;
    }

    /**
     * Put the given projects first, in this order; any others keep their order after them.
     *
     * @param  array<int, string>  $ids
     */
    public function reorderProjects(array $ids): void
    {
        foreach ($ids as $id) {
            $this->findIndex('projects', $id);
        }

        $position = array_flip(array_values($ids));
        $this->data['projects'] = collect($this->data['projects'])
            ->sortBy(fn (array $project): int => $position[$project['id']] ?? count($position))
            ->values()
            ->all();
    }

    public function restoreVersion(int $versionId): void
    {
        $version = $this->user->resume->versions()->find($versionId);

        if ($version === null) {
            throw ValidationException::withMessages(['version_id' => '找不到這個版本。']);
        }

        $this->restore($version->snapshot);
    }

    /**
     * Load an earlier version. Projects added since then are hidden, never deleted.
     *
     * @param  array<string, mixed>  $snapshot
     */
    private function restore(array $snapshot): void
    {
        $projects = $this->data['projects'];

        if (isset($snapshot['projects'])) {
            $restored = array_map(self::normalizeProject(...), $snapshot['projects']);
            $restoredIds = array_column($restored, 'id');
            $added = array_filter($projects, fn (array $project): bool => ! in_array($project['id'], $restoredIds, true));
            $projects = [...$restored, ...array_map(fn (array $project): array => [...$project, 'is_published' => false], array_values($added))];
        }

        $this->data = [
            ...self::normalizeResume([...Arr::except($this->data, 'projects'), ...Arr::except($snapshot, 'projects')]),
            'projects' => $projects,
        ];
    }

    /**
     * Save the document and keep both the previous and the new state in the version history.
     */
    public function save(string $event): ResumeVersion
    {
        return DB::transaction(function () use ($event): ResumeVersion {
            /** @var Resume $resume */
            $resume = $this->user->resume()->lockForUpdate()->firstOrFail();
            $resume->keepCurrentState();
            $resume->update(Arr::except($this->data, 'projects'));
            $this->saveProjects();

            return $resume->recordVersion($event);
        });
    }

    /**
     * List what changed between two documents, ready to show to a person.
     *
     * @param  CareerData  $before
     * @param  CareerData  $after
     * @return list<array{section: string, title: string, kind: string, fields: list<array{label: string, before: string, after: string}>}>
     */
    public static function diff(array $before, array $after): array
    {
        $changes = [];
        $basics = self::diffFields(self::flattenBasics($before), self::flattenBasics($after));

        if ($basics !== []) {
            $changes[] = ['section' => '基本資料', 'title' => $after['title'] ?: '履歷', 'kind' => 'updated', 'fields' => $basics];
        }

        foreach (['skills' => '技能', 'education' => '學歷', 'certifications' => '證照', 'languages' => '語言'] as $section => $label) {
            $fields = self::diffFields([$label => self::toText($before[$section])], [$label => self::toText($after[$section])]);

            if ($fields !== []) {
                $changes[] = ['section' => $label, 'title' => $label, 'kind' => 'updated', 'fields' => $fields];
            }
        }

        foreach (['experience' => '工作經驗', 'projects' => '作品'] as $section => $label) {
            $old = array_column($before[$section], null, 'id');
            $new = array_column($after[$section], null, 'id');

            foreach ($new + $old as $id => $entry) {
                $fields = self::diffFields($old[$id] ?? [], $new[$id] ?? []);

                if ($fields !== []) {
                    $changes[] = [
                        'section' => $label,
                        'title' => $section === 'projects' ? $entry['title'] : "{$entry['company']} {$entry['position']}",
                        'kind' => ! isset($old[$id]) ? 'added' : (isset($new[$id]) ? 'updated' : 'removed'),
                        'fields' => $fields,
                    ];
                }
            }
        }

        $order = fn (array $data): array => array_column($data['projects'], 'title', 'id');
        $shared = array_intersect_key($order($before), $order($after));

        if (array_keys($shared) !== array_keys(array_intersect_key($order($after), $shared))) {
            $changes[] = ['section' => '作品', 'title' => '作品順序', 'kind' => 'updated', 'fields' => [
                ['label' => '順序', 'before' => implode("\n", $order($before)), 'after' => implode("\n", $order($after))],
            ]];
        }

        return $changes;
    }

    /**
     * @param  array<int|string, mixed>|null  $skills
     * @return list<array{name: string, items: list<string>}>
     */
    public static function normalizeSkills(?array $skills): array
    {
        $skills = array_values($skills ?? []);

        if (is_string($skills[0] ?? null)) {
            $skills = [['name' => '', 'items' => $skills]];
        }

        $groups = array_map(fn (array $group): array => [
            'name' => trim((string) ($group['name'] ?? '')),
            'items' => self::cleanList($group['items'] ?? []),
        ], array_filter($skills, 'is_array'));

        return array_values(array_filter($groups, fn (array $group): bool => $group['items'] !== []));
    }

    /**
     * @param  array<int|string, mixed>|null  $values
     * @return list<string>
     */
    public static function cleanList(?array $values): array
    {
        return collect($values)->map(fn (mixed $value): string => trim((string) $value))->filter()->unique()->values()->all();
    }

    /**
     * Split text typed as one line, such as "PHP、Laravel, MySQL".
     *
     * @return list<string>
     */
    public static function splitList(string $text): array
    {
        return self::cleanList(preg_split('/[、,，;；\n]/u', $text) ?: []);
    }

    /**
     * Keep only the lines of a long text that differ, so a small edit is easy to see.
     *
     * @return array{before: string, after: string, unchanged: int}
     */
    public static function changedLines(string $before, string $after): array
    {
        $lines = fn (string $text): array => array_values(array_filter(explode("\n", $text), fn (string $line): bool => trim($line) !== ''));
        $old = $lines($before);
        $new = $lines($after);
        $removed = array_diff($old, $new);
        $added = array_diff($new, $old);
        $unchanged = count($new) - count($added);

        // Nothing in common, or only the order changed: the full texts say more.
        if ($unchanged === 0 || ($removed === [] && $added === [])) {
            return ['before' => $before, 'after' => $after, 'unchanged' => 0];
        }

        return ['before' => implode("\n", $removed), 'after' => implode("\n", $added), 'unchanged' => $unchanged];
    }

    /**
     * One line for a list of changes, for example "新增作品「MES Demo」；修改技能".
     *
     * @param  list<array{section: string, title: string, kind: string, fields: list<array{label: string, before: string, after: string}>}>  $changes
     */
    public static function summarize(array $changes): string
    {
        return implode('；', array_map(function (array $change): string {
            $verb = ['added' => '新增', 'removed' => '移除', 'updated' => '修改'][$change['kind']];

            return match (true) {
                $change['title'] === '作品順序' => '調整作品順序',
                $change['section'] === '基本資料' => '修改'.implode('、', array_column($change['fields'], 'label')),
                $change['section'] === $change['title'] => $verb.$change['section'],
                $change['kind'] === 'updated' => "{$verb}{$change['section']}「{$change['title']}」的".implode('、', array_column($change['fields'], 'label')),
                default => "{$verb}{$change['section']}「{$change['title']}」",
            };
        }, $changes));
    }

    /**
     * Bring a stored version, possibly from an older release, to the current shape.
     *
     * @param  array<string, mixed>  $snapshot
     * @return array<string, mixed>
     */
    public static function normalizeSnapshot(array $snapshot): array
    {
        return [
            ...self::normalizeResume($snapshot),
            'projects' => array_map(self::normalizeProject(...), array_values($snapshot['projects'] ?? [])),
        ];
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    public static function normalizeResume(array $attributes): array
    {
        $list = fn (string $key, array $fields): array => array_map(
            fn (array $entry): array => self::strings(Arr::only($entry + array_fill_keys($fields, ''), $fields), $fields),
            array_values($attributes[$key] ?? []),
        );

        return [
            'title' => (string) ($attributes['title'] ?? ''),
            'headline' => (string) ($attributes['headline'] ?? ''),
            'summary' => (string) ($attributes['summary'] ?? ''),
            'template' => ResumeTemplates::resolve($attributes['template'] ?? null)['key'],
            'contact' => self::strings($attributes['contact'] ?? [], self::CONTACT_FIELDS),
            'skills' => self::normalizeSkills($attributes['skills'] ?? []),
            'experience' => ResumeExperience::sort(array_map(self::normalizeExperience(...), $attributes['experience'] ?? [])),
            'education' => $list('education', ['school', 'degree', 'field', 'start_date', 'end_date', 'description']),
            'certifications' => $list('certifications', ['name', 'issuer', 'issued_at', 'url']),
            'languages' => $list('languages', ['name', 'level']),
        ];
    }

    /**
     * @param  array<string, mixed>  $entry
     * @return array<string, mixed>
     */
    private static function normalizeExperience(array $entry): array
    {
        $text = self::strings($entry, ['company', 'position', 'start_date', 'end_date', 'description']);
        $current = (bool) ($entry['current'] ?? false);

        return [
            'id' => $entry['id'] ?? 'exp-'.substr(hash('xxh64', $text['company'].'|'.$text['start_date'].'|'.$text['position']), 0, 8),
            ...$text,
            'end_date' => $current ? '' : $text['end_date'],
            'current' => $current,
            'technologies' => self::cleanList($entry['technologies'] ?? []),
        ];
    }

    /**
     * @param  array<string, mixed>  $project
     * @return array<string, mixed>
     */
    private static function normalizeProject(array $project): array
    {
        return [
            'id' => (string) $project['id'],
            ...self::strings($project, self::PROJECT_TEXT_FIELDS),
            'highlights' => self::cleanList($project['highlights'] ?? []),
            'technologies' => self::cleanList($project['technologies'] ?? []),
            'tags' => self::cleanList($project['tags'] ?? []),
            'thumbnail' => (string) ($project['thumbnail'] ?? ''),
            'is_featured' => (bool) ($project['is_featured'] ?? false),
            'is_published' => (bool) ($project['is_published'] ?? true),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function projectToArray(Project $project): array
    {
        return self::normalizeProject([
            ...$project->attributesToArray(),
            'completion_date' => $project->getFormattedCompletionDate(),
        ]);
    }

    private function saveProjects(): void
    {
        $existing = $this->user->projects()->get()->keyBy('id');

        foreach ($this->data['projects'] as $order => $data) {
            $project = $existing->get((int) $data['id']) ?? $this->user->projects()->make();
            $attributes = array_map(fn (mixed $value): mixed => $value === '' ? null : $value, Arr::except($data, ['id', 'thumbnail']));

            if (! $project->exists && $data['thumbnail'] !== '' && Storage::disk('public')->exists($data['thumbnail'])) {
                $attributes['thumbnail'] = $data['thumbnail'];
            }

            $project->fill([...$attributes, 'order' => $order])->save();
            $this->data['projects'][$order]['id'] = (string) $project->id;
        }
    }

    /**
     * @param  'experience'|'projects'  $section
     */
    private function findIndex(string $section, mixed $id): ?int
    {
        if (blank($id)) {
            return null;
        }

        $index = array_search((string) $id, array_column($this->data[$section], 'id'), true);

        if ($index === false) {
            throw ValidationException::withMessages(['id' => "找不到 id 為 {$id} 的項目。"]);
        }

        return $index;
    }

    /**
     * @param  array<int, mixed>  $entries
     * @param  array<string, array<int, mixed>>  $rules
     */
    private function setList(string $section, array $entries, array $rules): void
    {
        $fields = array_keys($rules);
        $entries = array_map(fn (array $entry): array => self::strings($entry, $fields), array_filter($entries, 'is_array'));
        $entries = array_values(array_filter($entries, fn (array $entry): bool => $entry[$fields[0]] !== ''));
        $this->validate([$section => $entries], [
            $section => ['array', 'max:50'],
            ...Arr::prependKeysWith($rules, "{$section}.*."),
        ]);

        $this->data[$section] = $entries;
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  array<string, mixed>  $rules
     * @return array<string, mixed>
     */
    private function validate(array $input, array $rules): array
    {
        return Validator::make($input, $rules, [
            'required' => ':attribute 必須填寫。',
            'max' => ':attribute 超過長度上限（:max）。',
            'url' => ':attribute 必須是 http 或 https 開頭的完整網址。',
            'email' => ':attribute 必須是有效的電子郵件。',
            'in' => ':attribute 不是可用的選項。',
        ], CareerLabels::FIELDS)->validate();
    }

    private static function dateRule(): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail): void {
            if (! is_string($value) || ! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $date) || ! checkdate((int) $date[2], (int) $date[3], (int) $date[1])) {
                $fail(':attribute 必須是 YYYY-MM-DD 格式的日期。');
            }
        };
    }

    /**
     * @param  array<string, mixed>  $values
     * @param  array<int, string>|null  $fields
     * @return array<string, string>
     */
    private static function strings(array $values, ?array $fields = null): array
    {
        $result = [];

        foreach ($fields ?? array_keys($values) as $field) {
            $result[$field] = trim((string) ($values[$field] ?? ''));
        }

        return $result;
    }

    /**
     * @param  CareerData  $data
     * @return array<string, mixed>
     */
    private static function flattenBasics(array $data): array
    {
        return [...Arr::only($data, ['title', 'headline', 'summary', 'template']), ...$data['contact']];
    }

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     * @return list<array{label: string, before: string, after: string}>
     */
    private static function diffFields(array $before, array $after): array
    {
        $fields = [];

        foreach (array_keys($after + $before) as $key) {
            $old = self::toText($before[$key] ?? '');
            $new = self::toText($after[$key] ?? '');

            if ($old !== $new && ! in_array($key, ['id', 'thumbnail'], true)) {
                $fields[] = ['label' => CareerLabels::for((string) $key), 'before' => $old, 'after' => $new];
            }
        }

        return $fields;
    }

    private static function toText(mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? '是' : '否';
        }

        if (! is_array($value)) {
            return (string) $value;
        }

        return implode("\n", array_map(function (mixed $item): string {
            if (! is_array($item)) {
                return (string) $item;
            }

            $parts = array_filter(array_map(fn (mixed $part): string => is_array($part) ? implode('、', $part) : (string) $part, $item));

            return implode('｜', $parts);
        }, $value));
    }
}
