<div class="glass-card p-6 text-center">
    <div class="flex flex-col items-center gap-3">
        <span class="text-4xl" aria-hidden="true">🎯</span>
        <h3 class="text-lg font-semibold text-gray-900 dark:text-white"
            style="font-family: 'Fraunces', serif;">
            {{ __('eggs.set_goal.title') }}
        </h3>
        <p class="text-gray-600 dark:text-gray-400 text-sm max-w-md">
            {{ __('eggs.set_goal.description') }}
        </p>
        <a href="{{ route('app.account.index', ['tab' => 'farm']) }}"
           class="mt-2 inline-flex items-center justify-center
                  px-4 py-2 rounded-lg font-medium text-sm
                  bg-gradient-to-r from-blue-500 to-purple-600 text-white
                  hover:from-blue-600 hover:to-purple-700
                  transition-all duration-200">
            {{ __('eggs.set_goal.button') }}
        </a>
    </div>
</div>
