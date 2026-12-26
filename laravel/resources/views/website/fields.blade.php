{{-- Renders schema fields. $fields, $values, $prefix (input name), $depth --}}
@foreach($fields as $name => $field)
    @php
        $inputName = "{$prefix}[{$name}]";
        $id = 'c'.substr(md5($inputName), 0, 12);
        $value = $values[$name] ?? null;
        $errorKey = str_replace(['[', ']'], ['.', ''], $inputName);
        $type = $field['type'];
    @endphp

    @if($type === 'group')
        <fieldset class="group-box">
            <legend>{{ $field['label'] }}</legend>
            @include('website.fields', ['fields' => $field['fields'], 'values' => is_array($value) ? $value : [], 'prefix' => $inputName, 'depth' => $depth])
        </fieldset>
    @elseif($type === 'list')
        @php $items = is_array($value) ? array_values($value) : []; $token = "__i{$depth}__"; @endphp
        <div class="repeater" data-repeater data-token="{{ $token }}">
            <div class="repeater-head"><h3>{{ $field['label'] }} <span class="badge" data-count>{{ count($items) }}</span></h3></div>
            @error($errorKey)<div class="err">{{ $message }}</div>@enderror
            <div data-items>
                @foreach($items as $i => $item)
                    @include('website.item', ['field' => $field, 'item' => $item, 'prefix' => "{$inputName}[{$i}]", 'depth' => $depth, 'open' => false])
                @endforeach
            </div>
            <template>
                @include('website.item', ['field' => $field, 'item' => ['published' => true, 'enabled' => true, 'visible' => true], 'prefix' => "{$inputName}[{$token}]", 'depth' => $depth, 'open' => true])
            </template>
            <button type="button" class="btn alt" data-add>+ Add {{ $field['item'] }}</button>
        </div>
    @elseif($type === 'toggle')
        <div class="field">
            <input type="hidden" name="{{ $inputName }}" value="0">
            <label class="switch"><input type="checkbox" name="{{ $inputName }}" value="1" @checked(filter_var($value, FILTER_VALIDATE_BOOL))><span aria-hidden="true"></span>{{ $field['label'] }}</label>
        </div>
    @else
        <div class="field @if(in_array($type, ['textarea', 'strings', 'image'])) wide @endif">
            <label for="{{ $id }}">{{ $field['label'] }}@if($field['required'] ?? false) <em>*</em>@endif</label>
            @if($type === 'textarea' || $type === 'strings')
                <textarea id="{{ $id }}" name="{{ $inputName }}" rows="{{ $type === 'strings' ? 4 : 3 }}" @required($field['required'] ?? false)>{{ is_array($value) ? implode("\n", $value) : $value }}</textarea>
            @elseif($type === 'select' || $type === 'icon')
                <select id="{{ $id }}" name="{{ $inputName }}">
                    @foreach($type === 'icon' ? array_combine(config('site.icons'), config('site.icons')) : $field['options'] as $option => $text)
                        <option value="{{ $option }}" @selected((string) $value === (string) $option)>{{ $text }}</option>
                    @endforeach
                </select>
            @elseif($type === 'image')
                <div class="image-field" data-image>
                    <img src="{{ $value }}" alt="" @if(! $value) hidden @endif>
                    <div>
                        <input id="{{ $id }}" type="text" name="{{ $inputName }}" value="{{ $value }}" placeholder="No picture">
                        <div class="row">
                            <label class="btn alt upload">Upload picture<input type="file" accept="image/png,image/jpeg,image/webp" data-upload></label>
                            <button type="button" class="btn alt" data-clear>Remove</button>
                            <span class="muted" role="status" data-upload-status></span>
                        </div>
                    </div>
                </div>
            @else
                <input id="{{ $id }}" type="{{ $type === 'number' ? 'number' : ($type === 'email' ? 'email' : 'text') }}" name="{{ $inputName }}" value="{{ $value }}"
                    @if($type === 'number') step="any" @endif @if($type === 'slug') placeholder="Filled in automatically" @endif @if($type === 'color') placeholder="#1b51ef" @endif
                    @required($field['required'] ?? false)>
            @endif
            @if(isset($field['help']))<div class="hint">{{ $field['help'] }}</div>@endif
            @error($errorKey)<div class="err">{{ $message }}</div>@enderror
        </div>
    @endif
@endforeach
