@props(['colspan' => 5, 'message' => 'No records found.'])

<tr>
    <td colspan="{{ $colspan }}" class="px-5 py-8 text-center text-sm text-gray-500 dark:text-gray-400">
        {{ $message }}
    </td>
</tr>
