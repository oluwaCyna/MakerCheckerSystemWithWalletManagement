@props(['disabled' => false, 'options' => []])

<select {{ $disabled ? 'disabled' : '' }} {!! $attributes->merge(['class' => 'rounded-xl border-slate-200 bg-white px-4 py-3 text-sm text-slate-900 shadow-sm focus:border-teal-500 focus:ring-teal-500']) !!}>
    @foreach ($options as $id => $name)
        <option value="{{ $id }}" @selected((string) $attributes->get('value') === (string) $id)>{{ $name }}</option>
    @endforeach
</select>
