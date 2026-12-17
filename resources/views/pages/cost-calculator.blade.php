<x-app-layout title="Island cost calculator" description="Work out what an island really costs in the first year and over five years, beyond the asking price.">
    <div class="mx-auto max-w-3xl px-4 py-10" x-data="{ price: {{ (float) request('price', 0) }}, legal: 0, tax: 0, agent: 0, survey: 0, upkeep: 0, insurance: 0, years: 5,
        get one() { return Number(this.price) * (1 + (Number(this.legal) + Number(this.tax) + Number(this.agent)) / 100) + Number(this.survey) + Number(this.upkeep) + Number(this.insurance); },
        get run() { return (Number(this.upkeep) + Number(this.insurance)) * Number(this.years); },
        get total() { return this.one - Number(this.upkeep) - Number(this.insurance) + this.run; },
        money(v) { return new Intl.NumberFormat('en', { maximumFractionDigits: 0 }).format(v || 0); } }">
        <h1 class="text-4xl font-bold">Island cost calculator</h1><div class="gold-rule mt-3"></div>
        <p class="mt-4 rounded-xl bg-gold/10 p-3 text-sm">The asking price is only part of the cost. We do not know the taxes and fees of your country: <strong>ask an independent local lawyer for the real figures</strong> and type them in. Nothing here is saved or sent anywhere.</p>
        <div class="mt-6 grid gap-3 sm:grid-cols-2">
            <label class="text-sm font-semibold">Asking price<input type="number" min="0" x-model="price" class="field mt-1"></label>
            <label class="text-sm font-semibold">Legal fees (% of price)<input type="number" min="0" step="any" x-model="legal" class="field mt-1"></label>
            <label class="text-sm font-semibold">Transfer tax and duties (% of price)<input type="number" min="0" step="any" x-model="tax" class="field mt-1"></label>
            <label class="text-sm font-semibold">Agent or finder fee (% of price)<input type="number" min="0" step="any" x-model="agent" class="field mt-1"></label>
            <label class="text-sm font-semibold">Survey and due diligence (one time)<input type="number" min="0" x-model="survey" class="field mt-1"></label>
            <label class="text-sm font-semibold">Upkeep per year (staff, boat, maintenance)<input type="number" min="0" x-model="upkeep" class="field mt-1"></label>
            <label class="text-sm font-semibold">Insurance per year<input type="number" min="0" x-model="insurance" class="field mt-1"></label>
            <label class="text-sm font-semibold">Years of running costs<input type="number" min="1" max="50" x-model="years" class="field mt-1"></label>
        </div>
        <dl class="mt-6 grid gap-3 sm:grid-cols-2"><div class="rounded-2xl bg-sand p-4"><dt class="text-xs uppercase text-navy/70">First year, all in</dt><dd class="font-display text-3xl font-bold" x-text="money(one)"></dd></div>
            <div class="rounded-2xl bg-sand p-4"><dt class="text-xs uppercase text-navy/70">Over <span x-text="years"></span> years</dt><dd class="font-display text-3xl font-bold" x-text="money(total)"></dd></div></dl>
    </div>
</x-app-layout>
