@if (request()->routeIs('admin.*'))
  @include('partials.sidebar-admin')
@elseif (request()->routeIs('batch-rep.*'))
  @include('partials.sidebar-batch-rep')
@elseif (auth()->user()?->isStudent() && !auth()->user()?->isAlumni())
  @include('partials.sidebar-student')
@else
  @include('partials.sidebar-alumni')
@endif
