@php
    $show = fn (string $item) => \App\Support\MenuPreferences::visible($viewer, $item);
    $canContacts = $show('contacts');
    $canOpportunities = $show('opportunities');
    $crmOpen = request()->routeIs('contacts.*') || request()->routeIs('opportunities.*');
    $vaultOpen = request()->routeIs('credentials.*') || request()->routeIs('credential-templates.*');
    $managementOpen = request()->routeIs('branches.*') || request()->routeIs('team.*') || request()->routeIs('branch-users.*') || request()->routeIs('workforce.*');
@endphp
<nav class="side-nav" aria-label="{{ __('Secciones') }}">
    <a href="{{ route('dashboard') }}" @class(['current' => request()->routeIs('dashboard')]) @if(request()->routeIs('dashboard')) aria-current="page" @endif><svg class="icon" aria-hidden="true"><use href="#icon-home"/></svg>{{ $viewer->role === 'super_admin' ? __('Empresas') : __('Inicio') }}</a>
    @if($viewer->role === 'super_admin')
        @if($show('shared_credentials'))<a href="{{ route('credentials.index') }}" @class(['current' => request()->routeIs('credentials.*')]) @if(request()->routeIs('credentials.*')) aria-current="page" @endif><svg class="icon" aria-hidden="true"><use href="#icon-key"/></svg>{{ __('Compartidas conmigo') }}</a>@endif
        @if($show('create_company') || $show('register_employee'))<details class="nav-disclosure" @if(request()->routeIs('companies.create') || request()->routeIs('employees.create')) open @endif>
            <summary><svg class="icon" aria-hidden="true"><use href="#icon-plus"/></svg>{{ __('Agregar') }}</summary>
            <div class="nav-children">
                @if($show('create_company'))<a href="{{ route('companies.create') }}" @class(['current' => request()->routeIs('companies.create')]) @if(request()->routeIs('companies.create')) aria-current="page" @endif><svg class="icon" aria-hidden="true"><use href="#icon-building"/></svg>{{ __('Nueva empresa') }}</a>@endif
                @if($show('register_employee'))<a href="{{ route('employees.create') }}" @class(['current' => request()->routeIs('employees.create')]) @if(request()->routeIs('employees.create')) aria-current="page" @endif><svg class="icon" aria-hidden="true"><use href="#icon-user"/></svg>{{ __('Registrar empleados') }}</a>@endif
            </div>
        </details>@endif
    @else
        @if($show('notifications'))<a href="{{ route('notifications.index') }}" @class(['current' => request()->routeIs('notifications.*')]) @if(request()->routeIs('notifications.*')) aria-current="page" @endif><svg class="icon" aria-hidden="true"><use href="#icon-bell"/></svg>{{ __('Notificaciones') }}</a>@endif
        @if($canContacts || $canOpportunities)
            <details class="nav-disclosure" @if($crmOpen) open @endif>
                <summary @class(['current' => $crmOpen])><svg class="icon" aria-hidden="true"><use href="#icon-briefcase"/></svg>CRM</summary>
                <div class="nav-children">
                    @if($canContacts)<a href="{{ route('contacts.index') }}" @class(['current' => request()->routeIs('contacts.*')]) @if(request()->routeIs('contacts.*')) aria-current="page" @endif><svg class="icon" aria-hidden="true"><use href="#icon-users"/></svg>{{ __('Contactos') }}</a>@endif
                    @if($canOpportunities)<a href="{{ route('opportunities.index') }}" @class(['current' => request()->routeIs('opportunities.*')]) @if(request()->routeIs('opportunities.*')) aria-current="page" @endif><svg class="icon" aria-hidden="true"><use href="#icon-briefcase"/></svg>{{ __('Oportunidades') }}</a>@endif
                </div>
            </details>
        @endif
        @if($show('credentials') || $show('templates'))<details class="nav-disclosure" @if($vaultOpen) open @endif>
            <summary @class(['current' => $vaultOpen])><svg class="icon" aria-hidden="true"><use href="#icon-key"/></svg>{{ __('Credenciales') }}</summary>
            <div class="nav-children">
                @if($show('credentials'))<a href="{{ route('credentials.index') }}" @class(['current' => request()->routeIs('credentials.*')]) @if(request()->routeIs('credentials.*')) aria-current="page" @endif><svg class="icon" aria-hidden="true"><use href="#icon-key"/></svg>{{ $viewer->role === 'employee' ? __('Compartidas conmigo') : __('Mis credenciales') }}</a>@endif
                @if($show('templates'))<a href="{{ route('credential-templates.index') }}" @class(['current' => request()->routeIs('credential-templates.*')]) @if(request()->routeIs('credential-templates.*')) aria-current="page" @endif><svg class="icon" aria-hidden="true"><use href="#icon-file"/></svg>{{ $viewer->role === 'employee' ? __('Plantillas compartidas') : __('Plantillas') }}</a>@endif
            </div>
        </details>@endif
        @if($viewer->role === 'company_admin' && ($show('branches') || $show('team') || $show('workforce')))
            <details class="nav-disclosure" @if($managementOpen) open @endif>
                <summary @class(['current' => $managementOpen])><svg class="icon" aria-hidden="true"><use href="#icon-settings"/></svg>{{ __('Administración') }}</summary>
                <div class="nav-children">
                    @if($show('branches'))<a href="{{ route('branches.index') }}" @class(['current' => request()->routeIs('branches.*')]) @if(request()->routeIs('branches.*')) aria-current="page" @endif><svg class="icon" aria-hidden="true"><use href="#icon-building"/></svg>{{ __('Sucursales') }}</a>@endif
                    @if($show('team'))<a href="{{ route('team.index') }}" @class(['current' => request()->routeIs('team.*') || request()->routeIs('branch-users.*')]) @if(request()->routeIs('team.*') || request()->routeIs('branch-users.*')) aria-current="page" @endif><svg class="icon" aria-hidden="true"><use href="#icon-users"/></svg>{{ __('Usuarios') }}</a>@endif
                    @if($show('workforce'))<a href="{{ route('workforce.index') }}" @class(['current' => request()->routeIs('workforce.*')]) @if(request()->routeIs('workforce.*')) aria-current="page" @endif><svg class="icon" aria-hidden="true"><use href="#icon-shield"/></svg>{{ __('Personal y acceso') }}</a>@endif
                </div>
            </details>
        @endif
    @endif
</nav>
