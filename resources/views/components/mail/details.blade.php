@props(['rows'])

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="list details">
    @foreach ($rows as $row)
        <tr>
            <td @class(['list-cell', 'list-cell-divided' => ! $loop->last])>
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                    <tr>
                        <td class="list-label">{{ $row['label'] }}</td>
                        <td align="right" class="list-value">{{ $row['value'] }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    @endforeach
</table>
