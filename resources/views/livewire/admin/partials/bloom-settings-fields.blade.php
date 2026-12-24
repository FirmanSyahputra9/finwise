<details class="rounded-xl border border-dark/10 p-3">
                    <summary class="cursor-pointer font-semibold text-dark">{{ __('ui.admin_bloom_shop_fields') }}</summary>
                    <div class="mt-3 grid grid-cols-2 gap-2">
                        @foreach ([['secondFieldPrice', 'admin_bloom_second_field_price'], ['autoSellerPrice', 'admin_bloom_auto_seller_price'], ['shopRefreshMinutes', 'admin_bloom_shop_refresh_minutes']] as [$field, $label])
                            <label for="admin-bloom-shop-{{ $field }}" class="text-xs text-dark/70">{{ __('ui.'.$label) }}
                                <input id="admin-bloom-shop-{{ $field }}" name="gameSettings[{{ $field }}]" type="number" min="0" max="1000000000" step="1" wire:model="gameSettings.{{ $field }}" class="field mt-1 w-full">
                            </label>
                        @endforeach
                        @foreach ($gameSettings['toolShop'] as $index => $tool)
                            <label for="admin-bloom-tool-{{ $tool['id'] }}" class="text-xs text-dark/70">{{ __('ui.admin_bloom_tool_'.$tool['id']) }}
                                <input id="admin-bloom-tool-{{ $tool['id'] }}" name="gameSettings[toolShop][{{ $index }}][price]" type="number" min="0" max="1000000000" step="1" wire:model="gameSettings.toolShop.{{ $index }}.price" class="field mt-1 w-full">
                            </label>
                        @endforeach
                        @foreach ($gameSettings['fieldStages'] as $index => $stage)
                            <div class="col-span-2 rounded-xl bg-light p-3">
                                <h3 class="mb-2 text-xs font-semibold text-dark">{{ __('ui.admin_bloom_field_stage_price', ['level' => $index + 1]) }} · {{ $stage['plots'] }} {{ __('ui.admin_bloom_plots') }}</h3>
                                <div class="grid grid-cols-2 gap-2">
                                    @foreach ([['price', 'admin_bloom_price'], ['plots', 'admin_bloom_plots'], ['cols', 'admin_bloom_columns'], ['rows', 'admin_bloom_rows']] as [$field, $label])
                                        <label for="admin-bloom-field-{{ $index }}-{{ $field }}" class="text-xs text-dark/70">{{ __('ui.'.$label) }}
                                            <input id="admin-bloom-field-{{ $index }}-{{ $field }}" name="gameSettings[fieldStages][{{ $index }}][{{ $field }}]" type="number" min="0" max="1000000" step="1" wire:model="gameSettings.fieldStages.{{ $index }}.{{ $field }}" class="field mt-1 w-full">
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </details>