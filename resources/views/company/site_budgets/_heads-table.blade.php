{{-- Expects: $rows (SiteFinanceService::costHeads), $categories, $headTypes, $canEdit, $canDelete --}}
<div class="overflow-x-auto">
    <table class="w-full text-left text-sm">
        <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-800">
            <tr>
                <th class="px-4 py-2.5">Cost head</th>
                <th class="px-4 py-2.5 text-right">Allocated</th>
                <th class="px-4 py-2.5 text-right">Actual</th>
                <th class="px-4 py-2.5 text-right">Remaining</th>
                <th class="w-40 px-4 py-2.5">Used</th>
                <th class="px-4 py-2.5 text-right">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
            @forelse ($rows as $row)
                @php $head = $row['head']; @endphp
                <tr class="align-top {{ $head ? '' : 'bg-warning-50/50 dark:bg-warning-500/5' }}">
                    <td class="px-4 py-2.5">
                        <div class="font-medium">{{ $row['label'] }}</div>
                        <div class="text-xs text-gray-400">{{ $row['type'] }}</div>
                    </td>
                    <td class="px-4 py-2.5 text-right tabular-nums">{{ $head ? number_format($row['allocated'], 2) : '—' }}</td>
                    <td class="px-4 py-2.5 text-right tabular-nums">{{ number_format($row['actual'], 2) }}</td>
                    <td class="px-4 py-2.5 text-right tabular-nums {{ ($row['remaining'] ?? 0) < 0 ? 'text-error-600 font-semibold' : '' }}">{{ $row['remaining'] === null ? '—' : number_format($row['remaining'], 2) }}</td>
                    <td class="px-4 py-2.5">
                        @if ($head)
                            <x-budget-meter :used="$row['actual']" :total="$row['allocated']" />
                            <span class="text-[11px] text-gray-500">{{ $row['used_percent'] === null ? '—' : $row['used_percent'].'%' }}</span>
                        @else
                            <span class="text-[11px] text-warning-700">Not budgeted</span>
                        @endif
                    </td>
                    <td class="px-4 py-2.5 text-right">
                        @if ($head && ($canEdit || $canDelete))
                            <details class="group inline-block text-left">
                                <summary class="cursor-pointer list-none text-xs font-medium text-brand-600 hover:underline">Manage</summary>
                                <div class="mt-2 w-72 space-y-2 rounded-xl border border-gray-200 bg-white p-3 shadow-lg dark:border-gray-700 dark:bg-gray-900">
                                    @if ($canEdit)
                                        <form method="POST" action="{{ route('company.site-budgets.update', $head) }}" class="space-y-2">
                                            @csrf @method('PUT')
                                            <input type="hidden" name="head_type" value="{{ $head->head_type }}" />
                                            @if ($head->head_type === \App\Models\SiteBudget::HEAD_EXPENSE)
                                                <select name="expense_category_id" required class="h-9 w-full rounded-lg border border-gray-300 bg-transparent px-2 text-sm dark:border-gray-700 dark:bg-gray-900">
                                                    @foreach ($categories as $cat)
                                                        <option value="{{ $cat->id }}" @selected((int) $head->expense_category_id === (int) $cat->id)>{{ $cat->name }}</option>
                                                    @endforeach
                                                </select>
                                            @else
                                                <input type="text" name="cost_head" value="{{ $head->cost_head }}" maxlength="150" class="h-9 w-full rounded-lg border border-gray-300 bg-transparent px-2 text-sm dark:border-gray-700" />
                                            @endif
                                            <input type="number" step="0.01" min="0" name="allocated_amount" value="{{ $head->allocated_amount }}" required class="h-9 w-full rounded-lg border border-gray-300 bg-transparent px-2 text-sm dark:border-gray-700" />
                                            <button type="submit" class="h-9 w-full rounded-lg bg-brand-500 text-xs font-medium text-white hover:bg-brand-600">Save</button>
                                        </form>
                                    @endif
                                    @if ($canDelete)
                                        <form method="POST" action="{{ route('company.site-budgets.destroy', $head) }}" data-confirm="Remove the {{ $row['label'] }} budget?">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="h-9 w-full rounded-lg border border-error-200 text-xs font-medium text-error-600 hover:bg-error-50">Remove</button>
                                        </form>
                                    @endif
                                </div>
                            </details>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-5 text-center text-gray-500">No cost heads yet. Nothing has been spent at this site.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
