<select {{ $attributes->merge(['class' => 'block rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/20']) }}>
    {{ $slot }}
</select>
