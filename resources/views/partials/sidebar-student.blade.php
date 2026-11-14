<a href="{{ route('dashboard.mentorship.index') }}" class="{{ request()->routeIs('dashboard.mentorship.*') ? 'active' : '' }}">Find a Mentor</a>
<a href="{{ route('dashboard.internships.index') }}" class="{{ request()->routeIs('dashboard.internships.*') ? 'active' : '' }}">Internship Jobs</a>
<a href="{{ route('dashboard.profile.edit') }}" class="{{ request()->routeIs('dashboard.profile.*') ? 'active' : '' }}">My Profile</a>

