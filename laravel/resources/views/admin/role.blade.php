@extends('layouts.app')
@section('title', $role->name)
@section('content')
@php $locked = ! $can('roles.manage') || auth()->user()->roles()->whereKey($role->id)->exists(); @endphp
<div class="head"><h1>Permissions: {{ $role->name }}</h1></div>
@if($locked)<div class="flash warn">Read only. Nobody can edit a role they hold.</div>@endif
<p class="muted">Nothing is allowed unless ticked. A scope limits which records the action applies to; not every scope has a meaning for every module, and one without a meaning grants nothing.</p>
<form class="card table" method="post" action="{{ route('roles.update', $role) }}">@csrf @method('put')
    <table><thead><tr><th>Permission</th>@foreach(config('access.scopes') as $label)<th>{{ $label }}</th>@endforeach</tr></thead><tbody>
    @foreach(config('access.permissions') as $module => $actions)
        @foreach($actions as $action)
            <tr><td>{{ ucfirst($module) }}: {{ $action }}</td>
            @foreach(array_keys(config('access.scopes')) as $scope)
                @php $key = "{$module}.{$action}|{$scope}"; @endphp
                <td><input type="checkbox" name="grants[]" value="{{ $key }}" aria-label="{{ $module }} {{ $action }} {{ $scope }}" @checked($granted->has($key)) @disabled($locked)></td>
            @endforeach
            </tr>
        @endforeach
    @endforeach
    </tbody></table>
    @unless($locked)<p><button class="btn">Save permissions</button></p>@endunless
</form>
@endsection
