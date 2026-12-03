@props(['fields', 'values' => [], 'idPrefix' => ''])

@foreach($fields as $field)
    @php
        $key = $field['key'];
        $value = old("values.{$key}", $values[$key] ?? '');
        $required = $field['required'] ?? false;
    @endphp

    @if($field['type'] === 'repeater')
        @php
            $emptyRow = collect($field['fields'])->mapWithKeys(fn ($child) => [$child['key'] => ''])->all();
            $rows = old("values.{$key}", $values[$key] ?? [$emptyRow]);
        @endphp
        <div class="space-y-2.5" x-data="{ rows: @js($rows) }">
            <div class="flex items-center justify-between gap-2">
                <span class="block text-sm font-medium text-[#0F172A]">
                    {{ $field['label'] }} @if($required)<span class="text-[#991B1B]">*</span>@endif
                </span>
                <button type="button" @click="rows.push(@js($emptyRow))" class="btn btn-secondary btn-sm">Tambah Baris</button>
            </div>
            <div class="space-y-2">
                <template x-for="(row, index) in rows" :key="index">
                    <div class="grid grid-cols-1 md:grid-cols-12 gap-3 p-3 rounded-[6px] border border-[#E2E8F0] bg-[#F8FAFC]">
                        @foreach($field['fields'] as $child)
                            @php $childKey = $child['key']; @endphp
                            <div class="md:col-span-{{ count($field['fields']) > 2 ? '4' : '5' }}">
                                <label class="block text-xs font-medium text-[#334155] mb-1">{{ $child['label'] }} @if($child['required'])<span class="text-[#991B1B]">*</span>@endif</label>
                                @if($child['type'] === 'textarea')
                                    <textarea :name="'values[{{ $key }}][' + index + '][{{ $childKey }}]'"
                                              x-model="row.{{ $childKey }}" rows="2" @required($child['required'])
                                              class="input-field"></textarea>
                                @elseif($child['type'] === 'select')
                                    <select :name="'values[{{ $key }}][' + index + '][{{ $childKey }}]'"
                                            x-model="row.{{ $childKey }}" @required($child['required']) class="input-field">
                                        <option value="">Pilih {{ strtolower($child['label']) }}</option>
                                        @foreach($child['options'] as $option => $optionLabel)
                                            <option value="{{ $option }}">{{ $optionLabel }}</option>
                                        @endforeach
                                    </select>
                                @else
                                    <input :name="'values[{{ $key }}][' + index + '][{{ $childKey }}]'"
                                           type="{{ $child['type'] === 'file' ? 'file' : ($child['type'] === 'number' ? 'number' : ($child['type'] === 'date' ? 'date' : 'text')) }}"
                                           @if($child['type'] !== 'file') x-model="row.{{ $childKey }}" @endif
                                           @required($child['required']) class="input-field">
                                    @if($child['type'] === 'file')
                                        <template x-if="row.{{ $childKey }}?.name">
                                            <p class="mt-1 text-xs text-[#475569]" x-text="'File saat ini: ' + row.{{ $childKey }}.name"></p>
                                        </template>
                                    @endif
                                @endif
                            </div>
                        @endforeach
                        <div class="md:col-span-2 flex items-end justify-end">
                            <button type="button" @click="rows.splice(index, 1)" x-show="rows.length > 1" class="btn btn-danger-outline btn-sm">Hapus Baris</button>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    @else
        <div>
            <label for="{{ $idPrefix }}field_{{ $key }}" class="block text-sm font-medium text-[#0F172A] mb-1.5">
                {{ $field['label'] }} @if($required)<span class="text-[#991B1B]">*</span>@endif
            </label>
            @if($field['type'] === 'textarea')
                <textarea id="{{ $idPrefix }}field_{{ $key }}" name="values[{{ $key }}]" rows="3" @required($required) class="input-field">{{ $value }}</textarea>
            @elseif($field['type'] === 'select')
                <select id="{{ $idPrefix }}field_{{ $key }}" name="values[{{ $key }}]" @required($required) class="input-field">
                    <option value="">Pilih {{ strtolower($field['label']) }}</option>
                    @foreach($field['options'] as $option => $optionLabel)
                        <option value="{{ $option }}" @selected((string) $value === (string) $option)>{{ $optionLabel }}</option>
                    @endforeach
                </select>
            @else
                <input id="{{ $idPrefix }}field_{{ $key }}"
                       name="values[{{ $key }}]"
                       type="{{ $field['type'] === 'file' ? 'file' : ($field['type'] === 'number' ? 'number' : ($field['type'] === 'date' ? 'date' : ($field['type'] === 'email' ? 'email' : 'text'))) }}"
                       @if($field['type'] === 'file') accept=".pdf,.jpg,.jpeg,.png" @endif
                       @if($field['type'] !== 'file') value="{{ $value }}" @endif
                       @required($required)
                       class="input-field {{ $field['type'] === 'file' ? 'py-2' : '' }}">
                @if($field['type'] === 'file' && is_array($value) && isset($value['name']))
                    <p class="mt-1 text-xs text-[#475569]">File saat ini: {{ $value['name'] }}</p>
                @endif
            @endif
            @error("values.{$key}")
                <p class="mt-1 text-xs text-[#991B1B]">{{ $message }}</p>
            @enderror
        </div>
    @endif
@endforeach
