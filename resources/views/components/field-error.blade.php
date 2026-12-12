@props(['name'])

@error($name)
    <p id="{{ $name }}_error" class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>
@enderror
