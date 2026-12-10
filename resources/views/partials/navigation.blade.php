{{--
    Navigation shown in the app shell.
    Items appear automatically once their named routes exist, so nothing links to a 404.
    Role-restricted items are wrapped in a role check.
--}}
<x-nav-item :href="route('dashboard')" :active="request()->routeIs('dashboard')" icon="home">Dashboard</x-nav-item>

@if (Route::has('schedule.index'))
    <x-nav-item :href="route('schedule.index')" :active="request()->routeIs('schedule.*')" icon="calendar">Schedule</x-nav-item>
@endif

@if (Route::has('leave.index'))
    <x-nav-item :href="route('leave.index')" :active="request()->routeIs('leave.*')" icon="leave">Leave</x-nav-item>
@endif

@if (Route::has('standby.index') && auth()->user()?->canManage())
    <x-nav-item :href="route('standby.index')" :active="request()->routeIs('standby.*')" icon="clock">Standby</x-nav-item>
@endif

@if (Route::has('staff.index') && auth()->user()?->canManage())
    <x-nav-item :href="route('staff.index')" :active="request()->routeIs('staff.*')" icon="users">Staff</x-nav-item>
@endif

@if (Route::has('reports.index'))
    <x-nav-item :href="route('reports.index')" :active="request()->routeIs('reports.*')" icon="chart">Reports</x-nav-item>
@endif

@if (Route::has('settings.index') && auth()->user()?->isAdmin())
    <x-nav-item :href="route('settings.index')" :active="request()->routeIs('settings.*')" icon="settings">Settings</x-nav-item>
@endif

@if (Route::has('audit.index') && auth()->user()?->isAdmin())
    <x-nav-item :href="route('audit.index')" :active="request()->routeIs('audit.*')" icon="list">Audit log</x-nav-item>
@endif
