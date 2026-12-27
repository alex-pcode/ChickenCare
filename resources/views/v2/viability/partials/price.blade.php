<div class="vv2-price">
    <span class="vv2-money"><span aria-hidden="true">$</span><input type="number" id="egg-price" min="0" step="0.01" inputmode="decimal" aria-labelledby="vv2-ask-price"
        x-model.number="eggPrice" x-on:keydown.enter.prevent="next()"
        x-effect="const cents = (Number(eggPrice) || 0).toFixed(2); if (document.activeElement !== $el) $el.value = cents"></span>
    <input type="range" class="vv2-slider" min="0.05" max="1" step="0.05" aria-labelledby="vv2-ask-price"
        x-model.number="eggPrice" x-bind:style="`--fill:${priceFill}`" x-bind:aria-valuetext="exact(eggPrice || 0)">
</div>
