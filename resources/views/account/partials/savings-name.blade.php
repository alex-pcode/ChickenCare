{{-- The savings page is named after the goal, so saving the goal also renames it in both menus --}}
<span id="sidebar-savings-name" hx-swap-oob="true">{{ $user->savingsPageName() }}</span>
<span id="dock-savings-name" hx-swap-oob="true">{{ $user->savingsPageName() }}</span>
