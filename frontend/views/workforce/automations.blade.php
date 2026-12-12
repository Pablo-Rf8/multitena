@extends('layout')
@section('title', __('Automatizaciones'))
@section('page-css', 'workforce-settings')
@section('content')
<section class="panel">
    <p class="eyebrow">{{ __('Equipo') }}</p>
    <h1>{{ __('Automatizaciones') }}</h1>
    <p class="intro">{{ __('Elegí qué avisos se generan y qué administradores reciben correo.') }}</p>
    @include('workforce._nav')
    @if($errors->any())<div class="notice notice-error" role="alert">{{ $errors->first() }}</div>@endif
    <form method="post" action="{{ route('workforce.automations.update') }}" class="settings-form">
        @csrf @method('PUT')
        <div class="settings-fields">
            <label class="settings-field"><span>{{ __('Avisos automáticos') }}</span><small>{{ __('Controla los avisos del panel, push y correo. Las aprobaciones siguen requiriendo permisos.') }}</small><select name="automatic_notifications_enabled"><option value="1" @selected(old('automatic_notifications_enabled', $settings->automatic_notifications_enabled))>{{ __('Activados') }}</option><option value="0" @selected(!old('automatic_notifications_enabled', $settings->automatic_notifications_enabled))>{{ __('Desactivados') }}</option></select></label>
            <label class="settings-field"><span>{{ __('Correo automático') }}</span><small>{{ __('Requiere SMTP y un trabajador de colas configurados.') }}</small><select name="notification_email_enabled"><option value="0" @selected(!old('notification_email_enabled', $settings->notification_email_enabled))>{{ __('Desactivado') }}</option><option value="1" @selected(old('notification_email_enabled', $settings->notification_email_enabled))>{{ __('Activado') }}</option></select></label>
        </div>
        <fieldset class="plain-fieldset"><legend>{{ __('Eventos') }}</legend><p class="muted">{{ __('Solo se enviarán avisos por los eventos seleccionados.') }}</p>
            <div class="choice-list">@foreach($events as $key => $label)<label class="choice-row"><input type="checkbox" name="notification_events[]" value="{{ $key }}" @checked(in_array($key, old('notification_events', $settings->notification_events ?? array_keys($events)), true))><span>{{ __($label) }}</span></label>@endforeach</div>
        </fieldset>
        <fieldset class="plain-fieldset"><legend>{{ __('Destinatarios de correo') }}</legend><p class="muted">{{ __('Solo administradores activos de esta empresa. No se envían contraseñas ni enlaces de aprobación.') }}</p>
            <div class="choice-list">@forelse($admins as $admin)<label class="choice-row"><input type="checkbox" name="notification_email_recipients[]" value="{{ $admin->email }}" @checked(in_array($admin->email, old('notification_email_recipients', $settings->notification_email_recipients ?? []), true))><span><strong>{{ $admin->name }}</strong><small>{{ $admin->email }}</small></span></label>@empty<p class="muted">{{ __('No hay administradores activos.') }}</p>@endforelse</div>
        </fieldset>
        <div class="settings-actions"><button class="button button-primary" type="submit">{{ __('Guardar automatizaciones') }}</button></div>
    </form>
</section>
@endsection
