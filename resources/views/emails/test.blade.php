<x-mail-layout title="Test email">
    <tr>
        <td style="padding:30px 28px;font-size:15px;line-height:23px;" align="center">
            <div style="font-size:40px;">✅</div>
            <h2 style="margin:8px 0;color:#141414;">Your email settings are working</h2>
            <p style="margin:0;color:#6b6b6b;">This test was sent from the {{ setting('restaurant_name') }} LaunchPass admin panel at {{ local_time(now())->format('j M Y, g:i A T') }}.</p>
        </td>
    </tr>
</x-mail-layout>
