<ul class="vv2-ifs">
    <template x-for="scenario in scenarios" x-bind:key="scenario.id">
        <li x-bind:class="{ 'is-current': {{ $current }} }">
            <strong x-text="scenario.title"></strong>
            <span x-text="scenario.when"></span>
            <dl>
                <div><dt>{{ $payback }}</dt><dd x-text="scenario.payback"></dd></div>
                <div><dt>{{ $words['left'] }}</dt><dd x-text="scenario.left"></dd></div>
            </dl>
        </li>
    </template>
</ul>
