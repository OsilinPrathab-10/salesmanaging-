<aside class="tc-sidebar" id="workspace-navigation">
    <a class="tc-brand" href="{{ route('admin.dashboard') }}">
        <span class="tc-brand-mark" aria-hidden="true"><i></i><i></i><i></i></span>
        <span>{{ config('app.name') }}</span>
    </a>
    <button type="button" class="tc-navigation-close" data-navigation-close aria-label="Close navigation">
        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
    </button>
    <nav aria-label="Workspace navigation">
        <ul class="tc-navigation-list">
            <!-- Dashboard -->
            <li class="tc-nav-item">
                <a class="tc-nav-link" href="{{ route('admin.dashboard') }}">
                    <svg class="tc-nav-icon" aria-hidden="true">
                        <use href="{{ asset('assets/svg/icon-sprite.svg#stroke-home') }}"></use>
                    </svg>
                    <span>Overview</span></a>
            </li>

            <!-- Lead Management -->
            @can('leads.view')
            <li class="tc-nav-item">
                <details class="tc-nav-group">
                    <summary>
                    <svg class="tc-nav-icon" aria-hidden="true">
                        <use href="{{ asset('assets/svg/icon-sprite.svg#stroke-user') }}"></use>
                    </svg>
                    <span>Leads</span><i class="fa-solid fa-chevron-down tc-nav-chevron" aria-hidden="true"></i></summary>
                    <ul>
                    <li><a href="{{ route('admin.leads.index') }}">All Leads</a></li>
                    <li><a href="{{ route('admin.leads.overdue') }}">Overdue Leads</a></li>
                    <li><a href="{{ route('admin.leads.unattended') }}">Unassigned Leads</a></li>
                    <li><a href="{{ route('admin.call-records.index') }}">Call Records</a></li>
                    @can('customers.view')
                    <li><a href="{{ route('admin.customers.index') }}">Customers</a></li>
                    @endcan
                    @can('leads.create')
                    <li><a href="javascript:void(0)" class="create-lead-btn">Add New Lead</a></li>
                    @endcan
                </ul>
                </details>
            </li>
            @endcan

            <!-- Users & Teams -->
            @can('users.view')
            <li class="tc-nav-item">
                <details class="tc-nav-group">
                    <summary>
                    <svg class="tc-nav-icon" aria-hidden="true">
                        <use href="{{ asset('assets/svg/icon-sprite.svg#stroke-user') }}"></use>
                    </svg>
                    <span>Users & Teams</span><i class="fa-solid fa-chevron-down tc-nav-chevron" aria-hidden="true"></i></summary>
                    <ul>
                    <li><a href="{{ route('admin.users.index') }}">User Management</a></li>
                    <li><a href="{{ route('admin.marketing-teams.index') }}">Marketing Teams</a></li>
                    <li><a href="{{ route('admin.teams.index') }}">Teams Overview</a></li>
                    <li><a href="{{ route('admin.targets.index') }}">Sales Targets</a></li>
                    <li><a href="{{ route('admin.users.performance') }}">Performance</a></li>
                    <li><a href="{{ route('admin.sales-activities.index') }}">Sales Watch</a></li>
                    @can('live_mic.access')
                    <li><a href="{{ route('admin.live-mic.index') }}">Realtime Service</a></li>
                    @endcan
                    @can('users.create')
                    <li><a href="javascript:void(0)" class="create-user-btn">Add User</a></li>
                    @endcan
                </ul>
                </details>
            </li>
            @endcan

            <!-- Campaigns -->
            @can('campaigns.view')
            <li class="tc-nav-item">
                <details class="tc-nav-group">
                    <summary>
                    <svg class="tc-nav-icon" aria-hidden="true">
                        <use href="{{ asset('assets/svg/icon-sprite.svg#stroke-charts') }}"></use>
                    </svg>
                    <span>Campaigns</span><i class="fa-solid fa-chevron-down tc-nav-chevron" aria-hidden="true"></i></summary>
                    <ul>
                    <li><a href="{{ route('admin.campaigns.index') }}">All Campaigns</a></li>
                    @can('settings.view')
                    <li><a href="{{ route('admin.sla.configurations.index') }}">SLA Configuration</a></li>
                    <li><a href="{{ route('admin.sla.stage.index') }}">Stage SLA Config</a></li>
                    <li><a href="{{ route('admin.sla.stage.notifications') }}">SLA Alerts</a></li>
                    @endcan
                    @can('campaigns.create')
                    <li><a href="javascript:void(0)" class="create-campaign-btn">Add Campaign</a></li>
                    @endcan
                </ul>
                </details>
            </li>
            @endcan

            <!-- Revenue Management -->
            @can('reports.view')
            <li class="tc-nav-item">
                <a class="tc-nav-link"
                    href="{{ route('admin.revenues.index') }}">
                    <svg class="tc-nav-icon" aria-hidden="true">
                        <use href="{{ asset('assets/svg/icon-sprite.svg#stroke-charts') }}"></use>
                    </svg>
                    <span>Revenue</span></a>
            </li>
            @endcan

            <!-- Lead Options -->
            @if(auth()->user()->can('settings.view') || auth()->user()->can('filters.view'))
            <li class="tc-nav-item">
                <details class="tc-nav-group">
                    <summary>
                    <svg class="tc-nav-icon" aria-hidden="true">
                        <use href="{{ asset('assets/svg/icon-sprite.svg#stroke-widget') }}"></use>
                    </svg>
                    <span>Lead Options</span><i class="fa-solid fa-chevron-down tc-nav-chevron" aria-hidden="true"></i></summary>
                    <ul>
                    @can('filters.view')
                    <li><a href="{{ route('admin.filters.index') }}">Lead Filters</a></li>
                    @endcan
                    @can('settings.view')
                    <li><a href="{{ route('admin.languages.index') }}">Languages</a></li>
                    <li><a href="{{ route('admin.products.index') }}">Products</a></li>
                    <li><a href="{{ route('admin.lead-statuses.index') }}">Lead Statuses</a></li>
                    @endcan
                </ul>
                </details>
            </li>
            @endif

            <!-- Activities & Audit -->
            @can('users.view')
            <li class="tc-nav-item">
                <a class="tc-nav-link"
                    href="{{ route('admin.activities.index') }}">
                    <svg class="tc-nav-icon" aria-hidden="true">
                        <use href="{{ asset('assets/svg/icon-sprite.svg#stroke-task') }}"></use>
                    </svg>
                    <span>Activities & Audit</span></a>
            </li>
            @endcan

            <!-- Reports & Analytics -->
            @can('reports.view')
            <li class="tc-nav-item">
                <details class="tc-nav-group">
                    <summary>
                    <svg class="tc-nav-icon" aria-hidden="true">
                        <use href="{{ asset('assets/svg/icon-sprite.svg#stroke-charts') }}"></use>
                    </svg>
                    <span>Reports & Analytics</span><i class="fa-solid fa-chevron-down tc-nav-chevron" aria-hidden="true"></i></summary>
                    <ul>
                    <li><a href="{{ route('admin.reports.lead-source') }}">Lead Source Performance</a></li>
                    <li><a href="{{ route('admin.reports.campaign-roi') }}">Campaign ROI</a></li>
                    <li><a href="{{ route('admin.reports.conversion-funnel') }}">Conversion Funnel</a></li>
                    <li><a href="{{ route('admin.reports.sales-performance') }}">Sales Performance</a></li>
                    <li><a href="{{ route('admin.reports.user-status') }}">User-wise Status</a></li>
                    <li><a href="{{ route('admin.reports.follow-up-efficiency') }}">Follow-up
                            Efficiency</a></li>
                    <li><a href="{{ route('admin.reports.call-log') }}">User-wise Call Logs</a></li>
                    <li><a href="{{ route('admin.reports.call-log-analysis') }}">Hourly Call Analysis</a></li>
                    <li><a href="{{ route('admin.reports.lead-aging') }}">Lead Aging Report</a></li>
                    <li><a href="{{ route('admin.reports.settings') }}">Report Settings</a></li>
                </ul>
                </details>
            </li>
            @endcan

            <!-- Settings -->
            @can('settings.view')
            <li class="tc-nav-item">
                <details class="tc-nav-group">
                    <summary>
                    <svg class="tc-nav-icon" aria-hidden="true">
                        <use href="{{ asset('assets/svg/icon-sprite.svg#stroke-learning') }}"></use>
                    </svg>
                    <span>Settings</span><i class="fa-solid fa-chevron-down tc-nav-chevron" aria-hidden="true"></i></summary>
                    <ul>
                    <li><a href="{{ route('admin.app-settings.index') }}">App Settings</a></li>
                    <li><a href="{{ route('admin.meta-credentials.index') }}">Meta Credentials</a></li>
                    @can('roles.view')
                    <li><a href="{{ route('admin.roles.index') }}">Roles & Permissions</a></li>
                    @endcan
                    <li><a href="{{ route('admin.policy-pages.index') }}">Policy Pages</a></li>
                </ul>
                </details>
            </li>
            @endcan

            <!-- Maintenance -->
            <li class="tc-nav-item">
                <details class="tc-nav-group">
                    <summary>
                    <svg class="tc-nav-icon" aria-hidden="true">
                        <use href="{{ asset('assets/svg/icon-sprite.svg#stroke-knowledgebase') }}"></use>
                    </svg>
                    <span>Maintenance</span><i class="fa-solid fa-chevron-down tc-nav-chevron" aria-hidden="true"></i></summary>
                    <ul>
                    <li>
                        <a href="javascript:void(0)" class="clear-cache-btn">
                            <span>Clear Cache</span>
                        </a>
                    </li>
                </ul>
                </details>
            </li>
        </ul>
    </nav>
</aside>
<button type="button" class="tc-sidebar-backdrop" data-navigation-close aria-label="Close navigation" tabindex="-1" hidden></button>
