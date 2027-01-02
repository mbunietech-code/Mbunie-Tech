<?php

namespace App\Services;

use App\Models\ContentVersion;
use App\Models\SiteSection;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Website content: shipped defaults, overlaid with what has been published.
 * Everything saved is rebuilt from the schema, so unknown keys, wrong types and
 * unsafe addresses never reach the public website.
 */
class SiteContent
{
    private const KEEP_VERSIONS = 30;

    private ?array $defaults = null;

    private array $errors = [];

    public function defaults(): array
    {
        return $this->defaults ??= json_decode(file_get_contents(database_path('content/default-site.json')), true, flags: JSON_THROW_ON_ERROR);
    }

    public function all(): array
    {
        $stored = SiteSection::all()->keyBy('key');

        return collect($this->defaults())
            ->map(fn (array $default, string $key) => $stored->has($key) ? $this->merge($default, $stored[$key]->data) : $default)
            ->all();
    }

    public function get(string $key): array
    {
        $stored = SiteSection::find($key);
        $default = $this->defaults()[$key];

        return $stored ? $this->merge($default, $stored->data) : $default;
    }

    /** Lists are replaced whole; named values merge, so new defaults still appear. */
    private function merge(array $default, array $stored): array
    {
        foreach ($stored as $key => $value) {
            $default[$key] = is_array($value) && is_array($default[$key] ?? null) && ! array_is_list($default[$key])
                ? $this->merge($default[$key], $value)
                : $value;
        }

        return $default;
    }

    public function save(string $key, array $input, ?string $note = null): void
    {
        $this->errors = [];
        $data = $this->clean(config("site.sections.{$key}.fields"), $input, 'data');

        if ($this->errors !== []) {
            throw ValidationException::withMessages($this->errors);
        }

        DB::transaction(function () use ($key, $data, $note) {
            // The version holds what was live before, so it can be brought back.
            ContentVersion::create(['key' => $key, 'data' => $this->get($key), 'user_id' => auth()->id(), 'note' => $note]);
            SiteSection::updateOrCreate(['key' => $key], ['data' => $data, 'updated_by' => auth()->id()]);

            ContentVersion::where('key', $key)->orderByDesc('id')->skip(self::KEEP_VERSIONS)->take(1000)->pluck('id')
                ->whenNotEmpty(fn ($old) => ContentVersion::whereKey($old)->delete());

            Audit::log('website.published', null, ['section' => $key]);
        });
    }

    private function clean(array $fields, array $input, string $path): array
    {
        $out = [];

        foreach ($fields as $name => $field) {
            $out[$name] = $this->value($field, $input[$name] ?? null, "{$path}.{$name}", $input);
        }

        return $out;
    }

    private function value(array $field, mixed $raw, string $path, array $siblings): mixed
    {
        $type = $field['type'];

        if ($type === 'group') {
            return $this->clean($field['fields'], is_array($raw) ? $raw : [], $path);
        }

        if ($type === 'list') {
            $items = [];
            foreach (array_values(is_array($raw) ? $raw : []) as $i => $item) {
                $items[] = $this->clean($field['fields'], is_array($item) ? $item : [], "{$path}.{$i}");
            }

            if (isset($field['fields']['slug'])) {
                $slugs = array_column($items, 'slug');
                if (count($slugs) !== count(array_unique($slugs))) {
                    $this->errors[$path] = "{$field['label']}: two entries have the same short ID.";
                }
            }

            return $items;
        }

        if ($type === 'toggle') {
            return filter_var($raw, FILTER_VALIDATE_BOOL);
        }

        if ($type === 'strings') {
            $lines = is_array($raw) ? $raw : preg_split('/\R/', is_string($raw) ? $raw : '');

            return array_values(array_filter(array_map(fn ($l) => mb_substr(trim((string) $l), 0, 300), $lines), fn ($l) => $l !== ''));
        }

        $text = is_scalar($raw) ? trim((string) $raw) : '';
        $label = $field['label'];

        if ($type === 'slug') {
            $source = (string) ($siblings[$field['from']] ?? '');
            $text = Str::slug($text !== '' ? $text : $source);
            if ($text === '') {
                $this->errors[$path] = "{$label} is required.";
            }

            return mb_substr($text, 0, 80);
        }

        if ($text === '' && ($field['required'] ?? false)) {
            $this->errors[$path] = "{$label} is required.";
        }

        if ($type === 'number') {
            if ($text === '') {
                return $field['min'] ?? 0;
            }
            if (! is_numeric($text) || $text < ($field['min'] ?? 0) || $text > ($field['max'] ?? 1000000000)) {
                $this->errors[$path] = "{$label} must be a number".(isset($field['min'], $field['max']) ? " from {$field['min']} to {$field['max']}" : '').'.';

                return $field['min'] ?? 0;
            }

            return $text + 0;
        }

        if (mb_strlen($text) > ($field['maxLength'] ?? ($type === 'textarea' ? 5000 : 500))) {
            $this->errors[$path] = "{$label} is too long.";
        }

        $valid = $text === '' || match ($type) {
            'select' => array_key_exists($text, $field['options']),
            'icon' => in_array($text, config('site.icons'), true),
            'color' => (bool) preg_match('/^#[0-9a-f]{6}$/i', $text),
            'email' => filter_var($text, FILTER_VALIDATE_EMAIL) !== false,
            'link' => self::safeLink($text),
            'image' => (bool) preg_match('#^(/(uploads|images)/[\w\-./]+|https://\S+)$#', $text) && ! str_contains($text, '..'),
            default => ! isset($field['pattern']) || preg_match($field['pattern'], $text),
        };

        if (! $valid) {
            $this->errors[$path] = "{$label} is not in an accepted format.";
        }

        return $text;
    }

    /** Blocks javascript: and similar; allows site paths, web, mail and phone. */
    public static function safeLink(string $value): bool
    {
        return (bool) preg_match('#^(/(?![/\\\\])\S*|https?://\S+|mailto:\S+@\S+|tel:\+?[\d ]+)$#i', $value);
    }
}
