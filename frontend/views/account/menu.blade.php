@extends('layout')
@section('title', __('Personalizar menú'))
@section('page-css', 'account-menu')
@section('content')
@php
    $labels = [
        'shared_credentials' => __('Compartidas conmigo'), 'create_company' => __('Crear empresa'),
        'register_employee' => __('Registrar empleados'), 'notifications' => __('Notificaciones'),
        'contacts' => __('Contactos'), 'opportunities' => __('Oportunidades'),
        'credentials' => __('Credenciales'), 'templates' => __('Plantillas'),
        'branches' => __('Sucursales'), 'team' => __('Usuarios'), 'workforce' => __('Personal y acceso'),
    ];
    $selected = old('sections', auth()->user()->menu_preferences ?? $allowed);
@endphp
<div class="minimal-home compact-settings">
    <header class="minimal-page-head"><div><p class="eyebrow">{{ __('Mi cuenta') }}</p><h1>{{ __('Personalizar menú') }}</h1><p class="intro">{{ __('Elegí las secciones que querés ver. Inicio y Mi cuenta siempre estarán disponibles.') }}</p></div></header>
    @if($errors->any())<div class="notice notice-error" role="alert">{{ $errors->first() }}</div>@endif
    <form method="post" action="{{ route('account.menu.update') }}" class="settings-form">
        @csrf @method('PUT')
        <div class="menu-choices">
            @foreach($allowed as $section)
                <label class="menu-choice"><span>{{ $labels[$section] }}</span><input type="checkbox" name="sections[]" value="{{ $section }}" @checked(in_array($section, $selected, true))></label>
            @endforeach
        </div>
        <div class="settings-actions"><button class="button button-primary" type="submit">{{ __('Guardar menú') }}</button><a class="button button-ghost" href="{{ route('dashboard') }}">{{ __('Volver a inicio') }}</a></div>
    </form>
</div>
@endsection
