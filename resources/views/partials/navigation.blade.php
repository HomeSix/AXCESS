{{-- Navigation shown in the ink rail. Index numbers are a navigation aid, not decoration. --}}
<x-nav-item :href="route('dashboard')" :active="request()->routeIs('dashboard')" icon="home" index="01">Today</x-nav-item>

@if (Route::has('schedule.index'))
    <x-nav-item :href="route('schedule.index')" :active="request()->routeIs('schedule.*')" icon="calendar" index="02">Schedule</x-nav-item>
@endif

@if (Route::has('leave.index'))
    <x-nav-item :href="route('leave.index')" :active="request()->routeIs('leave.*')" icon="leave" index="03">Leave</x-nav-item>
@endif

@if (Route::has('standby.index') && auth()->user()?->canManage())
    <x-nav-item :href="route('standby.index')" :active="request()->routeIs('standby.*')" icon="clock" index="04">Standby</x-nav-item>
@endif

@if (Route::has('staff.index') && auth()->user()?->canManage())
    <x-nav-item :href="route('staff.index')" :active="request()->routeIs('staff.*')" icon="users" index="05">Staff</x-nav-item>
@endif

@if (Route::has('reports.index'))
    <x-nav-item :href="route('reports.index')" :active="request()->routeIs('reports.*')" icon="chart" index="06">Reports</x-nav-item>
@endif

@if (Route::has('settings.index') && auth()->user()?->isAdmin())
    <x-nav-item :href="route('settings.index')" :active="request()->routeIs('settings.*')" icon="settings" index="07">Settings</x-nav-item>
@endif

@if (Route::has('audit.index') && auth()->user()?->isAdmin())
    <x-nav-item :href="route('audit.index')" :active="request()->routeIs('audit.*')" icon="list" index="08">Audit log</x-nav-item>
@endif

<x-nav-item :href="route('password.edit')" :active="request()->routeIs('password.*')" icon="lock" index="09">Password</x-nav-item>

<x-nav-item :href="route('help')" :active="request()->routeIs('help')" icon="help" index="10">Help</x-nav-item>
