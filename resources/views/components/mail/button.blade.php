@props(['href'])

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="button-table">
    <tr>
        <td align="center" class="button-cell">
            <a href="{{ $href }}" target="_blank" class="button">{{ $slot }}</a>
        </td>
    </tr>
</table>
