@php $u = auth()->user(); @endphp
<nav class="bp-admin-subnav" aria-label="Admin Console Navigation">
    @if($u?->isAdmin())
        <a href="{{ route('admin.index') }}" class="bp-admin-pill {{ request()->routeIs('admin.index') || request()->routeIs('admin.users.*') ? 'active' : '' }}">Users &amp; Roles</a>
    @endif
    <a href="{{ route('admin.tickets') }}" class="bp-admin-pill {{ request()->routeIs('admin.tickets*') ? 'active' : '' }}">Support Desk</a>
    <a href="{{ route('admin.inquiries') }}" class="bp-admin-pill {{ request()->routeIs('admin.inquiries*') ? 'active' : '' }}">Inquiries CRM</a>
    <a href="{{ route('admin.feedback') }}" class="bp-admin-pill {{ request()->routeIs('admin.feedback*') ? 'active' : '' }}">Feedback</a>
    <a href="{{ route('admin.coupons') }}" class="bp-admin-pill {{ request()->routeIs('admin.coupons*') ? 'active' : '' }}">Promo Coupons</a>
    <a href="{{ route('admin.announcements') }}" class="bp-admin-pill {{ request()->routeIs('admin.announcements*') ? 'active' : '' }}">Announcements</a>
    <a href="{{ route('admin.content') }}" class="bp-admin-pill {{ request()->routeIs('admin.content*') ? 'active' : '' }}">Help CMS</a>
    @if($u?->isAdmin())
        <a href="{{ route('admin.deletions') }}" class="bp-admin-pill {{ request()->routeIs('admin.deletions*') ? 'active' : '' }}">Deletions</a>
        <a href="{{ route('admin.audit-logs') }}" class="bp-admin-pill {{ request()->routeIs('admin.audit-logs*') ? 'active' : '' }}">Audit Logs</a>
        <a href="{{ route('admin.settings') }}" class="bp-admin-pill {{ request()->routeIs('admin.settings*') ? 'active' : '' }}">Settings &amp; Backups</a>
    @endif
</nav>
