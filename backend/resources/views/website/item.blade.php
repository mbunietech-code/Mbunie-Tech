@php $title = trim((string) ($item[$field['title']] ?? '')); @endphp
<details class="item" data-item @if($open) open @endif>
    <summary>
        <span class="item-title" data-title data-source="[{{ $field['title'] }}]" data-empty="New {{ $field['item'] }}">{{ $title !== '' ? $title : 'New '.$field['item'] }}</span>
        @if(array_key_exists('published', $field['fields']) && ! filter_var($item['published'] ?? false, FILTER_VALIDATE_BOOL))<span class="badge warn">Hidden</span>@endif
        <span class="item-tools">
            <button type="button" data-move="-1" aria-label="Move up">↑</button>
            <button type="button" data-move="1" aria-label="Move down">↓</button>
            <button type="button" data-remove aria-label="Remove">✕</button>
        </span>
    </summary>
    <div class="fields">
        @include('website.fields', ['fields' => $field['fields'], 'values' => $item, 'prefix' => $prefix, 'depth' => $depth + 1])
    </div>
</details>
