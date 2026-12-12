@extends('layout')
@section('title', $company->name.' · Multitena')
@section('page-css', 'companies-dashboard')
@section('content')
@php($show = fn (string $item) => \App\Support\MenuPreferences::visible(auth()->user(), $item))
<div class="minimal-home compact-dashboard">
    <header class="minimal-page-head">
        <div><p class="eyebrow">{{ $company->name }} <span class="head-divider">/</span> {{ $branch->name }}</p><h1><span class="dashboard-desktop-title">{{ __('Inicio') }}</span><span class="dashboard-mobile-title">{{ __('Buen día, equipo :company', ['company' => preg_replace('/\s*\(DEMO\)$/i', '', $company->name)]) }}</span></h1><p class="dashboard-mobile-subtitle">{{ __('Tu espacio de trabajo') }}</p></div>
        @if($show('opportunities') || $show('contacts'))<div class="head-actions">@if($show('opportunities'))<a class="button button-ghost" href="{{ route('opportunities.index') }}">{{ __('Ver oportunidades') }}</a>@endif @if($show('contacts'))<a class="button button-primary" href="{{ route('contacts.create') }}"><svg class="icon" aria-hidden="true"><use href="#icon-plus"/></svg>{{ __('Nuevo contacto') }}</a>@endif</div>@endif
    </header>
    <section class="quiet-metrics" aria-label="{{ __('Resumen') }}">
        <a href="{{ route('contacts.index') }}"><strong>{{ $contactCount }}</strong><span>{{ $contactCount === 1 ? __('Contacto') : __('Contactos') }}</span></a>
        <a href="{{ route('opportunities.index') }}"><strong>{{ $opportunityCount }}</strong><span>{{ $opportunityCount === 1 ? __('Oportunidad') : __('Oportunidades') }}</span></a>
        <div><strong>{{ number_format($wonAmount / 100, 2) }}</strong><span>{{ __('Ganado') }} · {{ $company->currency }}</span></div>
        @if($isCompanyAdmin)<a href="{{ route('branches.index') }}"><strong>{{ $company->branches->count() }}</strong><span>{{ $company->branches->count() === 1 ? __('Sucursal') : __('Sucursales') }}</span></a>@endif
    </section>
    <div class="dashboard-columns">
        <div class="dashboard-links-column">
            @unless($show('notifications') || $show('contacts') || $show('opportunities') || $show('credentials') || $show('templates') || ($isCompanyAdmin && ($show('team') || $show('workforce') || $show('branches'))))<div class="empty-state">{{ __('Tu menú está vacío.') }} <a href="{{ route('account.menu.edit') }}">{{ __('Elegir secciones') }}</a></div>@endunless
            @if($show('contacts') || $show('opportunities') || $show('credentials'))<section class="work-section" aria-labelledby="work-title">
                <div class="list-heading"><h2 id="work-title">{{ __('Áreas de trabajo') }}</h2></div>
                <div class="minimal-link-list">
                    @if($show('contacts'))<a href="{{ route('contacts.index') }}"><svg class="icon" aria-hidden="true"><use href="#icon-users"/></svg><strong>{{ __('Contactos') }}</strong><span>{{ __('Personas y seguimiento') }}</span><b aria-hidden="true">→</b></a>@endif
                    @if($show('opportunities'))<a href="{{ route('opportunities.index') }}"><svg class="icon" aria-hidden="true"><use href="#icon-briefcase"/></svg><strong>{{ __('Oportunidades') }}</strong><span>{{ __('Negocios y etapas') }}</span><b aria-hidden="true">→</b></a>@endif
                    @if($show('credentials'))<a href="{{ route('credentials.index') }}"><svg class="icon" aria-hidden="true"><use href="#icon-key"/></svg><strong>{{ __('Credenciales') }}</strong><span>{{ __('Accesos propios y compartidos') }}</span><b aria-hidden="true">→</b></a>@endif
                </div>
            </section>
            @endif
            @if($isCompanyAdmin && ($show('team') || $show('workforce') || $show('branches')))
            <section class="work-section" aria-labelledby="company-title">
                <div class="list-heading"><h2 id="company-title">{{ __('Administración') }}</h2></div>
                <div class="minimal-link-list">
                    @if($show('team'))<a href="{{ route('team.index') }}"><svg class="icon" aria-hidden="true"><use href="#icon-users"/></svg><strong>{{ __('Usuarios') }}</strong><span>{{ __('Administradores de la empresa') }}</span><b aria-hidden="true">→</b></a>@endif
                    @if($show('workforce'))<a href="{{ route('workforce.index') }}"><svg class="icon" aria-hidden="true"><use href="#icon-shield"/></svg><strong>{{ __('Empleados') }}</strong><span>{{ __('Solicitudes y acceso') }}</span><b aria-hidden="true">→</b></a>@endif
                    @if($show('branches'))<a href="{{ route('branches.index') }}"><svg class="icon" aria-hidden="true"><use href="#icon-building"/></svg><strong>{{ __('Sucursales') }}</strong><span>{{ __('Sedes y responsables') }}</span><b aria-hidden="true">→</b></a>@endif
                    @if($show('workforce'))<a href="{{ route('workforce.settings.edit') }}"><svg class="icon" aria-hidden="true"><use href="#icon-settings"/></svg><strong>{{ __('Acceso') }}</strong><span>{{ __('Código de empresa:') }} {{ $company->code }}</span><b aria-hidden="true">→</b></a>@endif
                </div>
            </section>
            @endif
        </div>
        @if($isCompanyAdmin)
        <section class="work-section dashboard-activity" aria-labelledby="recent-activity-title">
            <div class="list-heading"><h2 id="recent-activity-title">{{ __('Actividad reciente') }}</h2><a href="{{ route('activity.index') }}">{{ __('Ver toda la actividad') }} →</a></div>
            @include('activity.table', ['activity' => $recentActivity])
        </section>
        @endif
    </div>
</div>
@endsection
