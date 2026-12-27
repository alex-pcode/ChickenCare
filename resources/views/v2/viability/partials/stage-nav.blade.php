<div class="vv2-nav" x-show="step !== 'result'">
    <p class="v2-sr" x-show="! finished" x-text="progressText"></p>
    <x-v2.button x-on:click="next()" x-bind:disabled="! showResults">
        <span x-text="finished || step === steps.at(-1) ? @js($words['show_result']) : @js($words['next'])">{{ $words['next'] }}</span>
    </x-v2.button>
    <button type="button" class="vv2-link" x-show="! finished && step !== steps[0]" x-cloak x-on:click="back()">{{ $words['back'] }}</button>
    <button type="button" class="vv2-link" x-show="! finished && step === steps[0]" x-bind:disabled="! showResults" x-on:click="go('result')">{{ $words['skip'] }}</button>
</div>

<h2 class="vv2-stage__title" id="vv2-ask-result" tabindex="-1" role="status" x-show="step === 'result'" x-cloak><span x-text="answer.before"></span><em x-text="answer.key"></em><span x-text="answer.after"></span></h2>
