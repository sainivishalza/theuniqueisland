<x-wizard :island="$island" :step="$step" :steps="$steps">
    <input name="tagline" value="{{ old('tagline', $island->getTranslation('tagline', 'en')) }}" placeholder="{{ __('One-line tagline') }}" class="field">
    <div x-data="{ text: @js(old('description', $island->getTranslation('description', 'en'))), tpl() { this.text = `Welcome to {{ addslashes($island->getTranslation('title', 'en')) }}, a ${'{{ $island->island_type }}'} island of about {{ $island->area_ha }} hectares near {{ addslashes($island->nearest_city ?? 'the mainland') }}.\n\nThe setting: describe the beaches, vegetation and views.\nAccess: how guests or owners reach the island and how long it takes.\nFacilities: power, water, buildings and staff.\nOwnership: the exact title type and what documents are available.`; } }">
        <div class="mb-1 flex items-center justify-between"><label for="description" class="text-sm font-semibold">{{ __('Description (100+ characters)') }}</label><button type="button" class="inline-flex min-h-11 items-center text-xs underline" @click="tpl()">{{ __('Insert template text') }}</button></div>
        <textarea id="description" name="description" x-model="text" rows="12" required minlength="100" class="field"></textarea>
    </div>
    <textarea name="rules" rows="3" placeholder="{{ __('House rules (rent)') }}" class="field">{{ old('rules', $island->rules) }}</textarea>
    <textarea name="guest_info" rows="4" maxlength="3000" placeholder="{{ __('Before you go (rent): supplies to bring, how transfers work, nearest clinic, emergency contacts') }}" class="field">{{ old('guest_info', $island->guest_info) }}</textarea>
    <textarea name="cancellation_policy" rows="3" placeholder="{{ __('Cancellation policy (rent)') }}" class="field">{{ old('cancellation_policy', $island->cancellation_policy) }}</textarea>
</x-wizard>
