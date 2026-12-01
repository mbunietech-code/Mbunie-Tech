@props(['name', 'label', 'type' => 'text', 'options' => null, 'value' => null, 'blank' => null])
@php
    $key = rtrim($name, '[]');
    $id = $attributes->get('id', 'f-'.$key.'-'.substr(md5(uniqid('', true)), 0, 5));
    $current = old($key, $value);
    if ($current instanceof \DateTimeInterface) {
        $current = $current->format('Y-m-d');
    }
    $control = $attributes->except('id')->merge(['id' => $id, 'name' => $name]);
@endphp
<div class="field">
    <label for="{{ $id }}">{{ $label }}</label>
    @if($type === 'select')
        <select {{ $control }}>
            @if($blank !== null)<option value="">{{ $blank }}</option>@endif
            @foreach($options as $optionValue => $text)
                <option value="{{ $optionValue }}" @selected(is_array($current) ? in_array($optionValue, $current) : (string) $current === (string) $optionValue)>{{ $text }}</option>
            @endforeach
        </select>
    @elseif($type === 'textarea')
        <textarea {{ $control }}>{{ $current }}</textarea>
    @elseif(in_array($type, ['password', 'file']))
        <input type="{{ $type }}" {{ $control }}>
    @else
        <input type="{{ $type }}" value="{{ $current }}" {{ $control }}>
    @endif
    @error($key)<div class="err">{{ $message }}</div>@enderror
</div>
