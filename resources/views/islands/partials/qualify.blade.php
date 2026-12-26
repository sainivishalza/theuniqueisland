<details class="text-sm" @if (old('budget_band') || old('buyer_timeline') || old('funding')) open @endif><summary class="cursor-pointer py-3 font-medium">{{ __('Help the owner answer faster (optional)') }}</summary>
    <div class="mt-1 grid gap-2">
        @if ($phoneField ?? false)<x-field name="phone" :label="__('Phone (optional)')" type="tel" autocomplete="tel" :when="old('type') === 'buy'" />@endif
        <label class="block text-xs font-medium">{{ __('Your budget') }}<select name="budget_band" class="field mt-1"><option value="">{{ __('Rather not say') }}</option>@foreach (\App\Models\Enquiry::BUDGETS as $value => $label)<option value="{{ $value }}" @selected(old('budget_band') === $value)>{{ __($label) }}</option>@endforeach</select></label>
        <label class="block text-xs font-medium">{{ __('When would you like to buy?') }}<select name="buyer_timeline" class="field mt-1"><option value="">{{ __('Rather not say') }}</option>@foreach (\App\Models\Deal::TIMELINES as $value => $label)<option value="{{ $value }}" @selected(old('buyer_timeline') === $value)>{{ __($label) }}</option>@endforeach</select></label>
        <label class="block text-xs font-medium">{{ __('How would you pay?') }}<select name="funding" class="field mt-1"><option value="">{{ __('Rather not say') }}</option>@foreach (\App\Models\Enquiry::FUNDING as $value => $label)<option value="{{ $value }}" @selected(old('funding') === $value)>{{ __($label) }}</option>@endforeach</select></label>
        <p class="text-xs text-navy/70">{{ __('Only the owner and our team see this. Never send money or bank details to anyone before a lawyer has checked the title.') }}</p>
    </div>
</details>
