@extends('layouts.app')

@section('title', __('ui_v2.import.title'))

@section('content')
@php
    $steps = ['export', 'upload', 'review'];
    // Said here in the reader's language, so the layout's English flash has to go
    $imported = session()->pull('success');
@endphp
<div class="iv2">
    <p class="v2-muted">{{ __('ui_v2.import.subtitle') }}</p>

    @if ($imported)
        <div class="iv2-done">
            <x-v2.banner>{{ __('ui_v2.import.success') }}</x-v2.banner>

            @if (session('import_counts'))
                <x-v2.figures>
                    @foreach (session('import_counts') as $key => $count)
                        <x-v2.figure :label="__('ui_v2.import.counts.'.$key)" :value="$count" format="number" />
                    @endforeach
                </x-v2.figures>
            @endif

            @if (session('import_errors'))
                <x-v2.card class="iv2-notes" :title="__('ui_v2.import.notes')">
                    <ul>
                        @foreach (session('import_errors') as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </x-v2.card>
            @endif
        </div>
    @endif

    @if ($errors->any())
        <x-v2.banner type="error">
            <div>{{ __('ui_v2.import.failed') }}</div>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-v2.banner>
    @endif

    <div class="iv2-columns">
        <x-v2.card class="iv2-upload" :title="__('ui_v2.import.upload.title')" :subtitle="__('ui_v2.import.upload.subtitle')">
            {{-- Not boosted: a boosted post is treated as htmx and the counts and notes are lost --}}
            <form action="{{ route('app.import.store') }}" method="POST" enctype="multipart/form-data" class="v2-form" hx-boost="false"
                x-data="{
                    fileName: null,
                    fileSize: null,
                    dragging: false,
                    submitting: false,
                    preview: null,
                    sections: @js(__('ui_v2.import.preview')),
                    pick(event) {
                        const file = event.target.files[0];
                        if (file) { this.read(file); }
                    },
                    drop(event) {
                        this.dragging = false;
                        const file = event.dataTransfer.files[0];
                        if (file && this.read(file)) {
                            const transfer = new DataTransfer();
                            transfer.items.add(file);
                            this.$refs.input.files = transfer.files;
                        }
                    },
                    read(file) {
                        if (! file.name.endsWith('.json')) {
                            alert(@js(__('ui_v2.import.not_json')));
                            return false;
                        }
                        this.fileName = file.name;
                        this.fileSize = file.size < 1024 ? file.size + ' B' : (file.size < 1048576 ? (file.size / 1024).toFixed(1) + ' KB' : (file.size / 1048576).toFixed(1) + ' MB');
                        this.preview = null;
                        const reader = new FileReader();
                        reader.onload = (event) => {
                            try {
                                const data = JSON.parse(event.target.result);
                                const items = Object.entries(this.sections)
                                    .map(([key, label]) => ({ key, label, count: key === 'flockProfile' ? (data[key] ? 1 : 0) : (Array.isArray(data[key]) ? data[key].length : 0) }))
                                    .filter((item) => item.count > 0);
                                this.preview = items.length > 0 ? items : null;
                            } catch {
                                this.preview = null;
                            }
                        };
                        reader.readAsText(file);
                        return true;
                    },
                    clear() {
                        this.fileName = null;
                        this.fileSize = null;
                        this.preview = null;
                        this.$refs.input.value = '';
                        this.$nextTick(() => this.$refs.input.focus());
                    },
                }"
                x-on:submit="submitting = true">
                @csrf

                <div class="iv2-drop"
                    x-bind:class="{ 'is-dragging': dragging, 'has-file': fileName }"
                    x-on:dragover.prevent="dragging = true"
                    x-on:dragleave.prevent="dragging = false"
                    x-on:drop.prevent="drop($event)">
                    <div class="iv2-drop__empty" x-show="!fileName">
                        <p>{{ __('ui_v2.import.upload.drag') }}</p>
                        <p class="v2-muted">{{ __('ui_v2.import.upload.or') }}</p>
                        <label class="v2-btn v2-btn--quiet v2-btn--small iv2-browse">
                            {{ __('ui_v2.import.upload.browse') }}
                            <input type="file" name="import_file" accept=".json" class="v2-sr" x-ref="input" x-on:change="pick($event)">
                        </label>
                    </div>
                    <div class="iv2-file" x-show="fileName" x-cloak>
                        <div>
                            <p class="iv2-file__name" x-text="fileName"></p>
                            <p class="v2-muted" x-text="fileSize"></p>
                        </div>
                        <x-v2.button variant="ghost" size="small" :icon="true" x-on:click="clear()" :aria-label="__('ui_v2.import.upload.remove')">&times;</x-v2.button>
                    </div>
                </div>

                <template x-if="preview">
                    <div class="iv2-preview">
                        <h3>{{ __('ui_v2.import.upload.preview') }}</h3>
                        <dl class="v2-figures">
                            <template x-for="item in preview" :key="item.key">
                                <div class="v2-figure">
                                    <dt class="v2-figure__label" x-text="item.label"></dt>
                                    <dd class="v2-figure__value" x-text="item.count"></dd>
                                </div>
                            </template>
                        </dl>
                    </div>
                </template>

                <p class="iv2-warning">{{ __('ui_v2.import.upload.warning') }}</p>

                <x-v2.button type="submit" class="iv2-submit" x-bind:disabled="!fileName || submitting" x-bind:aria-busy="submitting">
                    <span x-show="!submitting">{{ __('ui_v2.import.upload.submit') }}</span>
                    <span x-show="submitting" x-cloak>{{ __('ui_v2.import.upload.importing') }}</span>
                </x-v2.button>
            </form>
        </x-v2.card>

        <div class="iv2-help">
            <x-v2.card :title="__('ui_v2.import.how.title')" :subtitle="__('ui_v2.import.how.subtitle')">
                <ol class="iv2-steps">
                    @foreach ($steps as $step)
                        <li>
                            <h3>{{ __('ui_v2.import.how.steps.'.$step.'.title') }}</h3>
                            <p class="v2-muted">{{ __('ui_v2.import.how.steps.'.$step.'.text') }}</p>
                        </li>
                    @endforeach
                </ol>
            </x-v2.card>

            <x-v2.card :title="__('ui_v2.import.supported.title')" :subtitle="__('ui_v2.import.supported.subtitle')">
                <ul class="iv2-types">
                    @foreach (__('ui_v2.import.supported.items') as $item)
                        <li>
                            <strong>{{ $item['name'] }}</strong>
                            <span class="v2-muted">{{ $item['text'] }}</span>
                        </li>
                    @endforeach
                </ul>
            </x-v2.card>
        </div>
    </div>
</div>
@endsection
