{{--
    Default navigation shown in the app shell.
    Phase 2 will make these links role-aware; until then they are placeholders.
--}}
<x-nav-item :href="url('/')" :active="request()->is('/')" icon="home">Dashboard</x-nav-item>
<x-nav-item :href="url('/schedule')" :active="request()->is('schedule*')" icon="calendar">Schedule</x-nav-item>
<x-nav-item :href="url('/leave')" :active="request()->is('leave*')" icon="leave">Leave</x-nav-item>
<x-nav-item :href="url('/staff')" :active="request()->is('staff*')" icon="users">Staff</x-nav-item>
<x-nav-item :href="url('/reports')" :active="request()->is('reports*')" icon="chart">Reports</x-nav-item>
<x-nav-item :href="url('/settings')" :active="request()->is('settings*')" icon="settings">Settings</x-nav-item>
